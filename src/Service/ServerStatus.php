<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Database;

/**
 * Serverlast für die Adminkonsole. Liest – wo vorhanden – die Grenzen und den Verbrauch des eigenen Kontingents
 * aus der Linux-cgroup (bei Uberspace: CPU-Kerne und Arbeitsspeicher je Account), dazu Systemlast, Speicherplatz,
 * Datenbank, PHP und Spielbetrieb. Was auf einem System nicht verfügbar ist (z. B. lokal unter Windows), ist null.
 *
 * Die CPU-Auslastung ergibt sich nur aus der Differenz zweier Messungen; deshalb schreibt der Cronjob (tick)
 * jede Minute einen Messpunkt in eine kleine JSON-Datei (letzte Stunde).
 */
final class ServerStatus
{
    private const int HISTORY = 60;

    public function __construct(
        private readonly Database $db,
        private readonly string $projectRoot,
        private readonly string $statsFile,
        private readonly string $procRoot = '/proc',
        private readonly string $cgroupRoot = '/sys/fs/cgroup',
    ) {}

    /**
     * Kontingent des eigenen Accounts aus der cgroup (v2).
     *
     * @return array{cpu_limit: float|null, cpu_usage_usec: int, throttled: int, memory: int, memory_max: int|null, memory_peak: int|null, pids: int|null}|null
     */
    public function account(): ?array
    {
        $dir = $this->cgroupDir();
        if ($dir === null) {
            return null;
        }
        $cpuStat = $this->keyValues($dir . '/cpu.stat');
        $cpuMax = explode(' ', (string) preg_replace('/\s+/', ' ', trim((string) @file_get_contents($dir . '/cpu.max'))));
        $memoryMax = trim((string) @file_get_contents($dir . '/memory.max'));
        $peak = @file_get_contents($dir . '/memory.peak');
        $pids = @file_get_contents($dir . '/pids.current');

        return [
            'cpu_limit' => isset($cpuMax[0], $cpuMax[1]) && is_numeric($cpuMax[0]) && (int) $cpuMax[1] > 0 ? (int) $cpuMax[0] / (int) $cpuMax[1] : null,
            'cpu_usage_usec' => $cpuStat['usage_usec'] ?? 0,
            'throttled' => $cpuStat['nr_throttled'] ?? 0,
            'memory' => (int) trim((string) @file_get_contents($dir . '/memory.current')),
            'memory_max' => is_numeric($memoryMax) ? (int) $memoryMax : null,
            'memory_peak' => $peak !== false ? (int) trim($peak) : null,
            'pids' => $pids !== false ? (int) trim($pids) : null,
        ];
    }

    /** @return array{load: array{float, float, float}|null, cores: int|null, memory_total: int|null, memory_available: int|null} */
    public function system(): array
    {
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        $cpuinfo = @file_get_contents($this->procRoot . '/cpuinfo');
        $meminfo = $this->keyValues($this->procRoot . '/meminfo', ':');

        return [
            'load' => is_array($load) && count($load) === 3 ? [$load[0], $load[1], $load[2]] : null,
            'cores' => $cpuinfo !== false ? max(1, substr_count($cpuinfo, "processor\t")) : null,
            'memory_total' => isset($meminfo['MemTotal']) ? $meminfo['MemTotal'] * 1024 : null,
            'memory_available' => isset($meminfo['MemAvailable']) ? $meminfo['MemAvailable'] * 1024 : null,
        ];
    }

    /** @return array{disk_free: int|null, disk_total: int|null, uploads: int, logs: int, database: int|null} */
    public function storage(): array
    {
        $free = @disk_free_space($this->projectRoot);
        $total = @disk_total_space($this->projectRoot);

        return [
            'disk_free' => $free !== false ? (int) $free : null,
            'disk_total' => $total !== false ? (int) $total : null,
            'uploads' => $this->directorySize($this->projectRoot . '/public/uploads'),
            'logs' => $this->directorySize($this->projectRoot . '/storage/logs'),
            'database' => $this->databaseSize(),
        ];
    }

    /** @return array{driver: string, version: string, ping_ms: float, tables: array<string, int>} */
    public function database(): array
    {
        $start = hrtime(true);
        $this->db->fetchValue('SELECT 1');
        $ping = (hrtime(true) - $start) / 1e6;
        $driver = $this->db->driver();
        $version = (string) $this->db->fetchValue($driver === 'mysql' ? 'SELECT VERSION()' : 'SELECT sqlite_version()');
        $tables = [];
        foreach (['users', 'sectors', 'buildings', 'units', 'movements', 'orders', 'messages', 'forum_posts', 'alliance_log', 'admin_log'] as $table) {
            $tables[$table] = $this->db->fetchInt('SELECT COUNT(*) FROM ' . $table);
        }

        return ['driver' => $driver, 'version' => $version, 'ping_ms' => $ping, 'tables' => $tables];
    }

    /** @return array{version: string, memory_limit: string, request_peak: int, opcache: array{enabled: bool, hit_rate: float|null, memory_used: int|null}} */
    public function php(): array
    {
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        $stats = is_array($opcache) ? ($opcache['opcache_statistics'] ?? []) : [];

        return [
            'version' => PHP_VERSION,
            'memory_limit' => (string) ini_get('memory_limit'),
            'request_peak' => memory_get_peak_usage(true),
            'opcache' => [
                'enabled' => is_array($opcache) && ($opcache['opcache_enabled'] ?? false) === true,
                'hit_rate' => isset($stats['opcache_hit_rate']) ? (float) $stats['opcache_hit_rate'] : null,
                'memory_used' => is_array($opcache) && isset($opcache['memory_usage']['used_memory']) ? (int) $opcache['memory_usage']['used_memory'] : null,
            ],
        ];
    }

