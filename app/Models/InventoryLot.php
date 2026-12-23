<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLot extends PrefixedModel
{
    use HasFactory;

    protected $table = 'inventory_lots';

    protected $fillable = [
        'product_id',
        'variant_id',
        'lot_number',
        'quantity',
        'unit_cost',
        'received_date',
        'expiry_date',
        'supplier',
        'location',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_cost' => 'decimal:4',
            'received_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(StockEntry::class, 'lot_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function getLabelAttribute(): string
    {
        return $this->lot_number ?: 'DEFAULT';
    }

    protected function getIdPrefix(): string
    {
        return 'lot';
    }
}
