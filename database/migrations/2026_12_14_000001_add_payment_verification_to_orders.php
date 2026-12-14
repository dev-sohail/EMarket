<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY `status` ENUM('pending','under_verification','confirmed','processing','ready_to_ship','shipped','out_for_delivery','delivered','completed','returned','cancelled') DEFAULT 'pending'");
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('verification_selfie')->nullable();
            $table->string('verification_cnic')->nullable();
            $table->string('verification_screenshot')->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->string('payment_verified_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'verification_selfie',
                'verification_cnic',
                'verification_screenshot',
                'payment_verified_at',
                'payment_verified_by',
            ]);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY `status` ENUM('pending','confirmed','processing','ready_to_ship','shipped','out_for_delivery','delivered','completed','returned','cancelled') DEFAULT 'pending'");
        }
    }
};
