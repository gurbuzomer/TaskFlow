<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class WorkBackup
{
    /** @var list<string> */
    public const TABLES = [
        'settings',
        'task_status_settings',
        'task_groups',
        'categories',
        'projects',
        'topics',
        'people',
        'tasks',
        'activities',
        'category_task',
        'project_task',
        'topic_task',
        'person_task',
        'activity_category',
        'activity_project',
        'activity_topic',
        'activity_person',
        'share_links',
    ];

    /**
     * @return array{version: int, exported_at: string, tables: array<string, list<array<string, mixed>>>}
     */
    public function exportJson(): array
    {
        $tables = [];

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $tables[$table] = $this->rows($table);
        }

        return [
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'tables' => $tables,
        ];
    }

    public function exportSql(): string
    {
        $lines = [
            '-- TaskFlow work backup',
            '-- '.now()->toDateTimeString(),
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
        ];

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $lines[] = 'DELETE FROM `'.$table.'`;';

            foreach ($this->rows($table) as $row) {
                $values = [];

                foreach ($row as $value) {
                    $values[] = $this->sqlValue($value);
                }

                $columns = array_map(fn (string $column) => '`'.$column.'`', array_keys($row));
                $lines[] = 'INSERT INTO `'.$table.'` ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).');';
            }

            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function importJson(array $payload): void
    {
        if (($payload['version'] ?? null) !== 1 || ! is_array($payload['tables'] ?? null)) {
            throw ValidationException::withMessages([
                'backup' => 'This file is not a TaskFlow JSON backup.',
            ]);
        }

        /** @var array<string, list<array<string, mixed>>> $tables */
        $tables = $payload['tables'];

        DB::transaction(function () use ($tables) {
            Schema::disableForeignKeyConstraints();

            try {
                foreach (array_reverse(self::TABLES) as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                foreach (self::TABLES as $table) {
                    if (! Schema::hasTable($table) || ! isset($tables[$table]) || ! is_array($tables[$table])) {
                        continue;
                    }

                    foreach ($tables[$table] as $row) {
                        if (! is_array($row)) {
                            continue;
                        }

                        DB::table($table)->insert($row);
                    }
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(string $table): array
    {
        $query = DB::table($table);

        if (Schema::hasColumn($table, 'id')) {
            $query->orderBy('id');
        }

        return $query->get()->map(fn ($row) => (array) $row)->all();
    }

    private function sqlValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return "'".str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $value)."'";
    }
}
