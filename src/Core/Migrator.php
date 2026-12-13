<?php

declare(strict_types=1);

namespace MarsBattle\Core;

/**
 * Spielt die SQL-Dateien aus database/migrations in Dateinamen-Reihenfolge ein
 * und merkt sich, welche bereits ausgeführt wurden.
 */
final class Migrator
{
    public function __construct(
        private readonly Database $db,
        private readonly string $directory,
    ) {}

    /** @return list<string> Namen der neu eingespielten Migrationen */
    public function migrate(): array
    {
        $this->db->run(
            'CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at BIGINT NOT NULL)'
            . $this->tableOptions(),
        );

        $applied = array_map(
            static fn(array $row): string => (string) $row['version'],
            $this->db->fetchAll('SELECT version FROM schema_migrations'),
        );

        // SQL-Dateien für Schemaänderungen, PHP-Dateien (geben eine Funktion zurück) für
        // Datenmigrationen, die Spiellogik brauchen – beide in Dateinamen-Reihenfolge.
        $files = [];
        foreach (['sql', 'php'] as $extension) {
            $found = glob($this->directory . '/*.' . $extension);
            $files = [...$files, ...($found === false ? [] : $found)];
        }
        usort($files, static fn(string $a, string $b): int => strcmp(basename($a), basename($b)));

        $new = [];
        foreach ($files as $file) {
            $version = (string) preg_replace('/\.(sql|php)$/', '', basename($file));
            if (in_array($version, $applied, true)) {
                continue;
            }

            if (str_ends_with($file, '.php')) {
                $migration = require $file;
                if (!is_callable($migration)) {
                    throw new \RuntimeException('Die Migration ' . $version . ' muss eine Funktion zurückgeben.');
                }
                $migration($this->db);
            } else {
                $sql = (string) file_get_contents($file);
                // MySQL führt DDL nicht transaktional aus; Statements einzeln ausführen.
                foreach ($this->statements($sql) as $statement) {
                    $this->db->pdo()->exec($statement);
                }
            }
            $this->db->insert('schema_migrations', ['version' => $version, 'applied_at' => time()]);
            $new[] = $version;
        }

        return $new;
    }

    /** @return list<string> */
    private function statements(string $sql): array
    {
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
        $sql = strtr($sql, [
            '{id}' => $this->db->driver() === 'mysql'
                ? 'BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY'
                : 'INTEGER PRIMARY KEY AUTOINCREMENT',
            '{table}' => $this->tableOptions(),
        ]);

        return array_values(array_filter(
            array_map('trim', explode(";\n", str_replace("\r\n", "\n", $sql . "\n"))),
            static fn(string $statement): bool => $statement !== '',
        ));
    }

    private function tableOptions(): string
    {
        return $this->db->driver() === 'mysql'
            ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            : '';
    }
}
