@php
    $actions = $actions ?? true;
    $accent = $activity->task?->status->textColor() ?? $activity->kind->textColor();
@endphp

<article class="rounded-2xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900" style="border-left: 4px solid {{ $accent }};">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <div class="mb-1 flex flex-wrap items-center gap-2 text-xs text-zinc-500">
                <time datetime="{{ $activity->occurred_at->toIso8601String() }}">{{ $activity->occurred_at->format('H:i') }}</time>
                <x-tone-badge :label="$activity->kind->label()" :color="$activity->kind->textColor()" :background="$activity->kind->backgroundColor()" />
                @if ($activity->task)
                    <x-tone-badge :label="$activity->task->status->label()" :color="$activity->task->status->textColor()" :background="$activity->task->status->backgroundColor()" />
                @endif
                @if ($activity->contextLabel())
                    <span>{{ $activity->contextLabel() }}</span>
                @endif
            </div>
            @php $note = $activity->noteHtml(); @endphp
            @if ($note && \App\Support\RichText::plain((string) $activity->body) === \App\Support\RichText::plain($note))
                <div class="rich-text">{!! $note !!}</div>
            @else
                <p class="text-sm leading-6 font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->body }}</p>
                @include('partials.rich-text', ['html' => $note])
            @endif
            @if ($activity->task)
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-zinc-500">
                    <span>{{ $activity->task->elapsedLabel() }}</span>
                    @if ($activity->task->deadline_at)
                        <span>Deadline {{ $activity->task->deadline_at->format('d.m.Y H:i') }}</span>
                    @endif
                    @if ($activity->task->isOverdue())
                        <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 font-semibold text-[#DC2626]">Overdue</span>
                    @endif
                </div>
            @endif
        </div>
        @if ($actions && $activity->task)
            <div class="flex flex-wrap items-center gap-2">
                @include('partials.task-status-select', ['task' => $activity->task])
                <flux:button size="sm" wire:click="$dispatch('edit-task', { taskId: {{ $activity->task->id }} })">Edit</flux:button>
            </div>
        @endif
    </div>
</article>
