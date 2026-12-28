<?php

namespace App\Modules\Erp\Contracts;

use App\Models\Inventory;

interface InventoryServiceInterface
{
    public function getStock(?string $productId, ?string $variantId): Inventory;

    public function getAvailableStock(?string $productId, ?string $variantId): int;

    public function deductStock(
        string $productId,
        ?string $variantId,
        int $quantity,
        ?string $orderId = null,
        int $reservedByCaller = 0
    ): Inventory;

    public function reserveStock(
        string $productId,
        ?string $variantId,
        int $quantity,
        ?string $cartItemId = null
    ): Inventory;

    public function releaseStock(
        string $productId,
        ?string $variantId,
        int $quantity,
        ?string $cartItemId = null
    ): Inventory;

    public function restoreStock(
        string $productId,
        ?string $variantId,
        int $quantity,
        ?string $orderId = null
    ): Inventory;

    public function adjustStock(
        string $productId,
        ?string $variantId,
        int $quantity,
        ?string $note = null
    ): Inventory;

    public function getLowStock();

    public function getLowStockCount(): int;

    public function getLowStockProducts(int $limit = 5);

    public function getMovements(string $productId, ?string $variantId = null);
}
