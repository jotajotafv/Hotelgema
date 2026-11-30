<?php

namespace App\Support;

final class Money
{
    public static function cents(string|int|float $amount): int
    {
        $negative = str_starts_with((string) $amount, '-');
        $parts = explode('.', ltrim((string) $amount, '-'));
        $cents = ((int) $parts[0] * 100) + (int) str_pad(substr($parts[1] ?? '', 0, 2), 2, '0');

        return $negative ? -$cents : $cents;
    }

    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public static function format(string|int|float $amount): string
    {
        return 'Bs '.number_format((float) $amount, 2, ',', '.');
    }
}
