<?php

namespace App\Domain\Catalog;

final class Money
{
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
