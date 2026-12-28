<?php

namespace App\Modules\Erp\Services\Accounting;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Modules\Erp\Contracts\JournalServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalService implements JournalServiceInterface
{
    public function __construct(
        protected JournalEntry $journalEntryModel,
        protected JournalLine $journalLineModel,
        protected Account $accountModel
    ) {}

    /**
     * Create a new journal entry with lines
     */
    public function createJournalEntry(
        string $companyId,
        array $data
    ): JournalEntry {
        return DB::transaction(function () use ($companyId, $data) {
            $lines = $data['lines'] ?? [];

            // Validate that debits equal credits
            $totalDebit = collect($lines)->sum('debit');
            $totalCredit = collect($lines)->sum('credit');

            if (abs($totalDebit - $totalCredit) > 0.0001) {
                throw ValidationException::withMessages([
                    'lines' => 'Total debits must equal total credits',
                ]);
            }

            // Get next entry number
            $entryNumber = $this->getNextEntryNumber($companyId);

            $entry = $this->journalEntryModel->create([
                'company_id' => $companyId,
                'entry_number' => $entryNumber,
                'entry_date' => $data['entry_date'] ?? now()->toDateString(),
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'reference_line_id' => $data['reference_line_id'] ?? null,
                'description' => $data['description'] ?? '',
                'memo' => $data['memo'] ?? null,
                'status' => 'draft',
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'currency' => $data['currency'] ?? 'PKR',
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'posted_by' => auth()->id(),
            ]);

            foreach ($lines as $index => $line) {
                $this->journalLineModel->create([
                    'journal_entry_id' => $entry->_id,
                    'account_id' => $line['account_id'],
                    'description' => $line['description'] ?? '',
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'currency' => $line['currency'] ?? 'PKR',
                    'exchange_rate' => $line['exchange_rate'] ?? 1,
                    'dimension1_id' => $line['dimension1_id'] ?? null,
                    'dimension2_id' => $line['dimension2_id'] ?? null,
                ]);
            }

            return $entry->load('lines.account');
        });
    }

    /**
     * Post a journal entry (change status to posted)
     */
    public function postJournalEntry(string $entryId): JournalEntry
    {
        return DB::transaction(function () use ($entryId) {
            $entry = $this->journalEntryModel->findOrFail($entryId);

            if ($entry->status !== 'draft') {
                throw ValidationException::withMessages([
                    'entry' => 'Only draft entries can be posted',
                ]);
            }

            // Validate again before posting
            $totalDebit = $entry->lines->sum('debit');
            $totalCredit = $entry->lines->sum('credit');

            if (abs($totalDebit - $totalCredit) > 0.0001) {
                throw ValidationException::withMessages([
                    'entry' => 'Debits and credits do not balance',
                ]);
            }

            $entry->update([
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id(),
            ]);

            return $entry->fresh();
        });
    }

    /**
     * Reverse a posted journal entry
     */
    public function reverseJournalEntry(string $entryId, string $reason): JournalEntry
    {
        return DB::transaction(function () use ($entryId, $reason) {
            $original = $this->journalEntryModel->findOrFail($entryId);

            if ($original->status !== 'posted') {
                throw ValidationException::withMessages([
                    'entry' => 'Only posted entries can be reversed',
                ]);
            }

            $reversalLines = $original->lines->map(function ($line) {
                return [
                    'account_id' => $line->account_id,
                    'description' => 'Reversal: '.($line->description ?? ''),
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'currency' => $line->currency,
                    'exchange_rate' => $line->exchange_rate,
                ];
            })->toArray();

            $reversal = $this->createJournalEntry($original->company_id, [
                'entry_date' => now()->toDateString(),
                'reference_type' => JournalEntry::class,
                'reference_id' => $original->_id,
                'description' => "Reversal of {$original->entry_number}: {$reason}",
                'lines' => $reversalLines,
                'currency' => $original->currency,
                'exchange_rate' => $original->exchange_rate,
            ]);

            $this->postJournalEntry($reversal->_id);

            return $reversal;
        });
    }

    /**
     * Get trial balance
     */
    public function getTrialBalance(
        string $companyId,
        string $fromDate,
        string $toDate,
        ?string $currency = 'PKR'
    ): array {
        $lines = $this->journalLineModel
            ->whereHas('journalEntry', function ($q) use ($companyId, $fromDate, $toDate) {
                $q->where('company_id', $companyId)
                    ->where('status', 'posted')
                    ->whereBetween('entry_date', [$fromDate, $toDate]);
            })
            ->with('account')
            ->get();

        $balances = [];
        foreach ($lines as $line) {
            $accountCode = $line->account->code;
            if (! isset($balances[$accountCode])) {
                $balances[$accountCode] = [
                    'account' => $line->account,
                    'debit' => 0,
                    'credit' => 0,
                    'balance' => 0,
                ];
            }
            $balances[$accountCode]['debit'] += $line->debit;
            $balances[$accountCode]['credit'] += $line->credit;
            $balances[$accountCode]['balance'] = $balances[$accountCode]['debit'] - $balances[$accountCode]['credit'];
        }

        return array_values($balances);
    }

    /**
     * Get next entry number
     */
    protected function getNextEntryNumber(string $companyId): string
    {
        $year = now()->year;
        $prefix = "JE-{$year}-";

        $last = $this->journalEntryModel
            ->where('company_id', $companyId)
            ->where('entry_number', 'like', $prefix.'%')
            ->orderBy('entry_number', 'desc')
            ->value('entry_number');

        if ($last) {
            $num = (int) str_replace($prefix, '', $last);

            return $prefix.str_pad($num + 1, 6, '0', STR_PAD_LEFT);
        }

        return $prefix.'000001';
    }

