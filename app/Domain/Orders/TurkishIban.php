<?php

namespace App\Domain\Orders;

final class TurkishIban
{
    public static function normalize(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', '', $value) ?? '');
    }

    public static function valid(string $value): bool
    {
        if (preg_match('/^TR[0-9]{7}0[A-Z0-9]{16}$/D', $value) !== 1) {
            return false;
        }
        $rearranged = substr($value, 4).substr($value, 0, 4);
        $remainder = 0;
        foreach (str_split($rearranged) as $character) {
            $code = ord($character);
            $remainder = $code >= 65
                ? ($remainder * 100 + $code - 55) % 97
                : ($remainder * 10 + $code - 48) % 97;
        }

        return $remainder === 1;
    }
}
