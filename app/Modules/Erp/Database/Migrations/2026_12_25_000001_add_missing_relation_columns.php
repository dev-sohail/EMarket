<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * End-to-end schema verification found twelve ERP model relations pointing at
 * columns that were never created by the legacy purchasing/sales migrations.
 * Adding them as nullable keys makes the database agree with the models without
 * changing the meaning of any existing row.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'bill_lines' => [
            'po_line_id',
            'product_id',
            'variant_id',
            'batch_id',
            'cogs_journal_entry_id',
        ],
        'invoices' => ['dn_id', 'pos_shift_id'],
        'invoice_lines' => ['dn_line_id'],
        'goods_receipts' => ['journal_entry_id'],
        'locations' => ['manager_id'],
        'purchase_orders' => ['location_id'],
    ];

    public function up(): void
    {
        $this->changeColumns('addColumn');
    }

    public function down(): void
    {
        $this->changeColumns('dropColumn');
    }

    private function changeColumns(string $operation): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                $exists = Schema::hasColumn($table, $column);

                if (($operation === 'addColumn' && $exists) || ($operation === 'dropColumn' && ! $exists)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($operation, $column) {
                    if ($operation === 'addColumn') {
                        $blueprint->string($column, 36)->nullable();
                    } else {
                        $blueprint->dropColumn($column);
                    }
                });
            }
        }
    }
};
