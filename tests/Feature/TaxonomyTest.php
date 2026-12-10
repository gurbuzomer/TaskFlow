<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\TaxonomyManager;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStatusSetting;
use App\Models\Topic;
use App\Support\RecordColor;
use App\Models\User;
use App\Services\EntryService;
use App\Services\StatusCatalog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaxonomyTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_defaults_use_the_editor_colors_and_terminal_flags(): void
    {
        $this->assertSame('#64748B', TaskStatus::Todo()->textColor());
        $this->assertSame('#F1F5F9', TaskStatus::Todo()->backgroundColor());
        $this->assertSame('#16A34A', TaskStatus::Done()->textColor());
        $this->assertSame('#DCFCE7', TaskStatus::Done()->backgroundColor());
        $this->assertFalse(TaskStatus::Done()->isActive());
        $this->assertFalse(TaskStatus::Cancelled()->isActive());
        $this->assertTrue(TaskStatus::InProgress()->isActive());
    }

    public function test_a_status_color_change_shows_up_on_the_enum(): void
    {
        TaskStatusSetting::query()->where('value', 'todo')->update([
            'color' => '#112233',
            'background_color' => '#ddeeff',
        ]);
        app(StatusCatalog::class)->flush();

        $this->assertSame('#112233', TaskStatus::Todo()->textColor());
        $this->assertSame('#ddeeff', TaskStatus::Todo()->backgroundColor());
    }

    public function test_completes_toggle_closes_the_task(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('toggleStatusFlag', 'in_review', 'completes');

        $activity = app(EntryService::class)->recordTask(
            'Kontrol',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        app(EntryService::class)->revise(
            $activity->task,
            'Kontrol',
            TaskStatus::InReview(),
            null,
            false,
            Carbon::parse('2026-12-03 15:00'),
        );

        $task = $activity->task->fresh();

        $this->assertNotNull($task->completed_at);
        $this->assertNull($task->cancelled_at);
        $this->assertFalse($task->status->isActive());
    }

    public function test_new_category_starts_dark_gray(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('categoryName', 'Design')
            ->call('createCategory');

        $this->assertSame('#3f3f46', Category::query()->where('name', 'Design')->value('color'));
    }

    public function test_a_status_can_be_added_used_and_deleted(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('statusName', 'Waiting')
            ->call('createStatus')
            ->assertHasNoErrors()
            ->assertSee('Waiting')
            ->set('statusName', 'TO DO')
            ->call('createStatus')
            ->assertHasErrors('statusName');

        $this->assertDatabaseHas('task_statuses', [
            'value' => 'waiting',
            'label' => 'Waiting',
            'is_active' => true,
        ]);
        $this->assertContains('waiting', TaskStatus::values());

        $activity = app(EntryService::class)->recordTask(
            'Bekleyen is',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        app(EntryService::class)->revise(
            $activity->task,
            'Bekleyen is',
            TaskStatus::from('waiting'),
            null,
            false,
            Carbon::parse('2026-12-03 15:00'),
        );

        $this->assertSame('waiting', $activity->task->fresh()->status->value);
        $this->assertSame('Waiting', TaskStatus::from('waiting')->label());

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('deleteStatus', 'waiting')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('task_statuses', ['value' => 'waiting']);
        $this->assertSame(TaskStatus::Todo(), $activity->task->fresh()->status);
        $this->assertNull($activity->task->fresh()->completed_at);
    }

    public function test_a_status_title_is_saved_when_renamed(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('renameStatus', 'todo', 'To do')
            ->assertHasNoErrors()
            ->assertSet('savedKey', 'status:todo');

        $this->assertSame('To do', TaskStatusSetting::query()->where('value', 'todo')->value('label'));
        app(StatusCatalog::class)->flush();
        $this->assertSame('To do', TaskStatus::Todo()->label());

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('renameStatus', 'todo', '   ')
            ->assertHasErrors('record')
            ->call('renameStatus', 'in_progress', 'To do')
            ->assertHasErrors('record');

        $this->assertSame('To do', TaskStatusSetting::query()->where('value', 'todo')->value('label'));
        $this->assertSame('IN PROGRESS', TaskStatusSetting::query()->where('value', 'in_progress')->value('label'));
    }

    public function test_statuses_can_be_reordered_by_dragging(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('moveStatus', 'done', 'todo')
            ->assertHasNoErrors()
            ->call('moveStatus', 'todo', 'todo');

        $this->assertSame(
            ['done', 'todo', 'in_progress', 'blocked', 'in_review', 'cancelled'],
            TaskStatus::values(),
        );
        $this->assertSame(
            [1, 2, 3, 4, 5, 6],
            TaskStatusSetting::query()->orderBy('sort')->pluck('sort')->map(fn ($sort) => (int) $sort)->all(),
        );

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('moveStatus', 'missing', 'todo')
            ->call('moveStatus', 'done', null);

        $this->assertSame(
            ['todo', 'in_progress', 'blocked', 'in_review', 'cancelled', 'done'],
            TaskStatus::values(),
        );
    }

    public function test_new_projects_and_topics_use_the_settings_colors(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('projectName', 'Mavi Proje')
            ->call('createProject')
            ->set('topicName', 'Mavi Konu')
            ->call('createTopic')
            ->assertHasNoErrors();

        $this->assertSame('#0073ea', Project::query()->where('name', 'Mavi Proje')->value('color'));
        $this->assertSame('#0073ea', Topic::query()->where('name', 'Mavi Konu')->value('color'));

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('saveProjectColor', '#112233')
            ->call('saveTopicColor', 'nope')
            ->set('projectName', 'Sonraki')
            ->set('topicName', 'Sonraki konu')
            ->call('createProject')
            ->call('createTopic')
            ->assertHasNoErrors();

        $this->assertSame('#112233', RecordColor::project());
        $this->assertSame('#0073ea', RecordColor::topic());
        $this->assertSame('#112233', Project::query()->where('name', 'Sonraki')->value('color'));
        $this->assertSame('#0073ea', Topic::query()->where('name', 'Sonraki konu')->value('color'));
    }

    public function test_category_project_and_topic_names_can_be_edited(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $other = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $project = Project::query()->create([
            'category_id' => $category->id,
            'name' => 'Raporlama',
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('renameRecord', 'category', $category->id, 'Saha')
            ->call('renameRecord', 'project', $project->id, 'Weekly')
            ->call('moveRecord', 'project', $project->id, (string) $other->id)
            ->assertHasNoErrors();

        $this->assertSame('Saha', $category->fresh()->name);
        $this->assertSame('Weekly', $project->fresh()->name);
        $this->assertSame($other->id, $project->fresh()->category_id);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('projectName', 'Serbest')
            ->call('createProject')
            ->call('moveRecord', 'project', $project->id, '')
            ->assertHasNoErrors();

        $this->assertNull(Project::query()->where('name', 'Serbest')->value('category_id'));
        $this->assertNull($project->fresh()->category_id);

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('renameRecord', 'category', $other->id, 'Saha')
            ->assertHasErrors('record');
    }

    public function test_a_category_project_and_topic_can_be_deleted_without_removing_tasks(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $other = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $project = Project::query()->create([
            'category_id' => $category->id,
            'name' => 'Site',
            'is_active' => true,
        ]);
        $kept = Project::query()->create([
            'category_id' => $other->id,
            'name' => 'Brand',
            'is_active' => true,
        ]);
        $topic = Topic::query()->create([
            'category_id' => $category->id,
            'name' => 'Plan',
            'is_active' => true,
        ]);

        $activity = app(EntryService::class)->recordTask(
            'Ship it',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            $project->id,
            $topic->id,
            null,
        );

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->assertSee('Delete this category?')
            ->assertSee('Delete this project?')
            ->assertSee('Delete this topic?')
            ->call('deleteProject', $project->id)
            ->call('deleteTopic', $topic->id)
            ->call('deleteCategory', $category->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('topics', ['id' => $topic->id]);
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertSame($other->id, $kept->fresh()->category_id);

        $task = Task::query()->find($activity->task_id);
        $this->assertNotNull($task);
        $this->assertNull($task->category_id);
        $this->assertNull($task->project_id);
        $this->assertNull($task->topic_id);
        $this->assertNull($activity->fresh()->category_id);
        $this->assertNull($activity->fresh()->project_id);
        $this->assertNull($activity->fresh()->topic_id);
    }
}
