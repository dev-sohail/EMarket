<?php

namespace App\Modules\Erp\Contracts;

use App\Models\JournalEntry;

interface JournalServiceInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createJournalEntry(string $companyId, array $data): JournalEntry;

    public function postJournalEntry(string $entryId): JournalEntry;

    public function reverseJournalEntry(string $entryId, string $reason): JournalEntry;

    public function getTrialBalance(string $companyId, string $fromDate, string $toDate, ?string $currency = 'PKR'): array;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSalesInvoiceEntry(string $companyId, array $data): JournalEntry;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPurchaseBillEntry(string $companyId, array $data): JournalEntry;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPaymentReceivedEntry(string $companyId, array $data): JournalEntry;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPaymentMadeEntry(string $companyId, array $data): JournalEntry;
}
