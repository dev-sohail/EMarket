<?php

namespace App\Modules\Commerce\Contracts;

use App\Models\Cart;
use App\Models\CartItem;

interface CartServiceInterface
{
    public function getCart(?string $customerId, ?string $sessionId): ?Cart;

    public function addItem(string $cartId, string $productId, ?string $variantId, int $quantity): CartItem;

    public function updateItem(string $itemId, int $quantity, ?string $customerId = null, ?string $sessionId = null): CartItem;

    public function removeItem(string $itemId, ?string $customerId = null, ?string $sessionId = null): bool;

    public function clearCart(string $cartId): bool;

    public function getCartTotal(string $cartId): array;

    public function mergeSessionCart(string $sessionId, string $customerId): Cart;
}
