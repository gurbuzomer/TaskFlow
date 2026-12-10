<div class="flex w-full flex-col gap-6">
    <div>
        <flux:heading size="xl">Logs</flux:heading>
        <flux:text class="mt-1">Task openings, status changes, and notes. The time is when the entry was written.</flux:text>
    </div>

    <div class="space-y-4 rounded-3xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        @include('partials.time-filters')
        <div class="grid gap-3 md:grid-cols-4">
            <label class="grid gap-1 text-sm">
                <span class="text-zinc-500">Category</span>
                <select wire:model.live="categoryId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <option value="">All</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm">
                <span class="text-zinc-500">Project</span>
                <select wire:model.live="projectId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <option value="">All</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}">{{ $project->name }}{{ $project->category ? ' · '.$project->category->name : '' }}{{ $project->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm">
                <span class="text-zinc-500">Topic</span>
                <select wire:model.live="topicId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <option value="">All</option>
                    @foreach ($topics as $topic)
                        <option value="{{ $topic->id }}">{{ $topic->name }}{{ $topic->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm">
                <span class="text-zinc-500">Type</span>
                <select wire:model.live="kind" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <option value="">All</option>
                    <option value="task_created">New task</option>
                    <option value="task_updated">Update</option>
                    <option value="movement">Report</option>
                </select>
            </label>
        </div>
        <flux:input wire:model.live.debounce.300ms="search" label="Text" placeholder="Search entries" />
    </div>

    @php
        $accents = ['#2563EB', '#7C3AED', '#0F766E', '#C026D3'];
        $sections = [];
        foreach ($grouped as $day => $items) {
            $sections[] = [
                'heading' => \Illuminate\Support\Carbon::parse($day)->isoFormat('dddd D MMMM'),
                'accent' => $accents[count($sections) % count($accents)],
                'mode' => 'activity',
                'rows' => $items,
                'empty' => 'No entries on this day.',
            ];
        }
    @endphp
    @if ($sections === [])
        <p class="text-sm text-zinc-500">No entries match this filter.</p>
    @else
        @include('partials.work-board', ['sections' => $sections])
    @endif

    {{ $activities->links() }}
</div>
