<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends PrefixedModel
{
    protected $table = 'stock_movements';

    protected $fillable = [
        'company_id',
        'product_id',
        'variant_id',
        'batch_id',
        'location_id',
        'to_location_id',
        'qty',
        'unit_cost',
        'unit_price',
        'ref_type',
        'ref_id',
        'ref_line_id',
        'user_id',
        'ip_address',
        'notes',
        'journal_entry_id',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'unit_cost' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'notes' => 'json',
        ];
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

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id', '_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', '_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id', '_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', '_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'stm';
    }
}
