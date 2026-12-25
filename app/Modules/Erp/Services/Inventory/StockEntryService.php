<?php

namespace App\Modules\Erp\Services\Inventory;

use App\Models\Inventory;
use App\Models\InventoryLot;
use App\Models\StockEntry;
use App\Models\StockImport;
use App\Modules\Erp\Contracts\StockEntryServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Single write path for lot-aware stock movements.
 *
 * Every entry updates the lot ledger, creates an immutable stock entry and
 * adjusts the `inventories` projection used by cart/checkout in one transaction.
 */
class StockEntryService implements StockEntryServiceInterface
{
    public const RECEIPT_TYPES = ['receipt', 'opening', 'return'];

    public const ISSUE_TYPES = ['issue', 'damage'];

    public const TYPES = ['receipt', 'opening', 'adjustment', 'issue', 'return', 'damage'];

    public function __construct(protected InventoryService $inventoryService) {}

    public function post(array $data, ?string $userId = null): StockEntry
    {
        $type = (string) ($data['type'] ?? 'receipt');

        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException("Unsupported stock entry type: {$type}");
        }

        $requested = (int) ($data['quantity'] ?? 0);

        if ($requested === 0) {
            throw new InvalidArgumentException('Stock entry quantity cannot be zero.');
        }

        if ($type === 'adjustment') {
            $signedQuantity = $requested;
        } elseif (in_array($type, self::RECEIPT_TYPES, true)) {
            if ($requested < 0) {
                throw new InvalidArgumentException('Receipt quantities cannot be negative.');
            }
            $signedQuantity = $requested;
        } else {
            if ($requested < 0) {
                throw new InvalidArgumentException('Issue quantities must be positive.');
            }
            $signedQuantity = -$requested;
        }

        $productId = (string) ($data['product_id'] ?? '');

        if ($productId === '') {
            throw new InvalidArgumentException('A product is required for a stock entry.');
        }

        $variantId = filled($data['variant_id'] ?? null) ? (string) $data['variant_id'] : null;

