<?php

declare(strict_types=1);

namespace MarsBattle\Tests;

use MarsBattle\App;
use MarsBattle\Bootstrap;
use MarsBattle\Core\Clock;
use MarsBattle\Core\Config;
use MarsBattle\Core\Database;
use MarsBattle\Core\Mailer;
use MarsBattle\Core\Migrator;
use MarsBattle\Game\Cost;
use MarsBattle\Http\ArraySession;
use MarsBattle\Http\Kernel;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;
use MarsBattle\Service\ImageUploader;
use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Basis für Integrationstests: frische SQLite-In-Memory-Datenbank, feste Zeit,
 * Mails im Speicher und ein HTTP-Client, der direkt den Kernel aufruft.
 */
abstract class TestCase extends BaseTestCase
{
    protected const int START = 1_700_000_000;

    protected App $app;
    protected Clock $clock;
    protected Mailer $mailer;
    protected ArraySession $session;
    private ?Kernel $kernel = null;
    protected string $uploadDir;

    protected function setUp(): void
    {
        \MarsBattle\I18n\Translator::setCurrent(new \MarsBattle\I18n\Translator(\MarsBattle\I18n\Translator::defaultDirectory(), 'de'));
        parent::setUp();
        $root = dirname(__DIR__);
        $config = Config::fromArray([
            'PROJECT_ROOT' => $root,
            'APP_ENV' => 'testing',
            'APP_URL' => 'https://mars.test',
            'MAIL_CONTACT' => 'kontakt@mars.test',
            'APP_SECRET' => 'test-secret-0123456789abcdef0123456789',
            'IMPRINT_NAME' => 'Erika Musterfrau',
            'IMPRINT_STREET' => 'Olympus-Mons-Weg 4',
            'IMPRINT_CITY' => '12345 Tharsis',
            'IMPRINT_EMAIL' => 'impressum@mars.test',
            'SOURCE_URL' => 'https://example.org/planet-iv',
            // Nie die echte Wartungsdatei des Projekts anfassen.
            'MAINTENANCE_FILE' => sys_get_temp_dir() . '/mars-battle-maintenance-' . bin2hex(random_bytes(4)) . '.json',
            'SERVER_STATS_FILE' => sys_get_temp_dir() . '/mars-battle-stats-' . bin2hex(random_bytes(4)) . '.json',
            // Anfragenbremse in Tests aus – die Uhr steht still, viele Aufrufe fallen in dieselbe Minute.
            'REQUESTS_PER_MINUTE' => (string) $this->requestsPerMinute(),
        ]);
        $db = Database::sqlite(':memory:');
        (new Migrator($db, $root . '/database/migrations'))->migrate();

        $this->clock = new Clock();
        $this->clock->freeze(self::START);
        $this->mailer = new Mailer('memory', 'system@mars.test', '');
        $this->session = new ArraySession();
        $this->uploadDir = sys_get_temp_dir() . '/mars-battle-tests-' . bin2hex(random_bytes(4));
        $this->app = new App(
            $config,
            $db,
            $this->session,
            $this->clock,
            $this->mailer,
            new ImageUploader($this->uploadDir, false),
        );
    }

    /** Grenze der Anfragenbremse für diesen Test (0 = aus). */
    protected function requestsPerMinute(): int
    {
        return 0;
    }

