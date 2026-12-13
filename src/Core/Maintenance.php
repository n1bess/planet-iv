<?php

declare(strict_types=1);

namespace MarsBattle\Core;

/**
 * Wartungsmodus. Der Zustand liegt in einer kleinen JSON-Datei statt in der Datenbank, damit er
 * auch funktioniert, während die Datenbank migriert wird oder nicht erreichbar ist.
 *
 * - aktiv: alle Seiten antworten mit 503, Impressum und Regeln bleiben erreichbar, der Cronjob pausiert;
 *   wer den geheimen Zugangslink geöffnet hat, kann weiterspielen (z. B. zum Prüfen nach einem Update).
 * - angekündigt: ein Hinweis im Spiel weist auf die geplante Wartung hin.
 */
final class Maintenance
{
    public const string COOKIE = 'mb_wartung';
    private const int DEFAULT_RETRY_AFTER = 1800;

    public function __construct(private readonly string $file) {}

    public static function fromConfig(Config $config): self
    {
        $file = $config->get('MAINTENANCE_FILE', 'storage/maintenance.json');
        if (!str_starts_with($file, '/') && preg_match('/^[A-Za-z]:[\\\\\/]/', $file) !== 1) {
            $file = $config->projectRoot() . '/' . $file;
        }

        return new self($file);
    }

    /** @return array{active: bool, since: int|null, until: int|null, announced_at: int|null, message: string, token_hash: string} */
    public function state(): array
    {
        $raw = is_file($this->file) ? json_decode((string) file_get_contents($this->file), true) : null;
        $raw = is_array($raw) ? $raw : [];

        return [
            'active' => ($raw['active'] ?? false) === true,
            'since' => is_int($raw['since'] ?? null) ? $raw['since'] : null,
            'until' => is_int($raw['until'] ?? null) ? $raw['until'] : null,
            'announced_at' => is_int($raw['announced_at'] ?? null) ? $raw['announced_at'] : null,
            'message' => is_string($raw['message'] ?? null) ? $raw['message'] : '',
            'token_hash' => is_string($raw['token_hash'] ?? null) ? $raw['token_hash'] : '',
        ];
    }

    public function isActive(): bool
    {
        return $this->state()['active'];
    }

    /**
     * Schaltet den Wartungsmodus ein.
     *
     * @return string geheimer Zugangstoken (wird nur als Hash gespeichert)
     */
    public function enable(int $now, ?int $until, string $message): string
    {
        $token = bin2hex(random_bytes(32));
        $this->write([
            'active' => true,
            'since' => $now,
            'until' => $until,
            'announced_at' => null,
            'message' => trim($message),
            'token_hash' => hash('sha256', $token),
        ]);

        return $token;
    }

    /** Kündigt eine Wartung an, ohne das Spiel zu sperren. */
    public function announce(int $start, string $message): void
    {
        $this->write([
            'active' => false,
            'since' => null,
            'until' => null,
            'announced_at' => $start,
            'message' => trim($message),
            'token_hash' => '',
        ]);
    }

    public function disable(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function isValidToken(string $token): bool
    {
        $hash = $this->state()['token_hash'];

        return $hash !== '' && preg_match('/^[a-f0-9]{64}$/', $token) === 1 && hash_equals($hash, hash('sha256', $token));
    }

    /** Sekunden bis zum voraussichtlichen Ende (für den Retry-After-Header). */
    public function retryAfter(int $now): int
    {
        $until = $this->state()['until'];

        return $until !== null && $until > $now ? $until - $now : self::DEFAULT_RETRY_AFTER;
    }

    /**
     * Hinweis für die Kopfzeile: angekündigte Wartung (noch nicht begonnen) oder aktive Wartung,
     * die man per Zugangslink umgeht.
     *
     * @return array{type: 'announce'|'active', at: int|null, message: string}|null
     */
    public function notice(int $now): ?array
    {
        $state = $this->state();
        if ($state['active']) {
            return ['type' => 'active', 'at' => $state['until'], 'message' => $state['message']];
        }
        if ($state['announced_at'] !== null && $state['announced_at'] > $now) {
            return ['type' => 'announce', 'at' => $state['announced_at'], 'message' => $state['message']];
        }

        return null;
    }

    /** @param array<string, mixed> $state */
    private function write(array $state): void
    {
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            mkdir($dir, 0o775, true);
        }
        // Erst in eine temporäre Datei schreiben, dann umbenennen – nie halb geschriebene Zustände.
        $tmp = $this->file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        rename($tmp, $this->file);
    }
}
