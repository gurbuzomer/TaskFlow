<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskStatusSetting extends Model
{
    protected $table = 'task_statuses';

    protected $fillable = [
        'value',
        'label',
        'color',
        'background_color',
        'completes',
        'cancels',
        'is_active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'completes' => 'boolean',
            'cancels' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
