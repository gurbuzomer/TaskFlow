<?php

namespace Tests\Unit;

use App\Support\Elapsed;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ElapsedTest extends TestCase
{
    public function test_formats_days_and_hours(): void
    {
        $start = Carbon::parse('2026-12-01 09:00:00');
        $end = Carbon::parse('2026-12-03 14:00:00');

        $this->assertSame('2 days 5 hr', Elapsed::between($start, $end));
    }

    public function test_formats_minutes(): void
    {
        $start = Carbon::parse('2026-12-01 09:00:00');
        $end = Carbon::parse('2026-12-01 09:45:00');

        $this->assertSame('45 min', Elapsed::between($start, $end));
    }
}
