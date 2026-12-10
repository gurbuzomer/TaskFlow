<?php

namespace App\Livewire;

use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\ManagesTasks;
use App\Models\Topic;
use App\Support\RecordMentions;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Topic')]
class TopicHistory extends Component
{
    use CreatesMentions;
    use ManagesTasks;

    public Topic $topic;

    public function mount(Topic $topic): void
    {
        $this->topic = $topic->load('category');
    }

    public function render()
    {
        return view('livewire.context-history', [
            ...RecordMentions::forLink('topic_id', $this->topic->id, $this->topic->name),
            'heading' => $this->topic->name,
            'kicker' => 'Topic',
            'manageLabel' => 'Manage topics',
            'manageUrl' => route('taxonomy', ['tab' => 'topics']),
            'context' => $this->topic->category?->name,
            'accent' => $this->topic->color ?: '#0f766e',
        ]);
    }
}
