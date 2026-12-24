<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an operator decide which top-level categories appear in the
 * storefront header navigation bar ("Category Navigation" under the main
 * header) instead of every active top-level category being listed there
 * unconditionally.
 *
 * Defaults to true so that the column matches today's behaviour on every
 * existing row: the header currently lists all active top-level categories,
 * and defaulting to false would silently empty the nav bar on deploy.
 * Operators opt categories out from the edit screen, one at a time.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories') || Schema::hasColumn('categories', 'show_in_header')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('show_in_header')->default(true)->after('show_on_home');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('show_in_header');
        });
    }
};
