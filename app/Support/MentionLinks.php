<?php

namespace App\Support;

use App\Models\Person;
use App\Models\Project;
use App\Models\Topic;
use Illuminate\Support\HtmlString;

class MentionLinks
{
    /**
     * @return array{people: list<array{id: int, name: string, url: string}>, projects: list<array{id: int, name: string, url: string, active: bool}>, topics: list<array{id: int, name: string, url: string, active: bool}>}
     */
    public static function index(): array
    {
        return [
            'people' => Person::query()->orderBy('id')->get(['id', 'name'])->map(fn (Person $person) => [
                'id' => $person->id,
                'name' => $person->name,
                'url' => route('people.show', $person),
            ])->all(),
            'projects' => Project::query()->orderBy('id')->get(['id', 'name', 'is_active', 'color'])->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'url' => route('projects.history', $project),
                'active' => $project->is_active,
                'color' => (string) $project->color,
            ])->all(),
            'topics' => Topic::query()->orderBy('id')->get(['id', 'name', 'is_active', 'color'])->map(fn (Topic $topic) => [
                'id' => $topic->id,
                'name' => $topic->name,
                'url' => route('topics.history', $topic),
                'active' => $topic->is_active,
                'color' => (string) $topic->color,
            ])->all(),
        ];
    }

    /**
     * @param  array{people: list<array{id: int, name: string, url: string}>, projects: list<array{id: int, name: string, url: string, active: bool}>, topics: list<array{id: int, name: string, url: string, active: bool}>}  $index
     */
    public static function format(string $text, array $index, int|array|null $projectId = null, int|array|null $topicId = null): HtmlString
    {
        return new HtmlString(self::link(
            $text,
            $index['people'],
            $index['projects'],
            $index['topics'],
            $projectId,
            $topicId,
        ));
    }

    /**
     * @param  list<array{id: int, name: string, url: string}>  $people
     * @param  list<array{id: int, name: string, url: string, active: bool}>  $projects
     * @param  list<array{id: int, name: string, url: string, active: bool}>  $topics
     */
    public static function link(string $text, array $people, array $projects, array $topics, int|array|null $projectId = null, int|array|null $topicId = null): string
    {
        if ($text === '') {
            return '';
        }

        $peopleByKey = [];
        foreach ($people as $person) {
            $peopleByKey[PersonName::key($person['name'])] = $person['url'];
        }

        $projectsByName = self::group($projects);
        $topicsByName = self::group($topics);
        $hits = [];
        self::collect($text, '@', self::alternation($people), true, $hits);
        self::collect($text, '#', self::alternation([...$projects, ...$topics]), false, $hits);

        if ($hits === []) {
            return e($text);
        }

        usort($hits, fn (array $a, array $b) => $a['start'] <=> $b['start'] ?: $b['length'] <=> $a['length']);

        $html = '';
        $cursor = 0;

        foreach ($hits as $hit) {
            if ($hit['start'] < $cursor) {
                continue;
            }

            $color = null;

            if ($hit['mark'] === '@') {
                $url = $peopleByKey[PersonName::key($hit['name'])] ?? null;
            } else {
                $chosen = self::contextChoice($hit['name'], $projectsByName, $topicsByName, $projectId, $topicId);
                $url = $chosen['url'] ?? null;
                $color = $chosen === null ? null : TagColor::pair($chosen['color'] ?? null, $hit['name'])[0];
            }

            $html .= e(substr($text, $cursor, $hit['start'] - $cursor));
            $html .= $url === null
                ? e($hit['visible'])
                : '<a href="'.e($url).'" wire:navigate class="task-row__mention"'.($color === null ? '' : ' style="color: '.e($color).'"').'>'.e($hit['visible']).'</a>';
            $cursor = $hit['start'] + $hit['length'];
        }

        return $html.e(substr($text, $cursor));
    }

    /**
     * @param  list<array{name: string}>  $items
     */
    private static function alternation(array $items): string
    {
        $names = [];

        foreach ($items as $item) {
            $key = PersonName::key($item['name']);

            if ($key === '' || isset($names[$key]) && mb_strlen($names[$key]) >= mb_strlen($item['name'])) {
                continue;
            }

            $names[$key] = $item['name'];
        }

        $list = array_values($names);
        usort($list, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        return implode('|', array_map(fn (string $name) => preg_quote($name, '/'), $list));
    }

    /**
     * @param  list<array{id: int, name: string, url: string, active: bool}>  $items
     * @return array<string, list<array{id: int, name: string, url: string, active: bool}>>
     */
    private static function group(array $items): array
    {
        $grouped = [];

        foreach ($items as $item) {
            $grouped[PersonName::key($item['name'])][] = $item;
        }

        return $grouped;
    }

    /**
     * @param  array<string, list<array{id: int, url: string, active: bool, color?: string}>>  $projects
     * @param  array<string, list<array{id: int, url: string, active: bool, color?: string}>>  $topics
     * @return array{id: int, url: string, active: bool, color?: string}|null
     */
    private static function contextChoice(string $name, array $projects, array $topics, int|array|null $projectId, int|array|null $topicId): ?array
    {
        $key = PersonName::key($name);

        return self::exact($projects[$key] ?? [], $projectId)
            ?? self::exact($topics[$key] ?? [], $topicId)
            ?? self::preferred($projects[$key] ?? [])
            ?? self::preferred($topics[$key] ?? []);
    }

    /**
     * @param  list<array{id: int, url: string, active: bool, color?: string}>  $items
     * @return array{id: int, url: string, active: bool, color?: string}|null
     */
    private static function exact(array $items, int|array|null $id): ?array
    {
        $ids = array_map('intval', is_array($id) ? $id : ($id === null ? [] : [$id]));

        if ($ids === []) {
            return null;
        }

        foreach ($items as $item) {
            if (in_array((int) $item['id'], $ids, true)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param  list<array{id: int, url: string, active: bool, color?: string}>  $items
     * @return array{id: int, url: string, active: bool, color?: string}|null
     */
    private static function preferred(array $items): ?array
    {
        foreach ($items as $item) {
            if ($item['active']) {
                return $item;
            }
        }

        return $items[0] ?? null;
    }

    /**
     * @param  list<array{start: int, length: int, mark: string, name: string, visible: string}>  $hits
     */
    private static function collect(string $text, string $mark, string $alternation, bool $strict, array &$hits): void
    {
        if ($alternation === '') {
            return;
        }

        $edge = $strict ? '[\p{L}\p{N}_.\-]' : '[\p{L}\p{N}_]';
        $pattern = '/(?<!'.$edge.')'.preg_quote($mark, '/').'('.$alternation.')(?!'.$edge.')/iu';

        if (! preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            return;
        }

        foreach ($matches[0] as $index => $full) {
            $hits[] = [
                'start' => $full[1],
                'length' => strlen($full[0]),
                'mark' => $mark,
                'name' => $matches[1][$index][0],
                'visible' => $full[0],
            ];
        }
    }
}
