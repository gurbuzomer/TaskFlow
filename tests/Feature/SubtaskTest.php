<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\Flow;
use App\Livewire\Meeting;
use App\Livewire\TaskEditor;
use App\Models\Category;
use App\Models\Person;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SubtaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_subtask_sits_under_its_parent_and_keeps_the_context(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $activity = app(EntryService::class)->recordTask(
            'Main task',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('createSubtask', $activity->task_id, 'Sub piece')
            ->assertHasNoErrors();

        $child = Task::query()->where('title', 'Sub piece')->first();

        $this->assertNotNull($child);
        $this->assertSame($activity->task_id, $child->parent_id);
        $this->assertSame($category->id, $child->category_id);

        $html = Livewire::actingAs($user)->test(Flow::class)->html();
        preg_match_all('/task-row__title">([^<]*)</', $html, $titles);

        $this->assertSame(['Main task', 'Sub piece'], $titles[1] ?? []);
    }

    public function test_a_subtask_field_offers_mentions_and_keeps_them_in_the_title(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $activity = app(EntryService::class)->recordTask(
            'Main task',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        $component = Livewire::actingAs($user)->test(Flow::class);
        $html = $component->html();

        $this->assertStringContainsString('data-mention-catalog', $html);
        $this->assertStringContainsString('data-mention-contexts="[{', $html);
        $this->assertStringNotContainsString('JSON.parse', $html);
        $this->assertStringContainsString("mentionCatalog('people')", $html);
        $this->assertStringContainsString('aria-label="Sub-task"', $html);

        $component
            ->call('createMention', 'project', 'Yeni site')
            ->call('createSubtask', $activity->task_id, 'Piece #New site')
            ->assertHasNoErrors();

        $this->assertSame('Piece #New site', Task::query()->where('parent_id', $activity->task_id)->value('title'));
        $this->assertNotNull(Project::query()->where('name', 'Yeni site')->whereNull('category_id')->first());

        Livewire::actingAs($user)
            ->test(Meeting::class)
            ->call('createMention', 'person', 'Ali')
            ->assertHasNoErrors();

        $this->assertSame('Ali', Person::query()->where('name', 'Ali')->value('name'));

        Livewire::actingAs($user)
            ->test(TaskEditor::class)
            ->dispatch('edit-task', taskId: $activity->task_id)
            ->assertSee('mentionBox(', false)
            ->assertSee('Use @ for a person, # for a project, topic, or category');
    }

    public function test_a_subtask_cannot_grow_another_level(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $activity = app(EntryService::class)->recordTask(
            'Main task',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );
        $child = app(EntryService::class)->recordTask(
            'Sub piece',
            Carbon::parse('2026-12-01 10:00'),
            $category->id,
            null,
            null,
            null,
            $activity->task_id,
        );

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('createSubtask', $child->task_id, 'Daha alt')
            ->assertHasErrors(['subtask']);

        $this->assertSame(0, Task::query()->where('title', 'Daha alt')->count());
    }

    public function test_a_parent_page_includes_subtask_history_and_the_child_page_does_not(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $parent = app(EntryService::class)->recordTask(
            'Main task',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );
        app(EntryService::class)->revise(
            $parent->task,
            'Main task done',
            TaskStatus::Done(),
            null,
            false,
            Carbon::parse('2026-12-04 12:00'),
        );
        $child = app(EntryService::class)->recordTask(
            'Sub piece',
            Carbon::parse('2026-12-02 10:00'),
            $category->id,
            null,
            null,
            null,
            $parent->task_id,
        );
        app(EntryService::class)->recordTask(
            'Other task',
            Carbon::parse('2026-12-03 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        $this->actingAs($user)
            ->get(route('tasks.show', $parent->task))
            ->assertOk()
            ->assertSee('Sub piece')
            ->assertSee('Main task done')
            ->assertDontSee('Other task');

        $this->actingAs($user)
            ->get(route('tasks.show', $child->task))
            ->assertOk()
            ->assertSee('Sub piece')
            ->assertDontSee('Main task done');
    }
}
