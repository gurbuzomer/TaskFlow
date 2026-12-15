<?php

namespace App\Livewire;

use App\Models\Person;
use App\Support\PersonName;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('People')]
class PeopleDirectory extends Component
{
    public string $name = '';

    public string $query = '';

    public bool $embedded = false;

    public function createPerson(): void
    {
        $name = trim($this->name);

        if (! PersonName::isValid($name)) {
            throw ValidationException::withMessages([
                'name' => 'Use a name or name.surname. Example: Ali or ayse.yilmaz',
            ]);
        }

        $key = PersonName::key($name);

        if (Person::query()->where('name_key', $key)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'That person already exists.',
            ]);
        }

        Person::query()->create([
            'name' => $name,
            'name_key' => $key,
            'is_active' => true,
        ]);

        $this->reset('name');
    }

    public function togglePerson(int $id): void
    {
        $person = Person::query()->findOrFail($id);
        $person->update(['is_active' => ! $person->is_active]);
    }

    public function deletePerson(int $id): void
    {
        Person::query()->whereKey($id)->delete();
    }

    public function render()
    {
        $query = trim($this->query);
        $needle = PersonName::key($query);

        $people = Person::query()
            ->orderBy('name_key')
            ->get()
            ->when($needle !== '', function ($people) use ($needle) {
                return $people->filter(function (Person $person) use ($needle) {
                    return str_contains($person->name_key, $needle)
                        || str_contains(PersonName::key($person->readable()), $needle);
                })->values();
            });

        return view('livewire.people-directory', [
            'people' => $people,
        ]);
    }
}
