<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\Flow;
use App\Livewire\Meeting;
use App\Livewire\Stats;
use App\Livewire\TaxonomyManager;
use App\Models\Category;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\TaskStatusSetting;
use App\Models\User;
use App\Services\StatusCatalog;
use App\Services\ActivityQuery;
use App\Services\EntryService;
use App\Services\StatsReport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaskGroupTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_group_created_in_manage_shows_above_reports(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('groupName', 'Backlog Tasks')
            ->call('createTaskGroup')
            ->assertHasNoErrors();

        $html = Livewire::actingAs($user)->test(Flow::class)->html();

        $this->assertNotFalse(strpos($html, 'Backlog Tasks'));
        $this->assertLessThan(strpos($html, 'Reports'), strpos($html, 'Backlog Tasks'));
        $this->assertSame(['Tasks', 'Backlog Tasks'], TaskGroup::query()->orderBy('position')->pluck('name')->all());
    }

    public function test_task_groups_can_be_reordered_by_dragging(): void
    {
        $user = User::factory()->create();
        $tasks = TaskGroup::query()->where('name', 'Tasks')->first();
        $backlog = TaskGroup::query()->create(['name' => 'Backlog Tasks', 'color' => '#579bfc', 'position' => 1]);
        $later = TaskGroup::query()->create(['name' => 'Later', 'color' => '#579bfc', 'position' => 2]);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->assertSee('data-reorder-kind="group"', false)
            ->call('moveTaskGroup', $later->id, $tasks->id)
            ->assertHasNoErrors();

        $this->assertSame(
            ['Later', 'Tasks', 'Backlog Tasks'],
            TaskGroup::query()->orderBy('position')->orderBy('id')->pluck('name')->all(),
        );

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('moveTaskGroup', $later->id, $later->id)
            ->call('moveTaskGroup', $later->id, null)
            ->call('moveTaskGroup', 99999, $backlog->id);

        $this->assertSame(
            ['Tasks', 'Backlog Tasks', 'Later'],
            TaskGroup::query()->orderBy('position')->orderBy('id')->pluck('name')->all(),
        );
    }

    public function test_tasks_can_be_reordered_and_moved_between_groups(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $default = TaskGroup::query()->first();
        $backlog = TaskGroup::query()->create(['name' => 'Backlog Tasks', 'color' => '#579bfc', 'position' => 1]);
        $first = $this->task($category->id, 'First task', '2026-12-20');
        $second = $this->task($category->id, 'Second task', '2026-12-22');

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('moveTask', $second->id, $default->id, $first->id)
            ->call('moveTask', $first->id, $backlog->id, null);

        $this->assertSame([$second->id], Task::query()->where('task_group_id', $default->id)->orderBy('position')->pluck('id')->all());
        $this->assertSame([$first->id], Task::query()->where('task_group_id', $backlog->id)->orderBy('position')->pluck('id')->all());
    }

    public function test_deadline_and_status_sorts_replace_custom_order_until_cleared(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $group = TaskGroup::query()->first();
        $later = $this->task($category->id, 'Late task', '2026-12-20');
        $sooner = $this->task($category->id, 'Early task', '2026-12-02');
        $sooner->update(['status' => TaskStatus::Todo()]);
        $later->update(['status' => TaskStatus::InProgress()]);

        $component = Livewire::actingAs($user)->test(Flow::class);

        $this->assertLessThan(strpos($component->html(), 'Early task'), strpos($component->html(), 'Late task'));

        $component->call('sortGroup', $group->id, 'deadline');
        $this->assertLessThan(strpos($component->html(), 'Late task'), strpos($component->html(), 'Early task'));

        $component->call('sortGroup', $group->id, 'status');
        $this->assertLessThan(strpos($component->html(), 'Late task'), strpos($component->html(), 'Early task'));

        $component->call('sortGroup', $group->id, 'status');
        $this->assertLessThan(strpos($component->html(), 'Early task'), strpos($component->html(), 'Late task'));

        $before = [$later->position, $sooner->fresh()->position];
        $component->call('moveTask', $sooner->id, $group->id, $later->id);
        $this->assertSame($before, [$later->fresh()->position, $sooner->fresh()->position]);

        $component->call('sortGroup', $group->id, 'status');
        $this->assertLessThan(strpos($component->html(), 'Early task'), strpos($component->html(), 'Late task'));

        $component->call('moveTask', $sooner->id, $group->id, $later->id);
        $this->assertSame([1, 2], [$sooner->fresh()->position, $later->fresh()->position]);
    }

    public function test_a_new_task_lands_in_the_chosen_group(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $backlog = TaskGroup::query()->create(['name' => 'Backlog Tasks', 'color' => '#579bfc', 'position' => 1]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Leave it for later')
            ->set('lineType', 'task')
            ->set('context', 'category:'.$category->id)
            ->set('taskGroupId', (string) $backlog->id)
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '09:30')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($backlog->id, Task::query()->first()->task_group_id);
    }

    public function test_task_groups_fold_on_the_tasks_page(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('task-group__fold')
            ->assertSee('flow-group-');
    }

    public function test_a_group_can_be_left_out_of_meetings(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $backlog = TaskGroup::query()->create(['name' => 'Backlog Tasks', 'color' => '#579bfc', 'position' => 1]);
        $hidden = app(EntryService::class)->recordTask('Hidden task', Carbon::parse('2026-12-05 09:00'), $category->id, null, null, null);
        $hidden->task->update(['task_group_id' => $backlog->id]);
        app(EntryService::class)->recordTask('Visible task', Carbon::parse('2026-12-05 10:00'), $category->id, null, null, null);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('toggleTaskGroupMeeting', $backlog->id)
            ->assertHasNoErrors();

        $this->assertFalse($backlog->fresh()->show_in_meeting);

        Livewire::actingAs($user)
            ->test(Meeting::class)
            ->assertDontSee('Hidden task')
            ->assertDontSee('Backlog Tasks')
            ->assertSee('Visible task');

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Hidden task')
            ->assertSee('Backlog Tasks');

        Carbon::setTestNow();
    }

    public function test_a_group_can_be_left_out_of_stats(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $backlog = TaskGroup::query()->create(['name' => 'Backlog Tasks', 'color' => '#579bfc', 'position' => 1]);
        $hidden = app(EntryService::class)->recordTask('Gizli is', Carbon::parse('2026-12-05 09:00'), $category->id, null, null, null);
        $hidden->task->update(['task_group_id' => $backlog->id]);
        app(EntryService::class)->recordTask('Gorunen is', Carbon::parse('2026-12-05 10:00'), $category->id, null, null, null);
        app(EntryService::class)->recordMovement('Serbest rapor', Carbon::parse('2026-12-05 11:00'), $category->id, null, null, null);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('toggleTaskGroupStats', $backlog->id)
            ->assertHasNoErrors();

        $this->assertFalse($backlog->fresh()->show_in_stats);

        $report = new StatsReport(new ActivityQuery(
            from: Carbon::parse('2026-11-30')->startOfDay(),
            to: Carbon::parse('2026-12-06')->endOfDay(),
        ));

        $this->assertSame(1, $report->snapshot()['open']);
        $this->assertSame(1, $report->period()['opened']);
        $this->assertSame(1, $report->period()['reports']);

        Livewire::actingAs($user)
            ->test(Stats::class)
            ->assertDontSee('Gizli is')
            ->assertSee('Gorunen is')
            ->assertSee('Serbest rapor');

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Gizli is')
            ->assertSee('Backlog Tasks');

        Carbon::setTestNow();
    }

    public function test_settled_tasks_past_their_deadline_hide_until_the_toggle(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $backlog = TaskGroup::query()->create(['name' => 'Backlog Tasks', 'color' => '#579bfc', 'position' => 1]);

        $this->task($category->id, 'Acik is', '2026-12-01');
        $early = $this->task($category->id, 'Erken biten', '2026-12-20');
        $early->update(['status' => TaskStatus::Done()]);
        $undated = $this->task($category->id, 'Tarihsiz biten', null);
        $undated->update(['status' => TaskStatus::Done()]);

        $retired = $this->task($category->id, 'Suresi gecen', '2026-12-01');
        $retired->update(['status' => TaskStatus::Done()]);
        $childDone = $this->task($category->id, 'Biten alt', '2026-12-20');
        $childDone->update(['parent_id' => $retired->id, 'status' => TaskStatus::Cancelled()]);

        $mixed = $this->task($category->id, 'Acik alti olan', '2026-12-01');
        $mixed->update(['status' => TaskStatus::Done()]);
        $childOpen = $this->task($category->id, 'Suren alt', null);
        $childOpen->update(['parent_id' => $mixed->id]);

        $alone = $this->task($category->id, 'Tek basina biten', '2026-12-02');
        $alone->update(['status' => TaskStatus::Done(), 'task_group_id' => $backlog->id]);

        TaskStatusSetting::query()->where('value', 'blocked')->update(['completes' => true]);
        app(StatusCatalog::class)->flush();
        $custom = $this->task($category->id, 'Ozel kapanan', '2026-12-03');
        $custom->update(['status' => TaskStatus::Blocked()]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Acik is')
            ->assertSee('Erken biten')
            ->assertSee('Tarihsiz biten')
            ->assertSee('Acik alti olan')
            ->assertSee('Suren alt')
            ->assertDontSee('Suresi gecen')
            ->assertDontSee('Biten alt')
            ->assertDontSee('Tek basina biten')
            ->assertDontSee('Ozel kapanan')
            ->assertSee('Show finished (3)')
            ->assertSee('Finished tasks are hidden.')
            ->call('toggleFinished')
            ->assertSee('Suresi gecen')
            ->assertSee('Biten alt')
            ->assertSee('Tek basina biten')
            ->assertSee('Ozel kapanan')
            ->assertDontSee('Finished tasks are hidden.');

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Suresi gecen')
            ->call('toggleFinished')
            ->assertDontSee('Suresi gecen');
    }

    public function test_deleting_a_group_moves_its_tasks_and_the_last_group_stays(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $default = TaskGroup::query()->first();
        $backlog = TaskGroup::query()->create(['name' => 'Backlog Tasks', 'color' => '#579bfc', 'position' => 1]);
        $task = $this->task($category->id, 'Task to move', null);
        $task->update(['task_group_id' => $backlog->id, 'position' => 1]);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('deleteTaskGroup', $backlog->id)
            ->assertHasNoErrors();

        $this->assertSame($default->id, $task->fresh()->task_group_id);
        $this->assertNull(TaskGroup::query()->find($backlog->id));

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('deleteTaskGroup', $default->id)
            ->assertHasErrors('record');
    }

    private function task(int $categoryId, string $title, ?string $deadline): Task
    {
        return app(EntryService::class)->recordTask(
            $title,
            Carbon::parse('2026-12-01 09:00'),
            $categoryId,
            null,
            null,
            $deadline ? Carbon::parse($deadline.' 18:00') : null,
        )->task;
    }
}
