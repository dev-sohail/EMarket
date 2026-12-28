<?php

use App\Modules\Commerce\Http\Controllers\Admin\CouponController;
use App\Modules\Commerce\Http\Controllers\Admin\InvoiceController;
use App\Modules\Commerce\Http\Controllers\Admin\OrderController;
use App\Modules\Commerce\Http\Controllers\Admin\OrderProcessorController;
use App\Modules\Commerce\Http\Controllers\Admin\ReturnController;
use App\Modules\Commerce\Http\Controllers\Admin\ShippingController;
use App\Modules\Commerce\Http\Controllers\Ajax\CartController;
use App\Modules\Commerce\Http\Controllers\Ajax\CheckoutController as AjaxCheckoutController;
use App\Modules\Commerce\Http\Controllers\Ajax\ReturnController as AjaxReturnController;
use App\Modules\Commerce\Http\Controllers\Checkout\CheckoutController;
use App\Modules\Commerce\Http\Controllers\Store\CartController as StoreCartController;
use App\Modules\Commerce\Http\Controllers\Store\ShopController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 |--------------------------------------------------------------------------
 | Commerce Module Routes
 |--------------------------------------------------------------------------
 |
 | Registered by CommerceModuleServiceProvider::boot(). Storefront checkout
 | and cart routes are declared before the generic /{page} catch-all in
 | routes/web.php so cart/shop/checkout slugs are never shadowed by a CMS
 | page slug. Admin commerce routes live under /admin/{orders,coupons,...}.
 */

Route::middleware('web')->group(function () {
    // Storefront: cart and shop
    Route::get('/cart', [StoreCartController::class, 'index'])->name('cart');
    Route::get('/shop', [ShopController::class, 'index'])->name('shop');
    Route::get('/product/{product}', [ShopController::class, 'show'])->name('product.show');

    // Checkout (guest or authenticated customer)
    Route::middleware('guest_or_customer')->group(function () {
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
        Route::post('/checkout/process', [CheckoutController::class, 'process'])->name('checkout.process');
        Route::get('/order/success/{orderNumber}', [CheckoutController::class, 'success'])->name('checkout.success');

        // Stripe payment status/cancel (webhook handled by StripeController
        // and registered separately for payment scope).
    });

    // Checkout PDF export (guest or customer, scoped to the current cart).
    Route::middleware('guest_or_customer')
        ->get('ajax/checkout/pdf', [CheckoutController::class, 'generatePdf'])
        ->name('checkout.pdf');
});

Route::middleware(['web', 'throttle:60,1'])->prefix('ajax')->group(function () {
    // Cart Routes
    Route::post('/cart/add', [CartController::class, 'add'])->name('ajax.cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('ajax.cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])->name('ajax.cart.remove');
    Route::get('/cart/count', [CartController::class, 'count'])->name('ajax.cart.count');
    Route::get('/cart/summary', [CartController::class, 'summary'])->name('ajax.cart.summary');

    // Checkout Routes
    Route::post('/checkout/calculate', [AjaxCheckoutController::class, 'calculate'])->name('ajax.checkout.calculate');
    Route::post('/checkout/apply-coupon', [AjaxCheckoutController::class, 'applyCoupon'])->middleware('throttle:10,1')->name('ajax.checkout.apply-coupon');

    // Return Routes
    Route::post('/returns', [AjaxReturnController::class, 'store'])->name('ajax.returns.store');
});

