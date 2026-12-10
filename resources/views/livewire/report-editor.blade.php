<div>
@if ($show)
    <div
        class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/60 p-4 sm:items-center"
        wire:click.self="close"
        wire:keydown.escape.window="close"
    >
        <form wire:submit="save" class="w-full max-w-2xl space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-zinc-900" style="max-height: 90vh; overflow-y: auto;">
            <flux:heading size="lg">Edit report</flux:heading>

            <x-mention-box :people="$mentionPeople" :contexts="$mentionContexts" :bind-context="true">
                <flux:input wire:model="body" label="Entry" placeholder="Use @ for a person, # for a project, topic, or category" />
            </x-mention-box>
            @error('mention') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @error('body') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <div wire:key="report-details-{{ $reportId }}">
                <x-rich-note :value="$note" label="Details" />
            </div>
            @error('note') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            <div>
                <flux:input wire:model.live.debounce.200ms="contextQuery" label="Context" placeholder="Search a category, project, or topic" />
                <p class="mt-1 text-xs text-zinc-500">A project or topic can stand alone, or sit with any category. A # in the entry fills this when it is empty.</p>
                @include('partials.context-chips', ['chips' => $this->selectionChips()])
                @error('context') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @if (trim($contextQuery) !== '')
                    <div class="mt-2 max-h-40 space-y-1 overflow-auto">
                        @foreach ($this->matches as $match)
                            <button type="button" wire:click="chooseContext('{{ $match['key'] }}')" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                <span>{{ $match['label'] }}</span>
                                <span class="text-xs text-zinc-500">{{ $match['type_label'] }}{{ $match['hint'] ? ' · '.$match['hint'] : '' }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="when-grid">
                <flux:input wire:model="occurredDate" type="date" label="Date" />
                <flux:input wire:model="occurredTime" type="time" label="Time" />
            </div>
            @error('occurredDate') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @error('occurredTime') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            <div>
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

            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="close">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </div>
@endif
</div>
