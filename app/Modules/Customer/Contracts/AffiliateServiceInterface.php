<?php

namespace App\Modules\Customer\Contracts;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface AffiliateServiceInterface
{
    public function enroll(Customer $customer, ?float $commissionRate = null, string $status = 'active'): Affiliate;

    public function generateCode(Customer $customer): string;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Affiliate $affiliate, array $data): Affiliate;

    public function delete(Affiliate $affiliate): bool;

    public function recordClick(Affiliate $affiliate): void;

    public function findActiveByCode(string $code): ?Affiliate;

    public function findByCustomer(Customer $customer): ?Affiliate;

    public function getCustomerCommissions(Affiliate $affiliate, int $perPage = 10): LengthAwarePaginator;

    /**
     * @return array<string, mixed>
     */
    public function customerStats(Affiliate $affiliate): array;

    public function attributeOrder(Order $order): ?AffiliateCommission;

    public function approve(AffiliateCommission $commission): AffiliateCommission;

    public function reject(AffiliateCommission $commission): AffiliateCommission;

    public function markPaid(AffiliateCommission $commission, ?string $reference = null): AffiliateCommission;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data): void;

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array;

    /**
     * @return array<string, mixed>
     */
    public function stats(): array;

    public function getAffiliates(?string $search = null, ?string $status = null): LengthAwarePaginator;

    public function getCommissions(?string $status = null): LengthAwarePaginator;

    public function bulkApprove(): int;

    public function bulkMarkPaid(?string $reference = null): int;

    /**
     * @return array<string, mixed>
     */
    public function commissionStatuses(): array;

    /**
     * @return array<string, mixed>
     */
    public function dailyCommissionsChart(int $days = 30): array;

    public function getCustomersForSelect(): Collection;
}
