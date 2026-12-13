<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Einheitenproduktion in Garnison, Rover-Werk, Raumhafen und Waffenwerk.
 *
 * Bestellt werden kann beliebig viel (bis zur Länge der Warteschlange). Jede Gebäudestufe bildet eine Einheit
 * gleichzeitig aus; weitere Einheiten warten und rücken nach. Jede Einheit ist ein eigener Auftrag mit
 * geplantem Beginn (started_at) und Ende (finishes_at). Bezahlt wird bei der Bestellung.
 */
final class UnitService
{
    /** Höchstens so viele Einheiten je Gebäude in Ausbildung und Warteschlange zusammen. */
    public const int QUEUE_MAX = 500;

    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Economy $economy,
        private readonly SectorService $sectors,
        private readonly Clock $clock,
    ) {}

    /** @return array<string, int> Einheitentyp => Anzahl im Sektor */
    public function inSector(int $sectorId): array
    {
        $units = array_fill_keys($this->catalog->unitTypes(), 0);
        foreach ($this->db->fetchAll('SELECT type, quantity FROM units WHERE sector_id = ?', [$sectorId]) as $row) {
            $units[(string) $row['type']] = (int) $row['quantity'];
        }

        return $units;
    }

    /** Alle Einheiten-Aufträge des Gebäudes (in Ausbildung und wartend). */
    public function busySlots(int $sectorId, string $building): int
    {
        return $this->db->fetchInt(
            "SELECT COUNT(*) FROM orders WHERE sector_id = ? AND kind = 'unit' AND category = ?",
            [$sectorId, $building],
        );
    }

    /** Einheiten, die gerade ausgebildet werden (nicht die wartenden). */
    public function inTraining(int $sectorId, string $building): int
    {
        return $this->db->fetchInt(
            "SELECT COUNT(*) FROM orders WHERE sector_id = ? AND kind = 'unit' AND category = ? AND started_at <= ?",
            [$sectorId, $building, $this->clock->now()],
        );
    }

    /**
     * Zeitpunkte, zu denen die Ausbildungsplätze des Gebäudes frei werden (je Stufe ein Platz).
     * Plätze, die von den übergebenen Aufträgen belegt sind, werden erst nach deren Ende frei.
     *
     * @param list<int> $finishes Endzeiten der bereits eingeplanten Aufträge
     * @return list<int>
     */
    private function slotTimes(array $finishes, int $slots, int $now): array
    {
        rsort($finishes);
        $times = [];
        for ($i = 0; $i < max(1, $slots); ++$i) {
            $times[] = max($now, $finishes[$i] ?? $now);
        }

        return $times;
    }

    /**
     * Platz, der als erster frei wird (bei Gleichstand der vordere).
     *
     * @param array<int, int> $times
     */
    private function earliestSlot(array $times): int
    {
        $best = 0;
        foreach ($times as $slot => $time) {
            if ($time < ($times[$best] ?? PHP_INT_MAX)) {
                $best = $slot;
            }
        }

        return $best;
    }

    /**
     * Plant die wartenden Einheiten eines Gebäudes neu ein – nach einem Abbruch (Lücken schließen) oder wenn
     * das Gebäude eine Stufe aufsteigt (mehr Plätze). Laufende Ausbildungen bleiben unverändert.
     */
    public function reschedule(int $sectorId, string $building, int $now): void
    {
        $level = $this->sectors->level($sectorId, $building);
        $running = array_map('intval', array_column($this->db->fetchAll(
            "SELECT finishes_at FROM orders WHERE sector_id = ? AND kind = 'unit' AND category = ? AND started_at <= ?",
            [$sectorId, $building, $now],
        ), 'finishes_at'));
        $times = $this->slotTimes($running, $level, $now);
        $waiting = $this->db->fetchAll(
            "SELECT id, started_at, finishes_at FROM orders WHERE sector_id = ? AND kind = 'unit' AND category = ? AND started_at > ?
             ORDER BY started_at, id",
            [$sectorId, $building, $now],
        );
        foreach ($waiting as $order) {
            $slot = $this->earliestSlot($times);
            $start = $times[$slot];
            $finish = $start + (int) $order['finishes_at'] - (int) $order['started_at'];
            $times[$slot] = $finish;
            $this->db->execute('UPDATE orders SET started_at = ?, finishes_at = ? WHERE id = ?', [$start, $finish, (int) $order['id']]);
        }
    }

    /**
     * Bricht alle wartenden (noch nicht begonnenen) Einheiten eines Typs in einem Sektor ab und erstattet
     * die Kosten vollständig. Laufende Ausbildungen bleiben bestehen.
     *
     * @return int Anzahl abgebrochener Einheiten
     */
    public function cancelQueue(int $userId, int $sectorId, string $type): int
    {
        if (!$this->catalog->isUnit($type)) {
            throw new GameException('Der Einheitentyp ist falsch.');
        }
        $unit = $this->catalog->unit($type);

        return $this->db->transaction(function () use ($userId, $sectorId, $type, $unit): int {
            $this->sectors->requireOwned($userId, $sectorId);
            $now = $this->clock->now();
            $count = $this->db->execute(
                "DELETE FROM orders WHERE user_id = ? AND sector_id = ? AND kind = 'unit' AND subject = ? AND started_at > ?",
                [$userId, $sectorId, $type, $now],
            );
            if ($count === 0) {
                throw new GameException('In der Warteschlange stehen keine Einheiten dieses Typs.');
            }
            $cost = $unit['cost'];
            $this->economy->accrue($sectorId, $now);
            $this->economy->credit($sectorId, $cost->geld * $count, $cost->stahl * $count, $cost->wasser * $count, $cost->uran * $count);
            $this->reschedule($sectorId, $unit['building'], $now);

            return $count;
        });
    }

    /** @return list<string> Einheiten, die das Gebäude auf seiner Stufe bauen kann */
    public function available(string $building, int $level): array
    {
        return array_values(array_filter(
            $this->catalog->unitsBuiltIn($building),
            fn(string $type): bool => $this->catalog->unit($type)['min_level'] <= $level,
        ));
    }

    /** @return int Anzahl tatsächlich in Auftrag gegebener Einheiten */
    public function order(int $userId, int $sectorId, string $type, int $quantity): int
    {
        if (!$this->catalog->isUnit($type)) {
            throw new GameException('Der Einheitentyp ist falsch.');
        }
        if ($quantity < 1) {
            throw new GameException('Bitte gib eine Anzahl von mindestens 1 an.');
        }
        $unit = $this->catalog->unit($type);

        return $this->db->transaction(function () use ($userId, $sectorId, $type, $quantity, $unit): int {
            $this->sectors->requireOwned($userId, $sectorId);
            $level = $this->sectors->level($sectorId, $unit['building']);
            if ($level < $unit['min_level']) {
                throw new GameException('{unit} erfordert {building} Stufe {level}.', [
                    'unit' => $unit['label'],
                    'building' => $this->catalog->buildingLabel($unit['building']),
                    'level' => $unit['min_level'],
                ]);
            }

            $free = self::QUEUE_MAX - $this->busySlots($sectorId, $unit['building']);
            if ($free <= 0) {
                throw new GameException('Die Warteschlange ist voll (höchstens {max} Einheiten).', ['max' => self::QUEUE_MAX]);
            }

            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $cost = $unit['cost'];
            // Je Stufe ein Ausbildungsplatz; neue Einheiten kommen an den Platz, der zuerst frei wird.
            $times = $this->slotTimes(array_map('intval', array_column($this->db->fetchAll(
                "SELECT finishes_at FROM orders WHERE sector_id = ? AND kind = 'unit' AND category = ?",
                [$sectorId, $unit['building']],
            ), 'finishes_at')), $level, $now);
            $ordered = 0;
            for ($i = 0; $i < min($quantity, $free); ++$i) {
                if (!$cost->isCoveredBy($this->economy->stock($sectorId))) {
                    break;
                }
                $this->economy->pay($sectorId, $cost);
                $slot = $this->earliestSlot($times);
                $start = $times[$slot];
                $times[$slot] = $start + $cost->seconds;
                $this->db->insert('orders', [
                    'user_id' => $userId,
                    'sector_id' => $sectorId,
                    'kind' => 'unit',
                    'subject' => $type,
                    'level' => 1,
                    'category' => $unit['building'],
                    'started_at' => $start,
                    'finishes_at' => $start + $cost->seconds,
                    'points' => $this->catalog->pointsFor($cost),
                    'military_points' => $unit['mp'],
                    'economy_points' => $unit['wp'],
                ]);
                ++$ordered;
            }

            if ($ordered === 0) {
                $this->economy->pay($sectorId, $cost); // wirft die passende Fehlermeldung
            }

            return $ordered;
        });
    }
}
