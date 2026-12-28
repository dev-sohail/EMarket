<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends BaseController
{
    protected const STATUSES = ['draft', 'sent', 'paid', 'partially_paid', 'overdue', 'cancelled', 'refunded'];

    public function index(Request $request)
    {
        $query = Invoice::with(['customer', 'order'])
            ->orderByDesc('created_at');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('issued_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('issued_at', '<=', $request->date_to);
        }

        $invoices = $query->paginate(25)->withQueryString();
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $statuses = self::STATUSES;

        return view('admin.erp.sales.invoices.index', compact('invoices', 'customers', 'statuses'));
    }

    public function create()
    {
        $orders = Order::with('customer')
            ->whereIn('status', ['shipped', 'delivered'])
            ->get(['_id', 'order_number', 'customer_id']);
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $paymentMethods = PaymentMethod::where('is_active', true)->get(['_id', 'name', 'code']);
        $products = Product::query()->orderBy('name')->get(['_id', 'name', 'sku']);

        return view('admin.erp.sales.invoices.create', compact('orders', 'customers', 'paymentMethods', 'products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_number' => 'required|string|max:50|unique:invoices,invoice_number',
            'customer_id' => 'required|exists:customers,_id',
            'order_id' => 'nullable|exists:orders,_id',
            'issued_at' => 'required|date',
            'due_at' => 'nullable|date|after_or_equal:issued_at',
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'payment_method' => 'nullable|string|max:50',
            'payment_status' => 'nullable|in:pending,paid,failed,refunded',
            'shipping_cost' => 'nullable|numeric|min:0',
            'additional_charges' => 'nullable|numeric|min:0',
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

            $totals = $this->calculateTotals($linesData);
            $grandTotal = $totals['subtotal'] - $totals['discount'] + $totals['tax']
                + ($validated['shipping_cost'] ?? 0) + ($validated['additional_charges'] ?? 0);

            $validated['subtotal'] = $totals['subtotal'];
            $validated['discount'] = $totals['discount'];
            $validated['tax'] = $totals['tax'];
            $validated['grand_total'] = $grandTotal;
            $validated['balance_amount'] = $grandTotal;
            $validated['payment_status'] = $validated['payment_status'] ?? 'pending';

            $invoice = Invoice::create($validated);
            $this->createLines($invoice, $linesData);

            DB::commit();

            return redirect()->route('admin.erp.sales.invoices.show', $invoice)
                ->with('success', 'Invoice created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Invoice.');
        }
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['customer', 'order', 'lines']);

        return view('admin.erp.sales.invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice)
    {
        if (! in_array($invoice->status, ['draft', 'sent'])) {
            return back()->with('error', 'Only draft or sent invoices can be edited.');
        }

        $orders = Order::with('customer')
            ->whereIn('status', ['shipped', 'delivered'])
            ->get(['_id', 'order_number', 'customer_id']);
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $paymentMethods = PaymentMethod::where('is_active', true)->get(['_id', 'name', 'code']);
        $products = Product::query()->orderBy('name')->get(['_id', 'name', 'sku']);

        $invoice->load('lines');

        return view('admin.erp.sales.invoices.edit', compact('invoice', 'orders', 'customers', 'paymentMethods', 'products'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        if (! in_array($invoice->status, ['draft', 'sent'])) {
            return back()->with('error', 'Only draft or sent invoices can be updated.');
        }

        $validated = $request->validate([
            'invoice_number' => 'required|string|max:50|unique:invoices,invoice_number,'.$invoice->_id.',_id',
            'customer_id' => 'required|exists:customers,_id',
            'order_id' => 'nullable|exists:orders,_id',
            'issued_at' => 'required|date',
            'due_at' => 'nullable|date|after_or_equal:issued_at',
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'payment_method' => 'nullable|string|max:50',
            'payment_status' => 'nullable|in:pending,paid,failed,refunded',
            'shipping_cost' => 'nullable|numeric|min:0',
            'additional_charges' => 'nullable|numeric|min:0',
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

            $totals = $this->calculateTotals($linesData);
            $grandTotal = $totals['subtotal'] - $totals['discount'] + $totals['tax']
                + ($validated['shipping_cost'] ?? 0) + ($validated['additional_charges'] ?? 0);

            $validated['subtotal'] = $totals['subtotal'];
            $validated['discount'] = $totals['discount'];
            $validated['tax'] = $totals['tax'];
            $validated['grand_total'] = $grandTotal;
            $validated['balance_amount'] = $grandTotal;
            $validated['payment_status'] = $validated['payment_status'] ?? 'pending';

            $invoice->update($validated);
            $invoice->lines()->delete();
            $this->createLines($invoice, $linesData);

            DB::commit();

            return redirect()->route('admin.erp.sales.invoices.show', $invoice)
                ->with('success', 'Invoice updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Invoice.');
        }
    }

    public function destroy(Invoice $invoice)
    {
        if (! in_array($invoice->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Only draft or cancelled invoices can be deleted.');
        }

        $invoice->lines()->delete();
        $invoice->delete();

        return redirect()->route('admin.erp.sales.invoices.index')
            ->with('success', 'Invoice deleted successfully.');
    }

    public function send(Request $request, Invoice $invoice)
    {
        if ($invoice->status !== 'draft') {
            return back()->with('error', 'Only draft invoices can be sent.');
        }

        $invoice->update(['status' => 'sent']);

        return back()->with('success', 'Invoice sent to customer.');
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,_id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'reference' => 'nullable|string|max:100',
        ]);

        if ($validated['amount'] > $invoice->balance_amount) {
            return back()->with('error', 'Payment amount exceeds invoice balance.');
        }

        DB::beginTransaction();
        try {
            Payment::create([
                'company_id' => Company::first()?->_id,
                'invoice_id' => $invoice->_id,
                'customer_id' => $invoice->customer_id,
                'payment_method_id' => $validated['payment_method_id'],
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'reference_number' => $validated['reference'] ?? null,
                'status' => 'completed',
            ]);

            $newBalance = $invoice->balance_amount - $validated['amount'];

            $invoice->update([
                'balance_amount' => $newBalance,
                'status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
                'payment_status' => $newBalance <= 0 ? 'paid' : 'partial',
            ]);

            DB::commit();

            return back()->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to record payment.');
        }
    }

    private function calculateTotals(array $lines): array
    {
        $subtotal = 0;
        $discount = 0;
        $tax = 0;

        foreach ($lines as $line) {
            $lineSubtotal = $line['quantity'] * $line['unit_price'];
            $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
            $lineTaxable = $lineSubtotal - $lineDiscount;
            $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

            $subtotal += $lineSubtotal;
            $discount += $lineDiscount;
            $tax += $lineTax;
        }

        return compact('subtotal', 'discount', 'tax');
    }

    private function createLines(Invoice $invoice, array $lines): void
    {
        foreach ($lines as $line) {
            $lineSubtotal = $line['quantity'] * $line['unit_price'];
            $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
            $lineTaxable = $lineSubtotal - $lineDiscount;
            $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

            InvoiceLine::create([
                'invoice_id' => $invoice->_id,
                'product_id' => $line['product_id'],
                'qty' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'tax_rate' => $line['tax_percent'] ?? 0,
                'discount_percent' => $line['discount_percent'] ?? 0,
                'discount_amount' => $lineDiscount,
                'line_total' => $lineTaxable + $lineTax,
            ]);
        }
    }
}
