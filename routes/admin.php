<?php

use App\Http\Controllers\Admin\AffiliateController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ApiManagement\ApiDefinitionController;
use App\Http\Controllers\Admin\ApiManagement\ApiDefinitionReflectorController;
use App\Http\Controllers\Admin\ApiManagement\ApiEndpointController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChatShopController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DataExportController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\Erp\AccountController;
use App\Http\Controllers\Admin\Erp\AttachmentController;
use App\Http\Controllers\Admin\Erp\BankAccountController;
use App\Http\Controllers\Admin\Erp\BatchController;
use App\Http\Controllers\Admin\Erp\BillController;
use App\Http\Controllers\Admin\Erp\CashDrawerController;
use App\Http\Controllers\Admin\Erp\CompanyController;
use App\Http\Controllers\Admin\Erp\CreditNoteController;
use App\Http\Controllers\Admin\Erp\DeliveryNoteController;
use App\Http\Controllers\Admin\Erp\GoodsReceiptController;
use App\Http\Controllers\Admin\Erp\InvoiceController as ErpInvoiceController;
use App\Http\Controllers\Admin\Erp\JournalEntryController;
use App\Http\Controllers\Admin\Erp\LocationController;
use App\Http\Controllers\Admin\Erp\PaymentController;
use App\Http\Controllers\Admin\Erp\PosTransactionController;
use App\Http\Controllers\Admin\Erp\PurchaseOrderController;
use App\Http\Controllers\Admin\Erp\QuoteController;
use App\Http\Controllers\Admin\Erp\SalesOrderController;
use App\Http\Controllers\Admin\Erp\StockMovementController;
use App\Http\Controllers\Admin\Erp\SupplierController;
use App\Http\Controllers\Admin\Erp\TrialBalanceController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FlashSaleController;
use App\Http\Controllers\Admin\ImportExportController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderProcessorController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PopupController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShippingController;
use App\Http\Controllers\Admin\StockEntryController;
use App\Http\Controllers\Admin\StockImportController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\TaxController;
use App\Http\Controllers\Admin\TrustBenefitController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/admin', [DashboardController::class, 'index'])
    ->middleware(['auth:admin', 'admin'])
    ->name('admin.dashboard');

Route::middleware(['guest:admin'])->prefix('admin')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('admin.login');
    Route::post('/login', [LoginController::class, 'login'])->name('admin.login.store')->middleware('throttle:5,1');
});

