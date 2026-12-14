<?php

namespace App\Services;

use App\Models\NumberSequence;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Concurrency-safe auto numbering using row-level database locks.
 */
class NumberSequenceService
{
    public function nextVehicleCode(): string
    {
        $prefix = (string) Setting::getValue('vehicle_prefix', 'PK');
        $num = $this->next('vehicle', '');

        return sprintf('%s%04d', $prefix, $num);
    }

    public function nextDoNumber(string $date): string
    {
        $prefix = (string) Setting::getValue('do_prefix', 'DO');
        $period = str_replace('-', '', $date);
        $num = $this->next('do', $period);

        return sprintf('%s-%s-%04d', $prefix, $period, $num);
    }

    public function nextPaymentReceipt(string $date): string
    {
        $prefix = (string) Setting::getValue('pay_prefix', 'PAY');
        $period = str_replace('-', '', $date);
        $num = $this->next('payment', $period);

        return sprintf('%s-%s-%04d', $prefix, $period, $num);
    }

    public function nextExpenseNumber(string $date): string
    {
        $prefix = (string) Setting::getValue('exp_prefix', 'EXP');
        $period = str_replace('-', '', $date);
        $num = $this->next('expense', $period);

        return sprintf('%s-%s-%04d', $prefix, $period, $num);
    }

    public function next(string $name, string $period = ''): int
    {
        return DB::transaction(function () use ($name, $period) {
            $seq = NumberSequence::query()
                ->where('name', $name)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if (! $seq) {
                $seq = NumberSequence::create([
                    'name' => $name,
                    'period' => $period,
                    'last_number' => 1,
                ]);

                return 1;
            }

            $next = $seq->last_number + 1;
            $seq->update(['last_number' => $next]);

            return $next;
        });
    }

    /**
     * Advance sequence floor when importing legacy records with existing serial numbers.
     */
    public function ensureMinimum(string $name, string $period, int $minValue): void
    {
        DB::transaction(function () use ($name, $period, $minValue) {
            $seq = NumberSequence::query()
                ->where('name', $name)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if (! $seq) {
                NumberSequence::create([
                    'name' => $name,
                    'period' => $period,
                    'last_number' => $minValue,
                ]);
            } elseif ($seq->last_number < $minValue) {
                $seq->update(['last_number' => $minValue]);
            }
        });
    }
}
