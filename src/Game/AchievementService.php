<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Erfolge (Abzeichen). Zustands-Erfolge (Sektoren, Gebäude, Forschung …) werden bei check() geprüft,
 * Ereignis-Erfolge (Kampf, Handel) direkt beim Ereignis mit award() vergeben. Jeder Erfolg zählt nur einmal
 * und wird dem Spieler per Systemnachricht in seiner Sprache mitgeteilt.
 */
final class AchievementService
{
    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Messenger $messenger,
        private readonly Clock $clock,
    ) {}

    /** @return array<string, int> Erfolg => Zeitpunkt */
    public function earned(int $userId): array
    {
        $earned = [];
        foreach ($this->db->fetchAll('SELECT achievement, achieved_at FROM achievements WHERE user_id = ? ORDER BY achieved_at, achievement', [$userId]) as $row) {
            $earned[(string) $row['achievement']] = (int) $row['achieved_at'];
        }

        return $earned;
    }

    /**
     * Fortschritt der Zustands-Erfolge (Ereignis-Erfolge haben keinen Fortschritt).
     *
     * @return array<string, array{current: int, target: int}>
     */
    public function progress(int $userId): array
    {
        $values = $this->values($userId);
        $progress = [];
        foreach ($this->catalog->achievements() as $key => $achievement) {
            [$kind, $target] = $achievement['condition'];
            if ($kind === 'event') {
                continue;
            }
            $target = $this->target($kind, $target);
            $progress[$key] = ['current' => min($values[$kind] ?? 0, $target), 'target' => $target];
        }

        return $progress;
    }

    /**
     * Prüft alle Zustands-Erfolge und vergibt neu erreichte.
     *
     * @return list<string> neu vergebene Erfolge
     */
    public function check(int $userId): array
    {
        $earned = $this->earned($userId);
        $new = [];
        foreach ($this->progress($userId) as $key => $state) {
            if (!isset($earned[$key]) && $state['current'] >= $state['target'] && $this->award($userId, $key)) {
                $new[] = $key;
            }
        }

        return $new;
    }

    /** Vergibt einen Erfolg; false, wenn der Spieler ihn schon hat. */
    public function award(int $userId, string $key): bool
    {
        $achievements = $this->catalog->achievements();
        if (!isset($achievements[$key])
            || $this->db->fetchInt('SELECT COUNT(*) FROM achievements WHERE user_id = ? AND achievement = ?', [$userId, $key]) > 0) {
            return false;
        }
        $this->db->insert('achievements', ['user_id' => $userId, 'achievement' => $key, 'achieved_at' => $this->clock->now()]);
        $this->messenger->systemComposed($userId, function () use ($key): array {
            $achievement = $this->catalog->achievements()[$key];

            return [
                t('Neuer Erfolg: {name}', ['name' => $achievement['label']]),
                '[b]' . $achievement['label'] . '[/b] – ' . $achievement['description'] . "\n\n"
                    . t('Alle Abzeichen findest du unter „Erfolge“ und in deinem Profil.'),
            ];
        });

        return true;
    }

    private function target(string $kind, int $target): int
    {
        // quests mit Ziel 0 = die gesamte Aufgabenkette
        return $kind === 'quests' && $target === 0 ? count($this->catalog->quests()) : max(1, $target);
    }

    /** @return array<string, int> aktueller Wert je Bedingungsart */
    private function values(int $userId): array
    {
        $user = $this->db->fetch('SELECT quest_step, points, alliance_id FROM users WHERE id = ?', [$userId]) ?? [];
        // Architekt: alle Bauplätze eines Sektors bebaut (es gibt mehr Gebäude als Bauplätze).
        $fieldCount = $this->catalog->worldInt('fields_per_sector');
        $fullSectors = $this->db->fetchInt(
            'SELECT COUNT(*) FROM (SELECT b.sector_id FROM buildings b JOIN sectors s ON s.id = b.sector_id
             WHERE s.user_id = ? GROUP BY b.sector_id HAVING COUNT(DISTINCT b.field) >= ?) t',
            [$userId, $fieldCount],
        );

        return [
            'quests' => (int) ($user['quest_step'] ?? 0),
            'sectors' => $this->db->fetchInt('SELECT COUNT(*) FROM sectors WHERE user_id = ?', [$userId]),
            'building_level' => $this->db->fetchInt(
                'SELECT COALESCE(MAX(b.level), 0) FROM buildings b JOIN sectors s ON s.id = b.sector_id WHERE s.user_id = ?',
                [$userId],
            ),
            'all_buildings' => $fullSectors > 0 ? 1 : 0,
            'research' => $this->db->fetchInt('SELECT COALESCE(SUM(level), 0) FROM research WHERE user_id = ?', [$userId]),
            'units' => $this->db->fetchInt(
                'SELECT COALESCE(SUM(u.quantity), 0) FROM units u JOIN sectors s ON s.id = u.sector_id WHERE s.user_id = ?',
                [$userId],
            ),
            'points' => (int) ($user['points'] ?? 0),
            'alliance' => ($user['alliance_id'] ?? null) !== null ? 1 : 0,
        ];
    }
}
