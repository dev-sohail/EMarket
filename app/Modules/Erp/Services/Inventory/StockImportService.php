<?php

namespace App\Modules\Erp\Services\Inventory;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockImport;
use App\Models\StockImportRow;
use App\Modules\Erp\Contracts\StockImportServiceInterface;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stages CSV stock files into reviewable rows. Nothing touches stock until
 * StockEntryService::postImport() is called, so a bad file cannot partially
 * change inventory.
 */
class StockImportService implements StockImportServiceInterface
{
    private const HEADER_ALIASES = [
        'product' => 'product',
        'product_id' => 'product',
        'product_sku' => 'product',
        'sku' => 'product',
        'variant' => 'variant',
        'variant_id' => 'variant',
        'variant_sku' => 'variant',
        'lot' => 'lot_number',
        'lot_number' => 'lot_number',
        'batch' => 'lot_number',
        'batch_number' => 'lot_number',
        'type' => 'type',
        'stock_type' => 'type',
        'quantity' => 'quantity',
        'qty' => 'quantity',
        'unit_cost' => 'unit_cost',
        'cost' => 'unit_cost',
        'date' => 'entry_date',
        'entry_date' => 'entry_date',
        'expiry' => 'expiry_date',
        'expiry_date' => 'expiry_date',
        'reference' => 'reference',
        'notes' => 'notes',
    ];

    public function parse(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            return [];
        }

        $rawHeader = fgetcsv($handle);
        $rows = [];

        if ($rawHeader !== false) {
            $header = array_map(function ($cell, $index) {
                $value = (string) $cell;

                if ($index === 0) {
                    $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);
                }

                return self::HEADER_ALIASES[Str::snake(strtolower(trim($value)))] ?? Str::snake(strtolower(trim($value)));
            }, $rawHeader, array_keys($rawHeader));

            $line = 1;

            while (($cells = fgetcsv($handle)) !== false) {
                $line++;

                if ($this->isEmptyRow($cells)) {
                    continue;
                }

                $record = [];

                foreach ($header as $index => $key) {
                    $record[$key] = trim((string) ($cells[$index] ?? ''));
                }

                $rows[] = $this->normalizeRow($line, $record);
            }
        }

        fclose($handle);

        return $rows;
    }

    public function create(array $validated, UploadedFile $file, ?string $userId = null): StockImport
    {
        $rows = $this->parse($file);

        if ($rows === []) {
            throw new \InvalidArgumentException('The stock import file contains no data rows.');
        }

        return DB::transaction(function () use ($rows, $file, $validated, $userId) {
            $import = StockImport::create([
                'batch_number' => 'SIM-'.Str::upper(Str::ulid()),
                'file_name' => $file->getClientOriginalName(),
                'status' => 'draft',
                'total_rows' => count($rows),
                'processed_rows' => 0,
                'failed_rows' => count(array_filter($rows, fn ($row) => $row['error_message'] !== null)),
                'created_by' => $userId,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($rows as $row) {
                StockImportRow::create(array_merge($row, [
                    'stock_import_id' => $import->getKey(),
                    'status' => $row['error_message'] === null ? 'pending' : 'error',
                ]));
            }

            return $import->load('rows');
        });
    }

    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeRow(int $line, array $record): array
    {
        $type = strtolower(trim((string) ($record['type'] ?? 'receipt')));

        $row = [
            'row_number' => $line,
            'product_id' => null,
            'variant_id' => null,
            'lot_number' => trim($record['lot_number'] ?? '') ?: 'DEFAULT',
            'type' => in_array($type, StockEntryService::TYPES, true) ? $type : 'receipt',
            'quantity' => null,
            'unit_cost' => null,
            'entry_date' => null,
            'expiry_date' => null,
            'reference' => trim($record['reference'] ?? '') ?: null,
            'notes' => trim($record['notes'] ?? '') ?: null,
            'error_message' => null,
        ];

        $errors = [];

        $product = $this->resolveProduct($record['product'] ?? '');

        if (! $product) {
            $errors[] = 'Product was not found.';
        } else {
            $row['product_id'] = $product->getKey();
            $row['variant_id'] = $this->resolveVariant($product->getKey(), $record['variant'] ?? '');
        }

        $quantity = trim($record['quantity'] ?? '');

        if ($quantity === '' || ! is_numeric($quantity) || (int) $quantity === 0) {
            $errors[] = 'Quantity must be a non-zero whole number.';
        } else {
            $row['quantity'] = (int) $quantity;
        }

        $cost = trim($record['unit_cost'] ?? '');

        if ($cost !== '') {
            if (! is_numeric($cost)) {
                $errors[] = 'Unit cost must be numeric.';
            } else {
                $row['unit_cost'] = (float) $cost;
            }
        }

        foreach (['entry_date', 'expiry_date'] as $dateField) {
            $value = trim($record[$dateField] ?? '');

            if ($value === '') {
                continue;
            }

            try {
                $row[$dateField] = Carbon::parse($value)->toDateString();
            } catch (Throwable) {
                $errors[] = ucfirst(str_replace('_', ' ', $dateField)).' is not a valid date.';
            }
        }

        $row['error_message'] = $errors === [] ? null : implode(' ', $errors);

        return $row;
    }

    private function resolveProduct(string $value): ?Product
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return Product::where('_id', $value)->orWhere('sku', $value)->first();
    }

    private function resolveVariant(string $productId, string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $variant = ProductVariant::where('product_id', $productId)
            ->where(function ($query) use ($value) {
                $query->where('_id', $value)->orWhere('sku', $value);
            })
            ->first();

        return $variant?->getKey();
    }
}
