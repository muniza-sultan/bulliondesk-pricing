<?php

namespace App\Contracts;

use App\Models\Metal;

/**
 * A source of metal prices — deliberately narrow, so any implementation
 * (a simulated random walk, a fixed/static table, a real market-data API)
 * can sit behind it interchangeably. Which one is active is chosen by the
 * `PRICING_DRIVER` config value, resolved in PricingServiceProvider — the
 * rest of the app (StreamPrices, tests, …) depends on this interface only,
 * never on a concrete driver.
 */
interface PriceSourceInterface
{
    /**
     * The next price for $code, given the previously known price. A driver
     * that models price movement itself (a random walk) uses $currentPrice
     * as its starting point; a driver that fetches a real live quote can
     * simply ignore it and return that quote.
     */
    public function next(string $code, float $currentPrice): float;

    /**
     * A starting price for a metal that has no price history yet.
     */
    public function seedPrice(Metal $metal): float;
}
