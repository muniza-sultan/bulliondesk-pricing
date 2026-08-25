<?php

namespace Tests\Unit;

use App\Models\Metal;
use App\Services\StaticPriceProvider;
use Tests\TestCase;

/**
 * Uses Laravel's TestCase (not a bare PHPUnit one, unlike PriceSimulatorTest)
 * because StaticPriceProvider reads prices via the config() helper, which
 * needs the application container booted.
 */
class StaticPriceProviderTest extends TestCase
{
    private StaticPriceProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = new StaticPriceProvider();

        config()->set('pricing.static_prices', [
            'XAU' => 65.00,
            'XAG' => 0.85,
        ]);
    }

    public function test_next_returns_the_configured_static_price_regardless_of_current_price(): void
    {
        $this->assertSame(65.00, $this->provider->next('XAU', 999.0));
        $this->assertSame(65.00, $this->provider->next('XAU', 1.0));
    }

    public function test_next_is_stable_across_repeated_calls_unlike_a_random_walk(): void
    {
        $first = $this->provider->next('XAG', 0.85);
        $second = $this->provider->next('XAG', $first);

        $this->assertSame($first, $second);
    }

    public function test_seed_price_matches_the_configured_static_price(): void
    {
        $metal = new Metal(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram']);

        $this->assertSame(65.00, $this->provider->seedPrice($metal));
    }

    public function test_an_unconfigured_metal_code_falls_back_to_a_default(): void
    {
        $this->assertSame(10.0, $this->provider->next('ZZZ', 0.0));
    }
}
