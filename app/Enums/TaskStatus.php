<?php

namespace App\Enums;

use App\Services\StatusCatalog;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;

final class TaskStatus implements Castable
{
    /** @var array<string, self> */
    private static array $pool = [];

    private function __construct(public readonly string $value) {}

    public static function Todo(): self
    {
        return self::from('todo');
    }

    public static function InProgress(): self
    {
        return self::from('in_progress');
    }

    public static function Blocked(): self
    {
        return self::from('blocked');
    }

    public static function InReview(): self
    {
        return self::from('in_review');
    }

    public static function Done(): self
    {
        return self::from('done');
    }

    public static function Cancelled(): self
    {
        return self::from('cancelled');
    }

    public static function castUsing(array $arguments): CastsAttributes
    {
        return new class implements CastsAttributes, SerializesCastableAttributes
        {
            public function get(Model $model, string $key, mixed $value, array $attributes): ?TaskStatus
            {
                return is_string($value) && $value !== '' ? TaskStatus::from($value) : null;
            }

            public function set(Model $model, string $key, mixed $value, array $attributes): ?string
            {
                if ($value instanceof TaskStatus) {
                    return $value->value;
                }

                return is_string($value) ? $value : null;
            }

            public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
            {
                return $value instanceof TaskStatus ? $value->value : (is_string($value) ? $value : null);
            }
        };
    }

    public static function from(string $value): self
    {
        return self::$pool[$value] ??= new self($value);
    }

    public static function tryFrom(?string $value): ?self
    {
        if ($value === null || ! preg_match('/^[a-z0-9_]{1,32}$/', $value)) {
            return null;
        }

        return self::from($value);
    }

    /**
     * @return list<self>
     */
    public static function builtins(): array
    {
        return [
            self::Todo(),
            self::InProgress(),
            self::Blocked(),
            self::InReview(),
            self::Done(),
            self::Cancelled(),
        ];
    }

    /**
     * @return list<string>
     */
    public static function builtinValues(): array
    {
        return array_map(fn (self $status) => $status->value, self::builtins());
    }

    public function cssClass(): string
    {
        return match ($this->value) {
            'done' => 'status-cell--done',
            'in_progress' => 'status-cell--working',
            'blocked' => 'status-cell--stuck',
            'todo' => 'status-cell--todo',
            'in_review' => 'status-cell--review',
            'cancelled' => 'status-cell--cancelled',
            default => 'status-cell--todo',
        };
    }

    public function label(): string
    {
        return app(StatusCatalog::class)->label($this);
    }

    public function textColor(): string
    {
        return app(StatusCatalog::class)->textColor($this);
    }

    public function backgroundColor(): string
    {
        return app(StatusCatalog::class)->backgroundColor($this);
    }

    public function isSelectable(): bool
    {
        return app(StatusCatalog::class)->selectable($this);
    }

    public function isActive(): bool
    {
        return app(StatusCatalog::class)->isOpen($this);
    }

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return app(StatusCatalog::class)->ordered();
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::ordered());
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return array_values(array_map(
            fn (self $status) => $status->value,
            array_filter(self::ordered(), fn (self $status) => $status->isActive()),
        ));
    }
}
