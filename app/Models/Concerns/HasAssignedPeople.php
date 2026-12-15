<?php

namespace App\Models\Concerns;

use App\Models\Person;
use App\Support\PersonName;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

trait HasAssignedPeople
{
    public function people(): BelongsToMany
    {
        $owner = $this->getTable() === 'activities' ? 'activity' : 'task';
        $table = $owner === 'activity' ? 'activity_person' : 'person_task';

        return $this->belongsToMany(Person::class, $table, $owner.'_id', 'person_id')
            ->orderBy('people.name_key');
    }

    /**
     * Link people found as @mentions (or bare names) in the given text fields.
     */
    public function syncPeopleFromText(string ...$texts): void
    {
        $parts = [];

        foreach ($texts as $text) {
            $parts[] = $text;
            $plain = RichText::plain($text);

            if ($plain !== '') {
                $parts[] = $plain;
            }
        }

        $blob = implode("\n", $parts);

        $ids = Person::query()
            ->get(['id', 'name'])
            ->filter(fn (Person $person) => PersonName::appearsIn($blob, $person->name))
            ->map(fn (Person $person) => (int) $person->id)
            ->values()
            ->all();

        $this->people()->sync($ids);
        $this->unsetRelation('people');
    }

    /**
     * @return Collection<int, Person>
     */
    public function linkedPeople(): Collection
    {
        if ($this->relationLoaded('people')) {
            return $this->people;
        }

        return $this->people()->get();
    }
}
