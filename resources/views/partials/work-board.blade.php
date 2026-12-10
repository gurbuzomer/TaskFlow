@php $actions = $actions ?? true; @endphp

<style>
    @media (max-width: 700px) {
        .board-head { display: none; }
        .board-row { flex-wrap: wrap; align-items: flex-start; row-gap: 8px; }
        .board-row__main { flex: 1 1 100%; }
        .board-row__status { width: auto !important; }
        .board-row__time { width: auto !important; margin-left: auto; }
    }
</style>

<section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
    <div class="board-head flex items-center gap-4 px-4 py-3">
        <span class="min-w-0 flex-1"></span>
        <span class="board-row__status shrink-0 text-center text-xs font-medium text-zinc-400" style="width: 11rem">Status</span>
        <span class="board-row__time shrink-0 text-right text-xs font-medium text-zinc-400" style="width: 5.5rem">Time</span>
    </div>

    @foreach ($sections as $section)
        <div class="flex border-t border-zinc-100 dark:border-zinc-800">
            <div class="w-1 shrink-0" style="background: {{ $section['accent'] }}"></div>
            <div class="min-w-0 flex-1">
                <h2 class="px-4 pt-3 pb-1 text-sm font-semibold" style="color: {{ $section['accent'] }}">{{ $section['heading'] }}</h2>

                @forelse ($section['rows'] as $row)
                    @php
                        $isTask = $section['mode'] === 'task';
                        $task = $isTask ? $row : $row->task;
                        $loggedStatus = $isTask ? null : $row->getAttribute('logged_status');
                        $title = $isTask ? $row->title : $row->logTitle();
                        $context = $isTask ? $row->contextLabel() : $row->logDetail();
                        $time = $isTask ? $row->elapsedLabel() : $row->occurred_at->format('d.m H:i');
                    @endphp
                    <div class="board-row flex items-center gap-4 border-t border-zinc-200 px-4 py-5 dark:border-zinc-800">
                        <div class="board-row__main min-w-0 flex-1">
                            @if ($actions && $isTask)
                                <button type="button" wire:click="$dispatch('edit-task', { taskId: {{ $task->id }} })" class="block max-w-full truncate text-left text-base font-medium text-zinc-900 dark:text-zinc-100">{{ $title }}</button>
                            @else
                                <p class="truncate text-base font-medium text-zinc-900 dark:text-zinc-100">{{ $title }}</p>
                            @endif
                            @if ($context !== '' || ($isTask && $row->isOverdue()))
                                <p class="mt-1 truncate text-sm text-zinc-500">
                                    {{ $context }}
                                    @if ($isTask && $row->isOverdue())
                                        <span class="font-semibold text-[#DC2626]">· Overdue</span>
                                    @endif
                                </p>
                            @endif
                        </div>
                        <div class="board-row__status shrink-0" style="width: 11rem">
                            @if ($isTask)
                                @include('partials.task-status-select', ['task' => $task, 'interactive' => $actions])
                            @elseif ($loggedStatus)
                                <span class="inline-flex items-center uppercase" style="background: {{ $loggedStatus->backgroundColor() }}; color: {{ $loggedStatus->textColor() }}; border-radius: 0; border: 1px solid color-mix(in srgb, {{ $loggedStatus->textColor() }} 30%, transparent); padding: 0.22rem 0.6rem; font-size: 16px; font-weight: 600; line-height: 1.2; letter-spacing: 0.02em; height: 28px;">{{ $loggedStatus->label() }}</span>
                            @endif
                        </div>
                        <p class="board-row__time shrink-0 text-right text-xs text-zinc-500" style="width: 5.5rem">{{ $time }}</p>
                    </div>
                @empty
                    <p class="border-t border-zinc-100 px-4 py-3 text-sm text-zinc-400 dark:border-zinc-800">{{ $section['empty'] }}</p>
                @endforelse
            </div>
        </div>
    @endforeach
</section>
