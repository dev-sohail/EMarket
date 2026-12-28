<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditNote extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'credit_notes';

    protected $fillable = [
        'company_id',
        'cn_number',
        'invoice_id',
        'customer_id',
        'cn_date',
        'reason',
        'total_amount',
        'status',
        'journal_entry_id',
    ];

    protected function casts(): array
    {
        return [
            'cn_date' => 'date',
            'total_amount' => 'decimal:4',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', '_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', '_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id', '_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CreditNoteLine::class, 'cn_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'cn';
    }
}
