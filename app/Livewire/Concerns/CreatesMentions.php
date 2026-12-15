<?php

namespace App\Livewire\Concerns;

use App\Models\Person;
use App\Models\Project;
use App\Models\Topic;
use App\Services\ContextCatalog;
use App\Support\PersonName;
use Illuminate\Validation\ValidationException;

trait CreatesMentions
{
    /**
     * @return array{name: string, label: string, hint: string, key: ?string}
     */
    public function createMention(string $kind, string $name): array
    {
        $name = trim($name);

        if ($kind === 'person') {
            if (! PersonName::isValid($name)) {
                throw ValidationException::withMessages([
                    'mention' => 'Use a name or name.surname. Example: Ali or ayse.yilmaz',
                ]);
            }

            $person = Person::query()->firstOrCreate(
                ['name_key' => PersonName::key($name)],
                ['name' => $name, 'is_active' => true],
            );

            $this->skipRender();

            return [
                'name' => $person->name,
                'label' => $person->readable(),
                'hint' => 'Person',
                'key' => null,
            ];
        }

        if (! in_array($kind, ['project', 'topic'], true)) {
            throw ValidationException::withMessages([
                'mention' => 'That cannot be created from the entry.',
            ]);
        }

        if ($name === '' || mb_strlen($name) > 255) {
            throw ValidationException::withMessages([
                'mention' => 'A name is required.',
            ]);
        }

        $this->skipRender();

        $key = $this->existingMentionKey($kind, $name) ?? app(ContextCatalog::class)->create($kind, $name);

        return [
            'name' => $name,
            'label' => $name,
            'hint' => $kind === 'project' ? 'Project' : 'Topic',
            'key' => $key,
        ];
    }

    private function existingMentionKey(string $kind, string $name): ?string
    {
        $record = $kind === 'project'
            ? Project::query()->whereNull('category_id')->where('name', $name)->where('is_active', true)->first()
            : Topic::query()->whereNull('category_id')->where('name', $name)->where('is_active', true)->first();

        return $record ? $kind.':'.$record->id : null;
    }
};
