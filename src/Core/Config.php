<?php

declare(strict_types=1);

namespace MarsBattle\Core;

/**
 * Anwendungskonfiguration aus Umgebungsvariablen bzw. einer .env-Datei.
 */
final class Config
{
    /** @param array<string, string> $values */
    private function __construct(private readonly array $values) {}

    public static function load(string $projectRoot): self
    {
        $values = [];
        $envFile = $projectRoot . '/.env';
        if (is_file($envFile)) {
            $values = self::parseEnvFile($envFile);
        }

        // Echte Umgebungsvariablen haben Vorrang vor der .env-Datei.
        foreach (getenv() as $key => $value) {
            $values[$key] = $value;
        }

        $values['PROJECT_ROOT'] = $projectRoot;

        return new self($values);
    }

    /** @param array<string, string> $values */
    public static function fromArray(array $values): self
    {
        return new self($values);
    }

    /** @return array<string, string> */
    private static function parseEnvFile(string $file): array
    {
        $values = [];
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (preg_match('/^(["\'])(.*)\1$/', $value, $matches) === 1) {
                $value = $matches[2];
            }
            $values[trim($key)] = $value;
        }

        return $values;
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->values[$key] ?? $default;
    }

    /** Eine https-Adresse aus der Konfiguration, sonst leer (ungültige Werte werden ignoriert). */
    public function httpsUrl(string $key): string
    {
        $url = trim($this->get($key));

        return str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
    }

    public function bool(string $key, bool $default = false): bool
    {
        if (!isset($this->values[$key])) {
            return $default;
        }

        return filter_var($this->values[$key], FILTER_VALIDATE_BOOL);
    }

    public function int(string $key, int $default = 0): int
    {
        return isset($this->values[$key]) ? (int) $this->values[$key] : $default;
    }

    public function projectRoot(): string
    {
        return $this->get('PROJECT_ROOT', dirname(__DIR__, 2));
    }

    public function isDebug(): bool
    {
        return $this->bool('APP_DEBUG');
    }

    public function isTesting(): bool
    {
        return $this->get('APP_ENV') === 'testing';
    }
}
