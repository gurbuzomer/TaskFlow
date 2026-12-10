@php
    $actions = $actions ?? false;
    $empty = $empty ?? 'No reports in this range.';
@endphp

@if ($activities->isEmpty())
    <p class="text-sm text-zinc-500">{{ $empty }}</p>
@else
    <div class="rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @foreach ($activities as $activity)
            <div class="flex items-start justify-between gap-4 border-t border-zinc-100 px-4 py-3 first:border-t-0 dark:border-zinc-800">
                <div class="min-w-0 flex-1">
                    @php $note = $activity->noteHtml(); @endphp
                    @if ($note && \App\Support\RichText::plain((string) $activity->body) === \App\Support\RichText::plain($note))
                        <div class="rich-text">{!! $note !!}</div>
                    @else
                        <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->body }}</p>
                        @include('partials.rich-text', ['html' => $note])
                    @endif
                    <p class="mt-1 text-sm text-zinc-500">
                        {{ $activity->occurred_at->isoFormat('D MMM HH:mm') }}
                        @if ($activity->task)
                            <span>· {{ $activity->task->title }}</span>
                        @endif
                        @if ($activity->contextLabel() !== '')
                            <span>· {{ $activity->contextLabel() }}</span>
                        @endif
                    </p>
                </div>
                @if ($activity->task)
                    <x-status-cell :status="$activity->task->status" :interactive="$actions" :task-id="$activity->task->id" compact />
                @endif
            </div>
        @endforeach
    </div>
@endif
