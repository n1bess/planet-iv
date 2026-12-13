<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Game\CombatService;
use PHPUnit\Framework\TestCase;

final class CombatResolveTest extends TestCase
{
    public function testStrongerAttackerWinsWithProportionalLosses(): void
    {
        $result = CombatService::resolve(100.0, 50.0);

        self::assertSame('angreifer', $result['winner']);
        self::assertEqualsWithDelta(0.3536, $result['attacker_loss'], 0.0001);
        self::assertSame(1.0, $result['defender_loss']);
    }

    public function testUndefendedSectorCostsNothing(): void
    {
        $result = CombatService::resolve(10.0, 0.0);

        self::assertSame('angreifer', $result['winner']);
        self::assertSame(0.0, $result['attacker_loss']);
    }

    public function testDefenderWinsTies(): void
    {
        $result = CombatService::resolve(80.0, 80.0);

        self::assertSame('verteidiger', $result['winner']);
        self::assertSame(1.0, $result['attacker_loss']);
        self::assertEqualsWithDelta(1.0, $result['defender_loss'], 0.0001);
    }

    public function testWeakAttackBarelyScratchesTheDefender(): void
    {
        $result = CombatService::resolve(10.0, 100.0);

        self::assertSame('verteidiger', $result['winner']);
        self::assertEqualsWithDelta(0.0316, $result['defender_loss'], 0.0001);
    }
}
