<?php

use App\Modules\Customer\Http\Controllers\Admin\AffiliateController as AdminAffiliateController;
use App\Modules\Customer\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Modules\Customer\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Modules\Customer\Http\Controllers\Admin\RoleController;
use App\Modules\Customer\Http\Controllers\Admin\UserController;
use App\Modules\Customer\Http\Controllers\Ajax\WishlistController as AjaxWishlistController;
use App\Modules\Customer\Http\Controllers\Store\AddressController;
use App\Modules\Customer\Http\Controllers\Store\AffiliateController as CustomerAffiliateController;
use App\Modules\Customer\Http\Controllers\Store\AffiliateLandingController;
use App\Modules\Customer\Http\Controllers\Store\Auth\ForgotPasswordController;
use App\Modules\Customer\Http\Controllers\Store\Auth\LoginController;
use App\Modules\Customer\Http\Controllers\Store\Auth\RegisterController;
use App\Modules\Customer\Http\Controllers\Store\Auth\VerificationController;
use App\Modules\Customer\Http\Controllers\Store\DashboardController;
use App\Modules\Customer\Http\Controllers\Store\OrderController;
use App\Modules\Customer\Http\Controllers\Store\ProfileController;
use App\Modules\Customer\Http\Controllers\Store\ReferralController;
use App\Modules\Customer\Http\Controllers\Store\ReturnController;
use App\Modules\Customer\Http\Controllers\Store\ReviewController;
use App\Modules\Customer\Http\Controllers\Store\WishlistController;
use Illuminate\Support\Facades\Route;

/*
 |--------------------------------------------------------------------------
 | Customer Module Routes
 |--------------------------------------------------------------------------
 |
 | Registered by CustomerModuleServiceProvider::boot(). Covers authentication,
 | customer accounts, roles and permissions, wishlists and the affiliate
 | programme (admin, storefront, customer dashboard and AJAX surfaces).
 |
 */

