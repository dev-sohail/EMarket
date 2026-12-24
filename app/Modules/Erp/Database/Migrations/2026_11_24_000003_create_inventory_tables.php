<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product variants - rename price to base_price and increase precision
        if (Schema::hasTable('product_variants')) {
            Schema::table('product_variants', function (Blueprint $table) {
                if (Schema::hasColumn('product_variants', 'price') && ! Schema::hasColumn('product_variants', 'base_price')) {
                    $table->renameColumn('price', 'base_price');
                }
                if (Schema::hasColumn('product_variants', 'base_price')) {
                    $table->decimal('base_price', 18, 4)->change();
                }
                if (Schema::hasColumn('product_variants', 'cost_price')) {
                    $table->decimal('cost_price', 18, 4)->nullable()->change();
                }
            });
        }

        // Product images - add is_public
        if (Schema::hasTable('product_images')) {
            Schema::table('product_images', function (Blueprint $table) {
                if (! Schema::hasColumn('product_images', 'is_public')) {
                    $table->boolean('is_public')->default(true)->after('is_primary');
                }
            });
        }

        // Create new tables that don't exist

        // Batches table
        if (! Schema::hasTable('batches')) {
            Schema::create('batches', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->char('batch_number', 100);
                $table->json('serial_numbers')->nullable();
                $table->date('received_date');
                $table->date('expiry_date')->nullable();
                $table->decimal('unit_cost', 18, 4);
                $table->string('supplier_id', 36)->nullable();
                $table->string('grn_id', 36)->nullable();
                $table->char('status', 30)->default('available');
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('cascade');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('cascade');
                $table->foreign('supplier_id')->references('_id')->on('suppliers')->onDelete('set null');
                $table->unique(['company_id', 'batch_number', 'product_id'], 'batches_company_batch_product_unique');
                $table->index('status', 'batches_status_index');
                $table->index('received_date', 'batches_received_date_index');
                $table->index('expiry_date', 'batches_expiry_date_index');
            });
        }

        // Stock movements table
        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->string('batch_id', 36)->nullable();
                $table->string('location_id', 36);
                $table->string('to_location_id', 36)->nullable();
                $table->integer('qty');
                $table->decimal('unit_cost', 18, 4);
                $table->decimal('unit_price', 18, 4)->nullable();
                $table->char('ref_type', 50);
                $table->string('ref_id', 36)->nullable();
                $table->string('ref_line_id', 36)->nullable();
                $table->string('user_id', 36)->nullable();
                $table->char('ip_address', 45)->nullable();
                $table->json('notes')->nullable();
                $table->string('journal_entry_id', 36)->nullable();
                $table->timestamps();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('cascade');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('cascade');
                $table->foreign('batch_id')->references('_id')->on('batches')->onDelete('set null');
                $table->foreign('location_id')->references('_id')->on('locations')->onDelete('restrict');
                $table->foreign('to_location_id')->references('_id')->on('locations')->onDelete('restrict');
                $table->foreign('journal_entry_id')->references('_id')->on('journal_entries')->onDelete('set null');
                $table->index(['product_id', 'location_id', 'batch_id'], 'stock_movements_product_loc_batch_index');
                $table->index('ref_type', 'stock_movements_ref_type_index');
                $table->index('ref_id', 'stock_movements_ref_id_index');
                $table->index('created_at', 'stock_movements_created_at_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('batches');

        if (Schema::hasTable('product_images')) {
            Schema::table('product_images', function (Blueprint $table) {
                if (Schema::hasColumn('product_images', 'is_public')) {
                    $table->dropColumn('is_public');
                }
            });
        }

        if (Schema::hasTable('product_variants')) {
            Schema::table('product_variants', function (Blueprint $table) {
                if (Schema::hasColumn('product_variants', 'base_price')) {
                    $table->renameColumn('base_price', 'price');
                    $table->decimal('price', 12, 2)->change();
                }
                $table->decimal('cost_price', 12, 2)->nullable()->change();
            });
        }
    }
};
