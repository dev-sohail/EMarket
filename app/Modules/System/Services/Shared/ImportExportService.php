<?php

namespace App\Modules\System\Services\Shared;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tag;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ImportExportService
{
    /**
     * All importable/exportable models, keyed by a stable handle used in URLs.
     */
    protected array $schemas = [
        'products' => [
            'label' => 'Products',
            'model' => Product::class,
            'match' => ['slug', 'sku'],
            'fillable' => [
                'name', 'slug', 'sku', 'short_description', 'description',
                'base_price', 'cost_price', 'sale_price', 'stock_status',
                'weight', 'is_active', 'is_featured',
            ],
            'relations' => ['categories' => Category::class, 'brand' => Brand::class, 'tags' => Tag::class],
            'relationMap' => ['brand' => 'brands'],
            'columns' => [
                'name', 'slug', 'sku', 'short_description', 'description',
                'base_price', 'cost_price', 'sale_price', 'stock_status',
                'weight', 'is_active', 'is_featured', 'categories', 'brand', 'tags',
            ],
        ],
        'categories' => [
            'label' => 'Categories',
            'model' => Category::class,
            'match' => ['slug'],
            'fillable' => [
                'parent_id', 'name', 'slug', 'description', 'image',
                'is_active', 'show_on_home', 'show_in_header', 'sort_order',
            ],
            'relations' => [],
            'columns' => [
                'parent_id', 'name', 'slug', 'description', 'image',
                'is_active', 'show_on_home', 'show_in_header', 'sort_order',
            ],
        ],
        'brands' => [
            'label' => 'Brands',
            'model' => Brand::class,
            'match' => ['slug'],
            'fillable' => [
                'name', 'slug', 'logo', 'website', 'description',
                'is_active', 'show_on_home', 'show_in_header', 'sort_order',
            ],
            'relations' => [],
            'columns' => [
                'name', 'slug', 'logo', 'website', 'description',
                'is_active', 'show_on_home', 'show_in_header', 'sort_order',
            ],
        ],
        'tags' => [
            'label' => 'Tags',
            'model' => Tag::class,
            'match' => ['slug'],
            'fillable' => ['name', 'slug'],
            'relations' => [],
            'columns' => ['name', 'slug'],
        ],
        'customers' => [
            'label' => 'Customers',
            'model' => Customer::class,
            'match' => ['email', 'code'],
            'fillable' => [
                'code', 'first_name', 'last_name', 'name', 'email', 'phone',
                'contact_person', 'ntn',
            ],
            'relations' => [],
            'columns' => [
                'code', 'first_name', 'last_name', 'name', 'email', 'phone',
                'contact_person', 'ntn',
            ],
        ],
        'suppliers' => [
            'label' => 'Suppliers',
            'model' => Supplier::class,
            'match' => ['code', 'email'],
            'fillable' => [
                'code', 'name', 'contact_person', 'email', 'phone', 'address',
                'ntn', 'payment_terms', 'currency', 'credit_limit',
            ],
            'relations' => [],
            'columns' => [
                'code', 'name', 'contact_person', 'email', 'phone', 'address',
                'ntn', 'payment_terms', 'currency', 'credit_limit',
            ],
        ],
    ];

    public function keys(): array
    {
        return array_keys($this->schemas);
    }

    public function schema(string $key): array
    {
        if (! array_key_exists($key, $this->schemas)) {
            throw new \InvalidArgumentException("Unknown import/export model: {$key}");
        }

        return $this->schemas[$key];
    }

    public function labels(): array
    {
        return collect($this->schemas)->map(fn ($s) => $s['label'])->toArray();
    }

