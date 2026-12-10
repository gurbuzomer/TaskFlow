<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky stashable class="border-r border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('flow') }}" class="mr-5 flex items-center space-x-2" wire:navigate>
                <x-app-logo class="size-8" href="#"></x-app-logo>
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group class="grid">
                    <flux:navlist.item icon="home" :href="route('flow')" :current="request()->routeIs('flow')" wire:navigate>Tasks</flux:navlist.item>
                    <flux:navlist.item icon="queue-list" :href="route('activities')" :current="request()->routeIs('activities')" wire:navigate>Logs</flux:navlist.item>
                </flux:navlist.group>
                <flux:navlist.group class="mt-3 grid border-t border-zinc-200 pt-3 dark:border-zinc-700">
                    <flux:navlist.item icon="chart-bar" :href="route('stats')" :current="request()->routeIs('stats')" wire:navigate>Stats</flux:navlist.item>
                    <flux:navlist.item icon="presentation-chart-line" :href="route('meeting')" :current="request()->routeIs('meeting')" wire:navigate>Meeting</flux:navlist.item>
                </flux:navlist.group>
                <flux:navlist.group class="mt-3 grid border-t border-zinc-200 pt-3 dark:border-zinc-700">
                    <flux:navlist.item icon="folder" :href="route('taxonomy')" :current="request()->routeIs('taxonomy') || request()->routeIs('people*')" wire:navigate>Manage</flux:navlist.item>
                </flux:navlist.group>
            </flux:navlist>

            <flux:spacer />

            <!-- Desktop User Menu -->
            <flux:dropdown position="bottom" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevrons-up-down"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Settings</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Log out
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="{{ route('settings.profile') }}" icon="cog" wire:navigate>Settings</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            Log out
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        <livewire:task-editor />
        <livewire:report-editor />

        <script>
            document.addEventListener('alpine:init', () => {
                if (window.__mentionBoxReady) {
                    return;
                }

                window.__mentionBoxReady = true;

                window.mentionCatalog = (kind) => {
                    const node = document.querySelector('[data-mention-catalog]');

                    if (! node) {
                        return [];
                    }

                    const raw = kind === 'people'
                        ? node.getAttribute('data-mention-people')
                        : node.getAttribute('data-mention-contexts');

                    try {
                        const parsed = JSON.parse(raw || '[]');

                        return Array.isArray(parsed) ? parsed : [];
                    } catch (error) {
                        return [];
                    }
                };

                Alpine.data('mentionBox', (people, contexts, bindContext = false) => ({
                    people: Array.isArray(people) ? people : [],
                    contexts: Array.isArray(contexts) ? contexts : [],
                    bindContext: !!bindContext,
                    open: false,
                    items: [],
                    active: 0,
                    start: 0,
                    mark: '@',
                    field: null,
                    creating: false,
                    init() {
                        this.follow = () => this.place();
                        this.$watch('open', (value) => {
                            if (value) {
                                window.addEventListener('scroll', this.follow, true);
                                window.addEventListener('resize', this.follow);
                                this.$nextTick(() => this.place());
                            } else {
                                window.removeEventListener('scroll', this.follow, true);
                                window.removeEventListener('resize', this.follow);
                            }
                        });
                    },
                    destroy() {
                        window.removeEventListener('scroll', this.follow, true);
                        window.removeEventListener('resize', this.follow);
                    },
                    place() {
                        const menu = this.$refs.menu;
                        const field = this.field;

                        if (! menu || ! field) {
                            return;
                        }

                        const rect = field.getBoundingClientRect();
                        const width = Math.min(Math.max(rect.width, 260), window.innerWidth - 16);
                        let left = rect.left;

                        if (left + width > window.innerWidth - 8) {
                            left = window.innerWidth - width - 8;
                        }

                        menu.style.left = Math.max(8, left) + 'px';
                        menu.style.width = width + 'px';

                        if (window.innerHeight - rect.bottom < 160 && rect.top > window.innerHeight - rect.bottom) {
                            menu.style.top = 'auto';
                            menu.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
                        } else {
                            menu.style.bottom = 'auto';
                            menu.style.top = (rect.bottom + 4) + 'px';
                        }
                    },
                    acceptMention(mark, name) {
                        const token = mark + String(name || '').trim();

                        if (token.length <= mark.length) {
                            return;
                        }

                        const folded = token.toLocaleLowerCase('tr-TR');
                        const list = window.__acceptedMentions = window.__acceptedMentions || [];

                        if (! list.some((item) => String(item).toLocaleLowerCase('tr-TR') === folded)) {
                            list.push(token);
                        }
                    },
                    revokeMention(mark, name) {
                        const folded = (mark + String(name || '').trim()).toLocaleLowerCase('tr-TR');
                        window.__acceptedMentions = (window.__acceptedMentions || []).filter((item) => {
                            return String(item).toLocaleLowerCase('tr-TR') !== folded;
                        });
                    },
                    mentionAccepted(mark, raw) {
                        const haystack = mark + String(raw || '');
                        const lower = haystack.toLocaleLowerCase('tr-TR');
                        let best = '';

                        (window.__acceptedMentions || []).forEach((token) => {
                            const text = String(token);
                            const folded = text.toLocaleLowerCase('tr-TR');

                            if (lower.startsWith(folded) && text.length > best.length) {
                                best = text;
                            }
                        });

                        if (best === '') {
                            return false;
                        }

                        const rest = haystack.slice(best.length);

                        return rest === '' || /^\s/u.test(rest);
                    },
                    hashQueryFinished(raw, source) {
                        const lower = String(raw || '').toLocaleLowerCase('tr-TR');
                        let longest = '';

                        source.forEach((item) => {
                            const name = String(item.name || '').toLocaleLowerCase('tr-TR');

                            if (name === '' || ! lower.startsWith(name)) {
                                return;
                            }

                            const rest = lower.slice(name.length);

                            if (rest !== '' && ! /^\s/u.test(rest)) {
                                return;
                            }

                            if (name.length > longest.length) {
                                longest = name;
                            }
                        });

                        if (longest === '' || ! /^\s/u.test(lower.slice(longest.length))) {
                            return false;
                        }

                        const partial = lower.replace(/\s+$/u, '');

                        return ! source.some((item) => {
                            const name = String(item.name || '').toLocaleLowerCase('tr-TR');

                            return name.length > longest.length && name.startsWith(partial);
                        });
                    },
                    scan(event) {
                        const el = event.target;

                        if (! el || (el.tagName !== 'INPUT' && el.tagName !== 'TEXTAREA')) {
                            return;
                        }

                        this.field = el;
                        const before = el.value.slice(0, el.selectionStart ?? el.value.length);
                        const at = before.match(/(^|[\s([{])@([^\s@#]*)$/u);
                        const hash = before.match(/(^|[\s([{])#([^@#\n]*)$/u);
                        const atAt = at ? before.lastIndexOf('@') : -1;
                        const hashAt = hash ? before.lastIndexOf('#') : -1;
                        const useHash = hashAt > atAt;
                        const match = useHash ? hash : at;

                        if (! match) {
                            this.open = false;
                            return;
                        }

                        this.mark = useHash ? '#' : '@';
                        const source = useHash ? this.contexts : this.people;
                        const raw = match[2];
                        const typed = raw.trim();
                        const query = typed.toLocaleLowerCase('tr-TR');
                        this.start = before.length - raw.length - 1;

                        if (useHash && (this.mentionAccepted(this.mark, raw) || this.hashQueryFinished(raw, source))) {
                            this.items = [];
                            this.open = false;
                            return;
                        }
                        const exact = query !== '' && source.some((person) => {
                            return String(person.name).toLocaleLowerCase('tr-TR') === query
                                || String(person.label || '').toLocaleLowerCase('tr-TR') === query;
                        });
                        this.items = source.filter((person) => {
                            const name = String(person.name).toLocaleLowerCase('tr-TR');
                            const label = String(person.label || '').toLocaleLowerCase('tr-TR');

                            return query === '' || name.startsWith(query) || label.startsWith(query);
                        }).slice(0, 8);
                        if (query !== '' && ! exact) {
                            if (useHash) {
                                this.items.push(
                                    { create: 'project', name: typed, label: 'Create project', hint: '#' + typed },
                                    { create: 'topic', name: typed, label: 'Create topic', hint: '#' + typed },
                                );
                            } else if (/^\p{L}+(?:['’\-]\p{L}+)*(?:\.\p{L}+(?:['’\-]\p{L}+)*)?$/u.test(raw)) {
                                this.items.push({ create: 'person', name: raw, label: 'Create person', hint: '@' + raw });
                            }
                        }
                        this.active = 0;
                        this.open = this.items.length > 0;
                    },
                    onKey(event) {
                        if (! this.open || this.items.length === 0) {
                            return;
                        }

                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            event.stopPropagation();
                            this.active = (this.active + 1) % this.items.length;
                        } else if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            event.stopPropagation();
                            this.active = (this.active - 1 + this.items.length) % this.items.length;
                        } else if (event.key === 'Escape') {
                            event.preventDefault();
                            event.stopPropagation();
                            this.open = false;
                        } else if (event.key === 'Enter' || event.key === 'Tab') {
                            event.preventDefault();
                            event.stopPropagation();
                            this.pick(this.items[this.active]);
                        }
                    },
                    async pick(person) {
                        const el = this.field;
                        const mark = this.mark;
                        const start = this.start;
                        const bindContext = this.bindContext;

                        if (! el || ! person || this.creating) {
                            return;
                        }

                        const pos = el.selectionStart ?? el.value.length;
                        this.acceptMention(mark, person.name);
                        this.items = [];
                        this.open = false;

                        if (person.create) {
                            this.creating = true;
                            try {
                                const created = await this.$wire.createMention(person.create, person.name);
                                if (person.create === 'person') {
                                    this.people.push(created);
                                } else {
                                    this.contexts.push(created);
                                }
                                person = created;
                                this.acceptMention(mark, person.name);
                            } catch (error) {
                                this.revokeMention(mark, person.name);
                                this.creating = false;
                                return;
                            }
                            this.creating = false;
                        }

                        const field = (el.id && document.getElementById(el.id)) || el;
                        const insert = mark + person.name + ' ';
                        const suffix = field.value.slice(pos);
                        field.value = field.value.slice(0, start) + insert + suffix;
                        const caret = start + insert.length + suffix.length;
                        field.setSelectionRange(caret, caret);
                        field.dispatchEvent(new Event('input', { bubbles: true }));
                        this.open = false;
                        field.focus();

                        if (bindContext && mark === '#' && person.key) {
                            this.$wire.fillContextFromMention(person.key);
                        }
                    },
                }));

                Alpine.data('richNote', () => ({
                    inTable: false,
                    init() {
                        this.$refs.editor.innerHTML = this.$el.dataset.initial || '';
                        document.execCommand('defaultParagraphSeparator', false, 'p');
                        this.onSelect = () => this.syncTable();
                        document.addEventListener('selectionchange', this.onSelect);
                        this.mark();
                    },
                    destroy() {
                        document.removeEventListener('selectionchange', this.onSelect);
                    },
                    command(name, value = null) {
                        this.$refs.editor.focus();
                        document.execCommand(name, false, value);
                        this.publish();
                    },
                    list(ordered) {
                        const editor = this.$refs.editor;
                        const tag = ordered ? 'ol' : 'ul';
                        editor.focus();
                        const selection = window.getSelection();
                        if (! selection.rangeCount || ! editor.contains(selection.anchorNode)) {
                            const range = document.createRange();
                            range.selectNodeContents(editor);
                            range.collapse(false);
                            selection.removeAllRanges();
                            selection.addRange(range);
                        }
                        document.execCommand(ordered ? 'insertOrderedList' : 'insertUnorderedList', false, null);
                        const node = selection.anchorNode;
                        const element = node && (node.nodeType === 1 ? node : node.parentElement);
                        if (! element || ! element.closest(tag)) {
                            document.execCommand('insertHTML', false, '<' + tag + '><li><br></li></' + tag + '>');
                        }
                        this.publish();
                    },
                    table() {
                        this.command('insertHTML', '<table><tbody><tr><th><br></th><th><br></th></tr><tr><td><br></td><td><br></td></tr></tbody></table>');
                        const tables = this.$refs.editor.querySelectorAll('table');
                        const cell = tables.length ? tables[tables.length - 1].querySelector('th, td') : null;
                        if (cell) {
                            this.placeCaret(cell);
                        }
                        this.syncTable();
                    },
                    link() {
                        const url = window.prompt('Link address');
                        if (! url) {
                            return;
                        }
                        this.command('createLink', url);
                    },
                    clear() {
                        const text = (this.$refs.editor.textContent || '').replace(/\u00a0/g, ' ').trim();
                        if (text !== '' && ! window.confirm('Clear the details?')) {
                            return;
                        }
                        this.$refs.editor.innerHTML = '';
                        this.inTable = false;
                        this.publish();
                        this.$refs.editor.focus();
                    },
                    currentCell() {
                        const selection = window.getSelection();
                        if (! selection || selection.rangeCount === 0) {
                            return null;
                        }
                        const node = selection.anchorNode;
                        if (! node || ! this.$refs.editor.contains(node)) {
                            return null;
                        }
                        const element = node.nodeType === 1 ? node : node.parentElement;
                        return element ? element.closest('td, th') : null;
                    },
                    placeCaret(cell) {
                        const range = document.createRange();
                        range.selectNodeContents(cell);
                        range.collapse(true);
                        const selection = window.getSelection();
                        selection.removeAllRanges();
                        selection.addRange(range);
                    },
                    addRow() {
                        const cell = this.currentCell();
                        if (! cell) {
                            return;
                        }
                        const row = cell.parentElement;
                        const next = row.cloneNode(true);
                        next.querySelectorAll('th, td').forEach((item) => {
                            item.innerHTML = '<br>';
                        });
                        row.after(next);
                        this.placeCaret(next.cells[Math.min(cell.cellIndex, next.cells.length - 1)]);
                        this.publish();
                    },
                    deleteRow() {
                        const cell = this.currentCell();
                        if (! cell) {
                            return;
                        }
                        const row = cell.parentElement;
                        const table = row.closest('table');
                        if (table.querySelectorAll('tr').length <= 1) {
                            table.remove();
                            this.inTable = false;
                        } else {
                            const sibling = row.nextElementSibling || row.previousElementSibling;
                            const index = cell.cellIndex;
                            row.remove();
                            const target = sibling.cells[Math.min(index, sibling.cells.length - 1)];
                            if (target) {
                                this.placeCaret(target);
                            }
                        }
                        this.publish();
                    },
                    addColumn() {
                        const cell = this.currentCell();
                        if (! cell) {
                            return;
                        }
                        const index = cell.cellIndex;
                        cell.closest('table').querySelectorAll('tr').forEach((row) => {
                            const reference = row.cells[index];
                            const fresh = document.createElement(reference && reference.tagName === 'TH' ? 'th' : 'td');
                            fresh.innerHTML = '<br>';
                            if (reference) {
                                reference.after(fresh);
                            } else {
                                row.appendChild(fresh);
                            }
                        });
                        if (cell.nextElementSibling) {
                            this.placeCaret(cell.nextElementSibling);
                        }
                        this.publish();
                    },
                    deleteColumn() {
                        const cell = this.currentCell();
                        if (! cell) {
                            return;
                        }
                        const index = cell.cellIndex;
                        const row = cell.parentElement;
                        const table = cell.closest('table');
                        if (row.cells.length <= 1) {
                            table.remove();
                            this.inTable = false;
                        } else {
                            const nextIndex = Math.max(0, Math.min(index, row.cells.length - 2));
                            table.querySelectorAll('tr').forEach((line) => {
                                if (line.cells[index]) {
                                    line.cells[index].remove();
                                }
                            });
                            if (row.cells[nextIndex]) {
                                this.placeCaret(row.cells[nextIndex]);
                            }
                        }
                        this.publish();
                    },
                    syncTable() {
                        if (! this.$refs.editor) {
                            return;
                        }
                        this.inTable = !! this.currentCell();
                    },
                    publish() {
                        this.mark();
                        this.$dispatch('rich-note', { html: this.$refs.editor.innerHTML });
                    },
                    mark() {
                        const empty = (this.$refs.editor.textContent || '').replace(/\u00a0/g, ' ').trim() === '';
                        this.$refs.editor.classList.toggle('is-empty', empty);
                    },
                }));
            });
        </script>
        @fluxScripts
    </body>
</html>
