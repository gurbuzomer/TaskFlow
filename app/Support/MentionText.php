<?php

namespace App\Support;

class MentionText
{
    public static function appearsIn(string $text, string $name, string $mark = '#'): bool
    {
        $name = trim($name);

        if ($name === '' || $text === '' || $mark === '') {
            return false;
        }

        $pattern = '/(?<![\p{L}\p{N}_])'.preg_quote($mark, '/').'?'.preg_quote($name, '/').'(?![\p{L}\p{N}_])/iu';

        return preg_match($pattern, $text) === 1;
    }
}
