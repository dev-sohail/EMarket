<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add missing columns to accounts table
        if (! Schema::hasColumn('accounts', 'type')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('type', 50)->default('asset');
            });
        }
        if (! Schema::hasColumn('accounts', 'sub_type')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('sub_type', 50)->nullable();
            });
        }
        if (! Schema::hasColumn('accounts', 'opening_balance')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->decimal('opening_balance', 18, 4)->default(0);
            });
        }

        // Add missing column to invoices table
        if (! Schema::hasColumn('invoices', 'status')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('status', 30)->default('draft');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('accounts', 'type')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
        if (Schema::hasColumn('accounts', 'sub_type')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('sub_type');
            });
        }
        if (Schema::hasColumn('accounts', 'opening_balance')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->dropColumn('opening_balance');
            });
        }
        if (Schema::hasColumn('invoices', 'status')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
