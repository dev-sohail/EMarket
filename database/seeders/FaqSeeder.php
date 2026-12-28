<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            0 => [
                'question' => 'How do I pay for my order?',
                'answer' => 'After you place an order, our team verifies it with you by phone or WhatsApp and shares payment details. We accept EasyPaisa, JazzCash and Pakistan bank transfer. Your order is dispatched as soon as your payment is confirmed.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            1 => [
                'question' => 'Do you offer Cash on Delivery (COD)?',
                'answer' => 'No, we do not offer Cash on Delivery. Payment is made in advance via EasyPaisa, JazzCash or bank transfer after order verification. This keeps prices lower for genuine products and ensures confirmed orders are dispatched the same day.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            2 => [
                'question' => 'Do you accept online card payments?',
                'answer' => 'No, we do not process online card payments. Please pay only via EasyPaisa, JazzCash or bank transfer using the details shared by our team after verification. Never share your card PIN, bank password or EasyPaisa/JazzCash PIN with anyone.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            3 => [
                'question' => 'How long does delivery take?',
                'answer' => 'Standard Delivery takes approximately 3–5 working days after dispatch. Express and Premium Delivery take approximately 1–2 working days. Orders are dispatched once payment is confirmed, and remote areas may take slightly longer — we will update you on WhatsApp throughout.',
                'sort_order' => 4,
                'is_active' => true,
            ],
            4 => [
                'question' => 'Which cities do you deliver to?',
                'answer' => 'We deliver across Pakistan, including Karachi, Lahore, Islamabad, Rawalpindi, Faisalabad, Multan, Peshawar, Quetta, Sialkot and Gujranwala. If your city is not listed at checkout, message us on WhatsApp at +92 304 5080004 and we will confirm delivery.',
                'sort_order' => 5,
                'is_active' => true,
            ],
            5 => [
                'question' => 'How much does delivery cost?',
                'answer' => 'Delivery charges depend on your city and the delivery method you choose (Standard, Express or Premium), and are shown during checkout. The exact amount is always confirmed with you before payment — no hidden charges.',
                'sort_order' => 6,
                'is_active' => true,
            ],
            6 => [
                'question' => 'How do I get an instant price quote?',
                'answer' => 'Browse any laptop on our website to see its price instantly online. For bulk orders, specific configurations or the latest availability, message us on WhatsApp at +92 304 5080004 and we will quote you right away.',
                'sort_order' => 7,
                'is_active' => true,
            ],
            7 => [
                'question' => 'What is your return policy?',
                'answer' => 'You have 30 days from delivery to report a defective, damaged or wrong item. Items must be returned complete in original packaging. Contact us on WhatsApp first — we will confirm eligibility and arrange replacement, warranty repair or refund. See our Return Policy page for full details.',
                'sort_order' => 8,
                'is_active' => true,
            ],
            8 => [
                'question' => 'Are your laptops genuine and covered by warranty?',
                'answer' => 'Yes. We supply genuine branded laptops (HP, Dell, Lenovo, Apple, ASUS and more) that are checked before dispatch. Manufacturer warranty applicable in Pakistan applies, and our team will help you with any warranty claim.',
                'sort_order' => 9,
                'is_active' => true,
            ],
            9 => [
                'question' => 'How can I track my order or contact support?',
                'answer' => 'Tracking details are shared with you on WhatsApp once your order is dispatched. For any help, call or WhatsApp us at +92 304 5080004 or email itsorbittech@gmail.com — please share your order number for faster support.',
                'sort_order' => 10,
                'is_active' => true,
            ],
        ];

        Faq::query()->delete();

        foreach ($faqs as $faq) {
            Faq::create($faq);
        }
    }
}
