<?php

namespace App\Modules\Payments\Contracts;

use App\Models\Order;

interface RefundServiceInterface
{
    public function refund(Order $order, ?float $amount = null): array;
}
