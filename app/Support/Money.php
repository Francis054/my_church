<?php

namespace App\Support;

/** Sums are done in whole pesewas, because decimals like 0.1 + 0.2 do not add up exactly. */
class Money
{
    /** The rule for any amount a person types in. */
    public const RULE = 'required|numeric|decimal:0,2|min:0.01|max:9999999.99';

    public static function toPesewas(string|int|float|null $cedis): int
    {
        return (int) round((float) $cedis * 100);
    }

    public static function toCedis(int $pesewas): string
    {
        return number_format($pesewas / 100, 2, '.', '');
    }
}
