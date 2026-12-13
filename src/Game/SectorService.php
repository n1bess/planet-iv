<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Sektoren und ihre Gebäude: Gründung, Umbenennung, Bau, Upgrade und Abriss.
 */
final class SectorService
{
    public const int NAME_MAX = 25;

    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Economy $economy,
        private readonly Clock $clock,
        private readonly PointsService $points,
    ) {}

    // ----------------------------------------------------------------- Sektoren

    /** @return array<string, mixed> */
    public function requireOwned(int $userId, int $sectorId): array
    {
        $sector = $this->db->fetch('SELECT * FROM sectors WHERE id = ? AND user_id = ?', [$sectorId, $userId]);
        if ($sector === null) {
            throw new GameException('Dieser Sektor gehört dir nicht.');
        }

        return $sector;
    }

    /** @return array<string, mixed>|null */
    public function find(int $sectorId): ?array
    {
        return $this->db->fetch('SELECT * FROM sectors WHERE id = ?', [$sectorId]);
    }

    /** @return array<string, mixed>|null */
    public function findByCoordinates(int $x, int $y): ?array
    {
        return $this->db->fetch(
            'SELECT s.*, u.name AS owner_name, u.points AS owner_points, a.tag AS alliance_tag
             FROM sectors s JOIN users u ON u.id = s.user_id LEFT JOIN alliances a ON a.id = u.alliance_id
             WHERE s.x = ? AND s.y = ?',
            [$x, $y],
        );
    }

    /** @return list<array<string, mixed>> Sektoren eines Spielers inkl. Auftragsstatus */
    public function sectorsOf(int $userId): array
    {
        $sectors = $this->db->fetchAll('SELECT * FROM sectors WHERE user_id = ? ORDER BY id', [$userId]);
        $research = $this->db->fetchInt("SELECT COUNT(*) FROM orders WHERE user_id = ? AND kind = 'research'", [$userId]) > 0;

        foreach ($sectors as &$sector) {
            $counts = [];
            foreach ($this->db->fetchAll('SELECT kind, COUNT(*) AS n FROM orders WHERE sector_id = ? GROUP BY kind', [(int) $sector['id']]) as $row) {
                $counts[(string) $row['kind']] = (int) $row['n'];
            }
            $sector['building_active'] = ($counts['build'] ?? 0) > 0;
            $sector['upgrade_active'] = ($counts['upgrade'] ?? 0) > 0;
            $sector['unit_active'] = ($counts['unit'] ?? 0) > 0;
            $sector['research_active'] = $research;
        }

        return $sectors;
    }

    public function createStartSector(int $userId, ?string $name = null): int
    {
        // Standardname in der Sprache des Spielers.
        $language = (string) ($this->db->fetchValue('SELECT language FROM users WHERE id = ?', [$userId]) ?? 'de');
        $name ??= \MarsBattle\I18n\Translator::inLocale($language, static fn(): string => t('Hauptbasis'));
        [$x, $y] = $this->randomFreeCoordinates();
        $start = $this->catalog->world('start_resources');
        $start = is_array($start) ? $start : [];

        $sectorId = $this->createSector($userId, $name, $x, $y, [
            'geld' => (float) ($start['geld'] ?? 0),
            'stahl' => (float) ($start['stahl'] ?? 0),
            'wasser' => (float) ($start['wasser'] ?? 0),
            'uran' => (float) ($start['uran'] ?? 0),
        ]);

        $startBuilding = (string) $this->catalog->world('start_building');
        $this->db->insert('buildings', ['sector_id' => $sectorId, 'type' => $startBuilding, 'level' => 1, 'field' => 1]);

        return $sectorId;
    }

    /** @param array{geld: float, stahl: float, wasser: float, uran: float} $resources */
    private function createSector(int $userId, string $name, int $x, int $y, array $resources): int
    {
        $now = $this->clock->now();

        return $this->db->insert('sectors', [
            'user_id' => $userId,
            'name' => $name,
            'x' => $x,
            'y' => $y,
            ...$this->rollDeposits($x, $y),
            ...$resources,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Würfelt die Vorkommen eines Sektors aus: Grundmenge je Rohstoff mal Geländefaktor.
     *
     * @return array{deposit_stahl: float, deposit_wasser: float, deposit_uran: float}
     */
    public function rollDeposits(int $x, int $y): array
    {
        $terrain = WorldService::terrain($x, $y);
        $deposits = [];
        foreach (Economy::STORABLE as $resource) {
            [$min, $max] = $this->catalog->depositRange($resource);
            $deposits['deposit_' . $resource] = round(random_int($min, $max) * $this->catalog->terrainDepositFactor($terrain, $resource));
        }

        return ['deposit_stahl' => $deposits['deposit_stahl'], 'deposit_wasser' => $deposits['deposit_wasser'], 'deposit_uran' => $deposits['deposit_uran']];
    }

    /** @return array{int, int} */
    private function randomFreeCoordinates(): array
    {
        $size = $this->catalog->worldInt('size');
        for ($attempt = 0; $attempt < 500; ++$attempt) {
            $x = random_int(1, $size);
            $y = random_int(1, $size);
            if ($this->isFree($x, $y)) {
                return [$x, $y];
            }
        }
        for ($x = 1; $x <= $size; ++$x) {
            for ($y = 1; $y <= $size; ++$y) {
                if ($this->isFree($x, $y)) {
                    return [$x, $y];
                }
            }
        }

        throw new GameException('Der Mars ist vollständig besiedelt. Es gibt keinen freien Sektor mehr.');
    }

    public function isFree(int $x, int $y): bool
    {
        return $this->db->fetchInt('SELECT COUNT(*) FROM sectors WHERE x = ? AND y = ?', [$x, $y]) === 0
            && $this->db->fetchInt('SELECT COUNT(*) FROM spaceports WHERE x = ? AND y = ?', [$x, $y]) === 0;
    }

    public function rename(int $userId, int $sectorId, string $name): void
    {
        $name = $this->validateName($name);
        $this->requireOwned($userId, $sectorId);
        $this->db->execute('UPDATE sectors SET name = ? WHERE id = ? AND user_id = ?', [$name, $sectorId, $userId]);
    }

    private function validateName(string $name): string
    {
        $name = trim($name);
        $length = mb_strlen($name);
        if ($length < 1 || $length > self::NAME_MAX) {
            throw new GameException('Der Sektorname muss mindestens 1 Zeichen und darf maximal 25 Zeichen lang sein.');
        }

        return $name;
    }

    public function expansionCost(int $userId): int
    {
        $count = $this->db->fetchInt('SELECT COUNT(*) FROM sectors WHERE user_id = ?', [$userId]);

        return $this->catalog->worldInt('expansion_cost_factor') * $count * $count;
    }

    /** Gründet einen neuen Sektor mit Expansionspunkten. */
    public function found(int $userId, int $x, int $y, string $name): int
    {
        $name = $this->validateName($name);
        $size = $this->catalog->worldInt('size');
        if ($x < 1 || $y < 1 || $x > $size || $y > $size) {
            throw new GameException('Die Koordinaten müssen zwischen 1 und {max} liegen.', ['max' => $size]);
        }

        return $this->db->transaction(function () use ($userId, $x, $y, $name): int {
            if (!$this->isFree($x, $y)) {
                throw new GameException('Dieser Sektor ist bereits besiedelt.');
            }
            $now = $this->clock->now();
            $this->economy->accrueExpansionPoints($userId, $now);
            $cost = $this->expansionCost($userId);
            $paid = $this->db->execute(
                'UPDATE users SET expansion_points = expansion_points - ? WHERE id = ? AND expansion_points >= ?',
                [$cost, $userId, $cost],
            );
            if ($paid !== 1) {
                throw new GameException('Für eine Gründung benötigst du {points} Expansionspunkte.', ['points' => $cost]);
            }

            $sectorId = $this->createSector($userId, $name, $x, $y, ['geld' => 0.0, 'stahl' => 0.0, 'wasser' => 0.0, 'uran' => 0.0]);
            $this->db->insert('buildings', [
                'sector_id' => $sectorId,
                'type' => (string) $this->catalog->world('start_building'),
                'level' => 1,
                'field' => 1,
            ]);

            return $sectorId;
        });
    }

    // ----------------------------------------------------------------- Gebäude

    /** @return array<int, array{type: string, level: int, pending: bool}> Feld => Belegung */
    public function fields(int $sectorId): array
    {
        $fields = [];
        foreach ($this->db->fetchAll('SELECT type, level, field FROM buildings WHERE sector_id = ?', [$sectorId]) as $row) {
            $fields[(int) $row['field']] = ['type' => (string) $row['type'], 'level' => (int) $row['level'], 'pending' => false];
        }
        foreach ($this->db->fetchAll("SELECT subject, field FROM orders WHERE sector_id = ? AND kind = 'build'", [$sectorId]) as $row) {
            $fields[(int) $row['field']] = ['type' => (string) $row['subject'], 'level' => 0, 'pending' => true];
        }
        ksort($fields);

        return $fields;
    }

    public function level(int $sectorId, string $type): int
    {
        return $this->db->fetchInt('SELECT level FROM buildings WHERE sector_id = ? AND type = ?', [$sectorId, $type]);
    }

    /** @return array<string, mixed>|null */
    public function currentOrder(int $sectorId, string $kind): ?array
    {
        return $this->db->fetch('SELECT * FROM orders WHERE sector_id = ? AND kind = ? ORDER BY finishes_at LIMIT 1', [$sectorId, $kind]);
    }

    /** @return list<string> Gebäude, die im Sektor noch nicht stehen und nicht im Bau sind */
    public function buildable(int $sectorId): array
    {
        $taken = array_map(static fn(array $f): string => $f['type'], $this->fields($sectorId));

        return array_values(array_diff($this->catalog->buildingTypes(), $taken));
    }

    public function build(int $userId, int $sectorId, string $type, int $field): void
    {
        if (!$this->catalog->isBuilding($type)) {
            throw new GameException('Diesen Gebäudetyp gibt es nicht.');
        }
        $fieldCount = $this->catalog->worldInt('fields_per_sector');
        if ($field < 1 || $field > $fieldCount) {
            throw new GameException('Ungültiges Baufeld.');
        }

        $this->db->transaction(function () use ($userId, $sectorId, $type, $field): void {
            $this->requireOwned($userId, $sectorId);
            if ($this->currentOrder($sectorId, 'build') !== null) {
                throw new GameException('Du baust bereits!');
            }
            $fields = $this->fields($sectorId);
            if (isset($fields[$field])) {
                throw new GameException('Auf diesem Feld steht bereits ein Gebäude.');
            }
            if (!in_array($type, $this->buildable($sectorId), true)) {
                throw new GameException('Dieses Gebäude steht in diesem Sektor bereits.');
            }

            $cost = $this->catalog->buildingCost($type, 1) ?? throw new GameException('Für dieses Gebäude fehlen Baukosten.');
            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, $cost);

            $this->db->insert('orders', [
                'user_id' => $userId,
                'sector_id' => $sectorId,
                'kind' => 'build',
                'subject' => $type,
                'level' => 1,
                'field' => $field,
                'started_at' => $now,
                'finishes_at' => $now + $cost->seconds,
                'points' => $this->catalog->pointsFor($cost),
            ]);
        });
    }

    public function upgrade(int $userId, int $sectorId, string $type): void
    {
        if (!$this->catalog->isBuilding($type)) {
            throw new GameException('Diesen Gebäudetyp gibt es nicht.');
        }

        $this->db->transaction(function () use ($userId, $sectorId, $type): void {
            $this->requireOwned($userId, $sectorId);
            $level = $this->level($sectorId, $type);
            if ($level < 1) {
                throw new GameException('Das Gebäude wurde noch nicht errichtet!');
            }
            if ($this->currentOrder($sectorId, 'upgrade') !== null) {
                throw new GameException('Du hast schon ein Gebäudeupgrade in Auftrag gegeben.');
            }
            $cost = $this->catalog->buildingCost($type, $level + 1);
            if ($cost === null) {
                throw new GameException('Das Gebäude ist bereits vollständig ausgebaut.');
            }

            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, $cost);

            $this->db->insert('orders', [
                'user_id' => $userId,
                'sector_id' => $sectorId,
                'kind' => 'upgrade',
                'subject' => $type,
                'level' => $level + 1,
                'started_at' => $now,
                'finishes_at' => $now + $cost->seconds,
                'points' => $this->catalog->pointsFor($cost),
            ]);
        });
    }

    public function demolish(int $userId, int $sectorId, string $type): void
    {
        $this->db->transaction(function () use ($userId, $sectorId, $type): void {
            $this->requireOwned($userId, $sectorId);
            if ($this->level($sectorId, $type) < 1) {
                throw new GameException('Das Gebäude wurde noch nicht errichtet!');
            }
            if ($type === $this->catalog->world('start_building')) {
                throw new GameException('Die Kolonie-Zentrale ist das Herz des Sektors und kann nicht abgerissen werden.');
            }
            $upgrade = $this->currentOrder($sectorId, 'upgrade');
            if ($upgrade !== null && $upgrade['subject'] === $type) {
                throw new GameException('Während eines Upgrades kann das Gebäude nicht abgerissen werden.');
            }

            // Produktion bis jetzt mit dem alten Gebäudestand abrechnen.
            $this->economy->accrue($sectorId, $this->clock->now());
            $this->economy->accrueExpansionPoints($userId, $this->clock->now());
            $this->db->execute('DELETE FROM buildings WHERE sector_id = ? AND type = ?', [$sectorId, $type]);
            $this->points->recalculate($userId);
        });
    }
}
