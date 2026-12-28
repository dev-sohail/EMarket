<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Batch extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'batches';

    protected $fillable = [
        'company_id',
        'product_id',
        'variant_id',
        'batch_number',
        'serial_numbers',
        'received_date',
        'expiry_date',
        'unit_cost',
        'supplier_id',
        'grn_id',
        'location_id',
        'status',
        'quantity',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'expiry_date' => 'date',
            'unit_cost' => 'decimal:4',
            'quantity' => 'integer',
            'serial_numbers' => 'json',
            'metadata' => 'json',
        ];
    }

    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (! $this->expiry_date) {
            return null;
        }

        return (int) $this->expiry_date->diffInDays(now());
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', '_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id', '_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', '_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', '_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'batch_id', '_id');
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class, 'batch_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'bat';
    }
}