    protected function tearDown(): void
    {
        if (is_dir($this->uploadDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->uploadDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($files as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($this->uploadDir);
        }
        // Sprache zurücksetzen – sonst sehen nachfolgende Tests im selben Prozess Englisch.
        \MarsBattle\I18n\Translator::setCurrent(new \MarsBattle\I18n\Translator(\MarsBattle\I18n\Translator::defaultDirectory(), 'de'));
        parent::tearDown();
    }

    /**
     * Legt einen freigeschalteten Spieler an.
     *
     * @return array{user: int, sector: int}
     */
    protected function player(string $name = 'tester', bool $rich = true): array
    {
        $userId = $this->app->auth()->register($name, $name . '@mars.test', 'geheim123', 'geheim123', true);
        $this->app->auth()->activateUser($userId);
        $sectorId = $this->app->db->fetchInt('SELECT home_sector_id FROM users WHERE id = ?', [$userId]);
        if ($rich) {
            $this->setResources($sectorId, geld: 100_000_000, stahl: 1_000_000, wasser: 1_000_000, uran: 1_000_000);
            $this->setBuilding($sectorId, 'kaverne', 10, 2);
        }

        return ['user' => $userId, 'sector' => $sectorId];
    }

    protected function setResources(int $sectorId, float $geld = 0, float $stahl = 0, float $wasser = 0, float $uran = 0): void
    {
        $this->app->db->execute(
            'UPDATE sectors SET geld = ?, stahl = ?, wasser = ?, uran = ?, updated_at = ? WHERE id = ?',
            [$geld, $stahl, $wasser, $uran, $this->clock->now(), $sectorId],
        );
    }

    protected function setBuilding(int $sectorId, string $type, int $level, int $field): void
    {
        $this->app->db->execute('DELETE FROM buildings WHERE sector_id = ? AND type = ?', [$sectorId, $type]);
        $this->app->db->insert('buildings', ['sector_id' => $sectorId, 'type' => $type, 'level' => $level, 'field' => $field]);
    }

    protected function setUnits(int $sectorId, string $type, int $quantity): void
    {
        $this->app->db->execute('DELETE FROM units WHERE sector_id = ? AND type = ?', [$sectorId, $type]);
        $this->app->db->insert('units', ['sector_id' => $sectorId, 'type' => $type, 'quantity' => $quantity]);
    }

    /** Beginn (00:00 UTC) des ersten Tages ab START mit dem gewünschten Wetter. */
    protected function dayWithWeather(string $key): int
    {
        $day = intdiv(self::START, 86400) * 86400 + 86400;
        while ($this->app->catalog()->weatherAt($day)['key'] !== $key) {
            $day += 86400;
        }

        return $day;
    }

    /** Lässt Zeit vergehen und verarbeitet alle fälligen Ereignisse. */
    protected function travel(int $seconds): void
    {
        $this->clock->advance($seconds);
        $this->app->engine()->catchUp($this->clock->now());
    }

    /** @return array{geld: float, stahl: float, wasser: float, uran: float} */
    protected function stock(int $sectorId): array
    {
        $this->app->economy()->accrue($sectorId, $this->clock->now());

        return $this->app->economy()->stock($sectorId);
    }

    protected function cost(int $geld = 0, int $stahl = 0, int $wasser = 0): Cost
    {
        return new Cost(geld: $geld, stahl: $stahl, wasser: $wasser);
    }

    // ------------------------------------------------------------------ HTTP

    protected function loginAs(int $userId): void
    {
        $this->session->set('user_id', $userId);
        $this->session->set('last_seen', $this->clock->now());
    }

    private function kernel(): Kernel
    {
        return $this->kernel ??= Bootstrap::kernel($this->app);
    }

    protected function get(string $uri): Response
    {
        $path = (string) parse_url($uri, PHP_URL_PATH);
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $parsed);
        $query = [];
        foreach ($parsed as $key => $value) {
            $query[(string) $key] = $value;
        }
        $this->session->set('last_seen', $this->clock->now());

        return $this->kernel()->handle(new Request('GET', $path, $query, [], ['REMOTE_ADDR' => '127.0.0.1']));
    }

    /** @param array<string, mixed> $data */
    protected function post(string $path, array $data = [], bool $withToken = true, string $ip = '127.0.0.1'): Response
    {
        if ($withToken) {
            $data['_token'] = $this->session->csrfToken();
        }
        $this->session->set('last_seen', $this->clock->now());

        return $this->kernel()->handle(new Request('POST', $path, [], $data, ['REMOTE_ADDR' => $ip]));
    }

    /** Liest einen 64-stelligen Token aus dem Link in einer Mail. */
    protected function tokenFromMail(string $body, string $path): string
    {
        if (preg_match('#' . preg_quote($path, '#') . '([a-f0-9]{64})#', $body, $matches) !== 1) {
            self::fail('Kein Link "' . $path . '" in der Mail gefunden.');
        }

        return $matches[1];
    }

    /** @return list<string> */
    protected function flashes(string $type = 'error'): array
    {
        return array_values(array_map(
            static fn(array $f): string => $f['message'],
            array_filter($this->session->takeFlashes(), static fn(array $f): bool => $f['type'] === $type),
        ));
    }
}
