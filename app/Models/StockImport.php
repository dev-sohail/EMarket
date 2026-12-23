<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockImport extends PrefixedModel
{
    use HasFactory;

    protected $table = 'stock_imports';

    protected $fillable = [
        'batch_number',
        'file_name',
        'status',
        'total_rows',
        'processed_rows',
        'failed_rows',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'processed_rows' => 'integer',
            'failed_rows' => 'integer',
        ];
    }

    public function rows(): HasMany
    {
        return $this->hasMany(StockImportRow::class, 'stock_import_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function getIdPrefix(): string
    {
        return 'sim';
    }
}
