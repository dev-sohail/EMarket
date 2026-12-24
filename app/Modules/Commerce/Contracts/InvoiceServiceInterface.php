<?php

namespace App\Modules\Commerce\Contracts;

use App\Models\Invoice;

interface InvoiceServiceInterface
{
    public function generate(string $orderId): Invoice;

    public function getByOrder(string $orderId): ?Invoice;

    public function download(string $invoiceId);
}
