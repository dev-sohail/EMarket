<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Batch;
use App\Models\Company;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockMovementController extends BaseController
{
    public function index(Request $request)
    {
        $query = StockMovement::with(['product', 'fromLocation', 'toLocation', 'batch', 'company', 'createdBy'])
            ->orderByDesc('created_at');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('location_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('from_location_id', $request->location_id)
                    ->orWhere('to_location_id', $request->location_id);
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('movement_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('movement_date', '<=', $request->date_to);
        }

        $stockMovements = $query->paginate(25)->withQueryString();
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $types = ['in', 'out', 'transfer', 'adjustment', 'return', 'waste', 'production'];

        return view('admin.erp.inventory.stock-movements.index', compact('stockMovements', 'products', 'locations', 'types'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $batches = Batch::where('quantity', '>', 0)->with('product')->get(['_id', 'batch_number', 'product_id', 'quantity']);
        $types = ['in', 'out', 'transfer', 'adjustment', 'return', 'waste', 'production'];

        return view('admin.erp.inventory.stock-movements.create', compact('products', 'locations', 'companies', 'batches', 'types'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'product_id' => 'required|exists:products,_id',
            'type' => 'required|in:in,out,transfer,adjustment,return,waste,production',
            'movement_date' => 'required|date',
            'quantity' => 'required|numeric',
            'from_location_id' => 'nullable|exists:locations,_id',
            'to_location_id' => 'nullable|exists:locations,_id',
            'batch_id' => 'nullable|exists:batches,_id',
            'reference_type' => 'nullable|string|max:50',
            'reference_id' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        // Validate type-specific requirements
        $type = $validated['type'];
        if (in_array($type, ['in', 'out', 'adjustment', 'return', 'waste', 'production'])) {
            $request->validate([
                'to_location_id' => 'required|exists:locations,_id',
            ]);
        }
        if ($type === 'transfer') {
            $request->validate([
                'from_location_id' => 'required|exists:locations,_id',
                'to_location_id' => 'required|exists:locations,_id',
            ]);
        }

        DB::beginTransaction();
        try {
            $validated['created_by'] = auth()->id();

            // Adjust quantity sign based on type
            if (in_array($type, ['out', 'waste']) && $validated['quantity'] > 0) {
                $validated['quantity'] = -abs($validated['quantity']);
            } elseif (in_array($type, ['in', 'return', 'production']) && $validated['quantity'] < 0) {
                $validated['quantity'] = abs($validated['quantity']);
            }

            $stockMovement = StockMovement::create($validated);

            // Update product inventory
            $product = Product::findOrFail($validated['product_id']);

            if ($type === 'transfer') {
                // Transfer between locations - handled by inventory service
                // For now, just create the movement record
            } else {
                $inventory = $product->inventories()
                    ->where('location_id', $validated['to_location_id'] ?? $validated['from_location_id'])
                    ->first();

                if ($inventory) {
                    $inventory->increment('quantity', $validated['quantity']);
                } else {
                    // Create inventory record if doesn't exist
                    $product->inventories()->create([
                        'company_id' => $validated['company_id'],
                        'location_id' => $validated['to_location_id'] ?? $validated['from_location_id'],
                        'quantity' => max(0, $validated['quantity']),
                        'reserved_quantity' => 0,
                    ]);
                }
            }

            // Update batch quantity if provided
            if ($validated['batch_id']) {
                $batch = Batch::findOrFail($validated['batch_id']);
                $batch->increment('quantity', $validated['quantity']);
            }

            DB::commit();

            return redirect()->route('admin.erp.inventory.stock-movements.show', $stockMovement)
                ->with('success', 'Stock Movement recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to record Stock Movement: '.$e->getMessage());
        }
    }

    public function show(StockMovement $stockMovement)
    {
        $stockMovement->load(['product', 'fromLocation', 'toLocation', 'batch', 'company', 'createdBy']);

        return view('admin.erp.inventory.stock-movements.show', compact('stockMovement'));
    }

    public function destroy(StockMovement $stockMovement)
    {
        // Reversing a stock movement would require creating a reversing entry
        // For simplicity, we'll just delete if it's a recent draft
        return back()->with('error', 'Stock movements cannot be deleted. Create a reversing entry instead.');
    }

    public function adjustment()
    {
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $batches = Batch::where('quantity', '>', 0)->with('product')->get(['_id', 'batch_number', 'product_id', 'quantity']);

        return view('admin.erp.inventory.stock-movements.adjustment', compact('products', 'locations', 'companies', 'batches'));
    }
}
