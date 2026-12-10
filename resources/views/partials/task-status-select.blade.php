@php $interactive = $interactive ?? true; @endphp

@if ($interactive)
    <select
        wire:change="setTaskStatus({{ $task->id }}, $event.target.value)"
        class="cursor-pointer appearance-none border-0 uppercase"
        style="background: {{ $task->status->backgroundColor() }}; color: {{ $task->status->textColor() }}; appearance: none; -webkit-appearance: none; border-radius: 0; border: 1px solid color-mix(in srgb, {{ $task->status->textColor() }} 30%, transparent); padding: 0.22rem 0.6rem; font-size: 16px; font-weight: 600; line-height: 1.2; letter-spacing: 0.02em; height: 28px;"
    >
        @foreach (\App\Enums\TaskStatus::ordered() as $status)
            @continue(! $status->isSelectable() && $task->status !== $status)
            <option value="{{ $status->value }}" @selected($task->status === $status)>{{ $status->label() }}</option>
        @endforeach
    </select>
@else
    <span class="inline-flex items-center uppercase" style="background: {{ $task->status->backgroundColor() }}; color: {{ $task->status->textColor() }}; border-radius: 0; border: 1px solid color-mix(in srgb, {{ $task->status->textColor() }} 30%, transparent); padding: 0.22rem 0.6rem; font-size: 16px; font-weight: 600; line-height: 1.2; letter-spacing: 0.02em; height: 28px;">{{ $task->status->label() }}</span>
@endif
