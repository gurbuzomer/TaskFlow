<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Person;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Setting;
use App\Models\TaskStatusSetting;
use App\Models\Topic;
use App\Services\ContextCatalog;
use App\Services\StatusCatalog;
use App\Services\WorkBackup;
use App\Support\ContextView;
use App\Support\RecordColor;
use App\Support\TaskWindow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Manage')]
class TaxonomyManager extends Component
{
    use WithFileUploads;

    public string $categoryName = '';

    public string $projectName = '';

    public string $projectCategoryId = '';

    public string $topicName = '';

    public string $topicCategoryId = '';

    public string $groupName = '';

    public string $statusName = '';

    public string $tasksTimeframe = '6m';

    public string $contextView = ContextView::TAGS;

    public string $projectColor = '#0073ea';

    public string $topicColor = '#0073ea';

    public string $savedKey = '';

    /** @var mixed */
    public $backupFile = null;

    public string $backupNotice = '';

    public function mount(): void
    {
        $this->tasksTimeframe = TaskWindow::stored();
        $this->contextView = ContextView::stored();
        $this->projectColor = RecordColor::project();
        $this->topicColor = RecordColor::topic();
    }

    public function updatedTasksTimeframe(string $value): void
    {
        if (! TaskWindow::valid($value)) {
            $this->tasksTimeframe = TaskWindow::stored();

            return;
        }

        Setting::putValue(TaskWindow::KEY, $value);
    }

    public function updatedContextView(string $value): void
    {
        if (! ContextView::valid($value)) {
            $this->contextView = ContextView::stored();

            return;
        }

        Setting::putValue(ContextView::KEY, $value);
    }

    public function saveProjectColor(string $color): void
    {
        $this->projectColor = $this->storeColor(RecordColor::PROJECT, $color, $this->projectColor);
    }

    public function saveTopicColor(string $color): void
    {
        $this->topicColor = $this->storeColor(RecordColor::TOPIC, $color, $this->topicColor);
    }

    private function storeColor(string $key, string $color, string $current): string
    {
        $normalized = RecordColor::normalize($color);

        if ($normalized === null) {
            return $current;
        }

        Setting::putValue($key, $normalized);

        return $normalized;
    }

    public function createTaskGroup(): void
    {
        $name = trim($this->groupName);

        if ($name === '' || mb_strlen($name) > 80) {
            throw ValidationException::withMessages([
                'groupName' => 'A name is required.',
            ]);
        }

        if (TaskGroup::query()->where('name', $name)->exists()) {
            throw ValidationException::withMessages([
                'groupName' => 'That group already exists.',
            ]);
        }

        TaskGroup::query()->create([
            'name' => $name,
            'color' => '#579bfc',
            'position' => ((int) TaskGroup::query()->max('position')) + 1,
        ]);
        $this->groupName = '';
    }

    public function moveTaskGroup(int $id, ?int $before = null): void
    {
        if ($before === $id) {
            return;
        }

        $order = TaskGroup::query()
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($item) => (int) $item)
            ->all();

        if (! in_array($id, $order, true)) {
            return;
        }

        $order = array_values(array_filter(
            $order,
            fn (int $item) => $item !== $id,
        ));

        $index = $before === null ? false : array_search($before, $order, true);

        if ($index === false) {
            $order[] = $id;
        } else {
            array_splice($order, (int) $index, 0, [$id]);
        }

