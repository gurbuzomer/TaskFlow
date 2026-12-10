<div
    class="admin"
    x-data="{
        tab: @js($tab),
        query: '',
        choose(next) {
            this.tab = next;
            this.query = '';
            const url = new URL(window.location.href);
            url.searchParams.set('tab', next);
            history.replaceState({}, '', url);
        },
        matches(name) {
            const needle = this.query.trim().toLowerCase();
            return needle === '' || String(name).toLowerCase().includes(needle);
        },
        commitName(event, type, id, current) {
            const input = event.target;
            const next = input.value.trim();
            if (next === current) {
                input.value = current;
                return;
            }
            input.disabled = true;
            this.$wire.renameRecord(type, id, next).then(() => {
                input.disabled = false;
            }).catch(() => {
                input.value = current;
                input.disabled = false;
            });
        },
        commitStatus(event) {
            const input = event.target;
            const value = input.dataset.statusValue;
            const current = input.dataset.statusLabel;
            const next = input.value.trim();
            if (next === current) {
                input.value = current;
                return;
            }
            input.disabled = true;
            this.$wire.renameStatus(value, next).then(() => {
                input.disabled = false;
            }).catch(() => {
                input.value = current;
                input.disabled = false;
            });
        },
    }"
>
    <style>
        .admin { display: flex; flex-direction: column; gap: 18px; width: 100%; min-width: 0; }
        .admin__heading { font-size: 1.7rem; font-weight: 600; color: #18181b; }
        .admin__sub { margin-top: 4px; color: #71717a; font-size: 0.92rem; }
        .admin__tabs { display: flex; flex-wrap: wrap; gap: 8px; border-bottom: 1px solid #e4e4e7; }
        .admin__scroll { min-width: 0; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .admin__tab {
            display: inline-flex; align-items: center; gap: 8px;
            margin-bottom: -1px; padding: 10px 12px; border: 0; border-bottom: 2px solid transparent;
            background: transparent; color: #52525b; font-size: 0.95rem; cursor: pointer;
        }
        .admin__tab.is-on { color: #2563eb; border-bottom-color: #2563eb; font-weight: 600; }
        .admin__count {
            min-width: 1.4rem; padding: 1px 6px; border-radius: 999px;
            background: #f4f4f5; color: #52525b; font-size: 0.75rem; font-weight: 600;
        }
        .admin__tab.is-on .admin__count { background: #dbeafe; color: #1d4ed8; }
        .admin__bar { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 12px; }
        .admin__search {
            width: min(320px, 100%); height: 40px; padding: 0 12px;
            border: 1px solid #e4e4e7; border-radius: 8px; background: #fff; color: #18181b;
        }
        .admin__add { display: flex; flex-wrap: wrap; align-items: end; gap: 8px; }
        .admin__add select, .admin__add input[type="text"] {
            height: 40px; padding: 0 10px; border: 1px solid #e4e4e7; border-radius: 8px; background: #fff;
        }
        .admin__add button, .admin__primary {
            height: 40px; padding: 0 14px; border: 0; border-radius: 8px;
            background: #2563eb; color: #fff; font-weight: 600; cursor: pointer;
        }
        .admin__table { width: 100%; border-collapse: collapse; background: #fff; }
        .admin__table th {
            padding: 10px 12px; border-bottom: 1px solid #e4e4e7;
            color: #71717a; font-size: 0.78rem; font-weight: 600; text-align: left;
        }
        .admin__table td { padding: 10px 12px; border-bottom: 1px solid #f4f4f5; vertical-align: middle; }
        .admin__badge {
            display: inline-flex; align-items: center; min-height: 28px; padding: 0 10px;
            font-size: 0.78rem; font-weight: 700; letter-spacing: 0.02em;
        }
        .admin__label {
            width: 11rem; height: 32px; padding: 0 8px; border: 1px solid transparent; border-radius: 6px; background: transparent;
        }
        .admin__label:focus { border-color: #d4d4d8; outline: none; }
        .admin__name { width: min(22rem, 100%); }
        .admin__sort { width: 4rem; height: 32px; padding: 0 8px; border: 1px solid #e4e4e7; border-radius: 6px; }
        .admin__draghint { margin: 0 0 8px; color: #71717a; font-size: 0.85rem; }
        .admin__status { display: flex; align-items: center; gap: 8px; }
        .admin__grip {
            display: inline-flex; flex: none; align-items: center; justify-content: center;
            width: 16px; height: 28px; padding: 0; border: 0; background: transparent; color: #a1a1aa; cursor: grab;
            touch-action: none;
        }
        .admin__grip:active { cursor: grabbing; }
        .admin__grip svg { width: 10px; height: 16px; }
        .admin__row.is-drop td { box-shadow: inset 0 2px 0 #2563eb; }
        .admin__end td { height: 0; padding: 0; border-bottom: 0; }
        .admin__end.is-drop td { height: 28px; background: #dbeafe; }
        .prefs { display: flex; flex-direction: column; gap: 22px; width: min(42rem, 100%); }
        .prefs__group { display: flex; flex-direction: column; gap: 8px; }
        .prefs__label {
            margin: 0; padding: 0 2px; color: #71717a; font-size: 0.72rem; font-weight: 700;
            letter-spacing: 0.06em; text-transform: uppercase;
        }
        .prefs__card { overflow: hidden; border: 1px solid #e4e4e7; border-radius: 12px; background: #fff; }
        .prefs__row {
            display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 20px;
            padding: 14px 16px;
        }
        .prefs__row + .prefs__row { border-top: 1px solid #f4f4f5; }
        label.prefs__row { margin: 0; color: inherit; font: inherit; cursor: pointer; }
        .prefs__name { display: block; margin: 0; color: #18181b; font-size: 0.95rem; font-weight: 600; line-height: 1.3; }
        .prefs__hint { display: block; margin: 3px 0 0; max-width: 34rem; color: #71717a; font-size: 0.82rem; line-height: 1.45; }
        .prefs__select {
            height: 36px; min-width: 11.5rem; padding: 0 32px 0 12px;
            border: 1px solid #e4e4e7; border-radius: 8px; background-color: #fafafa;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12' fill='none'%3E%3Cpath d='M3 4.5 6 7.5 9 4.5' stroke='%2371717a' stroke-width='1.4' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 10px center;
            color: #18181b; font-size: 0.9rem; appearance: none; cursor: pointer;
        }
        .prefs__select:focus { border-color: #2563eb; outline: 2px solid #dbeafe; outline-offset: 1px; }
        .prefs__colorwrap {
            display: inline-flex; align-items: center; gap: 8px; height: 36px; padding: 0 10px 0 6px;
            border: 1px solid #e4e4e7; border-radius: 8px; background: #fafafa;
        }
        .prefs__color { width: 28px; height: 22px; padding: 0; border: 0; border-radius: 4px; background: transparent; cursor: pointer; }
        .prefs__color::-webkit-color-swatch-wrapper { padding: 0; }
        .prefs__color::-webkit-color-swatch { border: 0; border-radius: 4px; }
        .prefs__color::-moz-color-swatch { border: 0; border-radius: 4px; }
        .prefs__hex {
            color: #3f3f46; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.78rem; letter-spacing: 0.02em;
        }
        @media (max-width: 640px) {
            .prefs__row { grid-template-columns: 1fr; align-items: stretch; gap: 10px; }
            .prefs__select { width: 100%; }
            .prefs__colorwrap { justify-self: start; }
        }
        .admin__colors { display: flex; align-items: center; gap: 8px; }
        .admin__colors input[type="color"] { width: 36px; height: 28px; padding: 0; border: 1px solid #e4e4e7; background: #fff; cursor: pointer; }
        .admin__hint { color: #a1a1aa; font-size: 0.75rem; }
        .admin__saved { color: #15803d; font-size: 0.75rem; font-weight: 700; }
        .admin__danger { border: 0; background: transparent; color: #dc2626; font-weight: 600; cursor: pointer; }
        .switch {
            position: relative; width: 36px; height: 20px; padding: 0; border: 0; border-radius: 999px;
            background: #e4e4e7; cursor: pointer;
        }
        .switch::after {
            content: ""; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px;
            border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
        }
        .switch.is-on { background: #2563eb; }
        .switch.is-on::after { left: 18px; }
    </style>

    <div>
        <h1 class="admin__heading">Manage</h1>
        <p class="admin__sub">Statuses, task groups, categories, projects, topics, people, and Tasks page defaults. Inactive records stay on old rows and disappear from new choices.</p>
    </div>

    <div class="admin__tabs" role="tablist">
        <button type="button" class="admin__tab" x-bind:class="tab === 'statuses' ? 'is-on' : ''" x-on:click="choose('statuses')">Statuses <span class="admin__count">{{ $statuses->count() }}</span></button>
        <button type="button" class="admin__tab" x-bind:class="tab === 'groups' ? 'is-on' : ''" x-on:click="choose('groups')">Task groups <span class="admin__count">{{ $taskGroups->count() }}</span></button>
        <button type="button" class="admin__tab" x-bind:class="tab === 'categories' ? 'is-on' : ''" x-on:click="choose('categories')">Categories <span class="admin__count">{{ $categories->count() }}</span></button>
        <button type="button" class="admin__tab" x-bind:class="tab === 'projects' ? 'is-on' : ''" x-on:click="choose('projects')">Projects <span class="admin__count">{{ $projects->count() }}</span></button>
        <button type="button" class="admin__tab" x-bind:class="tab === 'topics' ? 'is-on' : ''" x-on:click="choose('topics')">Topics <span class="admin__count">{{ $topics->count() }}</span></button>
        <button type="button" class="admin__tab" x-bind:class="tab === 'people' ? 'is-on' : ''" x-on:click="choose('people')">People <span class="admin__count">{{ $peopleCount }}</span></button>
        <button type="button" class="admin__tab" x-bind:class="tab === 'settings' ? 'is-on' : ''" x-on:click="choose('settings')">Settings</button>
    </div>

    <div class="admin__bar" x-bind:hidden="tab === 'people' || tab === 'settings'" @if (in_array($tab, ['people', 'settings'], true)) hidden @endif>
        <input class="admin__search" type="search" x-model="query" placeholder="Search by name">

        <form wire:submit="createStatus" class="admin__add" x-bind:hidden="tab !== 'statuses'" @if ($tab !== 'statuses') hidden @endif>
            <input type="text" wire:model="statusName" placeholder="Waiting" maxlength="40">
            <button type="submit">New status</button>
        </form>
        <form wire:submit="createTaskGroup" class="admin__add" x-bind:hidden="tab !== 'groups'" hidden>
            <input type="text" wire:model="groupName" placeholder="Backlog Tasks" maxlength="80">
            <button type="submit">New group</button>
        </form>
        <form wire:submit="createCategory" class="admin__add" x-bind:hidden="tab !== 'categories'" hidden>
            <input type="text" wire:model="categoryName" placeholder="New category">
            <button type="submit">New category</button>
        </form>
        <form wire:submit="createProject" class="admin__add" x-bind:hidden="tab !== 'projects'" hidden>
            <select wire:model="projectCategoryId">
                <option value="">No category</option>
                @foreach ($activeCategories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <input type="text" wire:model="projectName" placeholder="Project name">
            <button type="submit">New project</button>
        </form>
        <form wire:submit="createTopic" class="admin__add" x-bind:hidden="tab !== 'topics'" hidden>
            <select wire:model="topicCategoryId">
                <option value="">No category</option>
                @foreach ($activeCategories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <input type="text" wire:model="topicName" placeholder="Topic name">
            <button type="submit">New topic</button>
        </form>
    </div>
    @error('statusName') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('groupName') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('projectCategoryId') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('topicCategoryId') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('record') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

    <div class="admin__scroll" x-bind:hidden="tab !== 'statuses'" @if ($tab !== 'statuses') hidden @endif>
        <p class="admin__draghint">Drag the handle. The row follows the pointer and the others slide aside.</p>
        <table class="admin__table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Completes</th>
                    <th>Cancels</th>
                    <th>Active</th>
                    <th>Color</th>
                    <th></th>
                </tr>
            </thead>
            <tbody data-reorder-list data-reorder-kind="status" data-reorder-mode="custom">
                @foreach ($statuses as $status)
                    <tr
                        wire:key="status-{{ $status->value }}"
                        class="admin__row"
                        data-reorder-item
                        data-reorder-id="{{ $status->value }}"
                        x-bind:hidden="!matches({{ \Illuminate\Support\Js::from($status->label) }})"
                    >
                        <td>
                            <div class="admin__status">
                                <button
                                    type="button"
                                    class="admin__grip"
                                    aria-label="Drag {{ $status->label }}"
                                    title="Drag to reorder"
                                    x-on:pointerdown.stop="window.reorderStart($event, (before) => $wire.moveStatus('{{ $status->value }}', before))"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 16" fill="currentColor" aria-hidden="true"><circle cx="2" cy="2" r="1.2"/><circle cx="8" cy="2" r="1.2"/><circle cx="2" cy="8" r="1.2"/><circle cx="8" cy="8" r="1.2"/><circle cx="2" cy="14" r="1.2"/><circle cx="8" cy="14" r="1.2"/></svg>
                                </button>
                                <input class="admin__label" value="{{ $status->label }}" data-status-value="{{ $status->value }}" data-status-label="{{ $status->label }}" style="color: {{ $status->color }}; background: {{ $status->background_color }}; font-weight: 700;" x-on:keydown.enter.prevent="$el.blur()" x-on:blur="commitStatus($event)">
                                @if ($savedKey === 'status:'.$status->value)
                                    <span class="admin__saved">Saved</span>
                                @endif
                            </div>
                        </td>
                        <td><button type="button" class="switch {{ $status->completes ? 'is-on' : '' }}" wire:click="toggleStatusFlag('{{ $status->value }}', 'completes')" role="switch" aria-checked="{{ $status->completes ? 'true' : 'false' }}" aria-label="Completes"></button></td>
                        <td><button type="button" class="switch {{ $status->cancels ? 'is-on' : '' }}" wire:click="toggleStatusFlag('{{ $status->value }}', 'cancels')" role="switch" aria-checked="{{ $status->cancels ? 'true' : 'false' }}" aria-label="Cancels"></button></td>
                        <td><button type="button" class="switch {{ $status->is_active ? 'is-on' : '' }}" wire:click="toggleStatusFlag('{{ $status->value }}', 'is_active')" role="switch" aria-checked="{{ $status->is_active ? 'true' : 'false' }}" aria-label="Active"></button></td>
                        <td>
                            <div class="admin__colors">
                                <input type="color" value="{{ strtolower($status->color) }}" title="Ink" x-on:change="$wire.paintStatus('{{ $status->value }}', 'color', $event.target.value)">
                                <input type="color" value="{{ strtolower($status->background_color) }}" title="Background" x-on:change="$wire.paintStatus('{{ $status->value }}', 'background_color', $event.target.value)">
                                <span class="admin__hint">ink / background</span>
                            </div>
                        </td>
                        <td>
                            @if ($statuses->count() > 1)
                                <button type="button" class="admin__danger" wire:click="deleteStatus('{{ $status->value }}')" wire:confirm="Delete this status? Tasks using it move to the next open status.">Delete</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr class="admin__end">
                    <td colspan="6"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="admin__scroll" x-bind:hidden="tab !== 'groups'" @if ($tab !== 'groups') hidden @endif>
        <p class="admin__draghint">Drag the handle. The row follows the pointer and the others slide aside.</p>
        <table class="admin__table">
            <thead>
                <tr>
                    <th>Task group</th>
                    <th>Tasks</th>
                    <th>Meeting</th>
                    <th>Stats</th>
                    <th>Color</th>
                    <th></th>
                </tr>
            </thead>
            <tbody data-reorder-list data-reorder-kind="group" data-reorder-mode="custom">
                @foreach ($taskGroups as $group)
                    <tr
                        wire:key="group-{{ $group->id }}"
                        class="admin__row"
                        data-reorder-item
                        data-reorder-id="{{ $group->id }}"
                        x-bind:hidden="!matches({{ \Illuminate\Support\Js::from($group->name) }})"
                    >
                        <td>
                            <div class="admin__status">
                                <button
                                    type="button"
                                    class="admin__grip"
                                    aria-label="Drag {{ $group->name }}"
                                    title="Drag to reorder"
                                    x-on:pointerdown.stop="window.reorderStart($event, (before) => $wire.moveTaskGroup({{ $group->id }}, before == null ? null : Number(before)))"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 16" fill="currentColor" aria-hidden="true"><circle cx="2" cy="2" r="1.2"/><circle cx="8" cy="2" r="1.2"/><circle cx="2" cy="8" r="1.2"/><circle cx="8" cy="8" r="1.2"/><circle cx="2" cy="14" r="1.2"/><circle cx="8" cy="14" r="1.2"/></svg>
                                </button>
                                <input class="admin__label admin__name" value="{{ $group->name }}" style="color: {{ $group->color ?: '#579bfc' }}; background: #f4f4f5;" x-on:keydown.enter.prevent="$el.blur()" x-on:blur="commitName($event, 'group', {{ $group->id }}, {{ \Illuminate\Support\Js::from($group->name) }})">
                                @if ($savedKey === 'group:'.$group->id)
                                    <span class="admin__saved">Saved</span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $group->tasks_count }}</td>
                        <td><button type="button" class="switch {{ $group->show_in_meeting ? 'is-on' : '' }}" wire:click="toggleTaskGroupMeeting({{ $group->id }})" role="switch" aria-checked="{{ $group->show_in_meeting ? 'true' : 'false' }}" aria-label="Show {{ $group->name }} in meetings" title="Include in meetings"></button></td>
                        <td><button type="button" class="switch {{ $group->show_in_stats ? 'is-on' : '' }}" wire:click="toggleTaskGroupStats({{ $group->id }})" role="switch" aria-checked="{{ $group->show_in_stats ? 'true' : 'false' }}" aria-label="Show {{ $group->name }} in stats" title="Include in stats"></button></td>
                        <td><input type="color" wire:key="group-color-{{ $group->id }}-{{ $group->color }}" value="{{ strtolower($group->color ?: '#579bfc') }}" x-on:change="$wire.paintRecord('group', {{ $group->id }}, $event.target.value)"></td>
                        <td>
                            @if ($taskGroups->count() > 1)
                                <button type="button" class="admin__danger" wire:click="deleteTaskGroup({{ $group->id }})" wire:confirm="Delete this task group? Its tasks move to the first remaining group.">Delete</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr class="admin__end">
                    <td colspan="6"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="admin__scroll" x-bind:hidden="tab !== 'categories'" @if ($tab !== 'categories') hidden @endif>
        <table class="admin__table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Color</th>
                    <th>Active</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}" x-bind:hidden="!matches({{ \Illuminate\Support\Js::from($category->name) }})">
                        <td>
                            <input class="admin__label admin__name" value="{{ $category->name }}" style="color: {{ $category->color ?: '#3f3f46' }}; background: #f4f4f5;" x-on:keydown.enter.prevent="$el.blur()" x-on:blur="commitName($event, 'category', {{ $category->id }}, {{ \Illuminate\Support\Js::from($category->name) }})">
                            @if ($savedKey === 'category:'.$category->id)
                                <span class="admin__saved">Saved</span>
                            @endif
                        </td>
                        <td><input type="color" wire:key="category-color-{{ $category->id }}-{{ $category->color }}" value="{{ strtolower($category->color ?: '#3f3f46') }}" x-on:change="$wire.paintRecord('category', {{ $category->id }}, $event.target.value)"></td>
                        <td><button type="button" class="switch {{ $category->is_active ? 'is-on' : '' }}" wire:click="toggleCategory({{ $category->id }})" role="switch" aria-checked="{{ $category->is_active ? 'true' : 'false' }}" aria-label="Active"></button></td>
                        <td><a href="{{ route('categories.history', $category) }}" wire:navigate class="task-row__link">History</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin__scroll" x-bind:hidden="tab !== 'projects'" @if ($tab !== 'projects') hidden @endif>
        <table class="admin__table">
            <thead>
                <tr>
                    <th>Project</th>
                    <th>Category</th>
                    <th>Color</th>
                    <th>Active</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr wire:key="project-{{ $project->id }}" x-bind:hidden="!matches({{ \Illuminate\Support\Js::from($project->name) }})">
                        <td>
                            <input class="admin__label admin__name" value="{{ $project->name }}" style="color: {{ $project->color ?: '#3f3f46' }}; background: #f4f4f5;" x-on:keydown.enter.prevent="$el.blur()" x-on:blur="commitName($event, 'project', {{ $project->id }}, {{ \Illuminate\Support\Js::from($project->name) }})">
                            @if ($savedKey === 'project:'.$project->id)
                                <span class="admin__saved">Saved</span>
                            @endif
                        </td>
                        <td>
                            <select class="admin__sort" style="width: 11rem;" x-on:change="$wire.moveRecord('project', {{ $project->id }}, $event.target.value)">
                                <option value="" @selected($project->category_id === null)>No category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($project->category_id === $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="color" wire:key="project-color-{{ $project->id }}-{{ $project->color }}" value="{{ strtolower($project->color ?: '#3f3f46') }}" x-on:change="$wire.paintRecord('project', {{ $project->id }}, $event.target.value)"></td>
                        <td><button type="button" class="switch {{ $project->is_active ? 'is-on' : '' }}" wire:click="toggleProject({{ $project->id }})" role="switch" aria-checked="{{ $project->is_active ? 'true' : 'false' }}" aria-label="Active"></button></td>
                        <td><a href="{{ route('projects.history', $project) }}" wire:navigate class="task-row__link">History</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No projects yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin__scroll" x-bind:hidden="tab !== 'topics'" @if ($tab !== 'topics') hidden @endif>
        <table class="admin__table">
            <thead>
                <tr>
                    <th>Topic</th>
                    <th>Category</th>
                    <th>Color</th>
                    <th>Active</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($topics as $topic)
                    <tr wire:key="topic-{{ $topic->id }}" x-bind:hidden="!matches({{ \Illuminate\Support\Js::from($topic->name) }})">
                        <td>
                            <input class="admin__label admin__name" value="{{ $topic->name }}" style="color: {{ $topic->color ?: '#3f3f46' }}; background: #f4f4f5;" x-on:keydown.enter.prevent="$el.blur()" x-on:blur="commitName($event, 'topic', {{ $topic->id }}, {{ \Illuminate\Support\Js::from($topic->name) }})">
                            @if ($savedKey === 'topic:'.$topic->id)
                                <span class="admin__saved">Saved</span>
                            @endif
                        </td>
                        <td>
                            <select class="admin__sort" style="width: 11rem;" x-on:change="$wire.moveRecord('topic', {{ $topic->id }}, $event.target.value)">
                                <option value="" @selected($topic->category_id === null)>No category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($topic->category_id === $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="color" wire:key="topic-color-{{ $topic->id }}-{{ $topic->color }}" value="{{ strtolower($topic->color ?: '#3f3f46') }}" x-on:change="$wire.paintRecord('topic', {{ $topic->id }}, $event.target.value)"></td>
                        <td><button type="button" class="switch {{ $topic->is_active ? 'is-on' : '' }}" wire:click="toggleTopic({{ $topic->id }})" role="switch" aria-checked="{{ $topic->is_active ? 'true' : 'false' }}" aria-label="Active"></button></td>
                        <td><a href="{{ route('topics.history', $topic) }}" wire:navigate class="task-row__link">History</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No topics yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div x-bind:hidden="tab !== 'people'" @if ($tab !== 'people') hidden @endif>
        <livewire:people-directory :embedded="true" />
    </div>

    <div class="admin__scroll" x-bind:hidden="tab !== 'settings'" @if ($tab !== 'settings') hidden @endif>
        <div class="prefs">
            <section class="prefs__group">
                <h2 class="prefs__label">Tasks</h2>
                <div class="prefs__card">
                    <div class="prefs__row">
                        <div>
                            <p class="prefs__name">Default timeframe</p>
                            <p class="prefs__hint">The Tasks page opens on this range. A choice made there stays for the current session.</p>
                        </div>
                        <select class="prefs__select" wire:model.live="tasksTimeframe" aria-label="Default timeframe">
                            @foreach (\App\Support\TaskWindow::OPTIONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="prefs__row">
                        <div>
                            <p class="prefs__name">Table view</p>
                            <p class="prefs__hint">Tasks and Meeting show project, category, and topic in one column, or in separate columns.</p>
                        </div>
                        <select class="prefs__select" wire:model.live="contextView" aria-label="Table view">
                            @foreach (\App\Support\ContextView::OPTIONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>
            <section class="prefs__group">
                <h2 class="prefs__label">New records</h2>
                <div class="prefs__card">
                    <label class="prefs__row">
                        <span>
                            <span class="prefs__name">Default project color</span>
                            <span class="prefs__hint">Used when a project is created. A color set on a project later changes only that record.</span>
                        </span>
                        <span class="prefs__colorwrap">
                            <input class="prefs__color" type="color" value="{{ $projectColor }}" x-on:change="$wire.saveProjectColor($event.target.value)" aria-label="Default project color">
                            <span class="prefs__hex">{{ strtoupper($projectColor) }}</span>
                        </span>
                    </label>
                    <label class="prefs__row">
                        <span>
                            <span class="prefs__name">Default topic color</span>
                            <span class="prefs__hint">Used when a topic is created. A color set on a topic later changes only that record.</span>
                        </span>
                        <span class="prefs__colorwrap">
                            <input class="prefs__color" type="color" value="{{ $topicColor }}" x-on:change="$wire.saveTopicColor($event.target.value)" aria-label="Default topic color">
                            <span class="prefs__hex">{{ strtoupper($topicColor) }}</span>
                        </span>
                    </label>
                </div>
            </section>
        </div>
    </div>
</div>
