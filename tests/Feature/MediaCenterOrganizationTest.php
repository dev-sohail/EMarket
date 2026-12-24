<?php

namespace Tests\Feature;

use App\Console\Commands\OrganizeMediaLibrary;
use App\Models\Banner;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Popup;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Modules\Content\Services\MediaLibraryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression coverage for two related defects:
 *
 *  1. A blank/legacy media path reached Blade unguarded and produced
 *     <img src=""> in the Media Center and the banner list.
 *  2. Public uploads were scattered across feature folders instead of being
 *     registered in, and grouped by category inside, the Media Center.
 */
class MediaCenterOrganizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    protected function admin(array $permissions = []): User
    {
        $admin = User::factory()->create([
            'email' => 'organize-admin@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $role = Role::create(['name' => 'Admin', 'slug' => 'admin', 'description' => 'Test role']);
        $admin->assignRole('Admin');

        foreach ($permissions as $name) {
            $role->permissions()->attach(Permission::create([
                'name' => $name,
                'slug' => str_replace('.', '-', $name),
                'group_name' => 'media',
            ])->getKey());
        }

        return $admin;
    }

    public function test_media_url_returns_null_for_blank_paths(): void
    {
        $this->assertNull(media_url(null));
        $this->assertNull(media_url(''));
        $this->assertNull(media_url('   '));

        $media = Media::create([
            'path' => '',
            'original_name' => 'empty.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 0,
            'category' => 'image',
            'is_active' => true,
        ]);

        $this->assertNull($media->url);
    }

    public function test_media_url_normalizes_legacy_prefixes_and_preserves_remote_urls(): void
    {
        $this->assertSame(asset('storage/products/a.jpg'), media_url('products/a.jpg'));
        $this->assertSame(asset('storage/products/a.jpg'), media_url('/products/a.jpg'));
        $this->assertSame(asset('storage/products/a.jpg'), media_url('storage/products/a.jpg'));
        $this->assertSame('https://cdn.example.test/a.jpg', media_url('https://cdn.example.test/a.jpg'));
    }

    public function test_media_index_never_emits_an_empty_image_source(): void
    {
        Media::create([
            'path' => '',
            'original_name' => 'blank.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 0,
            'category' => 'image',
            'is_active' => true,
        ]);

        $html = $this->actingAs($this->admin(['media.view']), 'admin')
            ->get('/admin/media')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('src=""', $html);
        $this->assertStringNotContainsString('href=""', $html);
        $this->assertStringContainsString('blank.jpg', $html);
    }

    public function test_banner_index_never_emits_an_empty_image_source(): void
    {
        Banner::create([
            'title' => 'Colour only banner',
            'position' => 'homepage',
            'image' => null,
            'images' => [],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $html = $this->actingAs($this->admin(['banners.view']), 'admin')
            ->get('/admin/banners')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('src=""', $html);
        $this->assertStringContainsString('Colour only banner', $html);
    }

    public function test_uploads_are_registered_and_grouped_in_category_folders(): void
    {
        /** @var MediaLibraryService $library */
        $library = app(MediaLibraryService::class);

        $image = $library->store(UploadedFile::fake()->image('photo.jpg'), 'image');
        $video = $library->store(
            UploadedFile::fake()->create('clip.mp4', 10, 'video/mp4'),
            'video'
        );
        $document = $library->store(
            UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            'document'
        );

        $this->assertStringStartsWith('media/images/', $image->path);
        $this->assertStringStartsWith('media/videos/', $video->path);
        $this->assertStringStartsWith('media/documents/', $document->path);
        $this->assertSame('image', $image->category);
        $this->assertSame('video', $video->category);
        $this->assertSame('document', $document->category);

        foreach ([$image, $video, $document] as $media) {
            Storage::disk('public')->assertExists($media->path);
            $this->assertDatabaseHas('media', ['_id' => $media->getKey(), 'path' => $media->path]);
        }
    }

    public function test_organize_path_maps_legacy_folders_to_media_categories(): void
    {
        /** @var MediaLibraryService $library */
        $library = app(MediaLibraryService::class);

        $this->assertSame('media/images/old.jpg', $library->organizePath('products/old.jpg'));
        $this->assertSame('media/images/logo.png', $library->organizePath('settings/logo.png'));
        $this->assertSame('media/videos/clip.mp4', $library->organizePath('media/clip.mp4'));
        $this->assertSame('media/documents/paper.pdf', $library->organizePath('media/paper.pdf'));
        $this->assertSame('media/images/already.jpg', $library->organizePath('media/images/already.jpg'));
        $this->assertNull($library->organizePath(''));
    }

    public function test_organize_command_moves_files_and_rewrites_references(): void
    {
        $disk = Storage::disk('public');
        $disk->put('products/legacy.jpg', 'image-bytes');
        $disk->put('settings/logo.png', 'logo-bytes');
        $disk->put('media/clip.mp4', 'video-bytes');

        $popup = Popup::factory()->create(['image' => 'products/legacy.jpg']);

        $banner = Banner::create([
            'title' => 'Carousel',
            'position' => 'homepage',
            'images' => ['products/legacy.jpg'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Setting::put('store_logo', 'settings/logo.png');

        $oldMedia = Media::create([
            'path' => 'media/clip.mp4',
            'original_name' => 'clip.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 11,
            'category' => 'video',
            'is_active' => true,
        ]);

        $this->assertSame(0, Artisan::call(OrganizeMediaLibrary::class));

        $disk->assertExists('media/images/legacy.jpg');
        $disk->assertExists('media/images/logo.png');
        $disk->assertExists('media/videos/clip.mp4');
        $disk->assertMissing('products/legacy.jpg');
        $disk->assertMissing('settings/logo.png');
        $disk->assertMissing('media/clip.mp4');

        $this->assertSame('media/images/legacy.jpg', $popup->fresh()->image);
        $this->assertSame(['media/images/legacy.jpg'], $banner->fresh()->images);
        $this->assertSame('media/images/logo.png', Setting::where('key', 'store_logo')->first()->value);
        $this->assertSame('media/videos/clip.mp4', $oldMedia->fresh()->path);

        // Every migrated file is now managed from the Media Center.
        $this->assertDatabaseHas('media', ['path' => 'media/images/legacy.jpg']);
        $this->assertDatabaseHas('media', ['path' => 'media/images/logo.png']);

        // Idempotent: a second run changes nothing.
        $this->assertSame(0, Artisan::call(OrganizeMediaLibrary::class));
        $disk->assertExists('media/images/legacy.jpg');
    }

    public function test_organize_registers_existing_category_files_missing_from_the_library(): void
    {
        Storage::disk('public')->put('media/images/orphan.jpg', 'image-bytes');

        $this->assertSame(0, Artisan::call(OrganizeMediaLibrary::class));

        $this->assertDatabaseHas('media', [
            'path' => 'media/images/orphan.jpg',
            'category' => 'image',
            'original_name' => 'orphan.jpg',
            'mime_type' => 'image/jpeg',
        ]);

        // A second run is still a no-op.
        $this->assertSame(0, Artisan::call(OrganizeMediaLibrary::class));
        $this->assertSame(1, Media::where('path', 'media/images/orphan.jpg')->count());
    }

    public function test_organize_dry_run_does_not_change_anything(): void
    {
        Storage::disk('public')->put('products/legacy.jpg', 'image-bytes');

        $this->assertSame(0, Artisan::call(OrganizeMediaLibrary::class, ['--dry-run' => true]));

        Storage::disk('public')->assertExists('products/legacy.jpg');
        Storage::disk('public')->assertMissing('media/images/legacy.jpg');
    }
}
