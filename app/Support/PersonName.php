<?php

namespace App\Support;

class PersonName
{
    public static function key(string $name): string
    {
        $name = trim($name);
        $name = str_replace('İ', 'i', $name);
        $name = mb_strtolower($name, 'UTF-8');

        return str_replace("\u{0307}", '', $name);
    }

    public static function isValid(string $name): bool
    {
        return (bool) preg_match('/^\p{L}+(?:[\'’\-]\p{L}+)*(?:\.\p{L}+(?:[\'’\-]\p{L}+)*)?$/u', $name);
    }

    public static function readable(string $name): string
    {
        return str_replace('.', ' ', $name);
    }

    public static function appearsIn(string $text, string $name): bool
    {
        $name = trim($name);

        if ($name === '' || $text === '') {
            return false;
        }

        if (preg_match(self::token($name), $text) === 1) {
            return true;
        }

        if (! str_contains($name, '.')) {
            return false;
        }

        $spaced = preg_replace('/\.+/u', ' ', $name) ?? $name;

        return preg_match(self::phrase($spaced), $text) === 1;
    }

    private static function token(string $name): string
    {
        return '/(?<![\p{L}\p{N}_.\-])@?'.preg_quote($name, '/').'(?![\p{L}\p{N}_.\-])/iu';
    }

    private static function phrase(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $body = implode('\s+', array_map(
            fn (string $part) => preg_quote($part, '/'),
            $parts,
        ));

        return '/(?<![\p{L}\p{N}_.\-])'.$body.'(?![\p{L}\p{N}_.\-])/iu';
    }
}
