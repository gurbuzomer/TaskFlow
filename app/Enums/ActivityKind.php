<?php

namespace App\Enums;

enum ActivityKind: string
{
    case TaskCreated = 'task_created';
    case TaskUpdated = 'task_updated';
    case Movement = 'movement';

    public function label(): string
    {
        return match ($this) {
            self::TaskCreated => 'New task',
            self::TaskUpdated => 'Update',
            self::Movement => 'Report',
        };
    }

    public function textColor(): string
    {
        return match ($this) {
            self::TaskCreated => '#2563EB',
            self::TaskUpdated => '#D97706',
            self::Movement => '#64748B',
        };
    }

    public function backgroundColor(): string
    {
        return match ($this) {
            self::TaskCreated => '#DBEAFE',
            self::TaskUpdated => '#FEF3C7',
            self::Movement => '#F1F5F9',
        };
    }
}
