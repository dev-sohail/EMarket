<?php

namespace App\Modules\System\Providers;

use App\Modules\System\Services\AnalyticsService;
use App\Modules\System\Services\Api\AdminOrdersService;
use App\Modules\System\Services\Api\ApiEndpointTester;
use App\Modules\System\Services\Api\ApiRouteRegistrar;
use App\Modules\System\Services\Api\ReflectedCatalogService;
use App\Modules\System\Services\Api\StoreCatalogService;
use App\Modules\System\Services\Audit\ApiManagementAuditor;
use App\Modules\System\Services\Audit\AuditService;
use App\Modules\System\Services\MarketingService;
use App\Modules\System\Services\NotificationService;
use App\Modules\System\Services\PricingService;
use App\Modules\System\Services\ReportService;
use Illuminate\Support\ServiceProvider;

class SystemModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AnalyticsService::class);
        $this->app->singleton(AdminOrdersService::class);
        $this->app->singleton(ApiEndpointTester::class);
        $this->app->singleton(ApiRouteRegistrar::class);
        $this->app->singleton(ReflectedCatalogService::class);
        $this->app->singleton(StoreCatalogService::class);
        $this->app->singleton(ApiManagementAuditor::class);
        $this->app->singleton(AuditService::class);
        $this->app->singleton(MarketingService::class);
        $this->app->singleton(NotificationService::class);
        $this->app->singleton(PricingService::class);
        $this->app->singleton(ReportService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/system.php'));
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'system');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/system.php', 'system');
    }
}
