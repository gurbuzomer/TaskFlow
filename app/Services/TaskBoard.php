<?php

namespace App\Services;

use App\Enums\ActivityKind;
use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Support\DueView;
use App\Support\FlagFilter;
use App\Support\TaskWindow;
use App\Support\TextFold;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class TaskBoard
{
    /**
     * The tasks and reports currently on the Tasks page.
     *
     * @param  array<string, array{column: string, direction: string}>  $groupSorts
     * @return array{
     *     groups: Collection<int, TaskGroup>,
     *     reports: Collection<int, Activity>,
     *     finishedCount: int,
     *     searchMiss: bool,
     *     reportsEmpty: string
     * }
     */
    public function collect(
        string $search,
        string $timeframe,
        bool $showFinished,
        array $groupSorts,
        string $dueView = DueView::ALL,
        string $flagFilter = FlagFilter::ALL,
    ): array {
        $dueView = DueView::valid($dueView) ? $dueView : DueView::ALL;
        $flagFilter = FlagFilter::valid($flagFilter) ? $flagFilter : FlagFilter::ALL;

        $groups = TaskGroup::query()->orderBy('position')->orderBy('id')->get();

        if ($groups->isEmpty()) {
            TaskGroup::query()->create([
                'name' => 'Tasks',
                'color' => '#579bfc',
                'position' => 0,
            ]);
            $groups = TaskGroup::query()->orderBy('position')->orderBy('id')->get();
        }

        $tasks = Task::query()
            ->whereNull('parent_id')
            ->with([
                ...Task::contextRelations(),
                'children' => fn ($query) => $query->with(Task::contextRelations())->orderBy('id'),
            ])
            ->get();

        $known = $groups->pluck('id')->map(fn ($id) => (int) $id)->all();
        $ranks = collect(TaskStatus::ordered())->values()->mapWithKeys(
            fn (TaskStatus $status, int $index) => [$status->value => $index],
        );
        $fallbackId = (int) $groups->first()->id;

        $finishedCount = 0;
        $from = TaskWindow::start($timeframe);
        $touched = $this->touchedIds($from);
        $needle = TextFold::fold($search);

        $groups->each(function (TaskGroup $group) use ($tasks, $known, $ranks, $fallbackId, $from, $touched, $needle, $groupSorts, $showFinished, $dueView, $flagFilter, &$finishedCount) {
            $roots = $tasks->filter(function (Task $task) use ($group, $known, $fallbackId) {
                $groupId = $task->task_group_id === null ? null : (int) $task->task_group_id;

                if ($groupId === null || ! in_array($groupId, $known, true)) {
                    return $group->id === $fallbackId;
                }

                return $groupId === (int) $group->id;
            })->values();

            $inPeriod = $from === null
                ? $roots
                : $roots->filter(fn (Task $task) => $this->inWindow($task, $touched))->values();
            $matched = $needle === ''
                ? $inPeriod
                : $inPeriod->filter(fn (Task $task) => $this->keepForSearch($task, $needle))->values();
            $matched = $matched
                ->filter(fn (Task $task) => DueView::matches($task, $dueView))
                ->filter(fn (Task $task) => FlagFilter::matches($task, $flagFilter))
                ->values();
            $settled = $matched->filter(fn (Task $task) => $task->isSettledPastDeadline());
            $finishedCount += $settled->count();
            $visible = $showFinished
                ? $matched
                : $matched->reject(fn (Task $task) => $settled->contains($task))->values();
            $group->hidden_by_search = $needle !== '' && $matched->isEmpty();
            $group->finished_hidden = $showFinished ? 0 : $settled->count();
            $group->period_empty = $needle === '' && $from !== null && $roots->isNotEmpty() && $inPeriod->isEmpty();
            $group->setRelation('roots', $this->orderRoots($visible, $this->sortFor($groupSorts, $group->id), $ranks));
        });

        $reports = Activity::query()
            ->with(Activity::contextRelations())
            ->where('kind', ActivityKind::Movement)
            ->when($from !== null, function ($query) use ($from) {
                $query->where(function ($window) use ($from) {
                    $window->where('occurred_at', '>=', $from)
                        ->orWhere('updated_at', '>=', $from);
                });
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        if ($needle !== '') {
            $reports = $reports->filter(function (Activity $report) use ($needle) {
                return TextFold::contains(implode("\n", array_filter([
                    $report->body,
                    strip_tags((string) data_get($report->meta, 'details')),
                    ...$report->contextNames(),
                ])), $needle);
            })->values();
        }

        return [
            'groups' => $groups,
            'reports' => $reports,
            'finishedCount' => $finishedCount,
            'searchMiss' => $needle !== '' && $groups->every(fn (TaskGroup $group) => (bool) $group->hidden_by_search),
            'reportsEmpty' => $needle !== ''
                ? 'No matching reports.'
                : ($from !== null ? 'No reports in this period.' : 'No reports yet.'),
        ];
    }

    /**
     * @param  array<string, array{column: string, direction: string}>  $groupSorts
     * @return array{column: string, direction: string}|null
     */
    public function sortFor(array $groupSorts, int $groupId): ?array
    {
        $sort = $groupSorts[(string) $groupId] ?? $groupSorts[$groupId] ?? null;

        if (! is_array($sort) || ! in_array($sort['column'] ?? '', ['status', 'deadline'], true)) {
            return null;
        }

        return [
            'column' => $sort['column'],
            'direction' => ($sort['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc',
        ];
    }

    /**
     * @return Collection<int|string, int>
     */
    private function touchedIds(?CarbonInterface $from): Collection
    {
        if ($from === null) {
            return collect();
        }

        return Activity::query()
            ->where('occurred_at', '>=', $from)
            ->whereNotNull('task_id')
            ->pluck('task_id')
            ->merge(Task::query()->where('updated_at', '>=', $from)->pluck('id'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->flip();
    }

    /**
     * @param  Collection<int|string, int>  $touched
     */
    private function inWindow(Task $task, Collection $touched): bool
    {
        if ($touched->has($task->id)) {
            return true;
        }

        return $task->children->contains(fn (Task $child) => $touched->has($child->id));
    }

    private function keepForSearch(Task $task, string $needle): bool
    {
        if ($this->taskMatches($task, $needle)) {
            return true;
        }

        $children = $task->children->filter(fn (Task $child) => $this->taskMatches($child, $needle))->values();

        if ($children->isEmpty()) {
            return false;
        }

        $task->setRelation('children', $children);

        return true;
    }

    private function taskMatches(Task $task, string $needle): bool
    {
        return TextFold::contains(implode("\n", array_filter([
            $task->title,
            strip_tags((string) $task->details),
            ...$task->contextNames(),
            $task->status->label(),
        ])), $needle);
    }

    /**
     * @param  Collection<string, int>  $ranks
     * @param  array{column: string, direction: string}|null  $sort
     * @return Collection<int, Task>
     */
    private function orderRoots(Collection $roots, ?array $sort, Collection $ranks): Collection
    {
        if ($sort === null) {
            return $roots->sortBy([
                ['position', 'asc'],
                ['id', 'asc'],
            ])->values();
        }

        return $roots->sort(function (Task $left, Task $right) use ($sort, $ranks) {
            if ($sort['column'] === 'deadline') {
                $leftMissing = $left->deadline_at === null;
                $rightMissing = $right->deadline_at === null;

                if ($leftMissing !== $rightMissing) {
                    return $leftMissing <=> $rightMissing;
                }

                $compared = ($left->deadline_at?->getTimestamp() ?? 0) <=> ($right->deadline_at?->getTimestamp() ?? 0);
            } else {
                $compared = ($ranks[$left->status->value] ?? 99) <=> ($ranks[$right->status->value] ?? 99);
            }

            if ($sort['direction'] === 'desc') {
                $compared = -$compared;
            }

            return $compared !== 0 ? $compared : ($left->id <=> $right->id);
        })->values();
    }
}
