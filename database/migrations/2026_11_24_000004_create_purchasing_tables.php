<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Suppliers
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('code', 50);
                $table->char('name', 255);
                $table->char('contact_person', 255)->nullable();
                $table->char('email', 255)->nullable();
                $table->char('phone', 50)->nullable();
                $table->text('address')->nullable();
                $table->char('ntn', 50)->nullable();
                $table->char('strn', 50)->nullable();
                $table->char('payment_terms', 50)->default('Net30');
                $table->char('currency', 3)->default('PKR');
                $table->decimal('credit_limit', 18, 2)->default(0);
                $table->json('bank_details')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->unique(['company_id', 'code'], 'suppliers_company_code_unique');
                $table->index('is_active', 'suppliers_is_active_index');
            });
        }

        // Purchase Requisitions
        if (! Schema::hasTable('purchase_requisitions')) {
            Schema::create('purchase_requisitions', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('pr_number', 50);
                $table->string('requested_by', 36);
                $table->string('approved_by', 36)->nullable();
                $table->date('required_date');
                $table->char('status', 30)->default('draft');
                $table->json('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('requested_by')->references('_id')->on('users')->onDelete('restrict');
                $table->foreign('approved_by')->references('_id')->on('users')->onDelete('restrict');
                $table->unique(['company_id', 'pr_number'], 'purchase_requisitions_company_pr_unique');
                $table->index('status', 'purchase_requisitions_status_index');
            });
        }

        // Purchase Orders
        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('po_number', 50);
                $table->string('supplier_id', 36);
                $table->string('pr_id', 36)->nullable();
                $table->char('currency', 3)->default('PKR');
                $table->decimal('exchange_rate', 18, 6)->default(1);
                $table->date('order_date');
                $table->date('expected_date')->nullable();
                $table->char('status', 30)->default('draft');
                $table->decimal('subtotal', 18, 4)->default(0);
                $table->decimal('tax_amount', 18, 4)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('total_amount', 18, 4)->default(0);
                $table->json('terms_conditions')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('supplier_id')->references('_id')->on('suppliers')->onDelete('restrict');
                $table->foreign('pr_id')->references('_id')->on('purchase_requisitions')->onDelete('set null');
                $table->unique(['company_id', 'po_number'], 'purchase_orders_company_po_unique');
                $table->index('status', 'purchase_orders_status_index');
                $table->index('order_date', 'purchase_orders_order_date_index');
            });
        }

        // PO Lines
        if (! Schema::hasTable('po_lines')) {
            Schema::create('po_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('po_id', 36);
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->integer('qty_ordered');
                $table->integer('qty_received')->default(0);
                $table->decimal('unit_price', 18, 4);
                $table->decimal('tax_rate', 5, 4)->default(0);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->json('landed_cost_allocation')->nullable();
                $table->timestamps();
                $table->foreign('po_id')->references('_id')->on('purchase_orders')->onDelete('cascade');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('restrict');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('restrict');
                $table->index('po_id', 'po_lines_po_index');
                $table->index('product_id', 'po_lines_product_index');
            });
        }

        // Goods Receipts
        if (! Schema::hasTable('goods_receipts')) {
            Schema::create('goods_receipts', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('grn_number', 50);
                $table->string('po_id', 36);
                $table->string('supplier_id', 36);
                $table->string('location_id', 36);
                $table->date('received_date');
                $table->string('received_by', 36);
                $table->char('status', 30)->default('draft');
                $table->json('notes')->nullable();
                $table->string('bill_id', 36)->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('po_id')->references('_id')->on('purchase_orders')->onDelete('restrict');
                $table->foreign('supplier_id')->references('_id')->on('suppliers')->onDelete('restrict');
                $table->foreign('location_id')->references('_id')->on('locations')->onDelete('restrict');
                $table->foreign('received_by')->references('_id')->on('users')->onDelete('restrict');
                $table->unique(['company_id', 'grn_number'], 'goods_receipts_company_grn_unique');
                $table->index('status', 'goods_receipts_status_index');
                $table->index('received_date', 'goods_receipts_received_date_index');
            });
        }

        // GRN Lines
        if (! Schema::hasTable('grn_lines')) {
            Schema::create('grn_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('grn_id', 36);
                $table->string('po_line_id', 36);
                $table->string('product_id', 36);
                $table->string('variant_id', 36)->nullable();
                $table->integer('qty_received');
                $table->integer('qty_accepted');
                $table->integer('qty_rejected')->default(0);
                $table->char('batch_number', 100);
                $table->json('serial_numbers')->nullable();
                $table->decimal('unit_cost', 18, 4);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->text('rejection_reason')->nullable();
                $table->json('quality_notes')->nullable();
                $table->timestamps();
                $table->foreign('grn_id')->references('_id')->on('goods_receipts')->onDelete('cascade');
                $table->foreign('po_line_id')->references('_id')->on('po_lines')->onDelete('restrict');
                $table->foreign('product_id')->references('_id')->on('products')->onDelete('restrict');
                $table->foreign('variant_id')->references('_id')->on('product_variants')->onDelete('restrict');
                $table->index('grn_id', 'grn_lines_grn_index');
                $table->index('po_line_id', 'grn_lines_po_line_index');
            });
        }

        // Bills
        if (! Schema::hasTable('bills')) {
            Schema::create('bills', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('company_id', 36);
                $table->char('bill_number', 50);
                $table->string('supplier_id', 36);
                $table->string('grn_id', 36)->nullable();
                $table->char('currency', 3)->default('PKR');
                $table->decimal('exchange_rate', 18, 6)->default(1);
                $table->date('bill_date');
                $table->date('due_date');
                $table->char('status', 30)->default('draft');
                $table->decimal('subtotal', 18, 4)->default(0);
                $table->decimal('tax_amount', 18, 4)->default(0);
                $table->decimal('discount_amount', 18, 4)->default(0);
                $table->decimal('total_amount', 18, 4)->default(0);
                $table->decimal('paid_amount', 18, 4)->default(0);
                $table->string('journal_entry_id', 36)->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
                $table->foreign('supplier_id')->references('_id')->on('suppliers')->onDelete('restrict');
                $table->foreign('grn_id')->references('_id')->on('goods_receipts')->onDelete('set null');
                $table->foreign('journal_entry_id')->references('_id')->on('journal_entries')->onDelete('set null');
                $table->unique(['company_id', 'bill_number'], 'bills_company_bill_unique');
                $table->index('status', 'bills_status_index');
                $table->index('bill_date', 'bills_bill_date_index');
                $table->index('due_date', 'bills_due_date_index');
            });
        }

        // Bill Lines
        if (! Schema::hasTable('bill_lines')) {
            Schema::create('bill_lines', function (Blueprint $table) {
                $table->string('_id', 36)->primary();
                $table->string('bill_id', 36);
                $table->string('grn_line_id', 36)->nullable();
                $table->text('description');
                $table->integer('qty');
                $table->decimal('unit_price', 18, 4);
                $table->decimal('tax_rate', 5, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->timestamps();
                $table->foreign('bill_id')->references('_id')->on('bills')->onDelete('cascade');
                $table->foreign('grn_line_id')->references('_id')->on('grn_lines')->onDelete('set null');
                $table->index('bill_id', 'bill_lines_bill_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_lines');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('grn_lines');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('po_lines');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_requisitions');
        Schema::dropIfExists('suppliers');
    }
};
