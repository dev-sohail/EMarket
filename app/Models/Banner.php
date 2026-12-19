<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends PrefixedModel
{
    use HasFactory;

    protected $table = 'banners';

    protected $primaryKey = '_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'image',
        'media_id',
        'images',
        'timedelay',
        'color',
        'url',
        'url_2',
        'cta_text',
        'cta_text_2',
        'starts_at',
        'ends_at',
        'is_active',
        'sort_order',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'timedelay' => 'integer',
            'images' => 'array',
        ];
    }

    public function getImagesAttribute($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = is_array($value) ? $value : json_decode($value, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    public function getColorAttribute($value): ?string
    {
        if ($value && preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $value)) {
            return $value;
        }

        return null;
    }

    public function status(): string
    {
        if (! $this->is_active) {
            return 'unpublish';
        }

        $now = Carbon::now();
        if ($this->starts_at && $this->starts_at->gt($now)) {
            return 'schedule';
        }

        return 'publish';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', 1);
    }

    public function scopePosition(Builder $query, string $position): Builder
    {
        return $query->where('position', $position);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id', '_id');
    }

    public function getUrlAttribute(): ?string
    {
        if ($this->media) {
            return $this->media->url;
        }

        return filled($this->image) ? asset('storage/'.$this->image) : null;
    }

    protected function getIdPrefix(): string
    {
        return 'ban';
    }
}
