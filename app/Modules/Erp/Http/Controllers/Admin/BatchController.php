<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Batch;
use App\Models\Company;
use App\Models\Location;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BatchController extends BaseController
{
    public function index(Request $request)
    {
        $query = Batch::with(['product', 'company', 'location'])
            ->orderByDesc('created_at');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('batch_number')) {
            $query->where('batch_number', 'like', "%{$request->batch_number}%");
        }
        if ($request->filled('expiry_from')) {
            $query->whereDate('expiry_date', '>=', $request->expiry_from);
        }
        if ($request->filled('expiry_to')) {
            $query->whereDate('expiry_date', '<=', $request->expiry_to);
        }

        $batches = $query->paginate(25)->withQueryString();
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);

        return view('admin.erp.inventory.batches.index', compact('batches', 'products', 'locations'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku', 'cost_price']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);

        return view('admin.erp.inventory.batches.create', compact('products', 'companies', 'locations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'product_id' => 'required|exists:products,_id',
            'location_id' => 'required|exists:locations,_id',
            'batch_number' => 'required|string|max:100|unique:batches,batch_number',
            'expiry_date' => 'nullable|date|after:today',
            'quantity' => 'required|numeric|min:0',
            'cost_price' => 'required|numeric|min:0',
            'received_date' => 'required|date',
        ]);

        DB::beginTransaction();
        try {
            $batch = Batch::create($validated);
            DB::commit();

            return redirect()->route('admin.erp.inventory.batches.show', $batch)
                ->with('success', 'Batch created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Batch: '.$e->getMessage());
        }
    }

    public function show(Batch $batch)
    {
        $batch->load(['product', 'company', 'location', 'grnLine.grn.purchaseOrder.supplier', 'stockMovements']);

        return view('admin.erp.inventory.batches.show', compact('batch'));
    }

    public function edit(Batch $batch)
    {
        if ($batch->quantity <= 0) {
            return back()->with('error', 'Cannot edit batch with zero quantity.');
        }

        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku', 'cost_price']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);

        return view('admin.erp.inventory.batches.edit', compact('batch', 'products', 'companies', 'locations'));
    }

    public function update(Request $request, Batch $batch)
    {
        if ($batch->quantity <= 0) {
            return back()->with('error', 'Cannot update batch with zero quantity.');
        }

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'product_id' => 'required|exists:products,_id',
            'location_id' => 'required|exists:locations,_id',
            'batch_number' => 'required|string|max:100|unique:batches,batch_number,'.$batch->_id.',_id',
            'expiry_date' => 'nullable|date|after:today',
            'quantity' => 'required|numeric|min:0',
            'cost_price' => 'required|numeric|min:0',
            'received_date' => 'required|date',
        ]);

        DB::beginTransaction();
        try {
            $batch->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.inventory.batches.show', $batch)
                ->with('success', 'Batch updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Batch: '.$e->getMessage());
        }
    }

    public function destroy(Batch $batch)
    {
        if ($batch->quantity > 0) {
            return back()->with('error', 'Cannot delete batch with remaining quantity.');
        }

        $batch->delete();

        return redirect()->route('admin.erp.inventory.batches.index')
            ->with('success', 'Batch deleted successfully.');
    }

    public function expiring(Request $request)
    {
        $days = $request->get('days', 30);
        $batches = Batch::with(['product', 'location'])
            ->where('expiry_date', '<=', now()->addDays($days))
            ->where('expiry_date', '>=', now())
            ->where('quantity', '>', 0)
            ->orderBy('expiry_date')
            ->paginate(25)
            ->withQueryString();

        return view('admin.erp.inventory.batches.expiring', compact('batches', 'days'));
    }
}
