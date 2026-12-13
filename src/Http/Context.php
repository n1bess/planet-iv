<?php

declare(strict_types=1);

namespace MarsBattle\Http;

use LogicException;

/**
 * Zustand einer Anfrage im Spiel: angemeldeter Spieler und aktiver Sektor.
 * Wird von der Auth-Middleware befüllt.
 */
final class Context
{
    /** @var array<string, mixed>|null */
    public ?array $user = null;

    /** @var array<string, mixed>|null */
    public ?array $sector = null;

    /** Pfad der aktuellen Anfrage – für die Markierung in der Navigation. */
    public string $path = '/';

    public function userId(): int
    {
        if ($this->user === null) {
            throw new LogicException('Kein Benutzer angemeldet.');
        }

        return (int) $this->user['id'];
    }

    public function sectorId(): int
    {
        if ($this->sector === null) {
            throw new LogicException('Kein aktiver Sektor.');
        }

        return (int) $this->sector['id'];
    }

    public function role(): int
    {
        return (int) ($this->user['role'] ?? 0);
    }
}
