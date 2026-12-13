<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Http\LegacyPaths;
use MarsBattle\Http\Request;
use MarsBattle\Tests\TestCase;

/** Frühere deutsche Adressen leiten dauerhaft auf die englischen um. */
final class LegacyPathsTest extends TestCase
{
    public function testTranslationKeepsIdentifiers(): void
    {
        self::assertSame('/game', LegacyPaths::translate('/spiel'));
        self::assertSame('/game/ranking/alliances', LegacyPaths::translate('/spiel/rangliste/allianzen'));
        self::assertSame('/game/buildings/raumhafen/demolish', LegacyPaths::translate('/spiel/gebaeude/raumhafen/abriss'), 'Gebäudekennungen bleiben.');
        self::assertSame('/game/wiki/weather', LegacyPaths::translate('/spiel/wiki/wetter'));
        self::assertSame('/game/wiki/raumhafen', LegacyPaths::translate('/spiel/wiki/raumhafen'));
        self::assertSame('/player/Neu', LegacyPaths::translate('/spieler/Neu'), 'Spielernamen werden nicht übersetzt.');
        self::assertSame('/game/admin/players/7/ban', LegacyPaths::translate('/spiel/admin/spieler/7/sperren'));
        self::assertSame('/game/forum/thread/3/reply', LegacyPaths::translate('/spiel/forum/thema/3/antworten'));
        self::assertSame('/screenshots', LegacyPaths::translate('/screenshots'));
    }

    public function testOldAddressesRedirectPermanently(): void
    {
        ['user' => $user] = $this->player('Lesezeichen');
        $this->loginAs($user);

        $ranking = $this->get('/spiel/rangliste?sortierung=militaer&seite=2');
        self::assertSame(301, $ranking->status);
        self::assertSame('/game/ranking?sortierung=militaer&seite=2', $ranking->headers['Location'] ?? null);

        self::assertSame('/game/wiki/weather', $this->get('/spiel/wiki/wetter')->headers['Location'] ?? null);
        self::assertSame('/player/Lesezeichen', $this->get('/spieler/Lesezeichen')->headers['Location'] ?? null);
        self::assertSame('/rules', $this->get('/regeln')->headers['Location'] ?? null);
        self::assertSame('/activate/' . str_repeat('ab', 32), $this->get('/aktivieren/' . str_repeat('ab', 32))->headers['Location'] ?? null);

        self::assertSame(404, $this->get('/spiel/gibtesnicht')->status, 'Unbekannte Adressen bleiben 404.');
        self::assertSame(200, $this->get('/game/ranking')->status);
    }

    public function testMailboxLinksUseEnglishAddresses(): void
    {
        ['user' => $user] = $this->player('Postfach');
        for ($i = 0; $i < 30; ++$i) {
            $this->app->messenger()->system($user, 'Bericht ' . $i, 'Text');
        }
        $this->loginAs($user);

        $box = $this->get('/game/messages/reports')->body;
        self::assertStringContainsString('href="/game/messages/reports?seite=2"', $box, 'Seitenlinks zeigen auf die englische Adresse.');
        self::assertStringContainsString('name="_back" value="/game/messages/reports"', $box);

        $id = $this->app->db->fetchInt('SELECT MAX(id) FROM messages WHERE recipient_id = ?', [$user]);
        self::assertStringContainsString('name="_back" value="/game/messages/reports"', $this->get('/game/messages/' . $id)->body);
    }

    public function testOldFormAddressesKeepTheMethod(): void
    {
        $response = \MarsBattle\Bootstrap::kernel($this->app)->handle(new Request('POST', '/spiel/sektor/wechseln', [], ['_token' => $this->session->csrfToken()], ['REMOTE_ADDR' => '127.0.0.1']));
        self::assertSame(308, $response->status);
        self::assertSame('/game/sector/switch', $response->headers['Location'] ?? null);
    }
}
