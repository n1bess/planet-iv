<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Core\Database;
use MarsBattle\Tests\TestCase;

/** Migration 015: Die Allianzkasse entfällt, ohne dass Credits verloren gehen. */
final class AllianceTreasuryRemovalTest extends TestCase
{
    public function testRemainingTreasuryIsRefundedToAnAllianceAdmin(): void
    {
        ['user' => $founder, 'sector' => $sector] = $this->player('Kassenwart', rich: false);
        ['user' => $member] = $this->player('Mitglied', rich: false);
        $allianceId = $this->app->alliances()->found($founder, 'KW', 'Kassenwarte', 'geheim');
        $this->app->db->execute('UPDATE users SET alliance_id = ? WHERE id = ?', [$allianceId, $member]);
        $this->setResources($sector, geld: 1000);

        // Zustand vor der Migration nachstellen: Spalte mit Guthaben und ein Kassen-Eintrag im Logbuch.
        $db = $this->app->db;
        $db->execute('ALTER TABLE alliances ADD COLUMN treasury DOUBLE NOT NULL DEFAULT 0');
        $db->execute('UPDATE alliances SET treasury = 2500 WHERE id = ?', [$allianceId]);
        $db->insert('alliance_log', ['alliance_id' => $allianceId, 'category' => 'finanzen', 'text' => 'alt', 'created_at' => 1]);

        /** @var callable(Database): void $migration */
        $migration = require dirname(__DIR__, 2) . '/database/migrations/015_remove_alliance_treasury.php';
        $migration($db);

        self::assertEqualsWithDelta(3500.0, (float) $db->fetchValue('SELECT geld FROM sectors WHERE id = ?', [$sector]), 0.01, 'Das Guthaben geht an den Admin.');
        self::assertSame(0, $db->fetchInt("SELECT COUNT(*) FROM alliance_log WHERE category = 'finanzen'"));
        $columns = array_column($db->fetchAll('PRAGMA table_info(alliances)'), 'name');
        self::assertNotContains('treasury', $columns);
    }

    public function testFinancePagesAreGone(): void
    {
        ['user' => $user] = $this->player('Ohnekasse');
        $this->app->alliances()->found($user, 'OK', 'Ohne Kasse', 'geheim');
        $this->loginAs($user);

        self::assertSame(404, $this->get('/game/alliance/finance')->status);
        self::assertStringNotContainsString('/game/alliance/finance', $this->get('/game/alliance')->body);
        self::assertArrayNotHasKey('finanzen', $this->app->catalog()->allianceLogCategories());
    }
}
