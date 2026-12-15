<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;

class TaskWindow
{
    public const KEY = 'tasks.timeframe';

    /** @var array<string, string> */
    public const OPTIONS = [
        'all' => 'All time',
        '1y' => '1 year',
        '6m' => '6 months',
        '3m' => '3 months',
        '2m' => '2 months',
        '1m' => '1 month',
        '2w' => '2 weeks',
        '1w' => '1 week',
    ];

    public static function stored(): string
    {
        $value = Setting::getValue(self::KEY, '6m');

        return self::valid($value) ? $value : '6m';
    }

    public static function valid(string $value): bool
    {
        return isset(self::OPTIONS[$value]);
    }

    public static function start(string $value): ?CarbonInterface
    {
        return match ($value) {
            'all' => null,
            '1y' => now()->subYear(),
            '3m' => now()->subMonths(3),
            '2m' => now()->subMonths(2),
            '1m' => now()->subMonth(),
            '2w' => now()->subWeeks(2),
            '1w' => now()->subWeek(),
            default => now()->subMonths(6),
        };
    }
}
