<?php

namespace Database\Seeders;

use App\Enums\ActivityKind;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Person;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Topic;
use App\Support\PersonName;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->clearWork();

            $categories = $this->seedCategories();
            $projects = $this->seedProjects($categories);
            $topics = $this->seedTopics($categories);
            $this->seedPeople();
            $groups = $this->seedGroups();
            $tasks = $this->seedTasks($groups, $categories, $projects, $topics);
            $this->seedReports($tasks, $categories, $projects, $topics);
        });
    }

    private function clearWork(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            foreach (['activities', 'tasks', 'topics', 'projects', 'categories', 'people', 'task_groups'] as $table) {
                DB::table($table)->delete();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $rows = [
            'product' => ['Product', '#1d4ed8'],
            'design' => ['Design', '#be185d'],
            'engineering' => ['Engineering', '#0f766e'],
            'studio' => ['Studio', '#a16207'],
        ];

        $categories = [];

        foreach ($rows as $key => [$name, $color]) {
            $categories[$key] = Category::query()->create([
                'name' => $name,
                'color' => $color,
                'is_active' => true,
            ]);
        }

        return $categories;
    }

    /**
     * @param  array<string, Category>  $categories
     * @return array<string, Project>
     */
    private function seedProjects(array $categories): array
    {
        $rows = [
            'northstar' => ['Northstar', '#2563eb', 'product'],
            'atlas' => ['Atlas', '#7c3aed', 'product'],
            'harbor' => ['Harbor', '#db2777', 'design'],
            'ledger' => ['Ledger', '#0f766e', 'engineering'],
            'pulse' => ['Pulse', '#ea580c', null],
        ];

        $projects = [];

        foreach ($rows as $key => [$name, $color, $category]) {
            $projects[$key] = Project::query()->create([
                'name' => $name,
                'color' => $color,
                'category_id' => $category ? $categories[$category]->id : null,
                'is_active' => true,
            ]);
        }

        return $projects;
    }

    /**
     * @param  array<string, Category>  $categories
     * @return array<string, Topic>
     */
    private function seedTopics(array $categories): array
    {
        $rows = [
            'onboarding' => ['Onboarding', '#0369a1', 'product'],
            'checkout' => ['Checkout', '#b91c1c', 'product'],
            'filters' => ['Filters', '#4f46e5', 'product'],
            'typography' => ['Typography', '#be185d', 'design'],
            'billing' => ['Billing', '#15803d', 'engineering'],
            'hiring' => ['Hiring', '#a16207', 'studio'],
            'launch' => ['Launch', '#7c3aed', null],
        ];

        $topics = [];

        foreach ($rows as $key => [$name, $color, $category]) {
            $topics[$key] = Topic::query()->create([
                'name' => $name,
                'color' => $color,
                'category_id' => $category ? $categories[$category]->id : null,
                'is_active' => true,
            ]);
        }

        return $topics;
    }

    private function seedPeople(): void
    {
        foreach (['elif.demir', 'can.yilmaz', 'deniz.akar', 'mert.kaya', 'selin.oz', 'ayse.nur', 'kerem.tan'] as $name) {
            Person::query()->create([
                'name' => $name,
                'name_key' => PersonName::key($name),
                'is_active' => true,
            ]);
        }
    }

    /**
     * @return array<string, TaskGroup>
     */
    private function seedGroups(): array
    {
        $rows = [
            'week' => ['This week', '#579bfc'],
            'product' => ['Product', '#a25ddc'],
            'design' => ['Design', '#ff158a'],
            'engineering' => ['Engineering', '#00c875'],
            'waiting' => ['Waiting', '#fdab3d'],
        ];

        $groups = [];
        $position = 1;

        foreach ($rows as $key => [$name, $color]) {
            $groups[$key] = TaskGroup::query()->create([
                'name' => $name,
                'color' => $color,
                'position' => $position,
                'show_in_meeting' => true,
                'show_in_stats' => true,
            ]);
            $position++;
        }

        return $groups;
    }

    /**
     * @param  array<string, TaskGroup>  $groups
     * @param  array<string, Category>  $categories
     * @param  array<string, Project>  $projects
     * @param  array<string, Topic>  $topics
     * @return array<string, Task>
     */
    private function seedTasks(array $groups, array $categories, array $projects, array $topics): array
    {
        $roots = [
            'empty-state' => [
                'group' => 'week',
                'title' => 'Ship the #Northstar empty state with @elif.demir',
                'status' => 'in_progress',
                'category' => 'product',
                'project' => 'northstar',
                'topic' => 'onboarding',
                'started' => -8,
                'deadline' => 2,
                'details' => '<ul><li>Three cards, no extra illustration</li><li>Skip stays one tap away</li></ul>',
                'updates' => [['days' => -1, 'from' => 'todo', 'to' => 'in_progress']],
                'children' => [
                    ['title' => 'Sketch the first-run cards', 'status' => 'in_review', 'started' => -5, 'deadline' => 1],
                    ['title' => 'Write the welcome line with @selin.oz', 'status' => 'todo', 'started' => -4, 'deadline' => 2],
                    ['title' => 'Hook the first-session event', 'status' => 'done', 'started' => -6, 'deadline' => 3, 'completed' => -1],
                ],
            ],
            'checkout-copy' => [
                'group' => 'week',
                'title' => 'Review #Checkout copy with @can.yilmaz',
                'status' => 'in_review',
                'category' => 'product',
                'project' => 'northstar',
                'topic' => 'checkout',
                'started' => -4,
                'deadline' => 3,
                'updates' => [['days' => -2, 'from' => 'todo', 'to' => 'in_review']],
            ],
            'webhooks' => [
                'group' => 'week',
                'title' => 'Unblock #Ledger webhooks for @mert.kaya',
                'status' => 'blocked',
                'category' => 'engineering',
                'project' => 'ledger',
                'topic' => 'billing',
                'started' => -10,
                'deadline' => -1,
                'details' => '<p>The vendor has not confirmed the retry header.</p>',
                'updates' => [['days' => -3, 'from' => 'in_progress', 'to' => 'blocked']],
            ],
            'standup' => [
                'group' => 'week',
                'title' => 'Confirm the #Hiring panel room with @ayse.nur',
                'status' => 'todo',
                'category' => 'studio',
                'project' => 'pulse',
                'topic' => 'hiring',
                'started' => -1,
                'deadline' => 1,
            ],
            'atlas-filters' => [
                'group' => 'product',
                'title' => 'Map #Atlas filters for the weekly view',
                'status' => 'in_progress',
                'category' => 'product',
                'project' => 'atlas',
                'topic' => 'filters',
                'started' => -6,
                'deadline' => 8,
                'updates' => [['days' => -4, 'from' => 'todo', 'to' => 'in_progress']],
                'children' => [
                    ['title' => 'Define the date presets', 'status' => 'done', 'started' => -6, 'deadline' => 8, 'completed' => -2],
                    ['title' => 'Match saved views with #Northstar', 'status' => 'todo', 'started' => -3, 'deadline' => 8],
                ],
            ],
            'dropoff' => [
                'group' => 'product',
                'title' => 'Close the #Onboarding drop-off with @elif.demir',
                'status' => 'todo',
                'category' => 'product',
                'project' => 'northstar',
                'topic' => 'onboarding',
                'started' => -3,
                'deadline' => 12,
            ],
            'pricing' => [
                'group' => 'product',
                'title' => 'Decide #Pulse pricing tiers with @deniz.akar',
                'status' => 'in_review',
                'category' => 'product',
                'project' => 'pulse',
                'topic' => 'launch',
                'started' => -5,
                'deadline' => 5,
                'updates' => [['days' => -1, 'from' => 'in_progress', 'to' => 'in_review']],
            ],
            'retire-banner' => [
                'group' => 'product',
                'title' => 'Retire the old #Checkout banner',
                'status' => 'done',
                'category' => 'product',
                'project' => 'northstar',
                'topic' => 'checkout',
                'started' => -30,
                'deadline' => -10,
                'completed' => -8,
            ],
            'archive-test' => [
                'group' => 'product',
                'title' => 'Archive last quarter\'s #Onboarding test',
                'status' => 'done',
                'category' => 'product',
                'project' => 'atlas',
                'topic' => 'onboarding',
                'started' => -40,
                'deadline' => -18,
                'completed' => -16,
            ],
            'tokens' => [
                'group' => 'design',
                'title' => 'Refresh #Harbor color tokens with @selin.oz',
                'status' => 'in_progress',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'typography',
                'started' => -7,
                'deadline' => 6,
                'details' => '<ul><li>Buttons pass AA</li><li>Form fields still fail on gray</li></ul>',
                'updates' => [['days' => -2, 'from' => 'todo', 'to' => 'in_progress']],
                'children' => [
                    ['title' => 'Audit contrast on form fields', 'status' => 'in_progress', 'started' => -4, 'deadline' => 4],
                    ['title' => 'Export the #Typography icon set', 'status' => 'todo', 'started' => -2, 'deadline' => 6],
                ],
            ],
            'storyboard' => [
                'group' => 'design',
                'title' => 'Storyboard the #Launch film with @deniz.akar',
                'status' => 'todo',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'launch',
                'started' => -2,
                'deadline' => 14,
            ],
            'posters' => [
                'group' => 'design',
                'title' => 'Sign off the #Harbor poster set',
                'status' => 'done',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'typography',
                'started' => -9,
                'deadline' => 4,
                'completed' => -1,
                'updates' => [['days' => -1, 'from' => 'in_review', 'to' => 'done']],
            ],
            'campaign' => [
                'group' => 'design',
                'title' => 'Pause the winter #Harbor campaign',
                'status' => 'cancelled',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'launch',
                'started' => -15,
                'deadline' => 9,
                'cancelled' => -3,
                'updates' => [['days' => -3, 'from' => 'in_progress', 'to' => 'cancelled']],
            ],
            'retries' => [
                'group' => 'engineering',
                'title' => 'Land #Billing retries with @mert.kaya',
                'status' => 'in_progress',
                'category' => 'engineering',
                'project' => 'ledger',
                'topic' => 'billing',
                'started' => -11,
                'deadline' => 4,
                'updates' => [['days' => -5, 'from' => 'todo', 'to' => 'in_progress']],
                'children' => [
                    ['title' => 'Cover the timeout path', 'status' => 'in_review', 'started' => -6, 'deadline' => 3],
                    ['title' => 'Add the customer email', 'status' => 'todo', 'started' => -4, 'deadline' => 4],
                    ['title' => 'Update the runbook', 'status' => 'blocked', 'started' => -3, 'deadline' => 4],
                ],
            ],
            'invoices' => [
                'group' => 'engineering',
                'title' => 'Cut the #Ledger invoice API for @kerem.tan',
                'status' => 'todo',
                'category' => 'engineering',
                'project' => 'ledger',
                'topic' => 'billing',
                'started' => -2,
                'deadline' => 11,
            ],
            'export' => [
                'group' => 'engineering',
                'title' => 'Patch #Atlas export with @can.yilmaz',
                'status' => 'blocked',
                'category' => 'engineering',
                'project' => 'atlas',
                'topic' => null,
                'started' => -14,
                'deadline' => -3,
                'details' => '<p>Exports over 50k rows time out in the worker.</p>',
                'updates' => [['days' => -2, 'from' => 'in_progress', 'to' => 'blocked']],
            ],
            'release' => [
                'group' => 'engineering',
                'title' => 'Ship #Northstar 1.4 to the stores',
                'status' => 'done',
                'category' => 'product',
                'project' => 'northstar',
                'topic' => 'launch',
                'started' => -21,
                'deadline' => -4,
                'completed' => -4,
                'children' => [
                    ['title' => 'Freeze the changelog', 'status' => 'done', 'started' => -18, 'deadline' => -5, 'completed' => -5],
                    ['title' => 'Tag the build with @kerem.tan', 'status' => 'done', 'started' => -12, 'deadline' => -4, 'completed' => -4],
                ],
            ],
            'legal' => [
                'group' => 'waiting',
                'title' => 'Waiting on @ayse.nur for the #Pulse terms',
                'status' => 'blocked',
                'category' => 'studio',
                'project' => 'pulse',
                'topic' => 'launch',
                'started' => -6,
                'deadline' => 7,
                'updates' => [['days' => -4, 'from' => 'in_review', 'to' => 'blocked']],
            ],
            'panel' => [
                'group' => 'waiting',
                'title' => 'Score the #Hiring panel with @elif.demir',
                'status' => 'in_review',
                'category' => 'studio',
                'project' => null,
                'topic' => 'hiring',
                'started' => -3,
                'deadline' => 2,
                'updates' => [['days' => -1, 'from' => 'todo', 'to' => 'in_review']],
            ],
            'rehearsal' => [
                'group' => 'waiting',
                'title' => 'Book the #Launch rehearsal',
                'status' => 'todo',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'launch',
                'started' => -1,
                'deadline' => 6,
            ],
        ];

        $tasks = [];
        $positions = [];

        foreach ($roots as $key => $row) {
            $groupKey = $row['group'];
            $positions[$groupKey] = ($positions[$groupKey] ?? 0) + 1;
            $task = $this->makeTask($row, $groups[$groupKey], $positions[$groupKey], null, $categories, $projects, $topics);
            $tasks[$key] = $task;

            foreach ($row['children'] ?? [] as $child) {
                $child['category'] = $row['category'];
                $child['project'] = $row['project'];
                $child['topic'] = $row['topic'];
                $this->makeTask($child, null, 0, $task, $categories, $projects, $topics);
            }
        }

        return $tasks;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, Category>  $categories
     * @param  array<string, Project>  $projects
     * @param  array<string, Topic>  $topics
     */
    private function makeTask(array $row, ?TaskGroup $group, int $position, ?Task $parent, array $categories, array $projects, array $topics): Task
    {
        $started = $this->at($row['started'], 9, 30);
        $deadline = isset($row['deadline']) ? $this->at($row['deadline'], 18, 0) : null;
        $completed = isset($row['completed']) ? $this->at($row['completed'], 16, 0) : null;
        $cancelled = isset($row['cancelled']) ? $this->at($row['cancelled'], 16, 0) : null;
        $category = $categories[$row['category']];
        $project = isset($row['project']) ? $projects[$row['project']] : null;
        $topic = isset($row['topic']) ? $topics[$row['topic']] : null;

        $task = Task::query()->create([
            'parent_id' => $parent?->id,
            'task_group_id' => $group?->id,
            'position' => $position,
            'title' => $row['title'],
            'details' => $row['details'] ?? null,
            'status' => $row['status'],
            'category_id' => $category->id,
            'project_id' => $project?->id,
            'topic_id' => $topic?->id,
            'started_at' => $started,
            'deadline_at' => $deadline,
            'completed_at' => $completed,
            'cancelled_at' => $cancelled,
        ]);

        Activity::query()->create([
            'body' => $task->title,
            'kind' => ActivityKind::TaskCreated,
            'occurred_at' => $started,
            'category_id' => $category->id,
            'project_id' => $project?->id,
            'topic_id' => $topic?->id,
            'task_id' => $task->id,
            'meta' => array_filter([
                'status' => $row['status'],
                'deadline_at' => $deadline?->toDateTimeString(),
                'details' => $row['details'] ?? null,
            ]),
        ]);

        foreach ($row['updates'] ?? [] as $update) {
            Activity::query()->create([
                'body' => $this->statusLabel($update['from']).' → '.$this->statusLabel($update['to']),
                'kind' => ActivityKind::TaskUpdated,
                'occurred_at' => $this->at($update['days'], 15, 10),
                'category_id' => $category->id,
                'project_id' => $project?->id,
                'topic_id' => $topic?->id,
                'task_id' => $task->id,
                'meta' => [
                    'status' => $update['to'],
                    'changes' => [
                        'status' => ['from' => $update['from'], 'to' => $update['to']],
                    ],
                ],
            ]);
        }

        return $task;
    }

    /**
     * @param  array<string, Task>  $tasks
     * @param  array<string, Category>  $categories
     * @param  array<string, Project>  $projects
     * @param  array<string, Topic>  $topics
     */
    private function seedReports(array $tasks, array $categories, array $projects, array $topics): void
    {
        $rows = [
            [
                'body' => 'Empty state for #Northstar is with @elif.demir',
                'days' => 0,
                'hour' => 10,
                'minute' => 40,
                'task' => 'empty-state',
                'category' => 'product',
                'project' => 'northstar',
                'topic' => 'onboarding',
                'details' => '<table><thead><tr><th>Screen</th><th>Note</th></tr></thead><tbody><tr><td>Home</td><td>Cards approved</td></tr><tr><td>Skip</td><td>Copy still open</td></tr></tbody></table>',
            ],
            [
                'body' => '#Ledger webhook vendor is still silent',
                'days' => 0,
                'hour' => 16,
                'minute' => 5,
                'task' => 'webhooks',
                'category' => 'engineering',
                'project' => 'ledger',
                'topic' => 'billing',
            ],
            [
                'body' => '#Harbor buttons now pass contrast',
                'days' => -1,
                'hour' => 11,
                'minute' => 20,
                'task' => 'tokens',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'typography',
                'details' => '<p>Form fields on gray are the remaining miss.</p>',
            ],
            [
                'body' => 'Weekly #Atlas filters need one more preset',
                'days' => -1,
                'hour' => 15,
                'minute' => 10,
                'task' => 'atlas-filters',
                'category' => 'product',
                'project' => 'atlas',
                'topic' => 'filters',
            ],
            [
                'body' => '#Hiring shortlist is down to four names',
                'days' => -2,
                'hour' => 9,
                'minute' => 45,
                'task' => null,
                'category' => 'studio',
                'project' => null,
                'topic' => 'hiring',
            ],
            [
                'body' => '#Checkout lines read cleanly on mobile',
                'days' => -3,
                'hour' => 14,
                'minute' => 0,
                'task' => 'checkout-copy',
                'category' => 'product',
                'project' => 'northstar',
                'topic' => 'checkout',
            ],
            [
                'body' => '#Billing retry timeline is agreed with @mert.kaya',
                'days' => -4,
                'hour' => 11,
                'minute' => 0,
                'task' => 'retries',
                'category' => 'engineering',
                'project' => 'ledger',
                'topic' => 'billing',
            ],
            [
                'body' => '#Launch rehearsal still needs a room',
                'days' => -5,
                'hour' => 17,
                'minute' => 30,
                'task' => 'rehearsal',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'launch',
            ],
            [
                'body' => 'Signed the #Harbor poster set',
                'days' => -6,
                'hour' => 10,
                'minute' => 15,
                'task' => 'posters',
                'category' => 'design',
                'project' => 'harbor',
                'topic' => 'typography',
            ],
        ];

        foreach ($rows as $row) {
            $task = $row['task'] ? $tasks[$row['task']] : null;

            Activity::query()->create([
                'body' => $row['body'],
                'kind' => ActivityKind::Movement,
                'occurred_at' => $this->at($row['days'], $row['hour'], $row['minute']),
                'category_id' => $categories[$row['category']]->id,
                'project_id' => $row['project'] ? $projects[$row['project']]->id : null,
                'topic_id' => $row['topic'] ? $topics[$row['topic']]->id : null,
                'task_id' => $task?->id,
                'meta' => array_filter([
                    'details' => $row['details'] ?? null,
                ]),
            ]);
        }
    }

    private function at(int $days, int $hour, int $minute): Carbon
    {
        return now()->addDays($days)->setTime($hour, $minute);
    }

    private function statusLabel(string $value): string
    {
        return match ($value) {
            'in_progress' => 'IN PROGRESS',
            'blocked' => 'BLOCKED',
            'in_review' => 'IN REVIEW',
            'done' => 'DONE',
            'cancelled' => 'CANCELLED',
            default => 'TO DO',
        };
    }
}
