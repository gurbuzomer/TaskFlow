<?php

namespace App\Models\Concerns;

use App\Models\Category;
use App\Models\Project;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

trait HasContextTags
{
    /**
     * @return list<string>
     */
    public static function contextRelations(): array
    {
        return ['category', 'project', 'topic', 'categories', 'projects', 'topics'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->contextMany(Category::class, 'categories');
    }

    public function projects(): BelongsToMany
    {
        return $this->contextMany(Project::class, 'projects');
    }

    public function topics(): BelongsToMany
    {
        return $this->contextMany(Topic::class, 'topics');
    }

    /**
     * @param  list<int|string>  $categoryIds
     * @param  list<int|string>  $projectIds
     * @param  list<int|string>  $topicIds
     */
    public function syncContextTags(array $categoryIds, array $projectIds, array $topicIds): void
    {
        $categoryIds = $this->cleanContextIds($categoryIds);
        $projectIds = $this->cleanContextIds($projectIds);
        $topicIds = $this->cleanContextIds($topicIds);

        $this->forceFill([
            'category_id' => $categoryIds[0] ?? null,
            'project_id' => $projectIds[0] ?? null,
            'topic_id' => $topicIds[0] ?? null,
        ])->save();

        $this->categories()->sync($categoryIds);
        $this->projects()->sync($projectIds);
        $this->topics()->sync($topicIds);

        foreach (['categories', 'category', 'projects', 'project', 'topics', 'topic'] as $relation) {
            $this->unsetRelation($relation);
        }
    }

    public static function detachContextTag(string $relation, string $column, int $id): void
    {
        $records = static::query()
            ->where(function ($query) use ($relation, $column, $id) {
                $query->where($column, $id)
                    ->orWhereHas($relation, fn ($tags) => $tags->whereKey($id));
            })
            ->get();

        foreach ($records as $record) {
            $record->{$relation}()->detach($id);

            if ((int) $record->{$column} !== $id) {
                continue;
            }

            $related = $record->{$relation}()->getRelated();
            $record->{$column} = $record->{$relation}()->value($related->getQualifiedKeyName());
            $record->save();
        }
    }

    /**
     * @return list<int>
     */
    public function contextIds(string $relation, string $column): array
    {
        if ($this->relationLoaded($relation)) {
            $ids = $this->{$relation}->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        } else {
            $ids = $this->{$relation}()
                ->pluck($relation.'.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($ids === [] && $this->{$column}) {
            return [(int) $this->{$column}];
        }

        return $ids;
    }

    public function linkedCategories(): Collection
    {
        return $this->linkedRecords('categories', 'category');
    }

    public function linkedProjects(): Collection
    {
        return $this->linkedRecords('projects', 'project');
    }

    public function linkedTopics(): Collection
    {
        return $this->linkedRecords('topics', 'topic');
    }

    /**
     * @return list<string>
     */
    public function contextNames(): array
    {
        return $this->linkedCategories()->pluck('name')
            ->merge($this->linkedProjects()->pluck('name'))
            ->merge($this->linkedTopics()->pluck('name'))
            ->map(fn ($name) => (string) $name)
            ->filter(fn ($name) => $name !== '')
            ->values()
            ->all();
    }

    public function contextLabel(): string
    {
        return collect($this->contextNames())->implode(' · ');
    }

    private function contextMany(string $related, string $name): BelongsToMany
    {
        $owner = $this->getTable() === 'activities' ? 'activity' : 'task';
        $tables = [
            'categories' => [$owner === 'activity' ? 'activity_category' : 'category_task', 'category_id', 'categories.name'],
            'projects' => [$owner === 'activity' ? 'activity_project' : 'project_task', 'project_id', 'projects.name'],
            'topics' => [$owner === 'activity' ? 'activity_topic' : 'topic_task', 'topic_id', 'topics.name'],
        ];
        [$table, $relatedKey, $order] = $tables[$name];

        return $this->belongsToMany($related, $table, $owner.'_id', $relatedKey)->orderBy($order);
    }

    /**
     * @param  list<int|string|null>  $ids
     * @return list<int>
     */
    private function cleanContextIds(array $ids): array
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

    private function linkedRecords(string $relation, string $single): Collection
    {
        if ($this->relationLoaded($relation) && $this->{$relation}->isNotEmpty()) {
            return $this->{$relation};
        }

        if (! $this->relationLoaded($relation)) {
            $many = $this->{$relation}()->get();

            if ($many->isNotEmpty()) {
                return $many;
            }
        }

        $one = $this->{$single};

        return $one ? collect([$one]) : collect();
    }
}