Route::middleware(['web', 'auth:admin', 'admin'])->prefix('admin')->group(function () {
    // Orders
    Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/orders/settings', [OrderController::class, 'settings'])->name('admin.orders.settings');
    Route::put('/orders/settings', [OrderController::class, 'updateSettings'])->name('admin.orders.settings.update');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('admin.orders.show');
    Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.status');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('admin.orders.cancel');
    Route::post('/orders/{order}/verify-payment', [OrderController::class, 'verifyPayment'])->name('admin.orders.verifyPayment');
    Route::post('/orders/{order}/reject-payment', [OrderController::class, 'rejectPayment'])->name('admin.orders.rejectPayment');
    Route::get('/orders/{order}/verification-file/{type}', [OrderController::class, 'verificationFile'])->name('admin.orders.verificationFile');
    Route::get('/orders/{order}/print', [OrderController::class, 'printOrder'])->name('admin.orders.print');

    // Order Processor
    Route::get('/order-processor', [OrderProcessorController::class, 'index'])->name('admin.order-processor.index');
    Route::match(['post', 'put'], '/order-processor/bulk', [OrderProcessorController::class, 'bulkUpdateStatus'])->name('admin.order-processor.bulk');
    Route::post('/order-processor/{order}/verify', [OrderProcessorController::class, 'verifyOrder'])->name('admin.order-processor.verify');
    Route::post('/order-processor/{order}/fulfill', [OrderProcessorController::class, 'markReadyForFulfillment'])->name('admin.order-processor.fulfill');
    Route::post('/order-processor/{order}/shipping', [OrderProcessorController::class, 'updateShippingDetails'])->name('admin.order-processor.shipping');
    Route::get('/order-processor/{order}/picking-list', [OrderProcessorController::class, 'generatePickingList'])->name('admin.order-processor.picking-list');
    Route::get('/order-processor/{order}/label', [OrderProcessorController::class, 'generateLabel'])->name('admin.order-processor.label');
    Route::get('/order-processor/{order}/receipt', [OrderProcessorController::class, 'generateReceipt'])->name('admin.order-processor.receipt');

    // Coupons
    Route::resource('coupons', CouponController::class)->names([
        'index' => 'admin.coupons.index',
        'create' => 'admin.coupons.create',
        'store' => 'admin.coupons.store',
        'edit' => 'admin.coupons.edit',
        'update' => 'admin.coupons.update',
        'destroy' => 'admin.coupons.destroy',
    ])->except('show');
    Route::patch('/coupons/{coupon}/toggle-status', [CouponController::class, 'toggleStatus'])->name('admin.coupons.toggleStatus');

    // Shipping
    Route::get('/shipping', [ShippingController::class, 'index'])->name('admin.shipping.index');
    Route::get('/shipping/settings', [ShippingController::class, 'settings'])->name('admin.shipping.settings');
    Route::put('/shipping/settings', [ShippingController::class, 'updateSettings'])->name('admin.shipping.settings.update');

    // Shipping Zones
    Route::get('/shipping/zones', [ShippingController::class, 'zonesIndex'])->name('admin.shipping.zones.index');
    Route::get('/shipping/zones/create', [ShippingController::class, 'zoneCreate'])->name('admin.shipping.zones.create');
    Route::post('/shipping/zones', [ShippingController::class, 'zoneStore'])->name('admin.shipping.zones.store');
    Route::get('/shipping/zones/{zone}/edit', [ShippingController::class, 'zoneEdit'])->name('admin.shipping.zones.edit');
    Route::put('/shipping/zones/{zone}', [ShippingController::class, 'zoneUpdate'])->name('admin.shipping.zones.update');
    Route::delete('/shipping/zones/{zone}', [ShippingController::class, 'zoneDestroy'])->name('admin.shipping.zones.destroy');

    // Shipping Methods
    Route::get('/shipping/methods', [ShippingController::class, 'methodsIndex'])->name('admin.shipping.methods.index');
    Route::get('/shipping/methods/{method}/edit', [ShippingController::class, 'methodEdit'])->name('admin.shipping.methods.edit');
    Route::put('/shipping/methods/{method}', [ShippingController::class, 'methodUpdate'])->name('admin.shipping.methods.update');
    Route::post('/shipping/methods', [ShippingController::class, 'methodStore'])->name('admin.shipping.methods.store');
    Route::delete('/shipping/methods/{method}', [ShippingController::class, 'methodDestroy'])->name('admin.shipping.methods.destroy');

    // Shipping Rules
    Route::get('/shipping/zones/{zone}/rules', [ShippingController::class, 'rulesIndex'])->name('admin.shipping.rules.index');
    Route::get('/shipping/rules/{rule}/edit', [ShippingController::class, 'ruleEdit'])->name('admin.shipping.rules.edit');
    Route::put('/shipping/rules/{rule}', [ShippingController::class, 'ruleUpdate'])->name('admin.shipping.rules.update');
    Route::post('/shipping/rules', [ShippingController::class, 'ruleStore'])->name('admin.shipping.rules.store');
    Route::delete('/shipping/rules/{rule}', [ShippingController::class, 'ruleDestroy'])->name('admin.shipping.rules.destroy');

    // Returns
    Route::get('/returns', [ReturnController::class, 'index'])->name('admin.returns.index');
    Route::get('/returns/settings', [ReturnController::class, 'settings'])->name('admin.returns.settings');
    Route::put('/returns/settings', [ReturnController::class, 'updateSettings'])->name('admin.returns.settings.update');
    Route::get('/returns/{return}', [ReturnController::class, 'show'])->name('admin.returns.show');
    Route::post('/returns/{return}/approve', [ReturnController::class, 'approve'])->name('admin.returns.approve');
    Route::post('/returns/{return}/reject', [ReturnController::class, 'reject'])->name('admin.returns.reject');
    Route::post('/returns/{return}/complete', [ReturnController::class, 'complete'])->name('admin.returns.complete');
    Route::post('/returns/{return}/note', [ReturnController::class, 'addNote'])->name('admin.returns.addNote');

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('admin.invoices.index');
    Route::get('/invoices/settings', [InvoiceController::class, 'settings'])->name('admin.invoices.settings');
    Route::put('/invoices/settings', [InvoiceController::class, 'updateSettings'])->name('admin.invoices.settings.update');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('admin.invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('admin.invoices.show');
    Route::get('/invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('admin.invoices.download');
});
