<?php

/*
|--------------------------------------------------------------------------
| Cashier Paddle Configuration
|--------------------------------------------------------------------------
|
| This file defines Paddle Billing credentials and subscription settings.
| All values are read from .env — never hardcode Paddle keys here.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Paddle Seller ID
    |--------------------------------------------------------------------------
    */
    'seller_id' => env('PADDLE_SELLER_ID'),

    /*
    |--------------------------------------------------------------------------
    | Paddle API Key
    |--------------------------------------------------------------------------
    |
    | Server-side API key for Paddle Billing API calls.
    |
    */
    'api_key' => env('PADDLE_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Paddle Client-Side Token
    |--------------------------------------------------------------------------
    |
    | Used in Paddle.js for overlay checkout on the frontend.
    |
    */
    'client_side_token' => env('PADDLE_CLIENT_SIDE_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Paddle Retain Key
    |--------------------------------------------------------------------------
    |
    | Optional: Paddle Retain (formerly ProfitWell) API key.
    |
    */
    'retain_key' => env('PADDLE_RETAIN_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Paddle Webhook Secret
    |--------------------------------------------------------------------------
    |
    | Used to verify incoming webhook signatures from Paddle.
    |
    */
    'webhook_secret' => env('PADDLE_WEBHOOK_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Paddle Sandbox Mode
    |--------------------------------------------------------------------------
    |
    | Set to true to use Paddle's sandbox environment for testing.
    |
    */
    'sandbox' => (bool) env('PADDLE_SANDBOX', true),

    /*
    |--------------------------------------------------------------------------
    | Currency Locale
    |--------------------------------------------------------------------------
    */
    'currency_locale' => env('CASHIER_CURRENCY_LOCALE', 'en'),

];
