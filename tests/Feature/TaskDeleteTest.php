<?php

namespace Tests\Feature;

use App\Livewire\Flow;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_task_can_be_deleted_and_restored(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $activity = app(EntryService::class)->recordTask(
            'Wrong task',
            Carbon::parse('2026-12-09 09:00'),
            $category->id,
            null,
            null,
            null,
        );
        $task = Task::query()->findOrFail($activity->task_id);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('timeframe', 'all')
            ->assertSee('Wrong task')
            ->call('deleteTask', $task->id)
            ->assertDontSee('Wrong task')
            ->assertSee('Task deleted.')
            ->assertSee('Undo');

        $this->assertSoftDeleted($task);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('undoTaskIds', [$task->id])
            ->set('undoNotice', 'Task deleted.')
            ->call('undoDeleteTask')
            ->assertSee('Wrong task');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'deleted_at' => null,
        ]);
    }

    public function test_deleting_a_root_soft_deletes_subtasks(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);
        $root = Task::query()->findOrFail($service->recordTask(
            'Parent',
            Carbon::parse('2026-12-09 09:00'),
            $category->id,
            null,
            null,
            null,
        )->task_id);
        $child = Task::query()->findOrFail($service->recordTask(
            'Child',
            Carbon::parse('2026-12-09 09:05'),
            $category->id,
            null,
            null,
            null,
            $root->id,
        )->task_id);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('deleteTask', $root->id);

        $this->assertSoftDeleted($root);
        $this->assertSoftDeleted($child);
    }
}
