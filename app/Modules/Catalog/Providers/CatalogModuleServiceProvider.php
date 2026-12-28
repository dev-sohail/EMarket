<?php

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Contracts\AttributeServiceInterface;
use App\Modules\Catalog\Contracts\BannerPresentationServiceInterface;
use App\Modules\Catalog\Contracts\BrandServiceInterface;
use App\Modules\Catalog\Contracts\CategoryServiceInterface;
use App\Modules\Catalog\Contracts\ProductServiceInterface;
use App\Modules\Catalog\Services\AttributeService;
use App\Modules\Catalog\Services\BannerPresentationService;
use App\Modules\Catalog\Services\BrandService;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Catalog\Services\ProductService;
use Illuminate\Support\ServiceProvider;

class CatalogModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductServiceInterface::class, ProductService::class);
        $this->app->bind(CategoryServiceInterface::class, CategoryService::class);
        $this->app->bind(BrandServiceInterface::class, BrandService::class);
        $this->app->bind(AttributeServiceInterface::class, AttributeService::class);
        $this->app->bind(BannerPresentationServiceInterface::class, BannerPresentationService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/catalog.php'));
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'catalog');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/catalog.php', 'catalog');
    }
}
