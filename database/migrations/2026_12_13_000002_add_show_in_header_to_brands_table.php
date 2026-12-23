<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an operator decide which brands appear in the storefront header
 * navigation bar, mirroring categories.show_in_header.
 *
 * Deliberately defaults to false, unlike categories: the header currently
 * lists no brands at all, so defaulting to true would suddenly add every
 * active brand to the nav bar on deploy. Operators opt brands in from the
 * edit screen, one at a time.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('brands') || Schema::hasColumn('brands', 'show_in_header')) {
            return;
        }

        Schema::table('brands', function (Blueprint $table) {
            // `after('show_on_home')` referenced a column brands never had, so
            // this migration aborted on MySQL (SQLite ignores `after`).
            $table->boolean('show_in_header')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('show_in_header');
        });
    }
};
