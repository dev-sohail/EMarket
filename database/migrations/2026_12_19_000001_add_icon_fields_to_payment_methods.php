<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The storefront footer shows a payment-method icon per active method. Until
 * now that icon was derived on the fly from the method code (typeIcon()), which
 * left the admin unable to brand a wallet (Easypaisa, JazzCash) or a card. Two
 * optional columns let an admin either upload an image icon or paste a
 * FontAwesome class; both are nullable so existing rows keep the derived
 * fallback and render exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('icon', 255)->nullable()->after('description');
            $table->string('icon_path', 255)->nullable()->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn(['icon', 'icon_path']);
        });
    }
};
