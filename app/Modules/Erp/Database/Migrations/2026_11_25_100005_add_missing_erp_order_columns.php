<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add ERP columns to existing orders table (storefront table already exists)
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'channel')) {
                    $table->char('channel', 20)->default('b2b');
                }
                if (! Schema::hasColumn('orders', 'quote_id')) {
                    $table->string('quote_id', 36)->nullable();
                }
                if (! Schema::hasColumn('orders', 'location_id')) {
                    $table->string('location_id', 36)->nullable();
                }
                if (! Schema::hasColumn('orders', 'order_date')) {
                    $table->date('order_date')->nullable();
                }
                if (! Schema::hasColumn('orders', 'required_date')) {
                    $table->date('required_date')->nullable();
                }
                if (! Schema::hasColumn('orders', 'company_id')) {
                    $table->string('company_id', 36)->nullable();
                }
                if (! Schema::hasColumn('orders', 'tax_amount')) {
                    $table->decimal('tax_amount', 18, 4)->default(0);
                }
                if (! Schema::hasColumn('orders', 'discount_amount')) {
                    $table->decimal('discount_amount', 18, 4)->default(0);
                }
                if (! Schema::hasColumn('orders', 'total_amount')) {
                    $table->decimal('total_amount', 18, 4)->default(0);
                }
                if (! Schema::hasColumn('orders', 'exchange_rate')) {
                    $table->decimal('exchange_rate', 18, 6)->default(1);
                }
                if (! Schema::hasColumn('orders', 'terms_conditions')) {
                    $table->json('terms_conditions')->nullable();
                }
                if (! Schema::hasColumn('orders', 'shipping_info')) {
                    $table->json('shipping_info')->nullable();
                }
            });
        }

        // Add balance_amount to invoices
        if (! Schema::hasColumn('invoices', 'balance_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->decimal('balance_amount', 18, 4)->default(0);
            });
        }

        // Add missing columns to cash_drawers
        if (Schema::hasTable('cash_drawers')) {
            Schema::table('cash_drawers', function (Blueprint $table) {
                if (! Schema::hasColumn('cash_drawers', 'name')) {
                    $table->string('name', 100)->nullable();
                }
                if (! Schema::hasColumn('cash_drawers', 'code')) {
                    $table->string('code', 50)->nullable();
                }
                if (! Schema::hasColumn('cash_drawers', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
                if (! Schema::hasColumn('cash_drawers', 'description')) {
                    $table->text('description')->nullable();
                }
                if (! Schema::hasColumn('cash_drawers', 'current_balance')) {
                    $table->decimal('current_balance', 18, 4)->default(0);
                }
            });
        }

        // Add cashier_id to pos_shifts
        if (! Schema::hasColumn('pos_shifts', 'cashier_id')) {
            Schema::table('pos_shifts', function (Blueprint $table) {
                $table->string('cashier_id', 36)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $cols = ['channel', 'quote_id', 'location_id', 'order_date', 'required_date',
                    'company_id', 'tax_amount', 'discount_amount', 'total_amount',
                    'exchange_rate', 'terms_conditions', 'shipping_info'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasColumn('invoices', 'balance_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('balance_amount');
            });
        }

        if (Schema::hasTable('cash_drawers')) {
            Schema::table('cash_drawers', function (Blueprint $table) {
                $cols = ['name', 'code', 'is_active', 'description', 'current_balance'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('cash_drawers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasColumn('pos_shifts', 'cashier_id')) {
            Schema::table('pos_shifts', function (Blueprint $table) {
                $table->dropColumn('cashier_id');
            });
        }
    }
};
