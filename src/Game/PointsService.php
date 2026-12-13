<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Database;

/**
 * Punkte nach aktuellem Besitz (jeweils Kosten ÷ points_divisor):
 * - Wirtschaftspunkte: alle Gebäudestufen in allen Sektoren und alle Forschungsstufen,
 * - Militärpunkte: alle Einheiten und Anlagen, auch solche, die gerade unterwegs sind,
 * - Gesamtpunkte: Wirtschaft + Militär.
 *
 * Verluste senken die Punkte also wieder, und ein eroberter Sektor wechselt mit seinen Gebäuden den Besitzer.
 */
final class PointsService
{
    /** @var array<string, int> Punkte aller Stufen bis einschließlich der Stufe, Schlüssel "typ:stufe" */
    private array $buildingCache = [];

    /** @var array<string, int> */
    private array $researchCache = [];

    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
    ) {}

    /** @return array{economy: int, military: int, total: int} */
    public function calculate(int $userId): array
    {
        $economy = 0;
        $buildings = $this->db->fetchAll(
            'SELECT b.type, b.level FROM buildings b JOIN sectors s ON s.id = b.sector_id WHERE s.user_id = ?',
            [$userId],
        );
        foreach ($buildings as $row) {
            $economy += $this->buildingPoints((string) $row['type'], (int) $row['level']);
        }
        foreach ($this->db->fetchAll('SELECT type, level FROM research WHERE user_id = ?', [$userId]) as $row) {
            $economy += $this->researchPoints((string) $row['type'], (int) $row['level']);
        }

        $units = $this->db->fetchAll(
            'SELECT u.type, u.quantity FROM units u JOIN sectors s ON s.id = u.sector_id WHERE s.user_id = ? AND u.quantity > 0
             UNION ALL
             SELECT mu.type, mu.quantity FROM movement_units mu JOIN movements m ON m.id = mu.movement_id WHERE m.user_id = ? AND mu.quantity > 0',
            [$userId, $userId],
        );
        $military = 0;
        foreach ($units as $row) {
            $type = (string) $row['type'];
            if ($this->catalog->isUnit($type)) {
                $military += $this->catalog->pointsFor($this->catalog->unit($type)['cost']) * (int) $row['quantity'];
            }
        }

        return ['economy' => $economy, 'military' => $military, 'total' => $economy + $military];
    }

    public function recalculate(int $userId): void
    {
        $points = $this->calculate($userId);
        $this->db->execute(
            'UPDATE users SET points = ?, economy_points = ?, military_points = ? WHERE id = ?',
            [$points['total'], $points['economy'], $points['military'], $userId],
        );
    }

    /** @return int Anzahl neu berechneter Spieler */
    public function recalculateAll(): int
    {
        $ids = $this->db->fetchAll('SELECT id FROM users');
        foreach ($ids as $row) {
            $this->recalculate((int) $row['id']);
        }

        return count($ids);
    }

    private function buildingPoints(string $type, int $level): int
    {
        if (!$this->catalog->isBuilding($type)) {
            return 0;
        }
        $key = $type . ':' . $level;
        if (!isset($this->buildingCache[$key])) {
            $points = 0;
            for ($l = 1; $l <= $level; ++$l) {
                $cost = $this->catalog->buildingCost($type, $l);
                $points += $cost === null ? 0 : $this->catalog->pointsFor($cost);
            }
            $this->buildingCache[$key] = $points;
        }

        return $this->buildingCache[$key];
    }

    private function researchPoints(string $type, int $level): int
    {
        if (!$this->catalog->isResearch($type)) {
            return 0;
        }
        $key = $type . ':' . $level;
        if (!isset($this->researchCache[$key])) {
            $points = 0;
            for ($l = 1; $l <= $level; ++$l) {
                $cost = $this->catalog->researchCost($type, $l);
                $points += $cost === null ? 0 : $this->catalog->pointsFor($cost);
            }
            $this->researchCache[$key] = $points;
        }

        return $this->researchCache[$key];
    }
}
