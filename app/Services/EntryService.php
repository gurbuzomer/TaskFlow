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
        int $categoryId,
        ?int $projectId,
        ?int $topicId,
        ?CarbonInterface $deadline,
        ?int $parentId = null,
        ?string $note = null,
        ?int $taskGroupId = null,
    ): Activity {
        $this->assertTopic($topicId);
        $note = RichText::clean($note);

        return DB::transaction(function () use ($body, $occurredAt, $categoryId, $projectId, $topicId, $deadline, $parentId, $note, $taskGroupId) {
            $default = app(StatusCatalog::class)->defaultOpen();
            $attributes = [
                'parent_id' => $parentId,
                'title' => $body,
                'details' => $note !== '' ? $note : null,
                'status' => $default,
                'category_id' => $categoryId,
                'project_id' => $projectId,
                'topic_id' => $topicId,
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

            return Activity::query()->create([
                'body' => $body,
                'kind' => ActivityKind::TaskCreated,
                'occurred_at' => $occurredAt,
                'category_id' => $categoryId,
                'project_id' => $projectId,
                'topic_id' => $topicId,
                'task_id' => $task->id,
                'meta' => array_filter([
                    'status' => $default->value,
                    'deadline_at' => $deadline?->toDateTimeString(),
                    'details' => $note !== '' ? $note : null,
                ]),
            ]);
        });
    }

    public function recordMovement(
        string $body,
        CarbonInterface $occurredAt,
        ?int $categoryId,
        ?int $projectId,
        ?int $topicId,
        ?int $taskId,
        ?string $note = null,
    ): Activity {
        $task = $taskId ? Task::query()->find($taskId) : null;
        [$categoryId, $projectId, $topicId] = $this->reportContext($categoryId, $projectId, $topicId, $task);
        $note = RichText::clean($note);

        return Activity::query()->create([
            'body' => $body,
            'kind' => ActivityKind::Movement,
            'occurred_at' => $occurredAt,
            'category_id' => $categoryId,
            'project_id' => $projectId,
            'topic_id' => $topicId,
            'task_id' => $task?->id,
            'meta' => array_filter([
                'details' => $note !== '' ? $note : null,
            ]),
        ]);
    }

    public function updateMovement(
        Activity $activity,
        string $body,
        CarbonInterface $occurredAt,
        ?int $categoryId,
        ?int $projectId,
        ?int $topicId,
        ?int $taskId,
        ?string $note = null,
    ): Activity {
        $this->guardMovement($activity);

        $task = $taskId ? Task::query()->find($taskId) : null;
        [$categoryId, $projectId, $topicId] = $this->reportContext($categoryId, $projectId, $topicId, $task);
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
            'category_id' => $categoryId,
            'project_id' => $projectId,
            'topic_id' => $topicId,
            'task_id' => $task?->id,
            'meta' => $meta,
        ]);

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
     * @return array{0: ?int, 1: ?int, 2: ?int}
     */
    private function reportContext(?int $categoryId, ?int $projectId, ?int $topicId, ?Task $task): array
    {
        if ($task && $categoryId === null && $projectId === null && $topicId === null) {
            $categoryId = $task->category_id;
            $projectId = $task->project_id;
            $topicId = $task->topic_id;
        }

        if ($categoryId === null && $projectId === null && $topicId === null) {
            throw ValidationException::withMessages([
                'context' => 'Pick a context or a task for this report.',
            ]);
        }

        $this->assertTopic($topicId);

        return [$categoryId, $projectId, $topicId];
    }

    private function assertTopic(?int $topicId): void
    {
        if ($topicId === null) {
            return;
        }

        $topic = Topic::query()->find($topicId);

        if ($topic === null) {
            throw ValidationException::withMessages([
                'topicId' => 'That topic is not available.',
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
        ?int $categoryId = null,
        ?int $projectId = null,
        ?int $topicId = null,
        bool $contextTouched = false,
    ): ?Activity {
        $diff = [];
        $title = trim($title);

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
            $task->loadMissing(['category', 'project', 'topic']);
            $category = Category::query()->find($categoryId);
            $project = $projectId ? Project::query()->find($projectId) : null;
            $topic = $topicId ? Topic::query()->find($topicId) : null;

            if ($category === null) {
                throw ValidationException::withMessages([
                    'categoryId' => 'Choose a category.',
                ]);
            }

            $this->assertTopic($topic?->id);

            if ((int) $task->category_id !== (int) $category->id) {
                $diff['category'] = ['from' => $task->category?->name, 'to' => $category->name];
                $task->category_id = $category->id;
            }

            $nextProjectId = $project?->id;
            if ((int) $task->project_id !== (int) $nextProjectId) {
                $diff['project'] = ['from' => $task->project?->name, 'to' => $project?->name];
                $task->project_id = $nextProjectId;
            }

            $nextTopicId = $topic?->id;
            if ((int) $task->topic_id !== (int) $nextTopicId) {
                $diff['topic'] = ['from' => $task->topic?->name, 'to' => $topic?->name];
                $task->topic_id = $nextTopicId;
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

        $task->save();

        return Activity::query()->create([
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
}
