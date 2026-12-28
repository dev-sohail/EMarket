<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payments Module
    |--------------------------------------------------------------------------
    |
    | Shared configuration for the Payments domain: Stripe webhooks, payment
    | intents, refunds and tax calculation.
    |
    */

    'name' => 'Payments',

    'stripe' => [
        'currency' => 'usd',
        'webhook_tolerance' => 300,
    ],

];
