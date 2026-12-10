<?php

namespace Tests\Unit;

use App\Support\RichText;
use Tests\TestCase;

class RichTextTest extends TestCase
{
    public function test_it_keeps_formatting_and_drops_scripts(): void
    {
        $clean = RichText::clean('<p>Hello <strong>Bold</strong> <em>italic</em> <u>underline</u></p><script>alert(1)</script><a href="javascript:alert(1)">x</a><a href="https://example.com">site</a>');

        $this->assertStringContainsString('<strong>Bold</strong>', $clean);
        $this->assertStringContainsString('<em>italic</em>', $clean);
        $this->assertStringContainsString('<u>underline</u>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertSame('Hello Bold italic underlinexsite', RichText::plain($clean));
    }

    public function test_an_empty_editor_value_is_blank(): void
    {
        $this->assertSame('', RichText::clean('<p><br></p>'));
        $this->assertSame('', RichText::clean('   '));
    }
}
