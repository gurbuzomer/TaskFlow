<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\Meeting;
use App\Livewire\Stats;
use App\Models\Category;
use App\Models\ShareLink;
use App\Models\User;
use App\Services\EntryService;
use App\Services\MeetingReport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MeetingStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_meeting_shows_open_tasks_status_changes_and_reports_without_update_counts(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);

        $open = $service->recordTask('Acik is', Carbon::parse('2026-12-04 09:00'), $category->id, null, null, null);
        $service->revise($open->task, 'Acik is', TaskStatus::InProgress(), null, false, Carbon::parse('2026-12-05 10:00'));
        $renamed = $service->recordTask('Eski baslik', Carbon::parse('2026-12-04 09:30'), $category->id, null, null, null);
        $service->revise($renamed->task, 'Yeni baslik', TaskStatus::Todo(), null, false, Carbon::parse('2026-12-05 11:00'));
        $service->recordMovement('Haftalik not', Carbon::parse('2026-12-05 15:00'), $category->id, null, null, $open->task->id);

        Livewire::actingAs($user)
            ->test(Meeting::class)
            ->assertSee('Acik is')
            ->assertSee('Opened')
            ->assertSee('IN PROGRESS')
            ->assertSee('Haftalik not')
            ->assertSee('Recent movements')
            ->assertSee('Closed in this window')
            ->assertSee('Reports')
            ->assertDontSee('Recent reports')
            ->assertDontSee('Title updated')
            ->assertDontSee('Entries');
    }

    public function test_meeting_board_keeps_only_tasks_touched_in_the_window(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);

        $parent = $service->recordTask('Eski ana', Carbon::parse('2026-11-01 09:00'), $category->id, null, null, null);
        $service->recordTask('Eski alt', Carbon::parse('2026-11-02 09:00'), $category->id, null, null, null, $parent->task_id);
        $service->recordTask('Yeni alt', Carbon::parse('2026-12-05 09:00'), $category->id, null, null, null, $parent->task_id);
        $service->recordTask('Eski tek', Carbon::parse('2026-11-01 11:00'), $category->id, null, null, null);
        $service->recordTask('Yeni tek', Carbon::parse('2026-12-05 11:00'), $category->id, null, null, null);
        $service->recordMovement('Pencere notu', Carbon::parse('2026-12-05 15:00'), $category->id, null, null, null);

        Livewire::actingAs($user)
            ->test(Meeting::class)
            ->assertSee('Eski ana')
            ->assertSee('Yeni alt')
            ->assertSee('Yeni tek')
            ->assertSee('Pencere notu')
            ->assertDontSee('Eski alt')
            ->assertDontSee('Eski tek');
    }

    public function test_status_cards_count_the_tasks_and_subtasks_on_the_board(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);

        $review = $service->recordTask('Incelemede', Carbon::parse('2026-12-04 09:00'), $category->id, null, null, null);
        $service->revise($review->task, 'Incelemede', TaskStatus::InReview(), null, false, Carbon::parse('2026-12-05 10:00'));

        $done = $service->recordTask('Biten ana', Carbon::parse('2026-12-04 09:30'), $category->id, null, null, null);
        $service->revise($done->task, 'Biten ana', TaskStatus::Done(), null, false, Carbon::parse('2026-12-05 11:00'));
        $child = $service->recordTask('Biten alt', Carbon::parse('2026-12-05 12:00'), $category->id, null, null, null, $done->task_id);
        $service->revise($child->task, 'Biten alt', TaskStatus::Done(), null, false, Carbon::parse('2026-12-05 13:00'));

        $outside = $service->recordTask('Eski acik', Carbon::parse('2026-11-01 09:00'), $category->id, null, null, null);
        $service->revise($outside->task, 'Eski acik', TaskStatus::InProgress(), null, false, Carbon::parse('2026-11-02 09:00'));

        $counts = collect(app(MeetingReport::class)->payload('last7')['pipeline'])
            ->mapWithKeys(fn (array $row) => [$row['status']->value => $row['count']]);

        $this->assertSame(1, $counts['in_review']);
        $this->assertSame(2, $counts['done']);
        $this->assertSame(0, $counts['in_progress']);

        Livewire::actingAs($user)
            ->test(Meeting::class)
            ->assertSee('Incelemede')
            ->assertSee('Biten ana')
            ->assertSee('Biten alt')
            ->assertDontSee('Eski acik');
    }

    public function test_meeting_subtasks_start_collapsed_with_a_toggle_on_each_group(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);

        $parent = $service->recordTask('Ana is', Carbon::parse('2026-12-05 09:00'), $category->id, null, null, null);
        $service->recordTask('Alt is', Carbon::parse('2026-12-05 10:00'), $category->id, null, null, null, $parent->task_id);
        $service->recordTask('Tek is', Carbon::parse('2026-12-05 11:00'), $category->id, null, null, null);

        $html = Livewire::actingAs($user)
            ->test(Meeting::class)
            ->assertSee('Ana is')
            ->assertSee('Alt is')
            ->assertSee('Collapse sub-tasks')
            ->assertSee('Expand sub-tasks')
            ->html();

        $this->assertSame(1, substr_count($html, 'Collapse sub-tasks'));
        $this->assertStringContainsString(
            'sessionStorage.getItem(&#039;meeting-task-open-'.$parent->task_id.'&#039;) === &#039;1&#039;',
            $html,
        );
        $this->assertStringContainsString('x-show="open" x-cloak', $html);
    }

    public function test_meeting_window_switches_between_one_and_two_weeks(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        app(EntryService::class)->recordMovement(
            'Eski rapor',
            Carbon::parse('2026-11-26 10:00'),
            $category->id,
            null,
            null,
            null,
        );

        $component = Livewire::actingAs($user)->test(Meeting::class);

        $component->assertDontSee('Eski rapor')->assertSee('1 week');

        $component->set('window', 'last14')
            ->assertSee('Eski rapor')
            ->assertSee('Last 2 weeks');
    }

    public function test_share_link_keeps_the_selected_meeting_window(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);

        app(EntryService::class)->recordMovement(
            'Eski rapor',
            Carbon::parse('2026-11-26 10:00'),
            $category->id,
            null,
            null,
            null,
        );

        $component = Livewire::actingAs($user)
            ->test(Meeting::class)
            ->set('window', 'last14')
            ->call('share');

        $url = $component->get('shareUrl');
        $this->assertStringContainsString('window=last14', $url);

        $this->get(route('presentation.show', ['token' => ShareLink::open()->token, 'window' => 'last14']))
            ->assertOk()
            ->assertSee('Eski rapor');
        $this->get(route('presentation.show', ShareLink::open()->token))
            ->assertOk()
            ->assertDontSee('Eski rapor');
    }

    public function test_stats_periods_focus_on_status_instead_of_update_counts(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $service = app(EntryService::class);
        $open = $service->recordTask('Acik is', Carbon::parse('2026-12-04 09:00'), $category->id, null, null, Carbon::parse('2026-12-01 18:00'));
        $service->revise($open->task, 'Acik is', TaskStatus::Blocked(), null, false, Carbon::parse('2026-12-05 10:00'));
        $service->recordMovement('Haftalik not', Carbon::parse('2026-12-05 15:00'), $category->id, null, null, null);

        Livewire::actingAs($user)
            ->test(Stats::class)
            ->assertSee('Tasks by status')
            ->assertSee('BLOCKED')
            ->assertSee('DONE')
            ->assertSee('CANCELLED')
            ->assertSee('Haftalik not')
            ->assertSee('1 week')
            ->assertSee('1 month')
            ->assertSee('1 year')
            ->assertSee('All time')
            ->assertDontSee('By hour')
            ->assertDontSee('Entries')
            ->set('preset', 'all')
            ->assertSee('Everything recorded so far')
            ->assertSee('Acik is');
    }
}
