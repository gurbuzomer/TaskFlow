<?php

namespace Tests\Feature;

use App\Livewire\CategoryHistory;
use App\Livewire\Flow;
use App\Livewire\ProjectHistory;
use App\Livewire\TaxonomyManager;
use App\Livewire\TopicHistory;
use App\Models\Category;
use App\Models\Person;
use App\Models\Project;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\ContextCatalog;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContextMentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_mention_catalog_lists_only_active_projects_and_topics(): void
    {
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $quiet = Category::query()->create(['name' => 'Archive', 'is_active' => false]);
        Project::query()->create(['category_id' => $category->id, 'name' => 'Site', 'is_active' => true]);
        Project::query()->create(['category_id' => $category->id, 'name' => 'Eski', 'is_active' => false]);
        Project::query()->create(['category_id' => $quiet->id, 'name' => 'Closed', 'is_active' => true]);
        Topic::query()->create(['category_id' => $category->id, 'name' => 'Meeting', 'is_active' => true]);
        Topic::query()->create(['category_id' => null, 'name' => 'Independent', 'is_active' => true]);
        Topic::query()->create(['category_id' => $quiet->id, 'name' => 'Gizli', 'is_active' => true]);

        $names = collect(app(ContextCatalog::class)->mentionCatalog())->pluck('name')->all();

        $this->assertSame(['Closed', 'Site', 'Independent', 'Meeting', 'Operations'], $names);
    }

    public function test_a_mentioned_task_shows_on_the_project_history_without_that_project_selected(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $other = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $project = Project::query()->create(['category_id' => $category->id, 'name' => 'Site', 'is_active' => true]);
        $entries = app(EntryService::class);

        $entries->recordTask(
            'Home page with #Site',
            Carbon::parse('2026-12-01 09:00'),
            $other->id,
            null,
            null,
            null,
        );
        $entries->recordTask(
            'Category task',
            Carbon::parse('2026-12-01 10:00'),
            $category->id,
            null,
            null,
            null,
        );
        $linked = $entries->recordTask(
            'Linked task',
            Carbon::parse('2026-12-01 11:00'),
            $category->id,
            $project->id,
            null,
            null,
        );
        $entries->recordMovement(
            'Site note recorded',
            Carbon::parse('2026-12-02 12:00'),
            $other->id,
            null,
            null,
            null,
        );

        $component = Livewire::actingAs($user)
            ->test(ProjectHistory::class, ['project' => $project]);

        $titles = $component->viewData('tasks')->pluck('title')->all();
        $reports = $component->viewData('reports')->pluck('body')->all();

        $this->assertEqualsCanonicalizing(['Home page with #Site', 'Linked task'], $titles);
        $this->assertSame([$linked->task->id], $component->viewData('tasks')->where('title', 'Linked task')->pluck('id')->all());
        $this->assertSame(['Site note recorded'], $reports);
    }

    public function test_a_topic_mention_in_a_note_lists_that_task(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $topic = Topic::query()->create(['category_id' => $category->id, 'name' => 'Meeting', 'is_active' => true]);
        $entries = app(EntryService::class);
        $created = $entries->recordTask(
            'Ajanda',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        $entries->revise(
            $created->task,
            'Ajanda',
            $created->task->status,
            null,
            false,
            Carbon::parse('2026-12-03 15:00'),
            'Note: #Meeting postponed',
        );

        $titles = Livewire::actingAs($user)
            ->test(TopicHistory::class, ['topic' => $topic])
            ->viewData('tasks')
            ->pluck('title')
            ->all();

        $this->assertSame(['Ajanda'], $titles);
    }

    public function test_a_category_page_lists_tasks_and_reports_in_that_category(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $other = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $entries = app(EntryService::class);

        $entries->recordTask(
            'Field task',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );
        $entries->recordTask(
            'Design task',
            Carbon::parse('2026-12-01 10:00'),
            $other->id,
            null,
            null,
            null,
        );
        $entries->recordMovement(
            'Saha notu',
            Carbon::parse('2026-12-02 12:00'),
            $category->id,
            null,
            null,
            null,
        );

        $component = Livewire::actingAs($user)
            ->test(CategoryHistory::class, ['category' => $category]);

        $this->assertSame(['Field task'], $component->viewData('tasks')->pluck('title')->all());
        $this->assertSame(['Saha notu'], $component->viewData('reports')->pluck('body')->all());
        $component->assertSee('Back to tasks');
        $component->assertSee('Manage categories');
        $component->assertSeeHtml(route('taxonomy', ['tab' => 'categories']));
    }

    public function test_a_topic_can_stand_without_a_category(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->set('topicName', 'Serbest')
            ->call('createTopic')
            ->assertHasNoErrors();

        $topic = Topic::query()->where('name', 'Serbest')->first();

        $this->assertNotNull($topic);
        $this->assertNull($topic->category_id);

        $resolved = app(ContextCatalog::class)->resolve('topic:'.$topic->id);

        $this->assertNull($resolved['category_id']);
        $this->assertSame($topic->id, $resolved['topic_id']);
    }

    public function test_a_hash_in_the_entry_fills_an_empty_context(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $project = Project::query()->create(['category_id' => null, 'name' => 'Site', 'is_active' => true]);
        Topic::query()->create(['category_id' => null, 'name' => 'Independent', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Not #Site')
            ->set('lineType', 'movement')
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '09:30')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($project->id, \App\Models\Activity::query()->first()->project_id);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('body', 'Category task #Operations')
            ->set('lineType', 'task')
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '10:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($category->id, Task::query()->first()->category_id);

        $component = Livewire::actingAs($user)
            ->test(Flow::class)
            ->set('categoryIds', [(string) $category->id])
            ->call('fillContextFromMention', 'project:'.$project->id);

        $component->assertSet('projectIds', []);
        $component->assertSet('categoryIds', [(string) $category->id]);
    }

    public function test_an_entry_can_create_a_missing_person_project_or_topic(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('createMention', 'person', 'ayse.yilmaz')
            ->call('createMention', 'project', 'Yeni site')
            ->call('createMention', 'topic', 'Serbest konu')
            ->assertHasNoErrors();

        $this->assertSame('ayse.yilmaz', Person::query()->first()->name);
        $this->assertNull(Project::query()->where('name', 'Yeni site')->value('category_id'));
        $this->assertNull(Topic::query()->where('name', 'Serbest konu')->value('category_id'));
    }
}
