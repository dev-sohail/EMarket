<?php

namespace App\Modules\Payments\Contracts;

interface CircuitBreakerInterface
{
    public function call(callable $fn): mixed;
}
