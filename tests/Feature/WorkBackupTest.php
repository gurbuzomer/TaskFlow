<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Services\EntryService;
use App\Services\WorkBackup;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_json_backup_round_trips_work_data(): void
    {
        User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $taskId = app(EntryService::class)->recordTask(
            'Backup me',
            Carbon::parse('2026-12-09 09:00'),
            $category->id,
            null,
            null,
            null,
        )->task_id;

        $backup = app(WorkBackup::class);
        $payload = $backup->exportJson();

        Task::query()->findOrFail($taskId)->delete();
        $this->assertSoftDeleted('tasks', ['id' => $taskId]);

        // Soft-deleted rows still sit in export; force a clean import scene.
        Task::withTrashed()->findOrFail($taskId)->forceDelete();
        $this->assertDatabaseMissing('tasks', ['id' => $taskId]);

        $backup->importJson($payload);

        $this->assertDatabaseHas('tasks', [
            'id' => $taskId,
            'title' => 'Backup me',
        ]);
        $this->assertDatabaseHas('categories', [
            'name' => 'Operations',
        ]);
    }

    public function test_sql_backup_contains_inserts(): void
    {
        Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        $sql = app(WorkBackup::class)->exportSql();

        $this->assertStringContainsString('INSERT INTO `categories`', $sql);
        $this->assertStringContainsString('Operations', $sql);
    }
}
