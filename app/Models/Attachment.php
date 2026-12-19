<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attachment extends PrefixedModel
{
    use SoftDeletes;

    protected $table = 'attachments';

    protected $fillable = [
        'company_id',
        'attachable_type',
        'attachable_id',
        'filename',
        'path',
        'mime_type',
        'file_size',
        'uploaded_by',
        'category',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'metadata' => 'json',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', '_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by', '_id');
    }

    public function attachable()
    {
        return $this->morphTo();
    }

    protected function getIdPrefix(): string
    {
        return 'att';
    }
}
