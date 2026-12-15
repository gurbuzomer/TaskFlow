<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Livewire\Flow;
use App\Livewire\TaskPage;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskCriticalTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_task_can_be_marked_critical_warning_and_cleared(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $activity = app(EntryService::class)->recordTask(
            'Ship the board',
            Carbon::parse('2026-12-09 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        $task = Task::query()->findOrFail($activity->task_id);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Set Critical')
            ->assertSee('Set Warning')
            ->assertSee('Copy Title')
            ->assertSee('Delete')
            ->assertDontSee('Unset Critical')
            ->assertDontSeeHtml('aria-label="Critical"')
            ->call('setTaskPriority', $task->id, 'critical')
            ->assertSee('Unset Critical')
            ->assertSeeHtml('aria-label="Critical"');

        $task->refresh();
        $this->assertSame(TaskPriority::Critical, $task->priority);

        $html = Livewire::actingAs($user)->test(Flow::class)->html();
        $mark = strpos($html, 'aria-label="Critical"');
        $title = strpos($html, 'task-row__title">Ship the board');

        $this->assertNotFalse($mark);
        $this->assertNotFalse($title);
        $this->assertLessThan($title, $mark);
        $this->assertStringContainsString('data-title="Ship the board"', $html);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('setTaskPriority', $task->id, 'warning')
            ->assertSee('Unset Warning')
            ->assertSeeHtml('aria-label="Warning"')
            ->assertDontSeeHtml('aria-label="Critical"');

        $this->assertSame(TaskPriority::Warning, $task->refresh()->priority);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('setTaskPriority', $task->id, 'normal')
            ->assertSee('Set Critical')
            ->assertDontSee('Unset Critical')
            ->assertDontSeeHtml('aria-label="Critical"')
            ->assertDontSeeHtml('aria-label="Warning"');

        $this->assertSame(TaskPriority::Normal, $task->refresh()->priority);

        Livewire::actingAs($user)
            ->test(TaskPage::class, ['task' => $task->fresh()])
            ->assertDontSeeHtml('aria-label="Critical"');

        $task->priority = TaskPriority::Critical;
        $task->save();

        Livewire::actingAs($user)
            ->test(TaskPage::class, ['task' => $task->fresh()])
            ->assertSeeHtml('aria-label="Critical"')
            ->assertSee('Ship the board');
    }

    public function test_flag_filter_keeps_only_critical_tasks(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);

        $normal = Task::query()->findOrFail($service->recordTask(
            'Normal work',
            Carbon::parse('2026-12-09 09:00'),
            $category->id,
            null,
            null,
            null,
        )->task_id);

        $critical = Task::query()->findOrFail($service->recordTask(
            'Critical work',
            Carbon::parse('2026-12-09 10:00'),
            $category->id,
            null,
            null,
            null,
        )->task_id);
        $critical->update(['priority' => TaskPriority::Critical]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('timeframe', 'all')
            ->set('flagFilter', 'critical')
            ->assertSee('Critical work')
            ->assertDontSee('Normal work');

        $this->assertSame(TaskPriority::Normal, $normal->priority);
    }
}
