<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockImportRow extends PrefixedModel
{
    use HasFactory;

    protected $table = 'stock_import_rows';

    protected $fillable = [
        'stock_import_id',
        'row_number',
        'product_id',
        'variant_id',
        'lot_number',
        'type',
        'quantity',
        'unit_cost',
        'entry_date',
        'expiry_date',
        'reference',
        'notes',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'quantity' => 'integer',
            'unit_cost' => 'decimal:4',
            'entry_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(StockImport::class, 'stock_import_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    protected function getIdPrefix(): string
    {
        return 'sir';
    }
}
