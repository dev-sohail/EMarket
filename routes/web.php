<?php

use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Store\BrandController;
use App\Http\Controllers\Store\CampaignController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CategoryController;
use App\Http\Controllers\Store\FlashSaleController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\SearchController;
use App\Http\Controllers\Store\ShopController;
use App\Http\Controllers\StripeController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Store Frontend Routes
// Customer module routes (/login, /register, /affiliate, /customer/*) are
// registered by CustomerModuleServiceProvider via routes/customer.php.
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/product/{product}', [ShopController::class, 'show'])->name('product.show');
Route::get('/category/{category}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/brand/{brand}', [BrandController::class, 'show'])->name('brand.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/flash-sales', [FlashSaleController::class, 'index'])->name('flash-sales.index');
Route::get('/flash-sales/{flashSale}', [FlashSaleController::class, 'show'])->name('flash-sales.show');
Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');

// Content module routes (/blog, /faq, /contact, /{page}) are registered by
// ContentModuleServiceProvider via routes/content.php.

// System Status Page
//
// Behind auth + a permission, not public. It renders the PHP/Laravel versions,
// APP_ENV, whether APP_DEBUG is on, the server software banner and which
// integrations are enabled — an anonymous visitor could read all of that to pick
// a target, and the database branch below used to concatenate the raw PDO
// exception into the response ("Access denied for user 'x'@'localhost'"),
// disclosing the DB user and host precisely when the database was unreachable.
// That branch is now a static string with the exception handed to the log.
Route::middleware(['auth:admin', 'admin:audit_logs.view'])
    ->get('/up-status', function () {
        $statuses = [];
        $allOperational = true;

        // Check Database Connection
        try {
            DB::connection()->getPdo();
            $statuses['database'] = [
                'name' => 'Database',
                'status' => 'operational',
                'icon' => 'fa-database',
                'message' => 'MySQL connection is healthy',
            ];
        } catch (Exception $e) {
            // Never concatenate $e->getMessage() here: a PDO auth failure reads
            // "SQLSTATE[HY000] [1045] Access denied for user '*'@'localhost'",
            // which hands an anonymous visitor the DB username and host. report() to
            // the log, show nothing.
            report($e);

            $statuses['database'] = [
                'name' => 'Database',
                'status' => 'critical',
                'icon' => 'fa-database',
                'message' => 'Database connection failed',
            ];
            $allOperational = false;
        }

        // Check Cache
        try {
            Cache::put('status_check', 'ok', 60);
            if (Cache::get('status_check') === 'ok') {
                $statuses['cache'] = [
                    'name' => 'Cache System',
                    'status' => 'operational',
                    'icon' => 'fa-server',
                    'message' => 'Cache is working properly',
                ];
            } else {
                throw new Exception('Cache write failed');
            }
        } catch (Exception $e) {
            $statuses['cache'] = [
                'name' => 'Cache System',
                'status' => 'warning',
                'icon' => 'fa-server',
                'message' => 'Cache system experiencing issues',
            ];
            $allOperational = false;
        }

        // Check File Storage
        try {
            $storagePath = storage_path('app');
            if (is_writable($storagePath)) {
                $statuses['storage'] = [
                    'name' => 'File Storage',
                    'status' => 'operational',
                    'icon' => 'fa-folder',
                    'message' => 'Storage directories are writable',
                ];
            } else {
                throw new Exception('Storage not writable');
            }
        } catch (Exception $e) {
            $statuses['storage'] = [
                'name' => 'File Storage',
                'status' => 'warning',
                'icon' => 'fa-folder',
                'message' => 'Storage permissions issue detected',
            ];
            $allOperational = false;
        }

        // Feature Flags from Settings
        $features = [
            'returns_enabled' => 'Returns System',
            'reviews_enabled' => 'Product Reviews',
            'affiliate_enabled' => 'Affiliate Program',
            'wishlist_enabled' => 'Wishlist',
            'compare_enabled' => 'Product Comparison',
            'stock_notifications_enabled' => 'Stock Notifications',
            'newsletter_enabled' => 'Newsletter',
            'coupons_enabled' => 'Coupon System',
            'flash_sales_enabled' => 'Flash Sales',
            'b2b_enabled' => 'B2B Features',
        ];

        foreach ($features as $key => $name) {
            $enabled = setting($key, false);
            $statuses[$key] = [
                'name' => $name,
                'status' => $enabled ? 'enabled' : 'disabled',
                'icon' => 'fa-toggle-'.($enabled ? 'on' : 'off'),
                'message' => $enabled ? 'Feature is active' : 'Feature is disabled',
            ];
        }

        // Check Active Plugins/Modules
        $modules = [
            'payment_stripe' => 'Stripe Payments',
            'payment_paypal' => 'PayPal Payments',
            'shipping_royal_mail' => 'Royal Mail Shipping',
            'shipping_dhl' => 'DHL Shipping',
            'tax_eu' => 'EU VAT Calculation',
        ];

        foreach ($modules as $key => $name) {
            $enabled = setting($key, false);
            $statuses[$key] = [
                'name' => $name,
                'status' => $enabled ? 'enabled' : 'disabled',
                'icon' => 'fa-plug',
                'message' => $enabled ? 'Integration active' : 'Integration inactive',
            ];
        }

        // Get System Information
        $systemInfo = [
            'php_version' => phpversion(),
            'laravel_version' => Application::VERSION,
            'app_url' => config('app.url'),
            'app_env' => config('app.env'),
            'app_debug' => config('app.debug') ? 'Enabled' : 'Disabled',
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'uptime' => file_exists('/proc/uptime') ? file_get_contents('/proc/uptime') : 'N/A',
        ];

        return view('store.pages.up-status', compact('statuses', 'allOperational', 'systemInfo'));
    })->name('up-status');

// Checkout Routes (Auth or Guest)
Route::middleware(['guest_or_customer'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/process', [CheckoutController::class, 'process'])->name('checkout.process');
    Route::get('/order/success/{orderNumber}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/stripe/payment/{orderNumber}', [StripeController::class, 'success'])->name('stripe.payment');
    Route::get('/stripe/status/{orderNumber}', [StripeController::class, 'status'])->name('stripe.status');
    Route::post('/stripe/cancel/{orderNumber}', [StripeController::class, 'cancel'])->name('stripe.cancel');
});

// Stripe Webhook (no CSRF, public endpoint)
Route::post('/stripe/webhook', [StripeController::class, 'webhook'])->middleware('throttle:60,1')->name('stripe.webhook');

// Order tracking routes are registered by CustomerModuleServiceProvider
// via routes/customer.php.

// Checkout PDF export
// guest_or_customer rather than no middleware: the middleware lets guests
// through (checkout is reachable before sign-in) while steering back-office
// staff away, and the controller already scopes the cart to
// auth()->user()?->customer or the request session.
Route::middleware('guest_or_customer')
    ->get('ajax/checkout/pdf', [CheckoutController::class, 'generatePdf'])
    ->name('checkout.pdf');
