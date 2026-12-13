<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Service\ServerStatus;
use MarsBattle\Tests\TestCase;

/** Serverlast mit nachgebildetem /proc- und cgroup-Baum wie auf Uberspace 8. */
final class ServerStatusTest extends TestCase
{
    private string $root;
    private string $slice;
    private ServerStatus $status;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . '/planetiv-server-' . bin2hex(random_bytes(4));
        $this->slice = $this->root . '/cgroup/user.slice/user-91234.slice';
        mkdir($this->root . '/proc/self', 0o777, true);
        mkdir($this->slice . '/session-1.scope', 0o777, true);
        file_put_contents($this->root . '/proc/self/cgroup', "0::/user.slice/user-91234.slice/session-1.scope\n");
        file_put_contents($this->root . '/proc/meminfo', "MemTotal:       16000000 kB\nMemFree:          800000 kB\nMemAvailable:    8000000 kB\n");
        file_put_contents($this->root . '/proc/cpuinfo', str_repeat("processor\t: 0\nmodel name\t: Test\n\n", 4));
        file_put_contents($this->slice . '/session-1.scope/cpu.stat', "usage_usec 1\n");
        file_put_contents($this->slice . '/cpu.max', "300000 100000\n");
        file_put_contents($this->slice . '/memory.current', "62914560\n");
        file_put_contents($this->slice . '/memory.max', "1572864000\n");
        file_put_contents($this->slice . '/memory.peak', "104857600\n");
        file_put_contents($this->slice . '/pids.current', "15\n");
        $this->cpuUsage(5_000_000, 2);

        $this->status = new ServerStatus($this->app->db, $this->root, $this->root . '/stats.json', $this->root . '/proc', $this->root . '/cgroup');
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->root);
        parent::tearDown();
    }

    private function cpuUsage(int $usec, int $throttled = 0): void
    {
        file_put_contents($this->slice . '/cpu.stat', "usage_usec {$usec}\nuser_usec 1\nnr_periods 9\nnr_throttled {$throttled}\nthrottled_usec 0\n");
    }

    public function testReadsTheAccountQuotaFromTheUserSlice(): void
    {
        $account = $this->status->account();

        self::assertNotNull($account);
        self::assertEqualsWithDelta(3.0, (float) $account['cpu_limit'], 0.001, 'cpu.max 300000/100000 = 3 Kerne');
        self::assertSame(62914560, $account['memory']);
        self::assertSame(1572864000, $account['memory_max']);
        self::assertSame(104857600, $account['memory_peak']);
        self::assertSame(2, $account['throttled']);
        self::assertSame(15, $account['pids']);

        $system = $this->status->system();
        self::assertSame(4, $system['cores']);
        self::assertSame(8000000 * 1024, $system['memory_available']);
    }

    public function testCpuUsageIsComputedBetweenTwoCronSamples(): void
    {
        $this->status->recordSample(1000);
        self::assertNull($this->status->history()[0]['cpu'], 'Der erste Messpunkt hat noch keinen Vergleich.');

        // 1,8 s CPU-Zeit in 60 s bei 3 Kernen = 1 % des Kontingents.
        $this->cpuUsage(5_000_000 + 1_800_000);
        $this->status->recordSample(1060);
        self::assertEqualsWithDelta(1.0, (float) $this->status->history()[1]['cpu'], 0.01);
        self::assertSame(1060, $this->status->game(1100)['last_tick']);

        for ($t = 1120; $t < 1120 + 70 * 60; $t += 60) {
            $this->status->recordSample($t);
        }
        self::assertCount(60, $this->status->history(), 'Nur die letzte Stunde wird aufbewahrt.');
    }

    public function testServerPageRendersForAdminsOnly(): void
    {
        ['user' => $admin] = $this->player('Serverchefin');
        ['user' => $player] = $this->player('Neugierig');
        $this->app->db->execute('UPDATE users SET role = 3 WHERE id = ?', [$admin]);

        $this->loginAs($player);
        self::assertSame(404, $this->get('/game/admin/server')->status);

        $this->loginAs($admin);
        $page = $this->get('/game/admin/server');
        self::assertSame(200, $page->status);
        self::assertStringContainsString('Kontingent dieses Accounts', $page->body);
        self::assertStringContainsString('Verlauf der letzten Stunde', $page->body);
        self::assertStringContainsString('Datenbank', $page->body);
    }
}
