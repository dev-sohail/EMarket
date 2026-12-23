<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reconciles the migrated schema with the columns the models actually declare.
 *
 * Eloquent does not error on drift: an unknown column in `$fillable` is silently
 * dropped on insert and an unknown attribute reads as null, so each of these
 * gaps failed quietly in production instead of loudly in review:
 *
 *   - `customers.name` was added NOT NULL with no default, but the model exposes
 *     a `name` accessor (composed from first/last), so no creation path ever
 *     wrote it. Every customer insert therefore aborted with a NOT NULL
 *     constraint violation.
 *   - `product_variants.price` was renamed to `base_price` by the ERP migration,
 *     yet the whole variant surface (model, requests, admin form, API resource)
 *     still uses `price`, so variants could not be persisted at all.
 *   - `stock_movements.unit_cost` / `batches.unit_cost` are NOT NULL without a
 *     default but the controllers omit them on insert.
 *   - A set of ERP/catalog models name columns the migrations never created.
 *
 * Every change is guarded so the migration is safe to run on an already
 * migrated database as well as a fresh one.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->fixCustomerName();
        $this->fixProductVariantPrice();
        $this->addMissingColumns();
        $this->relaxUnitCostColumns();
    }

    /**
     * The `name` accessor shadows the physical column, so nothing ever fills it.
     * NULL is the honest value; the accessor still composes first + last.
     */
    private function fixCustomerName(): void
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'name')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('name', 255)->nullable()->change();
            });
        }
    }

    /**
     * The ERP migration renamed the variant price to `base_price`, but no code
     * (model, request, admin form, resource) ever adopted that name. Rename it
     * back so the schema matches the application.
     */
    private function fixProductVariantPrice(): void
    {
        if (! Schema::hasTable('product_variants')) {
            return;
        }

        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'base_price') && ! Schema::hasColumn('product_variants', 'price')) {
                $table->renameColumn('base_price', 'price');
            }
        });
    }

    private function addMissingColumns(): void
    {
        $this->addColumns('attachments', [
            'updated_at' => fn (Blueprint $t) => $t->timestamp('updated_at')->nullable(),
        ]);

        $this->addColumns('brands', [
            'show_on_home' => fn (Blueprint $t) => $t->boolean('show_on_home')->default(false)->after('is_active'),
        ]);

        $this->addColumns('companies', [
            'fiscal_year_start' => fn (Blueprint $t) => $t->integer('fiscal_year_start')->nullable(),
        ]);

        $this->addColumns('journal_entries', [
            'total_debit' => fn (Blueprint $t) => $t->decimal('total_debit', 18, 4)->default(0),
            'total_credit' => fn (Blueprint $t) => $t->decimal('total_credit', 18, 4)->default(0),
            'exchange_rate' => fn (Blueprint $t) => $t->decimal('exchange_rate', 18, 6)->default(1),
        ]);

        $this->addColumns('journal_lines', [
            'dimension1_id' => fn (Blueprint $t) => $t->string('dimension1_id', 36)->nullable(),
            'dimension2_id' => fn (Blueprint $t) => $t->string('dimension2_id', 36)->nullable(),
        ]);

        $this->addColumns('locations', [
            'is_default' => fn (Blueprint $t) => $t->boolean('is_default')->default(false),
        ]);

        $this->addColumns('pos_shifts', [
            'closed_by' => fn (Blueprint $t) => $t->string('closed_by', 36)->nullable(),
            'notes' => fn (Blueprint $t) => $t->text('notes')->nullable(),
            'reconciled_by' => fn (Blueprint $t) => $t->string('reconciled_by', 36)->nullable(),
            'reconciled_at' => fn (Blueprint $t) => $t->timestamp('reconciled_at')->nullable(),
        ]);

        $this->addColumns('pos_transactions', [
            'updated_at' => fn (Blueprint $t) => $t->timestamp('updated_at')->nullable(),
        ]);

        $this->addColumns('purchase_orders', [
            'approved_at' => fn (Blueprint $t) => $t->timestamp('approved_at')->nullable(),
            'approved_by' => fn (Blueprint $t) => $t->string('approved_by', 36)->nullable(),
        ]);

        $this->addColumns('suppliers', [
            'outstanding_balance' => fn (Blueprint $t) => $t->decimal('outstanding_balance', 18, 2)->default(0),
            'metadata' => fn (Blueprint $t) => $t->json('metadata')->nullable(),
        ]);

        $this->addColumns('tenants', [
            'domain' => fn (Blueprint $t) => $t->char('domain', 255)->nullable(),
            'is_active' => fn (Blueprint $t) => $t->boolean('is_active')->default(true),
        ]);
    }

    /**
     * Both columns are NOT NULL without a default, but their controllers only
     * ever persist the human field (`quantity` / `cost_price`), so the insert
     * aborted. A 0 default lets the row save.
     */
    private function relaxUnitCostColumns(): void
    {
        foreach (['stock_movements', 'batches'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'unit_cost')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->decimal('unit_cost', 18, 4)->default(0)->change();
            });
        }
    }

    /**
     * @param  array<string, callable(Blueprint): mixed>  $columns
     */
    private function addColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $missing = array_filter(
            array_keys($columns),
            fn (string $column) => ! Schema::hasColumn($table, $column),
        );

        if ($missing === []) {
            return;
        }

        Schema::table($table, function (Blueprint $t) use ($columns, $missing) {
            foreach ($missing as $column) {
                $columns[$column]($t);
            }
        });
    }

    public function down(): void
    {
        // Deliberately additive: rolling back would re-introduce the NOT NULL
        // `customers.name` and the `base_price` rename that broke inserts.
    }
};
