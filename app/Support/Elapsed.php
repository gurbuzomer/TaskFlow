<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Elapsed
{
    public static function between(CarbonInterface $start, CarbonInterface $end): string
    {
        $minutes = (int) floor(abs($start->diffInMinutes($end)));

        if ($minutes < 1) {
            return 'under 1 min';
        }

        if ($minutes < 60) {
            return $minutes.' min';
        }

        $hours = intdiv($minutes, 60);
        $remainMinutes = $minutes % 60;

        if ($hours < 24) {
            return $remainMinutes > 0
                ? "{$hours} hr {$remainMinutes} min"
                : "{$hours} hr";
        }

        $days = intdiv($hours, 24);
        $remainHours = $hours % 24;

        return $remainHours > 0
            ? "{$days} days {$remainHours} hr"
            : "{$days} days";
    }
}
