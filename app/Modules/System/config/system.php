<?php

return [

    /*
    |--------------------------------------------------------------------------
    | System Module
    |--------------------------------------------------------------------------
    |
    | Shared configuration for the System domain: analytics, API management,
    * audit, marketing, notifications, pricing, reporting, shared utilities.
    |
    */

    'name' => 'System',

    'analytics' => [
        'enabled' => true,
        'track_page_views' => true,
    ],

    'pricing' => [
        'cache_ttl' => 3600,
    ],

    'notifications' => [
        'email_driver' => 'smtp',
    ],

];
