<?php

namespace App\Livewire;

use App\Enums\ActivityKind;
use App\Enums\TaskStatus;
use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\SelectsContext;
use App\Models\Activity;
use App\Models\Person;
use App\Models\Task;
use App\Services\ContextCatalog;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class ReportEditor extends Component
{
    use CreatesMentions;
    use SelectsContext;

    public bool $show = false;

    public ?int $reportId = null;

    public string $body = '';

    public string $note = '';

    public string $occurredDate = '';

    public string $occurredTime = '';

    public string $context = '';

    public string $contextQuery = '';

    /** @var list<string> */
    public array $categoryIds = [];

    /** @var list<string> */
    public array $projectIds = [];

    /** @var list<string> */
    public array $topicIds = [];

    public string $taskQuery = '';

    public ?int $taskId = null;

    #[On('edit-report')]
    public function open(int $reportId): void
    {
        $report = Activity::query()->with([...Activity::contextRelations(), 'task'])->findOrFail($reportId);
        $this->guardReport($report);

        $this->reportId = $report->id;
        $this->body = $report->body;
        $this->note = (string) data_get($report->meta, 'details', '');
        $this->occurredDate = $report->occurred_at->format('Y-m-d');
        $this->occurredTime = $report->occurred_at->format('H:i');
        $this->categoryIds = array_map('strval', $report->contextIds('categories', 'category_id'));
        $this->projectIds = array_map('strval', $report->contextIds('projects', 'project_id'));
        $this->topicIds = array_map('strval', $report->contextIds('topics', 'topic_id'));
        $this->context = '';
        $this->contextQuery = '';
        $this->taskId = $report->task_id;
        $this->taskQuery = '';
        $this->resetErrorBag();
        $this->show = true;
    }

    #[On('delete-report')]
    public function delete(int $reportId): void
    {
        $report = Activity::query()->findOrFail($reportId);
        app(EntryService::class)->deleteMovement($report);

        if ($this->reportId === $reportId) {
            $this->close();
        }

        $this->dispatch('tasks-changed');
    }

    public function clearContext(): void
    {
        $this->context = '';
        $this->categoryIds = [];
        $this->projectIds = [];
        $this->topicIds = [];
    }

    public function chooseTask(int $taskId): void
    {
        $this->taskId = $taskId;
        $this->taskQuery = '';
    }

    public function clearTask(): void
    {
        $this->taskId = null;
    }

    public function close(): void
    {
        $this->show = false;
        $this->reportId = null;
    }

    public function save(): void
    {
        $this->applyMentionContext($this->body);

        $this->validate([
            'body' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:20000'],
            'occurredDate' => ['required', 'date'],
            'occurredTime' => ['required', 'date_format:H:i'],
        ], [
            'body.required' => 'An entry is required.',
            'body.max' => 'An entry can be at most 500 characters.',
            'occurredDate.required' => 'A date is required.',
            'occurredTime.required' => 'A time is required.',
        ]);

        $categoryIds = $this->selectedIds($this->categoryIds);
        $projectIds = $this->selectedIds($this->projectIds);
        $topicIds = $this->selectedIds($this->topicIds);

        if (! $this->taskId && $categoryIds === [] && $projectIds === [] && $topicIds === [] && $this->context === '') {
            throw ValidationException::withMessages([
                'context' => 'Choose a category, project, or topic.',
            ]);
        }

        $report = Activity::query()->findOrFail($this->reportId);

        app(EntryService::class)->updateMovement(
            $report,
            trim($this->body),
            Carbon::parse($this->occurredDate.' '.$this->occurredTime),
            $categoryIds,
            $projectIds,
            $topicIds,
            $this->taskId,
            $this->note,
        );

        $this->close();
        $this->dispatch('tasks-changed');
    }

    #[Computed]
    public function taskChoices()
    {
        if (trim($this->taskQuery) === '') {
            return collect();
        }

        return Task::query()
            ->whereIn('status', TaskStatus::activeValues())
            ->where('title', 'like', '%'.$this->taskQuery.'%')
            ->orderByDesc('started_at')
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function linkedTask(): ?Task
    {
        return $this->taskId ? Task::query()->find($this->taskId) : null;
    }

    public function render()
    {
        return view('livewire.report-editor', [
            'mentionPeople' => Person::catalog(),
            'mentionContexts' => app(ContextCatalog::class)->mentionCatalog(),
        ]);
    }

    private function guardReport(Activity $report): void
    {
        if ($report->kind !== ActivityKind::Movement) {
            abort(404);
        }
    }

}
