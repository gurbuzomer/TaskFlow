<div class="pane">
    @unless ($embedded)
        <flux:heading size="xl">People</flux:heading>
    @endunless

    <div class="prefs__card pane__toolbar">
        <input
            class="field field--search"
            type="search"
            wire:model.live.debounce.200ms="query"
            placeholder="Search people"
        >
        <form wire:submit="createPerson" class="admin__add">
            <input class="field" type="text" wire:model="name" placeholder="Ali or ayse.yilmaz" aria-label="New person">
            <button class="admin__primary" type="submit">Add</button>
        </form>
    </div>
    @error('name') <p class="admin__error">{{ $message }}</p> @enderror

    <div class="prefs__card">
        <p class="pane__note">A name, or name.surname. Typing @ in a task or report suggests people from here.</p>
        <div class="admin__scroll">
            <table class="admin__table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Handle</th>
                        <th class="is-mid">Active</th>
                        <th class="is-end"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($people as $person)
                        <tr wire:key="person-{{ $person->id }}">
                            <td>
                                <a href="{{ route('people.show', $person) }}" wire:navigate class="admin__title">{{ $person->readable() }}</a>
                            </td>
                            <td><span class="prefs__hex">{{ '@'.$person->name }}</span></td>
                            <td class="is-mid"><button type="button" class="switch {{ $person->is_active ? 'is-on' : '' }}" wire:click="togglePerson({{ $person->id }})" role="switch" aria-checked="{{ $person->is_active ? 'true' : 'false' }}" aria-label="Active"></button></td>
                            <td class="is-end">
                                <button type="button" class="admin__danger" wire:click="deletePerson({{ $person->id }})" wire:confirm="Delete this person? Linked tasks keep the @ text.">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="admin__empty" colspan="4">{{ trim($query) === '' ? 'No people yet.' : 'No matching people.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
