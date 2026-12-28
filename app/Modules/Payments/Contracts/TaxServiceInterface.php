<?php

namespace App\Modules\Payments\Contracts;

interface TaxServiceInterface
{
    public function calculate(float $subtotal, array $targets = []): array;
}
