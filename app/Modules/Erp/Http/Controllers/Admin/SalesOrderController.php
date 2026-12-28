<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesOrderController extends BaseController
{
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'company', 'createdBy'])
            ->where('channel', 'sales')
            ->orderByDesc('created_at');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        $orders = $query->paginate(25)->withQueryString();
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $statuses = ['draft', 'confirmed', 'processing', 'ready_to_ship', 'shipped', 'delivered', 'cancelled', 'returned'];

        return view('admin.erp.sales.orders.index', compact('orders', 'customers', 'statuses'));
    }

    public function create()
    {
        $customers = Customer::where('is_active', true)->with('addresses')->get(['_id', 'name', 'email', 'phone']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku', 'sale_price']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $quotes = Quote::where('status', 'accepted')->whereDoesntHave('orders')->with('customer')->get(['_id', 'quote_number', 'customer_id']);

        return view('admin.erp.sales.orders.create', compact('customers', 'companies', 'products', 'locations', 'quotes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'customer_id' => 'required|exists:customers,_id',
            'quote_id' => 'nullable|exists:quotes,_id',
            'location_id' => 'required|exists:locations,_id',
            'order_date' => 'required|date',
            'required_date' => 'nullable|date|after_or_equal:order_date',
            'status' => 'required|in:draft,confirmed,processing,ready_to_ship,shipped,delivered,cancelled,returned',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|exists:products,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                $subtotal += $lineSubtotal;
                $discountAmount += $lineDiscount;
                $taxAmount += $lineTax;
            }

            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = $discountAmount;
            $validated['total_amount'] = $subtotal - $discountAmount + $taxAmount;
            $validated['order_number'] = 'SO-'.now()->format('Ymd').'-'.str_pad(Order::where('channel', 'sales')->whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
            $validated['channel'] = 'sales';
            $validated['created_by'] = auth()->id();

            if ($request->quote_id) {
                $quote = Quote::findOrFail($request->quote_id);
                $validated['quote_id'] = $quote->_id;
                $quote->update(['status' => 'converted']);
            }

            $order = Order::create($validated);

            foreach ($linesData as $index => $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                OrderLine::create([
                    'order_id' => $order->_id,
                    'product_id' => $line['product_id'],
                    'sequence' => $index + 1,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'] ?? 0,
                    'discount_amount' => $lineDiscount,
                    'tax_percent' => $line['tax_percent'] ?? 0,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTaxable + $lineTax,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.orders.show', $order)
                ->with('success', 'Sales Order created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Sales Order: '.$e->getMessage());
        }
    }

    public function show(Order $order)
    {
        $order->load(['customer.addresses', 'company', 'createdBy', 'lines.product', 'quote', 'deliveryNotes', 'invoices']);

        return view('admin.erp.sales.orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        if (! in_array($order->status, ['draft', 'confirmed'])) {
            return back()->with('error', 'Only draft or confirmed orders can be edited.');
        }

        $customers = Customer::where('is_active', true)->with('addresses')->get(['_id', 'name', 'email', 'phone']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku', 'sale_price']);
        $locations = Location::where('is_active', true)->get(['_id', 'name', 'code']);
        $quotes = Quote::where('status', 'accepted')->whereDoesntHave('orders')->with('customer')->get(['_id', 'quote_number', 'customer_id']);

        $order->load('lines.product');

        return view('admin.erp.sales.orders.edit', compact('order', 'customers', 'companies', 'products', 'locations', 'quotes'));
    }

    public function update(Request $request, Order $order)
    {
        if (! in_array($order->status, ['draft', 'confirmed'])) {
            return back()->with('error', 'Only draft or confirmed orders can be updated.');
        }

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'customer_id' => 'required|exists:customers,_id',
            'quote_id' => 'nullable|exists:quotes,_id',
            'location_id' => 'required|exists:locations,_id',
            'order_date' => 'required|date',
            'required_date' => 'nullable|date|after_or_equal:order_date',
            'status' => 'required|in:draft,confirmed,processing,ready_to_ship,shipped,delivered,cancelled,returned',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|exists:products,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $subtotal = 0;
            $taxAmount = 0;
            $discountAmount = 0;

            foreach ($linesData as $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                $subtotal += $lineSubtotal;
                $discountAmount += $lineDiscount;
                $taxAmount += $lineTax;
            }

            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = $discountAmount;
            $validated['total_amount'] = $subtotal - $discountAmount + $taxAmount;

            $order->update($validated);

            $order->lines()->delete();

            foreach ($linesData as $index => $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                OrderLine::create([
                    'order_id' => $order->_id,
                    'product_id' => $line['product_id'],
                    'sequence' => $index + 1,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'] ?? 0,
                    'discount_amount' => $lineDiscount,
                    'tax_percent' => $line['tax_percent'] ?? 0,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTaxable + $lineTax,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.orders.show', $order)
                ->with('success', 'Sales Order updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Sales Order: '.$e->getMessage());
        }
    }

    public function destroy(Order $order)
    {
        if (! in_array($order->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Only draft or cancelled orders can be deleted.');
        }

        $order->lines()->delete();
        $order->delete();

        return redirect()->route('admin.erp.sales.orders.index')
            ->with('success', 'Sales Order deleted successfully.');
    }

    public function confirm(Request $request, Order $order)
    {
        if ($order->status !== 'draft') {
            return back()->with('error', 'Only draft orders can be confirmed.');
        }

        $order->update(['status' => 'confirmed', 'confirmed_at' => now()]);

        return back()->with('success', 'Sales Order confirmed.');
    }

    public function ship(Request $request, Order $order)
    {
        if (! in_array($order->status, ['confirmed', 'processing', 'ready_to_ship'])) {
            return back()->with('error', 'Order must be confirmed, processing, or ready to ship.');
        }

        $order->update(['status' => 'shipped', 'shipped_at' => now()]);

        return back()->with('success', 'Sales Order marked as shipped.');
    }

    public function deliver(Request $request, Order $order)
    {
        if ($order->status !== 'shipped') {
            return back()->with('error', 'Order must be shipped first.');
        }

        $order->update(['status' => 'delivered', 'delivered_at' => now()]);

        return back()->with('success', 'Sales Order marked as delivered.');
    }
}
