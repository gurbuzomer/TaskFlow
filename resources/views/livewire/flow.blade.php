<div
    class="flex w-full flex-col gap-6"
    x-data="{
        lineType: @entangle('lineType'),
        creating: @entangle('creating'),
        createType: @entangle('createType'),
        createCategoryId: @entangle('createCategoryId'),
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:heading size="xl">Tasks</flux:heading>
        <div class="flex flex-wrap items-center gap-2">
            @if ($undoNotice !== '')
                <p class="text-sm text-zinc-600" x-data x-init="setTimeout(() => $wire.dismissUndo(), 10000)">
                    {{ $undoNotice }}
                    @if ($undoTaskIds !== [])
                        <button type="button" class="ml-2 font-semibold text-blue-600" wire:click="undoDeleteTask">Undo</button>
                    @endif
                </p>
            @elseif ($notice)
                <p class="text-sm text-emerald-600">{{ $notice }}</p>
            @endif
            <button
                type="button"
                wire:click="toggleFinished"
                class="finished-toggle {{ $showFinished ? 'is-on' : '' }}"
                aria-pressed="{{ $showFinished ? 'true' : 'false' }}"
                title="Done or cancelled tasks stay hidden after their deadline, together with their sub-tasks."
            >
                <span class="finished-toggle__knob" aria-hidden="true"></span>
                {{ $finishedCount > 0 ? 'Show finished ('.$finishedCount.')' : 'Show finished' }}
            </button>
            <button type="button" wire:click="openExport" class="text-sm font-medium text-zinc-700" style="padding: 0.7rem 1.25rem; border: 1px solid #E4E4E7; background: #fff;" title="Export the tasks and reports on this page">Export</button>
            <button type="button" wire:click="openComposer('movement')" class="text-sm font-medium text-zinc-700" style="padding: 0.7rem 1.25rem; border: 1px solid #E4E4E7; background: #fff;">+ Report</button>
            <button type="button" wire:click="openComposer('task')" class="rounded-lg text-sm font-medium text-white" style="background: #2563EB; padding: 0.7rem 1.5rem;">+ New task</button>
        </div>
    </div>

    @if ($composerOpen)
    <div
        class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/60 p-4 sm:items-center"
        wire:keydown.escape.window="closeComposer"
        x-init="$nextTick(() => document.getElementById('line-body')?.focus())"
    >
    <form wire:submit="save" class="w-full max-w-2xl space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-zinc-900" style="max-height: 90vh; overflow-y: auto;">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:heading size="lg">
                <span x-bind:hidden="lineType !== 'task'">New task</span>
                <span x-bind:hidden="lineType !== 'movement'" hidden>New report</span>
            </flux:heading>
            <div class="inline-flex rounded-full bg-zinc-100 p-1 dark:bg-zinc-800">
                <button type="button" x-on:click="lineType = 'task'" class="rounded-full px-4 py-1.5 text-sm" :class="lineType === 'task' ? 'bg-white font-medium shadow-sm dark:bg-zinc-950' : 'text-zinc-500'">Task</button>
                <button type="button" x-on:click="lineType = 'movement'" class="rounded-full px-4 py-1.5 text-sm" :class="lineType === 'movement' ? 'bg-white font-medium shadow-sm dark:bg-zinc-950' : 'text-zinc-500'">Report</button>
            </div>
        </div>

        <x-mention-box :people="$mentionPeople" :contexts="$mentionContexts" :bind-context="true">
            <flux:input id="line-body" wire:model="body" wire:keydown.enter.prevent="save" label="Entry" placeholder="A task or report. Use @ for a person, # for a project, topic, or category" />
            @error('mention') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </x-mention-box>
        @error('body') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        <x-rich-note :value="$note" />
        @error('note') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

        @include('partials.context-picker', ['hint' => 'Add as many categories, projects, and topics as you need. A task needs at least one category. A project or topic can stand alone, or sit with any category. A # in the entry fills this when it is empty.'])
        <button type="button" x-on:click="creating = true" class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Create a context</button>

        <div class="when-grid">
            <flux:input wire:model="occurredDate" type="date" label="Date" />
            <flux:input wire:model="occurredTime" type="time" label="Time" />
        </div>
        <div class="when-grid" x-show="lineType === 'task'" x-cloak>
            <flux:input wire:model="deadlineDate" type="date" label="Deadline" />
            <flux:input wire:model="deadlineTime" type="time" label="Deadline time" />
        </div>
        <div x-show="lineType === 'task'" x-cloak>
            <label class="grid gap-1 text-sm">
                <span class="text-zinc-500">Group</span>
                <select wire:model="taskGroupId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </select>
            </label>
            @error('taskGroupId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div x-bind:hidden="lineType !== 'movement'" hidden>
                <flux:input wire:model.live.debounce.200ms="taskQuery" label="Related task" placeholder="Link an open task, optional" />
                @if ($this->linkedTask)
                    <div class="mt-2 flex items-center justify-between rounded-xl bg-zinc-100 px-3 py-2 text-sm dark:bg-zinc-800">
                        <span>{{ $this->linkedTask->title }}</span>
                        <button type="button" wire:click="clearTask" class="text-zinc-500">Remove</button>
                    </div>
                @endif
                @if (trim($taskQuery) !== '')
                    <div class="mt-2 space-y-1">
                        @foreach ($this->taskChoices as $task)
                            <button type="button" wire:click="chooseTask({{ $task->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                {{ $task->title }}
                            </button>
                        @endforeach
                    </div>
                @endif
        </div>

        <div class="space-y-3 rounded-2xl border border-dashed border-zinc-300 p-4 dark:border-zinc-600" x-bind:hidden="!creating" hidden>
            <div class="flex flex-wrap gap-2">
                @foreach (['category' => 'Category', 'project' => 'Project', 'topic' => 'Topic'] as $type => $label)
                    <button type="button" x-on:click="createType = '{{ $type }}'" class="rounded-full px-3 py-1 text-sm" :class="createType === '{{ $type }}' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'bg-zinc-100 dark:bg-zinc-800'">{{ $label }}</button>
                @endforeach
            </div>
            <flux:input wire:model="createName" label="Name" />
            @error('createName') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <div x-bind:hidden="createType === 'category'" hidden>
                <label class="grid gap-1 text-sm">
                    <span class="text-zinc-500">Category</span>
                    <select x-model="createCategoryId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-900">
                        <option value="">No category</option>
                        @foreach ($this->activeCategories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="mt-3" x-bind:hidden="createType === 'project' || createType === 'topic' || createCategoryId !== ''">
                    <flux:input wire:model="createCategoryName" label="New category name" />
                </div>
                <p class="mt-2 text-xs text-zinc-500" x-show="createType === 'project' || createType === 'topic'" x-cloak>A project or topic does not need a category.</p>
                @error('createCategoryName') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @error('context') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button type="button" variant="primary" wire:click="createContext">Create and select</flux:button>
                <flux:button type="button" x-on:click="creating = false">Cancel</flux:button>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <flux:button type="button" wire:click="closeComposer">Cancel</flux:button>
            <flux:button type="submit" variant="primary">Save</flux:button>
        </div>
    </form>
    </div>
    @endif

    @if ($exportOpen)
        <div
            class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/60 p-4 sm:items-center"
            wire:keydown.escape.window="closeExport"
        >
            <form wire:submit="sendExport" class="w-full max-w-2xl space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-zinc-900" style="max-height: 90vh; overflow-y: auto;">
                <div>
                    <flux:heading size="lg">Export</flux:heading>
                    <p class="mt-1 text-sm text-zinc-500">The PDF uses the tasks and reports on this page. Search, timeframe, and finished tasks stay as they are.</p>
                </div>

                <div class="export-list">
                    <div class="export-list__tools">
                        <span>Include</span>
                        <button type="button" class="export-link" wire:click="selectAllExport">All</button>
                        <button type="button" class="export-link" wire:click="selectNoExport">None</button>
                    </div>
                    @foreach ($groups as $group)
                        @continue($group->hidden_by_search)
                        @php
                            $rootCount = $group->roots->count();
                            $subCount = $group->roots->sum(fn ($task) => $task->children->count());
                            $exportCount = $rootCount.' '.($rootCount === 1 ? 'task' : 'tasks');
                            if ($subCount > 0) {
                                $exportCount .= ', '.$subCount.' '.($subCount === 1 ? 'sub-task' : 'sub-tasks');
                            }
                        @endphp
                        <label>
                            <input type="checkbox" wire:model="exportGroups" value="{{ $group->id }}">
                            <span>{{ $group->name }}</span>
                            <span class="export-list__count">{{ $exportCount }}</span>
                        </label>
                    @endforeach
                    <label>
                        <input type="checkbox" wire:model="exportReport">
                        <span>Reports</span>
                        <span class="export-list__count">{{ $reports->count() }} {{ $reports->count() === 1 ? 'report' : 'reports' }}</span>
                    </label>
                </div>
                @error('exportGroups') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                <div class="export-list">
                    <div class="export-list__tools">
                        <span>Expand</span>
                    </div>
                    <label>
                        <input type="checkbox" wire:model="exportSubtasks">
                        <span>Sub-tasks</span>
                    </label>
                    <label>
                        <input type="checkbox" wire:model="exportDetails">
                        <span>Details</span>
                    </label>
                </div>

                <label class="export-field">
                    <span>Email</span>
                    <input type="email" wire:model="exportEmail" placeholder="name@example.com" autocomplete="email">
                </label>
                @error('exportEmail') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @if (config('mail.default') === 'log')
                    <p class="text-sm text-zinc-500">Mail is set to log, so this message is written to the application log. Set MAIL_MAILER in the environment file to deliver it.</p>
                @endif

                <div class="flex justify-end gap-2">
                    <flux:button type="button" wire:click="closeExport">Cancel</flux:button>
                    <flux:button type="button" wire:click="downloadExport" wire:loading.attr="disabled" wire:target="downloadExport">Download PDF</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="sendExport">Send email</flux:button>
                </div>
            </form>
        </div>
    @endif

    @once
        <style>
            .finished-toggle {
                display: inline-flex; align-items: center; gap: 8px;
                padding: 0.7rem 1.25rem; border: 1px solid #E4E4E7; background: #fff;
                color: #3f3f46; font-size: 0.875rem; font-weight: 500; cursor: pointer;
            }
            .finished-toggle.is-on { border-color: #bfdbfe; background: #eff6ff; color: #1d4ed8; }
            .finished-toggle__knob {
                position: relative; width: 36px; height: 20px; border-radius: 999px; background: #e4e4e7;
            }
            .finished-toggle__knob::after {
                content: ""; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px;
                border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
            }
            .finished-toggle.is-on .finished-toggle__knob { background: #2563eb; }
            .finished-toggle.is-on .finished-toggle__knob::after { left: 18px; }
        .task-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .task-tools__search {
            flex: 1 1 220px; min-width: 180px; height: 40px; padding: 0 12px;
            border: 1px solid #E4E4E7; background: #fff; color: #18181b; font: inherit;
        }
        .task-tools__field { display: inline-flex; align-items: center; gap: 8px; color: #52525b; font-size: 0.875rem; }
        .task-tools__select, .task-tools__button {
            height: 40px; padding: 0 12px; border: 1px solid #E4E4E7; background: #fff;
            color: #3f3f46; font: inherit; font-size: 0.875rem; font-weight: 500; cursor: pointer;
        }
        .task-tools__button { cursor: pointer; }
        .export-list { display: grid; gap: 8px; }
        .export-list__tools { display: flex; align-items: center; gap: 10px; color: #3f3f46; font-size: 0.875rem; font-weight: 600; }
        .export-list label { display: flex; align-items: center; gap: 8px; color: #18181b; font-size: 0.875rem; }
        .export-list input { width: 16px; height: 16px; margin: 0; }
        .export-list__count { color: #71717a; }
        .export-link { padding: 0; border: 0; background: transparent; color: #2563eb; font: inherit; font-size: 0.8125rem; font-weight: 600; cursor: pointer; }
        .export-field { display: grid; gap: 6px; color: #3f3f46; font-size: 0.875rem; }
        .export-field input { height: 40px; padding: 0 12px; border: 1px solid #E4E4E7; background: #fff; color: #18181b; font: inherit; }
        </style>
    @endonce

    <div class="task-tools">
        <input class="task-tools__search" type="search" wire:model.live.debounce.250ms="search" placeholder="Search tasks and reports" aria-label="Search tasks and reports">
        <label class="task-tools__field">
            <span class="task-tools__label">Timeframe</span>
            <select class="task-tools__select" wire:model.live="timeframe" aria-label="Timeframe">
                @foreach (\App\Support\TaskWindow::OPTIONS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="task-tools__field">
            <span class="task-tools__label">Deadline</span>
            <select class="task-tools__select" wire:model.live="dueView" aria-label="Deadline">
                @foreach (\App\Support\DueView::OPTIONS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="task-tools__field">
            <span class="task-tools__label">Flags</span>
            <select class="task-tools__select" wire:model.live="flagFilter" aria-label="Flags">
                @foreach (\App\Support\FlagFilter::OPTIONS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="button" class="task-tools__button" x-on:click="$dispatch('groups-fold', { open: false })">Collapse groups</button>
        <button type="button" class="task-tools__button" x-on:click="$dispatch('groups-fold', { open: true })">Expand groups</button>
    </div>

    @include('partials.task-table', [
        'groups' => $groups,
        'reports' => $reports,
        'empty' => 'No tasks yet.',
        'reportsEmpty' => $reportsEmpty,
        'searchMiss' => $searchMiss,
        'sortable' => true,
        'foldable' => true,
        'foldKey' => 'flow-group',
        'wideReports' => true,
        'reportHere' => true,
    ])
</div>