    /**
     * Export all rows for the given model as an array of column-value rows.
     */
    public function exportRows(string $key): array
    {
        $schema = $this->schema($key);
        $model = $schema['model'];
        $columns = $schema['columns'];
        $relations = $schema['relations'];

        $query = $model::query();
        foreach ($relations as $relation => $relatedModel) {
            $query->with($relation);
        }

        $relationMap = $schema['relationMap'] ?? [];
        $rows = [];
        foreach ($query->cursor() as $record) {
            $row = [];
            foreach ($columns as $column) {
                $row[$column] = $this->exportCell($record, $column, $relations, $relationMap);
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Produce a single sample row (headers + one example row) for the model.
     */
    public function sampleRow(string $key): array
    {
        $schema = $this->schema($key);
        $columns = $schema['columns'];

        $example = [];
        foreach ($columns as $column) {
            $example[$column] = $this->exampleValue($column);
        }

        return $example;
    }

    /**
     * Import a single CSV row for the given model. Returns ['imported'=>bool,'updated'=>bool,'error'=>string|null].
     */
    public function importRow(string $key, array $data): array
    {
        $schema = $this->schema($key);
        $modelClass = $schema['model'];
        $matchColumns = $schema['match'];
        $fillable = $schema['fillable'];
        $relations = $schema['relations'];

        $record = null;
        foreach ($matchColumns as $matchColumn) {
            if (! empty($data[$matchColumn] ?? null)) {
                $record = $modelClass::where($matchColumn, $data[$matchColumn])->first();
                if ($record) {
                    break;
                }
            }
        }

        $isNew = ! $record;
        if ($isNew) {
            $record = new $modelClass;
        }

        $payload = [];
        foreach ($fillable as $field) {
            if (! array_key_exists($field, $data) || $data[$field] === '') {
                continue;
            }
            $payload[$field] = $this->importCell($field, $data[$field], $record);
        }

        // Resolve belongs-to-many values first, but defer the sync until the
        // record has a key. sync() on an unsaved model writes NULL into the
        // pivot table (and violates its foreign keys), while create() returns
        // a new instance instead of filling the one we prepared here.
        $relationMap = $schema['relationMap'] ?? [];
        $relationIds = [];
        foreach ($relations as $relation => $relatedModel) {
            if (! array_key_exists($relation, $data) || $data[$relation] === '') {
                continue;
            }

            $ids = collect(explode('|', $data[$relation]))
                ->map(fn ($n) => trim($n))
                ->filter()
                ->map(fn ($name) => $relatedModel::firstOrCreate(
                    ['name' => $name, 'slug' => Str::slug($name)],
                )->getKey())
                ->values()
                ->all();

            if ($ids !== []) {
                $relationIds[$relationMap[$relation] ?? $relation] = $ids;
            }
        }

        if ($isNew) {
            $record->fill($payload);
            $record->save();
        } else {
            $record->update($payload);
        }

        foreach ($relationIds as $method => $ids) {
            $record->$method()->sync($ids);
        }

        return ['imported' => $isNew, 'updated' => ! $isNew, 'error' => null];
    }

    protected function exportCell($record, string $column, array $relations, array $relationMap): mixed
    {
        $relationName = $relationMap[$column] ?? ($relations[$column] ?? null);
        if ($relationName) {
            $related = $record->{$relationName};
            if ($related instanceof Collection) {
                return $related->pluck('name')->implode('|');
            }

            return $related?->name ?? '';
        }

        $value = $record->getAttribute($column);

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        return $value ?? '';
    }

    protected function importCell(string $field, $value, $record)
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value) && $value !== '') {
            return $value;
        }

        return CsvSanitizer::cell((string) $value);
    }

    protected function exampleValue(string $column): string
    {
        return match ($column) {
            'name', 'first_name', 'last_name' => 'Sample Name',
            'slug' => 'sample-slug',
            'sku' => 'SKU001',
            'short_description' => 'Short description',
            'description' => 'Full description here',
            'base_price', 'cost_price', 'sale_price' => '1000',
            'stock_status' => 'in_stock',
            'weight' => '0.5',
            'is_active', 'is_featured', 'show_on_home', 'show_in_header' => 1,
            'categories' => 'Electronics|Gadgets',
            'brand' => 'Sample Brand',
            'tags' => 'new|featured',
            'parent_id' => '',
            'image' => '',
            'sort_order' => '0',
            'logo' => '',
            'website' => '',
            'phone' => '',
            'contact_person' => '',
            'address' => '',
            'ntn' => '',
            'code' => 'CUST001',
            'email' => 'sample@example.com',
            'payment_terms' => 'Net 30',
            'currency' => 'USD',
            'credit_limit' => '0',
            default => 'sample value',
        };
    }
}
