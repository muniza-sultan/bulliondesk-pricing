<?php

namespace Database\Seeders;

use App\Models\Metal;
use App\Models\PriceTick;
use App\Services\PriceSimulator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PriceHistorySeeder extends Seeder
{
    public function run(): void
    {
        $simulator = new PriceSimulator();
        $hoursOfHistory = 24 * 30;
        $now = Carbon::now();

        Metal::all()->each(function (Metal $metal) use ($simulator, $hoursOfHistory, $now) {
            if ($metal->priceTicks()->exists()) {
                return; // don't duplicate history on repeated seeding
            }

            $price = $simulator->seedPrice($metal);
            $rows = [];

            for ($i = $hoursOfHistory; $i >= 0; $i--) {
                $price = $simulator->next($metal->code, $price);

                $rows[] = [
                    'metal_id' => $metal->id,
                    'price' => $price,
                    'currency' => 'EUR',
                    'source' => 'simulated',
                    'ticked_at' => $now->copy()->subHours($i),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                PriceTick::insert($chunk);
            }
        });
    }
}
