<?php

namespace Tests\Feature;

use App\Models\Metal;
use App\Models\PriceTick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetalsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_all_metals_with_their_latest_price(): void
    {
        $gold = Metal::create(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999]);
        PriceTick::create([
            'metal_id' => $gold->id, 'price' => 60.00, 'currency' => 'EUR', 'ticked_at' => now()->subMinutes(10),
        ]);
        PriceTick::create([
            'metal_id' => $gold->id, 'price' => 65.00, 'currency' => 'EUR', 'ticked_at' => now(),
        ]);

        $response = $this->getJson('/api/metals');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.code', 'XAU');
        $this->assertEquals(65.00, $response->json('data.0.latest_price')); // the more recent tick, not the older one
    }

    public function test_a_metal_with_no_price_history_yet_reports_a_null_price(): void
    {
        Metal::create(['code' => 'XAG', 'name' => 'Silver', 'unit' => 'gram', 'purity' => 999]);

        $response = $this->getJson('/api/metals');

        $response->assertOk();
        $response->assertJsonPath('data.0.latest_price', null);
    }

    public function test_it_returns_an_empty_list_when_no_metals_exist(): void
    {
        $response = $this->getJson('/api/metals');

        $response->assertOk();
        $response->assertJsonCount(0, 'data');
    }
}
