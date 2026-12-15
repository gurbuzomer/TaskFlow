<?php

namespace App\Livewire\Concerns;

use App\Models\Category;
use App\Models\Project;
use App\Models\Topic;
use App\Services\ContextCatalog;
use Livewire\Attributes\Computed;

trait SelectsContext
{
    public function fillContextFromMention(string $key): void
    {
        if (! $this->contextIsEmpty()) {
            return;
        }

        $this->chooseContext($key);
    }

    public function applyMentionContext(string $text): void
    {
        if (! $this->contextIsEmpty()) {
            return;
        }

        $key = app(ContextCatalog::class)->contextKeyFromText($text);

        if ($key !== null) {
            $this->chooseContext($key);
        }
    }

    public function chooseContext(string $key): void
    {
        $next = app(ContextCatalog::class)->addChoice(
            $key,
            $this->selectedIds($this->categoryIds),
            $this->selectedIds($this->projectIds),
            $this->selectedIds($this->topicIds),
        );

        $this->categoryIds = array_map('strval', $next['category_ids']);
        $this->projectIds = array_map('strval', $next['project_ids']);
        $this->topicIds = array_map('strval', $next['topic_ids']);
        $this->context = '';
        $this->contextQuery = '';
        $this->resetErrorBag('context');
    }

    public function clearSelection(string $type, int|string|null $id = null): void
    {
        $id = (int) $id;

        if ($type === 'category') {
            $this->categoryIds = $this->withoutId($this->categoryIds, $id);
        } elseif ($type === 'project') {
            $this->projectIds = $this->withoutId($this->projectIds, $id);
        } elseif ($type === 'topic') {
            $this->topicIds = $this->withoutId($this->topicIds, $id);
        }

        $this->context = '';
    }

    /**
     * @return list<array{type: string, id: int, label: string}>
     */
    public function selectionChips(): array
    {
        $chips = [];

        foreach ($this->selectedIds($this->categoryIds) as $id) {
            $category = Category::query()->find($id);

            if ($category) {
                $chips[] = ['type' => 'category', 'id' => $id, 'label' => 'Category · '.$category->name];
            }
        }

        foreach ($this->selectedIds($this->projectIds) as $id) {
            $project = Project::query()->find($id);

            if ($project) {
                $chips[] = ['type' => 'project', 'id' => $id, 'label' => 'Project · '.$project->name];
            }
        }

        foreach ($this->selectedIds($this->topicIds) as $id) {
            $topic = Topic::query()->find($id);

            if ($topic) {
                $chips[] = ['type' => 'topic', 'id' => $id, 'label' => 'Topic · '.$topic->name];
            }
        }

        if ($chips === [] && $this->context !== '') {
            $resolved = app(ContextCatalog::class)->resolve($this->context);
            $chips[] = ['type' => 'context', 'id' => 0, 'label' => $resolved['label']];
        }

        return $chips;
    }

    #[Computed]
    public function matches()
    {
        if (trim($this->contextQuery) === '') {
            return collect();
        }

        return app(ContextCatalog::class)->search($this->contextQuery);
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<int>
     */
    public function selectedIds(array $ids): array
    {
        $clean = [];

        foreach ($ids as $id) {
            $id = (int) $id;

            if ($id > 0 && ! in_array($id, $clean, true)) {
                $clean[] = $id;
            }
        }

        return $clean;
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<string>
     */
    private function withoutId(array $ids, int $id): array
    {
        return array_values(array_filter(
            $ids,
            fn ($value) => (int) $value !== $id,
        ));
    }

    private function contextIsEmpty(): bool
    {
        return $this->categoryIds === []
            && $this->projectIds === []
            && $this->topicIds === []
            && $this->context === '';
    }
}
