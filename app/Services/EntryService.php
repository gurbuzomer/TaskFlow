<?php

namespace App\Services;

use App\Enums\ActivityKind;
use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Topic;
use App\Support\RichText;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EntryService
{
    public function recordTask(
        string $body,
        CarbonInterface $occurredAt,
        int|array|null $categoryId,
        int|array|null $projectId,
        int|array|null $topicId,
        ?CarbonInterface $deadline,
        ?int $parentId = null,
        ?string $note = null,
        ?int $taskGroupId = null,
    ): Activity {
        $categoryIds = $this->idList($categoryId);
        $projectIds = $this->idList($projectId);
        $topicIds = $this->idList($topicId);
        $this->assertTagIds($categoryIds, $projectIds, $topicIds);
        $note = RichText::clean($note);

        return DB::transaction(function () use ($body, $occurredAt, $categoryIds, $projectIds, $topicIds, $deadline, $parentId, $note, $taskGroupId) {
            $default = app(StatusCatalog::class)->defaultOpen();
            $attributes = [
                'parent_id' => $parentId,
                'title' => $body,
                'details' => $note !== '' ? $note : null,
                'status' => $default,
                'category_id' => $categoryIds[0] ?? null,
                'project_id' => $projectIds[0] ?? null,
                'topic_id' => $topicIds[0] ?? null,
                'started_at' => $occurredAt,
                'deadline_at' => $deadline,
            ];

            if ($parentId === null) {
                $groupId = $taskGroupId !== null && TaskGroup::query()->whereKey($taskGroupId)->exists()
                    ? $taskGroupId
                    : TaskGroup::defaultId();
                $attributes['task_group_id'] = $groupId;
                $attributes['position'] = ((int) Task::query()
                    ->where('task_group_id', $groupId)
                    ->whereNull('parent_id')
                    ->max('position')) + 1;
            }

            $task = Task::query()->create($attributes);
            $task->syncContextTags($categoryIds, $projectIds, $topicIds);
            $task->syncPeopleFromText($body, (string) $note);

            $activity = Activity::query()->create([
                'body' => $body,
                'kind' => ActivityKind::TaskCreated,
                'occurred_at' => $occurredAt,
                'category_id' => $categoryIds[0] ?? null,
                'project_id' => $projectIds[0] ?? null,
                'topic_id' => $topicIds[0] ?? null,
                'task_id' => $task->id,
                'meta' => array_filter([
                    'status' => $default->value,
                    'deadline_at' => $deadline?->toDateTimeString(),
                    'details' => $note !== '' ? $note : null,
                ]),
            ]);
            $activity->syncContextTags($categoryIds, $projectIds, $topicIds);
            $activity->syncPeopleFromText($body, (string) $note);

            return $activity;
        });
    }

    public function recordMovement(
        string $body,
        CarbonInterface $occurredAt,
        int|array|null $categoryId,
        int|array|null $projectId,
        int|array|null $topicId,
        ?int $taskId,
        ?string $note = null,
    ): Activity {
        $task = $taskId ? Task::query()->find($taskId) : null;
        [$categoryIds, $projectIds, $topicIds] = $this->reportContext(
            $this->idList($categoryId),
            $this->idList($projectId),
            $this->idList($topicId),
            $task,
        );
        $note = RichText::clean($note);

        $activity = Activity::query()->create([
            'body' => $body,
            'kind' => ActivityKind::Movement,
            'occurred_at' => $occurredAt,
            'category_id' => $categoryIds[0] ?? null,
            'project_id' => $projectIds[0] ?? null,
            'topic_id' => $topicIds[0] ?? null,
            'task_id' => $task?->id,
            'meta' => array_filter([
                'details' => $note !== '' ? $note : null,
            ]),
        ]);
        $activity->syncContextTags($categoryIds, $projectIds, $topicIds);
        $activity->syncPeopleFromText($body, (string) $note);

        return $activity;
    }

    public function updateMovement(
        Activity $activity,
        string $body,
        CarbonInterface $occurredAt,
        int|array|null $categoryId,
        int|array|null $projectId,
        int|array|null $topicId,
        ?int $taskId,
        ?string $note = null,
    ): Activity {
        $this->guardMovement($activity);

        $task = $taskId ? Task::query()->find($taskId) : null;
        [$categoryIds, $projectIds, $topicIds] = $this->reportContext(
            $this->idList($categoryId),
            $this->idList($projectId),
            $this->idList($topicId),
            $task,
        );
        $note = RichText::clean($note);
        $meta = $activity->meta ?? [];

        if ($note === '') {
            unset($meta['details']);
        } else {
            $meta['details'] = $note;
        }

        $activity->update([
            'body' => trim($body),
            'occurred_at' => $occurredAt,
            'task_id' => $task?->id,
            'meta' => $meta,
        ]);
        $activity->syncContextTags($categoryIds, $projectIds, $topicIds);
        $activity->syncPeopleFromText($body, (string) $note);

        return $activity;
    }

    public function deleteMovement(Activity $activity): void
    {
        $this->guardMovement($activity);
        $activity->delete();
    }

    private function guardMovement(Activity $activity): void
    {
        if ($activity->kind !== ActivityKind::Movement) {
            throw ValidationException::withMessages([
                'report' => 'Only a report can be changed.',
            ]);
        }
    }

    /**
     * @param  list<int>  $categoryIds
     * @param  list<int>  $projectIds
     * @param  list<int>  $topicIds
     * @return array{0: list<int>, 1: list<int>, 2: list<int>}
     */
    private function reportContext(array $categoryIds, array $projectIds, array $topicIds, ?Task $task): array
    {
        if ($task && $categoryIds === [] && $projectIds === [] && $topicIds === []) {
            $categoryIds = $task->contextIds('categories', 'category_id');
            $projectIds = $task->contextIds('projects', 'project_id');
            $topicIds = $task->contextIds('topics', 'topic_id');
        }

        if ($categoryIds === [] && $projectIds === [] && $topicIds === []) {
            throw ValidationException::withMessages([
                'context' => 'Pick a context or a task for this report.',
            ]);
        }

        $this->assertTagIds($categoryIds, $projectIds, $topicIds);

        return [$categoryIds, $projectIds, $topicIds];
    }

    /**
     * @param  list<int>  $categoryIds
     * @param  list<int>  $projectIds
     * @param  list<int>  $topicIds
     */
    private function assertTagIds(array $categoryIds, array $projectIds, array $topicIds): void
    {
        $this->assertIds('categories', $categoryIds);
        $this->assertIds('projects', $projectIds);
        $this->assertIds('topics', $topicIds);
    }

    /**
     * @param  list<int>  $ids
     */
    private function assertIds(string $table, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $found = DB::table($table)->whereIn('id', $ids)->count();

        if ($found !== count($ids)) {
            throw ValidationException::withMessages([
                'context' => 'That choice is not available.',
            ]);
        }
    }

    public function revise(
        Task $task,
        string $title,
        TaskStatus $status,
        ?CarbonInterface $deadline,
        bool $deadlineTouched,
        CarbonInterface $occurredAt,
        ?string $note = null,
        int|array|null $categoryId = null,
        int|array|null $projectId = null,
        int|array|null $topicId = null,
        bool $contextTouched = false,
    ): ?Activity {
        $diff = [];
        $title = trim($title);
        $tagsChanged = false;
        $categoryIds = [];
        $projectIds = [];
        $topicIds = [];

        if ($title !== $task->title) {
            $diff['title'] = ['from' => $task->title, 'to' => $title];
            $task->title = $title;
        }

        if ($status !== $task->status) {
            $diff['status'] = [
                'from' => $task->status->value,
                'to' => $status->value,
            ];
            $task->status = $status;

            $catalog = app(StatusCatalog::class);

            if ($catalog->completes($status)) {
                $task->completed_at = $occurredAt;
                $task->cancelled_at = null;
            } elseif ($catalog->cancels($status)) {
                $task->cancelled_at = $occurredAt;
                $task->completed_at = null;
            } else {
                $task->completed_at = null;
                $task->cancelled_at = null;
            }
        }

        if ($contextTouched) {
            $categoryIds = $this->idList($categoryId);
            $projectIds = $this->idList($projectId);
            $topicIds = $this->idList($topicId);
            $this->assertTagIds($categoryIds, $projectIds, $topicIds);

            if ($categoryIds === []) {
                throw ValidationException::withMessages([
                    'categoryIds' => 'Choose a category.',
                ]);
            }

            $currentCategories = $task->contextIds('categories', 'category_id');
            $currentProjects = $task->contextIds('projects', 'project_id');
            $currentTopics = $task->contextIds('topics', 'topic_id');

            if (! $this->sameIds($currentCategories, $categoryIds)) {
                $diff['category'] = [
                    'from' => $this->tagLabel(Category::class, $currentCategories),
                    'to' => $this->tagLabel(Category::class, $categoryIds),
                ];
                $tagsChanged = true;
            }

            if (! $this->sameIds($currentProjects, $projectIds)) {
                $diff['project'] = [
                    'from' => $this->tagLabel(Project::class, $currentProjects),
                    'to' => $this->tagLabel(Project::class, $projectIds),
                ];
                $tagsChanged = true;
            }

            if (! $this->sameIds($currentTopics, $topicIds)) {
                $diff['topic'] = [
                    'from' => $this->tagLabel(Topic::class, $currentTopics),
                    'to' => $this->tagLabel(Topic::class, $topicIds),
                ];
                $tagsChanged = true;
            }
        }

        if ($deadlineTouched) {
            $previous = $task->deadline_at?->toDateTimeString();
            $next = $deadline?->toDateTimeString();

            if ($previous !== $next) {
                $diff['deadline_at'] = ['from' => $previous, 'to' => $next];
                $task->deadline_at = $deadline;
            }
        }

        $detailsChanged = false;

        if ($note !== null) {
            $incoming = RichText::clean($note);
            $current = RichText::clean((string) $task->details);

            if ($incoming !== $current) {
                $detailsChanged = true;
                $task->details = $incoming !== '' ? $incoming : null;
                $diff['details'] = ['to' => $incoming !== ''];
            }
        }

        if ($diff === [] && ! $detailsChanged) {
            return null;
        }

        if ($tagsChanged) {
            $task->syncContextTags($categoryIds, $projectIds, $topicIds);
        } else {
            $task->save();
        }

        if (isset($diff['title']) || $detailsChanged) {
            $task->syncPeopleFromText($task->title, (string) $task->details);
        }

        $activity = Activity::query()->create([
            'body' => $this->summarize($diff),
            'kind' => ActivityKind::TaskUpdated,
            'occurred_at' => $occurredAt,
            'category_id' => $task->category_id,
            'project_id' => $task->project_id,
            'topic_id' => $task->topic_id,
            'task_id' => $task->id,
            'meta' => array_filter([
                'status' => $task->status->value,
                'changes' => $diff,
                'details' => $detailsChanged && $task->details ? $task->details : null,
            ]),
        ]);
        $activity->syncContextTags(
            $task->contextIds('categories', 'category_id'),
            $task->contextIds('projects', 'project_id'),
            $task->contextIds('topics', 'topic_id'),
        );
        $activity->syncPeopleFromText($activity->body, (string) ($task->details ?? ''));

        return $activity;
    }

    /**
     * @param  array<string, array{from: mixed, to: mixed}>  $diff
     */
    private function summarize(array $diff): string
    {
        $parts = [];

        if (isset($diff['title'])) {
            $parts[] = 'Title updated: '.$diff['title']['to'];
        }

        if (isset($diff['status'])) {
            $from = TaskStatus::from($diff['status']['from'])->label();
            $to = TaskStatus::from($diff['status']['to'])->label();
            $parts[] = "{$from} → {$to}";
        }

        foreach (['category' => 'Category', 'project' => 'Project', 'topic' => 'Topic'] as $key => $label) {
            if (! isset($diff[$key])) {
                continue;
            }

            $from = $diff[$key]['from'] ?: '—';
            $to = $diff[$key]['to'] ?: '—';
            $parts[] = "{$label}: {$from} → {$to}";
        }

        if (isset($diff['deadline_at'])) {
            $parts[] = $diff['deadline_at']['to']
                ? 'Deadline: '.$diff['deadline_at']['to']
                : 'Deadline removed';
        }

        if (isset($diff['details'])) {
            $parts[] = $diff['details']['to'] ? 'Details updated' : 'Details removed';
        }

        return implode(' · ', $parts);
    }

    /**
     * @return list<int>
     */
    private function idList(int|array|null $value): array
    {
        if ($value === null) {
            return [];
        }

        $raw = is_array($value) ? $value : [$value];
        $ids = [];

        foreach ($raw as $id) {
            $id = (int) $id;

            if ($id > 0 && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param  list<int>  $left
     * @param  list<int>  $right
     */
    private function sameIds(array $left, array $right): bool
    {
        $left = $this->idList($left);
        $right = $this->idList($right);
        sort($left);
        sort($right);

        return $left === $right;
    }

    /**
     * @param  class-string<Category|Project|Topic>  $model
     * @param  list<int>  $ids
     */
    private function tagLabel(string $model, array $ids): ?string
    {
        if ($ids === []) {
            return null;
        }

        $label = $model::query()->whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ');

        return $label === '' ? null : $label;
    }
}
