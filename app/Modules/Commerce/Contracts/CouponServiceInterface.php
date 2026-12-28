<?php

namespace App\Modules\Commerce\Contracts;

use App\Models\Cart;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Collection;

interface CouponServiceInterface
{
    public function validate(string $code, Cart $cart, ?string $customerId = null): array;

    public function apply(string $code, Cart $cart, ?string $customerId = null): array;

    public function recordUsage(Coupon $coupon, ?string $customerId, ?string $orderId): void;

    public function getByCode(string $code): ?Coupon;

    public function create(array $data): Coupon;

    public function update(string $id, array $data): Coupon;

    public function toAppTime($value): ?string;

    public function toAppTimeOrOld($value): ?string;

    public function delete(string $id): bool;

    public function getActive(): Collection;

    public function getAllCoupons(): Collection;

    public function getProductsForSelect();

    public function getCategoriesForSelect();

    public function toggleStatus(Coupon $coupon): Coupon;
}
