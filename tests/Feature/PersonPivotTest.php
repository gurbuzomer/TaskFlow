<?php

namespace Tests\Feature;

use App\Livewire\PersonHistory;
use App\Models\Category;
use App\Models\Person;
use App\Models\Task;
use App\Models\User;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PersonPivotTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_task_links_mentioned_people_and_person_page_queries_them(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $person = Person::query()->create([
            'name' => 'Ali',
            'name_key' => 'ali',
            'is_active' => true,
        ]);

        $activity = app(EntryService::class)->recordTask(
            '@Ali owns the launch',
            Carbon::parse('2026-12-09 09:00'),
            $category->id,
            null,
            null,
            null,
        );

        $task = Task::query()->findOrFail($activity->task_id);
        $this->assertTrue($task->people->contains('id', $person->id));

        Livewire::actingAs($user)
            ->test(PersonHistory::class, ['person' => $person])
            ->assertSee('@Ali owns the launch');
    }
}
