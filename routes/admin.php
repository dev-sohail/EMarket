<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\ChatShopController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TaxController;
use Illuminate\Support\Facades\Route;

Route::get('/admin', [DashboardController::class, 'index'])
    ->middleware(['auth:admin', 'admin'])
    ->name('admin.dashboard');

// Customer module admin routes (login/logout, customers, users, roles, affiliate)
// are registered by CustomerModuleServiceProvider via routes/customer.php.

// Catalog module admin routes (products, categories, brands, tags, attributes,
// flash sales, trust benefits, banners) are registered by
// CatalogModuleServiceProvider via routes/catalog.php.

// Erp module admin routes (/admin/inventory/*, /admin/erp/*) are registered by
// ErpModuleServiceProvider via routes/erp.php.

Route::middleware(['auth:admin', 'admin'])->prefix('admin')->group(function () {
    Route::get('dashboard', function () {
        return redirect('/admin');
    })->name('admin.dashboard.redirect');


    // Campaigns
    Route::resource('campaigns', CampaignController::class)->names([
        'index' => 'admin.campaigns.index',
        'create' => 'admin.campaigns.create',
        'store' => 'admin.campaigns.store',
        'edit' => 'admin.campaigns.edit',
        'update' => 'admin.campaigns.update',
        'destroy' => 'admin.campaigns.destroy',
    ])->except('show');
    Route::patch('/campaigns/{campaign}/toggle-status', [CampaignController::class, 'toggleStatus'])->name('admin.campaigns.toggleStatus');

    // Payment Methods (fixed catalog: COD and Online; names, instructions and availability are configurable)
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('admin.payment-methods.index');
    Route::get('/payment-methods/{paymentMethod}/edit', [PaymentMethodController::class, 'edit'])->name('admin.payment-methods.edit');
    Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('admin.payment-methods.update');


    // Tax
    Route::get('/tax', [TaxController::class, 'index'])->name('admin.tax.index');
    Route::get('/tax/settings', [TaxController::class, 'settings'])->name('admin.tax.settings');
    Route::put('/tax/settings', [TaxController::class, 'updateSettings'])->name('admin.tax.settings.update');
    Route::post('/tax', [TaxController::class, 'store'])->name('admin.tax.store');
    Route::put('/tax/{tax}', [TaxController::class, 'update'])->name('admin.tax.update');
    Route::delete('/tax/{tax}', [TaxController::class, 'destroy'])->name('admin.tax.destroy');
    Route::patch('/tax/{tax}/toggle-status', [TaxController::class, 'toggleStatus'])->name('admin.tax.toggleStatus');


    // Commerce module admin routes (orders, order-processor, coupons, shipping,
// returns, invoices) are registered by CommerceModuleServiceProvider via
// routes/commerce.php.

// System module admin routes (data-export, import-export, reports, analytics,
// api-management) are registered by SystemModuleServiceProvider via
// routes/system.php.

// Content module admin routes (reviews, pages, faqs, enquiries, media, popups, blogs)
    // are registered by ContentModuleServiceProvider via routes/content.php.


    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('admin.settings.index');
    Route::put('/settings', [SettingController::class, 'update'])->name('admin.settings.update');
    Route::get('/settings/account', [SettingController::class, 'account'])->name('admin.settings.account');
    Route::put('/settings/account', [SettingController::class, 'updateAccount'])->name('admin.settings.account.update');
    Route::get('/settings/theme', [SettingController::class, 'theme'])->name('admin.settings.theme');
    Route::put('/settings/theme', [SettingController::class, 'updateTheme'])->name('admin.settings.theme.update');
    Route::get('/settings/display', [SettingController::class, 'display'])->name('admin.settings.display');
    Route::put('/settings/display', [SettingController::class, 'updateDisplay'])->name('admin.settings.display.update');
    Route::get('/settings/regional', [SettingController::class, 'regional'])->name('admin.settings.regional');
    Route::put('/settings/regional', [SettingController::class, 'updateRegional'])->name('admin.settings.regional.update');


    // Chat Shop
    Route::get('/chat-shop', [ChatShopController::class, 'index'])->name('admin.chat-shop.index');
    Route::put('/chat-shop', [ChatShopController::class, 'update'])->name('admin.chat-shop.update');

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('admin.audit-logs.show');


    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('admin.notifications.index');
    Route::post('/notifications/mark-read', [NotificationController::class, 'markRead'])->name('admin.notifications.mark-read');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('admin.notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('admin.notifications.destroy');
    Route::post('/notifications/bulk-read', [NotificationController::class, 'bulkRead'])->name('admin.notifications.bulk-read');
    Route::post('/notifications/bulk-delete', [NotificationController::class, 'bulkDelete'])->name('admin.notifications.bulk-delete');



});

// Stop-impersonating route is registered by CustomerModuleServiceProvider
// via routes/customer.php.
