<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\BankAccount;
use App\Models\Bill;
use App\Models\Company;
use App\Models\CreditNote;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends BaseController
{
    public function index(Request $request)
    {
        $query = Payment::with(['company', 'customer', 'supplier', 'invoice', 'bill', 'creditNote', 'paymentMethod', 'bankAccount', 'createdBy'])
            ->orderByDesc('payment_date')
            ->orderByDesc('created_at');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->payment_method_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        $payments = $query->paginate(25)->withQueryString();
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $paymentMethods = PaymentMethod::where('is_active', true)->get(['_id', 'name', 'code']);
        $paymentTypes = ['receivable', 'payable', 'refund', 'advance', 'adjustment'];
        $statuses = ['pending', 'completed', 'failed', 'cancelled', 'refunded'];

        return view('admin.erp.master-data.payments.index', compact('payments', 'companies', 'paymentMethods', 'paymentTypes', 'statuses'));
    }

    public function create()
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $suppliers = Supplier::where('is_active', true)->get(['_id', 'name', 'code']);
        $invoices = Invoice::whereIn('status', ['sent', 'partially_paid', 'overdue'])->with('customer')->get(['_id', 'invoice_number', 'customer_id']);
        $bills = Bill::whereIn('status', ['approved', 'partially_paid', 'overdue'])->with('supplier')->get(['_id', 'bill_number', 'supplier_id']);
        $creditNotes = CreditNote::where('status', 'issued')->with('invoice.customer')->get(['_id', 'cn_number', 'invoice_id', 'total_amount']);
        $paymentMethods = PaymentMethod::where('is_active', true)->get(['_id', 'name', 'code']);
        $bankAccounts = BankAccount::where('is_active', true)->with('company')->get(['_id', 'account_title', 'account_number', 'bank_name']);
        $paymentTypes = ['receivable', 'payable', 'refund', 'advance', 'adjustment'];

        return view('admin.erp.master-data.payments.create', compact('companies', 'customers', 'suppliers', 'invoices', 'bills', 'creditNotes', 'paymentMethods', 'bankAccounts', 'paymentTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'payment_type' => 'required|in:receivable,payable,refund,advance,adjustment',
            'customer_id' => 'nullable|exists:customers,_id',
            'supplier_id' => 'nullable|exists:suppliers,_id',
            'invoice_id' => 'nullable|exists:invoices,_id',
            'bill_id' => 'nullable|exists:bills,_id',
            'credit_note_id' => 'nullable|exists:credit_notes,_id',
            'payment_method_id' => 'required|exists:payment_methods,_id',
            'bank_account_id' => 'nullable|exists:bank_accounts,_id',
            'payment_number' => 'required|string|max:50|unique:payments,payment_number',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:pending,completed,failed,cancelled,refunded',
        ]);

        // Validate based on payment type
        if (in_array($validated['payment_type'], ['receivable', 'refund'])) {
            $request->validate(['customer_id' => 'required|exists:customers,_id']);
        } elseif (in_array($validated['payment_type'], ['payable'])) {
            $request->validate(['supplier_id' => 'required|exists:suppliers,_id']);
        }

        DB::beginTransaction();
        try {
            $validated['created_by'] = auth()->id();

            // If paying an invoice/bill, validate amount doesn't exceed balance
            if ($validated['invoice_id']) {
                $invoice = Invoice::findOrFail($validated['invoice_id']);
                if ($validated['amount'] > $invoice->balance_amount) {
                    return back()->withInput()->with('error', 'Payment amount exceeds invoice balance.');
                }
            }

            if ($validated['bill_id']) {
                $bill = Bill::findOrFail($validated['bill_id']);
                if ($validated['amount'] > $bill->balance_amount) {
                    return back()->withInput()->with('error', 'Payment amount exceeds bill balance.');
                }
            }

            $payment = Payment::create($validated);

            // Update related document balances
            if ($validated['invoice_id']) {
                $invoice = Invoice::findOrFail($validated['invoice_id']);
                $newPaid = $invoice->paid_amount + $validated['amount'];
                $newBalance = $invoice->total_amount - $newPaid;
                $invoice->update([
                    'paid_amount' => $newPaid,
                    'balance_amount' => $newBalance,
                    'status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
                ]);
            }

            if ($validated['bill_id']) {
                $bill = Bill::findOrFail($validated['bill_id']);
                $newPaid = $bill->paid_amount + $validated['amount'];
                $newBalance = $bill->total_amount - $newPaid;
                $bill->update([
                    'paid_amount' => $newPaid,
                    'balance_amount' => $newBalance,
                    'status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
                ]);
            }

            if ($validated['credit_note_id']) {
                $creditNote = CreditNote::findOrFail($validated['credit_note_id']);
                $creditNote->update([
                    'status' => 'applied',
                    'applied_at' => now(),
                    'applied_amount' => $validated['amount'],
                ]);
            }

            // Update bank account balance
            if ($validated['bank_account_id']) {
                $bankAccount = BankAccount::findOrFail($validated['bank_account_id']);
                $adjustment = in_array($validated['payment_type'], ['receivable', 'advance']) ? $validated['amount'] : -$validated['amount'];
                $bankAccount->increment('current_balance', $adjustment);
            }

            DB::commit();

            return redirect()->route('admin.erp.master-data.payments.show', $payment)
                ->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to record Payment: '.$e->getMessage());
        }
    }

    public function show(Payment $payment)
    {
        $payment->load(['company', 'customer', 'supplier', 'invoice', 'bill', 'creditNote', 'paymentMethod', 'bankAccount', 'createdBy']);

        return view('admin.erp.master-data.payments.show', compact('payment'));
    }

    public function edit(Payment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only pending payments can be edited.');
        }

        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $suppliers = Supplier::where('is_active', true)->get(['_id', 'name', 'code']);
        $paymentMethods = PaymentMethod::where('is_active', true)->get(['_id', 'name', 'code']);
        $bankAccounts = BankAccount::where('is_active', true)->with('company')->get(['_id', 'account_title', 'account_number', 'bank_name']);
        $paymentTypes = ['receivable', 'payable', 'refund', 'advance', 'adjustment'];
        $statuses = ['pending', 'completed', 'failed', 'cancelled', 'refunded'];

        return view('admin.erp.master-data.payments.edit', compact('payment', 'companies', 'customers', 'suppliers', 'paymentMethods', 'bankAccounts', 'paymentTypes', 'statuses'));
    }

    public function update(Request $request, Payment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only pending payments can be updated.');
        }

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'payment_type' => 'required|in:receivable,payable,refund,advance,adjustment',
            'customer_id' => 'nullable|exists:customers,_id',
            'supplier_id' => 'nullable|exists:suppliers,_id',
            'invoice_id' => 'nullable|exists:invoices,_id',
            'bill_id' => 'nullable|exists:bills,_id',
            'credit_note_id' => 'nullable|exists:credit_notes,_id',
            'payment_method_id' => 'required|exists:payment_methods,_id',
            'bank_account_id' => 'nullable|exists:bank_accounts,_id',
            'payment_number' => 'required|string|max:50|unique:payments,payment_number,'.$payment->_id.',_id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:pending,completed,failed,cancelled,refunded',
        ]);

        DB::beginTransaction();
        try {
            $payment->update($validated);
            DB::commit();

            return redirect()->route('admin.erp.master-data.payments.show', $payment)
                ->with('success', 'Payment updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Payment: '.$e->getMessage());
        }
    }

    public function destroy(Payment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only pending payments can be deleted.');
        }

        $payment->delete();

        return redirect()->route('admin.erp.master-data.payments.index')
            ->with('success', 'Payment deleted successfully.');
    }

    public function complete(Request $request, Payment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only pending payments can be completed.');
        }

        DB::beginTransaction();
        try {
            $payment->update([
                'status' => 'completed',
                'completed_by' => auth()->id(),
                'completed_at' => now(),
            ]);

            // Update related document balances (same as store)
            if ($payment->invoice_id) {
                $invoice = Invoice::findOrFail($payment->invoice_id);
                $newPaid = $invoice->paid_amount + $payment->amount;
                $newBalance = $invoice->total_amount - $newPaid;
                $invoice->update([
                    'paid_amount' => $newPaid,
                    'balance_amount' => $newBalance,
                    'status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
                ]);
            }

            if ($payment->bill_id) {
                $bill = Bill::findOrFail($payment->bill_id);
                $newPaid = $bill->paid_amount + $payment->amount;
                $newBalance = $bill->total_amount - $newPaid;
                $bill->update([
                    'paid_amount' => $newPaid,
                    'balance_amount' => $newBalance,
                    'status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
                ]);
            }

            if ($payment->credit_note_id) {
                $creditNote = CreditNote::findOrFail($payment->credit_note_id);
                $creditNote->update([
                    'status' => 'applied',
                    'applied_at' => now(),
                    'applied_amount' => $payment->amount,
                ]);
            }

            // Update bank account balance
            if ($payment->bank_account_id) {
                $bankAccount = BankAccount::findOrFail($payment->bank_account_id);
                $adjustment = in_array($payment->payment_type, ['receivable', 'advance']) ? $payment->amount : -$payment->amount;
                $bankAccount->increment('current_balance', $adjustment);
            }

            DB::commit();

            return back()->with('success', 'Payment completed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to complete Payment: '.$e->getMessage());
        }
    }

    public function getInvoiceBalance(Request $request)
    {
        $invoiceId = $request->get('invoice_id');
        $invoice = Invoice::findOrFail($invoiceId);

        return response()->json([
            'balance_amount' => $invoice->balance_amount,
            'total_amount' => $invoice->grand_total,
            'paid_amount' => $invoice->grand_total - $invoice->balance_amount,
        ]);
    }

    public function getBillBalance(Request $request)
    {
        $billId = $request->get('bill_id');
        $bill = Bill::findOrFail($billId);

        return response()->json([
            'balance_amount' => $bill->total_amount - $bill->paid_amount,
            'total_amount' => $bill->total_amount,
            'paid_amount' => $bill->paid_amount,
        ]);
    }
}
