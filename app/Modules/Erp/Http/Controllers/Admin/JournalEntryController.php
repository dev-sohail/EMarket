<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Account;
use App\Models\Company;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends BaseController
{
    protected const STATUSES = ['draft', 'posted', 'reversed'];

    public function index(Request $request)
    {
        $query = JournalEntry::with(['company'])
            ->orderByDesc('entry_date')
            ->orderByDesc('created_at');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('entry_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('entry_date', '<=', $request->date_to);
        }

        $journalEntries = $query->paginate(25)->withQueryString();
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $statuses = self::STATUSES;

        return view('admin.erp.accounting.journal-entries.index', compact('journalEntries', 'companies', 'statuses'));
    }

    public function create()
    {
        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $accounts = Account::where('is_active', true)
            ->where('is_control', false)
            ->whereHas('company', fn ($q) => $q->where('is_active', true))
            ->orderBy('code')
            ->get(['_id', 'code', 'name', 'type']);

        return view('admin.erp.accounting.journal-entries.create', compact('companies', 'accounts'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateEntry($request);

        $totalDebits = collect($validated['lines'])->sum('debit');
        $totalCredits = collect($validated['lines'])->sum('credit');

        if (abs($totalDebits - $totalCredits) > 0.01) {
            return back()->withInput()->with('error', 'Total debits must equal total credits.');
        }

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $journalEntry = JournalEntry::create($validated);
            $this->createLines($journalEntry, $linesData);

            DB::commit();

            return redirect()->route('admin.erp.accounting.journal-entries.show', $journalEntry)
                ->with('success', 'Journal Entry created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create Journal Entry.');
        }
    }

    public function show(JournalEntry $journalEntry)
    {
        $journalEntry->load(['company', 'lines.account']);

        return view('admin.erp.accounting.journal-entries.show', compact('journalEntry'));
    }

    public function edit(JournalEntry $journalEntry)
    {
        if ($journalEntry->status !== 'draft') {
            return back()->with('error', 'Only draft journal entries can be edited.');
        }

        $companies = Company::where('is_active', true)->get(['_id', 'name']);
        $accounts = Account::where('is_active', true)
            ->where('is_control', false)
            ->whereHas('company', fn ($q) => $q->where('is_active', true))
            ->orderBy('code')
            ->get(['_id', 'code', 'name', 'type']);

        $journalEntry->load('lines.account');

        return view('admin.erp.accounting.journal-entries.edit', compact('journalEntry', 'companies', 'accounts'));
    }

    public function update(Request $request, JournalEntry $journalEntry)
    {
        if ($journalEntry->status !== 'draft') {
            return back()->with('error', 'Only draft journal entries can be updated.');
        }

        $validated = $this->validateEntry($request);

        $totalDebits = collect($validated['lines'])->sum('debit');
        $totalCredits = collect($validated['lines'])->sum('credit');

        if (abs($totalDebits - $totalCredits) > 0.01) {
            return back()->withInput()->with('error', 'Total debits must equal total credits.');
        }

        DB::beginTransaction();
        try {
            $linesData = $validated['lines'];
            unset($validated['lines']);

            $journalEntry->update($validated);
            $journalEntry->lines()->delete();
            $this->createLines($journalEntry, $linesData);

            DB::commit();

            return redirect()->route('admin.erp.accounting.journal-entries.show', $journalEntry)
                ->with('success', 'Journal Entry updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update Journal Entry.');
        }
    }

    public function destroy(JournalEntry $journalEntry)
    {
        if ($journalEntry->status !== 'draft') {
            return back()->with('error', 'Only draft journal entries can be deleted.');
        }

        $journalEntry->lines()->delete();
        $journalEntry->delete();

        return redirect()->route('admin.erp.accounting.journal-entries.index')
            ->with('success', 'Journal Entry deleted successfully.');
    }

    public function post(JournalEntry $journalEntry)
    {
        if ($journalEntry->status !== 'draft') {
            return back()->with('error', 'Only draft journal entries can be posted.');
        }

        $journalEntry->update([
            'status' => 'posted',
            'posted_by' => auth()->id(),
            'posted_at' => now(),
        ]);

        return back()->with('success', 'Journal Entry posted successfully.');
    }

    public function reverse(Request $request, JournalEntry $journalEntry)
    {
        if ($journalEntry->status !== 'posted') {
            return back()->with('error', 'Only posted journal entries can be reversed.');
        }

        $reversalDate = $request->get('reversal_date', now()->toDateString());

        DB::beginTransaction();
        try {
            $reversal = JournalEntry::create([
                'company_id' => $journalEntry->company_id,
                'ref_type' => 'journal_entry',
                'ref_id' => $journalEntry->_id,
                'memo' => 'Reversal of '.$journalEntry->memo,
                'entry_date' => $reversalDate,
                'status' => 'posted',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
            ]);

            foreach ($journalEntry->lines as $line) {
                JournalLine::create([
                    'journal_entry_id' => $reversal->_id,
                    'account_id' => $line->account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'currency' => $line->currency,
                    'exchange_rate' => $line->exchange_rate,
                    'description' => $line->description,
                ]);
            }

            $journalEntry->update([
                'status' => 'reversed',
                'reversed_by' => auth()->id(),
                'reversed_at' => now(),
            ]);

            DB::commit();

            return back()->with('success', 'Journal Entry reversed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to reverse Journal Entry.');
        }
    }

    private function validateEntry(Request $request): array
    {
        return $request->validate([
            'company_id' => 'required|exists:companies,_id',
            'ref_type' => 'required|string|max:50',
            'ref_id' => 'nullable|string|max:36',
            'memo' => 'nullable|string',
            'entry_date' => 'required|date',
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:accounts,_id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:255',
        ]);
    }

    private function createLines(JournalEntry $journalEntry, array $lines): void
    {
        foreach ($lines as $line) {
            JournalLine::create([
                'journal_entry_id' => $journalEntry->_id,
                'account_id' => $line['account_id'],
                'debit' => $line['debit'] ?? 0,
                'credit' => $line['credit'] ?? 0,
                'currency' => 'PKR',
                'exchange_rate' => 1,
                'description' => $line['description'] ?? null,
            ]);
        }
    }
}
