<?php

namespace Tests\Feature;

use App\Livewire\Flow;
use App\Livewire\Meeting;
use App\Livewire\TaxonomyManager;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\EntryService;
use App\Support\ContextView;
use App\Support\TaskWindow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_tasks_page_keeps_recent_work_and_can_search_it(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        $old = $this->task($category->id, 'Eski kabuk', '2026-01-15 09:00');
        $this->ageTask($old, '2026-01-15 09:00');
        $fresh = $this->task($category->id, 'Taze parca', '2026-12-02 10:00', $old->id);
        $recent = $this->task($category->id, 'Alpha board', '2026-12-01 09:00');
        $mid = $this->task($category->id, 'Beta notes', '2026-08-01 09:00');
        $this->ageTask($mid, '2026-08-01 09:00');
        $fortnight = $this->task($category->id, 'Hafta notu', '2026-11-28 09:00');
        $this->ageTask($fortnight, '2026-11-28 09:00');

        $oldReport = app(EntryService::class)->recordMovement('Old report line', Carbon::parse('2026-01-10 09:00'), $category->id, null, null, null);
        $this->ageActivity($oldReport, '2026-01-10 09:00');
        app(EntryService::class)->recordMovement('Gamma note', Carbon::parse('2026-12-03 09:00'), $category->id, null, null, null);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Collapse groups')
            ->assertSee('Expand groups')
            ->assertSee('Collapse sub-tasks')
            ->assertSee('Expand sub-tasks')
            ->assertSee('Copy report')
            ->assertSee('task-group--reports', false)
            ->assertSee('3 months')
            ->assertSee('2 months')
            ->assertSee('2 weeks')
            ->assertSee('1 week')
            ->assertSee('Eski kabuk')
            ->assertSee('Taze parca')
            ->assertSee('Alpha board')
            ->assertSee('Beta notes')
            ->assertSee('Gamma note')
            ->assertDontSee('Old report line')
            ->set('search', 'Alpha')
            ->assertSee('Alpha board')
            ->assertDontSee('Beta notes')
            ->assertDontSee('Gamma note')
            ->assertSee('No matching reports.')
            ->set('search', 'Gamma')
            ->assertSee('Gamma note')
            ->assertDontSee('Alpha board')
            ->assertSee('No matching tasks.')
            ->set('search', '')
            ->set('timeframe', '1m')
            ->assertSee('Alpha board')
            ->assertSee('Taze parca')
            ->assertDontSee('Beta notes')
            ->set('timeframe', '2w')
            ->assertSee('Hafta notu')
            ->assertDontSee('Beta notes')
            ->set('timeframe', '1w')
            ->assertSee('Gamma note')
            ->assertDontSee('Hafta notu')
            ->set('timeframe', 'all')
            ->assertSee('Beta notes')
            ->assertSee('Old report line');

        $this->assertNotNull($fresh);
        $this->assertNotNull($recent);
    }

    public function test_manage_stores_the_default_tasks_timeframe(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $old = $this->task($category->id, 'Eski kabuk', '2026-01-15 09:00');
        $this->ageTask($old, '2026-01-15 09:00');

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->assertSee('Default timeframe')
            ->set('tasksTimeframe', 'all')
            ->assertHasNoErrors();

        $this->assertSame('all', Setting::getValue(TaskWindow::KEY, '6m'));

        session()->forget('flow.timeframe');

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Eski kabuk');

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('tasksTimeframe', 'nope');

        $this->assertSame('all', Setting::getValue(TaskWindow::KEY, '6m'));
    }

    public function test_manage_switches_task_and_meeting_tables_between_tags_and_columns(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'color' => '#112233', 'is_active' => true]);
        $project = Project::query()->create(['name' => 'Site', 'color' => '#445566', 'category_id' => $category->id, 'is_active' => true]);
        $topic = Topic::query()->create(['name' => 'Plan', 'color' => '#778899', 'category_id' => null, 'is_active' => true]);
        $service = app(EntryService::class);
        $task = $service->recordTask('Etiket isi', Carbon::parse('2026-12-09 09:00'), $category->id, $project->id, $topic->id, null);
        $service->recordMovement('Etiket notu', Carbon::parse('2026-12-09 10:00'), $category->id, $project->id, $topic->id, $task->task_id);

        $tags = Livewire::actingAs($user)->test(Flow::class);
        $tags->assertSee('role="columnheader">Tags', false)
            ->assertDontSee('role="columnheader">Project', false)
            ->assertSee('task-row__cell task-row__tags', false)
            ->assertSee('data-tag="project"', false)
            ->assertSee('data-tag="category"', false)
            ->assertSee('data-tag="topic"', false)
            ->assertSee('Etiket isi')
            ->assertSee('Etiket notu');

        $this->assertMatchesRegularExpression('/task-row__tags[\s\S]*Site[\s\S]*Operations[\s\S]*Plan/', $tags->html());

        Livewire::actingAs($user)
            ->test(Meeting::class)
            ->assertSee('role="columnheader">Tags', false)
            ->assertDontSee('role="columnheader">Category', false)
            ->assertSee('Etiket isi');

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->assertSet('contextView', ContextView::TAGS)
            ->assertSee('Table view')
            ->set('contextView', ContextView::COLUMNS)
            ->assertHasNoErrors();

        $this->assertSame(ContextView::COLUMNS, Setting::getValue(ContextView::KEY, ContextView::TAGS));

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('role="columnheader">Project', false)
            ->assertSee('role="columnheader">Category', false)
            ->assertSee('role="columnheader">Topic', false)
            ->assertDontSee('role="columnheader">Tags', false)
            ->assertDontSee('task-row__cell task-row__tags', false);

        Livewire::actingAs($user)
            ->test(Meeting::class)
            ->assertSee('role="columnheader">Project', false)
            ->assertDontSee('role="columnheader">Tags', false);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('contextView', 'nope');

        $this->assertSame(ContextView::COLUMNS, Setting::getValue(ContextView::KEY, ContextView::TAGS));
    }

    private function task(int $categoryId, string $title, string $at, ?int $parentId = null): Task
    {
        return app(EntryService::class)->recordTask(
            $title,
            Carbon::parse($at),
            $categoryId,
            null,
            null,
            null,
            $parentId,
        )->task;
    }

    private function ageTask(Task $task, string $at): void
    {
        Task::query()->whereKey($task->id)->update([
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        Activity::query()->where('task_id', $task->id)->update([
            'occurred_at' => $at,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function ageActivity(Activity $activity, string $at): void
    {
        Activity::query()->whereKey($activity->id)->update([
            'occurred_at' => $at,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
