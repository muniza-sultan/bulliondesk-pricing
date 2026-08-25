<?php

namespace App\Providers;

use App\Contracts\PriceSourceInterface;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Binds PriceSourceInterface to whichever driver config/pricing.php's
 * "driver" key names, so the rest of the app never depends on a concrete
 * price-generation strategy — only on the interface.
 */
class PricingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PriceSourceInterface::class, function ($app) {
            $driver = config('pricing.driver', 'simulator');
            $class = config("pricing.drivers.{$driver}");

            if (! $class) {
                throw new InvalidArgumentException("Unknown pricing driver [{$driver}]. Check PRICING_DRIVER in .env and config/pricing.php.");
            }

            return $app->make($class);
        });
    }
}
