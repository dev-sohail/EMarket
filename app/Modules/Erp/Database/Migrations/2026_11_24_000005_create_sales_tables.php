<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customers - add ERP columns to existing table
        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (! Schema::hasColumn('customers', 'company_id')) {
                    $table->string('company_id', 36)->nullable()->after('_id');
                }
                if (! Schema::hasColumn('customers', 'code')) {
                    $table->char('code', 50)->nullable()->after('company_id');
                }
                if (! Schema::hasColumn('customers', 'contact_person')) {
                    $table->char('contact_person', 255)->nullable()->after('last_name');
                }
                if (! Schema::hasColumn('customers', 'shipping_address')) {
                    $table->text('shipping_address')->nullable()->after('phone');
                }
                if (! Schema::hasColumn('customers', 'ntn')) {
                    $table->char('ntn', 50)->nullable()->after('shipping_address');
                }
                if (! Schema::hasColumn('customers', 'strn')) {
                    $table->char('strn', 50)->nullable()->after('ntn');
                }
                if (! Schema::hasColumn('customers', 'customer_type')) {
                    $table->char('customer_type', 50)->default('walkin')->after('strn');
                }
                if (! Schema::hasColumn('customers', 'payment_terms')) {
                    $table->char('payment_terms', 50)->default('COD')->after('customer_type');
                }
                if (! Schema::hasColumn('customers', 'credit_limit')) {
                    $table->decimal('credit_limit', 18, 2)->default(0)->after('payment_terms');
                }
                if (! Schema::hasColumn('customers', 'outstanding_balance')) {
                    $table->decimal('outstanding_balance', 18, 2)->default(0)->after('credit_limit');
                }
                if (! Schema::hasColumn('customers', 'price_list_id')) {
                    $table->string('price_list_id', 36)->nullable()->after('outstanding_balance');
                }
            });

            // Add foreign key
            Schema::table('customers', function (Blueprint $table) {
                if (Schema::hasColumn('customers', 'company_id')) {
                    try {
                        $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                    } catch (Exception $e) {
                    }
                }
            });
        }

        // Quotes
        if (! Schema::hasTable('quotes')) {
            Schema::create('quotes', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('quote_number', 50);
                $table->string('customer_id', 36);
                $table->date('quote_date');
                $table->date('valid_until');
                $table->char('status', 30)->default('draft');
                $table->decimal('subtotal', 18, 4)->default(0);
                $table->decimal('tax_amount', 18, 4)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('total_amount', 18, 4)->default(0);
                $table->json('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('customer_id')->references('_id')->on('customers')->onDelete('restrict');
                $table->unique(['company_id', 'quote_number'], 'quotes_company_quote_unique');
                $table->index('status', 'quotes_status_index');
            });
        }

        // Orders
        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('order_number', 50);
                $table->string('customer_id', 36);
                $table->string('quote_id', 36)->nullable();
                $table->string('location_id', 36);
                $table->date('order_date');
                $table->date('required_date')->nullable();
                $table->char('status', 30)->default('draft');
                $table->char('channel', 20)->default('b2b');
                $table->decimal('subtotal', 18, 4)->default(0);
                $table->decimal('tax_amount', 18, 4)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('total_amount', 18, 4)->default(0);
                $table->json('shipping_info')->nullable();
                $table->json('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('customer_id')->references('_id')->on('customers')->onDelete('restrict');
                $table->foreign('quote_id')->references('_id')->on('quotes')->onDelete('set null');
                $table->foreign('location_id')->references('_id')->on('locations')->onDelete('restrict');
                $table->unique(['company_id', 'order_number'], 'orders_company_order_unique');
                $table->index('status', 'orders_status_index');
                $table->index('channel', 'orders_channel_index');
                $table->index('order_date', 'orders_order_date_index');
            });
        }

        // Order Lines
        if (! Schema::hasTable('order_lines')) {
            Schema::create('order_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('order_id', 36);
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->integer('qty_ordered');
                $table->integer('qty_allocated')->default(0);
                $table->integer('qty_shipped')->default(0);
                $table->decimal('unit_price', 18, 4);
                $table->decimal('tax_rate', 5, 4)->default(0);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->json('allocated_batches')->nullable();
                $table->timestamps();
                $table->foreign('order_id')->references('_id')->on('orders')->onDelete('cascade');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('restrict');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('restrict');
                $table->index('order_id', 'order_lines_order_index');
                $table->index('product_id', 'order_lines_product_index');
            });
        }

        // Delivery Notes
        if (! Schema::hasTable('delivery_notes')) {
            Schema::create('delivery_notes', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('dn_number', 50);
                $table->string('order_id', 36);
                $table->string('customer_id', 36);
                $table->string('location_id', 36);
                $table->date('delivery_date');
                $table->string('delivered_by', 36)->nullable();
                $table->text('received_by')->nullable();
                $table->char('status', 30)->default('draft');
                $table->json('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('order_id')->references('_id')->on('orders')->onDelete('restrict');
                $table->foreign('customer_id')->references('_id')->on('customers')->onDelete('restrict');
                $table->foreign('location_id')->references('_id')->on('locations')->onDelete('restrict');
                $table->unique(['company_id', 'dn_number'], 'delivery_notes_company_dn_unique');
                $table->index('status', 'delivery_notes_status_index');
            });
        }

        // Invoices
        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('invoice_number', 50);
                $table->string('customer_id', 36);
                $table->string('dn_id', 36)->nullable();
                $table->string('order_id', 36)->nullable();
                $table->string('pos_shift_id', 36)->nullable();
                $table->char('currency', 3)->default('PKR');
                $table->decimal('exchange_rate', 18, 6)->default(1);
                $table->date('invoice_date');
                $table->date('due_date');
                $table->char('status', 30)->default('draft');
                $table->char('fbr_invoice_number', 100)->nullable();
                $table->text('fbr_qr_code')->nullable();
                $table->decimal('subtotal', 18, 4)->default(0);
                $table->decimal('tax_amount', 18, 4)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('total_amount', 18, 4)->default(0);
                $table->decimal('paid_amount', 18, 4)->default(0);
                $table->decimal('rounding_adjustment', 18, 4)->default(0);
                $table->string('journal_entry_id', 36)->nullable();
                $table->json('fbr_response')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('customer_id')->references('_id')->on('customers')->onDelete('restrict');
                $table->foreign('dn_id')->references('_id')->on('delivery_notes')->onDelete('set null');
                $table->foreign('order_id')->references('_id')->on('orders')->onDelete('set null');
                $table->foreign('journal_entry_id')->references('_id')->on('journal_entries')->onDelete('set null');
                $table->unique(['company_id', 'invoice_number'], 'invoices_company_invoice_unique');
                $table->index('status', 'invoices_status_index');
                $table->index('invoice_date', 'invoices_invoice_date_index');
                $table->index('due_date', 'invoices_due_date_index');
            });
        }

        // Invoice Lines
        if (! Schema::hasTable('invoice_lines')) {
            Schema::create('invoice_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('invoice_id', 36);
                $table->string('order_line_id', 36)->nullable();
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->string('batch_id', 36)->nullable();
                $table->integer('qty');
                $table->decimal('unit_price', 18, 4);
                $table->decimal('tax_rate', 5, 4)->default(0);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->string('cogs_journal_entry_id', 36)->nullable();
                $table->timestamps();
                $table->foreign('invoice_id')->references('_id')->on('invoices')->onDelete('cascade');
                $table->foreign('order_line_id')->references('_id')->on('order_lines')->onDelete('set null');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('restrict');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('restrict');
                $table->foreign('batch_id')->references('_id')->on('batches')->onDelete('set null');
                $table->foreign('cogs_journal_entry_id')->references('_id')->on('journal_entries')->onDelete('set null');
                $table->index('invoice_id', 'invoice_lines_invoice_index');
                $table->index('batch_id', 'invoice_lines_batch_index');
            });
        }

        // Credit Notes
        if (! Schema::hasTable('credit_notes')) {
            Schema::create('credit_notes', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('cn_number', 50);
                $table->string('invoice_id', 36);
                $table->string('customer_id', 36);
                $table->date('cn_date');
                $table->char('reason', 50);
                $table->decimal('total_amount', 18, 4)->default(0);
                $table->char('status', 30)->default('draft');
                $table->string('journal_entry_id', 36)->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('invoice_id')->references('_id')->on('invoices')->onDelete('restrict');
                $table->foreign('customer_id')->references('_id')->on('customers')->onDelete('restrict');
                $table->foreign('journal_entry_id')->references('_id')->on('journal_entries')->onDelete('set null');
                $table->unique(['company_id', 'cn_number'], 'credit_notes_company_cn_unique');
                $table->index('status', 'credit_notes_status_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('delivery_notes');
        Schema::dropIfExists('order_lines');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('quotes');

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                try {
                    $table->dropForeign(['company_id']);
                } catch (Exception $e) {
                }
                $table->dropColumn(['company_id', 'code', 'contact_person', 'shipping_address', 'ntn', 'strn', 'customer_type', 'payment_terms', 'credit_limit', 'outstanding_balance', 'price_list_id']);
            });
        }
    }
};