        DB::transaction(function () use ($order) {
            foreach ($order as $position => $item) {
                TaskGroup::query()->whereKey($item)->update([
                    'position' => $position + 1,
                ]);
            }
        });
    }

    public function toggleTaskGroupMeeting(int $id): void
    {
        $group = TaskGroup::query()->findOrFail($id);
        $group->update(['show_in_meeting' => ! $group->show_in_meeting]);
    }

    public function toggleTaskGroupStats(int $id): void
    {
        $group = TaskGroup::query()->findOrFail($id);
        $group->update(['show_in_stats' => ! $group->show_in_stats]);
    }

    public function deleteTaskGroup(int $id): void
    {
        if (TaskGroup::query()->count() < 2) {
            throw ValidationException::withMessages([
                'record' => 'Keep at least one task group.',
            ]);
        }

        $group = TaskGroup::query()->findOrFail($id);
        $fallback = TaskGroup::query()->whereKeyNot($id)->orderBy('position')->orderBy('id')->first();
        $next = (int) Task::query()->where('task_group_id', $fallback->id)->whereNull('parent_id')->max('position');

        Task::query()
            ->where('task_group_id', $group->id)
            ->whereNull('parent_id')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->each(function (Task $task) use ($fallback, &$next) {
                $next++;
                $task->update([
                    'task_group_id' => $fallback->id,
                    'position' => $next,
                ]);
            });

        $group->delete();
    }

    public function createCategory(): void
    {
        app(ContextCatalog::class)->create('category', $this->categoryName);
        $this->categoryName = '';
    }

    public function createProject(): void
    {
        app(ContextCatalog::class)->create(
            'project',
            $this->projectName,
            $this->projectCategoryId !== '' ? (int) $this->projectCategoryId : null,
        );
        $this->projectName = '';
    }

    public function createTopic(): void
    {
        app(ContextCatalog::class)->create(
            'topic',
            $this->topicName,
            $this->topicCategoryId !== '' ? (int) $this->topicCategoryId : null,
        );
        $this->topicName = '';
    }

    public function toggleCategory(int $id): void
    {
        $category = Category::query()->findOrFail($id);
        $category->update(['is_active' => ! $category->is_active]);
    }

    public function toggleProject(int $id): void
    {
        $project = Project::query()->findOrFail($id);
        $project->update(['is_active' => ! $project->is_active]);
    }

    public function toggleTopic(int $id): void
    {
        $topic = Topic::query()->findOrFail($id);
        $topic->update(['is_active' => ! $topic->is_active]);
    }

    public function deleteCategory(int $id): void
    {
        $category = Category::query()->findOrFail($id);

        DB::transaction(function () use ($category) {
            Task::detachContextTag('categories', 'category_id', $category->id);
            Activity::detachContextTag('categories', 'category_id', $category->id);
            Project::query()->where('category_id', $category->id)->update(['category_id' => null]);
            Topic::query()->where('category_id', $category->id)->update(['category_id' => null]);
            $category->delete();
        });
    }

    public function deleteProject(int $id): void
    {
        $project = Project::query()->findOrFail($id);

        DB::transaction(function () use ($project) {
            Task::detachContextTag('projects', 'project_id', $project->id);
            Activity::detachContextTag('projects', 'project_id', $project->id);
            $project->delete();
        });
    }

    public function deleteTopic(int $id): void
    {
        $topic = Topic::query()->findOrFail($id);

        DB::transaction(function () use ($topic) {
            Task::detachContextTag('topics', 'topic_id', $topic->id);
            Activity::detachContextTag('topics', 'topic_id', $topic->id);
            $topic->delete();
        });
    }

    public function createStatus(): void
    {
        $label = trim($this->statusName);

        if ($label === '' || mb_strlen($label) > 40) {
            throw ValidationException::withMessages([
                'statusName' => 'A name is required.',
            ]);
        }

        $value = $this->statusValue($label);

        if (TaskStatusSetting::query()->where('value', $value)->exists()
            || TaskStatusSetting::query()->whereRaw('lower(label) = ?', [mb_strtolower($label)])->exists()) {
            throw ValidationException::withMessages([
                'statusName' => 'That status already exists.',
            ]);
        }

        TaskStatusSetting::query()->create([
            'value' => $value,
            'label' => $label,
            'color' => '#64748B',
            'background_color' => '#F1F5F9',
            'completes' => false,
            'cancels' => false,
            'is_active' => true,
            'sort' => min(99, ((int) TaskStatusSetting::query()->max('sort')) + 1),
        ]);

        $this->statusName = '';
        app(StatusCatalog::class)->flush();
    }

    public function deleteStatus(string $value): void
    {
        if (TaskStatusSetting::query()->count() < 2) {
            throw ValidationException::withMessages([
                'record' => 'Keep at least one status.',
            ]);
        }

        $setting = TaskStatusSetting::query()->where('value', $value)->firstOrFail();
        $fallback = TaskStatusSetting::query()
            ->where('value', '!=', $value)
            ->orderByRaw('case when completes = 0 and cancels = 0 then 0 else 1 end')
            ->orderBy('sort')
            ->orderBy('id')
            ->first();

        DB::transaction(function () use ($setting, $fallback) {
            $next = TaskStatus::from($fallback->value);

            Task::query()->where('status', $setting->value)->orderBy('id')->each(function (Task $task) use ($fallback, $next) {
                $task->status = $next;

                if ($fallback->completes) {
                    $task->completed_at ??= now();
                    $task->cancelled_at = null;
                } elseif ($fallback->cancels) {
                    $task->cancelled_at ??= now();
                    $task->completed_at = null;
                } else {
                    $task->completed_at = null;
                    $task->cancelled_at = null;
                }

                $task->save();
            });

            $setting->delete();
        });

        app(StatusCatalog::class)->flush();
    }

    public function renameStatus(string $value, string $label): void
    {
        $label = trim($label);
        $setting = TaskStatusSetting::query()->where('value', $value)->firstOrFail();

        $this->savedKey = '';

        if ($label === '') {
            throw ValidationException::withMessages([
                'record' => 'A name is required.',
            ]);
        }

        if (mb_strlen($label) > 40) {
            throw ValidationException::withMessages([
                'record' => 'Keep the name under 40 characters.',
            ]);
        }

        if ($setting->label === $label) {
            return;
        }

        if (TaskStatusSetting::query()
            ->where('value', '!=', $value)
            ->whereRaw('lower(label) = ?', [mb_strtolower($label)])
            ->exists()) {
            throw ValidationException::withMessages([
                'record' => 'That status already exists.',
            ]);
        }

        $setting->update(['label' => $label]);
        $this->savedKey = 'status:'.$value;
        app(StatusCatalog::class)->flush();
    }

    public function toggleStatusFlag(string $value, string $flag): void
    {
        $setting = TaskStatusSetting::query()->where('value', $value)->firstOrFail();

        if ($flag === 'completes') {
            $setting->completes = ! $setting->completes;
            if ($setting->completes) {
                $setting->cancels = false;
            }
        } elseif ($flag === 'cancels') {
            $setting->cancels = ! $setting->cancels;
            if ($setting->cancels) {
                $setting->completes = false;
            }
        } elseif ($flag === 'is_active') {
            $setting->is_active = ! $setting->is_active;
        } else {
            return;
        }

        $setting->save();
        app(StatusCatalog::class)->flush();
    }

    public function paintStatus(string $value, string $field, string $color): void
    {
        if (! in_array($field, ['color', 'background_color'], true) || ! $this->isHex($color)) {
            return;
        }

        TaskStatusSetting::query()->where('value', $value)->update([$field => strtolower($color)]);
        app(StatusCatalog::class)->flush();
    }

    public function moveStatus(string $value, ?string $before = null): void
    {
        if ($before === '') {
            $before = null;
        }

        if ($before === $value) {
            return;
        }

        $order = TaskStatusSetting::query()
            ->orderBy('sort')
            ->orderBy('id')
            ->pluck('value')
            ->all();

        if (! in_array($value, $order, true)) {
            return;
        }

        $order = array_values(array_filter(
            $order,
            fn (string $item) => $item !== $value,
        ));

        $index = $before === null ? false : array_search($before, $order, true);

        if ($index === false) {
            $order[] = $value;
        } else {
            array_splice($order, (int) $index, 0, [$value]);
        }

        DB::transaction(function () use ($order) {
            foreach ($order as $position => $item) {
                TaskStatusSetting::query()->where('value', $item)->update([
                    'sort' => $position + 1,
                ]);
            }
        });

        app(StatusCatalog::class)->flush();
    }

    public function renameRecord(string $type, int $id, string $name): void
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 255) {
            throw ValidationException::withMessages([
                'record' => 'Ad gerekli.',
            ]);
        }

        $this->savedKey = '';

        if ($type === 'group') {
            $group = TaskGroup::query()->findOrFail($id);

            if ($group->name === $name) {
                return;
            }

            if (TaskGroup::query()->where('name', $name)->whereKeyNot($id)->exists()) {
                throw ValidationException::withMessages([
                    'record' => 'That group already exists.',
                ]);
            }

            $group->update(['name' => $name]);
            $this->savedKey = 'group:'.$id;

            return;
        }

        if ($type === 'category') {
            $category = Category::query()->findOrFail($id);

            if ($category->name === $name) {
                return;
            }

            if (Category::query()->where('name', $name)->whereKeyNot($id)->exists()) {
                throw ValidationException::withMessages([
                    'record' => 'Bu kategori zaten var.',
                ]);
            }

            $category->update(['name' => $name]);
            $this->savedKey = 'category:'.$id;

            return;
        }

        $record = $this->namedRecord($type, $id);

        if ($record->name === $name) {
            return;
        }

        $duplicate = $type === 'project'
            ? Project::query()
            : Topic::query();

        $duplicate->when(
            $record->category_id,
            fn ($query) => $query->where('category_id', $record->category_id),
            fn ($query) => $query->whereNull('category_id'),
        );

        if ($duplicate->where('name', $name)->whereKeyNot($id)->exists()) {
            throw ValidationException::withMessages([
                'record' => 'That name already exists in this category.',
            ]);
        }

        $record->update(['name' => $name]);
        $this->savedKey = $type.':'.$id;
    }

    public function moveRecord(string $type, int $id, string $categoryId): void
    {
        if (in_array($type, ['project', 'topic'], true) && $categoryId === '') {
            $record = $this->namedRecord($type, $id);

            if ($record->category_id === null) {
                return;
            }

            $taken = ($type === 'project' ? Project::query() : Topic::query())
                ->whereNull('category_id')
                ->where('name', $record->name)
                ->whereKeyNot($id)
                ->exists();

            if ($taken) {
                throw ValidationException::withMessages([
                    'record' => $type === 'project' ? 'That project already exists.' : 'That topic already exists.',
                ]);
            }

            $record->update(['category_id' => null]);
            $this->savedKey = $type.':'.$id;

            return;
        }

        $category = Category::query()->find((int) $categoryId);

        if ($category === null) {
            throw ValidationException::withMessages([
                'record' => 'Choose a category.',
            ]);
        }

        $record = $this->namedRecord($type, $id);

        if ($record->category_id === $category->id) {
            return;
        }

        $duplicate = $type === 'project'
            ? $category->projects()
            : $category->topics();

        if ($duplicate->where('name', $record->name)->exists()) {
            throw ValidationException::withMessages([
                'record' => 'That name already exists in this category.',
            ]);
        }

        $record->update(['category_id' => $category->id]);
        $this->savedKey = $type.':'.$id;
    }

    public function paintRecord(string $type, int $id, string $color): void
    {
        if (! $this->isHex($color)) {
            return;
        }

        $model = match ($type) {
            'category' => Category::query()->find($id),
            'project' => Project::query()->find($id),
            'topic' => Topic::query()->find($id),
            'group' => TaskGroup::query()->find($id),
            default => null,
        };

        if ($model === null) {
            return;
        }

        $model->update(['color' => strtolower($color)]);
        $this->savedKey = $type.':'.$id;
    }

    public function downloadJsonBackup(): StreamedResponse
    {
        $payload = app(WorkBackup::class)->exportJson();
        $name = 'taskflow-backup-'.now()->format('Y-m-d-His').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $name, ['Content-Type' => 'application/json']);
    }

    public function downloadSqlBackup(): StreamedResponse
    {
        $sql = app(WorkBackup::class)->exportSql();
        $name = 'taskflow-backup-'.now()->format('Y-m-d-His').'.sql';

        return response()->streamDownload(function () use ($sql) {
            echo $sql;
        }, $name, ['Content-Type' => 'application/sql']);
    }

    public function importJsonBackup(): void
    {
        $this->validate([
            'backupFile' => ['required', 'file', 'max:51200'],
        ]);

        $raw = file_get_contents($this->backupFile->getRealPath());
        $payload = json_decode((string) $raw, true);

        if (! is_array($payload)) {
            throw ValidationException::withMessages([
                'backupFile' => 'Choose a valid TaskFlow JSON backup.',
            ]);
        }

        app(WorkBackup::class)->importJson($payload);
        $this->backupFile = null;
        $this->backupNotice = 'JSON backup imported.';
    }

    public function render()
    {
        return view('livewire.taxonomy-manager', [
            'categories' => Category::query()->orderBy('name')->get(),
            'projects' => Project::query()->with('category')->orderBy('name')->get(),
            'topics' => Topic::query()->with('category')->orderBy('name')->get(),
            'activeCategories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => TaskStatusSetting::query()->orderBy('sort')->orderBy('id')->get(),
            'taskGroups' => TaskGroup::query()->withCount('tasks')->orderBy('position')->orderBy('id')->get(),
            'peopleCount' => Person::query()->count(),
            'tab' => in_array(request()->query('tab'), ['statuses', 'groups', 'categories', 'projects', 'topics', 'people', 'settings'], true)
                ? request()->query('tab')
                : 'statuses',
        ]);
    }

    private function namedRecord(string $type, int $id): Project|Topic
    {
        return match ($type) {
            'project' => Project::query()->findOrFail($id),
            'topic' => Topic::query()->findOrFail($id),
            default => throw ValidationException::withMessages([
                'record' => 'Record not found.',
            ]),
        };
    }

    private function isHex(string $color): bool
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $color);
    }

    private function statusValue(string $label): string
    {
        $value = Str::slug($label, '_');
        $value = substr($value, 0, 32);
        $value = trim($value, '_');

        if ($value === '' || ! preg_match('/^[a-z0-9_]{1,32}$/', $value)) {
            throw ValidationException::withMessages([
                'statusName' => 'Use letters or numbers in the name.',
            ]);
        }

        return $value;
    }
}
