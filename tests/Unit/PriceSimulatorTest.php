<?php

namespace Tests\Unit;

use App\Models\Metal;
use App\Services\PriceSimulator;
use PHPUnit\Framework\TestCase;

/**
 * Pure logic tests for the random-walk price generator — no DB, no
 * framework boot needed, since PriceSimulator has no external dependencies.
 */
class PriceSimulatorTest extends TestCase
{
    private PriceSimulator $simulator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->simulator = new PriceSimulator();
    }

    public function test_base_price_is_known_for_each_supported_metal(): void
    {
        $this->assertSame(65.00, $this->simulator->basePriceFor('XAU'));
        $this->assertSame(0.85, $this->simulator->basePriceFor('XAG'));
        $this->assertSame(31.00, $this->simulator->basePriceFor('XPT'));
        $this->assertSame(33.00, $this->simulator->basePriceFor('XPD'));
    }

    public function test_base_price_falls_back_for_an_unknown_code(): void
    {
        $this->assertSame(10.0, $this->simulator->basePriceFor('ZZZ'));
    }

    public function test_next_price_is_never_negative_or_zero_even_from_a_very_low_start(): void
    {
        $price = 0.02;

        for ($i = 0; $i < 500; $i++) {
            $price = $this->simulator->next('XAG', $price);
            $this->assertGreaterThan(0.0, $price);
        }
    }

    public function test_next_price_stays_within_a_reasonable_band_of_the_base_price_over_many_steps(): void
    {
        $base = $this->simulator->basePriceFor('XAU');
        $price = $base;

        for ($i = 0; $i < 1000; $i++) {
            $price = $this->simulator->next('XAU', $price);
        }

        // Mean-reverting walk: after many steps it shouldn't have drifted
        // wildly away from its base — this guards against a sign error or
        // runaway feedback loop in the mean-reversion term.
        $this->assertGreaterThan($base * 0.5, $price);
        $this->assertLessThan($base * 1.5, $price);
    }

    public function test_seed_price_matches_the_base_price_for_a_metal(): void
    {
        $metal = new Metal(['code' => 'XPT', 'name' => 'Platinum', 'unit' => 'gram']);

        $this->assertSame(31.00, $this->simulator->seedPrice($metal));
    }
}
