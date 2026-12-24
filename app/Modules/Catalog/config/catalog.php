<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Catalog Module
    |--------------------------------------------------------------------------
    |
    | Shared configuration for the Catalog domain: products, categories,
    | brands, attributes, tags, flash sales, trust benefits and banner
    | presentation.
    |
    */

    'name' => 'Catalog',

    'defaults' => [
        'featured_limit' => 8,
        'top_selling_limit' => 5,
    ],

    'banner_layouts' => [
        'homepage' => 'split',
        'promotional' => 'overlay',
        'sale' => 'color',
        'footer' => 'split',
    ],
];
