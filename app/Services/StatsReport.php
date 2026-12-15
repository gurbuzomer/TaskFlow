<?php

namespace App\Services;

use App\Enums\ActivityKind;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Support\ActivityLog;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StatsReport
{
    public function __construct(public ActivityQuery $query)
    {
        $this->query->taskGroupIds = TaskGroup::query()
            ->where('show_in_stats', true)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Current open work, independent of the selected period.
     *
     * @return array{pipeline: Collection, open: int, overdue: int, projects: Collection}
     */
    public function snapshot(): array
    {
        $tasks = $this->tasks()
            ->with(Task::contextRelations())
            ->get();

        $open = $tasks->filter(fn (Task $task) => $task->status->isActive())->values();

        $pipeline = collect(TaskStatus::ordered())
            ->map(function (TaskStatus $status) use ($tasks) {
                $matched = $tasks->filter(fn (Task $task) => $task->status === $status)->values();

                return [
                    'status' => $status,
                    'count' => $matched->count(),
                    'overdue' => $status->isActive()
                        ? $matched->filter(fn (Task $task) => $task->isOverdue())->count()
                        : 0,
                ];
            })
            ->values();

        $places = collect();

        foreach ($open as $task) {
            $projects = $task->linkedProjects();

            if ($projects->isNotEmpty()) {
                foreach ($projects as $project) {
                    $key = 'project:'.$project->id;
                    $row = $places->get($key, [
                        'name' => $project->name,
                        'color' => $project->color ?? '#64748B',
                        'open' => 0,
                        'overdue' => 0,
                    ]);
                    $row['open']++;
                    if ($task->isOverdue()) {
                        $row['overdue']++;
                    }
                    $places->put($key, $row);
                }

                continue;
            }

            $categories = $task->linkedCategories();

            if ($categories->isNotEmpty()) {
                foreach ($categories as $category) {
                    $key = 'category:'.$category->id;
                    $row = $places->get($key, [
                        'name' => $category->name,
                        'color' => $category->color ?? '#64748B',
                        'open' => 0,
                        'overdue' => 0,
                    ]);
                    $row['open']++;
                    if ($task->isOverdue()) {
                        $row['overdue']++;
                    }
                    $places->put($key, $row);
                }

                continue;
            }

            $row = $places->get('none', [
                'name' => 'No context',
                'color' => '#64748B',
                'open' => 0,
                'overdue' => 0,
            ]);
            $row['open']++;
            if ($task->isOverdue()) {
                $row['overdue']++;
            }
            $places->put('none', $row);
        }

        $places = $places
            ->sortByDesc('open')
            ->values();

        return [
            'pipeline' => $pipeline,
            'open' => $open->count(),
            'overdue' => $open->filter(fn (Task $task) => $task->isOverdue())->count(),
            'projects' => $places,
        ];
    }

    /**
     * @return array{opened: int, completed: int, cancelled: int, reports: int, moved: int}
     */
    public function period(): array
    {
        $from = $this->query->from;
        $to = $this->query->to;

        return [
            'opened' => $this->countTasks('started_at', $from, $to),
            'completed' => $this->countTasks('completed_at', $from, $to),
            'cancelled' => $this->countTasks('cancelled_at', $from, $to),
            'reports' => $this->query->builder()->reorder()->where('kind', ActivityKind::Movement)->count(),
            'moved' => $this->query->builder()->reorder()
                ->where('kind', ActivityKind::TaskUpdated)
                ->whereNotNull('meta->changes->status->to')
                ->count(),
        ];
    }

    public function charts(): array
    {
        $activities = $this->query->builder()->reorder()->get(['id', 'occurred_at', 'kind', 'meta']);
        $opened = $this->moments('started_at');
        $completed = $this->moments('completed_at');

        return [
            'statuses' => $this->statusChart(),
            'trend' => $this->trend($activities, $opened, $completed),
            'flow' => $this->flow($activities),
        ];
    }

    public function movements(int $limit = 12): Collection
    {
        $rows = $this->query->latestStatusMovements($limit);
        ActivityLog::stamp($rows);

        return $rows;
    }

    public function reports(int $limit = 12): Collection
    {
        return $this->query->reports($limit);
    }

    private function countTasks(string $column, ?CarbonInterface $from, ?CarbonInterface $to): int
    {
        return $this->tasks()
            ->when($from, fn ($query) => $query->where($column, '>=', $from))
            ->when($to, fn ($query) => $query->where($column, '<=', $to))
            ->whereNotNull($column)
            ->count();
    }

    /**
     * @return Collection<int, CarbonInterface>
     */
    private function moments(string $column): Collection
    {
        return $this->tasks()
            ->when($this->query->from, fn ($query) => $query->where($column, '>=', $this->query->from))
            ->when($this->query->to, fn ($query) => $query->where($column, '<=', $this->query->to))
            ->whereNotNull($column)
            ->pluck($column)
            ->map(fn ($value) => Carbon::parse($value));
    }

    /**
     * @return array{labels: list<string>, values: list<int>, colors: list<string>}
     */
    private function statusChart(): array
    {
        $counts = $this->tasks()
            ->whereIn('status', TaskStatus::activeValues())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = [];
        $values = [];
        $colors = [];

        foreach (TaskStatus::ordered() as $status) {
            if (! $status->isActive()) {
                continue;
            }

            $total = (int) ($counts[$status->value] ?? 0);

            if ($total === 0) {
                continue;
            }

            $labels[] = $status->label();
            $values[] = $total;
            $colors[] = $status->textColor();
        }

        return compact('labels', 'values', 'colors');
    }

    /**
     * @param  Collection<int, \App\Models\Activity>  $activities
     * @param  Collection<int, CarbonInterface>  $opened
     * @param  Collection<int, CarbonInterface>  $completed
     * @return array{labels: list<string>, reports: list<int>, opened: list<int>, completed: list<int>}
     */
    private function trend(Collection $activities, Collection $opened, Collection $completed): array
    {
        $stamps = $activities->pluck('occurred_at')->concat($opened)->concat($completed)->filter();
        $from = ($this->query->from ?? $stamps->min() ?? now())->copy()->startOfDay();
        $to = ($this->query->to ?? now())->copy()->endOfDay();
        $span = (int) $from->diffInDays($to);
        $step = $span > 180 ? 'month' : ($span > 45 ? 'week' : 'day');

        $buckets = [];
        $cursor = $from->copy();

        if ($step === 'week') {
            $cursor->startOfWeek(Carbon::MONDAY);
        } elseif ($step === 'month') {
            $cursor->startOfMonth();
        }

        while ($cursor->lte($to)) {
            $buckets[$this->bucketKey($cursor, $step)] = [
                'label' => match ($step) {
                    'month' => $cursor->isoFormat('MMM YYYY'),
                    'week' => $cursor->isoFormat('D MMM'),
                    default => $cursor->isoFormat('D MMM'),
                },
                'reports' => 0,
                'opened' => 0,
                'completed' => 0,
            ];

            match ($step) {
                'month' => $cursor->addMonth(),
                'week' => $cursor->addWeek(),
                default => $cursor->addDay(),
            };
        }

        foreach ($activities as $activity) {
            if ($activity->kind !== ActivityKind::Movement) {
                continue;
            }

            $key = $this->bucketKey($activity->occurred_at, $step);

            if (isset($buckets[$key])) {
                $buckets[$key]['reports']++;
            }
        }

        foreach ($opened as $moment) {
            $key = $this->bucketKey($moment, $step);

            if (isset($buckets[$key])) {
                $buckets[$key]['opened']++;
            }
        }

        foreach ($completed as $moment) {
            $key = $this->bucketKey($moment, $step);

            if (isset($buckets[$key])) {
                $buckets[$key]['completed']++;
            }
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'reports' => array_column($buckets, 'reports'),
            'opened' => array_column($buckets, 'opened'),
            'completed' => array_column($buckets, 'completed'),
        ];
    }

    /**
     * @param  Collection<int, \App\Models\Activity>  $activities
     * @return array{labels: list<string>, values: list<int>, colors: list<string>}
     */
    private function flow(Collection $activities): array
    {
        $counts = [];

        foreach ($activities as $activity) {
            if ($activity->kind !== ActivityKind::TaskUpdated) {
                continue;
            }

            $changes = $activity->meta['changes'] ?? null;
            $value = is_array($changes) ? ($changes['status']['to'] ?? null) : null;

            if (! is_string($value) || TaskStatus::tryFrom($value) === null) {
                continue;
            }

            $counts[$value] = ($counts[$value] ?? 0) + 1;
        }

        $labels = [];
        $values = [];
        $colors = [];

        foreach (TaskStatus::ordered() as $status) {
            $total = $counts[$status->value] ?? 0;

            if ($total === 0) {
                continue;
            }

            $labels[] = $status->label();
            $values[] = $total;
            $colors[] = $status->textColor();
        }

        return compact('labels', 'values', 'colors');
    }

    private function tasks(): Builder
    {
        return Task::query()->inGroups($this->query->taskGroupIds ?? []);
    }

    private function bucketKey(CarbonInterface $moment, string $step): string
    {
        $moment = $moment->copy();

        return match ($step) {
            'month' => $moment->format('Y-m'),
            'week' => $moment->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
            default => $moment->toDateString(),
        };
    }
}
