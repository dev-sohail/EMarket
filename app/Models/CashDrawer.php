<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashDrawer extends PrefixedModel
{
    protected $table = 'cash_drawers';

    protected $fillable = [
        'pos_shift_id',
        'name',
        'code',
        'denomination',
        'count',
        'amount',
        'description',
        'is_active',
        'current_balance',
    ];

    protected function casts(): array
    {
        return [
            'count' => 'integer',
            'amount' => 'decimal:4',
            'current_balance' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function posShift(): BelongsTo
    {
        return $this->belongsTo(PosShift::class, 'pos_shift_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'csd';
    }
}
