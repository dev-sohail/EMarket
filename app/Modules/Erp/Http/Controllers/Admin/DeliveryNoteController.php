<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteLine;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryNoteController extends BaseController
{
    public function index(Request $request)
    {
        $query = DeliveryNote::with(['order.customer', 'location', 'company', 'createdBy'])
            ->orderByDesc('created_at');

        if ($request->filled('customer_id')) {
            $query->whereHas('order', function ($q) use ($request) {
                $q->where('customer_id', $request->customer_id);
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->date_to);
        }

        $deliveryNotes = $query->paginate(25)->withQueryString();
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $statuses = ['draft', 'partial', 'delivered', 'cancelled'];

        return view('admin.erp.sales.delivery-notes.index', compact('deliveryNotes', 'customers', 'statuses'));
    }

    public function create(Request $request)
    {
        $orderId = $request->get('order_id');
        $orders = Order::with('customer')
            ->where('channel', 'sales')
            ->whereIn('status', ['confirmed', 'processing', 'ready_to_ship'])
            ->get(['_id', 'order_number', 'customer_id']);

        if ($orderId) {
            $orders = $orders->where('_id', $orderId);
        }

        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.sales.delivery-notes.create', compact('orders', 'locations', 'companies', 'orderId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'order_id' => 'required|exists:orders,_id',
            'location_id' => 'required|exists:locations,_id',
            'delivery_date' => 'required|date',
            'status' => 'required|in:draft,partial,delivered,cancelled',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.order_line_id' => 'required|exists:order_lines,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            $order = Order::findOrFail($validated['order_id']);
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $deliveryNote = DeliveryNote::create(array_merge($validated, [
                'customer_id' => $order->customer_id,
                'dn_number' => 'DN-'.now()->format('Ymd').'-'.str_pad(DeliveryNote::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT),
                'created_by' => auth()->id(),
            ]));

            $allLinesDelivered = true;
            $anyLineDelivered = false;

            foreach ($linesData as $index => $line) {
                $orderLine = OrderLine::findOrFail($line['order_line_id']);

                $deliveredQty = $line['quantity'];
                $totalDelivered = $orderLine->deliveryNoteLines()->sum('quantity') + $deliveredQty;

                if ($totalDelivered > $orderLine->quantity) {
                    throw new \Exception("Delivered quantity exceeds ordered quantity for line {$orderLine->sequence}.");
                }

                DeliveryNoteLine::create([
                    'dn_id' => $deliveryNote->_id,
                    'order_line_id' => $orderLine->_id,
                    'product_id' => $orderLine->product_id,
                    'sequence' => $index + 1,
                    'quantity' => $deliveredQty,
                ]);

                $anyLineDelivered = true;
                if ($totalDelivered < $orderLine->quantity) {
                    $allLinesDelivered = false;
                }
            }

            if ($anyLineDelivered) {
                $order->update([
                    'status' => $allLinesDelivered ? 'shipped' : 'partial_shipped',
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.delivery-notes.show', $deliveryNote)
                ->with('success', 'Delivery Note created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Delivery Note: '.$e->getMessage());
        }
    }

    public function show(DeliveryNote $deliveryNote)
    {
        $deliveryNote->load(['order.customer', 'location', 'company', 'createdBy', 'lines.orderLine.product']);

        return view('admin.erp.sales.delivery-notes.show', compact('deliveryNote'));
    }

    public function edit(DeliveryNote $deliveryNote)
    {
        if (! in_array($deliveryNote->status, ['draft', 'partial'])) {
            return back()->with('error', 'Only draft or partial delivery notes can be edited.');
        }

        $orders = Order::with('customer')
            ->where('channel', 'sales')
            ->whereIn('status', ['confirmed', 'processing', 'ready_to_ship'])
            ->get(['_id', 'order_number', 'customer_id']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        $deliveryNote->load('lines.orderLine.product');

        return view('admin.erp.sales.delivery-notes.edit', compact('deliveryNote', 'orders', 'locations', 'companies'));
    }

    public function update(Request $request, DeliveryNote $deliveryNote)
    {
        if (! in_array($deliveryNote->status, ['draft', 'partial'])) {
            return back()->with('error', 'Only draft or partial delivery notes can be updated.');
        }

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'order_id' => 'required|exists:orders,_id',
            'location_id' => 'required|exists:locations,_id',
            'delivery_date' => 'required|date',
            'status' => 'required|in:draft,partial,delivered,cancelled',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.order_line_id' => 'required|exists:order_lines,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            $order = Order::findOrFail($validated['order_id']);
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $deliveryNote->update(array_merge($validated, [
                'customer_id' => $order->customer_id,
            ]));

            $deliveryNote->lines()->delete();

            $allLinesDelivered = true;
            $anyLineDelivered = false;

            foreach ($linesData as $index => $line) {
                $orderLine = OrderLine::findOrFail($line['order_line_id']);

                $deliveredQty = $line['quantity'];
                $totalDelivered = $orderLine->deliveryNoteLines()
                    ->where('dn_id', '!=', $deliveryNote->_id)
                    ->sum('quantity') + $deliveredQty;

                if ($totalDelivered > $orderLine->quantity) {
                    throw new \Exception("Delivered quantity exceeds ordered quantity for line {$orderLine->sequence}.");
                }

                DeliveryNoteLine::create([
                    'dn_id' => $deliveryNote->_id,
                    'order_line_id' => $orderLine->_id,
                    'product_id' => $orderLine->product_id,
                    'sequence' => $index + 1,
                    'quantity' => $deliveredQty,
                ]);

                $anyLineDelivered = true;
                if ($totalDelivered < $orderLine->quantity) {
                    $allLinesDelivered = false;
                }
            }

            if ($anyLineDelivered) {
                $order->update([
                    'status' => $allLinesDelivered ? 'shipped' : 'partial_shipped',
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.delivery-notes.show', $deliveryNote)
                ->with('success', 'Delivery Note updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Delivery Note: '.$e->getMessage());
        }
    }

    public function destroy(DeliveryNote $deliveryNote)
    {
        if (! in_array($deliveryNote->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Only draft or cancelled delivery notes can be deleted.');
        }

        $deliveryNote->lines()->delete();
        $deliveryNote->delete();

        return redirect()->route('admin.erp.sales.delivery-notes.index')
            ->with('success', 'Delivery Note deleted successfully.');
    }

    public function getOrderLines(Request $request)
    {
        $orderId = $request->get('order_id');
        $order = Order::findOrFail($orderId);

        $lines = OrderLine::with('product')
            ->where('order_id', $order->_id)
            ->get()
            ->map(function ($line, $index) {
                $delivered = $line->deliveryNoteLines()->sum('qty_delivered');

                return [
                    'id' => $line->_id,
                    'sequence' => $index + 1,
                    'product' => $line->product,
                    'ordered' => $line->qty_ordered,
                    'delivered' => $delivered,
                    'remaining' => $line->qty_ordered - $delivered,
                ];
            })->filter(function ($line) {
                return $line['remaining'] > 0;
            })->values();

        return response()->json($lines);
    }
}
