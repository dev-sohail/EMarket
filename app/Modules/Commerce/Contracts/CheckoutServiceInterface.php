<?php

namespace App\Modules\Commerce\Contracts;

use App\Models\Cart;
use App\Models\Order;

interface CheckoutServiceInterface
{
    public function process(array $data): Order;

    public function createOrder(array $data, Cart $cart): array;

    public function initializePaymentIntent(Order $order): void;

    public function validateCheckout(array $data, Cart $cart): bool;
}
