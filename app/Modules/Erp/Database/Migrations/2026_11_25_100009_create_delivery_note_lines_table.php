<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('delivery_note_lines')) {
            Schema::create('delivery_note_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('dn_id', 36)->index();
                $table->string('order_line_id', 36)->nullable()->index();
                $table->string('product_id', 36)->nullable()->index();
                $table->string('variant_id', 36)->nullable();
                $table->string('batch_id', 36)->nullable();
                $table->integer('qty_delivered')->default(0);
                $table->integer('qty_returned')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('delivery_note_lines')) {
            Schema::dropIfExists('delivery_note_lines');
        }
    }
};
