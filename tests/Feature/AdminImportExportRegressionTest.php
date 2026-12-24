<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Modules\System\Services\Shared\ImportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminImportExportRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $admin = User::factory()->create([
            'email' => 'import-export-admin@example.test',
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

        return $admin;
    }

    public function test_the_sample_csv_is_generated_without_an_undefined_function(): void
    {
        $response = $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.import-export.sample', 'categories'))
            ->assertOk();

        $this->assertStringContainsString('parent_id,name,slug', $response->streamedContent());
        $this->assertStringContainsString('Sample Name', $response->streamedContent());
    }

    public function test_importing_a_new_product_saves_its_relations(): void
    {
        $result = app(ImportExportService::class)->importRow('products', [
            'name' => 'Imported Product',
            'slug' => 'imported-product',
            'sku' => 'IMP-001',
            'base_price' => '100.00',
            'categories' => 'Electronics|Gadgets',
            'brand' => 'Acme',
            'tags' => 'new',
        ]);

        $this->assertTrue($result['imported']);

        $product = Product::where('slug', 'imported-product')->firstOrFail();
        $this->assertSame(2, $product->categories()->count());
        $this->assertSame(1, $product->brands()->count());
        $this->assertSame('Acme', $product->brands()->first()->name);
        $this->assertSame(1, $product->tags()->count());
    }

    public function test_import_errors_do_not_expose_database_details(): void
    {
        $this->mock(ImportExportService::class, function ($mock) {
            $mock->shouldReceive('schema')->andReturn([
                'label' => 'Categories',
                'columns' => ['name', 'slug'],
            ]);
            $mock->shouldReceive('importRow')
                ->andThrow(new \RuntimeException('SQLSTATE[23000]: INSERT INTO categories (`slug`) values (?) duplicate entry'));
        });

        $csv = "name,slug\nBad Row,bad-row\n";

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.import-export.import', 'categories'), [
                'csv_file' => UploadedFile::fake()->createWithContent('categories.csv', $csv),
            ])
            ->assertRedirect();

        $errors = session('import_errors');
        $this->assertNotEmpty($errors);

        foreach ($errors as $error) {
            $this->assertStringNotContainsString('SQLSTATE', $error);
            $this->assertStringNotContainsString('INSERT INTO', $error);
        }
    }
}
