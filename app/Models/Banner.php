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
        'media_type',
        'video_path',
        'poster_path',
        'mobile_image',
        'background_type',
        'background_image',
        'background_video',
        'overlay_opacity',
        'layout',
        'timedelay',
        'autoplay',
        'muted',
        'loop',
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
            'autoplay' => 'boolean',
            'muted' => 'boolean',
            'loop' => 'boolean',
            'sort_order' => 'integer',
            'timedelay' => 'integer',
            'overlay_opacity' => 'integer',
            'images' => 'array',
        ];
    }

    public function getImagesAttribute($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = is_array($value) ? $value : json_decode($value, true);

        if (! is_array($decoded)) {
            return [];
        }

        // Drop blanks and duplicates. A carousel whose list carried the same
        // path twice (the old form exposed two pickers for one `images_path[]`
        // field, and the picker JS appended without a guard) rendered the same
        // slide twice in the admin form and the storefront. De-duplicating on
        // read also repairs rows written before this was enforced on write.
        return array_values(array_filter(array_unique($decoded), fn ($path) => filled($path)));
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

    /**
     * Storefront visibility. A banner is live only inside its schedule window;
     * the admin list uses the same window for its Live/Scheduled/Expired state.
     */
    public function scopeLive(Builder $query): Builder
    {
        $now = Carbon::now();

        return $query->active()
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function scopePosition(Builder $query, string $position): Builder
    {
        return $query->where('position', $position);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id', '_id');
    }

    /**
     * `url` is the CTA destination column. Do not override it with a media URL —
     * doing so made every "Shop Now" link point at the banner image.
     */
    public function getMediaUrlAttribute(): ?string
    {
        if ($this->media_type === 'video') {
            return $this->getVideoUrlAttribute();
        }

        if (filled($this->image)) {
            return $this->storageUrl($this->image);
        }

        return $this->media?->url;
    }

    public function getVideoUrlAttribute(): ?string
    {
        if (filled($this->video_path)) {
            return $this->storageUrl($this->video_path);
        }

        return $this->media?->category === 'video' ? $this->media->url : null;
    }

    public function getPosterUrlAttribute(): ?string
    {
        return media_url($this->poster_path);
    }

    public function getBackgroundImageUrlAttribute(): ?string
    {
        return media_url($this->background_image);
    }

    public function getBackgroundVideoUrlAttribute(): ?string
    {
        return media_url($this->background_video);
    }

    private function storageUrl(string $path): string
    {
        return media_url($path) ?? '';
    }

    protected function getIdPrefix(): string
    {
        return 'ban';
    }
}
