<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'accounts';

    protected $fillable = [
        'company_id',
        'account_type_id',
        'parent_id',
        'code',
        'name',
        'name_ur',
        'is_control',
        'is_active',
        'metadata',
        'type',
        'sub_type',
        'opening_balance',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'is_control' => 'boolean',
            'is_active' => 'boolean',
            'opening_balance' => 'decimal:4',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id', '_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id', '_id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class, 'account_id', '_id');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class, 'account_id', '_id');
    }

    protected function getIdPrefix(): string
    {
        return 'acc';
    }
}
