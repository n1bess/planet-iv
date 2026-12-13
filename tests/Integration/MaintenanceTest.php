<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Core\Imprint;
use MarsBattle\Core\Maintenance;
use MarsBattle\Http\MaintenanceGate;
use MarsBattle\Http\Request;
use MarsBattle\Http\Response;
use MarsBattle\Tests\TestCase;
use MarsBattle\View\View;

final class MaintenanceTest extends TestCase
{
    private Maintenance $maintenance;
    private MaintenanceGate $gate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->maintenance = $this->app->maintenance();
        $view = new View(dirname(__DIR__, 2) . '/templates');
        $view->share('imprint', new Imprint('Erika Musterfrau', 'Olympus-Mons-Weg 4', '12345 Tharsis', ''));
        $this->gate = new MaintenanceGate($this->maintenance, $this->session, $view);
    }

    protected function tearDown(): void
    {
        $this->maintenance->disable();
        parent::tearDown();
    }

    /**
     * @param array<string, string> $server
     * @param array<string, string> $cookies
     * @param array<string, string> $query
     */
    private function request(string $path, array $server = [], array $cookies = [], array $query = []): ?Response
    {
        return $this->gate->handle(new Request('GET', $path, $query, [], ['REMOTE_ADDR' => '127.0.0.1', ...$server], [], $cookies), $this->clock->now());
    }

    public function testGameRunsNormallyWithoutMaintenance(): void
    {
        self::assertNull($this->request('/game'));
    }

    public function testEveryPageAnswers503WithRetryAfter(): void
    {
        $this->maintenance->enable($this->clock->now(), $this->clock->now() + 600, 'Update auf Version 1.1');

        $response = $this->request('/game/map', ['HTTP_ACCEPT_LANGUAGE' => 'de-DE']);

        self::assertNotNull($response);
        self::assertSame(503, $response->status);
        self::assertSame('600', $response->headers['Retry-After']);
        self::assertArrayHasKey('Content-Security-Policy', $response->headers);
        self::assertStringContainsString('Wartungsarbeiten', $response->body);
        self::assertStringContainsString('Update auf Version 1.1', $response->body);
    }

    public function testMaintenancePageIsBilingual(): void
    {
        $this->maintenance->enable($this->clock->now(), null, '');

        $english = $this->request('/', ['HTTP_ACCEPT_LANGUAGE' => 'en-GB']);
        self::assertNotNull($english);
        self::assertStringContainsString('<html lang="en">', $english->body);
        self::assertStringContainsString('undergoing maintenance', $english->body);

        $switch = $this->request('/language/de', [], [], ['zurueck' => '/']);
        self::assertNotNull($switch);
        self::assertSame('/', $switch->headers['Location']);
        self::assertSame('de', $this->session->get('locale'));
    }

    public function testImprintAndRulesStayReachable(): void
    {
        $this->maintenance->enable($this->clock->now(), null, '');

        foreach (['/imprint' => 'Erika Musterfrau', '/rules' => 'Ein Account pro Person'] as $path => $text) {
            $response = $this->request($path, ['HTTP_ACCEPT_LANGUAGE' => 'de']);
            self::assertNotNull($response);
            self::assertSame(200, $response->status, $path);
            self::assertStringContainsString($text, $response->body);
        }
    }

    public function testAccessLinkLetsTheAdminIn(): void
    {
        $token = $this->maintenance->enable($this->clock->now(), null, '');

        $response = $this->request('/maintenance/access/' . $token);
        self::assertNotNull($response);
        self::assertSame('/game', $response->headers['Location']);
        self::assertStringStartsWith(Maintenance::COOKIE . '=' . $token . '; Path=/; HttpOnly', $response->headers['Set-Cookie']);

        self::assertNull($this->request('/game', [], [Maintenance::COOKIE => $token]), 'Mit Zugangs-Cookie läuft das Spiel normal.');
        self::assertSame(503, $this->request('/maintenance/access/' . str_repeat('a', 64))?->status, 'Falscher Token öffnet nichts.');
        self::assertSame(503, $this->request('/game', [], [Maintenance::COOKIE => str_repeat('b', 64)])?->status);

        $this->maintenance->disable();
        $newToken = $this->maintenance->enable($this->clock->now(), null, '');
        self::assertNotSame($token, $newToken);
        self::assertSame(503, $this->request('/game', [], [Maintenance::COOKIE => $token])?->status, 'Ein alter Zugang gilt nicht für die nächste Wartung.');
    }

    public function testAnnouncementIsShownInTheGame(): void
    {
        ['user' => $user] = $this->player('Ankuendigung');
        $this->loginAs($user);
        $this->maintenance->announce($this->clock->now() + 3600, 'Neue Einheiten');

        $html = $this->get('/game')->body;
        self::assertStringContainsString('Geplante Wartung', $html);
        self::assertStringContainsString('Neue Einheiten', $html);
        self::assertNull($this->request('/game'), 'Eine Ankündigung sperrt das Spiel noch nicht.');

        $this->clock->advance(3601);
        self::assertStringNotContainsString('Geplante Wartung', $this->get('/game')->body, 'Nach dem Termin verschwindet der Hinweis.');
    }

    public function testActiveMaintenanceIsShownToAdminsWithAccess(): void
    {
        ['user' => $user] = $this->player('Pruefer');
        $this->loginAs($user);
        $this->maintenance->enable($this->clock->now(), null, '');

        self::assertStringContainsString('Wartungsmodus aktiv', $this->get('/game')->body);
    }

    public function testCronTickPausesDuringMaintenance(): void
    {
        $file = sys_get_temp_dir() . '/mars-battle-console-' . bin2hex(random_bytes(4)) . '.json';
        (new Maintenance($file))->enable(time(), null, '');
        $root = dirname(__DIR__, 2);

        $process = proc_open(
            [PHP_BINARY, $root . '/bin/console', 'tick'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root,
            [...getenv(), 'MAINTENANCE_FILE' => $file, 'DB_DRIVER' => 'sqlite', 'DB_PATH' => ':memory:'],
        );
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        $exitCode = proc_close($process);
        @unlink($file);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('tick übersprungen', $output);
    }
}
