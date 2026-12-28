<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderLine extends PrefixedModel
{
    protected $table = 'purchase_order_lines';

    protected $fillable = [
        'po_id',
        'product_id',
        'variant_id',
        'qty_ordered',
        'qty_received',
        'qty_billed',
        'unit_price',
        'tax_rate',
        'discount_percent',
        'discount_amount',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'qty_ordered' => 'integer',
            'qty_received' => 'integer',
            'qty_billed' => 'integer',
            'unit_price' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'decimal:4',
            'line_total' => 'decimal:4',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id', '_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', '_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id', '_id');
    }

    public function grnLines(): HasMany
    {
        return $this->hasMany(GoodsReceiptLine::class, 'po_line_id', '_id');
    }

    public function billLines(): HasMany
    {
        return $this->hasMany(BillLine::class, 'po_line_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'pol';
    }
}
