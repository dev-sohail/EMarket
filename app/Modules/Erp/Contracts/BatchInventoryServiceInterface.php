<?php

namespace App\Modules\Erp\Contracts;

use App\Models\Batch;
use App\Models\StockMovement;

interface BatchInventoryServiceInterface
{
    /**
     * @param  array<string, mixed>|null  $serialNumbers
     */
    public function receiveStock(
        string $companyId,
        string $productId,
        ?string $variantId,
        string $locationId,
        int $quantity,
        float $unitCost,
        ?string $batchNumber = null,
        ?string $supplierId = null,
        ?string $grnId = null,
        ?string $refType = null,
        ?string $refId = null,
        ?array $serialNumbers = null,
        ?string $expiryDate = null
    ): array;

    public function issueStock(
        string $companyId,
        string $productId,
        ?string $variantId,
        string $locationId,
        int $quantity,
        ?float $unitPrice = null,
        ?string $batchId = null,
        ?string $refType = null,
        ?string $refId = null,
        ?string $toLocationId = null
    ): StockMovement;

    public function transferStock(
        string $companyId,
        string $productId,
        ?string $variantId,
        string $fromLocationId,
        string $toLocationId,
        int $quantity,
        ?string $batchId = null
    ): array;

    public function getAvailableStock(
        string $companyId,
        string $productId,
        ?string $variantId = null,
        ?string $locationId = null,
        ?string $batchId = null
    ): int;

    public function getStockByBatch(
        string $companyId,
        string $productId,
        ?string $variantId = null,
        ?string $locationId = null
    ): array;

    /**
     * @param  array<string, mixed>|null  $serialNumbers
     */
    public function createBatchFromGrn(
        string $companyId,
        string $productId,
        ?string $variantId,
        string $batchNumber,
        int $quantity,
        float $unitCost,
        ?string $supplierId,
        string $grnId,
        ?array $serialNumbers = null,
        ?string $expiryDate = null
    ): Batch;

    public function getStockValuation(string $companyId, ?string $locationId = null): array;
}
