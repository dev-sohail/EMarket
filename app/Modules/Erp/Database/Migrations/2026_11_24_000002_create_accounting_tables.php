<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_types', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->char('code', 50);
            $table->char('name', 255);
            $table->char('parent_type', 50)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique('code', 'account_types_code_unique');
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('company_id', 36);
            $table->string('account_type_id', 36);
            $table->string('parent_id', 36)->nullable();
            $table->char('code', 20);
            $table->char('name', 255);
            $table->char('name_ur', 255)->nullable();
            $table->boolean('is_control')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
            $table->foreign('account_type_id')->references('_id')->on('account_types')->onDelete('restrict');
            $table->foreign('parent_id')->references('_id')->on('accounts')->onDelete('set null');
            $table->unique(['company_id', 'code'], 'accounts_company_code_unique');
            $table->index('account_type_id', 'accounts_type_index');
            $table->index('parent_id', 'accounts_parent_index');
            $table->index('is_active', 'accounts_is_active_index');
        });

        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('company_id', 36);
            $table->char('name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_closed')->default(false);
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
            $table->unique(['company_id', 'name'], 'fiscal_years_company_name_unique');
            $table->index('start_date', 'fiscal_years_start_date_index');
        });

        Schema::create('fiscal_periods', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('fiscal_year_id', 36);
            $table->integer('period_number');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
            $table->foreign('fiscal_year_id')->references('_id')->on('fiscal_years')->onDelete('cascade');
            $table->unique(['fiscal_year_id', 'period_number'], 'fiscal_periods_year_period_unique');
            $table->index('start_date', 'fiscal_periods_start_date_index');
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('company_id', 36);
            $table->string('fiscal_period_id', 36)->nullable();
            $table->char('ref_type', 50);
            $table->string('ref_id', 36)->nullable();
            $table->text('memo')->nullable();
            $table->date('entry_date');
            $table->string('posted_by', 36)->nullable();
            $table->char('status', 20)->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->string('reversed_by', 36)->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->text('reversal_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('company_id')->references('_id')->on('companies')->onDelete('cascade');
            $table->foreign('fiscal_period_id')->references('_id')->on('fiscal_periods')->onDelete('set null');
            $table->index('ref_type', 'journal_entries_ref_type_index');
            $table->index('ref_id', 'journal_entries_ref_id_index');
            $table->index('entry_date', 'journal_entries_entry_date_index');
            $table->index('status', 'journal_entries_status_index');
            $table->index('posted_by', 'journal_entries_posted_by_index');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->string('_id', 36)->primary();
            $table->string('journal_entry_id', 36);
            $table->string('account_id', 36);
            $table->text('description')->nullable();
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->char('currency', 3)->default('PKR');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->foreign('journal_entry_id')->references('_id')->on('journal_entries')->onDelete('cascade');
            $table->foreign('account_id')->references('_id')->on('accounts')->onDelete('restrict');
            $table->index('account_id', 'journal_lines_account_index');
            $table->index('journal_entry_id', 'journal_lines_entry_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('fiscal_periods');
        Schema::dropIfExists('fiscal_years');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('account_types');
    }
};
