<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Operationen: Rohstofftransporte zu beliebigen Sektoren, Stationieren von
 * Einheiten in eigenen Sektoren und Angriffe auf fremde Sektoren.
 * Treibstoff ist Wasser.
 */
final class MovementService
{
    public const array KINDS = ['transport' => 'Transport', 'station' => 'Stationieren', 'attack' => 'Angriff', 'scout' => 'Aufklärung'];

    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Economy $economy,
        private readonly SectorService $sectors,
        private readonly UnitService $units,
        private readonly WorldService $world,
        private readonly GameEngine $engine,
        private readonly CombatService $combat,
        private readonly Clock $clock,
    ) {}

    /**
     * Berechnet eine Operation, ohne sie auszuführen (Vorschau).
     *
     * @param array<string, int> $units
     * @return array{distance: float, duration: int, fuel: int, capacity: int, attack: float, target: array<string, mixed>}
     */
    public function plan(int $userId, int $sectorId, int $x, int $y, string $kind, array $units): array
    {
        if (!array_key_exists($kind, self::KINDS)) {
            throw new GameException('Unbekannte Operation.');
        }
        $origin = $this->sectors->requireOwned($userId, $sectorId);
        $target = $this->sectors->findByCoordinates($x, $y);
        if ($target === null) {
            throw new GameException('An diesen Koordinaten liegt kein Sektor.');
        }
        if ((int) $target['id'] === $sectorId) {
            throw new GameException('Start und Ziel sind identisch.');
        }
        if ($kind === 'station' && (int) $target['user_id'] !== $userId) {
            throw new GameException('Einheiten können nur in eigenen Sektoren stationiert werden.');
        }
        if ($kind === 'attack') {
            $this->combat->assertAttackable($userId, $target);
        }
        if ($kind === 'scout' && (int) $target['user_id'] === $userId) {
            throw new GameException('Eigene Sektoren musst du nicht aufklären.');
        }

        $units = array_filter($units, static fn(int $q): bool => $q > 0);
        if ($units === []) {
            throw new GameException('Bitte wähle mindestens eine Einheit aus.');
        }

        $available = $this->units->inSector($sectorId);
        $research = $this->economy->researchLevels($userId);
        $weather = $this->world->weather();
        $grounded = $weather['grounds_air'] && !$this->catalog->canFlyInStorm($research);
        $onlyAir = true;
        $distance = WorldService::distance((int) $origin['x'], (int) $origin['y'], $x, $y);
        $slowest = 0;
        $fuel = 0.0;
        $capacity = 0;
        foreach ($units as $type => $quantity) {
            if (!$this->catalog->isUnit($type) || $this->catalog->unit($type)['speed'] <= 0) {
                throw new GameException('Diese Einheit kann den Sektor nicht verlassen.');
            }
            if (($available[$type] ?? 0) < $quantity) {
                throw new GameException('Es sind nicht genügend {unit} im Sektor.', ['unit' => $this->catalog->unitLabel($type)]);
            }
            $unit = $this->catalog->unit($type);
            if ($kind === 'scout' && !in_array('scout', $unit['traits'], true)) {
                throw new GameException('Für eine Aufklärung kannst du nur Rotordrohnen schicken.');
            }
            $isAir = in_array('air', $unit['traits'], true);
            $onlyAir = $onlyAir && $isAir;
            if ($isAir && $grounded) {
                throw new GameException('Bei {weather} können keine Flugeinheiten starten (ab Repulsorantrieb Stufe 5 möglich).', ['weather' => $weather['label']]);
            }
            $slowest = max($slowest, $unit['speed']);
            $fuel += $unit['fuel'] * $quantity * $distance;
            $capacity += $unit['cargo'] * $quantity;
        }

        $attack = $this->combat->attackStrength($userId, $units);
        if ($kind === 'attack' && $attack <= 0) {
            throw new GameException('Für einen Angriff brauchst du mindestens eine kampffähige Einheit.');
        }

        // Reisezeit: Wetter verlängert, Satellitennavigation (und bei reinen Flugoperationen
        // der Repulsorantrieb) verkürzt – höchstens um 60 %.
        $researchBonus = $this->catalog->researchEffect($research, 'travel') + ($onlyAir ? $this->catalog->researchEffect($research, 'air_travel') : 0);
        $modifier = (1 + $weather['travel_modifier'] / 100) * max(.4, 1 + $researchBonus / 100);
        $duration = max(1, (int) ceil($distance * $slowest * $modifier));
        $fuel *= max(.4, 1 + $this->catalog->researchEffect($research, 'fuel') / 100);

        return [
            'distance' => $distance,
            'duration' => $duration,
            'fuel' => (int) ceil($fuel),
            'capacity' => $capacity,
            'attack' => $attack,
            'target' => $target,
        ];
    }

    /**
     * @param array<string, int> $units
     * @param array{stahl: int, wasser: int, uran: int} $cargo
     */
    public function dispatch(int $userId, int $sectorId, int $x, int $y, string $kind, array $units, array $cargo): int
    {
        $cargo = array_map(static fn(int $amount): int => max(0, $amount), $cargo);

        return $this->db->transaction(function () use ($userId, $sectorId, $x, $y, $kind, $units, $cargo): int {
            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $plan = $this->plan($userId, $sectorId, $x, $y, $kind, $units);
            $units = array_filter($units, static fn(int $q): bool => $q > 0);

            if ($kind !== 'transport') {
                $cargo = ['stahl' => 0, 'wasser' => 0, 'uran' => 0];
            }
            $load = array_sum($cargo);
            if ($load > $plan['capacity']) {
                throw new GameException('Die Ladekapazität reicht nicht aus (maximal {amount}).', ['amount' => $plan['capacity']]);
            }
            if ($kind === 'transport' && $load === 0) {
                throw new GameException('Bitte gib an, welche Rohstoffe transportiert werden sollen.');
            }

            // Ladung und Treibstoff (Wasser) bezahlen.
            $this->economy->pay($sectorId, new Cost(
                stahl: $cargo['stahl'],
                wasser: $cargo['wasser'] + $plan['fuel'],
                uran: $cargo['uran'],
            ));

            foreach ($units as $type => $quantity) {
                $removed = $this->db->execute(
                    'UPDATE units SET quantity = quantity - ? WHERE sector_id = ? AND type = ? AND quantity >= ?',
                    [$quantity, $sectorId, $type, $quantity],
                );
                if ($removed !== 1) {
                    throw new GameException('Die Einheiten stehen nicht mehr zur Verfügung.');
                }
            }

            // Wer selbst angreift, verliert seinen Anfängerschutz.
            if ($kind === 'attack') {
                $this->db->execute('UPDATE users SET protected_until = NULL WHERE id = ?', [$userId]);
            }

            $origin = $this->sectors->requireOwned($userId, $sectorId);
            $movementId = $this->db->insert('movements', [
                'user_id' => $userId,
                'kind' => $kind,
                'origin_sector_id' => $sectorId,
                'target_sector_id' => (int) $plan['target']['id'],
                'origin_x' => (int) $origin['x'],
                'origin_y' => (int) $origin['y'],
                'target_x' => $x,
                'target_y' => $y,
                'departed_at' => $now,
                'arrives_at' => $now + $plan['duration'],
                'stahl' => $cargo['stahl'],
                'wasser' => $cargo['wasser'],
                'uran' => $cargo['uran'],
            ]);
            foreach ($units as $type => $quantity) {
                $this->db->insert('movement_units', ['movement_id' => $movementId, 'type' => $type, 'quantity' => $quantity]);
            }

            return $movementId;
        });
    }

    /**
     * Eigene Bewegungen, eingehende Lieferungen und – sofern im Zielsektor ein
     * Orbital-Relais steht – anrückende feindliche Angriffe. Was das Relais über einen
     * Angriff verrät, hängt von seiner Stufe ab (siehe "relay" in der Spielkonfiguration):
     * "relay_level", "assessment" (schwaecher|ebenbuertig|ueberlegen|null) und "show_units".
     *
     * @return list<array<string, mixed>>
     */
    public function forUser(int $userId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT m.*, o.name AS origin_name, t.name AS target_name, u.name AS owner_name,
                    (SELECT MAX(b.level) FROM buildings b WHERE b.sector_id = t.id AND b.type = 'relais') AS relay_level
             FROM movements m
             LEFT JOIN sectors o ON o.id = m.origin_sector_id
             LEFT JOIN sectors t ON t.id = m.target_sector_id
             JOIN users u ON u.id = m.user_id
             WHERE m.user_id = ?
                OR (t.user_id = ? AND m.kind = 'transport')
                OR (t.user_id = ? AND m.kind = 'attack'
                    AND EXISTS (SELECT 1 FROM buildings b WHERE b.sector_id = t.id AND b.type = 'relais'))
             ORDER BY m.arrives_at",
            [$userId, $userId, $userId],
        );
        $visible = [];
        $storm = $this->world->weather()['blinds_relay'];
        foreach ($rows as $row) {
            $row['units'] = $this->engine->movementUnits((int) $row['id']);
            $row['assessment'] = null;
            $row['show_units'] = true;
            if ((int) $row['user_id'] !== $userId && $row['kind'] === 'attack') {
                $level = (int) $row['relay_level'];
                // Im Staubsturm ist das Relais gestört, Angriffe nur mit Tunnelspähern bleiben unsichtbar –
                // beides erst ab den hohen Stufen nicht mehr.
                if ($storm && $level < $this->catalog->relayLevel('storm')) {
                    continue;
                }
                if ($this->allStealth($row['units']) && $level < $this->catalog->relayLevel('tunnel')) {
                    continue;
                }
                $row['show_units'] = $level >= $this->catalog->relayLevel('units');
                if ($level >= $this->catalog->relayLevel('assessment')) {
                    $row['assessment'] = $this->assess($row);
                }
            }
            $visible[] = $row;
        }

        return $visible;
    }

    /**
     * Lageeinschätzung des Relais: Angriffsstärke im Vergleich zur aktuellen Verteidigung des Zielsektors.
     *
     * @param array<string, mixed> $row
     * @return 'schwaecher'|'ebenbuertig'|'ueberlegen'
     */
    private function assess(array $row): string
    {
        /** @var array<string, int> $attackers */
        $attackers = $row['units'];
        $attack = $this->combat->attackStrength((int) $row['user_id'], $attackers);
        $defenderId = $this->db->fetchInt('SELECT user_id FROM sectors WHERE id = ?', [(int) $row['target_sector_id']]);
        $defenders = [];
        foreach ($this->units->inSector((int) $row['target_sector_id']) as $type => $quantity) {
            if ($quantity > 0 && $this->catalog->unit($type)['defense'] > 0) {
                $defenders[$type] = $quantity;
            }
        }
        $defense = $this->combat->defenseStrength($defenderId, $defenders);
        $margin = $this->catalog->relayLevel('assessment_margin') / 100;

        return match (true) {
            $defense <= 0 || $attack > $defense * (1 + $margin) => 'ueberlegen',
            $attack < $defense * (1 - $margin) => 'schwaecher',
            default => 'ebenbuertig',
        };
    }

    /** @param array<string, int> $units */
    private function allStealth(array $units): bool
    {
        foreach (array_keys($units) as $type) {
            if (!$this->catalog->unitHasTrait($type, 'stealth')) {
                return false;
            }
        }

        return $units !== [];
    }

    /** Ruft eine Operation auf dem Hinweg zurück. */
    public function recall(int $userId, int $movementId): void
    {
        $this->db->transaction(function () use ($userId, $movementId): void {
            $movement = $this->db->fetch(
                "SELECT * FROM movements WHERE id = ? AND user_id = ? AND kind IN ('transport', 'station', 'attack', 'scout')",
                [$movementId, $userId],
            );
            if ($movement === null) {
                throw new GameException('Diese Operation kann nicht zurückgerufen werden.');
            }
            $now = $this->clock->now();
            $travelled = max(1, $now - (int) $movement['departed_at']);

            $this->db->execute(
                "UPDATE movements SET kind = 'return', origin_sector_id = target_sector_id, target_sector_id = ?,
                    origin_x = target_x, origin_y = target_y, target_x = ?, target_y = ?, departed_at = ?, arrives_at = ?
                 WHERE id = ?",
                [
                    $movement['origin_sector_id'] === null ? null : (int) $movement['origin_sector_id'],
                    (int) $movement['origin_x'],
                    (int) $movement['origin_y'],
                    $now,
                    $now + $travelled,
                    $movementId,
                ],
            );
        });
    }
}
