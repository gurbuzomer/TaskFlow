<?php

namespace App\Livewire\Concerns;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Services\EntryService;
use App\Services\StatusCatalog;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;

trait ManagesTasks
{
    #[On('tasks-changed')]
    public function refreshAfterTaskChange(): void {}

    public function setTaskStatus(int $taskId, string $status): void
    {
        $next = TaskStatus::tryFrom($status);

        if ($next === null || ! app(StatusCatalog::class)->contains($next)) {
            return;
        }

        $this->changeTaskStatus($taskId, $next);
    }

    protected function changeTaskStatus(int $taskId, TaskStatus $status): void
    {
        $task = Task::query()->findOrFail($taskId);

        if ($task->status === $status) {
            return;
        }

        app(EntryService::class)->revise(
            $task,
            $task->title,
            $status,
            $task->deadline_at,
            false,
            now(),
        );
    }

    public function setTaskCritical(int $taskId, bool $critical): void
    {
        $task = Task::query()->findOrFail($taskId);

        if ($task->is_critical === $critical) {
            return;
        }

        $task->is_critical = $critical;
        $task->save();
    }

    public function createSubtask(int $parentId, string $title): void
    {
        $title = trim($title);
        $parent = Task::query()->find($parentId);

        if ($parent === null || $parent->parent_id !== null) {
            throw ValidationException::withMessages([
                'subtask' => 'A sub-task can only be added to a task.',
            ]);
        }

        if ($title === '' || mb_strlen($title) > 500) {
            throw ValidationException::withMessages([
                'subtask' => 'A sub-task title is required.',
            ]);
        }

        app(EntryService::class)->recordTask(
            $title,
            now(),
            $parent->contextIds('categories', 'category_id'),
            $parent->contextIds('projects', 'project_id'),
            $parent->contextIds('topics', 'topic_id'),
            null,
            $parent->id,
        );
    }
}
