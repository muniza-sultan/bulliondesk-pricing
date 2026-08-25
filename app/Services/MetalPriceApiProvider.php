<?php

namespace App\Services;

use App\Contracts\PriceSourceInterface;
use App\Models\Metal;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Real market data, via MetalpriceAPI (https://metalpriceapi.com). Selected
 * with PRICING_DRIVER=live in .env — requires METALPRICEAPI_KEY to be set
 * (see config/services.php), obtained from a free MetalpriceAPI account.
 *
 * The free tier allows only 100 requests/month, so a single successful
 * fetch is cached for config('pricing.live.cache_minutes') and reused for
 * every metal/every call within that window — this driver demonstrates a
 * real external integration exists behind the same interface as the other
 * two drivers, not a high-frequency feed (use "simulator" for that).
 */
class MetalPriceApiProvider implements PriceSourceInterface
{
    public function next(string $code, float $currentPrice): float
    {
        // $currentPrice is unused: unlike the simulator, this driver
        // returns a real quote rather than modeling movement from a
        // previous value — but it's part of PriceSourceInterface's
        // contract so every driver is interchangeable.
        return $this->rates()[$code] ?? $currentPrice;
    }

    public function seedPrice(Metal $metal): float
    {
        return $this->rates()[$metal->code] ?? 10.0;
    }

    /**
     * @return array<string, float> metal code => price in the configured base currency
     */
    private function rates(): array
    {
        $minutes = (int) config('pricing.live.cache_minutes', 720);

        return Cache::remember('pricing:live-rates', now()->addMinutes($minutes), fn () => $this->fetch());
    }

    /**
     * @return array<string, float>
     */
    private function fetch(): array
    {
        $apiKey = config('services.metalpriceapi.key');

        if (empty($apiKey)) {
            throw new RuntimeException(
                'PRICING_DRIVER=live requires METALPRICEAPI_KEY to be set in .env — sign up for a free key at https://metalpriceapi.com.'
            );
        }

        $base = config('pricing.live.base_currency', 'EUR');
        $symbols = config('pricing.live.symbols', ['XAU', 'XAG', 'XPT', 'XPD']);

        $response = Http::timeout(5)->get(config('services.metalpriceapi.url'), [
            'api_key' => $apiKey,
            'base' => $base,
            'currencies' => implode(',', $symbols),
        ]);

        if (! $response->successful() || ! $response->json('success')) {
            Log::warning('MetalpriceAPI request failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('MetalpriceAPI request failed: '.$response->body());
        }

        $rawRates = $response->json('rates', []);
        $rates = [];

        foreach ($symbols as $symbol) {
            // MetalpriceAPI keys its response as "{BASE}{SYMBOL}" (e.g.
            // "EURXAU") — that value is already the price per unit in the
            // base currency, which is exactly what this driver returns.
            $key = $base.$symbol;

            if (isset($rawRates[$key])) {
                $rates[$symbol] = round((float) $rawRates[$key], 4);
            }
        }

        return $rates;
    }
}
