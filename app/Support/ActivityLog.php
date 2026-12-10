<?php

namespace App\Support;

use App\Enums\ActivityKind;
use App\Enums\TaskStatus;
use App\Models\Activity;
use Illuminate\Support\Collection;

class ActivityLog
{
    /**
     * Each log line keeps the status the task had at that moment.
     * Later status changes do not rewrite older lines. Reports stay without a status.
     */
    public static function stamp(Collection $activities): void
    {
        $taskIds = $activities->pluck('task_id')->filter()->unique()->values();

        if ($taskIds->isEmpty()) {
            return;
        }

        $history = Activity::query()
            ->whereIn('task_id', $taskIds)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get(['id', 'task_id', 'kind', 'meta']);

        $running = [];
        $byId = [];

        foreach ($history as $row) {
            if ($row->kind === ActivityKind::Movement) {
                $byId[$row->id] = null;

                continue;
            }

            $status = self::statusAt($row, $running[$row->task_id] ?? TaskStatus::Todo());
            $running[$row->task_id] = $status;
            $byId[$row->id] = $status;
        }

        foreach ($activities as $activity) {
            $activity->setAttribute('logged_status', $byId[$activity->id] ?? null);
        }
    }

    private static function statusAt(Activity $activity, TaskStatus $previous): TaskStatus
    {
        $stored = $activity->meta['status'] ?? null;

        if (is_string($stored) && TaskStatus::tryFrom($stored)) {
            return TaskStatus::from($stored);
        }

        if ($activity->kind === ActivityKind::TaskCreated) {
            return TaskStatus::Todo();
        }

        $changedTo = $activity->meta['changes']['status']['to'] ?? null;

        if (is_string($changedTo) && TaskStatus::tryFrom($changedTo)) {
            return TaskStatus::from($changedTo);
        }

        return $previous;
    }
}
