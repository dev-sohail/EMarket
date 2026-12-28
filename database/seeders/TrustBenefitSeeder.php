<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\TrustBenefit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TrustBenefitSeeder extends Seeder
{
    public function run(): void
    {
        $benefits = [
            [
                '_id' => (string) Str::uuid(),
                'icon' => 'fa-solid fa-truck-fast',
                'title' => 'Fast Delivery',
                'description' => 'Free delivery on orders over Rs. 50,000',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                '_id' => (string) Str::uuid(),
                'icon' => 'fa-solid fa-rotate-left',
                'title' => 'Easy Returns',
                'description' => '30-day hassle-free return policy',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                '_id' => (string) Str::uuid(),
                'icon' => 'fa-solid fa-lock',
                'title' => 'Secure Payment',
                'description' => '100% secure payment gateway',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                '_id' => (string) Str::uuid(),
                'icon' => 'fa-solid fa-headset',
                'title' => '24/7 Support',
                'description' => 'Dedicated customer support team',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                '_id' => (string) Str::uuid(),
                'icon' => 'fa-solid fa-bolt',
                'title' => 'Get Instant Quote Online',
                'description' => 'Get your price quote instantly online',
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];

        foreach ($benefits as $benefit) {
            TrustBenefit::create($benefit);
        }

        // Enable trust section by default
        Setting::put('trust_section_enabled', '1', 'homepage');
    }
}
