<?php

namespace App\Models;

use App\Support\PersonName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Person extends Model
{
    protected $fillable = [
        'name',
        'name_key',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'person_task')->orderByDesc('tasks.updated_at');
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'activity_person')->orderByDesc('activities.occurred_at');
    }

    public function readable(): string
    {
        return PersonName::readable($this->name);
    }

    /**
     * @return list<array{name: string, label: string}>
     */
    public static function catalog(): array
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('name_key')
            ->get()
            ->map(fn (self $person) => [
                'name' => $person->name,
                'label' => $person->readable(),
            ])
            ->all();
    }
}
