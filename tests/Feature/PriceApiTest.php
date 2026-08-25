<?php

namespace Tests\Feature;

use App\Models\Metal;
use App\Models\PriceTick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_returns_the_most_recent_tick(): void
    {
        $metal = Metal::create(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999]);
        PriceTick::create(['metal_id' => $metal->id, 'price' => 60.00, 'currency' => 'EUR', 'ticked_at' => now()->subHour()]);
        PriceTick::create(['metal_id' => $metal->id, 'price' => 64.50, 'currency' => 'EUR', 'ticked_at' => now()]);

        $response = $this->getJson('/api/prices/XAU/latest');

        $response->assertOk();
        $this->assertEquals(64.50, $response->json('data.price'));
    }

    public function test_latest_is_case_insensitive_on_the_metal_code(): void
    {
        $metal = Metal::create(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999]);
        PriceTick::create(['metal_id' => $metal->id, 'price' => 64.50, 'currency' => 'EUR', 'ticked_at' => now()]);

        $this->getJson('/api/prices/xau/latest')->assertOk();
    }

    public function test_latest_returns_404_when_metal_has_no_price_ticks_yet(): void
    {
        Metal::create(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999]);

        $this->getJson('/api/prices/XAU/latest')->assertStatus(404);
    }

    public function test_latest_returns_404_for_an_unknown_metal_code(): void
    {
        $this->getJson('/api/prices/ZZZ/latest')->assertStatus(404);
    }

    public function test_history_returns_ticks_in_chronological_order_within_the_requested_window(): void
    {
        $metal = Metal::create(['code' => 'XAG', 'name' => 'Silver', 'unit' => 'gram', 'purity' => 999]);

        PriceTick::create(['metal_id' => $metal->id, 'price' => 0.80, 'currency' => 'EUR', 'ticked_at' => now()->subHours(3)]);
        PriceTick::create(['metal_id' => $metal->id, 'price' => 0.82, 'currency' => 'EUR', 'ticked_at' => now()->subHours(2)]);
        PriceTick::create(['metal_id' => $metal->id, 'price' => 0.84, 'currency' => 'EUR', 'ticked_at' => now()->subHours(1)]);
        // Outside the default 24h/requested window entirely:
        PriceTick::create(['metal_id' => $metal->id, 'price' => 0.70, 'currency' => 'EUR', 'ticked_at' => now()->subDays(10)]);

        $response = $this->getJson('/api/prices/XAG/history?hours=4');

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $this->assertEquals(
            [0.80, 0.82, 0.84],
            array_map(fn ($row) => $row['price'], $response->json('data'))
        );
    }

    public function test_history_hours_parameter_is_clamped_to_the_1_to_720_range(): void
    {
        $metal = Metal::create(['code' => 'XPT', 'name' => 'Platinum', 'unit' => 'gram', 'purity' => 999]);
        PriceTick::create(['metal_id' => $metal->id, 'price' => 31.0, 'currency' => 'EUR', 'ticked_at' => now()->subDays(60)]);

        // Requesting an absurd number of hours should clamp to 720 (30 days),
        // not silently return everything ever recorded.
        $response = $this->getJson('/api/prices/XPT/history?hours=999999');

        $response->assertOk();
        $response->assertJsonCount(0, 'data'); // the 60-day-old tick falls outside the 720h/30-day cap
    }

    public function test_history_returns_404_for_an_unknown_metal_code(): void
    {
        $this->getJson('/api/prices/ZZZ/history')->assertStatus(404);
    }
}
