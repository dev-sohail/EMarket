<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\InventoryLot;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductVariant;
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

    public function test_an_outbound_entry_cannot_consume_reserved_stock(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'receipt',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-RESERVED',
                'quantity' => 5,
            ])
            ->assertRedirect();

        Inventory::where('product_id', $product->getKey())->update(['reserved_quantity' => 2]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'issue',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-RESERVED',
                'quantity' => 4,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(5, InventoryLot::where('lot_number', 'LOT-RESERVED')->firstOrFail()->quantity);
        $this->assertSame(5, Inventory::where('product_id', $product->getKey())->firstOrFail()->quantity);
        $this->assertSame(1, StockEntry::count());
    }

    public function test_a_failed_import_row_rolls_back_its_partial_lot_mutation(): void
    {
        $admin = $this->admin();
        $product = $this->product('CSV-RESERVE');

        $csv = "product,lot_number,type,quantity\n"
            .$product->sku.",LOT-BATCH,receipt,5\n"
            .$product->sku.",LOT-BATCH,issue,6\n";

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.imports.store'), [
                'stock_file' => UploadedFile::fake()->createWithContent('stock.csv', $csv),
            ])
            ->assertRedirect();

        $import = StockImport::firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.imports.post', $import->getKey()))
            ->assertRedirect();

        $import->refresh();
        $this->assertSame('failed', $import->status);
        $this->assertSame(1, $import->processed_rows);
        $this->assertSame(1, $import->failed_rows);
        $this->assertSame(5, InventoryLot::where('lot_number', 'LOT-BATCH')->firstOrFail()->quantity);
        $this->assertSame(5, Inventory::where('product_id', $product->getKey())->firstOrFail()->quantity);
        $this->assertSame(1, StockEntry::count());
    }

    public function test_lots_page_links_to_a_prefilled_stock_entry_and_filtered_ledger(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'opening',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-VIEW-2',
                'quantity' => 3,
            ])
            ->assertRedirect();

        $lotsHtml = $this->actingAs($admin, 'admin')
            ->get(route('admin.inventory.lots'))
            ->assertOk()
            ->getContent();

        $postUrl = route('admin.inventory.stock-entries.create', [
            'product_id' => $product->getKey(),
            'lot_number' => 'LOT-VIEW-2',
        ]);
        $this->assertStringContainsString(e($postUrl), $lotsHtml);
        $this->assertStringContainsString(e(route('admin.inventory.stock-entries.index', ['lot' => 'LOT-VIEW-2'])), $lotsHtml);

        $formHtml = $this->actingAs($admin, 'admin')
            ->get($postUrl)
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('value="LOT-VIEW-2"', $formHtml);
        $this->assertStringContainsString('value="'.$product->getKey().'"', $formHtml);

        $ledgerHtml = $this->actingAs($admin, 'admin')
            ->get(route('admin.inventory.stock-entries.index', ['lot' => 'LOT-VIEW-2']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('LOT-VIEW-2', $ledgerHtml);
    }

    public function test_stock_entry_validation_rejects_negative_receipts_and_mismatched_variants(): void
    {
        $admin = $this->admin();
        $product = $this->product();
        $otherProduct = $this->product('STOCK-2');
        $foreignVariant = ProductVariant::create([
            'product_id' => $otherProduct->getKey(),
            'sku' => 'VAR-FOREIGN-1',
            'name' => 'Foreign Variant',
            'price' => 10,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'receipt',
                'product_id' => $product->getKey(),
                'quantity' => -5,
            ])
            ->assertSessionHasErrors('quantity');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'receipt',
                'product_id' => $product->getKey(),
                'variant_id' => $foreignVariant->getKey(),
                'quantity' => 5,
            ])
            ->assertSessionHasErrors('variant_id');

        $this->assertSame(0, StockEntry::count());
        $this->assertSame(0, InventoryLot::count());
    }

    public function test_a_depleted_lot_is_marked_depleted_and_reactivated_on_restock(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'receipt',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-CYCLE',
                'quantity' => 2,
            ])
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'issue',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-CYCLE',
                'quantity' => 2,
            ])
            ->assertRedirect();

        $lot = InventoryLot::where('lot_number', 'LOT-CYCLE')->firstOrFail();
        $this->assertSame(0, $lot->quantity);
        $this->assertSame('depleted', $lot->status);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.inventory.stock-entries.store'), [
                'type' => 'receipt',
                'product_id' => $product->getKey(),
                'lot_number' => 'LOT-CYCLE',
                'quantity' => 3,
            ])
            ->assertRedirect();

        $lot->refresh();
        $this->assertSame(3, $lot->quantity);
        $this->assertSame('active', $lot->status);
    }
}
