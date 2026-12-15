<?php

namespace App\Livewire;

use App\Enums\ActivityKind;
use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\ManagesTasks;
use App\Models\Activity;
use App\Models\Person;
use App\Models\Task;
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
        $tasks = Task::query()
            ->with(Task::contextRelations())
            ->whereHas('people', fn ($query) => $query->whereKey($this->person->id))
            ->orderByDesc('updated_at')
            ->get();

        $reports = Activity::query()
            ->with(Activity::contextRelations())
            ->where('kind', ActivityKind::Movement)
            ->whereHas('people', fn ($query) => $query->whereKey($this->person->id))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        return view('livewire.person-history', [
            'tasks' => $tasks,
            'reports' => $reports,
        ]);
    }
}
