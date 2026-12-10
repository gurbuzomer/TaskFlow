@php
    $actions = $actions ?? true;
    $reports = $reports ?? null;
    $showTitle = $showTitle ?? true;
    $sortable = $sortable ?? false;
    $groupSorts = $groupSorts ?? [];
    $foldable = $foldable ?? false;
    $foldKey = $foldKey ?? 'task-group';
    $expandSubtasks = $expandSubtasks ?? false;
    $subtaskStore = ($subtaskStore ?? 'local') === 'session' ? 'sessionStorage' : 'localStorage';
    $subtaskKey = preg_match('/^[A-Za-z0-9_-]+$/', (string) ($subtaskKey ?? '')) ? $subtaskKey : 'task-open';
    $wideReports = $wideReports ?? false;
    $searchMiss = $searchMiss ?? false;
    $tasks = $tasks ?? collect();
    $tagView = \App\Support\ContextView::tags();
    $contextHeaders = $tagView ? ['Tags'] : ['Project', 'Category', 'Topic'];
    $columns = ['Title', 'Status', 'Deadline', ...$contextHeaders, 'Actions'];
    $groupClass = 'task-group'.($tagView ? ' task-group--tags' : '');
    $mentionLinks = \App\Support\MentionLinks::index();
    $mentionPeople = $mentionPeople ?? ($actions ? \App\Models\Person::catalog() : []);
    $mentionContexts = $mentionContexts ?? ($actions ? app(\App\Services\ContextCatalog::class)->mentionCatalog() : []);
    $sections = collect($groups ?? [null])->map(function ($group) use ($tasks, $showTitle, $groupSorts, $sortable, $foldable) {
        if ($group === null) {
            return [
                'id' => null,
                'title' => 'Tasks',
                'color' => '#579bfc',
                'tasks' => $tasks,
                'showTitle' => $showTitle,
                'sort' => null,
                'sortable' => false,
            ];
        }

        $stored = $groupSorts[(string) $group->id] ?? $groupSorts[$group->id] ?? null;
        $sort = null;

        if (is_array($stored) && in_array($stored['column'] ?? '', ['status', 'deadline'], true)) {
            $sort = [
                'column' => $stored['column'],
                'direction' => ($stored['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc',
            ];
        }

        $color = is_string($group->color) && preg_match('/^#[0-9a-fA-F]{6}$/', $group->color) ? $group->color : '#579bfc';

        return [
            'id' => $group->id,
            'title' => $group->name,
            'color' => $color,
            'tasks' => $group->roots,
            'showTitle' => true,
            'sort' => $sort,
            'sortable' => $sortable,
            'foldable' => $foldable,
            'finishedHidden' => (int) ($group->finished_hidden ?? 0),
            'periodEmpty' => (bool) ($group->period_empty ?? false),
            'hidden' => (bool) ($group->hidden_by_search ?? false),
        ];
    });
@endphp

@if ($actions)
    @once
        <div data-mention-catalog hidden data-mention-people="{{ json_encode(array_values($mentionPeople), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" data-mention-contexts="{{ json_encode(array_values($mentionContexts), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"></div>
    @endonce
@endif

@once
    <style>
        .task-group { --ts-cols: minmax(180px, 1.5fr) 158px 118px 130px 140px 110px 7.5rem; min-width: 0; max-width: 100%; }
        .task-group.task-group--tags { --tag-gap: 4px; --ts-tags: max-content; --ts-cols: minmax(180px, 1fr) 158px 118px var(--ts-tags) 7.5rem; }
        .task-group__head > span.is-tags { text-align: left; padding-left: 12px; }
        .task-group__head, .task-row { width: 100%; min-width: 0; }
        .task-group__head > span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .task-row__cell:not(.task-row__name):not(.task-row__cell--flush) { overflow: hidden; }
        .task-row__cell.task-row__tags:not(.task-row__cell--flush) { display: flex; flex-wrap: nowrap; align-content: center; gap: var(--tag-gap, 4px); justify-content: flex-start; width: max-content; max-width: none; overflow: visible; }
        .task-row__tags > [data-tag] { flex: 0 0 auto; width: max-content; max-width: none; overflow: visible; }
        .task-row__tags .color-tag { width: max-content; max-width: none; }
        .task-row__cell.task-row__tags > a { display: flex; flex: 0 0 auto; width: max-content; max-width: none; overflow: visible; }
        @media (max-width: 1023px) {
            .task-row__cell.task-row__tags:not(.task-row__cell--flush) { flex-wrap: wrap; width: auto; max-width: 100%; }
            .task-row__tags > [data-tag] { flex: 0 1 auto; width: max-content; max-width: 100%; }
        }
        @container task-board (max-width: 62rem) {
            .task-row__cell.task-row__tags:not(.task-row__cell--flush) { flex-wrap: wrap; width: auto; max-width: 100%; }
            .task-row__tags > [data-tag] { flex: 0 1 auto; width: max-content; max-width: 100%; }
        }
        .task-row__cell > a { display: block; flex: 0 1 auto; min-width: 0; max-width: 100%; overflow: hidden; }
        .color-tag {
            display: inline-block; box-sizing: border-box; max-width: 100%; min-width: 0; overflow: hidden;
            padding: 0.15rem 0.45rem; border: 1px solid transparent; font-size: 0.78rem; font-weight: 700;
            line-height: 1.2; letter-spacing: 0.02em; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;
        }
        .task-row__cell > .color-tag { flex: 0 1 auto; }
        .task-row--history .task-row__name { overflow: hidden; }
        .task-row--history .task-row__stamp { flex: 0 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; }
        .task-group__body { border-bottom: 1px solid var(--ts-line); }
        .task-row__title { cursor: default; flex: 1; min-width: 0; }
        .task-row__critical { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 16px; height: 16px; }
        .task-row__critical svg { display: block; width: 16px; height: 16px; }
        .row-preview__title .task-row__critical { margin-right: 6px; vertical-align: -3px; }
        .task-row.is-menu .row-preview { display: none; }
        .task-menu {
            position: fixed; z-index: 80; min-width: 168px; padding: 4px;
            border: 1px solid #d0d4e4; border-radius: 8px; background: #fff;
            box-shadow: 0 16px 40px rgba(50, 51, 56, 0.18);
        }
        .task-menu__item {
            display: flex; align-items: center; width: 100%; height: 32px; padding: 0 10px;
            border: 0; border-radius: 6px; background: transparent; color: #323338;
            font: inherit; font-size: 0.85rem; font-weight: 600; text-align: left; cursor: pointer;
        }
        .task-menu__item:hover, .task-menu__item:focus-visible { background: #e8f1fd; color: #0073ea; outline: none; }
        .task-row__actions { display: inline-flex; align-items: center; gap: 2px; }
        .task-row__icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 28px; height: 28px; padding: 0; border: 0; border-radius: 6px;
            background: transparent; color: #0073ea; cursor: pointer; text-decoration: none;
        }
        .task-row__icon:hover { background: #e8f1fd; text-decoration: none; }
        .task-row__icon svg { width: 18px; height: 18px; }
        .task-row__name .task-row__twist {
            display: inline-flex; align-items: center; justify-content: center; gap: 2px;
            flex: 0 0 auto; margin-left: auto; height: 22px; min-width: 22px;
            padding: 0 7px 0 6px; border: 0; border-radius: 999px; cursor: pointer;
            overflow: visible; max-width: none;
            font-size: 12px; font-weight: 700; line-height: 1; letter-spacing: 0;
        }
        .task-row__name .task-row__twist:hover { filter: brightness(0.92); }
        .task-row__name .task-row__twist svg { display: block; width: 5px; height: 6px; flex: none; transition: transform .15s ease; }
        .task-row__name .task-row__twist span { display: block; position: relative; top: -1px; line-height: 1; font-size: 12px; }
        .task-row--sub { background: #f8fafc; }
        .task-row--sub .task-row__name { padding-left: 46px; }
        .task-row__mention-box { display: flex; flex: 1 1 auto; min-width: 0; align-items: center; }
        .task-row__draft {
            flex: 1; width: 100%; min-width: 0; padding: 0; border: 0; background: transparent;
            color: inherit; font: inherit; outline: none;
        }
        .task-row__commit {
            flex: none; border: 0; border-radius: 6px; background: #2563eb; color: #fff;
            padding: 0.3rem 0.65rem; font-size: 0.78rem; font-weight: 700; cursor: pointer;
        }
        .task-row__commit:disabled { opacity: 0.6; cursor: default; }
        .task-row__mention { color: #0073ea; cursor: pointer; text-decoration: none; }
        .task-row__mention:hover { text-decoration: underline; }
        .task-group__mode { margin: -8px 0 18px; color: #71717a; font-size: 0.85rem; }
        .task-group__sort {
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
            width: 100%; padding: 0; border: 0; background: transparent; color: inherit; font: inherit; cursor: pointer;
        }
        .task-group__sort.is-on { color: #2563eb; font-weight: 700; }
        .task-group__sorts { display: none; }
        @media (max-width: 1023px) {
            .task-group__sorts { display: flex; gap: 8px; margin: 0 0 8px; }
            .task-group__sorts .task-group__sort { width: auto; padding: 6px 10px; border: 1px solid #d0d4e4; border-radius: 999px; background: #fff; }
        }
        .task-group__heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .task-group__heading .task-group__title { flex: 1; min-width: 0; }
        .task-group__heading .task-group__fold { width: auto; }
        .task-group__tools { display: flex; flex: none; gap: 6px; margin: 2px 0 8px; }
        .task-group__tool {
            height: 28px; padding: 0 10px; border: 1px solid #d0d4e4; border-radius: 999px;
            background: #fff; color: #3f3f46; font-size: 0.75rem; font-weight: 600; cursor: pointer;
        }
        .task-group__tool:hover { border-color: #2563eb; color: #2563eb; }
        .task-row__name.is-wide { grid-column: span 3; }
        .task-group__head > span.is-wide { grid-column: span 3; }
        .task-row__copy {
            display: inline-flex; flex: none; align-items: center; justify-content: center;
            width: 22px; height: 22px; padding: 0; border: 0; border-radius: 4px;
            background: transparent; color: #71717a; cursor: pointer;
        }
        .task-row__copy:hover { background: #e8f1fd; color: #0073ea; }
        .task-row__copy svg { width: 14px; height: 14px; }
        .task-group__fold {
            display: flex; align-items: center; gap: 8px; width: 100%;
            margin: 0; padding: 0; border: 0; background: transparent;
            color: inherit; font: inherit; text-align: left; cursor: pointer;
        }
        .task-group__chevron { width: 18px; height: 18px; flex: none; transition: transform .15s ease; }
        .task-group__fold[aria-expanded="false"] .task-group__chevron { transform: rotate(-90deg); }
        .task-group__end { height: 0; }
        .task-group__end.is-drop { height: 28px; background: #dbeafe; }
        .task-branch.is-drop > .task-row { box-shadow: inset 0 2px 0 #2563eb; }
        .task-row__grip {
            display: inline-flex; flex: none; align-items: center; justify-content: center;
            width: 16px; height: 28px; padding: 0; border: 0; background: transparent; color: #a1a1aa; cursor: grab;
            touch-action: none;
        }
        .task-row__grip:active { cursor: grabbing; }
        .task-row__grip svg { width: 10px; height: 16px; }
        .task-row:hover { position: relative; z-index: 5; }
        .task-row__name { position: relative; }
        .row-preview {
            display: none; position: absolute; z-index: 6; top: calc(100% - 8px); left: 12px;
            width: min(28rem, 70vw); padding: 10px 12px; border: 1px solid #d0d4e4; border-radius: 10px;
            background: #fff; box-shadow: 0 16px 40px rgba(50, 51, 56, 0.22); color: #323338;
            text-align: left; white-space: normal; pointer-events: none;
        }
        .task-row__name:hover .row-preview { display: block; }
        .row-preview__title { font-weight: 650; line-height: 1.35; overflow-wrap: anywhere; }
        .row-preview .rich-text { margin-top: 8px; color: #3f3f46; font-size: 0.9rem; font-weight: 400; }
    </style>
@endonce

@if ($sortable)
    <p class="task-group__mode">Drag a task and the others slide aside, or move it into another group. Click Status or Deadline to sort; click again to reverse, and once more for your own order.</p>
@endif

@foreach ($sections as $section)
    @continue($section['hidden'] ?? false)
    @php
            $sectionTasks = $section['tasks'];
        $taskIndex = $sectionTasks->keyBy('id');
        $roots = $sectionTasks->filter(fn ($task) => $task->parent_id === null || ! $taskIndex->has($task->parent_id))->values();
        $draggable = $section['sortable'] && $section['id'];
        $canFold = ($section['foldable'] ?? false) && $section['id'];
        $hasSubtasks = (bool) $section['id'] && $roots->contains(fn ($task) => $task->relationLoaded('children') && $task->children->isNotEmpty());
        $sectionEmpty = ($section['finishedHidden'] ?? 0) > 0
            ? 'Finished tasks are hidden.'
            : (($section['periodEmpty'] ?? false) ? 'No tasks in this period.' : $empty);
    @endphp
<section
    class="{{ $groupClass }}"
    style="--group-color: {{ $section['color'] }};"
    @if($section['showTitle']) aria-label="{{ $section['title'] }}" @endif
    wire:key="task-group-{{ $section['id'] ?? 'tasks' }}"
    @if ($canFold)
        x-data="{
            open: localStorage.getItem('{{ $foldKey }}-{{ $section['id'] }}') !== '1',
            toggle() {
                this.setFold(!this.open);
            },
            setFold(value) {
                this.open = !!value;
                localStorage.setItem('{{ $foldKey }}-{{ $section['id'] }}', this.open ? '0' : '1');
            },
        }"
        x-on:groups-fold.window="setFold($event.detail.open)"
    @endif
>
    @if ($section['showTitle'])
        <div class="task-group__heading">
            <h2 class="task-group__title">
                @if ($canFold)
                    <button type="button" class="task-group__fold" x-on:click="toggle()" x-bind:aria-expanded="open ? 'true' : 'false'" aria-label="{{ $section['title'] }}">
                        <svg class="task-group__chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>
                        <span>{{ $section['title'] }}</span>
                    </button>
                @else
                    {{ $section['title'] }}
                @endif
            </h2>
            @if ($hasSubtasks)
                <div class="task-group__tools">
                    <button type="button" class="task-group__tool" x-on:click="$dispatch('group-subtasks', { group: {{ (int) $section['id'] }}, open: false })" aria-label="Collapse sub-tasks">Collapse</button>
                    <button type="button" class="task-group__tool" x-on:click="$dispatch('group-subtasks', { group: {{ (int) $section['id'] }}, open: true })" aria-label="Expand sub-tasks">Expand</button>
                </div>
            @endif
        </div>
    @endif
    <div @if($canFold) x-show="open" @endif>
    @if ($draggable)
        <div class="task-group__sorts">
            <button type="button" class="task-group__sort {{ ($section['sort']['column'] ?? null) === 'status' ? 'is-on' : '' }}" wire:click="sortGroup({{ $section['id'] }}, 'status')">Status @if (($section['sort']['column'] ?? null) === 'status'){{ $section['sort']['direction'] === 'desc' ? '↓' : '↑' }}@endif</button>
            <button type="button" class="task-group__sort {{ ($section['sort']['column'] ?? null) === 'deadline' ? 'is-on' : '' }}" wire:click="sortGroup({{ $section['id'] }}, 'deadline')">Deadline @if (($section['sort']['column'] ?? null) === 'deadline'){{ $section['sort']['direction'] === 'desc' ? '↓' : '↑' }}@endif</button>
        </div>
    @endif
    <div class="task-group__head" role="row">
        @foreach ($columns as $column)
            @php
                $sortKey = match ($column) {
                    'Status' => 'status',
                    'Deadline' => 'deadline',
                    default => null,
                };
                $sortOn = $sortKey && ($section['sort']['column'] ?? null) === $sortKey;
            @endphp
            @if ($draggable && $sortKey)
                <span @if($loop->first) class="is-name" @endif role="columnheader">
                    <button type="button" class="task-group__sort {{ $sortOn ? 'is-on' : '' }}" wire:click="sortGroup({{ $section['id'] }}, '{{ $sortKey }}')" aria-label="Sort by {{ strtolower($column) }}">
                        {{ $column }}
                        @if ($sortOn)
                            <span aria-hidden="true">{{ $section['sort']['direction'] === 'desc' ? '↓' : '↑' }}</span>
                        @endif
                    </button>
                </span>
            @else
                <span @class(['is-name' => $loop->first, 'is-tags' => $column === 'Tags']) role="columnheader">{{ $column }}</span>
            @endif
        @endforeach
    </div>
    <div
        class="task-group__body"
        @if ($draggable)
            data-reorder-list
            data-reorder-kind="task"
            data-reorder-mode="{{ $section['sort'] === null ? 'custom' : 'append' }}"
            data-reorder-id="{{ $section['id'] }}"
        @endif
    >
        @forelse ($roots as $task)
            @php
                $children = $task->relationLoaded('children')
                    ? $task->children
                    : $sectionTasks->where('parent_id', $task->id)->values();
                $childCount = $children->count();
            @endphp
            <div
                wire:key="task-branch-{{ $task->id }}"
                @class(['task-branch', 'is-custom' => $draggable && $section['sort'] === null])
                @if ($draggable)
                    data-reorder-item
                    data-reorder-id="{{ $task->id }}"
                @endif
                x-data="{
                    open: {{ $expandSubtasks ? 'true' : $subtaskStore.".getItem('".$subtaskKey."-".$task->id."') === '1'" }},
                    adding: false,
                    draft: '',
                    saving: false,
                    setOpen(value) {
                        this.open = value;
                        @unless ($expandSubtasks)
                            {{ $subtaskStore }}.setItem('{{ $subtaskKey }}-{{ $task->id }}', value ? '1' : '0');
                        @endunless
                    },
                    saveSubtask() {
                        const title = this.draft.trim();
                        if (title === '' || this.saving) return;
                        this.saving = true;
                        this.setOpen(true);
                        this.$wire.createSubtask({{ $task->id }}, title).then(() => {
                            this.draft = '';
                            this.adding = false;
                            this.saving = false;
                            this.open = true;
                        }).catch(() => { this.saving = false; });
                    },
                }"
                x-on:group-subtasks.window="if (Number($event.detail.group) === {{ (int) ($section['id'] ?? 0) }}) setOpen(!!$event.detail.open)"
            >
                @include('partials.task-row', [
                    'task' => $task,
                    'actions' => $actions,
                    'tagView' => $tagView,
                    'sub' => $task->parent_id !== null,
                    'showToggle' => $childCount > 0,
                    'childCount' => $childCount,
                    'showAdd' => $actions && $task->parent_id === null,
                    'draggable' => $draggable && $task->parent_id === null,
                    'groupId' => $section['id'],
                ])
                <div @if($expandSubtasks) x-show="open" @else x-show="open" x-cloak @endif>
                    @foreach ($children as $child)
                        @include('partials.task-row', [
                            'task' => $child,
                            'actions' => $actions,
                            'tagView' => $tagView,
                            'sub' => true,
                            'showToggle' => false,
                            'showAdd' => false,
                        ])
                    @endforeach
                </div>
                @if ($actions && $task->parent_id === null)
                    <div class="task-row task-row--sub" x-show="adding" x-cloak>
                        <div class="task-row__cell task-row__name" role="cell">
                            <x-mention-box shared class="task-row__mention-box">
                                <input class="task-row__draft" x-model="draft" x-on:keydown.enter.prevent="if (!creating) saveSubtask()" x-on:keydown.escape="adding = false" placeholder="Sub-task. Use @ or #" aria-label="Sub-task" x-bind:disabled="saving || creating">
                            </x-mention-box>
                            <button type="button" class="task-row__commit" x-on:click="saveSubtask()" x-bind:disabled="saving">Add</button>
                        </div>
                        @for ($blank = 0; $blank < ($tagView ? 3 : 5); $blank++)
                            <div class="task-row__cell task-row__cell--blank" role="cell"></div>
                        @endfor
                        <div class="task-row__cell" role="cell">
                            <button type="button" class="task-row__icon" x-on:click="adding = false; draft = ''" aria-label="Cancel" title="Cancel">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="task-row task-row--empty" role="row">
                <div class="task-row__cell task-row__name" role="cell">{{ $sectionEmpty }}</div>
            </div>
        @endforelse
        @if ($draggable)
            <div class="task-group__end"></div>
        @endif
    </div>
    </div>
</section>
@endforeach

@if ($searchMiss)
    <p class="task-group__mode">No matching tasks.</p>
@endif

@if ($reports !== null)
    <section
        class="{{ $groupClass }} {{ $wideReports ? 'task-group--reports' : '' }}"
        style="--group-color: #a25ddc;"
        aria-label="Reports"
        @if ($foldable)
            x-data="{
                open: localStorage.getItem('{{ $foldKey }}-reports') !== '1',
                toggle() {
                    this.setFold(!this.open);
                },
                setFold(value) {
                    this.open = !!value;
                    localStorage.setItem('{{ $foldKey }}-reports', this.open ? '0' : '1');
                },
            }"
            x-on:groups-fold.window="setFold($event.detail.open)"
        @endif
    >
        <h2 class="task-group__title">
            @if ($foldable)
                <button type="button" class="task-group__fold" x-on:click="toggle()" x-bind:aria-expanded="open ? 'true' : 'false'" aria-label="Reports">
                    <svg class="task-group__chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>
                    <span>Reports</span>
                </button>
            @else
                Reports
            @endif
        </h2>
        <div @if($foldable) x-show="open" @endif>
        <div class="task-group__head" role="row">
            @if ($wideReports)
                <span class="is-name is-wide" role="columnheader">Title</span>
                @foreach ([...$contextHeaders, 'Actions'] as $column)
                    <span @class(['is-tags' => $column === 'Tags']) role="columnheader">{{ $column }}</span>
                @endforeach
            @else
                @foreach ($columns as $column)
                    <span @class(['is-name' => $loop->first, 'is-tags' => $column === 'Tags']) role="columnheader">{{ $column }}</span>
                @endforeach
            @endif
        </div>
        <div class="task-group__body">
            @forelse ($reports as $report)
                <div class="task-row" role="row" wire:key="report-row-{{ $report->id }}">
                    <div class="task-row__cell task-row__name {{ $wideReports ? 'is-wide' : '' }}" role="cell">
                        @php
                            $reportTitle = \App\Support\MentionLinks::format($report->body, $mentionLinks, $report->project_id, $report->topic_id);
                        @endphp
                        <span class="task-row__title">{!! $reportTitle !!}</span>
                        <span class="task-row__when">{{ $report->occurred_at->format('Y-m-d H:i') }}</span>
                        <button
                            type="button"
                            class="task-row__copy"
                            aria-label="Copy report"
                            x-data="{
                                copied: false,
                                copyReport(text) {
                                    const mark = () => { this.copied = true; setTimeout(() => { this.copied = false }, 1200) };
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
                                    if (navigator.clipboard && navigator.clipboard.writeText) {
                                        navigator.clipboard.writeText(text).then(mark).catch(fallback);
                                    } else {
                                        fallback();
                                    }
                                },
                            }"
                            x-on:click.stop="copyReport(@js($report->body))"
                            x-bind:title="copied ? 'Copied' : 'Copy'"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" /></svg>
                        </button>
                        @include('partials.row-preview', ['previewTitle' => $reportTitle, 'previewDetails' => data_get($report->meta, 'details')])
                    </div>
                    @unless ($wideReports)
                        <div class="task-row__cell task-row__cell--blank" role="cell">—</div>
                        <div class="task-row__cell task-row__cell--blank" role="cell">—</div>
                    @endunless
                    @if ($tagView)
                        @include('partials.context-tags', ['record' => $report, 'actions' => $actions])
                    @else
                    <div class="task-row__cell {{ $report->project ? '' : 'task-row__cell--blank' }}" role="cell">
                        @if ($report->project)
                            @if ($actions)
                                <a href="{{ route('projects.history', $report->project) }}" wire:navigate style="color: inherit; text-decoration: none;">@include('partials.color-tag', ['name' => $report->project->name, 'color' => $report->project->color])</a>
                            @else
                                @include('partials.color-tag', ['name' => $report->project->name, 'color' => $report->project->color])
                            @endif
                        @else
                            —
                        @endif
                    </div>
                    <div class="task-row__cell {{ $report->category ? '' : 'task-row__cell--blank' }}" role="cell">
                        @if ($report->category)
                            @if ($actions)
                                <a href="{{ route('categories.history', $report->category) }}" wire:navigate style="color: inherit; text-decoration: none;">@include('partials.color-tag', ['name' => $report->category->name, 'color' => $report->category->color])</a>
                            @else
                                @include('partials.color-tag', ['name' => $report->category->name, 'color' => $report->category->color])
                            @endif
                        @else
                            —
                        @endif
                    </div>
                    <div class="task-row__cell {{ $report->topic ? '' : 'task-row__cell--blank' }}" role="cell">
                        @if ($report->topic)
                            @if ($actions)
                                <a href="{{ route('topics.history', $report->topic) }}" wire:navigate style="color: inherit; text-decoration: none;">@include('partials.color-tag', ['name' => $report->topic->name, 'color' => $report->topic->color])</a>
                            @else
                                @include('partials.color-tag', ['name' => $report->topic->name, 'color' => $report->topic->color])
                            @endif
                        @else
                            —
                        @endif
                    </div>
                    @endif
                    <div class="task-row__cell {{ $actions ? '' : 'task-row__cell--blank' }}" role="cell">
                        @if ($actions)
                            <span class="task-row__actions">
                                <button type="button" class="task-row__icon" wire:click="$dispatch('edit-report', { reportId: {{ $report->id }} })" aria-label="Edit" title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                                </button>
                                <button type="button" class="task-row__icon" wire:click="$dispatch('delete-report', { reportId: {{ $report->id }} })" wire:confirm="Delete this report?" aria-label="Delete" title="Delete">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                </button>
                                @if ($report->task_id)
                                    <a href="{{ route('tasks.show', $report->task_id) }}" wire:navigate class="task-row__icon" aria-label="History" title="History">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    </a>
                                @endif
                            </span>
                        @else
                            —
                        @endif
                    </div>
                </div>
            @empty
                <div class="task-row task-row--empty" role="row">
                    <div class="task-row__cell task-row__name" role="cell">{{ $reportsEmpty ?? 'No reports yet.' }}</div>
                </div>
            @endforelse
        </div>
        </div>
    </section>
@endif

@once
    <script>
        (function () {
            const types = ['project', 'category', 'topic'];

            function chipWidth(tag) {
                const probe = tag.cloneNode(true);
                probe.style.position = 'fixed';
                probe.style.left = '-9999px';
                probe.style.top = '0';
                probe.style.width = 'max-content';
                probe.style.maxWidth = 'none';
                probe.style.overflow = 'visible';
                probe.style.visibility = 'hidden';
                document.body.appendChild(probe);
                const width = probe.getBoundingClientRect().width;
                probe.remove();

                return width;
            }

            function sizeTagColumns() {
                const groups = [...document.querySelectorAll('.task-group--tags')];

                if (groups.length === 0) {
                    return;
                }

                const maxes = { project: 0, category: 0, topic: 0 };
                groups.forEach((group) => {
                    types.forEach((type) => {
                        group.querySelectorAll('[data-tag="' + type + '"] .color-tag').forEach((tag) => {
                            maxes[type] = Math.max(maxes[type], chipWidth(tag));
                        });
                    });
                });

                const sample = document.querySelector('.task-group--tags .task-row__tags');
                const styles = sample ? getComputedStyle(sample) : null;
                const gap = styles ? parseFloat(styles.columnGap) || 0 : 4;
                const pad = styles ? (parseFloat(styles.paddingLeft) || 0) + (parseFloat(styles.paddingRight) || 0) : 24;
                const border = styles ? (parseFloat(styles.borderLeftWidth) || 0) + (parseFloat(styles.borderRightWidth) || 0) : 1;
                const active = types.filter((type) => maxes[type] > 0);
                const sum = active.reduce((total, type) => total + Math.ceil(maxes[type]), 0);
                const widest = active.length === 0
                    ? 0
                    : sum + gap * Math.max(0, active.length - 1) + pad + border + 4;
                const value = widest > 0 ? Math.ceil(widest) + 'px' : 'max-content';

                groups.forEach((group) => group.style.setProperty('--ts-tags', value));
            }

            let frame = 0;
            function scheduleTagColumns() {
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(sizeTagColumns);
            }

            window.sizeTagColumns = scheduleTagColumns;
            scheduleTagColumns();
            document.addEventListener('livewire:navigated', scheduleTagColumns);
            if (window.Livewire) {
                Livewire.hook('morph.updated', scheduleTagColumns);
            } else {
                document.addEventListener('livewire:init', () => {
                    Livewire.hook('morph.updated', scheduleTagColumns);
                });
            }
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(scheduleTagColumns);
            }
        })();
    </script>
@endonce
