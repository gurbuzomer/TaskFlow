<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\TaskStatusSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StatusCatalog
{
    private ?Collection $rows = null;

    public function flush(): void
    {
        $this->rows = null;
    }

    public function label(TaskStatus $status): string
    {
        return (string) $this->value($status, 'label');
    }

    public function textColor(TaskStatus $status): string
    {
        return (string) $this->value($status, 'color');
    }

    public function backgroundColor(TaskStatus $status): string
    {
        return (string) $this->value($status, 'background_color');
    }

    public function completes(TaskStatus $status): bool
    {
        return (bool) $this->value($status, 'completes');
    }

    public function cancels(TaskStatus $status): bool
    {
        return (bool) $this->value($status, 'cancels');
    }

    public function selectable(TaskStatus $status): bool
    {
        return (bool) $this->value($status, 'is_active');
    }

    public function isOpen(TaskStatus $status): bool
    {
        return ! $this->completes($status) && ! $this->cancels($status);
    }

    public function contains(TaskStatus $status): bool
    {
        if (! Schema::hasTable('task_statuses')) {
            return in_array($status->value, TaskStatus::builtinValues(), true);
        }

        return $this->rows()->has($status->value);
    }

    public function defaultOpen(): TaskStatus
    {
        foreach ($this->ordered() as $status) {
            if ($this->isOpen($status) && $this->selectable($status)) {
                return $status;
            }
        }

        return TaskStatus::Todo();
    }

    /**
     * @return list<TaskStatus>
     */
    public function ordered(): array
    {
        if (! Schema::hasTable('task_statuses')) {
            return TaskStatus::builtins();
        }

        return $this->rows()
            ->sortBy([
                ['sort', 'asc'],
                ['id', 'asc'],
            ])
            ->map(fn (TaskStatusSetting $row) => TaskStatus::from($row->value))
            ->values()
            ->all();
    }

    private function value(TaskStatus $status, string $key): mixed
    {
        $row = $this->rows()->get($status->value);

        if ($row !== null) {
            return $row->{$key};
        }

        return $this->fallback($status)[$key];
    }

    private function rows(): Collection
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        if (! Schema::hasTable('task_statuses')) {
            return $this->rows = collect();
        }

        return $this->rows = TaskStatusSetting::query()->get()->keyBy('value');
    }

    /**
     * @return array{label: string, color: string, background_color: string, completes: bool, cancels: bool, is_active: bool, sort: int}
     */
    private function fallback(TaskStatus $status): array
    {
        $builtin = match ($status->value) {
            'todo' => ['label' => 'TO DO', 'color' => '#64748B', 'background_color' => '#F1F5F9', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 1],
            'in_progress' => ['label' => 'IN PROGRESS', 'color' => '#2563EB', 'background_color' => '#DBEAFE', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 2],
            'blocked' => ['label' => 'BLOCKED', 'color' => '#DC2626', 'background_color' => '#FEE2E2', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 3],
            'in_review' => ['label' => 'IN REVIEW', 'color' => '#D97706', 'background_color' => '#FEF3C7', 'completes' => false, 'cancels' => false, 'is_active' => true, 'sort' => 4],
            'done' => ['label' => 'DONE', 'color' => '#16A34A', 'background_color' => '#DCFCE7', 'completes' => true, 'cancels' => false, 'is_active' => true, 'sort' => 5],
            'cancelled' => ['label' => 'CANCELLED', 'color' => '#94A3B8', 'background_color' => '#E2E8F0', 'completes' => false, 'cancels' => true, 'is_active' => true, 'sort' => 6],
            default => null,
        };

        if ($builtin !== null) {
            return $builtin;
        }

        return [
            'label' => strtoupper(str_replace('_', ' ', $status->value)),
            'color' => '#64748B',
            'background_color' => '#F1F5F9',
            'completes' => false,
            'cancels' => false,
            'is_active' => false,
            'sort' => 99,
        ];
    }
}
