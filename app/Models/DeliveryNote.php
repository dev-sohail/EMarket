<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryNote extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'delivery_notes';

    protected $fillable = [
        'company_id',
        'dn_number',
        'order_id',
        'customer_id',
        'location_id',
        'delivery_date',
        'delivered_by',
        'received_by',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'notes' => 'json',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', '_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', '_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', '_id');
    }

    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by', '_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DeliveryNoteLine::class, 'dn_id', '_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'dn_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'dn';
    }
}
