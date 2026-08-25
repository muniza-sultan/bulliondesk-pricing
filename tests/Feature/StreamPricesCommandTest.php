<?php

namespace Tests\Feature;

use App\Models\Metal;
use App\Models\PriceTick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class StreamPricesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_once_mode_creates_exactly_one_tick_per_metal_and_publishes_to_redis(): void
    {
        Metal::create(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999]);
        Metal::create(['code' => 'XAG', 'name' => 'Silver', 'unit' => 'gram', 'purity' => 999]);

        Redis::shouldReceive('publish')->times(4); // per-metal channel + combined channel, for each of 2 metals

        $this->artisan('prices:stream', ['--once' => true])
            ->assertExitCode(0);

        $this->assertSame(1, PriceTick::where('metal_id', Metal::where('code', 'XAU')->value('id'))->count());
        $this->assertSame(1, PriceTick::where('metal_id', Metal::where('code', 'XAG')->value('id'))->count());
    }

    public function test_it_fails_gracefully_when_no_metals_exist_yet(): void
    {
        $this->artisan('prices:stream', ['--once' => true])
            ->assertExitCode(1);

        $this->assertSame(0, PriceTick::count());
    }

    public function test_switching_to_the_static_driver_changes_behavior_with_no_code_change(): void
    {
        // Proves the pricing engine is genuinely swappable: flipping one
        // config value (what PRICING_DRIVER would set in .env) changes
        // StreamPrices' behavior without touching the command itself.
        config()->set('pricing.driver', 'static');
        config()->set('pricing.static_prices', ['XAU' => 65.00]);

        $metal = Metal::create(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999]);
        Redis::shouldReceive('publish')->times(2);
        $this->artisan('prices:stream', ['--once' => true])->assertExitCode(0);

        Redis::shouldReceive('publish')->times(2);
        $this->artisan('prices:stream', ['--once' => true])->assertExitCode(0);

        $ticks = PriceTick::where('metal_id', $metal->id)->orderBy('ticked_at')->pluck('price');

        // The random-walk simulator would almost never produce two
        // identical prices in a row; the static driver always does.
        $this->assertCount(2, $ticks);
        $this->assertEquals(65.00, (float) $ticks[0]);
        $this->assertEquals(65.00, (float) $ticks[1]);
        $this->assertSame('static', PriceTick::where('metal_id', $metal->id)->latest('ticked_at')->value('source'));
    }

    public function test_a_second_tick_walks_from_the_metals_existing_latest_price_not_the_base_price(): void
    {
        $metal = Metal::create(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999]);
        PriceTick::create([
            'metal_id' => $metal->id,
            'price' => 200.00, // far from XAU's ~65 base, so we can tell which one it walked from
            'currency' => 'EUR',
            'ticked_at' => now()->subMinute(), // clearly before the tick the command is about to create
        ]);

        Redis::shouldReceive('publish')->times(2);

        $this->artisan('prices:stream', ['--once' => true])->assertExitCode(0);

        $newest = PriceTick::where('metal_id', $metal->id)->latest('ticked_at')->first();

        // Started from ~200 with small volatility + mild mean reversion —
        // should still be close to 200, nowhere near the ~65 base price.
        $this->assertGreaterThan(150.0, (float) $newest->price);
    }
}
