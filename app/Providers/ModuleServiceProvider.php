<?php

namespace App\Providers;

use App\Modules\Catalog\Providers\CatalogModuleServiceProvider;
use App\Modules\Commerce\Providers\CommerceModuleServiceProvider;
use App\Modules\Payments\Providers\PaymentsModuleServiceProvider;
use App\Modules\System\Providers\SystemModuleServiceProvider;
use App\Modules\Content\Providers\ContentModuleServiceProvider;
use App\Modules\Customer\Providers\CustomerModuleServiceProvider;
use App\Modules\Erp\Providers\ErpModuleServiceProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Single registration point for domain modules, extracted in plan order:
 * Content -> Customer -> Catalog -> Erp -> Commerce -> Payments -> System.
 *
 * Registered before AppServiceProvider so module boot() loads routes,
 * migrations, views and config before global composers are attached.
 */
class ModuleServiceProvider extends ServiceProvider
{
    /** @var list<class-string<ServiceProvider>> */
    protected array $modules = [
        ContentModuleServiceProvider::class,
        CustomerModuleServiceProvider::class,
        CatalogModuleServiceProvider::class,
        ErpModuleServiceProvider::class,
        CommerceModuleServiceProvider::class,
        PaymentsModuleServiceProvider::class,
        SystemModuleServiceProvider::class,
    ];

    public function register(): void
    {
        foreach ($this->modules as $provider) {
            $this->app->register($provider);
        }
    }
}
