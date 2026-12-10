<div class="flex flex-wrap items-end gap-3">
    <label class="grid gap-1 text-sm">
        <span class="text-zinc-500">Period</span>
        <select wire:model.live="preset" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-900">
            <option value="today">Today</option>
            <option value="week">This week</option>
            <option value="month">This month</option>
            <option value="last7">Last 7 days</option>
            <option value="custom">Custom range</option>
        </select>
    </label>
    @if ($preset === 'custom')
        <flux:input wire:model.live="fromDate" type="date" label="From" />
        <flux:input wire:model.live="toDate" type="date" label="To" />
    @else
        <p class="pb-2 text-sm text-zinc-500">{{ $from->isoFormat('D MMM YYYY') }} – {{ $to->isoFormat('D MMM YYYY') }}</p>
    @endif
</div>
