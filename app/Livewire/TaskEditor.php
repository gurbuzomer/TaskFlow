<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\SelectsContext;
use App\Models\Person;
use App\Models\Task;
use Illuminate\Validation\Rule;
use App\Services\ContextCatalog;
use App\Services\EntryService;
use Carbon\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;

class TaskEditor extends Component
{
    use CreatesMentions;
    use SelectsContext;

    public bool $show = false;

    public ?int $taskId = null;

    public string $title = '';

    public string $status = 'todo';

    /** @var list<string> */
    public array $categoryIds = [];

    /** @var list<string> */
    public array $projectIds = [];

    /** @var list<string> */
    public array $topicIds = [];

    public string $context = '';

    public string $contextQuery = '';

    public string $deadlineDate = '';

    public string $deadlineTime = '';

    public string $note = '';

    public string $occurredDate = '';

    public string $occurredTime = '';

    #[On('edit-task')]
    public function open(int $taskId): void
    {
        $task = Task::query()->with(Task::contextRelations())->findOrFail($taskId);
        $now = now();

        $this->taskId = $task->id;
        $this->title = $task->title;
        $this->status = $task->status->value;
        $this->categoryIds = array_map('strval', $task->contextIds('categories', 'category_id'));
        $this->projectIds = array_map('strval', $task->contextIds('projects', 'project_id'));
        $this->topicIds = array_map('strval', $task->contextIds('topics', 'topic_id'));
        $this->context = '';
        $this->contextQuery = '';
        $this->deadlineDate = $task->deadline_at?->format('Y-m-d') ?? '';
        $this->deadlineTime = $task->deadline_at?->format('H:i') ?? '';
        $this->note = (string) ($task->details ?? '');
        $this->occurredDate = $now->format('Y-m-d');
        $this->occurredTime = $now->format('H:i');
        $this->show = true;
    }

    public function close(): void
    {
        $this->show = false;
        $this->taskId = null;
    }

    public function save(): void
    {
        validator([
            'title' => $this->title,
            'status' => $this->status,
            'deadlineDate' => $this->deadlineDate !== '' ? $this->deadlineDate : null,
            'deadlineTime' => $this->deadlineTime !== '' ? $this->deadlineTime : null,
            'occurredDate' => $this->occurredDate,
            'occurredTime' => $this->occurredTime,
            'note' => $this->note !== '' ? $this->note : null,
            'categoryIds' => $this->categoryIds,
            'projectIds' => $this->projectIds,
            'topicIds' => $this->topicIds,
        ], [
            'title' => ['required', 'string', 'max:500'],
            'status' => ['required', Rule::in(TaskStatus::values())],
            'deadlineDate' => ['nullable', 'date'],
            'deadlineTime' => ['nullable', 'date_format:H:i'],
            'occurredDate' => ['required', 'date'],
            'occurredTime' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:20000'],
            'categoryIds' => ['required', 'array', 'min:1'],
            'categoryIds.*' => ['integer', Rule::exists('categories', 'id')],
            'projectIds' => ['array'],
            'projectIds.*' => ['integer', Rule::exists('projects', 'id')],
            'topicIds' => ['array'],
            'topicIds.*' => ['integer', Rule::exists('topics', 'id')],
        ], [
            'title.required' => 'A title is required.',
            'categoryIds.required' => 'Choose a category.',
            'categoryIds.min' => 'Choose a category.',
        ])->validate();

        $task = Task::query()->findOrFail($this->taskId);
        $deadline = $this->deadlineDate !== ''
            ? Carbon::parse($this->deadlineDate.' '.($this->deadlineTime !== '' ? $this->deadlineTime : '18:00'))
            : null;

        app(EntryService::class)->revise(
            $task,
            $this->title,
            TaskStatus::from($this->status),
            $deadline,
            true,
            Carbon::parse($this->occurredDate.' '.$this->occurredTime),
            $this->note,
            $this->selectedIds($this->categoryIds),
            $this->selectedIds($this->projectIds),
            $this->selectedIds($this->topicIds),
            true,
        );

        $this->close();
        $this->dispatch('tasks-changed');
    }

    public function render()
    {
        return view('livewire.task-editor', [
            'mentionPeople' => Person::catalog(),
            'mentionContexts' => app(ContextCatalog::class)->mentionCatalog(),
        ]);
    }
}
