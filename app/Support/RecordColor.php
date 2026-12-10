<?php

namespace App\Support;

use App\Models\Setting;

class RecordColor
{
    public const PROJECT = 'tasks.project_color';

    public const TOPIC = 'tasks.topic_color';

    public const LINK = '#0073ea';

    public static function project(): string
    {
        return self::stored(self::PROJECT);
    }

    public static function topic(): string
    {
        return self::stored(self::TOPIC);
    }

    public static function stored(string $key): string
    {
        return self::normalize(Setting::getValue($key, self::LINK)) ?? self::LINK;
    }

    public static function normalize(string $value): ?string
    {
        $value = strtolower(trim($value));

        return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : null;
    }
}
