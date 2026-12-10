<?php

namespace App\Livewire;

use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\ManagesTasks;
use App\Models\Category;
use App\Support\RecordMentions;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Category')]
class CategoryHistory extends Component
{
    use CreatesMentions;
    use ManagesTasks;

    public Category $category;

    public function mount(Category $category): void
    {
        $this->category = $category;
    }

    public function render()
    {
        return view('livewire.context-history', [
            ...RecordMentions::forLink('category_id', $this->category->id, $this->category->name),
            'heading' => $this->category->name,
            'kicker' => 'Category',
            'manageLabel' => 'Manage categories',
            'manageUrl' => route('taxonomy', ['tab' => 'categories']),
            'context' => null,
            'accent' => $this->category->color ?: '#3f3f46',
        ]);
    }
}
