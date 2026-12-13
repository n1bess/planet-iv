<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Core\Config;
use MarsBattle\Core\Imprint;
use PHPUnit\Framework\TestCase;

final class ImprintTest extends TestCase
{
    public function testReadsTrimmedValuesFromConfig(): void
    {
        $imprint = Imprint::fromConfig(Config::fromArray([
            'IMPRINT_NAME' => ' Erika Musterfrau ',
            'IMPRINT_STREET' => 'Olympus-Mons-Weg 4',
            'IMPRINT_CITY' => '12345 Tharsis',
        ]));

        self::assertSame('Erika Musterfrau', $imprint->name);
        self::assertSame('', $imprint->email);
        self::assertTrue($imprint->isComplete());
    }

    public function testIsIncompleteWithoutAddress(): void
    {
        self::assertFalse(Imprint::fromConfig(Config::fromArray(['IMPRINT_NAME' => 'Erika Musterfrau']))->isComplete());
        self::assertFalse(Imprint::fromConfig(Config::fromArray([]))->isComplete());
    }

    public function testReversesMultibyteTextCharacterByCharacter(): void
    {
        self::assertSame('4 ßartS-rehcürB', Imprint::reversed('Brücher-Straß 4'));
        self::assertSame('Brücher-Straß 4', Imprint::reversed(Imprint::reversed('Brücher-Straß 4')));
    }
}
