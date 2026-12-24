<?php

namespace App\Modules\Payments\Providers;

use App\Modules\Payments\Contracts\CircuitBreakerInterface;
use App\Modules\Payments\Contracts\RefundServiceInterface;
use App\Modules\Payments\Contracts\TaxServiceInterface;
use App\Modules\Payments\Services\CircuitBreaker;
use App\Modules\Payments\Services\RefundService;
use App\Modules\Payments\Services\TaxService;
use Illuminate\Support\ServiceProvider;

class PaymentsModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CircuitBreakerInterface::class, CircuitBreaker::class);
        $this->app->bind(RefundServiceInterface::class, RefundService::class);
        $this->app->bind(TaxServiceInterface::class, TaxService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/payments.php'));
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'payments');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/payments.php', 'payments');
    }
}
