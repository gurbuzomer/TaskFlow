<?php

namespace Tests\Feature;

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

    public function test_a_task_can_be_marked_critical_from_the_list_and_cleared_again(): void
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
            ->assertSee('Copy Title')
            ->assertDontSee('Unset Critical')
            ->assertDontSeeHtml('aria-label="Critical"')
            ->call('setTaskCritical', $task->id, true)
            ->assertSee('Unset Critical')
            ->assertSeeHtml('aria-label="Critical"');

        $task->refresh();
        $this->assertTrue($task->is_critical);

        $html = Livewire::actingAs($user)->test(Flow::class)->html();
        $mark = strpos($html, 'aria-label="Critical"');
        $title = strpos($html, 'task-row__title">Ship the board');

        $this->assertNotFalse($mark);
        $this->assertNotFalse($title);
        $this->assertLessThan($title, $mark);
        $this->assertStringContainsString('data-title="Ship the board"', $html);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('setTaskCritical', $task->id, false)
            ->assertSee('Set Critical')
            ->assertDontSee('Unset Critical')
            ->assertDontSeeHtml('aria-label="Critical"');

        $this->assertFalse($task->refresh()->is_critical);

        Livewire::actingAs($user)
            ->test(TaskPage::class, ['task' => $task->fresh()])
            ->assertDontSeeHtml('aria-label="Critical"');

        $task->is_critical = true;
        $task->save();

        Livewire::actingAs($user)
            ->test(TaskPage::class, ['task' => $task->fresh()])
            ->assertSeeHtml('aria-label="Critical"')
            ->assertSee('Ship the board');
    }
};
