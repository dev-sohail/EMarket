<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderLine extends PrefixedModel
{
    protected $table = 'order_lines';

    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',
        'qty_ordered',
        'qty_allocated',
        'qty_shipped',
        'unit_price',
        'tax_rate',
        'discount_percent',
        'discount_amount',
        'line_total',
        'allocated_batches',
    ];

    protected function casts(): array
    {
        return [
            'qty_ordered' => 'integer',
            'qty_allocated' => 'integer',
            'qty_shipped' => 'integer',
            'unit_price' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'decimal:4',
            'line_total' => 'decimal:4',
            'allocated_batches' => 'json',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', '_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', '_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id', '_id');
    }

    public function deliveryNoteLines(): HasMany
    {
        return $this->hasMany(DeliveryNoteLine::class, 'order_line_id', '_id');
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class, 'order_line_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'ol';
    }
}
