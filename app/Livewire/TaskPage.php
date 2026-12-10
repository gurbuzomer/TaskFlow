<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesTasks;
use App\Models\Activity;
use App\Models\Task;
use App\Support\ActivityLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Task')]
class TaskPage extends Component
{
    use ManagesTasks;

    public Task $task;

    public function mount(Task $task): void
    {
        $this->task = $task;
    }

    public function render()
    {
        $this->task->refresh()->load(['category', 'project', 'topic']);

        $taskIds = [$this->task->id];

        if ($this->task->parent_id === null) {
            $taskIds = array_merge($taskIds, $this->task->children()->pluck('id')->all());
        }

        $history = Activity::query()
            ->with(['category', 'project', 'topic', 'task'])
            ->whereIn('task_id', $taskIds)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        ActivityLog::stamp($history);

        return view('livewire.task-page', [
            'history' => $history,
        ]);
    }
}
