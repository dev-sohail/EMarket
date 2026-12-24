<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\PosTransaction;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosTransactionController extends BaseController
{
    public function index(Request $request)
    {
        $query = PosTransaction::with(['paymentMethod'])
            ->orderByDesc('created_at');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->payment_method_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $transactions = $query->paginate(25)->withQueryString();
        $types = ['sale', 'return', 'refund', 'void', 'payment'];
        $statuses = ['pending', 'completed', 'cancelled', 'refunded'];

        return view('admin.erp.pos.transactions.index', compact('transactions', 'types', 'statuses'));
    }

    public function create()
    {
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $products = Product::where('is_active', true)->get(['_id', 'name', 'sku', 'sale_price']);
        $paymentMethods = PaymentMethod::where('is_active', true)->get(['_id', 'name', 'code']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $types = ['sale', 'return', 'refund', 'void', 'payment'];

        return view('admin.erp.pos.transactions.create', compact('customers', 'products', 'paymentMethods', 'companies', 'types'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'customer_id' => 'nullable|exists:customers,_id',
            'transaction_number' => 'required|string|max:50|unique:pos_transactions,transaction_number',
            'transaction_date' => 'required|date',
            'type' => 'required|in:sale,return,refund,void,payment',
            'status' => 'required|in:pending,completed,cancelled,refunded',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'payment_method_id' => 'required|exists:payment_methods,_id',
            'payment_amount' => 'required|numeric|min:0',
            'change_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'lines' => 'nullable|array',
            'lines.*.product_id' => 'required|exists:products,_id',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'] ?? [];
            unset($validated['lines']);

            $validated['created_by'] = auth()->id();

            $transaction = PosTransaction::create($validated);

            foreach ($linesData as $index => $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                $transaction->lines()->create([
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

            return redirect()->route('admin.erp.pos.transactions.show', $transaction)
                ->with('success', 'POS Transaction created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create POS Transaction: '.$e->getMessage());
        }
    }

    public function show(PosTransaction $transaction)
    {
        $transaction->load(['paymentMethod', 'invoice']);

        return view('admin.erp.pos.transactions.show', compact('transaction'));
    }

    public function destroy(PosTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return back()->with('error', 'Only pending transactions can be deleted.');
        }

        $transaction->lines()->delete();
        $transaction->delete();

        return redirect()->route('admin.erp.pos.transactions.index')
            ->with('success', 'POS Transaction deleted successfully.');
    }

    public function void(Request $request, PosTransaction $transaction)
    {
        if (! in_array($transaction->status, ['pending', 'completed'])) {
            return back()->with('error', 'Only pending or completed transactions can be voided.');
        }

        $transaction->update([
            'status' => 'void',
            'void_reason' => $request->get('reason'),
            'voided_by' => auth()->id(),
            'voided_at' => now(),
        ]);

        return back()->with('success', 'POS Transaction voided successfully.');
    }

    public function refund(Request $request, PosTransaction $transaction)
    {
        if ($transaction->type !== 'sale' || $transaction->status !== 'completed') {
            return back()->with('error', 'Only completed sale transactions can be refunded.');
        }

        $validated = $request->validate([
            'refund_amount' => 'required|numeric|min:0.01|max:'.$transaction->total_amount,
            'payment_method_id' => 'required|exists:payment_methods,_id',
            'reason' => 'required|string',
        ]);

        DB::beginTransaction();
        try {
            $refund = PosTransaction::create([
                'company_id' => $transaction->company_id,
                'customer_id' => $transaction->customer_id,
                'transaction_number' => 'REF-'.$transaction->transaction_number,
                'transaction_date' => now()->toDateString(),
                'type' => 'refund',
                'status' => 'completed',
                'subtotal' => -$validated['refund_amount'],
                'tax_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => -$validated['refund_amount'],
                'payment_method_id' => $validated['payment_method_id'],
                'payment_amount' => -$validated['refund_amount'],
                'change_amount' => 0,
                'notes' => 'Refund for '.$transaction->transaction_number.': '.$validated['reason'],
                'refunded_transaction_id' => $transaction->_id,
                'created_by' => auth()->id(),
            ]);

            DB::commit();

            return back()->with('success', 'Refund processed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to process refund: '.$e->getMessage());
        }
    }
}
