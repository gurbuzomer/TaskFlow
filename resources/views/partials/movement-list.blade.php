@php
    $actions = $actions ?? false;
    $empty = $empty ?? 'No status changes in this range.';
@endphp

@if ($activities->isEmpty())
    <p class="text-sm text-zinc-500">{{ $empty }}</p>
@else
    <div class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @foreach ($activities as $activity)
            @php
                $changes = is_array($activity->meta['changes'] ?? null) ? $activity->meta['changes'] : [];
                $fromStatus = \App\Enums\TaskStatus::tryFrom((string) ($changes['status']['from'] ?? ''));
                $toStatus = $activity->getAttribute('logged_status');
                $opened = $activity->kind === \App\Enums\ActivityKind::TaskCreated;
            @endphp
            <div class="flex items-start justify-between gap-4 border-t border-zinc-100 px-4 py-3 first:border-t-0 dark:border-zinc-800">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->task?->title ?? $activity->body }}</p>
                    <p class="mt-1 truncate text-sm text-zinc-500">
                        @if ($opened)
                            Opened
                        @elseif ($fromStatus && $toStatus)
                            {{ $fromStatus->label() }} → {{ $toStatus->label() }}
                        @endif
                        <span>· {{ $activity->occurred_at->isoFormat('D MMM HH:mm') }}</span>
                        @if ($activity->contextLabel() !== '')
                            <span>· {{ $activity->contextLabel() }}</span>
                        @endif
                    </p>
                </div>
                @if ($actions && $activity->task)
                    <x-status-cell :status="$activity->task->status" :interactive="true" :task-id="$activity->task->id" compact />
                @elseif ($toStatus)
                    <x-status-cell :status="$toStatus" compact />
                @endif
            </div>
        @endforeach
    </div>
@endif
