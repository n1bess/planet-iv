<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Forschung in der Forschungskuppel. Technologien gelten für den ganzen Account;
 * es kann immer nur eine Technologie gleichzeitig erforscht werden.
 */
final class ResearchService
{
    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Economy $economy,
        private readonly SectorService $sectors,
        private readonly Clock $clock,
    ) {}

    /** @return array<string, int> */
    public function levels(int $userId): array
    {
        $levels = array_fill_keys($this->catalog->researchTypes(), 0);
        foreach ($this->db->fetchAll('SELECT type, level FROM research WHERE user_id = ?', [$userId]) as $row) {
            $levels[(string) $row['type']] = (int) $row['level'];
        }

        return $levels;
    }

    /** @return array<string, mixed>|null */
    public function current(int $userId): ?array
    {
        return $this->db->fetch("SELECT * FROM orders WHERE user_id = ? AND kind = 'research' LIMIT 1", [$userId]);
    }

    /** @param array<string, int> $levels */
    public function isUnlocked(string $type, array $levels): bool
    {
        return ($levels['grundlagenforschung'] ?? 0) >= $this->catalog->research($type)['requires'];
    }

    public function start(int $userId, int $sectorId, string $type): void
    {
        if (!$this->catalog->isResearch($type)) {
            throw new GameException('Diese Technologie gibt es nicht.');
        }

        $this->db->transaction(function () use ($userId, $sectorId, $type): void {
            $this->sectors->requireOwned($userId, $sectorId);
            if ($this->sectors->level($sectorId, 'forschungskuppel') < 1) {
                throw new GameException('In diesem Sektor steht keine Forschungskuppel.');
            }
            if ($this->current($userId) !== null) {
                throw new GameException('Es wird bereits eine Technologie erforscht.');
            }
            $levels = $this->levels($userId);
            if (!$this->isUnlocked($type, $levels)) {
                throw new GameException('Dafür wird Grundlagenforschung Stufe {level} benötigt.', [
                    'level' => $this->catalog->research($type)['requires'],
                ]);
            }
            $next = $levels[$type] + 1;
            $cost = $this->catalog->researchCost($type, $next) ?? throw new GameException('Die Technologie ist auf dem höchsten Stand.');

            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, $cost);
            $this->db->insert('orders', [
                'user_id' => $userId,
                'sector_id' => $sectorId,
                'kind' => 'research',
                'subject' => $type,
                'level' => $next,
                'started_at' => $now,
                'finishes_at' => $now + $cost->seconds,
                'points' => $this->catalog->pointsFor($cost),
            ]);
        });
    }
}
