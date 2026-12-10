<?php

namespace App\Models;

use App\Support\PersonName;
use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    protected $fillable = [
        'name',
        'name_key',
    ];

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
            ->orderBy('name_key')
            ->get()
            ->map(fn (self $person) => [
                'name' => $person->name,
                'label' => $person->readable(),
            ])
            ->all();
    }
}
