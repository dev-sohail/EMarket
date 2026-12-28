<?php

use App\Modules\System\Http\Controllers\Admin\AnalyticsController;
use App\Modules\System\Http\Controllers\Admin\ApiManagement\ApiDefinitionController;
use App\Modules\System\Http\Controllers\Admin\ApiManagement\ApiDefinitionReflectorController;
use App\Modules\System\Http\Controllers\Admin\ApiManagement\ApiEndpointController;
use App\Modules\System\Http\Controllers\Admin\DataExportController;
use App\Modules\System\Http\Controllers\Admin\ImportExportController;
use App\Modules\System\Http\Controllers\Admin\ReportController;
use Illuminate\Support\Facades\Route;

/*
 |--------------------------------------------------------------------------
 | System Module Routes
 |--------------------------------------------------------------------------
 |
 | Registered by SystemModuleServiceProvider::boot(). Admin analytics,
 | reports, data import/export, and API management routes.
 |
 */

Route::middleware(['web', 'auth:admin', 'admin'])->prefix('admin')->group(function () {
    // Data Export (strict, audited)
    Route::get('/data-export', [DataExportController::class, 'index'])->name('admin.data-export.index');
    Route::post('/data-export', [DataExportController::class, 'export'])->name('admin.data-export.export')->middleware('throttle:3,60');

    // Import & Export
    Route::get('/import-export', [ImportExportController::class, 'index'])->name('admin.import-export.index');
    Route::get('/import-export/export/{model}', [ImportExportController::class, 'export'])->name('admin.import-export.export');
    Route::get('/import-export/sample/{model}', [ImportExportController::class, 'downloadSample'])->name('admin.import-export.sample');
    Route::post('/import-export/import/{model}', [ImportExportController::class, 'import'])->name('admin.import-export.import');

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
});
