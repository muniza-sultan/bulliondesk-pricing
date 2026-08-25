<?php

namespace Database\Seeders;

use App\Models\Metal;
use Illuminate\Database\Seeder;

class MetalSeeder extends Seeder
{
    public function run(): void
    {
        $metals = [
            ['code' => 'XAU', 'name' => 'Gold', 'unit' => 'gram', 'purity' => 999],
            ['code' => 'XAG', 'name' => 'Silver', 'unit' => 'gram', 'purity' => 999],
            ['code' => 'XPT', 'name' => 'Platinum', 'unit' => 'gram', 'purity' => 999],
            ['code' => 'XPD', 'name' => 'Palladium', 'unit' => 'gram', 'purity' => 999],
        ];

        foreach ($metals as $metal) {
            Metal::updateOrCreate(['code' => $metal['code']], $metal);
        }
    }
}
