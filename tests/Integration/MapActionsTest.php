<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Operationen direkt von der Karte aus starten. */
final class MapActionsTest extends TestCase
{
    /** @return array{int, int} */
    private function coordinates(int $sectorId): array
    {
        $row = $this->app->db->fetch('SELECT x, y FROM sectors WHERE id = ?', [$sectorId]);
        self::assertNotNull($row);

        return [(int) $row['x'], (int) $row['y']];
    }

    public function testForeignSectorOffersAttackScoutAndTransport(): void
    {
        ['user' => $user] = $this->player('Kartograf');
        ['sector' => $foreign] = $this->player('Nachbar');
        [$x, $y] = $this->coordinates($foreign);
        $this->loginAs($user);

        $html = $this->get(sprintf('/game/map?x=%d&y=%d', $x, $y))->body;

        $base = sprintf('/game/operations?x=%d&amp;y=%d&amp;art=', $x, $y);
        self::assertStringContainsString($base . 'attack', $html);
        self::assertStringContainsString($base . 'scout', $html);
        self::assertStringContainsString($base . 'transport', $html);
        self::assertStringNotContainsString($base . 'station', $html, 'Stationieren geht nur in eigene Sektoren.');
        self::assertStringContainsString('/game/messages/new?an=Nachbar', $html);
    }

    public function testOwnSectorOffersTransportAndStationing(): void
    {
        ['user' => $user, 'sector' => $home] = $this->player('Siedler');
        $second = $this->app->sectors()->createStartSector($user, 'Zweitbasis');
        [$x, $y] = $this->coordinates($second);
        [$homeX, $homeY] = $this->coordinates($home);
        $this->loginAs($user);

        $html = $this->get(sprintf('/game/map?x=%d&y=%d', $x, $y))->body;
        $base = sprintf('/game/operations?x=%d&amp;y=%d&amp;art=', $x, $y);
        self::assertStringContainsString($base . 'station', $html);
        self::assertStringContainsString($base . 'transport', $html);
        self::assertStringNotContainsString($base . 'attack', $html);
        self::assertStringNotContainsString(sprintf('/game/operations?x=%d&amp;y=%d', $homeX, $homeY), $html, 'Vom aktiven Sektor aus gibt es keine Operation zu sich selbst.');
    }

    public function testOperationFormIsPrefilledFromTheMap(): void
    {
        ['user' => $user, 'sector' => $home] = $this->player('Stratege');
        ['sector' => $foreign] = $this->player('Ziel');
        $this->setUnits($home, 'staublaeufer', 3);
        [$x, $y] = $this->coordinates($foreign);
        $this->loginAs($user);

        $html = $this->get(sprintf('/game/operations?x=%d&y=%d&art=attack', $x, $y))->body;

        self::assertStringContainsString('von Ziel', $html, 'Das Ziel wird angezeigt.');
        self::assertMatchesRegularExpression('/value="attack"\s+checked/', $html);
        self::assertStringContainsString('name="x" min="1" max="50" value="' . $x . '"', $html);

        $fallback = $this->get(sprintf('/game/operations?x=%d&y=%d&art=quatsch', $x, $y))->body;
        self::assertMatchesRegularExpression('/value="transport"\s+checked/', $fallback, 'Unbekannte Aufträge fallen auf Transport zurück.');
    }
}
