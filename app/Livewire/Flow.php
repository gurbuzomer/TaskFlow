<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\ManagesTasks;
use App\Livewire\Concerns\SelectsContext;
use App\Mail\TaskBoardExport;
use App\Models\Category;
use App\Models\Person;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Services\ContextCatalog;
use App\Services\EntryService;
use App\Services\TaskBoard;
use App\Services\TaskExport;
use App\Support\DueView;
use App\Support\FlagFilter;
use App\Support\TaskWindow;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Tasks')]
class Flow extends Component
{
    use CreatesMentions;
    use ManagesTasks;
    use SelectsContext;

    public string $body = '';

    public string $note = '';

    public string $lineType = 'task';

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

    public string $deadlineDate = '';

    public string $deadlineTime = '';

    public string $taskQuery = '';

    public ?int $taskId = null;

    public bool $creating = false;

    public string $createType = 'category';

    public string $createName = '';

    public string $createCategoryId = '';

    public string $createCategoryName = '';

    public string $notice = '';

    public bool $composerOpen = false;

    public string $taskGroupId = '';

    /** @var array<string, array{column: string, direction: string}> */
    public array $groupSorts = [];

    public bool $showFinished = false;

    public string $search = '';

    public string $timeframe = '6m';

    public string $dueView = DueView::ALL;

    public string $flagFilter = FlagFilter::ALL;

    public bool $exportOpen = false;

    /** @var list<string> */
    public array $exportGroups = [];

    public bool $exportReport = true;

    public bool $exportSubtasks = true;

    public bool $exportDetails = true;

    public string $exportEmail = '';

    public function mount(): void
    {
        $this->stampNow();
        $stored = session('flow.group_sorts', []);
        $this->groupSorts = is_array($stored) ? $stored : [];
        $this->showFinished = (bool) session('flow.show_finished', false);
        $storedFrame = session('flow.timeframe');
        $this->timeframe = is_string($storedFrame) && TaskWindow::valid($storedFrame)
            ? $storedFrame
            : TaskWindow::stored();
        $storedDue = session('flow.due_view');
        $this->dueView = is_string($storedDue) && DueView::valid($storedDue)
            ? $storedDue
            : DueView::ALL;
        $storedFlag = session('flow.flag_filter');
        $this->flagFilter = is_string($storedFlag) && FlagFilter::valid($storedFlag)
            ? $storedFlag
            : FlagFilter::ALL;
        $this->taskGroupId = (string) (TaskGroup::defaultId() ?? '');
        $reportTask = request()->integer('report');

        if ($reportTask > 0) {
            $this->openReportForTask($reportTask);
            $this->js('history.replaceState({}, "", '.json_encode(route('flow')).')');
        }
    }

    public function updatedTimeframe(): void
    {
        if (! TaskWindow::valid($this->timeframe)) {
            $this->timeframe = TaskWindow::stored();
        }

        session(['flow.timeframe' => $this->timeframe]);
    }

    public function updatedDueView(): void
    {
        if (! DueView::valid($this->dueView)) {
            $this->dueView = DueView::ALL;
        }

        session(['flow.due_view' => $this->dueView]);
    }

    public function updatedFlagFilter(): void
    {
        if (! FlagFilter::valid($this->flagFilter)) {
            $this->flagFilter = FlagFilter::ALL;
        }

        session(['flow.flag_filter' => $this->flagFilter]);
    }

    public function toggleFinished(): void
    {
        $this->showFinished = ! $this->showFinished;
        session(['flow.show_finished' => $this->showFinished]);
    }

    #[On('tasks-changed')]
    public function refreshFeed(): void {}

    public function openComposer(string $type): void
    {
        $this->reset('body', 'note', 'deadlineDate', 'deadlineTime', 'taskId', 'taskQuery', 'context', 'contextQuery', 'categoryIds', 'projectIds', 'topicIds', 'createName', 'createCategoryId', 'createCategoryName');
        $this->creating = false;
        $this->createType = 'category';
        $this->lineType = $type;
        $this->stampNow();
        $this->resetErrorBag();
        $this->composerOpen = true;
    }

    public function closeComposer(): void
    {
        $this->composerOpen = false;
        $this->creating = false;
    }

    public function clearContext(): void
    {
        $this->categoryIds = [];
        $this->projectIds = [];
        $this->topicIds = [];
        $this->context = '';
    }

