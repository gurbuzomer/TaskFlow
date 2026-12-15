<?php

namespace App\Livewire\Concerns;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Services\EntryService;
use App\Services\StatusCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;

trait ManagesTasks
{
    /** @var list<int> */
    public array $undoTaskIds = [];

    public string $undoNotice = '';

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
        $this->setTaskPriority($taskId, $critical ? TaskPriority::Critical->value : TaskPriority::Normal->value);
    }

    public function setTaskPriority(int $taskId, string $priority): void
    {
        $next = TaskPriority::tryFrom($priority);

        if ($next === null) {
            return;
        }

        $task = Task::query()->findOrFail($taskId);

        if ($task->priority === $next) {
            return;
        }

        $task->priority = $next;
        $task->save();
    }

    public function deleteTask(int $taskId): void
    {
        $task = Task::query()->with('children')->findOrFail($taskId);

        $ids = [(int) $task->id];

        foreach ($task->children as $child) {
            $ids[] = (int) $child->id;
        }

        DB::transaction(function () use ($task) {
            foreach ($task->children as $child) {
                $child->delete();
            }

            $task->delete();
        });

        $this->undoTaskIds = $ids;
        $this->undoNotice = count($ids) > 1
            ? 'Task and sub-tasks deleted.'
            : 'Task deleted.';
        $this->dispatch('tasks-changed');
    }

    public function undoDeleteTask(): void
    {
        if ($this->undoTaskIds === []) {
            return;
        }

        Task::withTrashed()
            ->whereIn('id', $this->undoTaskIds)
            ->restore();

        $this->undoTaskIds = [];
        $this->undoNotice = '';
        $this->dispatch('tasks-changed');
    }

    public function dismissUndo(): void
    {
        $this->undoTaskIds = [];
        $this->undoNotice = '';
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
