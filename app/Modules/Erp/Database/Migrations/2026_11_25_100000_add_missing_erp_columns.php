<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'is_active')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }

        if (Schema::hasTable('bank_accounts') && ! Schema::hasColumn('bank_accounts', 'deleted_at')) {
            Schema::table('bank_accounts', function (Blueprint $table) {
                $table->timestamp('deleted_at')->nullable();
            });
        }

        if (Schema::hasTable('pos_devices') && ! Schema::hasColumn('pos_devices', 'deleted_at')) {
            Schema::table('pos_devices', function (Blueprint $table) {
                $table->timestamp('deleted_at')->nullable();
            });
        }

        if (Schema::hasTable('attachments') && ! Schema::hasColumn('attachments', 'deleted_at')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->timestamp('deleted_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'is_active')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }

        if (Schema::hasTable('bank_accounts') && Schema::hasColumn('bank_accounts', 'deleted_at')) {
            Schema::table('bank_accounts', function (Blueprint $table) {
                $table->dropColumn('deleted_at');
            });
        }

        if (Schema::hasTable('pos_devices') && Schema::hasColumn('pos_devices', 'deleted_at')) {
            Schema::table('pos_devices', function (Blueprint $table) {
                $table->dropColumn('deleted_at');
            });
        }

        if (Schema::hasTable('attachments') && Schema::hasColumn('attachments', 'deleted_at')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('deleted_at');
            });
        }
    }
};
