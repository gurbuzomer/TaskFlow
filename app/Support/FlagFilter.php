<?php

namespace App\Support;

use App\Enums\TaskPriority;
use App\Models\Task;

class FlagFilter
{
    public const ALL = 'all';

    public const CRITICAL = 'critical';

    public const WARNING = 'warning';

    public const FLAGGED = 'flagged';

    /** @var array<string, string> */
    public const OPTIONS = [
        self::ALL => 'All flags',
        self::CRITICAL => 'Critical only',
        self::WARNING => 'Warning only',
        self::FLAGGED => 'Flagged',
    ];

    public static function valid(string $value): bool
    {
        return array_key_exists($value, self::OPTIONS);
    }

    public static function matches(Task $task, string $filter): bool
    {
        $priority = $task->priority ?? TaskPriority::Normal;

        return match ($filter) {
            self::ALL => true,
            self::CRITICAL => $priority === TaskPriority::Critical
                || $task->children->contains(fn (Task $child) => $child->priority === TaskPriority::Critical),
            self::WARNING => $priority === TaskPriority::Warning
                || $task->children->contains(fn (Task $child) => $child->priority === TaskPriority::Warning),
            self::FLAGGED => $priority->isFlagged()
                || $task->children->contains(fn (Task $child) => $child->priority->isFlagged()),
            default => true,
        };
    }
}
