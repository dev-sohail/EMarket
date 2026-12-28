<?php

namespace App\Modules\Commerce\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface ShippingServiceInterface
{
    public function calculate(string $city, float $weight, float $orderValue, int $quantity): array;

    public function getZones(): Collection;

    public function getMethods(): Collection;
}
