<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\InventoryLot;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockEntry;
use App\Models\StockImport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Guards the lot-aware stock ledger. Manual entries and staged CSV imports
 * must update the lot balance, the immutable entry ledger and the inventories
 * projection used by cart/checkout in one transaction.
 */
class StockEntryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $admin = User::factory()->create([
            'email' => 'stock-admin@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => true,
        ]);

        $role = Role::create(['name' => 'Admin', 'slug' => 'admin', 'description' => 'Test role']);
        $admin->assignRole('Admin');

        foreach (['inventory.view', 'inventory.update'] as $name) {
            $role->permissions()->attach(Permission::create([
                'name' => $name,
                'slug' => str_replace('.', '-', $name),
                'group_name' => 'inventory',
            ])->getKey());
        }

        return $admin;
    }

    protected function product(string $sku = 'STOCK-1'): Product
    {
        return Product::factory()->create([
            'name' => 'Stock Item '.$sku,
            'sku' => $sku,
            'stock_quantity' => 0,
        ]);
    }

    public function test_a_receipt_creates_a_lot_an_entry_and_the_inventory_projection(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'receipt',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-1',
                'quantity' => 10,
                'unit_cost' => 12.50,
                'reference' => 'PO-100',
            ])
            ->assertRedirect();

        $lot = InventoryLot::where('product_id', $product->getKey())
            ->where('lot_number', 'LOT-1')
            ->firstOrFail();

        $this->assertSame(10, $lot->quantity);
        $this->assertSame('12.5000', (string) $lot->unit_cost);

        $entry = StockEntry::where('lot_id', $lot->getKey())->firstOrFail();
        $this->assertSame('receipt', $entry->type);
        $this->assertSame(10, $entry->quantity);
        $this->assertSame('PO-100', $entry->reference);

        $inventory = Inventory::where('product_id', $product->getKey())->firstOrFail();
        $this->assertSame(10, $inventory->quantity);
    }

    public function test_an_issue_larger_than_the_lot_balance_is_rejected(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'receipt',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-1',
                'quantity' => 5,
            ])
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'issue',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-1',
                'quantity' => 6,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, StockEntry::count());
        $this->assertSame(5, InventoryLot::firstOrFail()->quantity);
        $this->assertSame(5, Inventory::firstOrFail()->quantity);
    }

    public function test_lots_and_entries_are_visible_in_the_admin(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'opening',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-VIEW',
                'quantity' => 3,
            ])
            ->assertRedirect();

        $lots = $this->actingAs($admin, 'admin')
            ->get(route('admin.inventory.lots'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('LOT-VIEW', $lots);

        $entries = $this->actingAs($admin, 'admin')
            ->get(route('admin.inventory.stock-entries.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Opening', $entries);
    }

    public function test_a_csv_import_is_staged_then_posted_to_stock(): void
    {
        $admin = $this->admin();
        $product = $this->product('CSV-1');

        $csv = "product,lot_number,quantity,unit_cost,entry_date\n"
            .$product->sku.",LOT-CSV,12,3.50,2026-12-21\n";

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.imports.store'), [
                'stock_file' => UploadedFile::fake()->createWithContent('stock.csv', $csv),
            ])
            ->assertRedirect();

        $import = StockImport::firstOrFail();
        $this->assertSame('draft', $import->status);
        $this->assertSame(1, $import->total_rows);
        $this->assertSame('pending', $import->rows()->firstOrFail()->status);
        $this->assertFalse(Inventory::where('product_id', $product->getKey())->exists());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.imports.post', $import->getKey()))
            ->assertRedirect();

        $import->refresh();
        $this->assertSame('posted', $import->status);
        $this->assertSame(1, $import->processed_rows);
        $this->assertSame(0, $import->failed_rows);

        $lot = InventoryLot::where('lot_number', 'LOT-CSV')->firstOrFail();
        $this->assertSame(12, $lot->quantity);
        $this->assertSame(12, Inventory::where('product_id', $product->getKey())->firstOrFail()->quantity);
        $this->assertSame(1, StockEntry::where('lot_id', $lot->getKey())->count());
    }
}
