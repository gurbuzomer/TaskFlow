<?php

namespace App\Livewire;

use App\Enums\ActivityKind;
use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\ManagesTasks;
use App\Models\Activity;
use App\Models\Person;
use App\Models\Task;
use App\Support\PersonName;
use App\Support\RichText;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Person')]
class PersonHistory extends Component
{
    use CreatesMentions;
    use ManagesTasks;

    public Person $person;

    public function mount(Person $person): void
    {
        $this->person = $person;
    }

    public function render()
    {
        $name = $this->person->name;

        $notedTaskIds = Activity::query()
            ->where('kind', ActivityKind::TaskUpdated)
            ->whereNotNull('task_id')
            ->get(['task_id', 'body', 'meta'])
            ->filter(fn (Activity $activity) => PersonName::appearsIn($activity->body."\n".RichText::plain((string) data_get($activity->meta, 'details')), $name))
            ->pluck('task_id');

        $tasks = Task::query()
            ->with(['category', 'project', 'topic'])
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn (Task $task) => PersonName::appearsIn($task->title."\n".RichText::plain((string) $task->details), $name) || $notedTaskIds->contains($task->id))
            ->values();

        $reports = Activity::query()
            ->with(['category', 'project', 'topic'])
            ->where('kind', ActivityKind::Movement)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Activity $activity) => PersonName::appearsIn($activity->body."\n".RichText::plain((string) data_get($activity->meta, 'details')), $name))
            ->values();

        return view('livewire.person-history', [
            'tasks' => $tasks,
            'reports' => $reports,
        ]);
    }
}
