<?php

namespace App\Modules\Erp\Contracts;

use App\Models\StockEntry;
use App\Models\StockImport;

interface StockEntryServiceInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function post(array $data, ?string $userId = null): StockEntry;

    public function postImport(StockImport $import): StockImport;
}
