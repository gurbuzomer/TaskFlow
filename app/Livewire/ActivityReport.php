<?php

namespace App\Livewire;

use App\Livewire\Concerns\HasTimeRange;
use App\Livewire\Concerns\ManagesTasks;
use App\Models\Category;
use App\Models\Project;
use App\Models\Topic;
use App\Services\ActivityQuery;
use App\Support\ActivityLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Logs')]
class ActivityReport extends Component
{
    use HasTimeRange;
    use ManagesTasks;
    use WithPagination;

    public string $categoryId = '';

    public string $projectId = '';

    public string $topicId = '';

    public string $kind = '';

    public string $search = '';

    public function updatedCategoryId(): void
    {
        $this->topicId = '';
        $this->resetPage();
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['preset', 'fromDate', 'toDate', 'projectId', 'topicId', 'kind', 'search'], true)) {
            $this->resetPage();
        }
    }

    #[On('tasks-changed')]
    public function refreshReport(): void {}

    public function render()
    {
        [$from, $to] = $this->range();

        $activities = (new ActivityQuery(
            from: $from,
            to: $to,
            categoryId: $this->categoryId !== '' ? (int) $this->categoryId : null,
            projectId: $this->projectId !== '' ? (int) $this->projectId : null,
            topicId: $this->topicId !== '' ? (int) $this->topicId : null,
            kind: $this->kind !== '' ? $this->kind : null,
            search: $this->search !== '' ? $this->search : null,
        ))->builder()->paginate(40);

        ActivityLog::stamp($activities->getCollection());

        return view('livewire.activity-report', [
            'from' => $from,
            'to' => $to,
            'activities' => $activities,
            'grouped' => $activities->getCollection()->groupBy(fn ($activity) => $activity->occurred_at->toDateString()),
            'categories' => Category::query()->orderBy('name')->get(),
            'projects' => Project::query()
                ->with('category')
                ->orderBy('name')
                ->get(),
            'topics' => Topic::query()
                ->when($this->categoryId !== '', fn ($query) => $query->where('category_id', $this->categoryId))
                ->orderBy('name')
                ->get(),
        ]);
    }
}
