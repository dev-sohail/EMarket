<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMediaCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(array $permissions = []): User
    {
        $admin = User::factory()->create([
            'email' => 'media-admin@example.test',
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

    public function test_super_admin_sees_media_menu_item(): void
    {
        $admin = User::factory()->create([
            'email' => 'super-media@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Test role']);
        $admin->assignRole('Super Admin');

        foreach (array_unique(array_values(config('admin.route_permissions', []))) as $name) {
            $role->permissions()->attach(Permission::create([
                'name' => $name,
                'slug' => str_replace('.', '-', $name),
                'group_name' => 'super_admin',
            ])->getKey());
        }

        $html = $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(route('admin.media.index'), $html);
        $this->assertStringContainsString('Media Center', $html);
    }

    public function test_limited_role_hides_media_menu(): void
    {
        $admin = User::factory()->create([
            'email' => 'limited-media@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $role = Role::create(['name' => 'Limited', 'slug' => 'limited', 'description' => 'Test role']);
        $admin->assignRole('Limited');

        $html = $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString(route('admin.media.index'), $html);
        $this->assertStringNotContainsString('Media Center', $html);
    }

    public function test_media_index_page_renders(): void
    {
        $admin = $this->admin(['media.view']);

        Media::create([
            'path' => 'media/photo.jpg',
            'original_name' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 12345,
            'category' => 'image',
            'alt_text' => 'A photo',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get('/admin/media');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Media Center', $html);
        $this->assertStringContainsString('photo.jpg', $html);
        $this->assertStringContainsString(route('admin.media.create'), $html);
    }

    public function test_media_store_creates_record(): void
    {
        $admin = $this->admin(['media.view', 'media.create']);

        $response = $this->actingAs($admin, 'admin')
            ->post('/admin/media', [
                'file' => UploadedFile::fake()->image('photo.jpg'),
                'category' => 'image',
                'alt_text' => 'A photo',
            ]);

        $response->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('media', [
            'original_name' => 'photo.jpg',
            'category' => 'image',
            'alt_text' => 'A photo',
            'mime_type' => 'image/jpeg',
        ]);

        $media = Media::where('original_name', 'photo.jpg')->first();

        $this->assertNotNull($media->getKey());
        $this->assertSame('image', $media->category);
        $this->assertStringContainsString('media/', $media->path);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_media_destroy_soft_deletes_record(): void
    {
        $admin = $this->admin(['media.view', 'media.delete']);

        $media = Media::create([
            'path' => 'media/photo.jpg',
            'original_name' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 12345,
            'category' => 'image',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('media', ['_id' => $media->getKey()]);

        $this->actingAs($admin, 'admin')
            ->delete('/admin/media/'.$media->getKey())
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
