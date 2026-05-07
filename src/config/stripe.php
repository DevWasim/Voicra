<?php

return [
    'key' => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    'remembrance_monthly_price_id' => env('STRIPE_REMEMBRANCE_MONTHLY_PRICE_ID'),
    'remembrance_annual_price_id' => env('STRIPE_REMEMBRANCE_ANNUAL_PRICE_ID'),
    'eternal_monthly_price_id' => env('STRIPE_ETERNAL_MONTHLY_PRICE_ID'),
    'eternal_annual_price_id' => env('STRIPE_ETERNAL_ANNUAL_PRICE_ID'),
    'webhook_max_retry' => 3,
    'webhook_timeout' => 30,
];
