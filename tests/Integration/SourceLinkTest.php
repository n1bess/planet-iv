<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Core\Config;
use MarsBattle\Tests\TestCase;

/** Link auf den Quellcode in der Fußzeile (§ 13 AGPL). */
final class SourceLinkTest extends TestCase
{
    public function testPublicAndGamePagesLinkToTheSourceCode(): void
    {
        $link = '<a href="https://example.org/planet-iv" rel="noopener">Quellcode</a>';
        self::assertStringContainsString($link, $this->get('/')->body);

        $userId = $this->player('Quelle')['user'];
        $this->loginAs($userId);
        self::assertStringContainsString($link, $this->get('/game')->body);
    }

    public function testOnlyHttpsAddressesAreAccepted(): void
    {
        $config = Config::fromArray([
            'OK' => ' https://github.com/example/planet-iv ',
            'HTTP' => 'http://example.org/',
            'SCRIPT' => 'javascript:alert(1)',
            'BROKEN' => 'https://',
        ]);

        self::assertSame('https://github.com/example/planet-iv', $config->httpsUrl('OK'));
        self::assertSame('', $config->httpsUrl('HTTP'));
        self::assertSame('', $config->httpsUrl('SCRIPT'));
        self::assertSame('', $config->httpsUrl('BROKEN'));
        self::assertSame('', $config->httpsUrl('FEHLT'));
    }
}
