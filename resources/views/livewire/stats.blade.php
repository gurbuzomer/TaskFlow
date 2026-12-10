<div class="flex w-full flex-col gap-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Stats</flux:heading>
            <flux:text class="mt-1">Where open work sits, and what moved or was reported in the selected period.</flux:text>
        </div>
        <div class="inline-flex flex-wrap rounded-full bg-zinc-100 p-1 dark:bg-zinc-800">
            @foreach (['last7' => '1 week', 'last30' => '1 month', 'last365' => '1 year', 'all' => 'All time'] as $key => $label)
                <button type="button" wire:click="$set('preset', '{{ $key }}')" @class(['rounded-full px-3 py-1.5 text-sm font-medium', 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-950 dark:text-white' => $preset === $key, 'text-zinc-500' => $preset !== $key])>{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <p class="text-sm text-zinc-500">
        @if ($from && $to)
            {{ $from->isoFormat('D MMM YYYY') }} – {{ $to->isoFormat('D MMM YYYY') }}
        @else
            Everything recorded so far
        @endif
    </p>

    <section>
        <h2 class="mb-3 text-lg font-semibold">Tasks by status</h2>
        @php $statusCards = $snapshot['pipeline']->count() + 1; @endphp
        <div class="overflow-x-auto">
            <div class="grid gap-3" style="grid-template-columns: repeat({{ $statusCards }}, minmax(7.5rem, 1fr)); min-width: max(100%, {{ $statusCards * 7.5 }}rem);">
                @foreach ($snapshot['pipeline'] as $row)
                    <div class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900" style="border-top: 3px solid {{ $row['status']->textColor() }};">
                        <p class="truncate text-xs font-semibold tracking-wide uppercase" style="color: {{ $row['status']->textColor() }};">{{ $row['status']->label() }}</p>
                        <p class="mt-2 text-3xl font-semibold">{{ $row['count'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">@if ($row['status']->isActive()){{ $row['overdue'] === 1 ? '1 overdue' : $row['overdue'].' overdue' }}@else&nbsp;@endif</p>
                    </div>
                @endforeach
                <div class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900" style="border-top: 3px solid #DC2626;">
                    <p class="truncate text-xs font-semibold tracking-wide text-[#DC2626] uppercase">Overdue</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $snapshot['overdue'] }}</p>
                    <p class="mt-1 text-xs text-zinc-500">of {{ $snapshot['open'] }} open</p>
                </div>
            </div>
        </div>
    </section>

    <section>
        <h2 class="mb-3 text-lg font-semibold">In this period</h2>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                'Opened' => $period['opened'],
                'Completed' => $period['completed'],
                'Cancelled' => $period['cancelled'],
                'Reports' => $period['reports'],
            ] as $label => $value)
                <div class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <p class="text-sm text-zinc-500">{{ $label }}</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $value }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div wire:key="charts-{{ $preset }}-{{ md5(json_encode($charts)) }}" x-data x-init="renderWorkCharts(@js($charts))" class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-3 text-sm font-medium">Opened, completed, and reports</h2>
            <canvas id="chart-trend" height="120"></canvas>
        </div>
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-3 text-sm font-medium">Open tasks now</h2>
            @if ($charts['statuses']['values'] === [])
                <p class="text-sm text-zinc-500">No open tasks.</p>
            @else
                <canvas id="chart-status" height="180"></canvas>
            @endif
        </div>
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-3 text-sm font-medium">Status changes</h2>
            @if ($charts['flow']['values'] === [])
                <p class="text-sm text-zinc-500">No status changes in this period.</p>
            @else
                <canvas id="chart-flow" height="180"></canvas>
            @endif
        </div>
    </div>

    <section>
        <h2 class="mb-3 text-lg font-semibold">Open tasks by context</h2>
        @if ($snapshot['projects']->isEmpty())
            <p class="text-sm text-zinc-500">No open tasks.</p>
        @else
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($snapshot['projects'] as $project)
                    <div class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900" style="border-left: 4px solid {{ $project['color'] }};">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="font-medium">{{ $project['name'] }}</p>
                            <p class="text-2xl font-semibold">{{ $project['open'] }}</p>
                        </div>
                        <p class="mt-1 text-sm text-zinc-500">{{ $project['overdue'] === 1 ? '1 overdue' : $project['overdue'].' overdue' }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold">Recent movements</h2>
            <p class="text-sm text-zinc-500">{{ $period['moved'] }} status {{ $period['moved'] === 1 ? 'change' : 'changes' }} in this period. Each task is shown once, at its latest change.</p>
        </div>
        @include('partials.movement-list', ['activities' => $movements, 'actions' => false, 'empty' => 'No status changes in this period.'])
    </section>

    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold">Recent reports</h2>
            <p class="text-sm text-zinc-500">{{ $period['reports'] }} {{ $period['reports'] === 1 ? 'report' : 'reports' }} in this period.</p>
        </div>
        @include('partials.report-list', ['activities' => $reports, 'actions' => false, 'empty' => 'No reports in this period.'])
    </section>
</div>
