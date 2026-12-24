<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Batch;
use App\Models\Company;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptLine;
use App\Models\Location;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoodsReceiptController extends BaseController
{
    public function index(Request $request)
    {
        $query = GoodsReceipt::with(['purchaseOrder.supplier', 'location', 'company', 'receivedBy'])
            ->orderByDesc('created_at');

        if ($request->filled('supplier_id')) {
            $query->whereHas('purchaseOrder', function ($q) use ($request) {
                $q->where('supplier_id', $request->supplier_id);
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('received_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('received_date', '<=', $request->date_to);
        }

        $goodsReceipts = $query->paginate(25)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->get(['_id', 'name', 'code']);
        $statuses = ['draft', 'partial', 'completed', 'cancelled'];

        return view('admin.erp.purchasing.goods-receipts.index', compact('goodsReceipts', 'suppliers', 'statuses'));
    }

    public function create(Request $request)
    {
        $purchaseOrderId = $request->get('po_id');
        $purchaseOrders = PurchaseOrder::with('supplier')
            ->whereIn('status', ['confirmed', 'partial_received'])
            ->get(['_id', 'po_number', 'supplier_id']);

        if ($purchaseOrderId) {
            $purchaseOrders = $purchaseOrders->where('_id', $purchaseOrderId);
        }

        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.purchasing.goods-receipts.create', compact('purchaseOrders', 'locations', 'companies', 'purchaseOrderId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'po_id' => 'required|exists:purchase_orders,_id',
            'location_id' => 'required|exists:locations,_id',
            'received_date' => 'required|date',
            'status' => 'required|in:draft,partial,completed,cancelled',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.po_line_id' => 'required|exists:purchase_order_lines,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.batch_number' => 'nullable|string|max:100',
            'lines.*.expiry_date' => 'nullable|date|after:received_date',
        ]);

        DB::beginTransaction();
        try {
            $purchaseOrder = PurchaseOrder::findOrFail($validated['po_id']);
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $validated['notes'] = filled($validated['notes'] ?? null)
                ? json_encode(['note' => $validated['notes']])
                : null;

            $goodsReceipt = GoodsReceipt::create(array_merge($validated, [
                'supplier_id' => $purchaseOrder->supplier_id,
                'grn_number' => 'GRN-'.now()->format('Ymd').'-'.str_pad(GoodsReceipt::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT),
                'received_by' => auth()->id(),
            ]));

            $allLinesReceived = true;
            $anyLineReceived = false;

            foreach ($linesData as $line) {
                $poLine = PurchaseOrderLine::findOrFail($line['po_line_id']);

                $receivedQty = $line['quantity'];
                $totalReceived = $poLine->grnLines()->sum('qty_received') + $receivedQty;

                if ($totalReceived > $poLine->qty_ordered) {
                    throw new \Exception('Received quantity exceeds ordered quantity for product '.$poLine->product_id.'.');
                }

                $batchId = null;
                if ($line['batch_number'] || $line['expiry_date']) {
                    $batch = Batch::create([
                        'company_id' => $validated['company_id'],
                        'product_id' => $poLine->product_id,
                        'batch_number' => $line['batch_number'] ?? 'BATCH-'.uniqid(),
                        'expiry_date' => $line['expiry_date'] ?? null,
                        'quantity' => $receivedQty,
                        'received_date' => $validated['received_date'],
                        'unit_cost' => $poLine->unit_price,
                        'grn_id' => $goodsReceipt->_id,
                        'supplier_id' => $purchaseOrder->supplier_id,
                    ]);
                    $batchId = $batch->_id;
                }

                GoodsReceiptLine::create([
                    'grn_id' => $goodsReceipt->_id,
                    'po_line_id' => $poLine->_id,
                    'product_id' => $poLine->product_id,
                    'batch_id' => $batchId,
                    'qty_received' => $receivedQty,
                    'qty_accepted' => $receivedQty,
                    'unit_cost' => $poLine->unit_price,
                ]);

                $anyLineReceived = true;
                if ($totalReceived < $poLine->qty_ordered) {
                    $allLinesReceived = false;
                }
            }

            if ($anyLineReceived) {
                $purchaseOrder->update([
                    'status' => $allLinesReceived ? 'received' : 'partial_received',
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.purchasing.goods-receipts.show', $goodsReceipt)
                ->with('success', 'Goods Receipt created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Goods Receipt.');
        }
    }

    public function show(GoodsReceipt $goodsReceipt)
    {
        $goodsReceipt->load(['purchaseOrder.supplier', 'location', 'company', 'receivedBy', 'lines.poLine.product', 'lines.batch']);

        return view('admin.erp.purchasing.goods-receipts.show', compact('goodsReceipt'));
    }

    public function edit(GoodsReceipt $goodsReceipt)
    {
        if (! in_array($goodsReceipt->status, ['draft', 'partial'])) {
            return back()->with('error', 'Only draft or partial receipts can be edited.');
        }

        $purchaseOrders = PurchaseOrder::with('supplier')
            ->whereIn('status', ['confirmed', 'partial_received'])
            ->get(['_id', 'po_number', 'supplier_id']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        $goodsReceipt->load('lines.poLine.product');

        return view('admin.erp.purchasing.goods-receipts.edit', compact('goodsReceipt', 'purchaseOrders', 'locations', 'companies'));
    }

    public function update(Request $request, GoodsReceipt $goodsReceipt)
    {
        if (! in_array($goodsReceipt->status, ['draft', 'partial'])) {
            return back()->with('error', 'Only draft or partial receipts can be updated.');
        }

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'po_id' => 'required|exists:purchase_orders,_id',
            'location_id' => 'required|exists:locations,_id',
            'received_date' => 'required|date',
            'status' => 'required|in:draft,partial,completed,cancelled',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.po_line_id' => 'required|exists:purchase_order_lines,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.batch_number' => 'nullable|string|max:100',
            'lines.*.expiry_date' => 'nullable|date|after:received_date',
        ]);

        DB::beginTransaction();
        try {
            $purchaseOrder = PurchaseOrder::findOrFail($validated['po_id']);
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $validated['notes'] = filled($validated['notes'] ?? null)
                ? json_encode(['note' => $validated['notes']])
                : null;

            $goodsReceipt->update(array_merge($validated, [
                'supplier_id' => $purchaseOrder->supplier_id,
            ]));

            $goodsReceipt->lines()->delete();

            $allLinesReceived = true;
            $anyLineReceived = false;

            foreach ($linesData as $line) {
                $poLine = PurchaseOrderLine::findOrFail($line['po_line_id']);

                $receivedQty = $line['quantity'];
                $totalReceived = $poLine->grnLines()
                    ->where('grn_id', '!=', $goodsReceipt->_id)
                    ->sum('qty_received') + $receivedQty;

                if ($totalReceived > $poLine->qty_ordered) {
                    throw new \Exception('Received quantity exceeds ordered quantity for product '.$poLine->product_id.'.');
                }

                $batchId = null;
                if ($line['batch_number'] || $line['expiry_date']) {
                    $batch = Batch::create([
                        'company_id' => $validated['company_id'],
                        'product_id' => $poLine->product_id,
                        'batch_number' => $line['batch_number'] ?? 'BATCH-'.uniqid(),
                        'expiry_date' => $line['expiry_date'] ?? null,
                        'quantity' => $receivedQty,
                        'received_date' => $validated['received_date'],
                        'unit_cost' => $poLine->unit_price,
                        'grn_id' => $goodsReceipt->_id,
                        'supplier_id' => $purchaseOrder->supplier_id,
                    ]);
                    $batchId = $batch->_id;
                }

                GoodsReceiptLine::create([
                    'grn_id' => $goodsReceipt->_id,
                    'po_line_id' => $poLine->_id,
                    'product_id' => $poLine->product_id,
                    'batch_id' => $batchId,
                    'qty_received' => $receivedQty,
                    'qty_accepted' => $receivedQty,
                    'unit_cost' => $poLine->unit_price,
                ]);

                $anyLineReceived = true;
                if ($totalReceived < $poLine->qty_ordered) {
                    $allLinesReceived = false;
                }
            }

            if ($anyLineReceived) {
                $purchaseOrder->update([
                    'status' => $allLinesReceived ? 'received' : 'partial_received',
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.purchasing.goods-receipts.show', $goodsReceipt)
                ->with('success', 'Goods Receipt updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Goods Receipt.');
        }
    }

    public function destroy(GoodsReceipt $goodsReceipt)
    {
        if (! in_array($goodsReceipt->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Only draft or cancelled receipts can be deleted.');
        }

        $goodsReceipt->lines()->delete();
        $goodsReceipt->delete();

        return redirect()->route('admin.erp.purchasing.goods-receipts.index')
            ->with('success', 'Goods Receipt deleted successfully.');
    }

    public function getPoLines(Request $request)
    {
        $poId = $request->get('po_id');
        $po = PurchaseOrder::with('lines.product')->findOrFail($poId);

        $lines = $po->lines->map(function ($line) {
            $received = $line->grnLines()->sum('qty_received');

            return [
                'id' => $line->_id,
                'product' => $line->product,
                'ordered' => $line->qty_ordered,
                'received' => $received,
                'remaining' => $line->qty_ordered - $received,
                'unit_price' => $line->unit_price,
                'discount_percent' => $line->discount_percent,
                'tax_percent' => $line->tax_rate * 100,
            ];
        })->filter(function ($line) {
            return $line['remaining'] > 0;
        })->values();

        return response()->json($lines);
    }
}
