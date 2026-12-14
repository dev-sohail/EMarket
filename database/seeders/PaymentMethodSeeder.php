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
                'name' => 'Credit / Debit Card (Stripe)',
                'code' => 'online',
                'is_cod' => false,
                'is_active' => true,
                'requires_reference' => false,
                'sort_order' => 1,
                'description' => 'Pay securely online by debit or credit card via Stripe.',
                'stripe_enabled' => true,
                'stripe_sandbox' => true,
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
                'is_active' => true,
                'requires_reference' => true,
                'sort_order' => 4,
                'description' => 'Pay via EasyPaisa after order confirmation on WhatsApp, then upload your selfie, CNIC photo and transaction screenshot at checkout. Your order will be confirmed after payment verification.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'JazzCash',
                'code' => 'jazzcash',
                'is_cod' => false,
                'is_active' => true,
                'requires_reference' => true,
                'sort_order' => 5,
                'description' => 'Pay via JazzCash after order confirmation on WhatsApp, then upload your selfie, CNIC photo and transaction screenshot at checkout. Your order will be confirmed after payment verification.',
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
                'description' => 'Transfer the amount to our bank account shared at order confirmation, then upload your selfie, CNIC photo and transfer screenshot at checkout. Your order will be confirmed after payment verification.',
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
                'description' => 'Pay via PayPal, then upload your selfie, CNIC photo and transaction screenshot at checkout. Your order will be confirmed after payment verification.',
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
