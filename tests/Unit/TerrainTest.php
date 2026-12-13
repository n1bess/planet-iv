<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Game\Catalog;
use MarsBattle\Game\WorldService;
use PHPUnit\Framework\TestCase;

final class TerrainTest extends TestCase
{
    public function testLandmarksAndPoles(): void
    {
        self::assertSame('polar', WorldService::terrain(25, 50));
        self::assertSame('polar', WorldService::terrain(25, 1));
        self::assertSame('vulkan', WorldService::terrain(12, 31));
        self::assertSame('gebirge', WorldService::terrain(13, 32));
        self::assertSame('canyon', WorldService::terrain(30, 24));
        self::assertSame('Olympus Mons', WorldService::region(12, 31));
        self::assertSame('Valles Marineris', WorldService::region(30, 24));
        self::assertSame('Planum Boreum (Nordpolkappe)', WorldService::region(25, 49));
    }

    public function testTerrainIsDeterministicAndVaried(): void
    {
        $seen = [];
        for ($x = 1; $x <= 50; ++$x) {
            for ($y = 6; $y <= 45; ++$y) {
                $terrain = WorldService::terrain($x, $y);
                self::assertSame($terrain, WorldService::terrain($x, $y));
                $seen[$terrain] = true;
                self::assertFileExists(dirname(__DIR__, 2) . '/public/image/map/' . Catalog::imageName('terrain', $terrain) . '.svg');
            }
        }
        self::assertCount(6, $seen, 'Alle Geländearten außer Polkappe kommen in der Mitte der Karte vor.');
    }
}
