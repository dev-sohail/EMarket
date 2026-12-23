<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the unified admin banner form. Every placement must be able to save
 * the same image / carousel / video / background contract the storefront now
 * renders, instead of silently dropping fields the form never posted.
 */
class AdminBannerMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $admin = User::factory()->create([
            'email' => 'banner-media-admin@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $role = Role::create(['name' => 'Admin', 'slug' => 'admin', 'description' => 'Test role']);
        $admin->assignRole('Admin');

        foreach (['banners.view', 'banners.create', 'banners.update'] as $name) {
            $role->permissions()->attach(Permission::create([
                'name' => $name,
                'slug' => str_replace('.', '-', $name),
                'group_name' => 'banners',
            ])->getKey());
        }

        return $admin;
    }

    public function test_the_form_exposes_the_unified_media_controls(): void
    {
        $html = $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.banners.create'))
            ->assertOk()
            ->getContent();

        foreach ([
            'name="media_type"',
            'name="video_path"',
            'name="poster_path"',
            'name="background_type"',
            'name="background_image"',
            'name="background_video"',
            'name="overlay_opacity"',
            'name="layout"',
            'name="autoplay"',
        ] as $field) {
            $this->assertStringContainsString($field, $html);
        }
    }

    public function test_a_homepage_video_banner_is_saved_without_carousel_images(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.banners.store'), [
                'position' => 'homepage',
                'title' => 'Video Hero',
                'media_type' => 'video',
                'video_path' => 'banners/video.mp4',
                'poster_path' => 'banners/poster.jpg',
                'autoplay' => 1,
                'muted' => 1,
                'loop' => 1,
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::where('title', 'Video Hero')->firstOrFail();
        $this->assertSame('video', $banner->media_type);
        $this->assertSame('banners/video.mp4', $banner->video_path);
        $this->assertSame('banners/poster.jpg', $banner->poster_path);
        $this->assertSame([], $banner->images);
        $this->assertTrue($banner->autoplay);
        $this->assertTrue($banner->muted);
        $this->assertTrue($banner->loop);
    }

    public function test_a_footer_banner_keeps_background_media_settings(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.banners.store'), [
                'position' => 'footer',
                'title' => 'Background Footer',
                'image_path' => 'banners/footer.jpg',
                'background_type' => 'image',
                'background_image' => 'banners/footer-bg.jpg',
                'overlay_opacity' => 60,
                'layout' => 'overlay',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::where('title', 'Background Footer')->firstOrFail();
        $this->assertSame('image', $banner->background_type);
        $this->assertSame('banners/footer-bg.jpg', $banner->background_image);
        $this->assertSame(60, $banner->overlay_opacity);
        $this->assertSame('overlay', $banner->layout);
    }

    public function test_switching_a_carousel_banner_to_video_clears_the_images(): void
    {
        $banner = Banner::create([
            'title' => 'Old Hero',
            'position' => 'homepage',
            'images' => ['banners/old.jpg'],
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->put(route('admin.banners.update', $banner->getKey()), [
                'position' => 'homepage',
                'title' => 'Video Hero',
                'media_type' => 'video',
                'video_path' => 'banners/new.mp4',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $fresh = $banner->fresh();
        $this->assertSame('video', $fresh->media_type);
        $this->assertSame('banners/new.mp4', $fresh->video_path);
        $this->assertSame([], $fresh->images);
        $this->assertNull($fresh->image);
    }
}
