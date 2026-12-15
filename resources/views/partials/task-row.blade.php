@php
    $sub = $sub ?? false;
    $showToggle = $showToggle ?? false;
    $childCount = $childCount ?? 0;
    $showAdd = $showAdd ?? false;
    $draggable = $draggable ?? false;
    $groupId = $groupId ?? null;
    $tagView = $tagView ?? false;
    $reportHere = $reportHere ?? false;
@endphp

<div
    class="task-row {{ $sub ? 'task-row--sub' : '' }}"
    role="row"
    wire:key="task-row-{{ $task->id }}"
    @if ($actions)
        data-title="{{ $task->title }}"
        x-data="{
            menu: false,
            x: 0,
            y: 0,
            copied: false,
            title: '',
            openMenu(event) {
                event.preventDefault();
                const width = 176;
                const height = 200;
                this.x = Math.max(8, Math.min(event.clientX, window.innerWidth - width - 8));
                this.y = Math.max(8, Math.min(event.clientY, window.innerHeight - height - 8));
                this.copied = false;
                this.menu = true;
                this.$dispatch('task-context', { id: {{ (int) $task->id }} });
            },
            copyTitle() {
                const text = this.title || '';
                const mark = () => {
                    this.copied = true;
                    setTimeout(() => { this.menu = false; this.copied = false; }, 700);
                };
                const fallback = () => {
                    const area = document.createElement('textarea');
                    area.value = text;
                    area.setAttribute('readonly', '');
                    area.style.position = 'fixed';
                    area.style.left = '-9999px';
                    document.body.appendChild(area);
                    area.select();
                    document.execCommand('copy');
                    area.remove();
                    mark();
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(mark).catch(fallback);
                } else {
                    fallback();
                }
            },
        }"
        x-init="title = $el.dataset.title || ''"
        x-bind:class="{ 'is-menu': menu }"
        x-on:contextmenu="openMenu($event)"
        x-on:task-context.window="if (Number($event.detail.id) !== {{ (int) $task->id }}) menu = false"
        x-on:keydown.escape.window="menu = false"
        x-on:scroll.window="menu = false"
    @endif
