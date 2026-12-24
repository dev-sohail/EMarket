<?php

namespace App\Modules\Erp\Contracts;

use App\Models\StockImport;
use Illuminate\Http\UploadedFile;

interface StockImportServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function parse(UploadedFile $file): array;

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, UploadedFile $file, ?string $userId = null): StockImport;
}
