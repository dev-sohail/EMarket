<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            if (! Schema::hasColumn('banners', 'images')) {
                $table->longText('images')->nullable()->after('image');
            }
            if (! Schema::hasColumn('banners', 'timedelay')) {
                $table->unsignedInteger('timedelay')->nullable()->default(5000)->after('images');
            }
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            if (Schema::hasColumn('banners', 'images')) {
                $table->dropColumn('images');
            }
            if (Schema::hasColumn('banners', 'timedelay')) {
                $table->dropColumn('timedelay');
            }
        });
    }
};
