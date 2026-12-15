<?php

namespace App\Services;

use App\Enums\ActivityKind;
use App\Models\Activity;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ActivityQuery
{
    public function __construct(
        public ?CarbonInterface $from = null,
        public ?CarbonInterface $to = null,
        public ?int $categoryId = null,
        public ?int $projectId = null,
        public ?int $topicId = null,
        public ?string $kind = null,
        public ?string $search = null,
        public ?array $taskGroupIds = null,
    ) {}

    public function builder(): Builder
    {
        return Activity::query()
            ->with([...Activity::contextRelations(), 'task'])
            ->when($this->from, fn (Builder $query) => $query->where('occurred_at', '>=', $this->from))
            ->when($this->to, fn (Builder $query) => $query->where('occurred_at', '<=', $this->to))
            ->when($this->categoryId, fn (Builder $query) => $this->whereTag($query, 'categories', 'category_id', $this->categoryId))
            ->when($this->projectId, fn (Builder $query) => $this->whereTag($query, 'projects', 'project_id', $this->projectId))
            ->when($this->topicId, fn (Builder $query) => $this->whereTag($query, 'topics', 'topic_id', $this->topicId))
            ->when($this->kind, fn (Builder $query) => $query->where('kind', $this->kind))
            ->when($this->search, function (Builder $query) {
                $term = str_replace(['%', '_'], ['\\%', '\\_'], $this->search);

                $query->where('body', 'like', '%'.$term.'%');
            })
            ->when($this->taskGroupIds !== null, function (Builder $query) {
                $ids = $this->taskGroupIds;

                $query->where(function (Builder $inner) use ($ids) {
                    $inner->whereNull('task_id')
                        ->orWhereHas('task', fn (Builder $task) => $task->inGroups($ids));
                });
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');
    }

    private function whereTag(Builder $query, string $relation, string $column, int $id): void
    {
        $query->where(function (Builder $inner) use ($relation, $column, $id) {
            $inner->where($column, $id)
                ->orWhereHas($relation, fn (Builder $tags) => $tags->whereKey($id));
        });
    }

    /**
     * Newly opened tasks and real status changes. Title-only edits stay out.
     *
     * @return Collection<int, Activity>
     */
    public function statusMovements(int $limit): Collection
    {
        $created = $this->builder()
            ->where('kind', ActivityKind::TaskCreated)
            ->limit($limit)
            ->get();

        $changed = $this->builder()
            ->where('kind', ActivityKind::TaskUpdated)
            ->whereNotNull('meta->changes->status->to')
            ->limit($limit)
            ->get();

        return $created
            ->concat($changed)
            ->sortBy([
                ['occurred_at', 'desc'],
                ['id', 'desc'],
            ])
            ->take($limit)
            ->values();
    }

    /**
     * One line per task: the latest open or status change inside the range.
     *
     * @return Collection<int, Activity>
     */
    public function latestStatusMovements(int $limit): Collection
    {
        return $this->statusMovements(max($limit * 8, 40))
            ->unique(fn (Activity $activity) => $activity->task_id ?? 'activity-'.$activity->id)
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, Activity>
     */
    public function reports(int $limit): Collection
    {
        return $this->builder()
            ->where('kind', ActivityKind::Movement)
            ->limit($limit)
            ->get();
    }

    /**
     * @return array{0: ?CarbonInterface, 1: ?CarbonInterface}
     */
    public static function preset(string $preset): array
    {
        $now = now();

        return match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week' => [$now->copy()->startOfWeek(Carbon::MONDAY), $now->copy()->endOfWeek(Carbon::SUNDAY)],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'last14' => [$now->copy()->startOfDay()->subDays(13), $now->copy()->endOfDay()],
            'last30' => [$now->copy()->startOfDay()->subDays(29), $now->copy()->endOfDay()],
            'last365' => [$now->copy()->startOfDay()->subDays(364), $now->copy()->endOfDay()],
            'all' => [null, null],
            default => [$now->copy()->startOfDay()->subDays(6), $now->copy()->endOfDay()],
        };
    }
}