Route::middleware(['auth:admin', 'admin'])->prefix('admin')->group(function () {
    Route::get('dashboard', function () {
        return redirect('/admin');
    })->name('admin.dashboard.redirect');
    Route::post('/logout', [LoginController::class, 'logout'])->name('admin.logout');
    Route::get('/delete-approval', [CustomerController::class, 'deleteApproval'])->name('admin.delete-approval');
    Route::post('/delete-approval/{id}/force-delete', [CustomerController::class, 'forceDelete'])->name('admin.force-delete');

    // Products
    Route::resource('products', ProductController::class)->names([
        'index' => 'admin.products.index',
        'create' => 'admin.products.create',
        'store' => 'admin.products.store',
        'edit' => 'admin.products.edit',
        'update' => 'admin.products.update',
        'destroy' => 'admin.products.destroy',
    ])->except('show');
    Route::patch('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('admin.products.toggleStatus');
    Route::patch('/products/{product}/toggle-featured', [ProductController::class, 'toggleFeatured'])->name('admin.products.toggleFeatured');
    Route::get('/products/{product}/images', [ProductController::class, 'manageImages'])->name('admin.products.images');
    Route::post('/products/{product}/images', [ProductController::class, 'storeImages'])->name('admin.products.images.store');
    Route::delete('/products/{product}/images/bulk-delete', [ProductController::class, 'bulkDeleteImages'])->name('admin.products.images.bulk-delete');
    Route::delete('/products/{product}/images/{image}', [ProductController::class, 'deleteImage'])->name('admin.products.images.destroy');
    Route::post('/products/{product}/images/reorder', [ProductController::class, 'reorderImages'])->name('admin.products.images.reorder');
    Route::post('/products/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])->name('admin.products.images.primary');
    Route::patch('/products/{product}/images/{image}/toggle-public', [ProductController::class, 'toggleImagePublic'])->name('admin.products.images.toggle-public');
    Route::post('/products/{product}/images/{image}/crop', [ProductController::class, 'updateImageCrop'])->name('admin.products.images.crop');
    Route::post('/products/{product}/images/{image}/rotate', [ProductController::class, 'rotateImage'])->name('admin.products.images.rotate');
    Route::get('/products/variants', [ProductController::class, 'variants'])->name('admin.products.variants');

    // Categories
    Route::resource('categories', CategoryController::class)->names([
        'index' => 'admin.categories.index',
        'create' => 'admin.categories.create',
        'store' => 'admin.categories.store',
        'edit' => 'admin.categories.edit',
        'update' => 'admin.categories.update',
        'destroy' => 'admin.categories.destroy',
    ])->except('show');
    Route::patch('/categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('admin.categories.toggleStatus');

    // Brands
    Route::resource('brands', BrandController::class)->names([
        'index' => 'admin.brands.index',
        'create' => 'admin.brands.create',
        'store' => 'admin.brands.store',
        'edit' => 'admin.brands.edit',
        'update' => 'admin.brands.update',
        'destroy' => 'admin.brands.destroy',
    ])->except('show');
    Route::patch('/brands/{brand}/toggle-status', [BrandController::class, 'toggleStatus'])->name('admin.brands.toggleStatus');
    Route::patch('/brands/{brand}/toggle-home', [BrandController::class, 'toggleHome'])->name('admin.brands.toggleHome');

    // Tags
    Route::get('/tags', [TagController::class, 'index'])->name('admin.tags.index');
    Route::get('/tags/create', [TagController::class, 'create'])->name('admin.tags.create');
    Route::post('/tags', [TagController::class, 'store'])->name('admin.tags.store');
    Route::get('/tags/{tag}/edit', [TagController::class, 'edit'])->name('admin.tags.edit');
    Route::put('/tags/{tag}', [TagController::class, 'update'])->name('admin.tags.update');
    Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->name('admin.tags.destroy');

    // Attributes
    Route::resource('attributes', AttributeController::class)->names([
        'index' => 'admin.attributes.index',
        'create' => 'admin.attributes.create',
        'store' => 'admin.attributes.store',
        'edit' => 'admin.attributes.edit',
        'update' => 'admin.attributes.update',
        'destroy' => 'admin.attributes.destroy',
    ])->except('show');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('admin.inventory.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('admin.inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('admin.inventory.store');
    Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('admin.inventory.movements');
    Route::get('/inventory/low-stock', [InventoryController::class, 'lowStock'])->name('admin.inventory.low-stock');

    // Lot-aware stock entries and staged CSV imports. Declared before the
    // /inventory/{inventory} wildcard so these literals are not swallowed.
    Route::get('/inventory/lots', [StockEntryController::class, 'lots'])->name('admin.inventory.lots');
    Route::get('/inventory/stock-entries', [StockEntryController::class, 'index'])->name('admin.inventory.stock-entries.index');
    Route::get('/inventory/stock-entries/create', [StockEntryController::class, 'create'])->name('admin.inventory.stock-entries.create');
    Route::post('/inventory/stock-entries', [StockEntryController::class, 'store'])->name('admin.inventory.stock-entries.store');
    Route::get('/inventory/stock-entries/{stockEntry}', [StockEntryController::class, 'show'])->name('admin.inventory.stock-entries.show');
    Route::get('/inventory/imports', [StockImportController::class, 'index'])->name('admin.inventory.imports.index');
    Route::get('/inventory/imports/create', [StockImportController::class, 'create'])->name('admin.inventory.imports.create');
    Route::post('/inventory/imports', [StockImportController::class, 'store'])->name('admin.inventory.imports.store');
    Route::post('/inventory/imports/{stockImport}/post', [StockImportController::class, 'post'])->name('admin.inventory.imports.post');
    Route::get('/inventory/imports/{stockImport}', [StockImportController::class, 'show'])->name('admin.inventory.imports.show');

    Route::get('/inventory/{inventory}', [InventoryController::class, 'show'])->name('admin.inventory.show');
    Route::put('/inventory/{inventory}', [InventoryController::class, 'update'])->name('admin.inventory.update');
    Route::post('/inventory/{inventory}/adjust', [InventoryController::class, 'update'])->name('admin.inventory.adjust');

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

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])->name('admin.customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('admin.customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->name('admin.customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('admin.customers.show');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('admin.customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('admin.customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('admin.customers.destroy');
    Route::put('/customers/{customer}/status', [CustomerController::class, 'toggleStatus'])->name('admin.customers.status');
    Route::post('/customers/{customer}/user-account', [CustomerController::class, 'createUserAccount'])->name('admin.customers.user-account');
    Route::post('/customers/{customer}/impersonate', [CustomerController::class, 'impersonate'])->name('admin.customers.impersonate');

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

    // Flash Sales
    Route::resource('flash-sales', FlashSaleController::class)->names([
        'index' => 'admin.flash-sales.index',
        'create' => 'admin.flash-sales.create',
        'store' => 'admin.flash-sales.store',
        'edit' => 'admin.flash-sales.edit',
        'update' => 'admin.flash-sales.update',
        'destroy' => 'admin.flash-sales.destroy',
    ])->except('show')->parameters(['flash-sales' => 'flashSale']);
    Route::patch('/flash-sales/{flashSale}/toggle-status', [FlashSaleController::class, 'toggleStatus'])->name('admin.flash-sales.toggleStatus');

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

    // Reviews
    Route::get('/reviews', [ReviewController::class, 'index'])->name('admin.reviews.index');
    Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('admin.reviews.approve');
    Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject'])->name('admin.reviews.reject');
    Route::post('/reviews/toggle-front', [ReviewController::class, 'toggleFront'])->name('admin.reviews.toggleFront');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('admin.reviews.destroy');

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('admin.invoices.index');
    Route::get('/invoices/settings', [InvoiceController::class, 'settings'])->name('admin.invoices.settings');
    Route::put('/invoices/settings', [InvoiceController::class, 'updateSettings'])->name('admin.invoices.settings.update');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('admin.invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('admin.invoices.show');
    Route::get('/invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('admin.invoices.download');

    // Trust Benefits
    Route::get('/trust-benefits', [TrustBenefitController::class, 'index'])->name('admin.trust-benefits.index');
    Route::get('/trust-benefits/create', [TrustBenefitController::class, 'create'])->name('admin.trust-benefits.create');
    Route::post('/trust-benefits', [TrustBenefitController::class, 'store'])->name('admin.trust-benefits.store');
    Route::get('/trust-benefits/{trustBenefit}/edit', [TrustBenefitController::class, 'edit'])->name('admin.trust-benefits.edit');
    Route::put('/trust-benefits/{trustBenefit}', [TrustBenefitController::class, 'update'])->name('admin.trust-benefits.update');
    Route::delete('/trust-benefits/{trustBenefit}', [TrustBenefitController::class, 'destroy'])->name('admin.trust-benefits.destroy');
    Route::patch('/trust-benefits/{trustBenefit}/toggle-status', [TrustBenefitController::class, 'toggleStatus'])->name('admin.trust-benefits.toggle');
    Route::post('/trust-benefits/reorder', [TrustBenefitController::class, 'reorder'])->name('admin.trust-benefits.reorder');
    Route::get('/trust-benefits/settings', [TrustBenefitController::class, 'settings'])->name('admin.trust-benefits.settings');
    Route::put('/trust-benefits/settings', [TrustBenefitController::class, 'updateSettings'])->name('admin.trust-benefits.settings.update');

    // Pages
    Route::resource('pages', PageController::class)->names([
        'index' => 'admin.pages.index',
        'create' => 'admin.pages.create',
        'store' => 'admin.pages.store',
        'edit' => 'admin.pages.edit',
        'update' => 'admin.pages.update',
        'destroy' => 'admin.pages.destroy',
    ])->except('show');
    Route::patch('/pages/{page}/toggle-status', [PageController::class, 'toggleStatus'])->name('admin.pages.toggleStatus');

    // FAQs
    Route::resource('faqs', FaqController::class)->names([
        'index' => 'admin.faqs.index',
        'create' => 'admin.faqs.create',
        'store' => 'admin.faqs.store',
        'edit' => 'admin.faqs.edit',
        'update' => 'admin.faqs.update',
        'destroy' => 'admin.faqs.destroy',
    ])->except('show');
    Route::patch('/faqs/{faq}/toggle-status', [FaqController::class, 'toggleStatus'])->name('admin.faqs.toggleStatus');

    // Enquiries
    Route::get('/enquiries', [EnquiryController::class, 'index'])->name('admin.enquiries.index');
    Route::get('/enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('admin.enquiries.show');
    Route::put('/enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('admin.enquiries.update');
    Route::delete('/enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('admin.enquiries.destroy');

    // Banners
    Route::patch('/banners/reorder', [BannerController::class, 'reorder'])->name('admin.banners.reorder');
    Route::resource('banners', BannerController::class)->names([
        'index' => 'admin.banners.index',
        'create' => 'admin.banners.create',
        'store' => 'admin.banners.store',
        'edit' => 'admin.banners.edit',
        'update' => 'admin.banners.update',
        'destroy' => 'admin.banners.destroy',
    ])->except('show');
    Route::patch('/banners/{banner}/toggle-status', [BannerController::class, 'toggleStatus'])->name('admin.banners.toggleStatus');

    // Media Center
    Route::get('/media/picker', [MediaController::class, 'picker'])->name('admin.media.picker');
    Route::resource('media', MediaController::class)->names([
        'index' => 'admin.media.index', 'create' => 'admin.media.create',
        'store' => 'admin.media.store', 'edit' => 'admin.media.edit',
        'update' => 'admin.media.update', 'destroy' => 'admin.media.destroy',
    ])->parameters(['media' => 'media'])->except('show');
    Route::get('/media/{media}/download', [MediaController::class, 'download'])->name('admin.media.download');
    Route::patch('/media/{media}/toggle-status', [MediaController::class, 'toggleStatus'])->name('admin.media.toggleStatus');
    Route::delete('/media/bulk-destroy', [MediaController::class, 'bulkDestroy'])->name('admin.media.bulkDestroy');

    // Popups
    Route::patch('/popups/reorder', [PopupController::class, 'reorder'])->name('admin.popups.reorder');
    Route::resource('popups', PopupController::class)->names([
        'index' => 'admin.popups.index',
        'create' => 'admin.popups.create',
        'store' => 'admin.popups.store',
        'edit' => 'admin.popups.edit',
        'update' => 'admin.popups.update',
        'destroy' => 'admin.popups.destroy',
    ])->except('show');
    Route::patch('/popups/{popup}/toggle-status', [PopupController::class, 'toggleStatus'])->name('admin.popups.toggleStatus');

    // Affiliate
    Route::get('/affiliate', [AffiliateController::class, 'index'])->name('admin.affiliate.index');
    Route::put('/affiliate/settings', [AffiliateController::class, 'updateSettings'])->name('admin.affiliate.settings');
    Route::post('/affiliate', [AffiliateController::class, 'store'])->name('admin.affiliate.store');
    Route::put('/affiliate/{affiliate}', [AffiliateController::class, 'update'])->name('admin.affiliate.update');
    Route::delete('/affiliate/{affiliate}', [AffiliateController::class, 'destroy'])->name('admin.affiliate.destroy');
    Route::post('/affiliate/commissions/{commission}/approve', [AffiliateController::class, 'approveCommission'])->name('admin.affiliate.commissions.approve');
    Route::post('/affiliate/commissions/{commission}/reject', [AffiliateController::class, 'rejectCommission'])->name('admin.affiliate.commissions.reject');
    Route::post('/affiliate/commissions/{commission}/mark-paid', [AffiliateController::class, 'markCommissionPaid'])->name('admin.affiliate.commissions.markPaid');
    Route::post('/affiliate/commissions/approve-all', [AffiliateController::class, 'bulkApproveCommissions'])->name('admin.affiliate.commissions.approveAll');
    Route::post('/affiliate/commissions/pay-approved', [AffiliateController::class, 'bulkPayApprovedCommissions'])->name('admin.affiliate.commissions.payApproved');
    Route::get('/affiliate/commissions/export', [AffiliateController::class, 'exportCommissions'])->name('admin.affiliate.commissions.export');
    Route::get('/affiliate/export', [AffiliateController::class, 'exportAffiliates'])->name('admin.affiliate.export');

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

    // Users
    Route::resource('users', UserController::class)->names([
        'index' => 'admin.users.index',
        'create' => 'admin.users.create',
        'store' => 'admin.users.store',
        'edit' => 'admin.users.edit',
        'update' => 'admin.users.update',
        'destroy' => 'admin.users.destroy',
    ])->except('show');

    // Roles
    Route::resource('roles', RoleController::class)->names([
        'index' => 'admin.roles.index',
        'create' => 'admin.roles.create',
        'store' => 'admin.roles.store',
        'edit' => 'admin.roles.edit',
        'update' => 'admin.roles.update',
        'destroy' => 'admin.roles.destroy',
    ])->except('show');

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('admin.audit-logs.show');

    // Import & Export
    Route::get('/import-export', [ImportExportController::class, 'index'])->name('admin.import-export.index');
    Route::get('/import-export/export/{model}', [ImportExportController::class, 'export'])->name('admin.import-export.export');
    Route::get('/import-export/sample/{model}', [ImportExportController::class, 'downloadSample'])->name('admin.import-export.sample');
    Route::post('/import-export/import/{model}', [ImportExportController::class, 'import'])->name('admin.import-export.import');

    // Blogs
    Route::resource('blogs', BlogPostController::class)->names([
        'index' => 'admin.blogs.index',
        'create' => 'admin.blogs.create',
        'store' => 'admin.blogs.store',
        'show' => 'admin.blogs.show',
        'edit' => 'admin.blogs.edit',
        'update' => 'admin.blogs.update',
        'destroy' => 'admin.blogs.destroy',
    ])->parameters(['blogs' => 'blogPost']);
    Route::patch('/blogs/{blogPost}/toggle-show-on-site', [BlogPostController::class, 'toggleShowOnSite'])->name('admin.blogs.toggle-show-on-site');
    Route::patch('/blogs/{blogPost}/toggle-featured', [BlogPostController::class, 'toggleFeatured'])->name('admin.blogs.toggle-featured');
    Route::get('/blogs/settings', [BlogPostController::class, 'settings'])->name('admin.blogs.settings');
    Route::put('/blogs/settings', [BlogPostController::class, 'updateSettings'])->name('admin.blogs.settings.update');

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

    // ========================================
    // ERP Routes
    // ========================================
    // Core
    Route::prefix('erp')->name('admin.erp.')->group(function () {
        Route::prefix('master-data')->name('master-data.')->group(function () {
            // Companies
            Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
            Route::get('companies/create', [CompanyController::class, 'create'])->name('companies.create');
            Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
            Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
            Route::get('companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
            Route::put('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
            Route::delete('companies/{company}', [CompanyController::class, 'destroy'])->name('companies.destroy');
            Route::patch('companies/{company}/toggle-status', [CompanyController::class, 'toggleStatus'])->name('companies.toggle-status');

            // Locations
            Route::get('locations', [LocationController::class, 'index'])->name('locations.index');
            Route::get('locations/create', [LocationController::class, 'create'])->name('locations.create');
            Route::post('locations', [LocationController::class, 'store'])->name('locations.store');
            Route::get('locations/{location}', [LocationController::class, 'show'])->name('locations.show');
            Route::get('locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
            Route::put('locations/{location}', [LocationController::class, 'update'])->name('locations.update');
            Route::delete('locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
            Route::patch('locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])->name('locations.toggle-status');

            // Bank Accounts
            Route::get('bank-accounts', [BankAccountController::class, 'index'])->name('bank-accounts.index');
            Route::get('bank-accounts/create', [BankAccountController::class, 'create'])->name('bank-accounts.create');
            Route::post('bank-accounts', [BankAccountController::class, 'store'])->name('bank-accounts.store');
            Route::get('bank-accounts/{bankAccount}', [BankAccountController::class, 'show'])->name('bank-accounts.show');
            Route::get('bank-accounts/{bankAccount}/edit', [BankAccountController::class, 'edit'])->name('bank-accounts.edit');
            Route::put('bank-accounts/{bankAccount}', [BankAccountController::class, 'update'])->name('bank-accounts.update');
            Route::delete('bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');
            Route::patch('bank-accounts/{bankAccount}/toggle-status', [BankAccountController::class, 'toggleStatus'])->name('bank-accounts.toggle-status');
            Route::post('bank-accounts/{bankAccount}/reconcile', [BankAccountController::class, 'reconcile'])->name('bank-accounts.reconcile');

            // Payments
            Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
            Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::get('payments/get-invoice-balance', [PaymentController::class, 'getInvoiceBalance'])->name('payments.get-invoice-balance');
            Route::get('payments/get-bill-balance', [PaymentController::class, 'getBillBalance'])->name('payments.get-bill-balance');
            Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
            Route::get('payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
            Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
            Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
            Route::post('payments/{payment}/complete', [PaymentController::class, 'complete'])->name('payments.complete');

            // Attachments
            Route::get('attachments', [AttachmentController::class, 'index'])->name('attachments.index');
            Route::get('attachments/create', [AttachmentController::class, 'create'])->name('attachments.create');
            Route::post('attachments', [AttachmentController::class, 'store'])->name('attachments.store');
            Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
            Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
            Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
            Route::patch('attachments/{attachment}/toggle-public', [AttachmentController::class, 'togglePublic'])->name('attachments.toggle-public');
        });

        // Purchasing
        Route::prefix('purchasing')->name('purchasing.')->group(function () {
            // Suppliers
            Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
            Route::get('suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
            Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
            Route::get('suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
            Route::get('suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
            Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
            Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
            Route::patch('suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');

            // Purchase Orders
            Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
            Route::get('purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
            Route::post('purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
            Route::get('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
            Route::get('purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
            Route::put('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
            Route::delete('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');
            Route::post('purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
            Route::post('purchase-orders/{purchaseOrder}/send', [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
            Route::post('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');

            // Goods Receipts
            Route::get('goods-receipts', [GoodsReceiptController::class, 'index'])->name('goods-receipts.index');
            Route::get('goods-receipts/create', [GoodsReceiptController::class, 'create'])->name('goods-receipts.create');
            Route::post('goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods-receipts.store');
            Route::get('goods-receipts/get-po-lines', [GoodsReceiptController::class, 'getPoLines'])->name('goods-receipts.get-po-lines');
            Route::get('goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'show'])->name('goods-receipts.show');
            Route::get('goods-receipts/{goodsReceipt}/edit', [GoodsReceiptController::class, 'edit'])->name('goods-receipts.edit');
            Route::put('goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'update'])->name('goods-receipts.update');
            Route::delete('goods-receipts/{goodsReceipt}', [GoodsReceiptController::class, 'destroy'])->name('goods-receipts.destroy');

            // Bills
            Route::get('bills', [BillController::class, 'index'])->name('bills.index');
            Route::get('bills/create', [BillController::class, 'create'])->name('bills.create');
            Route::post('bills', [BillController::class, 'store'])->name('bills.store');
            Route::get('bills/{bill}', [BillController::class, 'show'])->name('bills.show');
            Route::get('bills/{bill}/edit', [BillController::class, 'edit'])->name('bills.edit');
            Route::put('bills/{bill}', [BillController::class, 'update'])->name('bills.update');
            Route::delete('bills/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');
            Route::post('bills/{bill}/approve', [BillController::class, 'approve'])->name('bills.approve');
        });

        // Sales
        Route::prefix('sales')->name('sales.')->group(function () {
            // Quotes
            Route::get('quotes', [QuoteController::class, 'index'])->name('quotes.index');
            Route::get('quotes/create', [QuoteController::class, 'create'])->name('quotes.create');
            Route::post('quotes', [QuoteController::class, 'store'])->name('quotes.store');
            Route::get('quotes/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
            Route::get('quotes/{quote}/edit', [QuoteController::class, 'edit'])->name('quotes.edit');
            Route::put('quotes/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
            Route::delete('quotes/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');
            Route::post('quotes/{quote}/send', [QuoteController::class, 'send'])->name('quotes.send');
            Route::post('quotes/{quote}/accept', [QuoteController::class, 'accept'])->name('quotes.accept');
            Route::post('quotes/{quote}/reject', [QuoteController::class, 'reject'])->name('quotes.reject');
            Route::post('quotes/{quote}/convert-to-order', [QuoteController::class, 'convertToOrder'])->name('quotes.convert-to-order');

            // Orders
            Route::get('orders', [SalesOrderController::class, 'index'])->name('orders.index');
            Route::get('orders/create', [SalesOrderController::class, 'create'])->name('orders.create');
            Route::post('orders', [SalesOrderController::class, 'store'])->name('orders.store');
            Route::get('orders/{order}', [SalesOrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/edit', [SalesOrderController::class, 'edit'])->name('orders.edit');
            Route::put('orders/{order}', [SalesOrderController::class, 'update'])->name('orders.update');
            Route::delete('orders/{order}', [SalesOrderController::class, 'destroy'])->name('orders.destroy');
            Route::post('orders/{order}/confirm', [SalesOrderController::class, 'confirm'])->name('orders.confirm');
            Route::post('orders/{order}/ship', [SalesOrderController::class, 'ship'])->name('orders.ship');
            Route::post('orders/{order}/deliver', [SalesOrderController::class, 'deliver'])->name('orders.deliver');

            // Delivery Notes
            Route::get('delivery-notes', [DeliveryNoteController::class, 'index'])->name('delivery-notes.index');
            Route::get('delivery-notes/create', [DeliveryNoteController::class, 'create'])->name('delivery-notes.create');
            Route::post('delivery-notes', [DeliveryNoteController::class, 'store'])->name('delivery-notes.store');
            Route::get('delivery-notes/get-order-lines', [DeliveryNoteController::class, 'getOrderLines'])->name('delivery-notes.get-order-lines');
            Route::get('delivery-notes/{deliveryNote}', [DeliveryNoteController::class, 'show'])->name('delivery-notes.show');
            Route::get('delivery-notes/{deliveryNote}/edit', [DeliveryNoteController::class, 'edit'])->name('delivery-notes.edit');
            Route::put('delivery-notes/{deliveryNote}', [DeliveryNoteController::class, 'update'])->name('delivery-notes.update');
            Route::delete('delivery-notes/{deliveryNote}', [DeliveryNoteController::class, 'destroy'])->name('delivery-notes.destroy');

            // Invoices
            Route::get('invoices', [ErpInvoiceController::class, 'index'])->name('invoices.index');
            Route::get('invoices/create', [ErpInvoiceController::class, 'create'])->name('invoices.create');
            Route::post('invoices', [ErpInvoiceController::class, 'store'])->name('invoices.store');
            Route::get('invoices/{invoice}', [ErpInvoiceController::class, 'show'])->name('invoices.show');
            Route::get('invoices/{invoice}/edit', [ErpInvoiceController::class, 'edit'])->name('invoices.edit');
            Route::put('invoices/{invoice}', [ErpInvoiceController::class, 'update'])->name('invoices.update');
            Route::delete('invoices/{invoice}', [ErpInvoiceController::class, 'destroy'])->name('invoices.destroy');
            Route::post('invoices/{invoice}/send', [ErpInvoiceController::class, 'send'])->name('invoices.send');
            Route::post('invoices/{invoice}/record-payment', [ErpInvoiceController::class, 'recordPayment'])->name('invoices.record-payment');

            // Credit Notes
            Route::get('credit-notes', [CreditNoteController::class, 'index'])->name('credit-notes.index');
            Route::get('credit-notes/create', [CreditNoteController::class, 'create'])->name('credit-notes.create');
            Route::post('credit-notes', [CreditNoteController::class, 'store'])->name('credit-notes.store');
            Route::get('credit-notes/{creditNote}', [CreditNoteController::class, 'show'])->name('credit-notes.show');
            Route::get('credit-notes/{creditNote}/edit', [CreditNoteController::class, 'edit'])->name('credit-notes.edit');
            Route::put('credit-notes/{creditNote}', [CreditNoteController::class, 'update'])->name('credit-notes.update');
            Route::delete('credit-notes/{creditNote}', [CreditNoteController::class, 'destroy'])->name('credit-notes.destroy');
            Route::post('credit-notes/{creditNote}/issue', [CreditNoteController::class, 'issue'])->name('credit-notes.issue');
            Route::post('credit-notes/{creditNote}/apply', [CreditNoteController::class, 'apply'])->name('credit-notes.apply');
        });

        // Inventory
        Route::prefix('inventory')->name('inventory.')->group(function () {
            // Batches
            Route::get('batches', [BatchController::class, 'index'])->name('batches.index');
            Route::get('batches/create', [BatchController::class, 'create'])->name('batches.create');
            Route::post('batches', [BatchController::class, 'store'])->name('batches.store');
            Route::get('batches/expiring', [BatchController::class, 'expiring'])->name('batches.expiring');
            Route::get('batches/{batch}', [BatchController::class, 'show'])->name('batches.show');
            Route::get('batches/{batch}/edit', [BatchController::class, 'edit'])->name('batches.edit');
            Route::put('batches/{batch}', [BatchController::class, 'update'])->name('batches.update');
            Route::delete('batches/{batch}', [BatchController::class, 'destroy'])->name('batches.destroy');

            // Stock Movements
            Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
            Route::get('stock-movements/create', [StockMovementController::class, 'create'])->name('stock-movements.create');
            Route::post('stock-movements', [StockMovementController::class, 'store'])->name('stock-movements.store');
            Route::get('stock-movements/adjustment', [StockMovementController::class, 'adjustment'])->name('stock-movements.adjustment');
            Route::get('stock-movements/{stockMovement}', [StockMovementController::class, 'show'])->name('stock-movements.show');
            Route::delete('stock-movements/{stockMovement}', [StockMovementController::class, 'destroy'])->name('stock-movements.destroy');
        });

        // Accounting
        Route::prefix('accounting')->name('accounting.')->group(function () {
            // Accounts
            Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
            Route::get('accounts/create', [AccountController::class, 'create'])->name('accounts.create');
            Route::post('accounts', [AccountController::class, 'store'])->name('accounts.store');
            Route::get('accounts/tree', [AccountController::class, 'tree'])->name('accounts.tree');
            Route::get('accounts/{account}', [AccountController::class, 'show'])->name('accounts.show');
            Route::get('accounts/{account}/edit', [AccountController::class, 'edit'])->name('accounts.edit');
            Route::put('accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
            Route::delete('accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
            Route::patch('accounts/{account}/toggle-status', [AccountController::class, 'toggleStatus'])->name('accounts.toggle-status');

            // Journal Entries
            Route::get('journal-entries', [JournalEntryController::class, 'index'])->name('journal-entries.index');
            Route::get('journal-entries/create', [JournalEntryController::class, 'create'])->name('journal-entries.create');
            Route::post('journal-entries', [JournalEntryController::class, 'store'])->name('journal-entries.store');
            Route::get('journal-entries/{journalEntry}', [JournalEntryController::class, 'show'])->name('journal-entries.show');
            Route::get('journal-entries/{journalEntry}/edit', [JournalEntryController::class, 'edit'])->name('journal-entries.edit');
            Route::put('journal-entries/{journalEntry}', [JournalEntryController::class, 'update'])->name('journal-entries.update');
            Route::delete('journal-entries/{journalEntry}', [JournalEntryController::class, 'destroy'])->name('journal-entries.destroy');
            Route::post('journal-entries/{journalEntry}/post', [JournalEntryController::class, 'post'])->name('journal-entries.post');
            Route::post('journal-entries/{journalEntry}/reverse', [JournalEntryController::class, 'reverse'])->name('journal-entries.reverse');

            // Trial Balance
            Route::get('trial-balance', [TrialBalanceController::class, 'index'])->name('trial-balance.index');
            Route::get('trial-balance/print', [TrialBalanceController::class, 'print'])->name('trial-balance.print');
            Route::get('trial-balance/by-type', [TrialBalanceController::class, 'byType'])->name('trial-balance.by-type');
        });

        // POS
        Route::prefix('pos')->name('pos.')->group(function () {
            // Transactions
            Route::get('transactions', [PosTransactionController::class, 'index'])->name('transactions.index');
            Route::get('transactions/create', [PosTransactionController::class, 'create'])->name('transactions.create');
            Route::post('transactions', [PosTransactionController::class, 'store'])->name('transactions.store');
            Route::get('transactions/{transaction}', [PosTransactionController::class, 'show'])->name('transactions.show');
            Route::delete('transactions/{transaction}', [PosTransactionController::class, 'destroy'])->name('transactions.destroy');
            Route::post('transactions/{transaction}/void', [PosTransactionController::class, 'void'])->name('transactions.void');
            Route::post('transactions/{transaction}/refund', [PosTransactionController::class, 'refund'])->name('transactions.refund');

            // Cash Drawers
            Route::get('cash-drawers', [CashDrawerController::class, 'index'])->name('cash-drawers.index');
            Route::get('cash-drawers/create', [CashDrawerController::class, 'create'])->name('cash-drawers.create');
            Route::post('cash-drawers', [CashDrawerController::class, 'store'])->name('cash-drawers.store');
            Route::get('cash-drawers/{cashDrawer}', [CashDrawerController::class, 'show'])->name('cash-drawers.show');
            Route::get('cash-drawers/{cashDrawer}/edit', [CashDrawerController::class, 'edit'])->name('cash-drawers.edit');
            Route::put('cash-drawers/{cashDrawer}', [CashDrawerController::class, 'update'])->name('cash-drawers.update');
            Route::delete('cash-drawers/{cashDrawer}', [CashDrawerController::class, 'destroy'])->name('cash-drawers.destroy');
            Route::patch('cash-drawers/{cashDrawer}/toggle-status', [CashDrawerController::class, 'toggleStatus'])->name('cash-drawers.toggle-status');
            Route::get('cash-drawers/{cashDrawer}/count', [CashDrawerController::class, 'countForm'])->name('cash-drawers.count');
            Route::post('cash-drawers/{cashDrawer}/count', [CashDrawerController::class, 'count'])->name('cash-drawers.count.submit');
        });
    });
});

Route::middleware(['auth:admin', 'admin', 'impersonating'])->prefix('admin')->group(function () {
    Route::post('/stop-impersonating', [CustomerController::class, 'stopImpersonating'])
        ->name('admin.customers.stop-impersonating');
});
