<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PosDevice extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'pos_devices';

    protected $fillable = [
        'company_id',
        'location_id',
        'device_id',
        'device_code',
        'name',
        'ip_address',
        'mac_address',
        'config',
        'is_active',
        'last_sync_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'json',
            'is_active' => 'boolean',
            'last_sync_at' => 'datetime',
            'status' => 'string',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', '_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(PosShift::class, 'pos_device_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'pos';
    }
}
