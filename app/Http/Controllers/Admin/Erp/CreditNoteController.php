<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Account;
use App\Models\Company;
use App\Models\CreditNote;
use App\Models\CreditNoteLine;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditNoteController extends BaseController
{
    public function index(Request $request)
    {
        $query = CreditNote::with(['invoice.customer', 'company', 'createdBy'])
            ->orderByDesc('created_at');

        if ($request->filled('customer_id')) {
            $query->whereHas('invoice', function ($q) use ($request) {
                $q->where('customer_id', $request->customer_id);
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('credit_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('credit_date', '<=', $request->date_to);
        }

        $creditNotes = $query->paginate(25)->withQueryString();
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $statuses = ['draft', 'issued', 'applied', 'cancelled'];

        return view('admin.erp.sales.credit-notes.index', compact('creditNotes', 'customers', 'statuses'));
    }

    public function create(Request $request)
    {
        $invoiceId = $request->get('invoice_id');

        $invoices = Invoice::with('customer')
            ->whereIn('status', ['sent', 'paid', 'partially_paid', 'overdue'])
            ->get(['_id', 'invoice_number', 'customer_id']);

        if ($invoiceId) {
            $invoices = $invoices->where('_id', $invoiceId);
        }

        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $accounts = Account::where('company_id', auth()->user()->company_id ?? Company::first()?->_id)
            ->where('is_active', true)
            ->where('is_control', false)
            ->get(['_id', 'code', 'name', 'type']);
        $reasons = ['return', 'damaged', 'wrong_item', 'price_dispute', 'discount', 'other'];

        return view('admin.erp.sales.credit-notes.create', compact('invoices', 'customers', 'companies', 'accounts', 'reasons', 'invoiceId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'invoice_id' => 'required|exists:invoices,_id',
            'credit_number' => 'required|string|max:50|unique:credit_notes,credit_number',
            'credit_date' => 'required|date',
            'reason' => 'required|in:return,damaged,wrong_item,price_dispute,discount,other',
            'status' => 'required|in:draft,issued,applied,cancelled',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.description' => 'required|string|max:255',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.account_id' => 'nullable|exists:accounts,_id',
        ]);

        DB::beginTransaction();
        try {
            $invoice = Invoice::findOrFail($validated['invoice_id']);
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

            $validated['customer_id'] = $invoice->customer_id;
            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = $discountAmount;
            $validated['total_amount'] = $subtotal - $discountAmount + $taxAmount;
            $validated['created_by'] = auth()->id();

            $creditNote = CreditNote::create($validated);

            foreach ($linesData as $index => $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                CreditNoteLine::create([
                    'credit_note_id' => $creditNote->_id,
                    'sequence' => $index + 1,
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'] ?? 0,
                    'discount_amount' => $lineDiscount,
                    'tax_percent' => $line['tax_percent'] ?? 0,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTaxable + $lineTax,
                    'account_id' => $line['account_id'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.credit-notes.show', $creditNote)
                ->with('success', 'Credit Note created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Credit Note: '.$e->getMessage());
        }
    }

    public function show(CreditNote $creditNote)
    {
        $creditNote->load(['invoice.customer', 'company', 'createdBy', 'lines.account', 'refunds']);

        return view('admin.erp.sales.credit-notes.show', compact('creditNote'));
    }

    public function edit(CreditNote $creditNote)
    {
        if (! in_array($creditNote->status, ['draft'])) {
            return back()->with('error', 'Only draft credit notes can be edited.');
        }

        $invoices = Invoice::with('customer')
            ->whereIn('status', ['sent', 'paid', 'partially_paid', 'overdue'])
            ->get(['_id', 'invoice_number', 'customer_id']);
        $customers = Customer::where('is_active', true)->get(['_id', 'name', 'email']);
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $accounts = Account::where('company_id', $creditNote->company_id)
            ->where('is_active', true)
            ->where('is_control', false)
            ->get(['_id', 'code', 'name', 'type']);
        $reasons = ['return', 'damaged', 'wrong_item', 'price_dispute', 'discount', 'other'];

        $creditNote->load('lines.account');

        return view('admin.erp.sales.credit-notes.edit', compact('creditNote', 'invoices', 'customers', 'companies', 'accounts', 'reasons'));
    }

    public function update(Request $request, CreditNote $creditNote)
    {
        if (! in_array($creditNote->status, ['draft'])) {
            return back()->with('error', 'Only draft credit notes can be updated.');
        }

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'invoice_id' => 'required|exists:invoices,_id',
            'credit_number' => 'required|string|max:50|unique:credit_notes,credit_number,'.$creditNote->_id.',_id',
            'credit_date' => 'required|date',
            'reason' => 'required|in:return,damaged,wrong_item,price_dispute,discount,other',
            'status' => 'required|in:draft,issued,applied,cancelled',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.description' => 'required|string|max:255',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0',
            'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.tax_percent' => 'nullable|numeric|min:0|max:100',
            'lines.*.account_id' => 'nullable|exists:accounts,_id',
        ]);

        DB::beginTransaction();
        try {
            $invoice = Invoice::findOrFail($validated['invoice_id']);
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

            $validated['customer_id'] = $invoice->customer_id;
            $validated['subtotal'] = $subtotal;
            $validated['tax_amount'] = $taxAmount;
            $validated['discount_amount'] = $discountAmount;
            $validated['total_amount'] = $subtotal - $discountAmount + $taxAmount;

            $creditNote->update($validated);

            $creditNote->lines()->delete();

            foreach ($linesData as $index => $line) {
                $lineSubtotal = $line['quantity'] * $line['unit_price'];
                $lineDiscount = $lineSubtotal * ($line['discount_percent'] ?? 0) / 100;
                $lineTaxable = $lineSubtotal - $lineDiscount;
                $lineTax = $lineTaxable * ($line['tax_percent'] ?? 0) / 100;

                CreditNoteLine::create([
                    'credit_note_id' => $creditNote->_id,
                    'sequence' => $index + 1,
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'] ?? 0,
                    'discount_amount' => $lineDiscount,
                    'tax_percent' => $line['tax_percent'] ?? 0,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTaxable + $lineTax,
                    'account_id' => $line['account_id'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.erp.sales.credit-notes.show', $creditNote)
                ->with('success', 'Credit Note updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Credit Note: '.$e->getMessage());
        }
    }

    public function destroy(CreditNote $creditNote)
    {
        if (! in_array($creditNote->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Only draft or cancelled credit notes can be deleted.');
        }

        $creditNote->lines()->delete();
        $creditNote->delete();

        return redirect()->route('admin.erp.sales.credit-notes.index')
            ->with('success', 'Credit Note deleted successfully.');
    }

    public function issue(Request $request, CreditNote $creditNote)
    {
        if ($creditNote->status !== 'draft') {
            return back()->with('error', 'Only draft credit notes can be issued.');
        }

        $creditNote->update(['status' => 'issued', 'issued_at' => now()]);

        return back()->with('success', 'Credit Note issued.');
    }

    public function apply(Request $request, CreditNote $creditNote)
    {
        if ($creditNote->status !== 'issued') {
            return back()->with('error', 'Only issued credit notes can be applied.');
        }

        // Apply credit note to invoice
        $invoice = $creditNote->invoice;

        $amountToApply = min($creditNote->total_amount, $invoice->balance_amount);

        Payment::create([
            'company_id' => $invoice->company_id,
            'invoice_id' => $invoice->_id,
            'credit_note_id' => $creditNote->_id,
            'customer_id' => $invoice->customer_id,
            'payment_type' => 'receivable',
            'payment_date' => now()->toDateString(),
            'amount' => $amountToApply,
            'currency' => $invoice->currency,
            'exchange_rate' => $invoice->exchange_rate,
            'reference' => 'CN-'.$creditNote->credit_number,
            'notes' => 'Credit note applied: '.$creditNote->reason,
            'status' => 'completed',
            'created_by' => auth()->id(),
        ]);

        $newPaid = $invoice->paid_amount + $amountToApply;
        $newBalance = $invoice->total_amount - $newPaid;

        $invoice->update([
            'paid_amount' => $newPaid,
            'balance_amount' => $newBalance,
            'status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
        ]);

        $creditNote->update([
            'status' => 'applied',
            'applied_at' => now(),
            'applied_amount' => $amountToApply,
        ]);

        return back()->with('success', 'Credit Note applied to invoice.');
    }
}
