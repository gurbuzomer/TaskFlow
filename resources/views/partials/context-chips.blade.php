@foreach ($chips as $chip)
    <div class="mt-2 flex items-center justify-between rounded-xl bg-zinc-100 px-3 py-2 text-sm dark:bg-zinc-800">
        <span>{{ $chip['label'] }}</span>
        <button type="button" wire:click="clearSelection('{{ $chip['type'] }}')" class="text-zinc-500">Remove</button>
    </div>
@endforeach
