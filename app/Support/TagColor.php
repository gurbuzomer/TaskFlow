<?php

namespace App\Support;

class TagColor
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function pair(?string $color, string $name): array
    {
        $chosen = strtolower((string) $color);
        $palette = [
            ['#A16207', '#FEF9C3'],
            ['#1D4ED8', '#DBEAFE'],
            ['#BE185D', '#FCE7F3'],
            ['#6D28D9', '#EDE9FE'],
            ['#B91C1C', '#FEE2E2'],
            ['#C2410C', '#FFEDD5'],
            ['#0F766E', '#CCFBF1'],
            ['#15803D', '#DCFCE7'],
        ];

        if (preg_match('/^#[0-9a-f]{6}$/', $chosen) && $chosen !== '#3f3f46') {
            return [$chosen, 'color-mix(in srgb, '.$chosen.' 18%, white)'];
        }

        $folded = mb_strtolower($name !== '' ? $name : '?');
        $index = (abs(crc32($folded)) + mb_ord(mb_substr($folded, 0, 1))) % count($palette);

        return $palette[$index];
    }
}
