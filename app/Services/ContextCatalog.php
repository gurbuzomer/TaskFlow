<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Project;
use App\Models\Topic;
use App\Support\RecordColor;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ContextCatalog
{
    public function search(string $query, bool $onlyActive = true): Collection
    {
        $query = trim($query);
        $like = '%'.$query.'%';

        $categories = Category::query()
            ->when($onlyActive, fn ($builder) => $builder->where('is_active', true))
            ->when($query !== '', fn ($builder) => $builder->where('name', 'like', $like))
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Category $category) => [
                'key' => 'category:'.$category->id,
                'type_label' => 'Category',
                'label' => $category->name,
                'hint' => null,
            ]);

        $projects = Project::query()
            ->with('category')
            ->when($onlyActive, fn ($builder) => $builder->where('is_active', true))
            ->when($query !== '', fn ($builder) => $builder->where('name', 'like', $like))
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Project $project) => [
                'key' => 'project:'.$project->id,
                'type_label' => 'Project',
                'label' => $project->name,
                'hint' => $project->category?->name,
            ]);

        $topics = Topic::query()
            ->with('category')
            ->when($onlyActive, function ($builder) {
                $builder->where('is_active', true)
                    ->where(function ($query) {
                        $query->whereNull('category_id')
                            ->orWhereHas('category', fn ($category) => $category->where('is_active', true));
                    });
            })
            ->when($query !== '', fn ($builder) => $builder->where('name', 'like', $like))
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Topic $topic) => [
                'key' => 'topic:'.$topic->id,
                'type_label' => 'Topic',
                'label' => $topic->name,
                'hint' => $topic->category?->name,
            ]);

        return $categories->concat($projects)->concat($topics)->values();
    }

    /**
     * @return list<array{name: string, label: string, hint: string, key: string}>
     */
    public function mentionCatalog(): array
    {
        $projects = Project::query()
            ->with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Project $project) => [
                'name' => $project->name,
                'label' => $project->name,
                'hint' => 'Project'.($project->category ? ' · '.$project->category->name : ''),
                'key' => 'project:'.$project->id,
            ]);

        $topics = Topic::query()
            ->with('category')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('category_id')
                    ->orWhereHas('category', fn ($category) => $category->where('is_active', true));
            })
            ->orderBy('name')
            ->get()
            ->map(fn (Topic $topic) => [
                'name' => $topic->name,
                'label' => $topic->name,
                'hint' => 'Topic'.($topic->category ? ' · '.$topic->category->name : ''),
                'key' => 'topic:'.$topic->id,
            ]);

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => [
                'name' => $category->name,
                'label' => $category->name,
                'hint' => 'Category',
                'key' => 'category:'.$category->id,
            ]);

        return $projects->concat($topics)->concat($categories)->values()->all();
    }

    public function contextKeyFromText(string $text): ?string
    {
        $best = null;

        foreach ($this->mentionCatalog() as $item) {
            $pattern = '/(?<![\p{L}\p{N}_])'.preg_quote('#'.$item['name'], '/').'(?![\p{L}\p{N}_])/iu';

            if (preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            $start = $match[0][1];
            $length = mb_strlen($item['name']);

            if ($best === null || $start < $best['start'] || ($start === $best['start'] && $length > $best['length'])) {
                $best = ['start' => $start, 'length' => $length, 'key' => $item['key']];
            }
        }

        return $best['key'] ?? null;
    }

    /**
     * @return array{category_id: ?int, project_id: ?int, topic_id: ?int, label: string}
     */
    public function resolve(string $key): array
    {
        if (! preg_match('/^(category|project|topic):(\d+)$/', $key, $matches)) {
            throw ValidationException::withMessages([
                'context' => 'That context is not valid.',
            ]);
        }

        [$type, $id] = [$matches[1], (int) $matches[2]];

        if ($type === 'category') {
            $category = Category::query()->find($id);
            $this->assertActive($category, 'This category is inactive and cannot be used on a new entry.');

            return [
                'category_id' => $category->id,
                'project_id' => null,
                'topic_id' => null,
                'label' => $category->name,
            ];
        }

        if ($type === 'project') {
            $project = Project::query()->with('category')->find($id);
            $this->assertActive($project, 'This project is inactive and cannot be used on a new entry.');

            return [
                'category_id' => $project->category_id,
                'project_id' => $project->id,
                'topic_id' => null,
                'label' => $project->category
                    ? $project->category->name.' · '.$project->name
                    : $project->name,
            ];
        }

        $topic = Topic::query()->with('category')->find($id);
        $this->assertActive($topic, 'This topic is inactive and cannot be used on a new entry.');

        if ($topic->category_id !== null) {
            $this->assertActive($topic->category, 'This topic’s category is inactive.');
        }

        return [
            'category_id' => $topic->category_id,
            'project_id' => null,
            'topic_id' => $topic->id,
            'label' => $topic->category
                ? $topic->category->name.' · '.$topic->name
                : $topic->name,
        ];
    }

    public function create(string $type, string $name, ?int $categoryId = null, ?string $categoryName = null): string
    {
        $name = trim($name);

        if ($name === '') {
            throw ValidationException::withMessages([
                'createName' => 'A name is required.',
            ]);
        }

        if ($type === 'category') {
            if (Category::query()->where('name', $name)->exists()) {
                throw ValidationException::withMessages([
                    'createName' => 'That category already exists.',
                ]);
            }

            $category = Category::query()->create([
                'name' => $name,
                'is_active' => true,
            ]);

            return 'category:'.$category->id;
        }

        if ($type === 'project') {
            $category = $this->optionalCategory($categoryId, $categoryName);
            $duplicate = Project::query()->where('name', $name);

            if ($category) {
                $duplicate->where('category_id', $category->id);
            } else {
                $duplicate->whereNull('category_id');
            }

            if ($duplicate->exists()) {
                throw ValidationException::withMessages([
                    'createName' => $category
                        ? 'This category already has that project.'
                        : 'That project already exists.',
                ]);
            }

            $project = Project::query()->create([
                'category_id' => $category?->id,
                'name' => $name,
                'color' => RecordColor::project(),
                'is_active' => true,
            ]);

            return 'project:'.$project->id;
        }

        if ($type === 'topic') {
            $category = $this->optionalCategory($categoryId, $categoryName);
            $duplicate = Topic::query()->where('name', $name);

            if ($category) {
                $duplicate->where('category_id', $category->id);
            } else {
                $duplicate->whereNull('category_id');
            }

            if ($duplicate->exists()) {
                throw ValidationException::withMessages([
                    'createName' => $category
                        ? 'This category already has that topic.'
                        : 'That topic already exists.',
                ]);
            }

            $topic = Topic::query()->create([
                'category_id' => $category?->id,
                'name' => $name,
                'color' => RecordColor::topic(),
                'is_active' => true,
            ]);

            return 'topic:'.$topic->id;
        }

        throw ValidationException::withMessages([
            'createType' => 'That type is not valid.',
        ]);
    }

    /**
     * @return array{category_id: ?int, project_id: ?int, topic_id: ?int}
     */
    public function applyChoice(string $key, ?int $categoryId, ?int $projectId, ?int $topicId): array
    {
        $resolved = $this->resolve($key);

        if (str_starts_with($key, 'category:')) {
            $categoryId = $resolved['category_id'];
        } elseif (str_starts_with($key, 'project:')) {
            $projectId = $resolved['project_id'];

            if ($categoryId === null && $resolved['category_id']) {
                $category = Category::query()->find($resolved['category_id']);

                if ($category?->is_active) {
                    $categoryId = $category->id;
                }
            }
        } else {
            $topicId = $resolved['topic_id'];

            if ($categoryId === null && $resolved['category_id']) {
                $category = Category::query()->find($resolved['category_id']);

                if ($category?->is_active) {
                    $categoryId = $category->id;
                }
            }
        }

        return [
            'category_id' => $categoryId,
            'project_id' => $projectId,
            'topic_id' => $topicId,
        ];
    }

    /**
     * Add one category, project, or topic. A project or topic fills a category only when none is selected yet.
     *
     * @param  list<int>  $categoryIds
     * @param  list<int>  $projectIds
     * @param  list<int>  $topicIds
     * @return array{category_ids: list<int>, project_ids: list<int>, topic_ids: list<int>}
     */
    public function addChoice(string $key, array $categoryIds, array $projectIds, array $topicIds): array
    {
        $resolved = $this->resolve($key);
        $categoryIds = $this->uniqueIds($categoryIds);
        $projectIds = $this->uniqueIds($projectIds);
        $topicIds = $this->uniqueIds($topicIds);

        if (str_starts_with($key, 'category:')) {
            $categoryIds = $this->pushId($categoryIds, $resolved['category_id']);
        } elseif (str_starts_with($key, 'project:')) {
            $projectIds = $this->pushId($projectIds, $resolved['project_id']);
            $categoryIds = $this->fillCategory($categoryIds, $resolved['category_id']);
        } else {
            $topicIds = $this->pushId($topicIds, $resolved['topic_id']);
            $categoryIds = $this->fillCategory($categoryIds, $resolved['category_id']);
        }

        return [
            'category_ids' => $categoryIds,
            'project_ids' => $projectIds,
            'topic_ids' => $topicIds,
        ];
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<int>
     */
    private function uniqueIds(array $ids): array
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
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function pushId(array $ids, ?int $id): array
    {
        if ($id === null || $id === 0 || in_array($id, $ids, true)) {
            return $ids;
        }

        $ids[] = $id;

        return $ids;
    }

    /**
     * @param  list<int>  $categoryIds
     * @return list<int>
     */
    private function fillCategory(array $categoryIds, ?int $categoryId): array
    {
        if ($categoryIds !== [] || $categoryId === null) {
            return $categoryIds;
        }

        $category = Category::query()->find($categoryId);

        if ($category?->is_active) {
            return $this->pushId($categoryIds, $category->id);
        }

        return $categoryIds;
    }

    private function optionalCategory(?int $categoryId, ?string $categoryName): ?Category
    {
        if ($categoryId) {
            return $this->categoryForCreate($categoryId, null);
        }

        if (trim((string) $categoryName) === '') {
            return null;
        }

        return $this->categoryForCreate(null, $categoryName);
    }

    private function categoryForCreate(?int $categoryId, ?string $categoryName): Category
    {
        if ($categoryId) {
            $category = Category::query()->find($categoryId);
            $this->assertActive($category, 'Choose an active category.');

            return $category;
        }

        $categoryName = trim((string) $categoryName);

        if ($categoryName === '') {
            throw ValidationException::withMessages([
                'createCategoryName' => 'A topic needs a category.',
            ]);
        }

        $existing = Category::query()->where('name', $categoryName)->first();

        if ($existing) {
            $this->assertActive($existing, 'This category is inactive.');

            return $existing;
        }

        return Category::query()->create([
            'name' => $categoryName,
            'is_active' => true,
        ]);
    }

    private function assertActive(?object $model, string $message): void
    {
        if ($model === null || ! ($model->is_active ?? false)) {
            throw ValidationException::withMessages([
                'context' => $message,
            ]);
        }
    }
}
