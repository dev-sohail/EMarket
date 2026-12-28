<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteLine extends PrefixedModel
{
    protected $table = 'credit_note_lines';

    protected $fillable = [
        'cn_id',
        'invoice_line_id',
        'product_id',
        'variant_id',
        'qty',
        'unit_price',
        'tax_rate',
        'discount_percent',
        'discount_amount',
        'line_total',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'unit_price' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'decimal:4',
            'line_total' => 'decimal:4',
        ];
    }

    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(CreditNote::class, 'cn_id', '_id');
    }

    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class, 'invoice_line_id', '_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', '_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'cnl';
    }
}
