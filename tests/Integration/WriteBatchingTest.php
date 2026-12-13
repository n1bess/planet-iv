<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Core\Database;
use MarsBattle\Tests\TestCase;

/**
 * Jeder bestätigte Schreibvorgang kostet bei MariaDB einen Abgleich mit der Platte – auf einem
 * ausgelasteten Server bis zu einer Sekunde. Login und Seitenaufrufe bündeln ihre Schreibvorgänge daher.
 */
final class WriteBatchingTest extends TestCase
{
    /** Wie live: Anfragenbremse an, „zuletzt aktiv“ steckt dann im selben UPDATE wie der Zähler. */
    protected function requestsPerMinute(): int
    {
        return 100;
    }

    public function testLoginCommitsOnce(): void
    {
        ['user' => $user] = $this->player('Buendlerin');
        $this->foundSecondSector($user);
        $this->clock->advance(600);

        Database::$commitCount = 0;
        $this->post('/login', ['name' => 'Buendlerin', 'password' => 'geheim123']);

        self::assertSame(1, Database::$commitCount);
        self::assertSame($this->clock->now(), (int) $this->app->db->fetchValue('SELECT last_login_at FROM users WHERE id = ?', [$user]));
    }

    public function testGamePageCommitsOnceWithSeveralSectors(): void
    {
        ['user' => $user] = $this->player('Seitenleser');
        $this->foundSecondSector($user);
        $this->loginAs($user);
        $this->get('/game'); // einmalige Erfolge (z. B. „Expansion“) sind damit vergeben
        $this->clock->advance(600);

        Database::$commitCount = 0;
        $this->get('/game');

        self::assertSame(1, Database::$commitCount, 'Anfragenbremse, „zuletzt aktiv“ und Produktion aller Sektoren in einem Commit');
        $row = $this->app->db->fetch('SELECT last_active_at, rate_count, expansion_updated_at FROM users WHERE id = ?', [$user]);
        self::assertNotNull($row);
        self::assertSame($this->clock->now(), (int) $row['last_active_at']);
        self::assertSame(1, (int) $row['rate_count'], 'Neue Minute: Zähler beginnt bei 1');
        self::assertSame($this->clock->now(), (int) $row['expansion_updated_at']);
        self::assertSame(0, $this->app->db->fetchInt('SELECT COUNT(*) FROM sectors WHERE user_id = ? AND updated_at <> ?', [$user, $this->clock->now()]));
    }

    private function foundSecondSector(int $user): void
    {
        $this->app->db->execute('UPDATE users SET expansion_points = 1000 WHERE id = ?', [$user]);
        $home = $this->app->db->fetch('SELECT x, y FROM sectors WHERE user_id = ?', [$user]);
        self::assertNotNull($home);
        $x = (int) $home['x'] < 45 ? (int) $home['x'] + 3 : (int) $home['x'] - 3;
        $this->app->sectors()->found($user, $x, (int) $home['y'], 'Zweitsektor');
    }
}
