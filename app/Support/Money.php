<?php

namespace App\Support;

/** Money is stored as whole paise (Rs 1 = 100 paise) so we never have rounding problems. */
class Money
{
    public static function format(int|float|null $paise, string $currency = 'INR'): string
    {
        $symbol = $currency === 'INR' ? '₹' : $currency.' ';
        $rupees = ($paise ?? 0) / 100;
        return $symbol.number_format($rupees, floor($rupees) == $rupees ? 0 : 2);
    }

    public static function toPaise(float|int|string $rupees): int
    {
        return (int) round(((float) $rupees) * 100);
    }
}
