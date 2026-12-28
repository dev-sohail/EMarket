<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosTransaction extends PrefixedModel
{
    protected $table = 'pos_transactions';

    protected $fillable = [
        'pos_shift_id',
        'invoice_id',
        'type',
        'amount',
        'payment_method_id',
        'offline_id',
        'sync_status',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'synced_at' => 'datetime',
        ];
    }

    public function posShift(): BelongsTo
    {
        return $this->belongsTo(PosShift::class, 'pos_shift_id', '_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', '_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'ptx';
    }
}
