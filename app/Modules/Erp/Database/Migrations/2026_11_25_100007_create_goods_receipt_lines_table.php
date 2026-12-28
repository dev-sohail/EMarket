<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('goods_receipt_lines')) {
            return;
        }

        Schema::create('goods_receipt_lines', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('grn_id', 36)->index();
            $table->string('po_line_id', 36)->nullable()->index();
            $table->string('product_id', 36)->nullable()->index();
            $table->string('variant_id', 36)->nullable();
            $table->string('batch_id', 36)->nullable();
            $table->decimal('qty_received', 18, 4)->default(0);
            $table->decimal('qty_accepted', 18, 4)->default(0);
            $table->decimal('qty_rejected', 18, 4)->default(0);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('goods_receipt_lines')) {
            Schema::dropIfExists('goods_receipt_lines');
        }
    }
};
