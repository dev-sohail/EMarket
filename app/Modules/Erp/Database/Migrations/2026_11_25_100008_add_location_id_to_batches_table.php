<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('batches', 'location_id')) {
            Schema::table('batches', function (Blueprint $table) {
                $table->string('location_id')->nullable()->after('supplier_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('batches', 'location_id')) {
            Schema::table('batches', function (Blueprint $table) {
                $table->dropColumn('location_id');
            });
        }
    }
};
