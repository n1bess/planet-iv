<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Database;

/**
 * Rohstoffwirtschaft eines Sektors: Produktionsraten, Energiebilanz,
 * Lagerkapazität, Gutschrift über die Zeit und atomare Abbuchung.
 *
 * Produktion wird "lazy" berechnet: Jeder Sektor merkt sich, bis wann
 * zuletzt abgerechnet wurde (updated_at). Vor jedem Lesen bzw. jeder Änderung
 * wird bis zum gewünschten Zeitpunkt nachgerechnet.
 */
final class Economy
{
    public const array STORABLE = ['stahl', 'wasser', 'uran'];

    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
    ) {}

    /** @return array<string, int> Gebäudetyp => Stufe */
    public function buildingLevels(int $sectorId): array
    {
        $levels = [];
        foreach ($this->db->fetchAll('SELECT type, level FROM buildings WHERE sector_id = ?', [$sectorId]) as $row) {
            $levels[(string) $row['type']] = (int) $row['level'];
        }

        return $levels;
    }

    /** @return array<string, int> Forschung => Stufe eines Spielers */
    public function researchLevels(int $userId): array
    {
        $levels = [];
        foreach ($this->db->fetchAll('SELECT type, level FROM research WHERE user_id = ?', [$userId]) as $row) {
            $levels[(string) $row['type']] = (int) $row['level'];
        }

        return $levels;
    }

    /**
     * Produktion pro Sekunde und Kennzahlen eines Sektors.
     *
     * @param array<string, int> $levels Gebäudestufen des Sektors
     * @param array<string, int> $research Forschungsstufen des Besitzers
     * @param int $weatherModifier Wettereinfluss auf die Förderung von Stahl, Wasser und Uran in %
     * @param int $solarPercent Leistung des Solarparks beim aktuellen Wetter in %
     * @return array{geld: float, stahl: float, wasser: float, uran: float, energy_percent: float,
     *               energy_production: int, energy_reactor: int, energy_solar: int, energy_demand: int, capacity: int}
     */
    public function rates(array $levels, bool $paused = false, array $research = [], int $weatherModifier = 0, int $solarPercent = 100): array
    {
        // Kernreaktor (Fusionstechnik erhöht seine Leistung) plus Solarpark (gleiche Tabelle, aber wetterabhängig).
        // Stufe 0 des Reaktors liefert eine Grundversorgung von 1 E.
        $reactor = (int) round(
            $this->catalog->productionRow($levels['reaktor'] ?? 0)['energie'] * (1 + $this->catalog->researchEffect($research, 'energy') / 100),
        );
        $solarLevel = $levels['solarpark'] ?? 0;
        $solar = $solarLevel > 0 ? (int) round($this->catalog->productionRow($solarLevel)['energie'] * max(0, $solarPercent) / 100) : 0;
        $energyProduction = $reactor + $solar;
        $energyDemand = 0;
        foreach ($levels as $type => $level) {
            if ($this->catalog->isBuilding($type)) {
                $energyDemand += $this->catalog->energyDemand($type, $level);
            }
        }
        $energyPercent = $energyDemand <= 0 ? 100.0 : min(100.0, $energyProduction * 100 / $energyDemand);
        $factor = $paused ? 0.0 : $energyPercent / 100;

        $rate = function (string $building, string $resource) use ($levels, $factor, $paused, $research, $weatherModifier): float {
            $level = $levels[$building] ?? 0;
            if ($level <= 0) {
                return 0.0;
            }
            $bonus = 1 + $this->catalog->researchEffect($research, 'production', $resource) / 100;
            $weather = in_array($resource, self::STORABLE, true) ? 1 + $weatherModifier / 100 : 1.0;

            // Die Kolonie-Zentrale hat eine eigene Versorgung: Credits fließen auch bei Energiemangel,
            // damit kein Spieler durch eine falsche Bau-Reihenfolge festhängt.
            $energy = $resource === 'geld' ? ($paused ? 0.0 : 1.0) : $factor;

            return $this->catalog->productionRow($level)[$resource] * $energy * $bonus * max(0.0, $weather);
        };

        return [
            'geld' => $rate('zentrale', 'geld'),
            'stahl' => $rate('schmelze', 'stahl'),
            'wasser' => $rate('eisbohrer', 'wasser'),
            'uran' => $rate('uranschacht', 'uran'),
            'energy_percent' => $energyPercent,
            'energy_production' => $energyProduction,
            'energy_reactor' => $reactor,
            'energy_solar' => $solar,
            'energy_demand' => $energyDemand,
            'capacity' => $this->catalog->productionRow($levels['kaverne'] ?? 0)['lagerkapa'],
        ];
    }

    /**
     * Rechnet die Produktion des Sektors bis $until ab. Weil das Wetter täglich
     * (UTC) wechselt und die Förderung beeinflusst, wird je Tag getrennt gerechnet.
     */
    public function accrue(int $sectorId, int $until): void
    {
        $sector = $this->db->fetch(
            'SELECT s.*, u.vacation_mode FROM sectors s JOIN users u ON u.id = s.user_id WHERE s.id = ?',
            [$sectorId],
        );
        if ($sector === null) {
            return;
        }

        $from = (int) $sector['updated_at'];
        if ($until <= $from) {
            return;
        }

        $levels = $this->buildingLevels($sectorId);
        $research = $this->researchLevels((int) $sector['user_id']);
        $paused = (int) $sector['vacation_mode'] === 1;

        $values = ['geld' => (float) $sector['geld']];
        $deposits = [];
        foreach (self::STORABLE as $resource) {
            $values[$resource] = (float) $sector[$resource];
            $deposits['deposit_' . $resource] = (float) $sector['deposit_' . $resource];
        }

        for ($t = $from; $t < $until; $t = $segmentEnd) {
            $segmentEnd = min($until, (intdiv($t, 86400) + 1) * 86400);
            $elapsed = $segmentEnd - $t;
            $weather = $this->catalog->weatherAt($t);
            $rates = $this->rates($levels, $paused, $research, $weather['production_modifier'], $weather['solar']);
            $capacity = (float) $rates['capacity'];
            $values['geld'] += $rates['geld'] * $elapsed;
            foreach (self::STORABLE as $resource) {
                // Aus dem Vorkommen wird voll gefördert; ist es erschöpft, läuft die Förderung mit
                // dem Restanteil weiter. Begrenzt wird beides durch die freie Lagerkapazität.
                $full = $rates[$resource] * $elapsed;
                $fromDeposit = min($full, max(0.0, $deposits['deposit_' . $resource]));
                $residual = ($full - $fromDeposit) * $this->catalog->residualMiningFactor();
                $produced = max(0.0, min($fromDeposit + $residual, $capacity - $values[$resource]));
                $values[$resource] += $produced;
                $deposits['deposit_' . $resource] -= min($fromDeposit, $produced);
            }
        }

        $this->db->execute(
            'UPDATE sectors SET geld = :geld, stahl = :stahl, wasser = :wasser, uran = :uran,
                deposit_stahl = :deposit_stahl, deposit_wasser = :deposit_wasser, deposit_uran = :deposit_uran,
                updated_at = :until
             WHERE id = :id AND updated_at = :previous',
            [...$values, ...$deposits, 'until' => $until, 'id' => $sectorId, 'previous' => $from],
        );
    }

    /** Rechnet alle Sektoren eines Spielers sowie seine Expansionspunkte ab. */
    public function accrueUser(int $userId, int $until): void
    {
        // Eine Transaktion für alle Sektoren: ein Abgleich mit der Platte statt einem je Sektor.
        $this->db->transaction(function () use ($userId, $until): void {
            foreach ($this->db->fetchAll('SELECT id FROM sectors WHERE user_id = ?', [$userId]) as $row) {
                $this->accrue((int) $row['id'], $until);
            }
            $this->accrueExpansionPoints($userId, $until);
        });
    }

    public function accrueExpansionPoints(int $userId, int $until): void
    {
        $user = $this->db->fetch('SELECT expansion_updated_at, vacation_mode FROM users WHERE id = ?', [$userId]);
        if ($user === null) {
            return;
        }
        $elapsed = $until - (int) $user['expansion_updated_at'];
        if ($elapsed <= 0) {
            return;
        }
        $gain = (int) $user['vacation_mode'] === 1 ? 0.0 : $this->expansionPerDay($userId) * $elapsed / 86400;

        $this->db->execute(
            'UPDATE users SET expansion_points = expansion_points + ?, expansion_updated_at = ? WHERE id = ?',
            [$gain, $until, $userId],
        );
    }

    /** Expansionspunkte pro Tag: ein Grundwert je Sektor plus der Bonus aller Habitatringe. */
    public function expansionPerDay(int $userId): float
    {
        $sectors = $this->db->fetchInt('SELECT COUNT(*) FROM sectors WHERE user_id = ?', [$userId]);
        $habitatLevels = $this->db->fetchInt(
            "SELECT COALESCE(SUM(b.level), 0) FROM buildings b JOIN sectors s ON s.id = b.sector_id WHERE s.user_id = ? AND b.type = 'habitatring'",
            [$userId],
        );

        return $sectors * $this->catalog->worldFloat('expansion_points_per_sector_per_day') + $this->habitatBonus($habitatLevels);
    }

    /** Zusätzliche EP pro Tag für Habitatringe mit zusammen $levels Stufen. */
    public function habitatBonus(int $levels): float
    {
        return $levels * $this->catalog->worldFloat('habitat_expansion_per_level');
    }

    /** @return array{geld: float, stahl: float, wasser: float, uran: float} */
    public function stock(int $sectorId): array
    {
        $row = $this->db->fetch('SELECT geld, stahl, wasser, uran FROM sectors WHERE id = ?', [$sectorId]);

        return [
            'geld' => (float) ($row['geld'] ?? 0),
            'stahl' => (float) ($row['stahl'] ?? 0),
            'wasser' => (float) ($row['wasser'] ?? 0),
            'uran' => (float) ($row['uran'] ?? 0),
        ];
    }

    /**
     * Bucht Kosten atomar ab. Schlägt fehl (GameException), wenn ein Rohstoff
     * nicht reicht – auch bei gleichzeitigen Anfragen kann nichts ins Minus gehen.
     */
    public function pay(int $sectorId, Cost $cost): void
    {
        // Positionsparameter, da MySQL benannte Parameter nicht mehrfach verwenden darf.
        $affected = $this->db->execute(
            'UPDATE sectors SET geld = geld - ?, stahl = stahl - ?, wasser = wasser - ?, uran = uran - ?
             WHERE id = ? AND geld >= ? AND stahl >= ? AND wasser >= ? AND uran >= ?',
            [
                $cost->geld, $cost->stahl, $cost->wasser, $cost->uran, $sectorId,
                $cost->geld, $cost->stahl, $cost->wasser, $cost->uran,
            ],
        );

        if ($affected !== 1) {
            $missing = $cost->missing($this->stock($sectorId));
            $labels = array_map(fn(string $r): string => $this->catalog->resources()[$r]['label'] ?? $r, $missing);
            if ($labels === []) {
                throw new GameException('Die Rohstoffe reichen nicht aus.');
            }

            throw new GameException('Zu wenig {resources}!', ['resources' => implode(t(' und '), $labels)]);
        }
    }

    /**
     * Schreibt Rohstoffe gut. Stahl, Wasser und Uran werden auf die
     * Lagerkapazität begrenzt; Überschuss verfällt (wie im Original).
     */
    /**
     * Lädt Rohstoffe in einem Sektor ab, normalerweise nur so viel, wie ins Lager passt.
     *
     * @param array{stahl: float, wasser: float, uran: float} $cargo
     * @return array{stahl: float, wasser: float, uran: float} tatsächlich abgeladene Mengen
     */
    public function deliver(int $sectorId, array $cargo, bool $ignoreCapacity = false): array
    {
        $capacity = $ignoreCapacity ? INF : (float) $this->rates($this->buildingLevels($sectorId))['capacity'];
        $current = $this->stock($sectorId);
        $delivered = [];
        foreach (self::STORABLE as $resource) {
            $delivered[$resource] = max(0.0, min($cargo[$resource], $capacity - $current[$resource]));
        }
        $this->db->execute(
            'UPDATE sectors SET stahl = stahl + ?, wasser = wasser + ?, uran = uran + ? WHERE id = ?',
            [$delivered['stahl'], $delivered['wasser'], $delivered['uran'], $sectorId],
        );

        return ['stahl' => $delivered['stahl'], 'wasser' => $delivered['wasser'], 'uran' => $delivered['uran']];
    }

    public function credit(int $sectorId, float $geld = 0, float $stahl = 0, float $wasser = 0, float $uran = 0): void
    {
        $capacity = (float) $this->rates($this->buildingLevels($sectorId))['capacity'];
        $current = $this->stock($sectorId);

        $this->db->execute(
            'UPDATE sectors SET geld = geld + :geld, stahl = :stahl, wasser = :wasser, uran = :uran WHERE id = :id',
            [
                'geld' => $geld,
                'stahl' => max($current['stahl'], min($capacity, $current['stahl'] + $stahl)),
                'wasser' => max($current['wasser'], min($capacity, $current['wasser'] + $wasser)),
                'uran' => max($current['uran'], min($capacity, $current['uran'] + $uran)),
                'id' => $sectorId,
            ],
        );
    }
}
