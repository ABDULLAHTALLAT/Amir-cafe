<?php

namespace App\Support;

/** Money is stored as integer piasters to avoid floating point errors. */
class Money
{
    public static function toCents(string|int|float|null $value): int
    {
        return (int) round(((float) $value) * 100);
    }

    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
