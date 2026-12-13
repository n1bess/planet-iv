<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Aufgabenkette für den Einstieg: Der Spieler arbeitet die Aufgaben aus der
 * Konfiguration der Reihe nach ab und holt sich nach jeder erfüllten Aufgabe
 * eine Belohnung ab. Der Fortschritt steht in users.quest_step.
 */
final class QuestService
{
    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Economy $economy,
        private readonly SectorService $sectors,
        private readonly Clock $clock,
    ) {}

    /** @return list<array{title: string, text: string, condition: array{string, string, int}, reward: array<string, int>}> */
    public function all(): array
    {
        return $this->catalog->quests();
    }

    /**
     * Aktuelle Aufgabe mit Fortschritt oder null, wenn alle erledigt sind.
     *
     * @return array{step: int, total: int, title: string, text: string, reward: array<string, int>, current: int, target: int, done: bool}|null
     */
    public function current(int $userId): ?array
    {
        $step = $this->db->fetchInt('SELECT quest_step FROM users WHERE id = ?', [$userId]);
        $quests = $this->all();
        $quest = $quests[$step] ?? null;
        if ($quest === null) {
            return null;
        }
        [$kind, $type, $target] = $quest['condition'];
        $current = min($target, $this->progress($userId, $kind, $type));

        return [
            'step' => $step + 1,
            'total' => count($quests),
            'title' => $quest['title'],
            'text' => $quest['text'],
            'reward' => $quest['reward'],
            'current' => $current,
            'target' => $target,
            'done' => $current >= $target,
        ];
    }

    /** Holt die Belohnung der erfüllten Aufgabe ab und schreibt sie dem Sektor gut. */
    public function claim(int $userId, int $sectorId): string
    {
        return $this->db->transaction(function () use ($userId, $sectorId): string {
            $this->sectors->requireOwned($userId, $sectorId);
            $quest = $this->current($userId);
            if ($quest === null) {
                throw new GameException('Du hast bereits alle Aufgaben erledigt.');
            }
            if (!$quest['done']) {
                throw new GameException('Diese Aufgabe ist noch nicht erfüllt.');
            }
            // Nur einmal abholbar, auch bei doppelt abgeschickten Formularen.
            $advanced = $this->db->execute(
                'UPDATE users SET quest_step = quest_step + 1 WHERE id = ? AND quest_step = ?',
                [$userId, $quest['step'] - 1],
            );
            if ($advanced !== 1) {
                throw new GameException('Die Belohnung wurde bereits abgeholt.');
            }
            $reward = $quest['reward'];
            $this->economy->accrue($sectorId, $this->clock->now());
            $this->economy->credit($sectorId, $reward['geld'] ?? 0, $reward['stahl'] ?? 0, $reward['wasser'] ?? 0, $reward['uran'] ?? 0);

            return $quest['title'];
        });
    }

    private function progress(int $userId, string $kind, string $type): int
    {
        return match ($kind) {
            'building' => $this->db->fetchInt(
                'SELECT COALESCE(MAX(b.level), 0) FROM buildings b JOIN sectors s ON s.id = b.sector_id WHERE s.user_id = ? AND b.type = ?',
                [$userId, $type],
            ),
            'units' => $this->db->fetchInt(
                'SELECT COALESCE(SUM(u.quantity), 0) FROM units u JOIN sectors s ON s.id = u.sector_id WHERE s.user_id = ? AND u.type = ?',
                [$userId, $type],
            ),
            'research' => $this->db->fetchInt('SELECT COALESCE(MAX(level), 0) FROM research WHERE user_id = ? AND type = ?', [$userId, $type]),
            default => 0,
        };
    }
}
