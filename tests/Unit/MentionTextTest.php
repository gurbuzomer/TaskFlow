<?php

namespace Tests\Unit;

use App\Support\MentionText;
use PHPUnit\Framework\TestCase;

class MentionTextTest extends TestCase
{
    public function test_a_hash_or_the_bare_name_matches_and_a_longer_word_does_not(): void
    {
        $this->assertTrue(MentionText::appearsIn('Note #Design', 'Design'));
        $this->assertTrue(MentionText::appearsIn('Design is done', 'Design'));
        $this->assertFalse(MentionText::appearsIn('Redesign is done', 'Design'));
        $this->assertTrue(MentionText::appearsIn('#Weekly report closed', 'Weekly report'));
        $this->assertFalse(MentionText::appearsIn('Weekly', 'Weekly report'));
    }
}
