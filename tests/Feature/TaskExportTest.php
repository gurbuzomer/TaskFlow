<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Livewire\Flow;
use App\Mail\TaskBoardExport;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use App\Services\EntryService;
use App\Services\TaskExport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TaskExportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_export_pdf_uses_the_visible_tasks_with_subtasks_and_details_expanded(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        config(['mail.default' => 'log']);
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Operations', 'is_active' => true]);
        $later = TaskGroup::query()->create([
            'name' => 'Later',
            'color' => '#112233',
            'position' => 1,
        ]);

        $parent = $this->task($category->id, 'Alpha board', '2026-12-02 10:00', null, '<p>Alpha detail</p>');
        $this->task($category->id, 'Alpha child', '2026-12-02 11:00', $parent->id, '<p>Child detail</p>');
        $this->task($category->id, 'Beta notes', '2026-12-02 12:00');
        $this->task($category->id, 'Later task', '2026-12-02 13:00', null, null, $later->id);
        $ancient = $this->task($category->id, 'Ancient task', '2026-01-15 09:00');
        $this->age($ancient, '2026-01-15 09:00');
        $closed = $this->task($category->id, 'Closed shell', '2026-12-01 09:00');
        $closed->status = TaskStatus::Done();
        $closed->deadline_at = Carbon::parse('2026-12-01 09:00');
        $closed->save();
        app(EntryService::class)->recordMovement(
            'Gamma note',
            Carbon::parse('2026-12-03 09:00'),
            $category->id,
            null,
            null,
            null,
            '<p>Gamma detail</p>',
        );

        $component = Livewire::actingAs($user)
            ->test(Flow::class)
            ->assertSee('>Export</button>', false)
            ->assertDontSee('Download PDF')
            ->call('openExport')
            ->assertSee('Download PDF')
            ->assertSee('Send email')
            ->assertSee('Expand')
            ->assertSet('exportSubtasks', true)
            ->assertSet('exportDetails', true)
            ->assertSee('Later')
            ->assertSee('1 sub-task')
            ->assertSee('1 report')
            ->assertSee('Set MAIL_MAILER')
            ->assertSet('exportEmail', $user->email);

        $html = $this->html($component);
        $this->assertStringContainsString('Alpha board', $html);
        $this->assertStringContainsString('class="sub"', $html);
        $this->assertStringContainsString('Alpha child', $html);
        $this->assertStringContainsString('Alpha detail', $html);
        $this->assertStringContainsString('Child detail', $html);
        $this->assertStringContainsString('Beta notes', $html);
        $this->assertStringContainsString('Later task', $html);
        $this->assertStringContainsString('Gamma note', $html);
        $this->assertStringContainsString('Gamma detail', $html);
        $this->assertStringNotContainsString('Ancient task', $html);
        $this->assertStringNotContainsString('Closed shell', $html);

        $component->set('exportSubtasks', false)->set('exportDetails', false);
        $collapsed = $this->html($component);
        $this->assertStringContainsString('Alpha board', $collapsed);
        $this->assertStringContainsString('Sub-tasks are left out.', $collapsed);
        $this->assertStringContainsString('Details are left out.', $collapsed);
        $this->assertStringNotContainsString('Alpha child', $collapsed);
        $this->assertStringNotContainsString('Alpha detail', $collapsed);
        $this->assertStringNotContainsString('Gamma detail', $collapsed);

        $component->set('exportSubtasks', true);
        $childrenOnly = $this->html($component);
        $this->assertStringContainsString('Alpha child', $childrenOnly);
        $this->assertStringNotContainsString('Child detail', $childrenOnly);
        $this->assertStringNotContainsString('Gamma detail', $childrenOnly);

        $component->set('exportSubtasks', true)->set('exportDetails', true);

        $tasksId = (string) TaskGroup::query()->where('name', 'Tasks')->value('id');
        $component->set('exportGroups', [$tasksId])->set('exportReport', false);
        $narrow = $this->html($component);
        $this->assertStringContainsString('Alpha child', $narrow);
        $this->assertStringNotContainsString('Later task', $narrow);
        $this->assertStringNotContainsString('Gamma note', $narrow);

        $component->set('search', 'Alpha')->call('openExport');
        $searched = $this->html($component);
        $this->assertStringContainsString('Alpha child', $searched);
        $this->assertStringContainsString('Child detail', $searched);
        $this->assertStringNotContainsString('Beta notes', $searched);
        $this->assertStringNotContainsString('Later task', $searched);
        $this->assertStringNotContainsString('Gamma note', $searched);

        $component->set('search', '')->call('toggleFinished');
        $finished = $this->html($component);
        $this->assertStringContainsString('Closed shell', $finished);
        $this->assertStringNotContainsString('Ancient task', $finished);

        $component->call('downloadExport')->assertFileDownloaded('tasks-2026-12-09.pdf');
        $this->assertSame('application/pdf', $component->effects['download']['contentType']);
        $this->assertStringStartsWith('%PDF', base64_decode($component->effects['download']['content']));
    }

    public function test_export_can_be_emailed_and_rejects_an_empty_choice(): void
    {
        Carbon::setTestNow('2026-12-09 12:00:00');
        $user = User::factory()->create();
        Mail::fake();

        Livewire::actingAs($user)
            ->test(Flow::class)
            ->call('openExport')
            ->call('selectNoExport')
            ->call('downloadExport')
            ->assertHasErrors(['exportGroups'])
            ->assertNoFileDownloaded()
            ->set('exportEmail', 'not-an-email')
            ->call('sendExport')
            ->assertHasErrors(['exportEmail'])
            ->set('exportReport', true)
            ->set('exportEmail', 'ada@example.com')
            ->call('sendExport')
            ->assertHasNoErrors()
            ->assertSet('exportOpen', false)
            ->assertSet('notice', 'Export sent to ada@example.com.');

        Mail::assertSent(TaskBoardExport::class, function (TaskBoardExport $mail): bool {
            $attachments = $mail->attachments();

            return $mail->hasTo('ada@example.com')
                && $mail->filename === 'tasks-2026-12-09.pdf'
                && str_starts_with($mail->pdf, '%PDF')
                && count($attachments) === 1
                && $attachments[0]->as === 'tasks-2026-12-09.pdf';
        });
    }

    private function html(object $component): string
    {
        return app(TaskExport::class)->document(
            $component->get('search'),
            $component->get('timeframe'),
            $component->get('showFinished'),
            $component->get('groupSorts'),
            $component->get('exportGroups'),
            $component->get('exportReport'),
            $component->get('exportSubtasks'),
            $component->get('exportDetails'),
        )['html'];
    }

    private function task(int $categoryId, string $title, string $at, ?int $parentId = null, ?string $note = null, ?int $groupId = null): Task
    {
        return app(EntryService::class)->recordTask(
            $title,
            Carbon::parse($at),
            $categoryId,
            null,
            null,
            null,
            $parentId,
            $note,
            $groupId,
        )->task;
    }

    private function age(Task $task, string $at): void
    {
        Task::query()->whereKey($task->id)->update([
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        Activity::query()->where('task_id', $task->id)->update([
            'occurred_at' => $at,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
