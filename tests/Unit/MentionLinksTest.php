<?php

namespace Tests\Unit;

use App\Support\MentionLinks;
use PHPUnit\Framework\TestCase;

class MentionLinksTest extends TestCase
{
    public function test_known_mentions_become_links_and_unknown_text_stays_plain(): void
    {
        $html = $this->link('Deneme @ertugrul.cetintas ve #Subject 001 <b> ve @yok');

        $this->assertStringContainsString('href="/people/3"', $html);
        $this->assertStringContainsString('>@ertugrul.cetintas</a>', $html);
        $this->assertStringContainsString('href="/topics/1"', $html);
        $this->assertStringContainsString('>#Subject 001</a>', $html);
        $this->assertStringContainsString('style="color: #15803d"', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
        $this->assertStringContainsString('@yok', $html);
        $this->assertStringNotContainsString('href="/people/9"', $html);
    }

    public function test_a_longer_name_wins_over_its_prefix(): void
    {
        $html = $this->link('#Project 001 done', projects: [
            ['id' => 1, 'name' => 'Project', 'url' => '/projects/1', 'active' => true],
            ['id' => 2, 'name' => 'Project 001', 'url' => '/projects/2', 'active' => true, 'color' => '#112233'],
        ]);

        $this->assertStringContainsString('href="/projects/2"', $html);
        $this->assertStringContainsString('>#Project 001</a>', $html);
        $this->assertStringContainsString('style="color: #112233"', $html);
        $this->assertStringNotContainsString('/projects/1', $html);
    }

    public function test_the_row_context_wins_when_the_same_name_exists_twice(): void
    {
        $html = MentionLinks::link('Not #Ortak', [], [
            ['id' => 4, 'name' => 'Ortak', 'url' => '/projects/4', 'active' => true],
            ['id' => 9, 'name' => 'Ortak', 'url' => '/projects/9', 'active' => true],
        ], [
            ['id' => 3, 'name' => 'Ortak', 'url' => '/topics/3', 'active' => true],
        ], null, 3);

        $this->assertStringContainsString('href="/topics/3"', $html);
        $this->assertStringNotContainsString('/projects/', $html);
    }

    /**
     * @param  list<array{id: int, name: string, url: string, active: bool}>  $projects
     */
    private function link(string $text, array $projects = []): string
    {
        return MentionLinks::link($text, [
            ['id' => 3, 'name' => 'ertugrul.cetintas', 'url' => '/people/3'],
        ], $projects, [
            ['id' => 1, 'name' => 'Subject 001', 'url' => '/topics/1', 'active' => true, 'color' => '#15803d'],
        ]);
    }
}
