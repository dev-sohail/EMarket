<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptLine extends PrefixedModel
{
    protected $table = 'goods_receipt_lines';

    protected $fillable = [
        'grn_id',
        'po_line_id',
        'product_id',
        'variant_id',
        'batch_id',
        'qty_received',
        'qty_accepted',
        'qty_rejected',
        'unit_cost',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'qty_received' => 'integer',
            'qty_accepted' => 'integer',
            'qty_rejected' => 'integer',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'grn_id', '_id');
    }

    public function poLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class, 'po_line_id', '_id');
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

    public function billLines(): HasMany
    {
        return $this->hasMany(BillLine::class, 'grn_line_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'grl';
    }
}
