<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/** Warteschlange für Einheiten: je Gebäudestufe ein Ausbildungsplatz, der Rest wartet. */
final class UnitQueueTest extends TestCase
{
    /** @return list<array{int, int}> [Beginn, Ende] relativ zu jetzt, nach Ende sortiert */
    private function schedule(int $sector): array
    {
        $now = $this->clock->now();

        return array_map(
            static fn(array $row): array => [(int) $row['started_at'] - $now, (int) $row['finishes_at'] - $now],
            $this->app->db->fetchAll("SELECT started_at, finishes_at FROM orders WHERE sector_id = ? AND kind = 'unit' ORDER BY finishes_at, id", [$sector]),
        );
    }

    public function testUnitsQueueUpOnePerLevelAtATime(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Ausbilderin');
        $this->setBuilding($sector, 'garnison', 2, 3);

        // Kolonialmiliz: 240 s. Zwei Plätze → 240, 240, 480, 480, 720.
        self::assertSame(5, $this->app->units()->order($user, $sector, 'kolonialmiliz', 5));
        self::assertSame([[0, 240], [0, 240], [240, 480], [240, 480], [480, 720]], $this->schedule($sector));
        self::assertSame(2, $this->app->units()->inTraining($sector, 'garnison'));

        // Neue Bestellungen reihen sich hinten an.
        $this->app->units()->order($user, $sector, 'exomarine', 1); // 900 s
        self::assertSame([480, 1380], $this->schedule($sector)[5]);

        $this->travel(480);
        self::assertSame(4, $this->app->units()->inSector($sector)['kolonialmiliz']);
        $this->travel(240);
        self::assertSame(5, $this->app->units()->inSector($sector)['kolonialmiliz']);
    }

    public function testBuildingUpgradeLetsWaitingUnitsMoveUp(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Aufsteiger');
        $this->setBuilding($sector, 'garnison', 1, 3);
        $this->app->units()->order($user, $sector, 'kolonialmiliz', 4); // 0–240, 240–480, 480–720, 720–960

        // Garnison Stufe 2 ist nach 480 s fertig: Ab dann gibt es zwei Plätze, die vierte Einheit rückt vor.
        $this->app->sectors()->upgrade($user, $sector, 'garnison');
        $this->travel(480);
        self::assertSame(2, $this->app->sectors()->level($sector, 'garnison'));
        $this->travel(240);
        self::assertSame(4, $this->app->units()->inSector($sector)['kolonialmiliz'], 'Ohne Nachrücken wäre die vierte erst nach 960 s fertig.');
    }

    public function testWaitingUnitsCanBeCancelledWithFullRefund(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Umentscheider');
        $this->setBuilding($sector, 'garnison', 1, 3);
        $before = $this->stock($sector)['geld'];
        $this->app->units()->order($user, $sector, 'kolonialmiliz', 3); // je 4.000 ₡
        $this->app->units()->order($user, $sector, 'exomarine', 1);

        $this->loginAs($user);
        $orders = $this->get('/game/orders')->body;
        self::assertStringContainsString('Warteschlange: 2 × <strong>Kolonialmiliz</strong>', $orders);

        $response = $this->post('/game/orders/queue/cancel', ['sector' => (string) $sector, 'type' => 'kolonialmiliz']);
        self::assertSame(303, $response->status);
        // Zwei wartende Milizen erstattet, die laufende und die Exo-Marine bleiben bezahlt.
        self::assertEqualsWithDelta($before - 4_000 - 9_000, $this->stock($sector)['geld'], 0.01);
        self::assertSame(2, $this->app->db->fetchInt("SELECT COUNT(*) FROM orders WHERE sector_id = ? AND kind = 'unit'", [$sector]));
        // Die Exo-Marine rückt in die Lücke: Beginn nach der laufenden Miliz.
        self::assertSame([[0, 240], [240, 1140]], $this->schedule($sector));
    }

    public function testCancellingARunningUnitFreesTheSlot(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Abbrecher');
        $this->setBuilding($sector, 'garnison', 1, 3);
        $this->app->units()->order($user, $sector, 'kolonialmiliz', 2);
        $running = $this->app->db->fetchInt('SELECT id FROM orders WHERE sector_id = ? AND started_at <= ? ORDER BY id LIMIT 1', [$sector, $this->clock->now()]);

        $this->loginAs($user);
        $this->post('/game/orders/' . $running . '/cancel');
        self::assertSame([[0, 240]], $this->schedule($sector), 'Die wartende Einheit beginnt sofort.');
    }
}
