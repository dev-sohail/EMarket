<?php

namespace App\Modules\Commerce\Contracts;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderServiceInterface
{
    public function verifyOrder(string $orderId): array;

    public function markReadyForFulfillment(string $orderId): Order;

    public function generateShippingLabel(string $orderId): array;

    public function generateReceipt(string $orderId): array;

    public function getSummaryStats(): array;

    public function getAll(array $filters = []): LengthAwarePaginator;

    public function getById(string $id): Order;

    public function getByNumber(string $number): Order;

    public function updateStatus(string $orderId, string $status, ?string $note = null): Order;

    public function cancel(string $orderId, ?string $note = null): Order;

    public function getOrdersCountForDate(Carbon $date): int;

    public function getRevenueForDate(Carbon $date): float;

    public function getRevenueForMonth(Carbon $date): float;

    public function getPendingOrdersCount(): int;

    public function getRecentOrders(int $limit = 10);

    public function getOrdersCountByStatus(): array;

    public function getCustomerOrders(string $customerId): LengthAwarePaginator;

    public function createCustomerFromUser($user);

    public function getStatusHistory(string $orderId);
}
