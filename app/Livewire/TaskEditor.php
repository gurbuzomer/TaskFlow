<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Livewire\Concerns\CreatesMentions;
use App\Models\Category;
use App\Models\Person;
use App\Models\Project;
use App\Models\Task;
use App\Models\Topic;
use Illuminate\Validation\Rule;
use App\Services\ContextCatalog;
use App\Services\EntryService;
use Carbon\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;

class TaskEditor extends Component
{
    use CreatesMentions;

    public bool $show = false;

    public ?int $taskId = null;

    public string $title = '';

    public string $status = 'todo';

    public string $categoryId = '';

    public string $projectId = '';

    public string $topicId = '';

    public string $deadlineDate = '';

    public string $deadlineTime = '';

    public string $note = '';

    public string $occurredDate = '';

    public string $occurredTime = '';

    #[On('edit-task')]
    public function open(int $taskId): void
    {
        $task = Task::query()->findOrFail($taskId);
        $now = now();

        $this->taskId = $task->id;
        $this->title = $task->title;
        $this->status = $task->status->value;
        $this->categoryId = (string) $task->category_id;
        $this->projectId = $task->project_id ? (string) $task->project_id : '';
        $this->topicId = $task->topic_id ? (string) $task->topic_id : '';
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
            'categoryId' => $this->categoryId !== '' ? $this->categoryId : null,
            'projectId' => $this->projectId !== '' ? $this->projectId : null,
            'topicId' => $this->topicId !== '' ? $this->topicId : null,
        ], [
            'title' => ['required', 'string', 'max:500'],
            'status' => ['required', Rule::in(TaskStatus::values())],
            'deadlineDate' => ['nullable', 'date'],
            'deadlineTime' => ['nullable', 'date_format:H:i'],
            'occurredDate' => ['required', 'date'],
            'occurredTime' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:20000'],
            'categoryId' => ['required', 'integer', Rule::exists('categories', 'id')],
            'projectId' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'topicId' => ['nullable', 'integer', Rule::exists('topics', 'id')],
        ], [
            'title.required' => 'A title is required.',
            'categoryId.required' => 'Choose a category.',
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
            (int) $this->categoryId,
            $this->projectId !== '' ? (int) $this->projectId : null,
            $this->topicId !== '' ? (int) $this->topicId : null,
            true,
        );

        $this->close();
        $this->dispatch('tasks-changed');
    }

    public function render()
    {
        return view('livewire.task-editor', [
            'categories' => Category::query()
                ->where(function ($query) {
                    $query->where('is_active', true);
                    if ($this->categoryId !== '') {
                        $query->orWhere('id', $this->categoryId);
                    }
                })
                ->orderBy('name')
                ->get(),
            'projects' => Project::query()
                ->with('category')
                ->where(function ($query) {
                    $query->where('is_active', true);
                    if ($this->projectId !== '') {
                        $query->orWhere('id', $this->projectId);
                    }
                })
                ->orderBy('name')
                ->get(),
            'topics' => Topic::query()
                ->with('category')
                ->where(function ($query) {
                    $query->where('is_active', true);
                    if ($this->topicId !== '') {
                        $query->orWhere('id', $this->topicId);
                    }
                })
                ->orderBy('name')
                ->get(),
            'mentionPeople' => Person::catalog(),
            'mentionContexts' => app(ContextCatalog::class)->mentionCatalog(),
        ]);
    }
}
