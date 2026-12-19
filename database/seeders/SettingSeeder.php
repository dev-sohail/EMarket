<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        // SEO Settings
        Setting::put('meta_title', 'OrbitTech - Premium Laptops & Tech Accessories', 'seo');
        Setting::put('meta_description', 'Shop the latest laptops from HP, Lenovo, and Dell at OrbitTech. Fast delivery across Pakistan. Official warranty, easy returns, and expert support.', 'seo');
        Setting::put('meta_keywords', 'laptops, HP, Lenovo, Dell, buy laptop Pakistan, gaming laptops, business laptops, OrbitTech', 'seo');

        // Order & Inventory Settings
        Setting::put('order_prefix', 'ORD', 'order');
        Setting::put('invoice_prefix', 'INV', 'order');
        Setting::put('low_stock_threshold', 5, 'inventory');

        // Shipping & Tax Settings
        Setting::put('default_shipping_cost', 500, 'shipping');
        Setting::put('default_tax_rate', 17, 'tax');

        // Account/Returns Settings
        Setting::put('returns_enabled', '1', 'checkout');
        Setting::put('guest_checkout', '1', 'checkout');
        Setting::put('registration', '1', 'checkout');
        Setting::put('email_verification', '1', 'checkout');
        Setting::put('reviews_enabled', '1', 'review');
        Setting::put('blogs_enabled', '1', 'blog');
    }
}
