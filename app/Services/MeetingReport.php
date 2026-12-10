<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Support\ActivityLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MeetingReport
{
    public function payload(string $window = 'last7'): array
    {
        $window = $window === 'last14' ? 'last14' : 'last7';
        [$from, $to] = ActivityQuery::preset($window);
        $query = new ActivityQuery(from: $from, to: $to);
        $visibleIds = TaskGroup::query()
            ->where('show_in_meeting', true)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $groups = $this->groups($from, $to, $visibleIds);
        $shown = $groups->flatMap(function (TaskGroup $group) {
            return $group->roots->flatMap(fn (Task $task) => collect([$task])->concat($task->children));
        })->values();

        $pipeline = collect(TaskStatus::ordered())
            ->map(function (TaskStatus $status) use ($shown) {
                $tasks = $shown->filter(fn (Task $task) => $task->status === $status)->values();

                return [
                    'status' => $status,
                    'count' => $tasks->count(),
                    'overdue' => $tasks->filter(fn (Task $task) => $task->isOverdue())->count(),
                ];
            })
            ->values();

        $openTasks = $shown->filter(fn (Task $task) => $task->status->isActive())->values();

        $movements = $query->latestStatusMovements(20);
        $movements->loadMissing('task.parent');
        ActivityLog::stamp($movements);
        $movements = $movements
            ->filter(fn (Activity $activity) => $this->visibleTask($activity->task, $visibleIds))
            ->values();

        $reports = $query->reports(80);
        $reports->loadMissing('task.parent');
        $reports = $reports
            ->filter(fn (Activity $activity) => $this->visibleTask($activity->task, $visibleIds))
            ->values();

        $closed = Task::query()
            ->with(['category', 'project', 'topic', 'parent'])
            ->where(function (Builder $builder) use ($from, $to) {
                $builder->whereBetween('completed_at', [$from, $to])
                    ->orWhereBetween('cancelled_at', [$from, $to]);
            })
            ->where(fn (Builder $builder) => $this->constrainToGroups($builder, $visibleIds))
            ->orderByRaw('coalesce(completed_at, cancelled_at) desc')
            ->limit(20)
            ->get();

        return [
            'window' => $window,
            'from' => $from,
            'to' => $to,
            'generatedAt' => now(),
            'pipeline' => $pipeline,
            'openCount' => $openTasks->count(),
            'overdueCount' => $openTasks->filter(fn (Task $task) => $task->isOverdue())->count(),
            'groups' => $groups,
            'movements' => $movements,
            'reports' => $reports,
            'closed' => $closed,
        ];
    }

    /**
     * @param  array<int, int>  $visibleIds
     * @return Collection<int, TaskGroup>
     */
    private function groups(CarbonInterface $from, CarbonInterface $to, array $visibleIds): Collection
    {
        $groups = TaskGroup::query()
            ->whereIn('id', $visibleIds)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        if ($groups->isEmpty()) {
            return $groups;
        }

        $windowIds = $this->taskIdsInWindow($from, $to);
        $known = $groups->pluck('id')->map(fn ($id) => (int) $id)->all();
        $storedIds = TaskGroup::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $fallbackId = (int) $groups->first()->id;

        $tasks = Task::query()
            ->whereNull('parent_id')
            ->with([
                'category',
                'project',
                'topic',
                'children' => fn ($query) => $query->with(['category', 'project', 'topic'])->orderBy('id'),
            ])
            ->get();

        $groups->each(function (TaskGroup $group) use ($tasks, $known, $storedIds, $fallbackId, $windowIds) {
            $roots = $tasks
                ->filter(function (Task $task) use ($group, $known, $storedIds, $fallbackId) {
                    $groupId = $task->task_group_id === null ? null : (int) $task->task_group_id;

                    if ($groupId !== null && in_array($groupId, $storedIds, true) && ! in_array($groupId, $known, true)) {
                        return false;
                    }

                    if ($groupId !== null && in_array($groupId, $known, true)) {
                        return $groupId === (int) $group->id;
                    }

                    return $group->id === $fallbackId;
                })
                ->map(function (Task $task) use ($windowIds) {
                    $children = $task->children
                        ->filter(fn (Task $child) => in_array($child->id, $windowIds, true))
                        ->values();
                    $task->setRelation('children', $children);

                    if (! in_array($task->id, $windowIds, true) && $children->isEmpty()) {
                        return null;
                    }

                    return $task;
                })
                ->filter()
                ->sortBy([
                    ['position', 'asc'],
                    ['id', 'asc'],
                ])
                ->values();

            $group->setRelation('roots', $roots);
        });

        return $groups
            ->filter(fn (TaskGroup $group) => $group->roots->isNotEmpty())
            ->values();
    }

    /**
     * @return array<int, int>
     */
    private function taskIdsInWindow(CarbonInterface $from, CarbonInterface $to): array
    {
        $fromActivity = Activity::query()
            ->whereBetween('occurred_at', [$from, $to])
            ->whereNotNull('task_id')
            ->pluck('task_id');

        $fromTasks = Task::query()
            ->where(function (Builder $query) use ($from, $to) {
                $query->whereBetween('started_at', [$from, $to])
                    ->orWhereBetween('completed_at', [$from, $to])
                    ->orWhereBetween('cancelled_at', [$from, $to]);
            })
            ->pluck('id');

        return $fromActivity
            ->merge($fromTasks)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $visibleIds
     */
    private function constrainToGroups(Builder $query, array $visibleIds): void
    {
        $query->where(function (Builder $inner) use ($visibleIds) {
            $inner->whereIn('task_group_id', $visibleIds)
                ->orWhereHas('parent', fn (Builder $parent) => $parent->whereIn('task_group_id', $visibleIds));
        });
    }

    /**
     * @param  array<int, int>  $visibleIds
     */
    private function visibleTask(?Task $task, array $visibleIds): bool
    {
        if ($task === null) {
            return true;
        }

        $owner = $task->parent_id !== null ? ($task->parent ?? $task) : $task;
        $groupId = $owner->task_group_id;

        if ($groupId === null) {
            return true;
        }

        return in_array((int) $groupId, $visibleIds, true);
    }
}