>
    <div class="task-row__cell task-row__name" role="cell">
        @if ($draggable && $groupId)
            <button
                type="button"
                class="task-row__grip"
                aria-label="Drag task"
                title="Drag to another group, or reorder while custom order is on"
                x-on:pointerdown.stop="window.reorderStart($event, (before, group) => $wire.moveTask({{ $task->id }}, Number(group), before == null ? null : Number(before)))"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 16" fill="currentColor" aria-hidden="true"><circle cx="2" cy="2" r="1.2"/><circle cx="8" cy="2" r="1.2"/><circle cx="2" cy="8" r="1.2"/><circle cx="8" cy="8" r="1.2"/><circle cx="2" cy="14" r="1.2"/><circle cx="8" cy="14" r="1.2"/></svg>
            </button>
        @endif
        @php
            $titleHtml = \App\Support\MentionLinks::format($task->title, $mentionLinks, $task->contextIds('projects', 'project_id'), $task->contextIds('topics', 'topic_id'));
        @endphp
        @php
            $flagMark = match ($task->priority?->value ?? 'normal') {
                'critical' => view('partials.critical-mark')->render(),
                'warning' => view('partials.warning-mark')->render(),
                default => '',
            };
        @endphp
        @if ($flagMark !== '')
            {!! $flagMark !!}
        @endif
        <span class="task-row__title">{!! $titleHtml !!}</span>
        @include('partials.row-preview', [
            'previewTitle' => $flagMark.$titleHtml,
            'previewDetails' => $task->details,
        ])
        @if ($actions)
            <div
                class="task-menu"
                role="menu"
                x-cloak
                x-bind:style="`left:${x}px;top:${y}px;display:${menu ? 'block' : 'none'}`"
                x-bind:aria-hidden="menu ? 'false' : 'true'"
                x-on:click.outside="menu = false"
                x-on:contextmenu.prevent.stop
            >
                <button type="button" role="menuitem" class="task-menu__item" wire:click="setTaskPriority({{ $task->id }}, '{{ ($task->priority?->value ?? 'normal') === 'critical' ? 'normal' : 'critical' }}')" x-on:click="menu = false">
                    {{ ($task->priority?->value ?? 'normal') === 'critical' ? 'Unset Critical' : 'Set Critical' }}
                </button>
                <button type="button" role="menuitem" class="task-menu__item" wire:click="setTaskPriority({{ $task->id }}, '{{ ($task->priority?->value ?? 'normal') === 'warning' ? 'normal' : 'warning' }}')" x-on:click="menu = false">
                    {{ ($task->priority?->value ?? 'normal') === 'warning' ? 'Unset Warning' : 'Set Warning' }}
                </button>
                <button type="button" role="menuitem" class="task-menu__item" x-on:click="copyTitle()">
                    <span x-text="copied ? 'Copied' : 'Copy Title'"></span>
                </button>
                <button type="button" role="menuitem" class="task-menu__item task-menu__item--danger" wire:click="deleteTask({{ $task->id }})" wire:confirm="Delete this task?" x-on:click="menu = false">
                    Delete
                </button>
            </div>
        @endif
        @if ($showToggle)
            @php
                $badgeCategory = $task->linkedCategories()->first();
                [$badgeInk] = \App\Support\TagColor::pair($badgeCategory?->color, $badgeCategory?->name ?? '');
            @endphp
            <button type="button" class="task-row__twist" style="background: {{ $badgeInk }}; color: #fff;" x-on:click="setOpen(!open)" x-bind:aria-expanded="open ? 'true' : 'false'" aria-label="Sub-tasks" title="Sub-tasks">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="7 3.5 11 17" stroke-width="2.6" stroke="currentColor" aria-hidden="true" x-bind:style="open ? 'transform: rotate(90deg)' : ''"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                <span>{{ $childCount }}</span>
            </button>
        @endif
    </div>
    <div class="task-row__cell task-row__cell--flush" role="cell">
        <x-status-cell :status="$task->status" :interactive="$actions" :task-id="$task->id" />
    </div>
    <div class="task-row__cell {{ $task->deadline_at ? '' : 'task-row__cell--blank' }} {{ $task->isOverdue() ? 'task-row__late' : '' }}" role="cell">
        {{ $task->deadline_at?->format('Y-m-d') ?? '—' }}
    </div>
    @if ($tagView)
        @include('partials.context-tags', ['record' => $task, 'actions' => $actions])
    @else
    @foreach (['project' => $task->linkedProjects(), 'category' => $task->linkedCategories(), 'topic' => $task->linkedTopics()] as $type => $items)
        <div class="task-row__cell {{ $items->isNotEmpty() ? '' : 'task-row__cell--blank' }}" role="cell">
            @if ($items->isNotEmpty())
                <span class="task-row__taglist">@include('partials.tag-pills', ['items' => $items, 'type' => $type, 'actions' => $actions])</span>
            @else
                —
            @endif
        </div>
    @endforeach
    @endif
    <div class="task-row__cell {{ $actions ? '' : 'task-row__cell--blank' }}" role="cell">
        @if ($actions)
            <span class="task-row__actions">
                @if ($showAdd)
                    <button type="button" class="task-row__icon" x-on:click="adding = true; setOpen(true); $nextTick(() => $nextTick(() => $root.querySelector('.task-row__draft')?.focus()))" aria-label="Add sub-task" title="Add sub-task">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    </button>
                @endif
                @if ($reportHere)
                    <button type="button" class="task-row__icon" wire:click="openReportForTask({{ (int) $task->id }})" aria-label="Report" title="Report">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m3.75 9v6m3-3H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                    </button>
                @else
                    <a href="{{ route('flow', ['report' => $task->id]) }}" wire:navigate class="task-row__icon" aria-label="Report" title="Report">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m3.75 9v6m3-3H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                    </a>
                @endif
                <button type="button" class="task-row__icon" wire:click="$dispatch('edit-task', { taskId: {{ $task->id }} })" aria-label="Edit" title="Edit">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                </button>
                <a href="{{ route('tasks.show', $task) }}" wire:navigate class="task-row__icon" aria-label="History" title="History">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                </a>
            </span>
        @else
            —
        @endif
    </div>
</div>
