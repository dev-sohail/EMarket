<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ApiManagement\ApiDefinitionController;
use App\Http\Controllers\Admin\ApiManagement\ApiDefinitionReflectorController;
use App\Http\Controllers\Admin\ApiManagement\ApiEndpointController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\ChatShopController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DataExportController;
use App\Http\Controllers\Admin\ImportExportController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderProcessorController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShippingController;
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

    // Tax
    Route::get('/tax', [TaxController::class, 'index'])->name('admin.tax.index');
    Route::get('/tax/settings', [TaxController::class, 'settings'])->name('admin.tax.settings');
    Route::put('/tax/settings', [TaxController::class, 'updateSettings'])->name('admin.tax.settings.update');
    Route::post('/tax', [TaxController::class, 'store'])->name('admin.tax.store');
    Route::put('/tax/{tax}', [TaxController::class, 'update'])->name('admin.tax.update');
    Route::delete('/tax/{tax}', [TaxController::class, 'destroy'])->name('admin.tax.destroy');
    Route::patch('/tax/{tax}/toggle-status', [TaxController::class, 'toggleStatus'])->name('admin.tax.toggleStatus');

    // Returns
    Route::get('/returns', [ReturnController::class, 'index'])->name('admin.returns.index');
    Route::get('/returns/settings', [ReturnController::class, 'settings'])->name('admin.returns.settings');
    Route::put('/returns/settings', [ReturnController::class, 'updateSettings'])->name('admin.returns.settings.update');
    Route::get('/returns/{return}', [ReturnController::class, 'show'])->name('admin.returns.show');
    Route::post('/returns/{return}/approve', [ReturnController::class, 'approve'])->name('admin.returns.approve');
    Route::post('/returns/{return}/reject', [ReturnController::class, 'reject'])->name('admin.returns.reject');
    Route::post('/returns/{return}/complete', [ReturnController::class, 'complete'])->name('admin.returns.complete');
    Route::post('/returns/{return}/note', [ReturnController::class, 'addNote'])->name('admin.returns.addNote');

    // Content module admin routes (reviews, pages, faqs, enquiries, media, popups, blogs)
    // are registered by ContentModuleServiceProvider via routes/content.php.

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('admin.invoices.index');
    Route::get('/invoices/settings', [InvoiceController::class, 'settings'])->name('admin.invoices.settings');
    Route::put('/invoices/settings', [InvoiceController::class, 'updateSettings'])->name('admin.invoices.settings.update');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('admin.invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('admin.invoices.show');
    Route::get('/invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('admin.invoices.download');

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

    // Data Export (strict, audited)
    Route::get('/data-export', [DataExportController::class, 'index'])->name('admin.data-export.index');
    Route::post('/data-export', [DataExportController::class, 'export'])->name('admin.data-export.export')->middleware('throttle:3,60');

    // Chat Shop
    Route::get('/chat-shop', [ChatShopController::class, 'index'])->name('admin.chat-shop.index');
    Route::put('/chat-shop', [ChatShopController::class, 'update'])->name('admin.chat-shop.update');

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('admin.audit-logs.show');

    // Import & Export
    Route::get('/import-export', [ImportExportController::class, 'index'])->name('admin.import-export.index');
    Route::get('/import-export/export/{model}', [ImportExportController::class, 'export'])->name('admin.import-export.export');
    Route::get('/import-export/sample/{model}', [ImportExportController::class, 'downloadSample'])->name('admin.import-export.sample');
    Route::post('/import-export/import/{model}', [ImportExportController::class, 'import'])->name('admin.import-export.import');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('admin.notifications.index');
    Route::post('/notifications/mark-read', [NotificationController::class, 'markRead'])->name('admin.notifications.mark-read');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('admin.notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('admin.notifications.destroy');
    Route::post('/notifications/bulk-read', [NotificationController::class, 'bulkRead'])->name('admin.notifications.bulk-read');
    Route::post('/notifications/bulk-delete', [NotificationController::class, 'bulkDelete'])->name('admin.notifications.bulk-delete');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('admin.reports.sales');
    Route::get('/reports/orders', [ReportController::class, 'orders'])->name('admin.reports.orders');
    Route::get('/reports/products', [ReportController::class, 'products'])->name('admin.reports.products');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('admin.reports.inventory');
    Route::get('/reports/customers', [ReportController::class, 'customers'])->name('admin.reports.customers');
    Route::get('/reports/returns', [ReportController::class, 'returns'])->name('admin.reports.returns');
    Route::get('/reports/coupons', [ReportController::class, 'coupons'])->name('admin.reports.coupons');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');

    // Analytics
    Route::get('/analytics', [AnalyticsController::class, 'overview'])->name('admin.analytics.overview');
    Route::get('/analytics/overview', [AnalyticsController::class, 'overview'])->name('admin.analytics.overview-page');
    Route::get('/analytics/products', [AnalyticsController::class, 'products'])->name('admin.analytics.products');
    Route::get('/analytics/visitors', [AnalyticsController::class, 'visitors'])->name('admin.analytics.visitors');
    Route::get('/analytics/realtime', [AnalyticsController::class, 'realtime'])->name('admin.analytics.realtime');
    Route::get('/analytics/customers', [AnalyticsController::class, 'customers'])->name('admin.analytics.customers');
    Route::get('/analytics/marketing', [AnalyticsController::class, 'marketing'])->name('admin.analytics.marketing');
    Route::get('/analytics/inventory', [AnalyticsController::class, 'inventory'])->name('admin.analytics.inventory');
    Route::get('/analytics/custom-report', [AnalyticsController::class, 'customReport'])->name('admin.analytics.custom-report');
    Route::get('/analytics/custom-report/data', [AnalyticsController::class, 'customReportData'])->name('admin.analytics.custom-report.data');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('admin.analytics.export');

    // API Management
    //
    // Definitions are the containers that ApiRouteRegistrar turns into live
    // routes. A definition is a top-level API group (e.g. "Storefront"); its
    // endpoints are managed underneath it.
    //
    // Note for developers: creating or deleting a definition does not by itself
    // make a new URL live. Dynamic routes are compiled into the route cache, so
    // after any change run `php artisan route:clear` (dev) or `php artisan
    // route:cache` (production) or the endpoint stays 404.
    Route::get('/api-management', [ApiDefinitionController::class, 'index'])
        ->name('admin.api-management.definitions.index');
    Route::get('/api-management/create', [ApiDefinitionController::class, 'create'])
        ->name('admin.api-management.definitions.create');
    Route::post('/api-management', [ApiDefinitionController::class, 'store'])
        ->name('admin.api-management.definitions.store');
    // Reflection. Declared before the {apiDefinition} wildcard below, because
    // `/api-management/reflect` would otherwise be captured as a definition
    // lookup and 404 looking for a definition whose slug is "reflect".
    Route::get('/api-management/reflect', [ApiDefinitionReflectorController::class, 'index'])
        ->name('admin.api-management.definitions.reflect');
    Route::post('/api-management/reflect', [ApiDefinitionReflectorController::class, 'store'])
        ->name('admin.api-management.definitions.reflect.store');
    // Re-runs the reflector for a definition it produced, after a schema change.
    Route::post('/api-management/{apiDefinition}/regenerate', [ApiDefinitionReflectorController::class, 'regenerate'])
        ->name('admin.api-management.definitions.regenerate');
    // Read-only view of a whole definition: its endpoints, their declared
    // parameters and their permission grants. Kept separate from `edit` so the
    // tester never has to be worried about an unsaved form.
    Route::get('/api-management/{apiDefinition}', [ApiDefinitionController::class, 'show'])
        ->name('admin.api-management.definitions.show');
    // The placeholder is {apiDefinition} because UpdateApiDefinitionRequest reads
    // $this->route('apiDefinition') to build its unique-ignore rule. Naming it
    // {definition} would leave the ignore id empty and reject the current slug.
    Route::get('/api-management/{apiDefinition}/edit', [ApiDefinitionController::class, 'edit'])
        ->name('admin.api-management.definitions.edit');
    Route::put('/api-management/{apiDefinition}', [ApiDefinitionController::class, 'update'])
        ->name('admin.api-management.definitions.update');
    Route::delete('/api-management/{apiDefinition}', [ApiDefinitionController::class, 'destroy'])
        ->name('admin.api-management.definitions.destroy');

    // Endpoints are managed from inside their definition. Both parameters are
    // required so ApiEndpointController can reject a mismatched pair rather than
    // letting an endpoint be edited through the wrong API.
    Route::get('/api-management/{apiDefinition}/endpoints/create', [ApiEndpointController::class, 'create'])
        ->name('admin.api-management.endpoints.create');
    Route::post('/api-management/{apiDefinition}/endpoints', [ApiEndpointController::class, 'store'])
        ->name('admin.api-management.endpoints.store');
    Route::get('/api-management/{apiDefinition}/endpoints/{apiEndpoint}/edit', [ApiEndpointController::class, 'edit'])
        ->name('admin.api-management.endpoints.edit');
    Route::put('/api-management/{apiDefinition}/endpoints/{apiEndpoint}', [ApiEndpointController::class, 'update'])
        ->name('admin.api-management.endpoints.update');
    // Fires one real call at a registered endpoint and renders the result on
    // the definition's view screen. A POST because it performs the call and
    // writes an api_route_logs row.
    Route::post('/api-management/{apiDefinition}/endpoints/{apiEndpoint}/test', [ApiEndpointController::class, 'test'])
        ->name('admin.api-management.endpoints.test');
    Route::delete('/api-management/{apiDefinition}/endpoints/{apiEndpoint}', [ApiEndpointController::class, 'destroy'])
        ->name('admin.api-management.endpoints.destroy');

});

// Stop-impersonating route is registered by CustomerModuleServiceProvider
// via routes/customer.php.
