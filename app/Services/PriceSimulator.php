<?php

namespace App\Services;

use App\Contracts\PriceSourceInterface;
use App\Models\Metal;

/**
 * Generates a plausible next price for a metal via a mean-reverting random walk.
 * This stands in for a real market-data feed (e.g. an exchange API) so the
 * rest of the system (ticks, broadcasting, order execution) can be built and
 * demoed without depending on an external, rate-limited, or paid data source.
 *
 * The default driver (PRICING_DRIVER=simulator) — see PriceSourceInterface
 * for how a different driver is swapped in instead.
 */
class PriceSimulator implements PriceSourceInterface
{
    private const BASE_PRICES = [
        'XAU' => 65.00,
        'XAG' => 0.85,
        'XPT' => 31.00,
        'XPD' => 33.00,
    ];

    private const VOLATILITY = [
        'XAU' => 0.0015,
        'XAG' => 0.003,
        'XPT' => 0.0025,
        'XPD' => 0.0035,
    ];

    public function basePriceFor(string $code): float
    {
        return self::BASE_PRICES[$code] ?? 10.0;
    }

    public function next(string $code, float $currentPrice): float
    {
        $base = $this->basePriceFor($code);
        $volatility = self::VOLATILITY[$code] ?? 0.002;

        $shock = (mt_rand(-1000, 1000) / 1000) * $volatility * $currentPrice;
        $meanReversion = ($base - $currentPrice) * 0.01;

        return round(max(0.01, $currentPrice + $shock + $meanReversion), 4);
    }

    public function seedPrice(Metal $metal): float
    {
        return $this->basePriceFor($metal->code);
    }
}
