<?php

namespace App\Services;

use App\Models\Rate;
use Database\Seeders\RateSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RateService
{
    /**
     * Resolve effective rate for a tyre count on a given date (latest effective_from <= date).
     */
    public function forTyre(int $tyre, string $date): Rate
    {
        $rate = Rate::query()
            ->where('tyre', $tyre)
            ->whereDate('effective_from', '<=', $date)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        if (! $rate) {
            $rate = Rate::query()
                ->where('tyre', $tyre)
                ->orderBy('effective_from')
                ->orderBy('id')
                ->first();
        }

        if (! $rate) {
            throw new RuntimeException("No rate configured for {$tyre} tyre.");
        }

        return $rate;
    }

    /**
     * Latest rate entry for every configured tyre count.
     *
     * @return Collection<int, Rate>
     */
    public function currentRates(): Collection
    {
        $tyres = Rate::query()->distinct()->orderBy('tyre')->pluck('tyre');

        return $tyres->map(function (int $tyre) {
            return Rate::query()
                ->where('tyre', $tyre)
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->first();
        })->filter()->values();
    }

    /**
     * List all active tyre sizes from the rate table.
     *
     * @return list<int>
     */
    public function availableTyres(): array
    {
        return Rate::query()->distinct()->orderBy('tyre')->pluck('tyre')->map(fn ($t) => (int) $t)->all();
    }

    public function storeRate(int $tyre, float $firstRate, float $secondRate, string $effectiveFrom, int $userId): Rate
    {
        return Rate::create([
            'tyre' => $tyre,
            'first_load_rate' => $firstRate,
            'second_load_rate' => $secondRate,
            'effective_from' => $effectiveFrom,
            'created_by' => $userId,
        ]);
    }

    public function resetToDefaults(int $userId): void
    {
        $today = now()->toDateString();

        DB::transaction(function () use ($today, $userId) {
            foreach (RateSeeder::DEFAULTS as $tyre => $prices) {
                Rate::create([
                    'tyre' => $tyre,
                    'first_load_rate' => $prices['first'],
                    'second_load_rate' => $prices['second'],
                    'effective_from' => $today,
                    'created_by' => $userId,
                ]);
            }
        });
    }
}
