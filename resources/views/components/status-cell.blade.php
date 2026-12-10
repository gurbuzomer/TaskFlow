@props(['status', 'interactive' => false, 'taskId' => null, 'compact' => false])

@php
    $paint = 'color: '.$status->textColor().'; background: '.$status->backgroundColor().';';
@endphp

@if ($compact)
    @if ($interactive)
        <div class="relative shrink-0" x-data="{ open: false }" x-on:click.outside="open = false">
            <button type="button" x-on:click="open = !open" class="inline-flex h-7 items-center rounded px-2.5 text-xs font-semibold tracking-wide uppercase" style="{{ $paint }}">
                {{ $status->label() }}
            </button>
            <div class="status-menu__list" x-bind:hidden="!open" hidden>
                @foreach (\App\Enums\TaskStatus::ordered() as $case)
                    @continue(! $case->isSelectable() && $status !== $case)
                    <button
                        type="button"
                        class="status-cell {{ $status === $case ? 'is-current' : '' }}"
                        style="color: {{ $case->textColor() }}; background: {{ $case->backgroundColor() }};"
                        wire:click="setTaskStatus({{ $taskId }}, '{{ $case->value }}')"
                        x-on:click="open = false"
                    >{{ $case->label() }}</button>
                @endforeach
            </div>
        </div>
    @else
        <span class="inline-flex h-7 shrink-0 items-center rounded px-2.5 text-xs font-semibold tracking-wide uppercase" style="{{ $paint }}">{{ $status->label() }}</span>
    @endif
@elseif ($interactive)
    <div class="status-menu" x-data="{ open: false }" x-on:click.outside="open = false">
        <button type="button" x-on:click="open = !open" style="{{ $paint }}" {{ $attributes->class(['status-cell']) }}>
            {{ $status->label() }}
        </button>
        <div class="status-menu__list" x-bind:hidden="!open" hidden>
            @foreach (\App\Enums\TaskStatus::ordered() as $case)
                @continue(! $case->isSelectable() && $status !== $case)
                <button
                    type="button"
                    class="status-cell {{ $status === $case ? 'is-current' : '' }}"
                    style="color: {{ $case->textColor() }}; background: {{ $case->backgroundColor() }};"
                    wire:click="setTaskStatus({{ $taskId }}, '{{ $case->value }}')"
                    x-on:click="open = false"
                >{{ $case->label() }}</button>
            @endforeach
        </div>
    </div>
@else
    <div style="{{ $paint }}" {{ $attributes->class(['status-cell']) }}>
        {{ $status->label() }}
    </div>
@endif
