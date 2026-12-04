<?php

namespace App\Filament\Support;

class Money
{
    public static function format(float|string|null $amount, string $currency = 'USD'): string
    {
        return number_format((float) $amount, 2, ',', ' ').' '.$currency;
    }
}
