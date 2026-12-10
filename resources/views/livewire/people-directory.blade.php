<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            @unless ($embedded)
                <flux:heading size="xl">People</flux:heading>
            @endunless
            <flux:text class="mt-1">A name, or name.surname. Typing @ in a task or report suggests people from here.</flux:text>
        </div>
        <input
            type="search"
            wire:model.live.debounce.200ms="query"
            placeholder="Search people"
            class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
    </div>

    <form wire:submit="createPerson" class="flex flex-wrap items-end gap-3">
        <div class="min-w-64 flex-1">
            <flux:input wire:model="name" label="New person" placeholder="Ali or ayse.yilmaz" />
        </div>
        <flux:button type="submit" variant="primary">Add</flux:button>
    </form>
    @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

    <section class="task-group" style="--group-color: #a25ddc; --ts-cols: minmax(180px, 1.5fr) minmax(160px, 1fr) 5.5rem;" aria-label="People">
        <h2 class="task-group__title">Directory</h2>
        <div class="task-group__head" role="row">
            <span class="is-name" role="columnheader">Name</span>
            <span role="columnheader">Handle</span>
            <span role="columnheader">Actions</span>
        </div>
        <div class="task-group__body">
            @forelse ($people as $person)
                <div class="task-row" role="row">
                    <div class="task-row__cell task-row__name" role="cell">
                        <a href="{{ route('people.show', $person) }}" wire:navigate class="task-row__title">{{ $person->readable() }}</a>
                    </div>
                    <div class="task-row__cell" role="cell">{{ '@'.$person->name }}</div>
                    <div class="task-row__cell" role="cell">
                        <button type="button" wire:click="deletePerson({{ $person->id }})" wire:confirm="Delete this person?" class="task-row__link">Delete</button>
                    </div>
                </div>
            @empty
                <div class="task-row task-row--empty" role="row">
                    <div class="task-row__cell task-row__name" role="cell">
                        {{ trim($query) === '' ? 'No people yet.' : 'No matching people.' }}
                    </div>
                </div>
            @endforelse
        </div>
    </section>
</div>
