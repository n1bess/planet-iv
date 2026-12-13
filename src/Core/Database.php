<?php

declare(strict_types=1);

namespace MarsBattle\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Dünner Wrapper um PDO: ausschließlich Prepared Statements, typisierte Helfer
 * und Transaktionen. SQL-Strings werden nie mit Benutzereingaben zusammengesetzt.
 */
final class Database
{
    private int $transactionDepth = 0;

    /** Laufzeitmessung je Anfrage (siehe RequestTimer); die Zähler nutzen auch Tests. */
    public static int $queryNanos = 0;
    public static int $queryCount = 0;
    /** Bestätigte Schreibvorgänge: jeder kostet bei MariaDB einen Abgleich mit der Platte. */
    public static int $commitCount = 0;
    /** @var array{ms: float, sql: string}|null langsamste Abfrage über 200 ms */
    public static ?array $slowestQuery = null;

    public function __construct(private readonly PDO $pdo) {}

    public static function fromConfig(Config $config): self
    {
        $driver = $config->get('DB_DRIVER', 'sqlite');

        if ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config->get('DB_HOST', '127.0.0.1'),
                $config->int('DB_PORT', 3306),
                $config->get('DB_NAME', 'planet_iv'),
            );
            $pdo = new PDO($dsn, $config->get('DB_USER'), $config->get('DB_PASSWORD'), self::options());
            $pdo->exec("SET time_zone = '+00:00', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'");

            return new self($pdo);
        }

        $path = $config->get('DB_PATH', 'storage/database.sqlite');
        if ($path !== ':memory:' && !str_starts_with($path, '/') && preg_match('/^[A-Za-z]:[\\\\\/]/', $path) !== 1) {
            $path = $config->projectRoot() . '/' . $path;
        }

        return self::sqlite($path);
    }

    public static function sqlite(string $path): self
    {
        $pdo = new PDO('sqlite:' . $path, null, null, self::options());
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        if ($path !== ':memory:') {
            $pdo->exec('PRAGMA journal_mode = WAL');
        }

        return new self($pdo);
    }

    /** @return array<int, mixed> */
    private static function options(): array
    {
        return [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
    }

    public function driver(): string
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        return is_string($driver) ? $driver : 'unknown';
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** @param array<string|int, scalar|null> $params */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $started = hrtime(true);
        try {
            return $this->runStatement($sql, $params);
        } finally {
            $elapsed = hrtime(true) - $started;
            self::$queryNanos += $elapsed;
            ++self::$queryCount;
            if ($this->transactionDepth === 0 && preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $sql) === 1) {
                ++self::$commitCount;
            }
            if ($elapsed > 200_000_000 && ($elapsed / 1e6) > (self::$slowestQuery['ms'] ?? 0)) {
                self::$slowestQuery = ['ms' => round($elapsed / 1e6, 1), 'sql' => mb_substr(preg_replace('/\s+/', ' ', $sql) ?? $sql, 0, 120)];
            }
        }
    }

    /** @param array<string|int, scalar|null> $params */
    private function runStatement(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : ':' . ltrim($key, ':');
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($name, $value, $type);
        }
        $statement->execute();

        return $statement;
    }

    /**
     * @param array<string|int, scalar|null> $params
     * @return array<string, mixed>|null
     */
    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string|int, scalar|null> $params
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->run($sql, $params)->fetchAll();

        return $rows;
    }

    /** @param array<string|int, scalar|null> $params */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    /** @param array<string|int, scalar|null> $params */
    public function fetchInt(string $sql, array $params = []): int
    {
        $value = $this->fetchValue($sql, $params);

        return is_numeric($value) ? (int) $value : 0;
    }

    /** @param array<string|int, scalar|null> $params */
    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /** @param array<string, scalar|null> $values */
    public function insert(string $table, array $values): int
    {
        $this->assertIdentifier($table);
        $columns = array_keys($values);
        foreach ($columns as $column) {
            $this->assertIdentifier($column);
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', array_map(static fn(string $c): string => ':' . $c, $columns)),
        );
        $this->run($sql, $values);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Führt $callback in einer Transaktion aus. Verschachtelte Aufrufe laufen
     * in der äußeren Transaktion mit.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        if ($this->transactionDepth > 0) {
            ++$this->transactionDepth;
            try {
                return $callback();
            } finally {
                --$this->transactionDepth;
            }
        }

        $this->pdo->beginTransaction();
        $this->transactionDepth = 1;
        try {
            $result = $callback();
            $this->pdo->commit();
            ++self::$commitCount;

            return $result;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        } finally {
            $this->transactionDepth = 0;
        }
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[a-z_][a-z0-9_]*$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('Ungültiger SQL-Bezeichner: ' . $identifier);
        }
    }
}
