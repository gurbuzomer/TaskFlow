<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Normal = 'normal';
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Warning => 'Warning',
            self::Critical => 'Critical',
        };
    }

    public function isFlagged(): bool
    {
        return $this !== self::Normal;
    }
}
