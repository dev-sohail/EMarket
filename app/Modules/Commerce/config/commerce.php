<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Commerce Module
    |--------------------------------------------------------------------------
    |
    | Shared configuration for the Commerce domain: carts, orders, invoices,
    | coupons, returns, shipping and checkout.
    |
    */

    'name' => 'Commerce',

    'returns' => [
        'enabled' => true,
        'auto_approve_days' => 7,
    ],

    'shipping' => [
        'free_shipping_threshold' => 0,
        'default_zone' => null,
    ],

];
