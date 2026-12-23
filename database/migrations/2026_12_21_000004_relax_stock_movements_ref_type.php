<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `stock_movements.ref_type` is optional provenance metadata (movement
 * reference type such as "sale" or "purchase"). The StockMovement model
 * exposes it as a normal fillable attribute but no creation path is required
 * to supply it, so the NOT NULL constraint blocked inserts from the ERP test
 * harness and any caller that omitted it. Relax it to nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'ref_type')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->char('ref_type', 50)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'ref_type')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->char('ref_type', 50)->nullable(false)->change();
            });
        }
    }
};
