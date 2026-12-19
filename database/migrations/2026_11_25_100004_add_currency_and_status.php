<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('accounts', 'currency')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('currency', 3)->default('PKR');
            });
        }

        if (! Schema::hasColumn('pos_devices', 'status')) {
            Schema::table('pos_devices', function (Blueprint $table) {
                $table->string('status', 20)->default('idle');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('accounts', 'currency')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('currency');
            });
        }
        if (Schema::hasColumn('pos_devices', 'status')) {
            Schema::table('pos_devices', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
