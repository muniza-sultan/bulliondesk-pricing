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
    | Supported:
    |   - "simulator" (default) — mean-reverting random walk. Good for a
    |     continuously-running demo feed with no external dependency.
    |   - "static" — fixed prices from static_prices below. Good for tests
    |     or an offline/deterministic demo.
    |   - "live" — a real quote from MetalpriceAPI (see the "live" section
    |     below). Requires METALPRICEAPI_KEY in .env.
    |
    */

    'driver' => env('PRICING_DRIVER', 'simulator'),

    'drivers' => [
        'simulator' => \App\Services\PriceSimulator::class,
        'static' => \App\Services\StaticPriceProvider::class,
        'live' => \App\Services\MetalPriceApiProvider::class,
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

    /*
    |--------------------------------------------------------------------------
    | Live Driver
    |--------------------------------------------------------------------------
    |
    | Credentials for MetalpriceAPI live in config/services.php (the usual
    | place for third-party API keys) — this section is behavior, not
    | secrets. The free MetalpriceAPI tier allows only 100 requests/month,
    | so a fetched quote is cached for cache_minutes and reused by every
    | metal/every call within that window, rather than calling out on every
    | tick. cache_minutes defaults to 12 hours (~60 calls/month worst case,
    | comfortably under the limit even if this driver runs continuously).
    |
    */

    'live' => [
        'base_currency' => env('PRICING_LIVE_BASE_CURRENCY', 'EUR'),
        'symbols' => ['XAU', 'XAG', 'XPT', 'XPD'],
        'cache_minutes' => (int) env('PRICING_LIVE_CACHE_MINUTES', 720),
    ],

];
