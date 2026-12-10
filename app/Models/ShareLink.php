<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ShareLink extends Model
{
    protected $fillable = [
        'token',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'revoked_at' => 'datetime',
        ];
    }

    public static function open(): ?self
    {
        return static::query()->whereNull('revoked_at')->latest('id')->first();
    }

    public static function issue(): self
    {
        static::query()->whereNull('revoked_at')->update(['revoked_at' => now()]);

        return static::query()->create([
            'token' => Str::random(48),
        ]);
    }
}
