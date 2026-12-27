<?php

namespace App\Domain\Catalog;

final class Money
{
    public static function fromDecimal(string $amount): int
    {
        [$whole, $cents] = array_pad(explode('.', str_replace(',', '.', $amount), 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($cents, 2, '0');
    }

    public static function decimal(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function formatTry(int $minor): string
    {
        return number_format(intdiv($minor, 100), 0, ',', '.')
            .','.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT).' ₺';
    }
}
