<?php

namespace App\Support;

class TextFold
{
    public static function fold(string $value): string
    {
        $value = str_replace(['İ', 'I'], ['i', 'ı'], $value);
        $value = mb_strtolower($value, 'UTF-8');

        return str_replace("\u{0307}", '', $value);
    }

    public static function contains(string $haystack, string $needle): bool
    {
        $needle = self::fold(trim($needle));

        if ($needle === '') {
            return true;
        }

        return str_contains(self::fold($haystack), $needle);
    }
}
