<?php

namespace App\Modules\Erp\Services\Inventory;

use App\Models\Batch;
use App\Models\Location;
use App\Models\Product;
use App\Models\StockMovement;
use App\Modules\Erp\Contracts\BatchInventoryServiceInterface;
use Illuminate\Support\Facades\DB;

class BatchInventoryService implements BatchInventoryServiceInterface
{
    public function __construct(
        protected Batch $batchModel,
        protected StockMovement $stockMovementModel,
        protected Location $locationModel
    ) {}

    /**
     * Receive stock into a location (from GRN, return, adjustment)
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
    ): array {
        return DB::transaction(function () use (
            $companyId,
            $productId,
            $variantId,
            $locationId,
            $quantity,
            $unitCost,
            $batchNumber,
            $supplierId,
            $grnId,
            $refType,
            $refId,
            $serialNumbers,
            $expiryDate
        ) {
            $batch = null;

            if ($batchNumber) {
                $batch = $this->batchModel->create([
                    'company_id' => $companyId,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'batch_number' => $batchNumber,
                    'serial_numbers' => $serialNumbers,
                    'received_date' => now()->toDateString(),
                    'expiry_date' => $expiryDate,
                    'unit_cost' => $unitCost,
                    'supplier_id' => $supplierId,
                    'grn_id' => $grnId,
                    'status' => 'available',
                ]);
            }

            $this->stockMovementModel->create([
                'company_id' => $companyId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'batch_id' => $batch?->_id,
                'location_id' => $locationId,
                'qty' => $quantity,
                'unit_cost' => $unitCost,
                'ref_type' => $refType ?? 'receipt',
                'ref_id' => $refId,
                'user_id' => auth()->id(),
            ]);

            return [
                'batch' => $batch,
                'movement' => $this->stockMovementModel->latest()->first(),
            ];
        });
    }

    /**
     * Issue stock from a location (to sale, transfer, adjustment)
     */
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
    ): StockMovement {
        return DB::transaction(function () use (
            $companyId,
            $productId,
            $variantId,
            $locationId,
            $quantity,
            $unitPrice,
            $batchId,
            $refType,
            $refId,
            $toLocationId
        ) {
            // If batch specified, use FIFO from that batch
            // Otherwise use FIFO from oldest available batch in location
            if (! $batchId) {
                $batch = $this->getFifoBatch($companyId, $productId, $variantId, $locationId);
                $batchId = $batch?->_id;
            }

            $movement = $this->stockMovementModel->create([
                'company_id' => $companyId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'batch_id' => $batchId,
                'location_id' => $locationId,
                'to_location_id' => $toLocationId,
                'qty' => -$quantity,
                'unit_cost' => $batchId ? $this->batchModel->find($batchId)?->unit_cost : 0,
                'unit_price' => $unitPrice,
                'ref_type' => $refType ?? 'issue',
                'ref_id' => $refId,
                'user_id' => auth()->id(),
            ]);

            return $movement;
        });
    }

    /**
     * Transfer stock between locations
     */
    public function transferStock(
        string $companyId,
        string $productId,
        ?string $variantId,
        string $fromLocationId,
        string $toLocationId,
        int $quantity,
        ?string $batchId = null
    ): array {
        return DB::transaction(function () use (
            $companyId,
            $productId,
            $variantId,
            $fromLocationId,
            $toLocationId,
            $quantity,
            $batchId
        ) {
            $out = $this->issueStock(
                $companyId,
                $productId,
                $variantId,
                $fromLocationId,
                $quantity,
                null,
                $batchId,
                'transfer_out',
                null,
                $toLocationId
            );

            $in = $this->receiveStock(
                $companyId,
                $productId,
                $variantId,
                $toLocationId,
                $quantity,
                $batchId ? $this->batchModel->find($batchId)->unit_cost : 0,
                null,
                null,
                null,
                'transfer_in',
                $out->_id,
                null,
                null
            );

            return ['out' => $out, 'in' => $in['movement']];
        });
    }

    /**
     * Get available stock by product/variant/location/batch
     */
    public function getAvailableStock(
        string $companyId,
        string $productId,
        ?string $variantId = null,
        ?string $locationId = null,
        ?string $batchId = null
    ): int {
        $query = $this->stockMovementModel
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('qty', '>', 0);

        if ($variantId) {
            $query->where('variant_id', $variantId);
        }

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        if ($batchId) {
            $query->where('batch_id', $batchId);
        }

        // Sum quantities, subtract issued quantities
        $received = $query->sum('qty');

        $issuedQuery = $this->stockMovementModel
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('qty', '<', 0);

        if ($variantId) {
            $issuedQuery->where('variant_id', $variantId);
        }

        if ($locationId) {
            $issuedQuery->where('location_id', $locationId);
        }

        if ($batchId) {
            $issuedQuery->where('batch_id', $batchId);
        }

        $issued = abs($issuedQuery->sum('qty'));

        return $received - $issued;
    }

    /**
     * Get stock by batch for a product at a location
     */
    public function getStockByBatch(
        string $companyId,
        string $productId,
        ?string $variantId = null,
        ?string $locationId = null
    ): array {
        $query = $this->batchModel
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('status', 'available');

        if ($variantId) {
            $query->where('variant_id', $variantId);
        }

        if ($locationId) {
            // Get batches that have stock at this location
            $batchIds = $this->stockMovementModel
                ->where('company_id', $companyId)
                ->where('product_id', $productId)
                ->where('location_id', $locationId)
                ->where('qty', '>', 0)
                ->pluck('batch_id')
                ->unique()
                ->toArray();

            $query->whereIn('_id', $batchIds);
        }

        $batches = $query->get();

        return $batches->map(function ($batch) use ($locationId) {
            $available = $this->getAvailableStock(
                $batch->company_id,
                $batch->product_id,
                $batch->variant_id,
                $locationId,
                $batch->_id
            );

            return [
                'batch' => $batch,
                'available' => $available,
            ];
        })->filter(fn ($item) => $item['available'] > 0)->values()->toArray();
    }

    /**
     * Get FIFO batch for issuing stock
     */
    protected function getFifoBatch(
        string $companyId,
        string $productId,
        ?string $variantId,
        string $locationId
    ): ?Batch {
        $batchIds = $this->stockMovementModel
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('location_id', $locationId)
            ->where('qty', '>', 0)
            ->orderBy('created_at')
            ->pluck('batch_id')
            ->unique()
            ->toArray();

        if (empty($batchIds)) {
            return null;
        }

        return $this->batchModel
            ->whereIn('_id', $batchIds)
            ->where('status', 'available')
            ->orderBy('received_date')
            ->first();
    }

    /**
     * Create batch from GRN line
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
    ): Batch {
        return $this->batchModel->create([
            'company_id' => $companyId,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'batch_number' => $batchNumber,
            'serial_numbers' => $serialNumbers,
            'received_date' => now()->toDateString(),
            'expiry_date' => $expiryDate,
            'unit_cost' => $unitCost,
            'supplier_id' => $supplierId,
            'grn_id' => $grnId,
            'status' => 'available',
        ]);
    }

    /**
     * Get stock valuation report
     */
    public function getStockValuation(string $companyId, ?string $locationId = null): array
    {
        $query = $this->stockMovementModel
            ->where('company_id', $companyId)
            ->where('qty', '>', 0);

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $movements = $query->with('batch')->get();

        $valuation = [];
        foreach ($movements as $movement) {
            $key = $movement->product_id.($movement->variant_id ? '_'.$movement->variant_id : '').
                   ($movement->batch_id ? '_'.$movement->batch_id : '');

            if (! isset($valuation[$key])) {
                $valuation[$key] = [
                    'product_id' => $movement->product_id,
                    'variant_id' => $movement->variant_id,
                    'batch_id' => $movement->batch_id,
                    'quantity' => 0,
                    'unit_cost' => $movement->batch?->unit_cost ?? $movement->unit_cost,
                    'total_value' => 0,
                ];
            }

            $valuation[$key]['quantity'] += $movement->qty;
            $valuation[$key]['total_value'] = $valuation[$key]['quantity'] * $valuation[$key]['unit_cost'];
        }

        return array_values($valuation);
    }
}
