<?php

use App\Providers\ApiManagementServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\ErpServiceProvider;
use App\Providers\ModuleServiceProvider;

return [
    ModuleServiceProvider::class,
    AppServiceProvider::class,
    ApiManagementServiceProvider::class,
    ErpServiceProvider::class,
];
