@php
    $actions = $actions ?? false;
@endphp

<div class="space-y-8">
    <header class="flex flex-wrap items-end justify-between gap-4 border-b border-zinc-200 pb-6 dark:border-zinc-700">
        <div>
            <p class="text-xs font-medium tracking-[0.16em] text-zinc-500 uppercase">{{ $report['window'] === 'last14' ? 'Last 2 weeks' : 'Last 7 days' }}</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight">Current status</h1>
            <p class="mt-2 text-zinc-500">{{ $report['from']->isoFormat('D MMMM') }} – {{ $report['to']->isoFormat('D MMMM YYYY') }}</p>
        </div>
        <p class="text-sm text-zinc-500">Updated {{ $report['generatedAt']->isoFormat('D MMMM HH:mm') }}</p>
    </header>

    @php $statusCards = $report['pipeline']->count() + 1; @endphp
    <section class="overflow-x-auto">
        <div class="grid gap-3" style="grid-template-columns: repeat({{ $statusCards }}, minmax(7.5rem, 1fr)); min-width: max(100%, {{ $statusCards * 7.5 }}rem);">
            @foreach ($report['pipeline'] as $row)
                <div class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900" style="border-top: 3px solid {{ $row['status']->textColor() }};">
                    <p class="truncate text-xs font-semibold tracking-wide uppercase" style="color: {{ $row['status']->textColor() }};">{{ $row['status']->label() }}</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $row['count'] }}</p>
                    <p class="mt-1 text-xs text-zinc-500">@if ($row['status']->isActive()){{ $row['overdue'] === 1 ? '1 overdue' : $row['overdue'].' overdue' }}@else&nbsp;@endif</p>
                </div>
            @endforeach
            <div class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900" style="border-top: 3px solid #DC2626;">
                <p class="truncate text-xs font-semibold tracking-wide text-[#DC2626] uppercase">Overdue</p>
                <p class="mt-2 text-3xl font-semibold">{{ $report['overdueCount'] }}</p>
                <p class="mt-1 text-xs text-zinc-500">of {{ $report['openCount'] }} open</p>
            </div>
        </div>
    </section>

    <section class="space-y-4">
        <div>
            <h2 class="text-lg font-semibold">This window</h2>
            <p class="text-sm text-zinc-500">Same groups as Tasks. Only tasks, sub-tasks, and reports touched in this window.</p>
        </div>
        @if ($report['groups']->isEmpty())
            <p class="text-sm text-zinc-500">No tasks in this window.</p>
        @endif
        @include('partials.task-table', [
            'groups' => $report['groups'],
            'reports' => $report['reports'],
            'actions' => $actions,
            'foldable' => true,
            'foldKey' => 'meeting-group',
            'subtaskKey' => 'meeting-task-open',
            'subtaskStore' => 'session',
            'empty' => 'No tasks in this window.',
            'reportsEmpty' => 'No reports in this window.',
        ])
    </section>

    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold">Recent movements</h2>
            <p class="text-sm text-zinc-500">The latest status change for each task in this window.</p>
        </div>
        @include('partials.movement-list', ['activities' => $report['movements'], 'actions' => $actions, 'empty' => 'No status changes in this window.'])
    </section>

    <section class="space-y-3">
        <h2 class="text-lg font-semibold">Closed in this window</h2>
        @if ($report['closed']->isEmpty())
            <p class="text-sm text-zinc-500">Nothing was completed or cancelled.</p>
        @else
            <div class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ($report['closed'] as $task)
                    <div class="flex items-start justify-between gap-4 border-t border-zinc-100 px-4 py-3 first:border-t-0 dark:border-zinc-800">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $task->title }}</p>
                            <p class="mt-1 truncate text-sm text-zinc-500">
                                {{ $task->contextLabel() !== '' ? $task->contextLabel() : 'No context' }}
                                <span>· {{ $task->elapsedLabel() }}</span>
                                <span>· {{ ($task->completed_at ?? $task->cancelled_at)?->isoFormat('D MMM HH:mm') }}</span>
                            </p>
                        </div>
                        <x-status-cell :status="$task->status" :interactive="$actions" :task-id="$task->id" compact />
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
