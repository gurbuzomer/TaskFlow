<?php

namespace Tests\Feature;

use App\Enums\ActivityKind;
use App\Enums\TaskStatus;
use App\Livewire\Flow;
use App\Livewire\ReportEditor;
use App\Livewire\TaskEditor;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Project;
use App\Models\ShareLink;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\ActivityQuery;
use App\Services\ContextCatalog;
use App\Services\EntryService;
use App\Support\ActivityLog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class WorkLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_line_creates_a_task_and_an_activity(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Prepare the weekly report')
            ->set('lineType', 'task')
            ->set('context', 'category:'.$category->id)
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '09:30')
            ->set('deadlineDate', '2026-12-10')
            ->set('deadlineTime', '18:00')
            ->call('save')
            ->assertHasNoErrors();

        $task = Task::query()->first();
        $activity = Activity::query()->first();

        $this->assertNotNull($task);
        $this->assertSame('Prepare the weekly report', $task->title);
        $this->assertSame(TaskStatus::Todo(), $task->status);
        $this->assertSame('2026-12-01 09:30', $task->started_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-10 18:00', $task->deadline_at->format('Y-m-d H:i'));
        $this->assertSame(ActivityKind::TaskCreated, $activity->kind);
        $this->assertSame($task->id, $activity->task_id);
    }

    public function test_a_task_can_keep_a_project_from_another_category(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $other = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $project = Project::query()->create([
            'category_id' => $other->id,
            'name' => 'Site',
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('chooseContext', 'project:'.$project->id)
            ->call('chooseContext', 'category:'.$category->id)
            ->assertSet('projectIds', [(string) $project->id])
            ->assertSet('categoryIds', [(string) $other->id, (string) $category->id])
            ->set('body', 'Independent task')
            ->set('lineType', 'task')
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '09:30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSeeHtml(route('categories.history', $category));

        $task = Task::query()->first();

        $this->assertEqualsCanonicalizing([$category->id, $other->id], $task->contextIds('categories', 'category_id'));
        $this->assertSame([$project->id], $task->contextIds('projects', 'project_id'));

        app(EntryService::class)->revise(
            $task,
            $task->title,
            $task->status,
            null,
            false,
            Carbon::parse('2026-12-03 15:00'),
            null,
            $other->id,
            $project->id,
            null,
            true,
        );

        $task->refresh();
        $this->assertSame($other->id, $task->category_id);
        $this->assertSame($project->id, $task->project_id);
    }

    public function test_a_task_and_report_can_keep_a_topic_from_another_category(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $other = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $topic = Topic::query()->create([
            'category_id' => $other->id,
            'name' => 'Renk',
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('chooseContext', 'topic:'.$topic->id)
            ->call('chooseContext', 'category:'.$category->id)
            ->assertSet('topicIds', [(string) $topic->id])
            ->assertSet('categoryIds', [(string) $other->id, (string) $category->id])
            ->set('body', 'Independent topic')
            ->set('lineType', 'task')
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '09:30')
            ->call('save')
            ->assertHasNoErrors();

        $task = Task::query()->first();

        $this->assertEqualsCanonicalizing([$category->id, $other->id], $task->contextIds('categories', 'category_id'));
        $this->assertSame($topic->id, $task->topic_id);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('chooseContext', 'category:'.$category->id)
            ->call('chooseContext', 'topic:'.$topic->id)
            ->assertSet('categoryIds', [(string) $category->id])
            ->assertSet('topicIds', [(string) $topic->id])
            ->set('body', 'Rapor notu')
            ->set('lineType', 'movement')
            ->set('occurredDate', '2026-12-02')
            ->set('occurredTime', '11:00')
            ->call('save')
            ->assertHasNoErrors();

        $report = Activity::query()->where('kind', ActivityKind::Movement)->first();

        $this->assertSame($category->id, $report->category_id);
        $this->assertSame($topic->id, $report->topic_id);

        Livewire::actingAs($user)
            ->test(TaskEditor::class)
            ->dispatch('edit-task', taskId: $task->id)
            ->assertSee('Renk')
            ->set('topicIds', [(string) $topic->id])
            ->set('categoryIds', [(string) $category->id])
            ->assertSet('topicIds', [(string) $topic->id])
            ->call('save')
            ->assertHasNoErrors();

        $task->refresh();
        $this->assertSame($category->id, $task->category_id);
        $this->assertSame($topic->id, $task->topic_id);
    }

    public function test_a_report_can_use_a_project_without_a_category(): void
    {
        $user = User::factory()->create();
        $project = Project::query()->create([
            'category_id' => null,
            'name' => 'Serbest',
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Kategorisiz not')
            ->set('lineType', 'movement')
            ->set('projectIds', [(string) $project->id])
            ->set('occurredDate', '2026-12-02')
            ->set('occurredTime', '11:00')
            ->call('save')
            ->assertHasNoErrors();

        $report = Activity::query()->first();

        $this->assertSame(ActivityKind::Movement, $report->kind);
        $this->assertNull($report->category_id);
        $this->assertSame($project->id, $report->project_id);
    }

    public function test_a_new_task_and_report_can_store_formatted_details(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $note = '<p>Plan <strong>net</strong></p><script>alert(1)</script>';

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Detailed task')
            ->set('note', $note)
            ->set('lineType', 'task')
            ->set('context', 'category:'.$category->id)
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '09:30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Plan')
            ->assertSee('net')
            ->assertDontSee('alert(1)');

        $task = Task::query()->first();
        $this->assertStringContainsString('<strong>net</strong>', $task->details);
        $this->assertStringNotContainsString('script', $task->details);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Short report')
            ->set('note', '<p><u>underlined</u></p>')
            ->set('lineType', 'movement')
            ->set('context', 'category:'.$category->id)
            ->set('occurredDate', '2026-12-02')
            ->set('occurredTime', '11:00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('underlined');

        $report = Activity::query()->where('kind', ActivityKind::Movement)->first();
        $this->assertStringContainsString('<u>underlined</u>', (string) data_get($report->meta, 'details'));
    }

    public function test_movement_does_not_create_a_task(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Talked with the client')
            ->set('lineType', 'movement')
            ->set('context', 'category:'.$category->id)
            ->set('occurredDate', '2026-12-02')
            ->set('occurredTime', '11:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(0, Task::query()->count());
        $this->assertSame(ActivityKind::Movement, Activity::query()->first()->kind);
    }

    public function test_revising_a_task_appends_a_second_activity(): void
    {
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $activity = app(EntryService::class)->recordTask(
            'First title',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        app(EntryService::class)->revise(
            $activity->task,
            'New title',
            TaskStatus::Done(),
            null,
            false,
            Carbon::parse('2026-12-03 15:00'),
        );

        $created = Activity::query()->oldest('id')->first();
        $updated = Activity::query()->latest('id')->first();
        ActivityLog::stamp(collect([$created, $updated]));

        $this->assertSame(2, Activity::query()->count());
        $this->assertSame(ActivityKind::TaskUpdated, $updated->kind);
        $this->assertSame(TaskStatus::Done(), $activity->task->fresh()->status);
        $this->assertNotNull($activity->task->fresh()->completed_at);
        $this->assertSame(TaskStatus::Todo(), $created->getAttribute('logged_status'));
        $this->assertSame(TaskStatus::Done(), $updated->getAttribute('logged_status'));
        $this->assertSame('DONE', TaskStatus::Done()->label());
        $this->assertSame('New title', $updated->logTitle());
        $this->assertStringContainsString('TO DO → DONE', $updated->logDetail());
    }

    public function test_editing_a_task_keeps_its_details_and_the_page_shows_them(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $created = app(EntryService::class)->recordTask(
            'Detailed task',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
            null,
            '<ul><li>Cards are ready</li></ul>',
        );
        $task = $created->task;

        Livewire::actingAs($user)
            ->test(TaskEditor::class)
            ->dispatch('edit-task', taskId: $task->id)
            ->assertSet('note', '<ul><li>Cards are ready</li></ul>')
            ->set('status', TaskStatus::InProgress()->value)
            ->call('save')
            ->assertHasNoErrors();

        $task->refresh();
        $this->assertSame('<ul><li>Cards are ready</li></ul>', $task->details);
        $this->assertSame(2, Activity::query()->where('task_id', $task->id)->count());

        Livewire::actingAs($user)
            ->test(TaskEditor::class)
            ->dispatch('edit-task', taskId: $task->id)
            ->set('note', '<p>Cards are done</p>')
            ->call('save')
            ->assertHasNoErrors();

        $task->refresh();
        $this->assertSame('<p>Cards are done</p>', $task->details);

        $this->actingAs($user)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Cards are done')
            ->assertSee('Details updated')
            ->assertSee('History');

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('Detailed task')
            ->assertSee('Cards are done')
            ->assertSee('row-preview');
    }

    public function test_a_task_page_lists_only_that_tasks_history(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $activity = app(EntryService::class)->recordTask(
            'Prepare the weekly report',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );
        app(EntryService::class)->revise(
            $activity->task,
            'Prepare the weekly report',
            TaskStatus::InReview(),
            null,
            false,
            Carbon::parse('2026-12-03 15:00'),
        );
        app(EntryService::class)->recordTask(
            'Other task',
            Carbon::parse('2026-12-02 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        $this->actingAs($user)
            ->get(route('tasks.show', $activity->task))
            ->assertOk()
            ->assertSee('Prepare the weekly report')
            ->assertSee('TO DO')
            ->assertSee('IN REVIEW')
            ->assertDontSee('Other task');
    }

    public function test_inactive_category_is_hidden_from_the_picker_and_kept_in_reports(): void
    {
        $category = Category::query()->create(['name' => 'Eski', 'is_active' => false]);
        app(EntryService::class)->recordMovement(
            'Eski not',
            Carbon::parse('2026-12-01 10:00'),
            $category->id,
            null,
            null,
            null,
        );

        $keys = app(ContextCatalog::class)->search('', true)->pluck('key');

        $this->assertFalse($keys->contains('category:'.$category->id));
        $this->assertSame(1, (new ActivityQuery(categoryId: $category->id))->builder()->count());
    }

    public function test_a_report_can_be_edited_and_deleted(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $report = app(EntryService::class)->recordMovement(
            'Talked with the client',
            Carbon::parse('2026-12-02 11:00'),
            $category->id,
            null,
            null,
            null,
        );

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSeeHtml('edit-report')
            ->assertSeeHtml('delete-report');

        Livewire::actingAs($user)
            ->test(ReportEditor::class)
            ->dispatch('edit-report', reportId: $report->id)
            ->assertSet('show', true)
            ->set('body', 'Fixed the note')
            ->set('occurredDate', '2026-12-04')
            ->set('occurredTime', '16:15')
            ->call('save')
            ->assertHasNoErrors();

        $report->refresh();
        $this->assertSame('Fixed the note', $report->body);
        $this->assertSame('2026-12-04 16:15', $report->occurred_at->format('Y-m-d H:i'));

        Livewire::actingAs($user)
            ->test(ReportEditor::class)
            ->dispatch('delete-report', reportId: $report->id);

        $this->assertNull(Activity::query()->find($report->id));
    }

    public function test_only_a_report_can_be_deleted(): void
    {
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $created = app(EntryService::class)->recordTask(
            'Prepare the weekly report',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        $this->expectException(ValidationException::class);

        app(EntryService::class)->deleteMovement($created);
    }

    public function test_guest_can_open_a_share_link_until_it_is_revoked(): void
    {
        $link = ShareLink::issue();

        $this->get(route('presentation.show', $link->token))
            ->assertOk()
            ->assertSee('Current status');

        $link->update(['revoked_at' => now()]);

        $this->get(route('presentation.show', $link->token))
            ->assertNotFound()
            ->assertSee('This share link is closed');
    }

    public function test_regenerating_a_share_link_closes_the_previous_one(): void
    {
        $first = ShareLink::issue();
        $second = ShareLink::issue();

        $this->get(route('presentation.show', $first->token))->assertNotFound();
        $this->get(route('presentation.show', $second->token))->assertOk();
    }
}
