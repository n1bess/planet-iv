<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class AdminConsoleTest extends TestCase
{
    private int $admin;

    protected function setUp(): void
    {
        parent::setUp();
        ['user' => $this->admin] = $this->player('Chefin');
        $this->app->db->execute('UPDATE users SET role = 3 WHERE id = ?', [$this->admin]);
    }

    /** @return array{subject: string, body: string} */
    private function lastSystemMessage(int $userId): array
    {
        $row = $this->app->db->fetch("SELECT subject, body FROM messages WHERE recipient_id = ? AND kind = 'system' ORDER BY id DESC LIMIT 1", [$userId]);
        self::assertNotNull($row);

        return ['subject' => (string) $row['subject'], 'body' => (string) $row['body']];
    }

    public function testOnlyAdministratorsSeeTheConsole(): void
    {
        ['user' => $player] = $this->player('Normalo');
        $this->loginAs($player);
        foreach (['/game/admin', '/game/admin/players', '/game/admin/log', '/game/admin/players/' . $this->admin] as $page) {
            self::assertSame(404, $this->get($page)->status, $page);
        }
        $this->post('/game/admin/players/' . $this->admin . '/role', ['role' => '1']);
        self::assertSame(3, $this->app->db->fetchInt('SELECT role FROM users WHERE id = ?', [$this->admin]));

        $this->loginAs($this->admin);
        $overview = $this->get('/game/admin');
        self::assertSame(200, $overview->status);
        self::assertStringContainsString('Neuanmeldungen der letzten 14 Tage', $overview->body);
    }

    public function testStatisticsCountPlayersAndSectors(): void
    {
        $this->player('Zweiter');
        $stats = $this->app->admin()->statistics();

        self::assertSame(2, $stats['players']);
        self::assertSame(2, $stats['sectors']);
        self::assertSame(2, $stats['new_week']);
        self::assertSame(0, $stats['banned']);
    }

    public function testSearchFindsPlayersByNameEmailAndIp(): void
    {
        ['user' => $player] = $this->player('Gesucht');
        $this->app->db->execute("UPDATE users SET last_ip = '10.0.0.7' WHERE id = ?", [$player]);

        foreach (['gesuch', 'Gesucht@mars', '10.0.0.7'] as $term) {
            self::assertSame(['Gesucht'], array_column($this->app->admin()->search($term), 'name'), $term);
        }
        self::assertSame([], $this->app->admin()->search('100%'), 'Platzhalterzeichen werden wörtlich gesucht.');
    }

    public function testWarningIsSentInThePlayersLanguageAndLogged(): void
    {
        ['user' => $player] = $this->player('Rowdy');
        $this->app->db->execute("UPDATE users SET language = 'en' WHERE id = ?", [$player]);

        $this->app->admin()->warn($this->admin, $player, 'Bitte keine Beleidigungen im Forum.');

        $message = $this->lastSystemMessage($player);
        self::assertSame('Warning from the game staff', $message['subject']);
        self::assertStringStartsWith('Bitte keine Beleidigungen im Forum.', $message['body'], 'Der Text der Spielleitung bleibt unverändert.');
        $log = $this->app->admin()->log($player);
        self::assertSame('warn', $log[0]['action']);
        self::assertSame('Chefin', $log[0]['admin_name']);
    }

    public function testTemporaryBanBlocksLoginAndRunningSessionsUntilItExpires(): void
    {
        ['user' => $player] = $this->player('Pusher');
        $this->loginAs($player);
        self::assertSame(200, $this->get('/game')->status);

        $this->app->admin()->ban($this->admin, $player, 3, 'Pushing über Zweitaccount');

        $kicked = $this->get('/game');
        self::assertSame('/', $kicked->headers['Location'], 'Eine laufende Sitzung endet beim nächsten Aufruf.');
        try {
            $this->app->auth()->login('Pusher', 'geheim123', '127.0.0.1', 'Test');
            self::fail('Gesperrte Spieler dürfen sich nicht anmelden.');
        } catch (GameException $exception) {
            self::assertStringContainsString('Pushing über Zweitaccount', $exception->getMessage());
            self::assertStringContainsString('gesperrt', $exception->getMessage());
        }

        $this->clock->advance(3 * 86400 + 1);
        $this->app->auth()->login('Pusher', 'geheim123', '127.0.0.1', 'Test');
        self::assertSame(0, $this->app->db->fetchInt('SELECT banned FROM users WHERE id = ?', [$player]), 'Abgelaufene Sperren werden aufgeräumt.');
    }

    public function testPermanentBanAndUnban(): void
    {
        ['user' => $player] = $this->player('Bot');
        $this->loginAs($this->admin);

        $this->post('/game/admin/players/' . $player . '/ban', ['duration' => 'dauerhaft', 'reason' => 'Skript']);
        self::assertNull($this->app->db->fetchValue('SELECT banned_until FROM users WHERE id = ?', [$player]));
        self::assertSame(1, $this->app->admin()->statistics()['banned']);
        self::assertStringContainsString('Dauerhaft gesperrt.', $this->get('/game/admin/players/' . $player)->body);

        $this->post('/game/admin/players/' . $player . '/unban');
        self::assertSame(0, $this->app->db->fetchInt('SELECT banned FROM users WHERE id = ?', [$player]));
        self::assertSame(['unban', 'ban'], array_column($this->app->admin()->log($player), 'action'));
    }

    public function testAdminsCannotBanThemselvesOrOtherAdmins(): void
    {
        ['user' => $other] = $this->player('Kollege');
        $this->app->db->execute('UPDATE users SET role = 3 WHERE id = ?', [$other]);

        foreach ([$this->admin, $other] as $target) {
            try {
                $this->app->admin()->ban($this->admin, $target, null, 'Test');
                self::fail('Sperre hätte abgelehnt werden müssen.');
            } catch (GameException) {
                self::assertSame(0, $this->app->db->fetchInt('SELECT banned FROM users WHERE id = ?', [$target]));
            }
        }
    }

    public function testRoleChangeAndRenames(): void
    {
        ['user' => $player, 'sector' => $sector] = $this->player('Unsinn');
        $allianceId = $this->app->alliances()->found($player, 'XX', 'Doofe Allianz', 'geheim');

        $this->app->admin()->setRole($this->admin, $player, 2);
        $this->app->admin()->renamePlayer($this->admin, $player, 'Neuer_Name');
        $this->app->admin()->renameSector($this->admin, $sector, 'Basis Alpha');
        $this->app->admin()->renameAlliance($this->admin, $allianceId, 'MB', 'Mars Brigade');

        $user = $this->app->db->fetch('SELECT name, role FROM users WHERE id = ?', [$player]);
        self::assertSame(['name' => 'Neuer_Name', 'role' => 2], ['name' => $user['name'] ?? null, 'role' => (int) ($user['role'] ?? 0)]);
        self::assertSame('Basis Alpha', $this->app->db->fetchValue('SELECT name FROM sectors WHERE id = ?', [$sector]));
        self::assertSame('MB', $this->app->db->fetchValue('SELECT tag FROM alliances WHERE id = ?', [$allianceId]));
        self::assertSame(['rename_alliance', 'rename_sector', 'rename_player', 'role'], array_column($this->app->admin()->log($player), 'action'));

        $this->expectException(GameException::class);
        $this->app->admin()->renamePlayer($this->admin, $player, 'Chefin');
    }

    public function testPasswordResetLinkIsMailed(): void
    {
        ['user' => $player] = $this->player('Vergesslich');
        $this->app->admin()->sendPasswordReset($this->admin, $player);

        $mails = $this->mailer->sent();
        self::assertSame('vergesslich@mars.test', end($mails)['to'] ?? null);
        self::assertStringContainsString('/reset-password/', end($mails)['body'] ?? '');
    }

    public function testMultiAccountHintsShowSharedIpsAndFlowsBetweenThem(): void
    {
        ['user' => $main, 'sector' => $mainSector] = $this->player('Hauptkonto');
        ['user' => $second, 'sector' => $secondSector] = $this->player('Zweitkonto');
        $this->app->db->execute("UPDATE users SET last_ip = '192.0.2.10' WHERE id IN (?, ?)", [$main, $second]);
        $this->setBuilding($secondSector, 'datenkern', 1, 6);
        $this->app->finance()->transfer($second, $secondSector, 'Hauptkonto', 50000);

        // Rohstofflieferung per Transport wird für die Prüfung festgehalten.
        $this->setUnits($secondSector, 'regolithcrawler', 1);
        $this->setResources($mainSector, geld: 1000);
        $target = $this->app->db->fetch('SELECT x, y FROM sectors WHERE id = ?', [$mainSector]);
        self::assertNotNull($target);
        $this->app->movements()->dispatch($second, $secondSector, (int) $target['x'], (int) $target['y'], 'transport', ['regolithcrawler' => 1], ['stahl' => 500, 'wasser' => 0, 'uran' => 0]);
        $this->travel(86400);

        $result = $this->app->admin()->multiAccounts();
        self::assertSame('192.0.2.10', $result['groups'][0]['ip']);
        self::assertSame(['Hauptkonto', 'Zweitkonto'], array_column($result['groups'][0]['members'], 'name'));
        self::assertCount(1, $result['flows']);
        self::assertSame(50000, $result['flows'][0]['credits']);
        self::assertEqualsWithDelta(500.0, $result['flows'][0]['resources'], 0.01);
        self::assertSame('ip', $result['flows'][0]['reason']);
    }
}
