<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'companies';

    protected $fillable = [
        'tenant_id',
        'name',
        'registration_number',
        'ntn',
        'strn',
        'address',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fiscal_year_start' => 'integer',
            'is_active' => 'boolean',
            'settings' => 'json',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', '_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class, 'company_id', '_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'company_id', '_id');
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class, 'company_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'com';
    }
}
