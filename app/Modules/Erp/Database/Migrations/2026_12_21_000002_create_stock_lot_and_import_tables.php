<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock entries are the authoritative, immutable ledger for manual receipts,
 * openings, adjustments and issues. Lots carry the batch/lot balances those
 * entries move. Imports stage CSV rows before they are posted as entries.
 *
 * The existing `inventories` table remains the fast projection used by the
 * cart and checkout; StockEntryService keeps both sides in one transaction.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_lots')) {
            Schema::create('inventory_lots', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->string('lot_number', 100)->default('DEFAULT');
                $table->integer('quantity')->default(0);
                $table->decimal('unit_cost', 18, 4)->default(0);
                $table->date('received_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('supplier', 255)->nullable();
                $table->string('location', 255)->nullable();
                $table->string('status', 30)->default('active');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['product_id', 'variant_id'], 'inventory_lots_product_variant_index');
                $table->index(['product_id', 'lot_number'], 'inventory_lots_product_lot_index');
                $table->index('expiry_date', 'inventory_lots_expiry_index');
            });
        }

        if (! Schema::hasTable('stock_entries')) {
            Schema::create('stock_entries', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('entry_number', 60)->unique('stock_entries_number_unique');
                $table->enum('type', ['receipt', 'opening', 'adjustment', 'issue', 'return', 'damage']);
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->string('lot_id', 36)->nullable();
                $table->integer('quantity');
                $table->decimal('unit_cost', 18, 4)->default(0);
                $table->date('entry_date')->nullable();
                $table->string('reference', 255)->nullable();
                $table->text('notes')->nullable();
                $table->string('user_id', 36)->nullable();
                $table->timestamps();

                $table->index(['product_id', 'variant_id'], 'stock_entries_product_variant_index');
                $table->index('lot_id', 'stock_entries_lot_index');
                $table->index('entry_date', 'stock_entries_date_index');
            });
        }

        if (! Schema::hasTable('stock_imports')) {
            Schema::create('stock_imports', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('batch_number', 60)->unique('stock_imports_batch_number_unique');
                $table->string('file_name', 255)->nullable();
                $table->enum('status', ['draft', 'posted', 'failed'])->default('draft');
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('processed_rows')->default(0);
                $table->unsignedInteger('failed_rows')->default(0);
                $table->string('created_by', 36)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('stock_import_rows')) {
            Schema::create('stock_import_rows', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('stock_import_id', 36);
                $table->unsignedInteger('row_number');
                $table->string('product_id', 36)->nullable();
                $table->string('variant_id', 36)->nullable();
                $table->string('lot_number', 100)->nullable();
                $table->string('type', 30)->default('receipt');
                $table->integer('quantity')->nullable();
                $table->decimal('unit_cost', 18, 4)->nullable();
                $table->date('entry_date')->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('reference', 255)->nullable();
                $table->string('notes', 500)->nullable();
                $table->enum('status', ['pending', 'posted', 'error'])->default('pending');
                $table->text('error_message')->nullable();
                $table->timestamps();

                $table->index(['stock_import_id', 'row_number'], 'stock_import_rows_import_row_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_import_rows');
        Schema::dropIfExists('stock_imports');
        Schema::dropIfExists('stock_entries');
        Schema::dropIfExists('inventory_lots');
    }
};
