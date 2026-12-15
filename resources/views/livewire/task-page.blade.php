@once
    <style>
        .task-row__sublink { color: #0073ea; font-size: 0.8rem; font-weight: 700; text-decoration: none; }
        .task-row__sublink:hover { text-decoration: underline; }
        .task-page__details { margin-top: 14px; padding: 12px 14px; border: 1px solid #e4e4e7; border-radius: 12px; background: #fff; }
        .task-page__heading { display: flex; align-items: flex-start; gap: 8px; margin-top: 12px; white-space: normal; }
        .task-page__heading .task-row__critical { display: inline-flex; width: 16px; height: 16px; margin-top: 0.35rem; }
        .task-page__heading .task-row__critical svg { display: block; width: 16px; height: 16px; }
    </style>
@endonce

<div class="flex w-full flex-col gap-8">
    <div>
        <a href="{{ route('flow') }}" wire:navigate class="task-row__link">Back to tasks</a>
        @php
            $mentionLinks = \App\Support\MentionLinks::index();
        @endphp
        <h2 class="task-group__title task-page__heading" style="--group-color: #579bfc;">
            @if (($task->priority?->value ?? 'normal') === 'critical')
                @include('partials.critical-mark')
            @elseif (($task->priority?->value ?? 'normal') === 'warning')
                @include('partials.warning-mark')
            @endif
            <span>{!! \App\Support\MentionLinks::format($task->title, $mentionLinks, $task->contextIds('projects', 'project_id'), $task->contextIds('topics', 'topic_id')) !!}</span>
        </h2>
        <p style="margin: 4px 0 0; color: #676879; font-size: 0.9rem;">
            {{ $task->contextLabel() ?: 'No context' }}
            · {{ $task->deadline_at?->format('Y-m-d') ?? 'No deadline' }}
        </p>
        @if ($task->details)
            <div class="task-page__details">@include('partials.rich-text', ['html' => $task->details])</div>
        @endif
    </div>

    <section class="task-group" style="--group-color: #579bfc;" aria-label="History">
        <h2 class="task-group__title">History</h2>
        <div class="task-group__head task-row--history" role="row">
            <span class="is-name" role="columnheader">When</span>
            <span class="is-name" role="columnheader">Entry</span>
            <span role="columnheader">Status</span>
        </div>
        <div class="task-group__body">
            @forelse ($history as $line)
                @php
                    $detail = $line->kind === \App\Enums\ActivityKind::Movement
                        ? $line->body
                        : ($line->logDetail(false) !== '' ? $line->logDetail(false) : $line->body);
                @endphp
                <div class="task-row task-row--history" role="row">
                    <div class="task-row__cell task-row__name" role="cell">
                        <span class="task-row__stamp">{{ $line->occurred_at->format('Y-m-d H:i') }}</span>
                        <span class="task-row__when">{{ $line->kind->label() }}</span>
                    </div>
                    <div class="task-row__cell task-row__name" role="cell" style="flex-direction: column; align-items: flex-start; gap: 2px;">
                        @if ($line->task_id !== $task->id && $line->task)
                            <a href="{{ route('tasks.show', $line->task) }}" wire:navigate class="task-row__sublink">{{ $line->task->title }}</a>
                        @endif
                        @if ($detail !== '')
                            <span class="task-row__title">{{ $detail }}</span>
                        @endif
                        <div class="task-row__details">@include('partials.rich-text', ['html' => $line->noteHtml()])</div>
                    </div>
                    <div class="task-row__cell task-row__cell--flush" role="cell">
                        @if ($line->getAttribute('logged_status'))
                            <x-status-cell :status="$line->getAttribute('logged_status')" />
                        @else
                            —
                        @endif
                    </div>
                </div>
            @empty
                <div class="task-row task-row--empty" role="row">
                    <div class="task-row__cell task-row__name" role="cell">No entries for this task.</div>
                </div>
            @endforelse
        </div>
    </section>
</div>
