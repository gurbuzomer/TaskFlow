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

class DueViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_deadline_views_filter_overdue_this_week_and_no_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 12:00'));

        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);

        $overdue = Task::query()->findOrFail($service->recordTask(
            'Late work',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            Carbon::parse('2026-12-10 18:00'),
        )->task_id);

        $thisWeek = Task::query()->findOrFail($service->recordTask(
            'Week work',
            Carbon::parse('2026-12-14 09:00'),
            $category->id,
            null,
            null,
            Carbon::parse('2026-12-17 18:00'),
        )->task_id);

        $noDate = Task::query()->findOrFail($service->recordTask(
            'Open work',
            Carbon::parse('2026-12-14 09:00'),
            $category->id,
            null,
            null,
            null,
        )->task_id);

        $this->assertTrue($overdue->fresh()->isOverdue());
        $this->assertNull($noDate->deadline_at);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('timeframe', 'all')
            ->set('dueView', 'overdue')
            ->assertSee('Late work')
            ->assertDontSee('Week work')
            ->assertDontSee('Open work')
            ->set('dueView', 'this_week')
            ->assertSee('Week work')
            ->assertDontSee('Late work')
            ->assertDontSee('Open work')
            ->set('dueView', 'no_date')
            ->assertSee('Open work')
            ->assertDontSee('Late work')
            ->assertDontSee('Week work');

        Carbon::setTestNow();
    }
}
