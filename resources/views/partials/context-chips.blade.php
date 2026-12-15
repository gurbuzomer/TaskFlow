@if ($chips !== [])
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($chips as $chip)
            <div class="flex items-center gap-3 rounded-xl bg-zinc-100 px-3 py-2 text-sm dark:bg-zinc-800">
                <span>{{ $chip['label'] }}</span>
                <button type="button" wire:click="clearSelection('{{ $chip['type'] }}', {{ (int) ($chip['id'] ?? 0) }})" class="text-zinc-500">Remove</button>
            </div>
        @endforeach
    </div>
@endif
