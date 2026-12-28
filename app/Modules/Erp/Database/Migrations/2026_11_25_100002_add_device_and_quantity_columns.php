<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add device_code column to pos_devices (controllers validate against it)
        if (! Schema::hasColumn('pos_devices', 'device_code')) {
            Schema::table('pos_devices', function (Blueprint $table) {
                $table->string('device_code', 50)->unique()->after('device_id');
            });
        }

        // Add device_id column to pos_shifts (controllers query by device_id)
        if (! Schema::hasColumn('pos_shifts', 'device_id')) {
            Schema::table('pos_shifts', function (Blueprint $table) {
                $table->string('device_id', 36)->nullable()->after('pos_device_id');
            });
        }

        // Add quantity column to batches (BatchController and StockMovement reference it)
        if (! Schema::hasColumn('batches', 'quantity')) {
            Schema::table('batches', function (Blueprint $table) {
                $table->integer('quantity')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pos_devices', 'device_code')) {
            Schema::table('pos_devices', function (Blueprint $table) {
                $table->dropColumn('device_code');
            });
        }
        if (Schema::hasColumn('pos_shifts', 'device_id')) {
            Schema::table('pos_shifts', function (Blueprint $table) {
                $table->dropColumn('device_id');
            });
        }
        if (Schema::hasColumn('batches', 'quantity')) {
            Schema::table('batches', function (Blueprint $table) {
                $table->dropColumn('quantity');
            });
        }
    }
};
