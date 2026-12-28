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
                'name' => 'EasyPaisa',
                'code' => 'easypaisa',
                'is_cod' => false,
                'is_active' => true,
                'requires_reference' => true,
                'sort_order' => 3,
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
                'sort_order' => 4,
                'description' => 'Pay via JazzCash after order confirmation on WhatsApp, then upload your selfie, CNIC photo and transaction screenshot at checkout. Your order will be confirmed after payment verification.',
                'stripe_enabled' => false,
                'stripe_sandbox' => false,
                'stripe_publishable_key' => null,
                'stripe_secret_key' => null,
            ],
            [
                'name' => 'Inquiry on WhatsApp',
                'code' => 'whatsapp',
                'is_cod' => false,
                'is_active' => true,
                'requires_reference' => false,
                'sort_order' => 5,
                'description' => 'Place your order, then message us on WhatsApp at +92 304 5080004 to confirm payment. We will guide you through EasyPaisa, JazzCash or bank transfer.',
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
