<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class MoneyHelper
{
    /**
     * Format an amount in Indian numbering format (e.g. ₹1,25,000.00).
     */
    public static function formatInr(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $numeric = round((float) ($amount ?? 0), 2);
        $negative = $numeric < 0;
        $abs = abs($numeric);

        $formatted = number_format($abs, 2, '.', '');
        [$whole, $decimal] = explode('.', $formatted);

        if (strlen($whole) > 3) {
            $lastThree = substr($whole, -3);
            $rest = substr($whole, 0, -3);
            $restFormatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $whole = $restFormatted.','.$lastThree;
        }

        $prefix = ($negative ? '-' : '').($withSymbol ? '₹' : '');

        return $prefix.$whole.'.'.$decimal;
    }

    /**
     * Format date as dd-mm-yyyy for UI display.
     */
    public static function formatDate(CarbonInterface|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        if ($date instanceof CarbonInterface) {
            return $date->format('d-m-Y');
        }

        return date('d-m-Y', strtotime($date));
    }
}
