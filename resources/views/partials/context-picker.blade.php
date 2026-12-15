@php
    $hint = $hint ?? 'Add as many categories, projects, and topics as you need. A project or topic can stand alone, or sit with any category.';
@endphp
<div>
    <flux:input wire:model.live.debounce.200ms="contextQuery" label="Context" placeholder="Search a category, project, or topic" />
    <p class="mt-1 text-xs text-zinc-500">{{ $hint }}</p>
    @include('partials.context-chips', ['chips' => $this->selectionChips()])
    @error('context') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @error('categoryIds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @error('projectIds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @error('topicIds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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
