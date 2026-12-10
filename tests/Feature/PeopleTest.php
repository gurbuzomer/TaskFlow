<?php

namespace Tests\Feature;

use App\Enums\ActivityKind;
use App\Livewire\PeopleDirectory;
use App\Livewire\PersonHistory;
use App\Livewire\TaxonomyManager;
use App\Models\Category;
use App\Models\Person;
use App\Models\User;
use App\Services\EntryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PeopleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_person_can_be_added_as_a_name_or_a_dotted_name(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(PeopleDirectory::class)
            ->set('name', 'Ali')
            ->call('createPerson')
            ->set('name', 'ayse.yilmaz')
            ->call('createPerson')
            ->assertHasNoErrors();

        $this->assertSame(['Ali', 'ayse.yilmaz'], Person::query()->orderBy('name_key')->pluck('name')->all());
    }

    public function test_duplicate_and_invalid_names_are_rejected(): void
    {
        $user = User::factory()->create();
        Person::query()->create(['name' => 'Ali', 'name_key' => 'ali']);

        Livewire::actingAs($user)
            ->test(PeopleDirectory::class)
            ->set('name', 'ali')
            ->call('createPerson')
            ->assertHasErrors('name');

        Livewire::actingAs($user)
            ->test(PeopleDirectory::class)
            ->set('name', 'ali veli')
            ->call('createPerson')
            ->assertHasErrors('name');

        $this->assertSame(1, Person::query()->count());
    }

    public function test_history_lists_tasks_and_reports_that_mention_the_person(): void
    {
        $user = User::factory()->create();
        $person = Person::query()->create([
            'name' => 'ayşe.yılmaz',
            'name_key' => 'ayşe.yılmaz',
        ]);
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $entries = app(EntryService::class);

        $entries->recordTask(
            'Confirm the offer with @ayşe.yılmaz',
            Carbon::parse('2026-12-01 09:00'),
            $category->id,
            null,
            null,
            null,
        );
        $entries->recordTask(
            'Alican should close the file',
            Carbon::parse('2026-12-01 10:00'),
            $category->id,
            null,
            null,
            null,
        );
        $entries->recordMovement(
            'Ayşe Yılmaz replied',
            Carbon::parse('2026-12-02 11:00'),
            $category->id,
            null,
            null,
            null,
        );
        $entries->recordMovement(
            'Another note',
            Carbon::parse('2026-12-02 12:00'),
            $category->id,
            null,
            null,
            null,
        );

        $component = Livewire::actingAs($user)
            ->test(PersonHistory::class, ['person' => $person]);

        $tasks = $component->viewData('tasks');
        $reports = $component->viewData('reports');

        $this->assertCount(1, $tasks);
        $this->assertSame('Confirm the offer with @ayşe.yılmaz', $tasks->first()->title);
        $this->assertCount(1, $reports);
        $this->assertSame(ActivityKind::Movement, $reports->first()->kind);
        $this->assertSame('Ayşe Yılmaz replied', $reports->first()->body);
        $component->assertSee('Back to tasks');
        $component->assertSee('Manage people');
        $component->assertSeeHtml(route('taxonomy', ['tab' => 'people']));
    }

    public function test_the_people_page_opens_inside_manage(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('people'))
            ->assertRedirect(route('taxonomy', ['tab' => 'people']));

        Livewire::actingAs($user)
            ->test(TaxonomyManager::class)
            ->assertSee('People')
            ->assertSeeLivewire(PeopleDirectory::class);

        $this->actingAs($user)
            ->get(route('flow'))
            ->assertOk()
            ->assertSee('Logs')
            ->assertDontSee(route('people'), false);
    }
}