    /** @return array{last_tick: int|null, due_orders: int, due_movements: int, movements: int, orders: int} */
    public function game(int $now): array
    {
        $history = $this->history();
        $last = $history === [] ? null : $history[count($history) - 1]['t'];

        return [
            'last_tick' => $last,
            'due_orders' => $this->db->fetchInt('SELECT COUNT(*) FROM orders WHERE finishes_at <= ?', [$now]),
            'due_movements' => $this->db->fetchInt('SELECT COUNT(*) FROM movements WHERE arrives_at <= ?', [$now]),
            'movements' => $this->db->fetchInt('SELECT COUNT(*) FROM movements'),
            'orders' => $this->db->fetchInt('SELECT COUNT(*) FROM orders'),
        ];
    }

    /** @return list<array{t: int, cpu: float|null, memory: int|null, load: float|null, usage: int|null}> Messpunkte, ältester zuerst */
    public function history(): array
    {
        $raw = is_file($this->statsFile) ? json_decode((string) file_get_contents($this->statsFile), true) : null;
        if (!is_array($raw)) {
            return [];
        }
        $samples = [];
        foreach ($raw as $row) {
            if (is_array($row) && is_int($row['t'] ?? null)) {
                $samples[] = [
                    't' => $row['t'],
                    'cpu' => is_numeric($row['cpu'] ?? null) ? (float) $row['cpu'] : null,
                    'memory' => is_int($row['memory'] ?? null) ? $row['memory'] : null,
                    'load' => is_numeric($row['load'] ?? null) ? (float) $row['load'] : null,
                    'usage' => is_int($row['usage'] ?? null) ? $row['usage'] : null,
                ];
            }
        }

        return $samples;
    }

    /**
     * Messpunkt für den Verlauf (vom Cronjob jede Minute aufgerufen). CPU in Prozent des Kontingents seit der
     * letzten Messung.
     */
    public function recordSample(int $now): void
    {
        $account = $this->account();
        $system = $this->system();
        $history = $this->history();
        $previous = $history === [] ? null : $history[count($history) - 1];

        $cpu = null;
        if ($account !== null && $previous !== null && $previous['usage'] !== null && $now > $previous['t']) {
            $cores = $account['cpu_limit'] ?? (float) ($system['cores'] ?? 1);
            $usedSeconds = max(0, $account['cpu_usage_usec'] - $previous['usage']) / 1e6;
            $cpu = round(min(100.0, $usedSeconds / (($now - $previous['t']) * max(0.01, $cores)) * 100), 1);
        }
        $history[] = [
            't' => $now,
            'cpu' => $cpu,
            'memory' => $account['memory'] ?? null,
            'load' => $system['load'][0] ?? null,
            'usage' => $account['cpu_usage_usec'] ?? null,
        ];
        $history = array_slice($history, -self::HISTORY);

        $dir = dirname($this->statsFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0o775, true);
        }
        $tmp = $this->statsFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, json_encode($history, JSON_THROW_ON_ERROR));
        rename($tmp, $this->statsFile);
    }

    /** Verzeichnis der cgroup des Accounts (bei Uberspace: user-<uid>.slice mit den Grenzen). */
    private function cgroupDir(): ?string
    {
        // Direkt über die Benutzer-ID – so stimmt es auch im Cronjob, der in einer anderen cgroup läuft.
        $uid = function_exists('posix_getuid') ? posix_getuid() : getmyuid();
        $byUid = $this->cgroupRoot . '/user.slice/user-' . (int) $uid . '.slice';
        if (is_file($byUid . '/cpu.stat')) {
            return $byUid;
        }
        $self = @file_get_contents($this->procRoot . '/self/cgroup');
        if ($self === false || preg_match('/^0::(\S+)$/m', $self, $m) !== 1) {
            return null;
        }
        $path = $m[1];
        // Vom eigenen Prozess aufwärts bis zur Slice des Benutzers, dort gelten die Grenzen des Accounts.
        while ($path !== '/' && $path !== '' && $path !== '.') {
            if (preg_match('#/user-\d+\.slice$#', $path) === 1 && is_file($this->cgroupRoot . $path . '/cpu.stat')) {
                return $this->cgroupRoot . $path;
            }
            $path = dirname($path);
        }
        $direct = $this->cgroupRoot . $m[1];

        return is_file($direct . '/cpu.stat') ? $direct : null;
    }

    /**
     * @param non-empty-string $separator
     * @return array<string, int>
     */
    private function keyValues(string $file, string $separator = ' '): array
    {
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $values = [];
        foreach ($lines === false ? [] : $lines as $line) {
            $parts = explode($separator, $line, 2);
            if (count($parts) === 2 && preg_match('/(\d+)/', $parts[1], $number) === 1) {
                $values[trim($parts[0])] = (int) $number[1];
            }
        }

        return $values;
    }

    private function directorySize(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $size = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile()) {
                $size += $file->getSize();
            }
        }

        return $size;
    }

    private function databaseSize(): ?int
    {
        if ($this->db->driver() === 'mysql') {
            $size = $this->db->fetchValue('SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE table_schema = DATABASE()');

            return is_numeric($size) ? (int) $size : null;
        }
        $pages = $this->db->fetchInt('PRAGMA page_count');
        $pageSize = $this->db->fetchInt('PRAGMA page_size');

        return $pages * $pageSize;
    }
}
