<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Services\EntryService;
use App\Services\StatsReport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsMultiProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_work_counts_every_linked_project(): void
    {
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $alpha = Project::query()->create(['name' => 'Alpha', 'is_active' => true, 'category_id' => $category->id]);
        $beta = Project::query()->create(['name' => 'Beta', 'is_active' => true, 'category_id' => $category->id]);

        $taskId = app(EntryService::class)->recordTask(
            'Shared work',
            Carbon::parse('2026-12-09 09:00'),
            $category->id,
            [$alpha->id, $beta->id],
            null,
            null,
        )->task_id;

        $task = Task::query()->findOrFail($taskId);
        $this->assertCount(2, $task->linkedProjects());

        $places = app(StatsReport::class)->snapshot()['projects'];
        $names = $places->pluck('name')->all();

        $this->assertContains('Alpha', $names);
        $this->assertContains('Beta', $names);
        $this->assertSame(1, $places->firstWhere('name', 'Alpha')['open']);
        $this->assertSame(1, $places->firstWhere('name', 'Beta')['open']);
    }
}
