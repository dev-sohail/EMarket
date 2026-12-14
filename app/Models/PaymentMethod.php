<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends PrefixedModel
{
    use HasFactory;

    protected $table = 'payment_methods';

    protected $primaryKey = '_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'name_ur',
        'description',
        'requires_reference',
        'is_active',
        'is_cod',
        'sort_order',
        'stripe_enabled',
        'stripe_sandbox',
        'stripe_publishable_key',
        'stripe_secret_key',
    ];

    protected $hidden = [
        'stripe_secret_key',
    ];

    protected function casts(): array
    {
        return [
            'requires_reference' => 'boolean',
            'is_active' => 'boolean',
            'is_cod' => 'boolean',
            'sort_order' => 'integer',
            'stripe_enabled' => 'boolean',
            'stripe_sandbox' => 'boolean',
            'stripe_secret_key' => 'encrypted',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', 1);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Display/business type derived from the method code. Only two gateway
     * behaviours exist in checkout (COD vs online), but the admin list and
     * filters present the concrete type (card, mobile wallet, …).
     */
    public function typeKey(): string
    {
        if ($this->is_cod) {
            return 'cod';
        }

        return match ($this->code) {
            'easypaisa', 'jazzcash' => 'mobile_wallet',
            'bank_transfer' => 'bank_transfer',
            'paypal' => 'paypal',
            'card' => 'card',
            default => $this->stripe_enabled ? 'card' : 'online',
        };
    }

    public function typeLabel(): string
    {
        return match ($this->typeKey()) {
            'cod' => 'Cash on Delivery',
            'card' => 'Card Payment',
            'mobile_wallet' => 'Mobile Wallet',
            'bank_transfer' => 'Bank Transfer',
            'paypal' => 'PayPal',
            default => 'Online',
        };
    }

    public function typeIcon(): string
    {
        return match ($this->typeKey()) {
            'cod' => 'fa-solid fa-money-bill-wave',
            'card' => 'fa-solid fa-credit-card',
            'mobile_wallet' => 'fa-solid fa-mobile-screen-button',
            'bank_transfer' => 'fa-solid fa-building-columns',
            'paypal' => 'fa-brands fa-paypal',
            default => 'fa-solid fa-globe',
        };
    }

    protected function getIdPrefix(): string
    {
        return 'pym';
    }
}
