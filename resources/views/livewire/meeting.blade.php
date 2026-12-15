<div class="flex w-full flex-col gap-6" x-data="{ copied: false }" x-on:copy-share-url.window="navigator.clipboard.writeText($event.detail.url).then(() => { copied = true })">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Meeting</flux:heading>
            <flux:text class="mt-1">The board matches Tasks, limited to this window. Movements and closed tasks use the same range. The share link needs no sign-in.</flux:text>
        </div>
        <div class="inline-flex rounded-full bg-zinc-100 p-1 dark:bg-zinc-800">
            <button type="button" wire:click="$set('window', 'last7')" @class(['rounded-full px-3 py-1.5 text-sm font-medium', 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-950 dark:text-white' => $window === 'last7', 'text-zinc-500' => $window !== 'last7'])>1 week</button>
            <button type="button" wire:click="$set('window', 'last14')" @class(['rounded-full px-3 py-1.5 text-sm font-medium', 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-950 dark:text-white' => $window === 'last14', 'text-zinc-500' => $window !== 'last14'])>2 weeks</button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($undoNotice !== '')
                <p class="text-sm text-zinc-600" x-data x-init="setTimeout(() => $wire.dismissUndo(), 10000)">
                    {{ $undoNotice }}
                    @if ($undoTaskIds !== [])
                        <button type="button" class="ml-2 font-semibold text-blue-600" wire:click="undoDeleteTask">Undo</button>
                    @endif
                </p>
            @endif
            <flux:button variant="primary" wire:click="share">{{ $shareUrl ? 'Copy link' : 'Share' }}</flux:button>
            @if ($shareUrl)
                <flux:button wire:click="regenerate">Refresh</flux:button>
                <flux:button wire:click="revoke">Close link</flux:button>
            @endif
        </div>
    </div>

    @if ($shareUrl)
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 text-sm dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-zinc-500" x-text="copied ? 'Link copied.' : 'Open share link'"></p>
            <p class="mt-1 break-all font-medium">{{ $shareUrl }}</p>
        </div>
    @endif

    @include('partials.meeting-report', ['report' => $report, 'actions' => true])
</div>
