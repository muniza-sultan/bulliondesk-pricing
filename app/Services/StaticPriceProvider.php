<?php

namespace App\Services;

use App\Contracts\PriceSourceInterface;
use App\Models\Metal;

/**
 * Fixed, non-moving prices read from config — no randomness, no external
 * calls. Useful for a predictable demo/offline mode, or anywhere a test
 * wants a deterministic price rather than the simulator's random walk.
 *
 * Selected via PRICING_DRIVER=static in .env — see PriceSourceInterface.
 */
class StaticPriceProvider implements PriceSourceInterface
{
    public function next(string $code, float $currentPrice): float
    {
        return $this->priceFor($code);
    }

    public function seedPrice(Metal $metal): float
    {
        return $this->priceFor($metal->code);
    }

    private function priceFor(string $code): float
    {
        return (float) (config("pricing.static_prices.{$code}") ?? 10.0);
    }
}
