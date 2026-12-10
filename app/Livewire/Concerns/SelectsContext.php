<?php

namespace App\Livewire\Concerns;

use App\Models\Category;
use App\Models\Project;
use App\Models\Topic;
use App\Services\ContextCatalog;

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
        $next = app(ContextCatalog::class)->applyChoice(
            $key,
            $this->categoryId !== '' ? (int) $this->categoryId : null,
            $this->projectId !== '' ? (int) $this->projectId : null,
            $this->topicId !== '' ? (int) $this->topicId : null,
        );

        $this->categoryId = $next['category_id'] ? (string) $next['category_id'] : '';
        $this->projectId = $next['project_id'] ? (string) $next['project_id'] : '';
        $this->topicId = $next['topic_id'] ? (string) $next['topic_id'] : '';
        $this->context = '';
        $this->contextQuery = '';
        $this->resetErrorBag('context');
    }

    public function clearSelection(string $type): void
    {
        if ($type === 'category') {
            $this->categoryId = '';
        } elseif ($type === 'project') {
            $this->projectId = '';
        } elseif ($type === 'topic') {
            $this->topicId = '';
        }

        $this->context = '';
    }

    /**
     * @return list<array{type: string, label: string}>
     */
    public function selectionChips(): array
    {
        $chips = [];

        if ($this->categoryId !== '') {
            $category = Category::query()->find($this->categoryId);

            if ($category) {
                $chips[] = ['type' => 'category', 'label' => 'Category · '.$category->name];
            }
        }

        if ($this->projectId !== '') {
            $project = Project::query()->find($this->projectId);

            if ($project) {
                $chips[] = ['type' => 'project', 'label' => 'Project · '.$project->name];
            }
        }

        if ($this->topicId !== '') {
            $topic = Topic::query()->find($this->topicId);

            if ($topic) {
                $chips[] = ['type' => 'topic', 'label' => 'Topic · '.$topic->name];
            }
        }

        if ($chips === [] && $this->context !== '') {
            $resolved = app(ContextCatalog::class)->resolve($this->context);
            $chips[] = ['type' => 'context', 'label' => $resolved['label']];
        }

        return $chips;
    }

    private function contextIsEmpty(): bool
    {
        return $this->categoryId === ''
            && $this->projectId === ''
            && $this->topicId === ''
            && $this->context === '';
    }
}
