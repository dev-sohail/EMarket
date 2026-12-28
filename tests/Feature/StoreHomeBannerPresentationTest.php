<?php

namespace Tests\Feature;

use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the shared storefront banner renderer.
 *
 * The old homepage view read one Banner row per placement and used the CTA
 * `url` column as the image src, so multiple records, scheduled windows,
 * videos and background media were all invisible (or rendered broken URLs).
 */
class StoreHomeBannerPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_homepage_banners_render_as_one_carousel(): void
    {
        Banner::create([
            'title' => 'First Hero',
            'position' => 'homepage',
            'description' => 'First description',
            'cta_text' => 'First CTA',
            'url' => 'https://example.test/first',
            'images' => ['banners/first.jpg'],
            'is_active' => true,
            'sort_order' => 1,
        ]);
        Banner::create([
            'title' => 'Second Hero',
            'position' => 'homepage',
            'description' => 'Second description',
            'cta_text' => 'Second CTA',
            'url' => 'https://example.test/second',
            'image' => 'banners/second.jpg',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-banner-carousel', $html);
        $this->assertStringContainsString('First Hero', $html);
        $this->assertStringContainsString('Second Hero', $html);
        $this->assertStringContainsString(asset('storage/banners/first.jpg'), $html);
        $this->assertStringContainsString(asset('storage/banners/second.jpg'), $html);
        $this->assertStringContainsString('href="https://example.test/first"', $html);
        $this->assertStringContainsString('href="https://example.test/second"', $html);
    }

    public function test_scheduled_and_expired_banners_are_hidden(): void
    {
        Banner::create([
            'title' => 'Live Hero',
            'position' => 'homepage',
            'images' => ['banners/live.jpg'],
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);
        Banner::create([
            'title' => 'Future Hero',
            'position' => 'homepage',
            'images' => ['banners/future.jpg'],
            'is_active' => true,
            'starts_at' => now()->addDay(),
        ]);
        Banner::create([
            'title' => 'Expired Hero',
            'position' => 'homepage',
            'images' => ['banners/expired.jpg'],
            'is_active' => true,
            'ends_at' => now()->subDay(),
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Live Hero', $html);
        $this->assertStringNotContainsString('Future Hero', $html);
        $this->assertStringNotContainsString('Expired Hero', $html);
    }

    public function test_video_and_background_media_render_real_media_sources(): void
    {
        Banner::create([
            'title' => 'Video Hero',
            'position' => 'homepage',
            'media_type' => 'video',
            'video_path' => 'banners/hero.mp4',
            'poster_path' => 'banners/hero-poster.jpg',
            'is_active' => true,
        ]);
        Banner::create([
            'title' => 'Background Hero',
            'position' => 'promotional',
            'background_type' => 'video',
            'background_video' => 'banners/background.mp4',
            'overlay_opacity' => 50,
            'is_active' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-banner-video', $html);
        $this->assertStringContainsString(asset('storage/banners/hero.mp4'), $html);
        $this->assertStringContainsString(asset('storage/banners/hero-poster.jpg'), $html);
        $this->assertStringContainsString(asset('storage/banners/background.mp4'), $html);
        $this->assertStringContainsString('rgba(0,0,0,0.50)', $html);
    }

    public function test_image_source_is_not_taken_from_the_cta_url(): void
    {
        Banner::create([
            'title' => 'CTA Link Hero',
            'position' => 'homepage',
            'image' => 'banners/hero.jpg',
            'url' => 'https://example.test/shop',
            'cta_text' => 'Shop Now',
            'is_active' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('src="'.asset('storage/banners/hero.jpg').'"', $html);
        $this->assertStringContainsString('href="https://example.test/shop"', $html);
        $this->assertStringNotContainsString('src="https://example.test/shop"', $html);
    }

    public function test_all_four_placements_render_through_the_shared_component(): void
    {
        foreach (['homepage', 'promotional', 'sale', 'footer'] as $position) {
            Banner::create([
                'title' => ucfirst($position).' Banner',
                'position' => $position,
                'image' => 'banners/'.$position.'.jpg',
                'color' => $position === 'sale' ? '#112233' : null,
                'is_active' => true,
            ]);
        }

        $html = $this->get('/')->assertOk()->getContent();

        foreach (['homepage', 'promotional', 'sale', 'footer'] as $position) {
            $this->assertStringContainsString(ucfirst($position).' Banner', $html);
        }
    }
}
