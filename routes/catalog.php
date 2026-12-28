<?php

use App\Modules\Catalog\Http\Controllers\Admin\AttributeController;
use App\Modules\Catalog\Http\Controllers\Admin\BannerController;
use App\Modules\Catalog\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Modules\Catalog\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\FlashSaleController as AdminFlashSaleController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Modules\Catalog\Http\Controllers\Admin\TagController;
use App\Modules\Catalog\Http\Controllers\Admin\TrustBenefitController;
use App\Modules\Catalog\Http\Controllers\Ajax\ProductController as AjaxProductController;
use App\Modules\Catalog\Http\Controllers\Store\BrandController;
use App\Modules\Catalog\Http\Controllers\Store\CategoryController;
use App\Modules\Catalog\Http\Controllers\Store\FlashSaleController;
use Illuminate\Support\Facades\Route;

/*
 |--------------------------------------------------------------------------
 | Catalog Module Routes
 |--------------------------------------------------------------------------
 |
 | Registered by CatalogModuleServiceProvider::boot(). Storefront routes are
 | declared before the generic /{page} catch-all in routes/web.php so catalog
 | slugs are never shadowed by a CMS page slug.
 |
 */

Route::middleware('web')->group(function () {
    // Storefront catalog routes
    Route::get('/category/{category}', [CategoryController::class, 'show'])->name('category.show');
    Route::get('/brand/{brand}', [BrandController::class, 'show'])->name('brand.show');
    Route::get('/flash-sales', [FlashSaleController::class, 'index'])->name('flash-sales.index');
    Route::get('/flash-sales/{flashSale}', [FlashSaleController::class, 'show'])->name('flash-sales.show');

    Route::middleware(['auth:admin', 'admin'])->prefix('admin')->group(function () {
        // Products
        Route::resource('products', AdminProductController::class)->names([
            'index' => 'admin.products.index',
            'create' => 'admin.products.create',
            'store' => 'admin.products.store',
            'edit' => 'admin.products.edit',
            'update' => 'admin.products.update',
            'destroy' => 'admin.products.destroy',
        ])->except('show');
        Route::patch('/products/{product}/toggle-status', [AdminProductController::class, 'toggleStatus'])->name('admin.products.toggleStatus');
        Route::patch('/products/{product}/toggle-featured', [AdminProductController::class, 'toggleFeatured'])->name('admin.products.toggleFeatured');
        Route::get('/products/{product}/images', [AdminProductController::class, 'manageImages'])->name('admin.products.images');
        Route::post('/products/{product}/images', [AdminProductController::class, 'storeImages'])->name('admin.products.images.store');
        Route::delete('/products/{product}/images/bulk-delete', [AdminProductController::class, 'bulkDeleteImages'])->name('admin.products.images.bulk-delete');
        Route::delete('/products/{product}/images/{image}', [AdminProductController::class, 'deleteImage'])->name('admin.products.images.destroy');
        Route::post('/products/{product}/images/reorder', [AdminProductController::class, 'reorderImages'])->name('admin.products.images.reorder');
        Route::post('/products/{product}/images/{image}/primary', [AdminProductController::class, 'setPrimaryImage'])->name('admin.products.images.primary');
        Route::patch('/products/{product}/images/{image}/toggle-public', [AdminProductController::class, 'toggleImagePublic'])->name('admin.products.images.toggle-public');
        Route::post('/products/{product}/images/{image}/crop', [AdminProductController::class, 'updateImageCrop'])->name('admin.products.images.crop');
        Route::post('/products/{product}/images/{image}/rotate', [AdminProductController::class, 'rotateImage'])->name('admin.products.images.rotate');
        Route::get('/products/variants', [AdminProductController::class, 'variants'])->name('admin.products.variants');

        // Categories
        Route::resource('categories', AdminCategoryController::class)->names([
            'index' => 'admin.categories.index',
            'create' => 'admin.categories.create',
            'store' => 'admin.categories.store',
            'edit' => 'admin.categories.edit',
            'update' => 'admin.categories.update',
            'destroy' => 'admin.categories.destroy',
        ])->except('show');
        Route::patch('/categories/{category}/toggle-status', [AdminCategoryController::class, 'toggleStatus'])->name('admin.categories.toggleStatus');

        // Brands
        Route::resource('brands', AdminBrandController::class)->names([
            'index' => 'admin.brands.index',
            'create' => 'admin.brands.create',
            'store' => 'admin.brands.store',
            'edit' => 'admin.brands.edit',
            'update' => 'admin.brands.update',
            'destroy' => 'admin.brands.destroy',
        ])->except('show');
        Route::patch('/brands/{brand}/toggle-status', [AdminBrandController::class, 'toggleStatus'])->name('admin.brands.toggleStatus');
        Route::patch('/brands/{brand}/toggle-home', [AdminBrandController::class, 'toggleHome'])->name('admin.brands.toggleHome');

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

        // Flash Sales
        Route::resource('flash-sales', AdminFlashSaleController::class)->names([
            'index' => 'admin.flash-sales.index',
            'create' => 'admin.flash-sales.create',
            'store' => 'admin.flash-sales.store',
            'edit' => 'admin.flash-sales.edit',
            'update' => 'admin.flash-sales.update',
            'destroy' => 'admin.flash-sales.destroy',
        ])->except('show')->parameters(['flash-sales' => 'flashSale']);
        Route::patch('/flash-sales/{flashSale}/toggle-status', [AdminFlashSaleController::class, 'toggleStatus'])->name('admin.flash-sales.toggleStatus');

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
    });

    Route::middleware('throttle:60,1')->prefix('ajax')->group(function () {
        // Product Routes
        Route::get('/products/search', [AjaxProductController::class, 'search'])->name('ajax.products.search');
        Route::get('/products/filter', [AjaxProductController::class, 'filter'])->name('ajax.products.filter');
        Route::get('/products/variants', [AjaxProductController::class, 'variants'])->name('ajax.products.variants');
    });
});
