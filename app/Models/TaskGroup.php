<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaskGroup extends Model
{
    protected $fillable = [
        'name',
        'color',
        'position',
        'show_in_meeting',
        'show_in_stats',
    ];

    protected function casts(): array
    {
        return [
            'show_in_meeting' => 'boolean',
            'show_in_stats' => 'boolean',
        ];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->whereNull('parent_id')->orderBy('position')->orderBy('id');
    }

    public static function defaultId(): ?int
    {
        $id = static::query()->orderBy('position')->orderBy('id')->value('id');

        return $id !== null ? (int) $id : null;
    }
}
