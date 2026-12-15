<?php

namespace App\Support;

use App\Models\Task;
use Carbon\Carbon;

class DueView
{
    public const ALL = 'all';

    public const OVERDUE = 'overdue';

    public const THIS_WEEK = 'this_week';

    public const NO_DATE = 'no_date';

    /** @var array<string, string> */
    public const OPTIONS = [
        self::ALL => 'All deadlines',
        self::OVERDUE => 'Overdue',
        self::THIS_WEEK => 'Due this week',
        self::NO_DATE => 'No deadline',
    ];

    public static function valid(string $value): bool
    {
        return array_key_exists($value, self::OPTIONS);
    }

    public static function matches(Task $task, string $view): bool
    {
        return match ($view) {
            self::ALL => true,
            self::OVERDUE => $task->isOverdue()
                || $task->children->contains(fn (Task $child) => $child->isOverdue()),
            self::THIS_WEEK => self::dueThisWeek($task)
                || $task->children->contains(fn (Task $child) => self::dueThisWeek($child)),
            self::NO_DATE => $task->deadline_at === null
                && $task->status->isActive()
                && $task->children->every(fn (Task $child) => $child->deadline_at === null || ! $child->status->isActive()),
            default => true,
        };
    }

    private static function dueThisWeek(Task $task): bool
    {
        if (! $task->status->isActive() || $task->deadline_at === null) {
            return false;
        }

        $start = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $end = Carbon::now()->endOfWeek(Carbon::SUNDAY);

        return $task->deadline_at->betweenIncluded($start, $end);
    }
}