Route::middleware('web')->group(function () {
    // Order Tracking (Guest Allowed)
    Route::middleware(['throttle:10,1'])->group(function () {
        Route::get('/order/track', [OrderController::class, 'trackForm'])->name('order.track');
        Route::post('/order/track', [OrderController::class, 'track'])->name('order.track.result');
    });

    // Affiliate referral capture
    Route::get('/ref/{code}', [ReferralController::class, 'go'])->name('referral.go');

    // Affiliate program landing page (gated by affiliate_enabled() in the controller)
    Route::get('/affiliate', [AffiliateLandingController::class, 'landing'])->name('affiliate');

    // Auth Routes (Customer)
    // The write endpoints are throttled at the same rate as the admin login
    // (throttle:5,1) so the customer login is no longer the weakest-credentialed
    // entry point in the app.
    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/email/verify', [VerificationController::class, 'show'])->middleware('auth')->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [RegisterController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/resend', [VerificationController::class, 'resend'])->middleware(['auth', 'throttle:6,1'])->name('verification.resend');
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/password/forgot', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/password/reset/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [ForgotPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');

    // Customer Dashboard Routes (Auth Required)
    Route::middleware(['auth'])->prefix('customer')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('customer.dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('customer.profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('customer.profile.update');
        Route::get('/addresses', [AddressController::class, 'index'])->name('customer.addresses');
        Route::get('/addresses/create', [AddressController::class, 'create'])->name('customer.addresses.create');
        Route::post('/addresses', [AddressController::class, 'store'])->name('customer.addresses.store');
        Route::get('/addresses/{address}/edit', [AddressController::class, 'edit'])->name('customer.addresses.edit');
        Route::put('/addresses/{address}', [AddressController::class, 'update'])->name('customer.addresses.update');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('customer.addresses.destroy');
        Route::post('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('customer.addresses.default');

        Route::middleware('customer.has_address')->group(function () {
            Route::get('/orders', [OrderController::class, 'index'])->name('customer.orders');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('customer.orders.show');
            Route::get('/returns', [ReturnController::class, 'index'])->name('customer.returns');
            Route::get('/returns/create/{order}', [ReturnController::class, 'create'])->name('customer.returns.create');
            Route::post('/returns', [ReturnController::class, 'store'])->name('customer.returns.store');
            Route::get('/returns/{return}', [ReturnController::class, 'show'])->name('customer.returns.show');
        });

        Route::get('/wishlist', [WishlistController::class, 'index'])->name('customer.wishlist');
        Route::post('/wishlist/{product}/toggle', [WishlistController::class, 'toggle'])->name('customer.wishlist.toggle');
        Route::get('/reviews', [ReviewController::class, 'index'])->name('customer.reviews');
        Route::get('/reviews/create/{product}', [ReviewController::class, 'create'])->name('customer.reviews.create');
        Route::post('/reviews', [ReviewController::class, 'store'])->name('customer.reviews.store');
        Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])->name('customer.reviews.edit');
        Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('customer.reviews.update');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('customer.reviews.destroy');
        Route::get('/affiliate', [CustomerAffiliateController::class, 'index'])->name('customer.affiliate');
        Route::post('/affiliate/apply', [CustomerAffiliateController::class, 'apply'])->name('customer.affiliate.apply');
    });

    Route::middleware(['guest:admin'])->prefix('admin')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'showForm'])->name('admin.login');
        Route::post('/login', [AdminLoginController::class, 'login'])->name('admin.login.store')->middleware('throttle:5,1');
    });

    Route::middleware(['auth:admin', 'admin'])->prefix('admin')->group(function () {
        Route::post('/logout', [AdminLoginController::class, 'logout'])->name('admin.logout');
        Route::get('/delete-approval', [AdminCustomerController::class, 'deleteApproval'])->name('admin.delete-approval');
        Route::post('/delete-approval/{id}/force-delete', [AdminCustomerController::class, 'forceDelete'])->name('admin.force-delete');

        // Customers
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('admin.customers.index');
        Route::get('/customers/create', [AdminCustomerController::class, 'create'])->name('admin.customers.create');
        Route::post('/customers', [AdminCustomerController::class, 'store'])->name('admin.customers.store');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('admin.customers.show');
        Route::get('/customers/{customer}/edit', [AdminCustomerController::class, 'edit'])->name('admin.customers.edit');
        Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])->name('admin.customers.update');
        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroy'])->name('admin.customers.destroy');
        Route::put('/customers/{customer}/status', [AdminCustomerController::class, 'toggleStatus'])->name('admin.customers.status');
        Route::post('/customers/{customer}/user-account', [AdminCustomerController::class, 'createUserAccount'])->name('admin.customers.user-account');
        Route::post('/customers/{customer}/impersonate', [AdminCustomerController::class, 'impersonate'])->name('admin.customers.impersonate');

        // Affiliate
        Route::get('/affiliate', [AdminAffiliateController::class, 'index'])->name('admin.affiliate.index');
        Route::put('/affiliate/settings', [AdminAffiliateController::class, 'updateSettings'])->name('admin.affiliate.settings');
        Route::post('/affiliate', [AdminAffiliateController::class, 'store'])->name('admin.affiliate.store');
        Route::put('/affiliate/{affiliate}', [AdminAffiliateController::class, 'update'])->name('admin.affiliate.update');
        Route::delete('/affiliate/{affiliate}', [AdminAffiliateController::class, 'destroy'])->name('admin.affiliate.destroy');
        Route::post('/affiliate/commissions/{commission}/approve', [AdminAffiliateController::class, 'approveCommission'])->name('admin.affiliate.commissions.approve');
        Route::post('/affiliate/commissions/{commission}/reject', [AdminAffiliateController::class, 'rejectCommission'])->name('admin.affiliate.commissions.reject');
        Route::post('/affiliate/commissions/{commission}/mark-paid', [AdminAffiliateController::class, 'markCommissionPaid'])->name('admin.affiliate.commissions.markPaid');
        Route::post('/affiliate/commissions/approve-all', [AdminAffiliateController::class, 'bulkApproveCommissions'])->name('admin.affiliate.commissions.approveAll');
        Route::post('/affiliate/commissions/pay-approved', [AdminAffiliateController::class, 'bulkPayApprovedCommissions'])->name('admin.affiliate.commissions.payApproved');
        Route::get('/affiliate/commissions/export', [AdminAffiliateController::class, 'exportCommissions'])->name('admin.affiliate.commissions.export');
        Route::get('/affiliate/export', [AdminAffiliateController::class, 'exportAffiliates'])->name('admin.affiliate.export');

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
    });

    Route::middleware('throttle:60,1')->prefix('ajax')->group(function () {
        // Wishlist Routes
        Route::post('/wishlist/toggle', [AjaxWishlistController::class, 'toggle'])->name('ajax.wishlist.toggle');
    });
});

Route::middleware(['web', 'auth:admin', 'admin', 'impersonating'])->prefix('admin')->group(function () {
    Route::post('/stop-impersonating', [AdminCustomerController::class, 'stopImpersonating'])
        ->name('admin.customers.stop-impersonating');
});
