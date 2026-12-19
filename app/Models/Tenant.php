<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'tenants';

    protected $fillable = [
        'name',
        'domain',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings' => 'json',
        ];
    }

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'tenant_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'ten';
    }
}
