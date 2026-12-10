<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Support\Elapsed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'parent_id',
        'task_group_id',
        'position',
        'title',
        'is_critical',
        'details',
        'status',
        'category_id',
        'project_id',
        'topic_id',
        'started_at',
        'deadline_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'is_critical' => 'boolean',
            'position' => 'integer',
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(TaskGroup::class, 'task_group_id');
    }

    /**
     * Roots in these groups, plus their subtasks. Tasks with no group stay included.
     *
     * @param  array<int, int>  $groupIds
     */
    public function scopeInGroups(Builder $query, array $groupIds): Builder
    {
        $belongs = function (Builder $group) use ($groupIds): void {
            $group->whereNull('task_group_id')->orWhereIn('task_group_id', $groupIds);
        };

        return $query->where(function (Builder $owner) use ($belongs) {
            $owner->where(function (Builder $root) use ($belongs) {
                $root->whereNull('parent_id')->where($belongs);
            })->orWhereHas('parent', fn (Builder $parent) => $parent->where($belongs));
        });
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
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

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function elapsedUntil(): \Carbon\CarbonInterface
    {
        $catalog = app(\App\Services\StatusCatalog::class);

        if ($catalog->completes($this->status)) {
            return $this->completed_at ?? now();
        }

        if ($catalog->cancels($this->status)) {
            return $this->cancelled_at ?? now();
        }

        return now();
    }

    public function elapsedLabel(): string
    {
        return Elapsed::between($this->started_at, $this->elapsedUntil());
    }

    public function isOverdue(): bool
    {
        return $this->status->isActive()
            && $this->deadline_at !== null
            && $this->deadline_at->lt(now());
    }

    /**
     * This task and every subtask use a complete or cancelled status, and this deadline has passed.
     */
    public function isSettledPastDeadline(): bool
    {
        if ($this->status->isActive() || $this->deadline_at === null || ! $this->deadline_at->lt(now())) {
            return false;
        }

        return $this->children->every(fn (self $child) => ! $child->status->isActive());
    }

    public function contextLabel(): string
    {
        return collect([
            $this->category?->name,
            $this->project?->name,
            $this->topic?->name,
        ])->filter()->implode(' · ');
    }
}
