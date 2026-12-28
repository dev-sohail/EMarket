<?php

namespace App\Modules\Content\Providers;

use App\Modules\Content\Contracts\MediaLibraryServiceInterface;
use App\Modules\Content\Contracts\ReviewServiceInterface;
use App\Modules\Content\Services\MediaLibraryService;
use App\Modules\Content\Services\ReviewService;
use Illuminate\Support\ServiceProvider;

class ContentModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MediaLibraryServiceInterface::class, MediaLibraryService::class);
        $this->app->bind(ReviewServiceInterface::class, ReviewService::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/content.php'));
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'content');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../config/content.php', 'content');
    }
}
