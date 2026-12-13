<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Game\Cost;
use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEscaping(): void
    {
        self::assertSame('&lt;a href=&quot;x&quot;&gt;', e('<a href="x">'));
    }

    public function testNumberFormat(): void
    {
        self::assertSame('1.234.567', fmt(1234567));
        self::assertSame('12,5', fmt(12.5, 1));
    }

    public function testDuration(): void
    {
        self::assertSame('45 s', duration(45));
        self::assertSame('1 h 5 min', duration(3900));
        self::assertSame('2 d 3 h', duration(2 * 86400 + 3 * 3600));
    }

    public function testCostCoverage(): void
    {
        $cost = new Cost(geld: 100, stahl: 10);

        self::assertTrue($cost->isCoveredBy(['geld' => 100.0, 'stahl' => 10.0, 'wasser' => 0.0, 'uran' => 0.0]));
        self::assertSame(['stahl'], $cost->missing(['geld' => 500.0, 'stahl' => 9.9, 'wasser' => 0.0, 'uran' => 0.0]));
    }
}
