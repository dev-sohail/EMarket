<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quote lines
        if (! Schema::hasTable('quote_lines')) {
            Schema::create('quote_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('quote_id', 36);
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->integer('qty');
                $table->decimal('unit_price', 18, 4);
                $table->decimal('tax_rate', 5, 4)->default(0);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->json('notes')->nullable();
                $table->timestamps();
                $table->foreign('quote_id')->references('_id')->on('quotes')->onDelete('cascade');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('restrict');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('restrict');
                $table->index('quote_id', 'quote_lines_quote_index');
                $table->index('product_id', 'quote_lines_product_index');
            });
        }

        // Credit note lines
        if (! Schema::hasTable('credit_note_lines')) {
            Schema::create('credit_note_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('cn_id', 36);
                $table->string('invoice_line_id', 36)->nullable();
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->integer('qty');
                $table->decimal('unit_price', 18, 4);
                $table->decimal('tax_rate', 5, 4)->default(0);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->text('reason')->nullable();
                $table->timestamps();
                $table->foreign('cn_id')->references('_id')->on('credit_notes')->onDelete('cascade');
                $table->foreign('invoice_line_id')->references('_id')->on('invoice_lines')->onDelete('set null');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('restrict');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('restrict');
                $table->index('cn_id', 'credit_note_lines_cn_index');
                $table->index('invoice_line_id', 'credit_note_lines_invoice_line_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_note_lines');
        Schema::dropIfExists('quote_lines');
    }
};
