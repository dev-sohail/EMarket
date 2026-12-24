<?php

namespace App\Modules\Commerce\Providers;

use App\Modules\Commerce\Contracts\CartServiceInterface;
use App\Modules\Commerce\Contracts\CheckoutServiceInterface;
use App\Modules\Commerce\Contracts\CouponServiceInterface;
use App\Modules\Commerce\Contracts\InvoiceServiceInterface;
use App\Modules\Commerce\Contracts\OrderServiceInterface;
use App\Modules\Commerce\Contracts\ReturnServiceInterface;
use App\Modules\Commerce\Contracts\ShippingServiceInterface;
use App\Modules\Commerce\Services\CartService;
use App\Modules\Commerce\Services\CheckoutService;
use App\Modules\Commerce\Services\CouponService;
use App\Modules\Commerce\Services\InvoiceService;
use App\Modules\Commerce\Services\OrderService;
use App\Modules\Commerce\Services\ReturnService;
use App\Modules\Commerce\Services\ShippingService;
use Illuminate\Support\ServiceProvider;

class CommerceModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CartServiceInterface::class, CartService::class);
        $this->app->bind(CheckoutServiceInterface::class, CheckoutService::class);
        $this->app->bind(CouponServiceInterface::class, CouponService::class);
        $this->app->bind(InvoiceServiceInterface::class, InvoiceService::class);
        $this->app->bind(OrderServiceInterface::class, OrderService::class);
        $this->app->bind(ReturnServiceInterface::class, ReturnService::class);
        $this->app->bind(ShippingServiceInterface::class, ShippingService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/commerce.php'));
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'commerce');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/commerce.php', 'commerce');
    }
}
