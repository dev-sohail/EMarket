<?php

namespace App\Modules\Catalog\Services;

use App\Models\Banner;
use App\Modules\Catalog\Contracts\BannerPresentationServiceInterface;
use Illuminate\Support\Collection;

/**
 * Turns stored banners into one normalized slide contract for every placement.
 *
 * A placement can contain multiple banner records, and a banner can contain an
 * image carousel or a video. Both are flattened into slides so the storefront
 * has one renderer regardless of how the content was entered in the admin.
 */
class BannerPresentationService implements BannerPresentationServiceInterface
{
    private const DEFAULT_LAYOUTS = [
        'homepage' => 'split',
        'promotional' => 'overlay',
        'sale' => 'color',
        'footer' => 'split',
    ];

    public function slides(string $position): Collection
    {
        return Banner::live()
            ->position($position)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get()
            ->flatMap(fn (Banner $banner) => $this->slidesFor($banner, $position))
            ->values();
    }

    private function slidesFor(Banner $banner, string $position): Collection
    {
        $layout = $banner->layout ?: (self::DEFAULT_LAYOUTS[$position] ?? 'split');
        $mediaType = $banner->media_type === 'video' && $banner->video_url ? 'video' : 'image';

        $images = $banner->images;
        $slides = $mediaType === 'video'
            ? [null]
            : ($images !== [] ? $images : [$banner->image]);

        $slides = array_values(array_filter($slides, fn ($value) => filled($value)));

        if ($slides === []) {
            // A colour-only sale banner still has a slide; it simply renders
            // without media.
            $slides = [null];
        }

        return collect($slides)->map(function ($image, int $index) use ($banner, $position, $layout, $mediaType) {
            $imageUrl = filled($image)
                ? media_url($image)
                : (media_url($banner->image) ?: $banner->media_url);

            return [
                'id' => $banner->getKey().'-'.$index,
                'banner_id' => $banner->getKey(),
                'position' => $position,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'description' => $banner->description,
                'cta_label' => $banner->cta_text,
                'cta_url' => $banner->url,
                'cta_secondary_label' => $banner->cta_text_2,
                'cta_secondary_url' => $banner->url_2,
                'media_type' => $mediaType,
                'image_url' => $mediaType === 'image' ? $imageUrl : null,
                'mobile_image_url' => media_url($banner->mobile_image),
                'video_url' => $mediaType === 'video' ? ($banner->video_url ?: $banner->media_url) : null,
                'poster_url' => $banner->poster_url,
                'background_type' => $this->backgroundType($banner),
                'background_image_url' => $banner->background_image_url,
                'background_video_url' => $banner->background_video_url,
                'overlay_opacity' => max(0, min(100, (int) ($banner->overlay_opacity ?? 35))),
                'layout' => $layout,
                'colour' => $banner->color,
                'autoplay' => (bool) $banner->autoplay,
                'muted' => (bool) $banner->muted,
                'loop' => (bool) $banner->loop,
                'duration' => max(1000, (int) ($banner->timedelay ?: 5000)),
            ];
        });
    }

    private function backgroundType(Banner $banner): string
    {
        if ($banner->background_type === 'video' && $banner->background_video_url) {
            return 'video';
        }

        if ($banner->background_type === 'image' && $banner->background_image_url) {
            return 'image';
        }

        return 'none';
    }
}
