<?php

namespace Tests\Unit;

use App\Models\Metal;
use App\Services\MetalPriceApiProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/**
 * The real HTTP call to MetalpriceAPI is always faked here — same pattern
 * used everywhere else in this project (see PricingServiceClient tests in
 * the main app) — so these run fast and never depend on the real API being
 * reachable or the free-tier quota.
 */
class MetalPriceApiProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.metalpriceapi.key', 'test-key');
        config()->set('services.metalpriceapi.url', 'https://api.metalpriceapi.com/v1/latest');
        config()->set('pricing.live.base_currency', 'EUR');
        config()->set('pricing.live.symbols', ['XAU', 'XAG']);
        config()->set('pricing.live.cache_minutes', 720);

        Cache::flush();
    }

    private function fakeSuccessfulResponse(): void
    {
        Http::fake([
            'api.metalpriceapi.com/*' => Http::response([
                'success' => true,
                'base' => 'EUR',
                'rates' => [
                    'EURXAU' => 65.1234,
                    'EURXAG' => 0.8567,
                ],
            ]),
        ]);
    }

    public function test_next_returns_the_live_price_for_a_metal(): void
    {
        $this->fakeSuccessfulResponse();

        $provider = new MetalPriceApiProvider();

        $this->assertSame(65.1234, $provider->next('XAU', 999.0));
        $this->assertSame(0.8567, $provider->next('XAG', 999.0));
    }

    public function test_seed_price_returns_the_live_price_too(): void
    {
        $this->fakeSuccessfulResponse();
        $metal = new Metal(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram']);

        $provider = new MetalPriceApiProvider();

        $this->assertSame(65.1234, $provider->seedPrice($metal));
    }

    public function test_only_one_http_call_is_made_across_multiple_requests_within_the_cache_window(): void
    {
        $this->fakeSuccessfulResponse();
        $provider = new MetalPriceApiProvider();

        $provider->next('XAU', 0);
        $provider->next('XAG', 0);
        $provider->seedPrice(new Metal(['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram']));

        Http::assertSentCount(1);
    }

    public function test_a_missing_api_key_throws_a_clear_error(): void
    {
        config()->set('services.metalpriceapi.key', null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('METALPRICEAPI_KEY');

        (new MetalPriceApiProvider())->next('XAU', 0);
    }

    public function test_an_unsuccessful_api_response_throws_instead_of_returning_a_bad_price(): void
    {
        Http::fake([
            'api.metalpriceapi.com/*' => Http::response(['success' => false, 'error' => 'invalid_key'], 401),
        ]);

        $this->expectException(RuntimeException::class);

        (new MetalPriceApiProvider())->next('XAU', 0);
    }

    public function test_a_metal_code_missing_from_the_response_falls_back_to_the_current_price(): void
    {
        Http::fake([
            'api.metalpriceapi.com/*' => Http::response([
                'success' => true,
                'base' => 'EUR',
                'rates' => ['EURXAU' => 65.00], // XAG deliberately absent
            ]),
        ]);

        $provider = new MetalPriceApiProvider();

        $this->assertSame(42.0, $provider->next('XAG', 42.0));
    }
}