    public function openReportForTask(int $taskId): void
    {
        $task = Task::query()->with(Task::contextRelations())->find($taskId);

        if ($task === null) {
            return;
        }

        $this->openComposer('movement');
        $this->taskId = $task->id;
        $this->categoryIds = array_map('strval', $task->contextIds('categories', 'category_id'));
        $this->projectIds = array_map('strval', $task->contextIds('projects', 'project_id'));
        $this->topicIds = array_map('strval', $task->contextIds('topics', 'topic_id'));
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

    public function createContext(): void
    {
        $key = app(ContextCatalog::class)->create(
            $this->createType,
            $this->createName,
            $this->createCategoryId !== '' ? (int) $this->createCategoryId : null,
            $this->createType === 'topic' ? $this->createCategoryName : '',
        );

        $this->chooseContext($key);
        $this->creating = false;
        $this->reset('createName', 'createCategoryId', 'createCategoryName');
        $this->createType = 'category';
    }

    public function save(): void
    {
        $this->applyMentionContext($this->body);

        $this->validate([
            'body' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:20000'],
            'lineType' => ['required', 'in:task,movement'],
            'occurredDate' => ['required', 'date'],
            'occurredTime' => ['required', 'date_format:H:i'],
            'context' => ['nullable', 'string'],
            'deadlineDate' => ['nullable', 'date'],
            'deadlineTime' => ['nullable', 'date_format:H:i'],
        ], [
            'body.required' => 'An entry is required.',
            'body.max' => 'An entry can be at most 500 characters.',
            'occurredDate.required' => 'A date is required.',
            'occurredTime.required' => 'A time is required.',
        ]);

        $occurredAt = Carbon::parse($this->occurredDate.' '.$this->occurredTime);
        $resolved = $this->pickedContext();

        if ($this->lineType === 'task' && $resolved['category_ids'] === []) {
            throw ValidationException::withMessages([
                'context' => ($resolved['project_ids'] !== [] || $resolved['topic_ids'] !== [])
                    ? 'Choose a category.'
                    : 'Choose a category, project, or topic.',
            ]);
        }

        if ($this->lineType !== 'task' && ! $this->taskId && $resolved['category_ids'] === [] && $resolved['project_ids'] === [] && $resolved['topic_ids'] === []) {
            throw ValidationException::withMessages([
                'context' => 'Choose a category, project, or topic.',
            ]);
        }

        if ($this->lineType === 'task') {
            $deadline = null;

            if ($this->deadlineDate !== '') {
                $deadline = Carbon::parse($this->deadlineDate.' '.($this->deadlineTime !== '' ? $this->deadlineTime : '18:00'));
            }

            $groupId = (int) $this->taskGroupId;

            if (! TaskGroup::query()->whereKey($groupId)->exists()) {
                throw ValidationException::withMessages([
                    'taskGroupId' => 'Choose a task group.',
                ]);
            }

            app(EntryService::class)->recordTask(
                trim($this->body),
                $occurredAt,
                $resolved['category_ids'],
                $resolved['project_ids'],
                $resolved['topic_ids'],
                $deadline,
                null,
                $this->note,
                $groupId,
            );
        } else {
            app(EntryService::class)->recordMovement(
                trim($this->body),
                $occurredAt,
                $resolved['category_ids'],
                $resolved['project_ids'],
                $resolved['topic_ids'],
                $this->taskId,
                $this->note,
            );
        }

        $this->reset('body', 'note', 'deadlineDate', 'deadlineTime', 'taskId', 'taskQuery');
        $this->stampNow();
        $this->creating = false;
        $this->composerOpen = false;
        $this->notice = 'Saved.';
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

    #[Computed]
    public function activeCategories()
    {
        return Category::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function sortGroup(int $groupId, string $column): void
    {
        if (! in_array($column, ['status', 'deadline'], true) || ! TaskGroup::query()->whereKey($groupId)->exists()) {
            return;
        }

        $key = (string) $groupId;
        $current = $this->groupSorts[$key] ?? null;

        if (! is_array($current) || ($current['column'] ?? '') !== $column) {
            $this->groupSorts[$key] = ['column' => $column, 'direction' => 'asc'];
        } elseif (($current['direction'] ?? 'asc') === 'asc') {
            $this->groupSorts[$key] = ['column' => $column, 'direction' => 'desc'];
        } else {
            unset($this->groupSorts[$key]);
        }

        session(['flow.group_sorts' => $this->groupSorts]);
    }

    public function moveTask(int $taskId, int $groupId, ?int $beforeId = null): void
    {
        $task = Task::query()->whereNull('parent_id')->find($taskId);
        $group = TaskGroup::query()->find($groupId);

        if ($task === null || $group === null || $beforeId === $task->id) {
            return;
        }

        $custom = app(TaskBoard::class)->sortFor($this->groupSorts, $group->id) === null;
        $sameGroup = (int) $task->task_group_id === $group->id;

        if ($sameGroup && ! $custom) {
            return;
        }

        $ids = Task::query()
            ->whereNull('parent_id')
            ->where('task_group_id', $group->id)
            ->whereKeyNot($task->id)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($custom && $beforeId !== null && in_array($beforeId, $ids, true)) {
            array_splice($ids, (int) array_search($beforeId, $ids, true), 0, [$task->id]);
        } else {
            $ids[] = $task->id;
        }

        DB::transaction(function () use ($ids, $group) {
            foreach ($ids as $index => $id) {
                Task::query()->whereKey($id)->update([
                    'task_group_id' => $group->id,
                    'position' => $index + 1,
                ]);
            }
        });
    }

    public function openExport(): void
    {
        $this->exportGroups = $this->visibleExportGroupIds();
        $this->exportReport = true;
        $this->exportSubtasks = true;
        $this->exportDetails = true;
        $this->exportEmail = (string) auth()->user()?->email;
        $this->resetErrorBag();
        $this->composerOpen = false;
        $this->exportOpen = true;
    }

    public function closeExport(): void
    {
        $this->exportOpen = false;
    }

    public function selectAllExport(): void
    {
        $this->exportGroups = $this->visibleExportGroupIds();
        $this->exportReport = true;
    }

    public function selectNoExport(): void
    {
        $this->exportGroups = [];
        $this->exportReport = false;
    }

    public function downloadExport(): StreamedResponse
    {
        $export = $this->preparedExport();

        return response()->streamDownload(function () use ($export): void {
            echo $export['pdf'];
        }, $export['filename'], [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function sendExport(): void
    {
        $this->validate([
            'exportEmail' => ['required', 'email', 'max:255'],
        ], [
            'exportEmail.required' => 'An email address is required.',
            'exportEmail.email' => 'Enter a valid email address.',
        ]);

        $export = $this->preparedExport();

        try {
            Mail::to($this->exportEmail)->send(new TaskBoardExport(
                $export['pdf'],
                $export['filename'],
                $export['summary'],
            ));
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'exportEmail' => 'The export could not be sent. Check the mail settings in the environment file.',
            ]);
        }

        $this->exportOpen = false;
        $this->notice = 'Export sent to '.$this->exportEmail.'.';
    }

    public function render()
    {
        $board = app(TaskBoard::class)->collect(
            $this->search,
            $this->timeframe,
            $this->showFinished,
            $this->groupSorts,
            $this->dueView,
            $this->flagFilter,
        );

        return view('livewire.flow', [
            'groups' => $board['groups'],
            'finishedCount' => $board['finishedCount'],
            'searchMiss' => $board['searchMiss'],
            'reportsEmpty' => $board['reportsEmpty'],
            'reports' => $board['reports'],
            'mentionPeople' => Person::catalog(),
            'mentionContexts' => app(ContextCatalog::class)->mentionCatalog(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function visibleExportGroupIds(): array
    {
        return app(TaskBoard::class)
            ->collect($this->search, $this->timeframe, $this->showFinished, $this->groupSorts, $this->dueView, $this->flagFilter)['groups']
            ->reject(fn (TaskGroup $group) => (bool) $group->hidden_by_search)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();
    }

    /**
     * @return array{html: string, pdf: string, filename: string, summary: string}
     */
    private function preparedExport(): array
    {
        return app(TaskExport::class)->package(
            $this->search,
            $this->timeframe,
            $this->showFinished,
            $this->groupSorts,
            $this->exportGroups,
            $this->exportReport,
            $this->exportSubtasks,
            $this->exportDetails,
            $this->dueView,
            $this->flagFilter,
        );
    }

    private function stampNow(): void
    {
        $now = now();
        $this->occurredDate = $now->format('Y-m-d');
        $this->occurredTime = $now->format('H:i');
    }

    /**
     * @return array{category_ids: list<int>, project_ids: list<int>, topic_ids: list<int>}
     */
    private function pickedContext(): array
    {
        $categoryIds = $this->selectedIds($this->categoryIds);
        $projectIds = $this->selectedIds($this->projectIds);
        $topicIds = $this->selectedIds($this->topicIds);

        if ($categoryIds === [] && $projectIds === [] && $topicIds === [] && $this->context !== '') {
            $resolved = app(ContextCatalog::class)->resolve($this->context);

            return [
                'category_ids' => array_values(array_filter([$resolved['category_id']])),
                'project_ids' => array_values(array_filter([$resolved['project_id']])),
                'topic_ids' => array_values(array_filter([$resolved['topic_id']])),
            ];
        }

        return [
            'category_ids' => $categoryIds,
            'project_ids' => $projectIds,
            'topic_ids' => $topicIds,
        ];
    }
}
