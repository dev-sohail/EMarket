<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankAccount extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'bank_accounts';

    protected $fillable = [
        'company_id',
        'account_id',
        'bank_name',
        'account_title',
        'account_number',
        'iban',
        'branch_code',
        'currency',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', '_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'bank_account_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'bac';
    }
}
