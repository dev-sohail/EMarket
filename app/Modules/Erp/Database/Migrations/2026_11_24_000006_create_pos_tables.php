<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Payment Methods - alter existing table
        if (Schema::hasTable('payment_methods')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                if (! Schema::hasColumn('payment_methods', 'company_id')) {
                    $table->string('company_id', 36)->nullable()->after('_id');
                }
                if (! Schema::hasColumn('payment_methods', 'name_ur')) {
                    $table->char('name_ur', 255)->nullable()->after('name');
                }
                if (! Schema::hasColumn('payment_methods', 'requires_reference')) {
                    $table->boolean('requires_reference')->default(false)->after('name_ur');
                }
                if (! Schema::hasColumn('payment_methods', 'sort_order')) {
                    $table->integer('sort_order')->default(0)->after('is_active');
                }
                // Remove stripe columns if they exist (not needed for ERP)
            });

            Schema::table('payment_methods', function (Blueprint $table) {
                if (Schema::hasColumn('payment_methods', 'company_id')) {
                    try {
                        $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                    } catch (Exception $e) {
                    }
                }
            });
        }

        // Bank Accounts
        if (! Schema::hasTable('bank_accounts')) {
            Schema::create('bank_accounts', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->string('account_id', 36);
                $table->char('bank_name', 255);
                $table->char('account_title', 255);
                $table->char('account_number', 100);
                $table->char('iban', 50)->nullable();
                $table->char('branch_code', 20)->nullable();
                $table->char('currency', 3)->default('PKR');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('account_id')->references('_id')->on('accounts')->onDelete('restrict');
            });
        }

        // Payments
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('payment_number', 50);
                $table->string('payment_method_id', 36);
                $table->string('bank_account_id', 36)->nullable();
                $table->string('customer_id', 36)->nullable();
                $table->string('supplier_id', 36)->nullable();
                $table->string('invoice_id', 36)->nullable();
                $table->string('bill_id', 36)->nullable();
                $table->date('payment_date');
                $table->decimal('amount', 18, 4);
                $table->char('currency', 3)->default('PKR');
                $table->decimal('exchange_rate', 18, 6)->default(1);
                $table->char('reference_number', 100)->nullable();
                $table->char('status', 30)->default('draft');
                $table->string('journal_entry_id', 36)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('payment_method_id')->references('_id')->on('payment_methods')->onDelete('restrict');
                $table->foreign('bank_account_id')->references('_id')->on('bank_accounts')->onDelete('restrict');
                $table->foreign('customer_id')->references('_id')->on('customers')->onDelete('set null');
                $table->foreign('supplier_id')->references('_id')->on('suppliers')->onDelete('set null');
                $table->foreign('invoice_id')->references('_id')->on('invoices')->onDelete('set null');
                $table->foreign('bill_id')->references('_id')->on('bills')->onDelete('set null');
                $table->foreign('journal_entry_id')->references('_id')->on('journal_entries')->onDelete('set null');
                $table->unique(['company_id', 'payment_number'], 'payments_company_payment_unique');
                $table->index('status', 'payments_status_index');
                $table->index('payment_date', 'payments_payment_date_index');
            });
        }

        // POS Devices
        if (! Schema::hasTable('pos_devices')) {
            Schema::create('pos_devices', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->string('location_id', 36);
                $table->char('device_id', 100);
                $table->char('name', 255);
                $table->char('ip_address', 45)->nullable();
                $table->char('mac_address', 17)->nullable();
                $table->json('config')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_sync_at')->nullable();
                $table->timestamps();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('location_id')->references('_id')->on('locations')->onDelete('restrict');
                $table->unique('device_id', 'pos_devices_device_id_unique');
            });
        }

        // POS Shifts
        if (! Schema::hasTable('pos_shifts')) {
            Schema::create('pos_shifts', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->string('pos_device_id', 36);
                $table->string('user_id', 36);
                $table->char('status', 30)->default('open');
                $table->datetime('opened_at');
                $table->datetime('closed_at')->nullable();
                $table->decimal('opening_float', 18, 4)->default(0);
                $table->decimal('expected_cash', 18, 4)->default(0);
                $table->decimal('actual_cash', 18, 4)->default(0);
                $table->decimal('cash_variance', 18, 4)->default(0);
                $table->decimal('total_sales', 18, 4)->default(0);
                $table->decimal('total_refunds', 18, 4)->default(0);
                $table->integer('transaction_count')->default(0);
                $table->json('z_report')->nullable();
                $table->timestamps();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('pos_device_id')->references('_id')->on('pos_devices')->onDelete('restrict');
                $table->foreign('user_id')->references('_id')->on('users')->onDelete('restrict');
                $table->index('status', 'pos_shifts_status_index');
                $table->index('opened_at', 'pos_shifts_opened_at_index');
            });
        }

        // POS Transactions
        if (! Schema::hasTable('pos_transactions')) {
            Schema::create('pos_transactions', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('pos_shift_id', 36);
                $table->string('invoice_id', 36)->nullable();
                $table->char('type', 20);
                $table->decimal('amount', 18, 4);
                $table->string('payment_method_id', 36);
                $table->char('offline_id', 100)->nullable();
                $table->char('sync_status', 20)->default('pending');
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('synced_at')->nullable();
                $table->foreign('pos_shift_id')->references('_id')->on('pos_shifts')->onDelete('cascade');
                $table->foreign('payment_method_id')->references('_id')->on('payment_methods')->onDelete('restrict');
                $table->index('sync_status', 'pos_transactions_sync_status_index');
                $table->index('offline_id', 'pos_transactions_offline_id_index');
            });
        }

        // Cash Drawers
        if (! Schema::hasTable('cash_drawers')) {
            Schema::create('cash_drawers', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('pos_shift_id', 36);
                $table->char('denomination', 20);
                $table->integer('count')->default(0);
                $table->decimal('amount', 18, 4)->default(0);
                $table->timestamps();
                $table->foreign('pos_shift_id')->references('_id')->on('pos_shifts')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_drawers');
        Schema::dropIfExists('pos_transactions');
        Schema::dropIfExists('pos_shifts');
        Schema::dropIfExists('pos_devices');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bank_accounts');

        if (Schema::hasTable('payment_methods')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                try {
                    $table->dropForeign(['company_id']);
                } catch (Exception $e) {
                }
                $table->dropColumn(['company_id', 'name_ur', 'requires_reference', 'sort_order']);
            });
        }
    }
};
