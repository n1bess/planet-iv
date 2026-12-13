<?php

declare(strict_types=1);

namespace MarsBattle\Core;

/**
 * Misst, wo eine Anfrage ihre Zeit verbringt, und schreibt Anfragen ab einer Sekunde als JSON-Zeile
 * nach storage/logs/requests-slow.log – samt Datenbankzeit und Plattenauslastung des Servers.
 * Schnelle Anfragen kosten nur ein paar Zeitstempel und hinterlassen nichts.
 */
final class RequestTimer
{
    public const float SLOW_MS = 1000.0;

    /** @var array<string, float> Abschnitt => Millisekunden */
    private array $phases = [];
    private float $last;

    public function __construct(private readonly string $directory, private readonly float $start)
    {
        $this->last = $start;
    }

    /** Schließt den laufenden Abschnitt ab. */
    public function mark(string $phase): void
    {
        $now = microtime(true);
        $this->phases[$phase] = round(($now - $this->last) * 1000, 1);
        $this->last = $now;
    }

    public function finish(string $method, string $path, int $status, int $userId): void
    {
        $now = microtime(true);
        $total = ($now - $this->start) * 1000;
        if ($total < self::SLOW_MS) {
            return;
        }

        $requestStart = $_SERVER['REQUEST_TIME_FLOAT'] ?? null;
        $entry = [
            'at' => date('Y-m-d H:i:s', (int) $now),
            'method' => $method,
            'path' => $path,
            'status' => $status,
            'user' => $userId,
            'total_ms' => round($total, 1),
            // Zeit zwischen Annahme durch PHP-FPM und Start des Skripts
            'before_script_ms' => is_float($requestStart) ? round(($this->start - $requestStart) * 1000, 1) : null,
            'phases_ms' => $this->phases,
            'db_ms' => round(Database::$queryNanos / 1e6, 1),
            'queries' => Database::$queryCount,
            'commits' => Database::$commitCount,
            'slowest_query' => Database::$slowestQuery,
            'worker_age_s' => self::workerAge(),
            'load' => function_exists('sys_getloadavg') ? sys_getloadavg() : null,
            // Anteil der Zeit, in der alle Prozesse des Servers auf die Platte warteten (10 s / 60 s / 300 s)
            'io_full_pct' => self::ioPressure(),
        ];
        @file_put_contents($this->directory . '/requests-slow.log', json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    }

    /** Alter des PHP-Prozesses in Sekunden (nur Linux): zeigt, ob ein frisch gestarteter Worker antwortet. */
    private static function workerAge(): ?float
    {
        $stat = @file_get_contents('/proc/self/stat');
        $uptime = @file_get_contents('/proc/uptime');
        if ($stat === false || $uptime === false) {
            return null;
        }
        $fields = explode(' ', substr($stat, (int) strrpos($stat, ')') + 2));
        $ticks = (int) ($fields[19] ?? 0); // Feld 22 „starttime“, gezählt ab Feld 3
        if ($ticks <= 0) {
            return null;
        }

        return round((float) $uptime - $ticks / 100, 1);
    }

    /** @return list<float>|null avg10, avg60, avg300 aus /proc/pressure/io (Zeile „full“), nur Linux */
    private static function ioPressure(): ?array
    {
        $pressure = @file_get_contents('/proc/pressure/io');
        if ($pressure === false || preg_match('/^full avg10=([\d.]+) avg60=([\d.]+) avg300=([\d.]+)/m', $pressure, $m) !== 1) {
            return null;
        }

        return [(float) $m[1], (float) $m[2], (float) $m[3]];
    }
}
