<?php

namespace Tests\Feature;

use App\Contracts\PriceSourceInterface;
use App\Services\MetalPriceApiProvider;
use App\Services\PriceSimulator;
use App\Services\StaticPriceProvider;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Proves the pricing engine is actually swappable, not just structured as
 * if it were: resolving PriceSourceInterface picks whichever concrete
 * driver PRICING_DRIVER names, with no code change required to switch.
 */
class PricingServiceProviderTest extends TestCase
{
    public function test_the_simulator_driver_is_the_default(): void
    {
        $this->assertInstanceOf(PriceSimulator::class, app(PriceSourceInterface::class));
    }

    public function test_the_static_driver_is_resolved_when_configured(): void
    {
        config()->set('pricing.driver', 'static');

        $this->assertInstanceOf(StaticPriceProvider::class, app(PriceSourceInterface::class));
    }

    public function test_the_live_driver_is_resolved_when_configured(): void
    {
        config()->set('pricing.driver', 'live');

        $this->assertInstanceOf(MetalPriceApiProvider::class, app(PriceSourceInterface::class));
    }

    public function test_an_unknown_driver_throws_a_clear_error_instead_of_a_generic_container_failure(): void
    {
        config()->set('pricing.driver', 'nonexistent');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown pricing driver [nonexistent]');

        app(PriceSourceInterface::class);
    }
}
