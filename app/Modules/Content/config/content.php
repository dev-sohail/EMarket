<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Module
    |--------------------------------------------------------------------------
    |
    | Shared configuration for the Content domain: Media Center, blog posts,
    | pages, FAQs, popups, reviews and enquiries. Consumed through
    | config('content.*') so other modules do not hard-code Content defaults.
    |
    */

    'name' => 'Content',

    'media' => [
        'categories' => ['image', 'video', 'document', 'other'],
        'root' => 'media',
    ],

    'routes' => [
        'admin_prefix' => 'admin',
        'ajax_prefix' => 'ajax',
    ],
];
