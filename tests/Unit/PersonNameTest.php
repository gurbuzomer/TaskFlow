<?php

namespace Tests\Unit;

use App\Support\PersonName;
use PHPUnit\Framework\TestCase;

class PersonNameTest extends TestCase
{
    public function test_names_match_as_words_and_mentions(): void
    {
        $this->assertTrue(PersonName::appearsIn('Looked today with @ali', 'ali'));
        $this->assertTrue(PersonName::appearsIn("Asked Ali's team", 'ali'));
        $this->assertTrue(PersonName::appearsIn('Meeting with @ayse.yilmaz', 'ayse.yilmaz'));
        $this->assertTrue(PersonName::appearsIn('Ayşe Yılmaz called', 'ayşe.yılmaz'));
        $this->assertFalse(PersonName::appearsIn('Alican arrived', 'ali'));
        $this->assertFalse(PersonName::appearsIn('@ali.veli wrote', 'ali'));
        $this->assertFalse(PersonName::appearsIn('kalibrasyon', 'ali'));
    }

    public function test_turkish_capital_i_folds_to_the_same_key(): void
    {
        $this->assertSame(PersonName::key('ibrahim'), PersonName::key('İbrahim'));
        $this->assertTrue(PersonName::isValid('ömer.gürbüz'));
        $this->assertFalse(PersonName::isValid('omer gurbuz'));
        $this->assertFalse(PersonName::isValid('ali.veli.can'));
    }
}
