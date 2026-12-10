<?php

namespace App\Livewire;

use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\ManagesTasks;
use App\Models\Project;
use App\Support\RecordMentions;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Project')]
class ProjectHistory extends Component
{
    use CreatesMentions;
    use ManagesTasks;

    public Project $project;

    public function mount(Project $project): void
    {
        $this->project = $project->load('category');
    }

    public function render()
    {
        return view('livewire.context-history', [
            ...RecordMentions::forLink('project_id', $this->project->id, $this->project->name),
            'heading' => $this->project->name,
            'kicker' => 'Project',
            'manageLabel' => 'Manage projects',
            'manageUrl' => route('taxonomy', ['tab' => 'projects']),
            'context' => $this->project->category?->name,
            'accent' => $this->project->color ?: '#b45309',
        ]);
    }
}
