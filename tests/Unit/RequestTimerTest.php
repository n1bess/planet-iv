<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Unit;

use MarsBattle\Core\RequestTimer;
use PHPUnit\Framework\TestCase;

final class RequestTimerTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/planetiv-timer-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        $files = glob($this->dir . '/*');
        array_map('unlink', $files === false ? [] : $files);
        rmdir($this->dir);
    }

    public function testFastRequestLeavesNoTrace(): void
    {
        $timer = new RequestTimer($this->dir, microtime(true));
        $timer->mark('handle');
        $timer->finish('GET', '/game', 200, 7);

        self::assertSame([], glob($this->dir . '/*'));
    }

    public function testSlowRequestIsLoggedWithPhasesAndDatabaseCounters(): void
    {
        $timer = new RequestTimer($this->dir, microtime(true) - 1.5);
        $timer->mark('handle');
        $timer->finish('POST', '/login', 303, 0);

        $entry = json_decode((string) file_get_contents($this->dir . '/requests-slow.log'), true);
        self::assertIsArray($entry);
        self::assertSame('/login', $entry['path']);
        self::assertGreaterThanOrEqual(1500, $entry['total_ms']);
        self::assertArrayHasKey('handle', $entry['phases_ms']);
        foreach (['db_ms', 'queries', 'commits', 'slowest_query', 'io_full_pct'] as $key) {
            self::assertArrayHasKey($key, $entry);
        }
    }
}