    /**
     * Auto-create journal entry for sales invoice
     */
    public function createSalesInvoiceEntry(
        string $companyId,
        array $data
    ): JournalEntry {
        $lines = [];

        // Debit: Accounts Receivable / Customer
        $lines[] = [
            'account_id' => $data['ar_account_id'],
            'debit' => $data['total_amount'],
            'credit' => 0,
            'description' => "Invoice {$data['invoice_number']} - {$data['customer_name']}",
        ];

        // Credit: Sales Revenue
        $lines[] = [
            'account_id' => $data['sales_account_id'],
            'debit' => 0,
            'credit' => $data['subtotal'],
            'description' => "Sales Revenue - Invoice {$data['invoice_number']}",
        ];

        // Credit: Tax (if applicable)
        if ($data['tax_amount'] > 0) {
            $lines[] = [
                'account_id' => $data['tax_account_id'],
                'debit' => 0,
                'credit' => $data['tax_amount'],
                'description' => "Tax - Invoice {$data['invoice_number']}",
            ];
        }

        // Debit: Discount (if applicable)
        if ($data['discount_amount'] > 0) {
            $lines[] = [
                'account_id' => $data['discount_account_id'],
                'debit' => $data['discount_amount'],
                'credit' => 0,
                'description' => "Discount - Invoice {$data['invoice_number']}",
            ];
        }

        return $this->createJournalEntry($companyId, [
            'entry_date' => $data['invoice_date'],
            'reference_type' => 'invoice',
            'reference_id' => $data['invoice_id'],
            'description' => "Sales Invoice {$data['invoice_number']}",
            'lines' => $lines,
            'currency' => $data['currency'] ?? 'PKR',
        ]);
    }

    /**
     * Auto-create journal entry for purchase bill
     */
    public function createPurchaseBillEntry(
        string $companyId,
        array $data
    ): JournalEntry {
        $lines = [];

        // Debit: Inventory / Purchases
        $lines[] = [
            'account_id' => $data['purchase_account_id'],
            'debit' => $data['subtotal'],
            'credit' => 0,
            'description' => "Purchases - Bill {$data['bill_number']}",
        ];

        // Debit: Tax (if applicable)
        if ($data['tax_amount'] > 0) {
            $lines[] = [
                'account_id' => $data['tax_account_id'],
                'debit' => $data['tax_amount'],
                'credit' => 0,
                'description' => "Input Tax - Bill {$data['bill_number']}",
            ];
        }

        // Credit: Accounts Payable / Supplier
        $lines[] = [
            'account_id' => $data['ap_account_id'],
            'debit' => 0,
            'credit' => $data['total_amount'],
            'description' => "Bill {$data['bill_number']} - {$data['supplier_name']}",
        ];

        // Debit: Discount (if applicable)
        if ($data['discount_amount'] > 0) {
            $lines[] = [
                'account_id' => $data['discount_account_id'],
                'debit' => $data['discount_amount'],
                'credit' => 0,
                'description' => "Purchase Discount - Bill {$data['bill_number']}",
            ];
        }

        return $this->createJournalEntry($companyId, [
            'entry_date' => $data['bill_date'],
            'reference_type' => 'bill',
            'reference_id' => $data['bill_id'],
            'description' => "Purchase Bill {$data['bill_number']}",
            'lines' => $lines,
            'currency' => $data['currency'] ?? 'PKR',
        ]);
    }

    /**
     * Auto-create journal entry for payment received
     */
    public function createPaymentReceivedEntry(
        string $companyId,
        array $data
    ): JournalEntry {
        $lines = [];

        // Debit: Bank / Cash
        $lines[] = [
            'account_id' => $data['bank_account_id'],
            'debit' => $data['amount'],
            'credit' => 0,
            'description' => "Payment received - {$data['payment_number']}",
        ];

        // Credit: Accounts Receivable / Customer
        $lines[] = [
            'account_id' => $data['ar_account_id'],
            'debit' => 0,
            'credit' => $data['amount'],
            'description' => "Payment from customer - {$data['payment_number']}",
        ];

        return $this->createJournalEntry($companyId, [
            'entry_date' => $data['payment_date'],
            'reference_type' => 'payment',
            'reference_id' => $data['payment_id'],
            'description' => "Payment Received {$data['payment_number']}",
            'lines' => $lines,
            'currency' => $data['currency'] ?? 'PKR',
        ]);
    }

    /**
     * Auto-create journal entry for payment made
     */
    public function createPaymentMadeEntry(
        string $companyId,
        array $data
    ): JournalEntry {
        $lines = [];

        // Debit: Accounts Payable / Supplier
        $lines[] = [
            'account_id' => $data['ap_account_id'],
            'debit' => $data['amount'],
            'credit' => 0,
            'description' => "Payment to supplier - {$data['payment_number']}",
        ];

        // Credit: Bank / Cash
        $lines[] = [
            'account_id' => $data['bank_account_id'],
            'debit' => 0,
            'credit' => $data['amount'],
            'description' => "Payment made - {$data['payment_number']}",
        ];

        return $this->createJournalEntry($companyId, [
            'entry_date' => $data['payment_date'],
            'reference_type' => 'payment',
            'reference_id' => $data['payment_id'],
            'description' => "Payment Made {$data['payment_number']}",
            'lines' => $lines,
            'currency' => $data['currency'] ?? 'PKR',
        ]);
    }
}
