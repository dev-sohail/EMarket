<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryNoteLine extends PrefixedModel
{
    protected $table = 'delivery_note_lines';

    protected $fillable = [
        'dn_id',
        'order_line_id',
        'product_id',
        'variant_id',
        'batch_id',
        'qty_delivered',
        'qty_returned',
    ];

    protected function casts(): array
    {
        return [
            'qty_delivered' => 'integer',
            'qty_returned' => 'integer',
        ];
    }

    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class, 'dn_id', '_id');
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class, 'order_line_id', '_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', '_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id', '_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id', '_id');
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class, 'dn_line_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'dnl';
    }
}
