<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            [
                'name' => 'EasyPaisa / JazzCash / Bank Transfer',
                'code' => 'online',
                'is_cod' => false,
                'is_active' => true,
                'requires_reference' => false,
                'sort_order' => 1,
                'description' => 'Pay via EasyPaisa, JazzCash, or Pakistan bank transfer after shop/WhatsApp verification. No COD, no online card payments.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'Cash on Delivery',
                'code' => 'cod',
                'is_cod' => true,
                'is_active' => false,
                'requires_reference' => false,
                'sort_order' => 2,
                'description' => 'Pay in cash when your order is delivered to your chosen address.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'Credit / Debit Card',
                'code' => 'card',
                'is_cod' => false,
                'is_active' => false,
                'requires_reference' => false,
                'sort_order' => 3,
                'description' => 'Pay securely online by debit or credit card.',
                'stripe_enabled' => true,
                'stripe_sandbox' => true,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'EasyPaisa',
                'code' => 'easypaisa',
                'is_cod' => false,
                'is_active' => false,
                'requires_reference' => true,
                'sort_order' => 4,
                'description' => 'Pay via EasyPaisa after order confirmation on WhatsApp. Please share the transaction ID after payment.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'JazzCash',
                'code' => 'jazzcash',
                'is_cod' => false,
                'is_active' => false,
                'requires_reference' => true,
                'sort_order' => 5,
                'description' => 'Pay via JazzCash after order confirmation on WhatsApp. Please share the transaction ID after payment.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'Bank Transfer',
                'code' => 'bank_transfer',
                'is_cod' => false,
                'is_active' => false,
                'requires_reference' => true,
                'sort_order' => 6,
                'description' => 'Transfer the amount to our bank account shared at order confirmation, and share the receipt or screenshot after payment.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'PayPal',
                'code' => 'paypal',
                'is_cod' => false,
                'is_active' => false,
                'requires_reference' => true,
                'sort_order' => 7,
                'description' => 'Pay via PayPal after order confirmation. Please share the transaction ID after payment.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(
                ['code' => $method['code']],
                $method
            );
        }
    }
}
