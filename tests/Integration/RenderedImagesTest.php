<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Jedes Bild, das eine Seite einbindet, gibt es auch – auch wenn der Pfad aus einem Schlüssel entsteht. */
final class RenderedImagesTest extends TestCase
{
    public function testImagesOnGamePagesExist(): void
    {
        ['user' => $userId, 'sector' => $sectorId] = $this->player('Bildpruefer');
        // Gebaute Anlagen, damit auch deren Detailseiten (z. B. Förderung) gerendert werden
        foreach (['eisbohrer', 'schmelze', 'uranschacht', 'solarpark', 'forschungskuppel', 'garnison', 'raumhafen', 'datenkern', 'relais', 'roverwerk'] as $i => $type) {
            $this->setBuilding($sectorId, $type, 3, $i + 3);
        }
        $checked = $this->assertImagesExist(['/', '/screenshots', '/rules', '/imprint', '/contact', '/register', '/player/Bildpruefer']);

        $this->loginAs($userId);
        $pages = ['/game', '/game/sector-view?ansicht=grafik', '/game/sector-view', '/game/buildings', '/game/troops',
            '/game/orders', '/game/operations', '/game/map', '/game/ranking', '/game/achievements', '/game/messages/inbox', '/game/messages/outbox', '/game/messages/reports',
            '/game/forum', '/game/control-center', '/game/calculator', '/game/alliance', '/game/contracts', '/game/search', '/game/support', '/game/syntax', '/game/build'];
        foreach (['', 'rohstoffe', 'gebaeude', 'einheiten', 'forschung', 'wetter', 'operationen', 'erfolge'] as $wiki) {
            $pages[] = '/game/wiki' . ($wiki === '' ? '' : '/' . $wiki);
        }
        foreach (['zentrale', 'eisbohrer', 'schmelze', 'uranschacht', 'solarpark', 'forschungskuppel', 'garnison', 'raumhafen', 'datenkern', 'relais', 'roverwerk', 'kaverne'] as $building) {
            $pages[] = '/game/buildings/' . $building;
        }

        $checked += $this->assertImagesExist($pages);
        // Meldungen tragen ein Symbol (Erfolg/Fehler)
        foreach (['success', 'error'] as $type) {
            $this->session->flash($type, 'Hinweis');
            $checked += $this->assertImagesExist(['/game']);
        }
        self::assertGreaterThan(100, $checked);
    }

    /** @param list<string> $pages */
    private function assertImagesExist(array $pages): int
    {
        $checked = 0;
        foreach ($pages as $page) {
            $response = $this->get($page);
            self::assertSame(200, $response->status, $page);
            $body = $response->body;
            preg_match_all('#(?:src="|url\()(/image/[^"?)]+)#', $body, $m);
            foreach (array_unique($m[1]) as $path) {
                self::assertFileExists(dirname(__DIR__, 2) . '/public' . $path, $page);
                ++$checked;
            }
        }

        return $checked;
    }
}
