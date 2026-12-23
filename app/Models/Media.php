<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Media extends PrefixedModel
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'media';

    protected $fillable = [
        'path',
        'original_name',
        'mime_type',
        'file_size',
        'category',
        'is_active',
        'alt_text',
        'width',
        'height',
        'uploaded_by',
        'metadata',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'is_active' => 'boolean',
        'metadata' => 'json',
        'deleted_at' => 'datetime',
    ];

    /**
     * A blank path used to render as <img src=""> in the Media Center and the
     * picker. Returning null lets callers skip the element, while legacy paths
     * and full URLs still resolve through the same helper the storefront uses.
     */
    public function getUrlAttribute(): ?string
    {
        return media_url($this->path);
    }

    public function getFolderAttribute(): ?string
    {
        $path = media_path($this->path);

        if ($path === null || ! str_starts_with($path, 'media/')) {
            return null;
        }

        $parts = explode('/', $path);

        return $parts[1] ?? null;
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeImages(Builder $query): Builder
    {
        return $query->where('category', 'image');
    }

    public function scopeVideos(Builder $query): Builder
    {
        return $query->where('category', 'video');
    }

    public function scopeDocuments(Builder $query): Builder
    {
        return $query->where('category', 'document');
    }

    protected function getIdPrefix(): string
    {
        return 'med';
    }
}
