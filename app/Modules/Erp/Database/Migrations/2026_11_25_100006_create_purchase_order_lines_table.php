<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_order_lines')) {
            return;
        }

        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('po_id', 36)->index();
            $table->string('product_id', 36)->nullable()->index();
            $table->string('variant_id', 36)->nullable();
            $table->decimal('qty_ordered', 18, 4)->default(0);
            $table->decimal('qty_received', 18, 4)->default(0);
            $table->decimal('qty_billed', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 4)->default(0);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_order_lines')) {
            Schema::dropIfExists('purchase_order_lines');
        }
    }
};
