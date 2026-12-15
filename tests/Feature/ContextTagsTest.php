<?php

namespace Tests\Feature;

use App\Enums\ActivityKind;
use App\Livewire\Flow;
use App\Livewire\TaxonomyManager;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContextTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_task_can_keep_several_categories_projects_and_topics(): void
    {
        $user = User::factory()->create();
        $operations = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $design = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $site = Project::query()->create(['name' => 'Site', 'category_id' => $operations->id, 'is_active' => true]);
        $brand = Project::query()->create(['name' => 'Brand', 'category_id' => null, 'is_active' => true]);
        $plan = Topic::query()->create(['name' => 'Plan', 'category_id' => null, 'is_active' => true]);
        $color = Topic::query()->create(['name' => 'Color', 'category_id' => $design->id, 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('chooseContext', 'category:'.$operations->id)
            ->call('chooseContext', 'category:'.$design->id)
            ->call('chooseContext', 'category:'.$design->id)
            ->call('chooseContext', 'project:'.$site->id)
            ->call('chooseContext', 'project:'.$brand->id)
            ->call('chooseContext', 'topic:'.$plan->id)
            ->call('chooseContext', 'topic:'.$color->id)
            ->assertSet('categoryIds', [(string) $operations->id, (string) $design->id])
            ->assertSet('projectIds', [(string) $site->id, (string) $brand->id])
            ->assertSet('topicIds', [(string) $plan->id, (string) $color->id])
            ->set('body', 'Shared task')
            ->set('lineType', 'task')
            ->set('occurredDate', '2026-12-01')
            ->set('occurredTime', '09:30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Site')
            ->assertSee('Brand')
            ->assertSee('Operations')
            ->assertSee('Design')
            ->assertSee('Plan')
            ->assertSee('Color');

        $task = Task::query()->where('title', 'Shared task')->first();

        $this->assertEqualsCanonicalizing([$operations->id, $design->id], $task->contextIds('categories', 'category_id'));
        $this->assertEqualsCanonicalizing([$site->id, $brand->id], $task->contextIds('projects', 'project_id'));
        $this->assertEqualsCanonicalizing([$plan->id, $color->id], $task->contextIds('topics', 'topic_id'));

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('createSubtask', $task->id, 'Shared child')
            ->assertHasNoErrors();

        $child = Task::query()->where('title', 'Shared child')->first();
        $this->assertEqualsCanonicalizing([$operations->id, $design->id], $child->contextIds('categories', 'category_id'));
        $this->assertEqualsCanonicalizing([$site->id, $brand->id], $child->contextIds('projects', 'project_id'));
        $this->assertEqualsCanonicalizing([$plan->id, $color->id], $child->contextIds('topics', 'topic_id'));

        $this->actingAs($user)
            ->get(route('categories.history', $design))
            ->assertOk()
            ->assertSee('Shared task');

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->call('deleteCategory', $operations->id)
            ->assertHasNoErrors();

        $task->refresh();
        $this->assertSame([$design->id], $task->contextIds('categories', 'category_id'));
        $this->assertSame($design->id, $task->category_id);
        $this->assertEqualsCanonicalizing([$site->id, $brand->id], $task->contextIds('projects', 'project_id'));
    }

    public function test_the_report_action_opens_a_report_for_that_task(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $other = Category::query()->create(['name' => 'Design', 'is_active' => true]);
        $project = Project::query()->create(['name' => 'Site', 'category_id' => null, 'is_active' => true]);
        $topic = Topic::query()->create(['name' => 'Plan', 'category_id' => null, 'is_active' => true]);
        $created = app(EntryService::class)->recordTask(
            'Prepare the board',
            Carbon::parse('2026-12-01 09:00'),
            [$category->id, $other->id],
            [$project->id],
            [$topic->id],
            null,
        );

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSeeHtml('aria-label="Report"')
            ->call('openReportForTask', $created->task_id)
            ->assertSet('composerOpen', true)
            ->assertSet('lineType', 'movement')
            ->assertSet('taskId', $created->task_id)
            ->assertSet('categoryIds', [(string) $other->id, (string) $category->id])
            ->assertSet('projectIds', [(string) $project->id])
            ->assertSet('topicIds', [(string) $topic->id])
            ->assertSee('Prepare the board')
            ->assertSee('Category · Operations')
            ->assertSee('Category · Design')
            ->assertSee('Project · Site')
            ->assertSee('Topic · Plan')
            ->set('body', 'Noted from the task')
            ->set('occurredDate', '2026-12-02')
            ->set('occurredTime', '11:00')
            ->call('save')
            ->assertHasNoErrors();

        $report = Activity::query()->where('kind', ActivityKind::Movement)->first();

        $this->assertSame($created->task_id, $report->task_id);
        $this->assertEqualsCanonicalizing([$category->id, $other->id], $report->contextIds('categories', 'category_id'));
        $this->assertSame([$project->id], $report->contextIds('projects', 'project_id'));
        $this->assertSame([$topic->id], $report->contextIds('topics', 'topic_id'));

        Livewire::withQueryParams(['report' => $created->task_id])
            ->actingAs($user)
            ->test(Flow::class)
            ->assertSet('composerOpen', true)
            ->assertSet('taskId', $created->task_id)
            ->assertSet('lineType', 'movement');
    }
}
