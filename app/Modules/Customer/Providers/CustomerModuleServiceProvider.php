<?php

namespace App\Modules\Customer\Providers;

use App\Modules\Customer\Contracts\AffiliateServiceInterface;
use App\Modules\Customer\Services\AffiliateService;
use Illuminate\Support\ServiceProvider;

class CustomerModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AffiliateServiceInterface::class, AffiliateService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/customer.php'));
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'customer');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/customer.php', 'customer');
    }
}
