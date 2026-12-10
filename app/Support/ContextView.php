<?php

namespace App\Support;

use App\Models\Setting;

class ContextView
{
    public const KEY = 'tasks.context_view';

    public const TAGS = 'tags';

    public const COLUMNS = 'columns';

    /** @var array<string, string> */
    public const OPTIONS = [
        self::TAGS => 'Tags',
        self::COLUMNS => 'Separate columns',
    ];

    public static function stored(): string
    {
        $value = Setting::getValue(self::KEY, self::TAGS);

        return self::valid($value) ? $value : self::TAGS;
    }

    public static function tags(): bool
    {
        return self::stored() === self::TAGS;
    }

    public static function valid(string $value): bool
    {
        return isset(self::OPTIONS[$value]);
    }
}
