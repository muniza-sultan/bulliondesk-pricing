<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pricing Driver
    |--------------------------------------------------------------------------
    |
    | Which App\Contracts\PriceSourceInterface implementation StreamPrices
    | (and anything else that needs a price) resolves to, via
    | PricingServiceProvider. Swap drivers by changing PRICING_DRIVER in
    | .env — no code change needed.
    |
    | Supported: "simulator" (mean-reverting random walk, the default —
    | good for a continuously-running demo feed) and "static" (fixed prices
    | from static_prices below — good for tests or an offline/deterministic
    | demo).
    |
    */

    'driver' => env('PRICING_DRIVER', 'simulator'),

    'drivers' => [
        'simulator' => \App\Services\PriceSimulator::class,
        'static' => \App\Services\StaticPriceProvider::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Static Prices
    |--------------------------------------------------------------------------
    |
    | Used only by the "static" driver. Deliberately mirrors PriceSimulator's
    | base prices so switching drivers doesn't cause a jarring price jump.
    |
    */

    'static_prices' => [
        'XAU' => 65.00,
        'XAG' => 0.85,
        'XPT' => 31.00,
        'XPD' => 33.00,
    ],

];
