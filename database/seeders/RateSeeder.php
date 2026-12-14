<?php

namespace Database\Seeders;

use App\Models\Rate;
use Illuminate\Database\Seeder;

class RateSeeder extends Seeder
{
    public const DEFAULTS = [
        10 => ['first' => 9000.00, 'second' => 4000.00],
        12 => ['first' => 10000.00, 'second' => 5200.00],
        14 => ['first' => 10500.00, 'second' => 5500.00],
        16 => ['first' => 17000.00, 'second' => 7500.00],
        18 => ['first' => 17000.00, 'second' => 7500.00],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $tyre => $prices) {
            if (Rate::query()->where('tyre', $tyre)->doesntExist()) {
                Rate::create([
                    'tyre' => $tyre,
                    'first_load_rate' => $prices['first'],
                    'second_load_rate' => $prices['second'],
                    'effective_from' => '2026-01-01',
                ]);
            }
        }
    }
}