        return DB::transaction(function () use ($data, $type, $signedQuantity, $productId, $variantId, $userId) {
            if ($signedQuantity < 0) {
                $inventory = Inventory::where('product_id', $productId)
                    ->when($variantId, fn ($q) => $q->where('variant_id', $variantId), fn ($q) => $q->whereNull('variant_id'))
                    ->lockForUpdate()
                    ->first();

                $available = $inventory ? ($inventory->quantity - $inventory->reserved_quantity) : 0;

                if ($available + $signedQuantity < 0) {
                    throw new InvalidArgumentException(
                        'Insufficient available stock. Available: '.$available.', requested: '.abs($signedQuantity)
                    );
                }
            }

            $lot = $this->resolveLot($productId, $variantId, $data, $signedQuantity);

            $entry = StockEntry::create([
                'entry_number' => 'STE-'.Str::upper(Str::ulid()),
                'type' => $type,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'lot_id' => $lot?->getKey(),
                'quantity' => $signedQuantity,
                'unit_cost' => filled($data['unit_cost'] ?? null) ? (float) $data['unit_cost'] : 0,
                'entry_date' => filled($data['entry_date'] ?? null)
                    ? Carbon::parse($data['entry_date'])->toDateString()
                    : now()->toDateString(),
                'reference' => filled($data['reference'] ?? null) ? (string) $data['reference'] : null,
                'notes' => filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                'user_id' => $userId,
            ]);

            $this->inventoryService->adjustStock(
                $productId,
                $variantId,
                $signedQuantity,
                "Stock entry {$entry->entry_number} ({$type})".($lot ? ' lot '.$lot->lot_number : '')
            );

            return $entry->load('lot');
        });
    }

    public function postImport(StockImport $import): StockImport
    {
        return DB::transaction(function () use ($import) {
            foreach ($import->rows()->where('status', 'pending')->orderBy('row_number')->get() as $row) {
                try {
                    // A nested transaction creates a savepoint: if posting fails
                    // after resolveLot() has already touched a lot, only this row
                    // is rolled back instead of leaking a partial lot balance.
                    DB::transaction(function () use ($row, $import) {
                        $entry = $this->post([
                            'type' => $row->type ?: 'receipt',
                            'product_id' => $row->product_id,
                            'variant_id' => $row->variant_id,
                            'lot_number' => $row->lot_number,
                            'quantity' => $row->quantity,
                            'unit_cost' => $row->unit_cost,
                            'entry_date' => $row->entry_date?->toDateString(),
                            'expiry_date' => $row->expiry_date?->toDateString(),
                            'reference' => $row->reference ?: 'Import '.$import->batch_number,
                            'notes' => $row->notes,
                        ], $import->created_by);

                        $row->update([
                            'status' => 'posted',
                            'error_message' => null,
                            'reference' => $entry->entry_number,
                        ]);

                        return $entry;
                    });
                } catch (InvalidArgumentException $e) {
                    $row->update([
                        'status' => 'error',
                        'error_message' => $e->getMessage(),
                    ]);
                } catch (Throwable $e) {
                    report($e);
                    $row->update([
                        'status' => 'error',
                        'error_message' => 'This row could not be posted.',
                    ]);
                }
            }

            $failed = $import->rows()->where('status', 'error')->count();
            $processed = $import->rows()->where('status', 'posted')->count();

            $import->update([
                'status' => $failed > 0 ? 'failed' : 'posted',
                'processed_rows' => $processed,
                'failed_rows' => $failed,
            ]);

            return $import->fresh()->load('rows');
        });
    }

    private function resolveLot(
        string $productId,
        ?string $variantId,
        array $data,
        int $signedQuantity
    ): ?InventoryLot {
        $lotNumber = trim((string) ($data['lot_number'] ?? '')) ?: 'DEFAULT';

        $lot = InventoryLot::where('product_id', $productId)
            ->when($variantId, fn ($q) => $q->where('variant_id', $variantId), fn ($q) => $q->whereNull('variant_id'))
            ->where('lot_number', $lotNumber)
            ->lockForUpdate()
            ->first();

        if (! $lot) {
            $lot = InventoryLot::create([
                'product_id' => $productId,
                'variant_id' => $variantId,
                'lot_number' => $lotNumber,
                'quantity' => 0,
                'unit_cost' => filled($data['unit_cost'] ?? null) ? (float) $data['unit_cost'] : 0,
                'received_date' => filled($data['received_date'] ?? null)
                    ? Carbon::parse($data['received_date'])->toDateString()
                    : now()->toDateString(),
                'expiry_date' => filled($data['expiry_date'] ?? null)
                    ? Carbon::parse($data['expiry_date'])->toDateString()
                    : null,
                'supplier' => filled($data['supplier'] ?? null) ? (string) $data['supplier'] : null,
                'location' => filled($data['location'] ?? null) ? (string) $data['location'] : null,
                'status' => 'active',
                'notes' => filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
            ]);
        }

        if ($signedQuantity < 0 && $lot->quantity + $signedQuantity < 0) {
            throw new InvalidArgumentException(
                "Insufficient stock in lot {$lot->lot_number}. Available: {$lot->quantity}, requested: ".abs($signedQuantity)
            );
        }

        $lotChanges = [];

        if ($signedQuantity !== 0) {
            $lotChanges['quantity'] = $lot->quantity + $signedQuantity;
            $lotChanges['status'] = $lotChanges['quantity'] > 0 ? 'active' : 'depleted';
        }

        if ($signedQuantity > 0 && filled($data['unit_cost'] ?? null)) {
            $lotChanges['unit_cost'] = (float) $data['unit_cost'];
        }

        if (filled($data['expiry_date'] ?? null)) {
            $lotChanges['expiry_date'] = Carbon::parse($data['expiry_date'])->toDateString();
        }

        if (filled($data['supplier'] ?? null)) {
            $lotChanges['supplier'] = (string) $data['supplier'];
        }

        if (filled($data['location'] ?? null)) {
            $lotChanges['location'] = (string) $data['location'];
        }

        if ($lotChanges !== []) {
            $lot->update($lotChanges);
        }

        return $lot->fresh();
    }
}
