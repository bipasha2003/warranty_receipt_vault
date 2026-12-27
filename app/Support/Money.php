<?php

namespace App\Support;

class Money
{
    public static function format(float|string|null $amount): string
    {
        return $amount === null ? '—' : config('app.currency_symbol').number_format((float) $amount, 2);
    }
}
