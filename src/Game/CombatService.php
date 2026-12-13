<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Kampfsystem: Angriffe auf fremde Sektoren und deren Übernahme.
 *
 * Ablauf beim Eintreffen eines Angriffs:
 *  1. Angriffsstärke = Σ Angriff × Anzahl der Angreifer (+5 % je Stufe „Munition“)
 *     Verteidigungsstärke = Σ Verteidigung × Anzahl aller Einheiten und Anlagen im
 *     Zielsektor (+5 % je Stufe „Panzerung“ des Verteidigers)
 *  2. Die höhere Stärke gewinnt, bei Gleichstand der Verteidiger.
 *  3. Der Verlierer verliert alle beteiligten Einheiten, der Sieger den Anteil
 *     (Stärke Verlierer / Stärke Sieger) ^ 1,5. Minen und Angriffsraketen werden
 *     immer verbraucht.
 *  4. Gewinnt der Angreifer, übernimmt er den Sektor samt Gebäuden und Lager.
 *     Überlebende Angreifer kehren automatisch zurück.
 */
final class CombatService
{
    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Economy $economy,
        private readonly SectorService $sectors,
        private readonly Messenger $messenger,
        private readonly Clock $clock,
        private readonly AchievementService $achievements,
    ) {}

    public function protectionSeconds(): int
    {
        return (int) round($this->catalog->combatFloat('newbie_protection_hours') * 3600);
    }

    /**
     * Prüft, ob der Sektor angegriffen werden darf, und wirft sonst eine
     * GameException mit verständlicher Begründung.
     *
     * @param array<string, mixed> $target Zeile aus sectors
     * @param int|null $launchedAt Abmarsch des Angriffs (beim Eintreffen): Der Urlaubsmodus schützt nur vor
     *                             Angriffen, die nach seinem Beginn gestartet wurden.
     */
    public function assertAttackable(int $attackerId, array $target, ?int $time = null, ?int $launchedAt = null): void
    {
        $time ??= $this->clock->now();
        $defenderId = (int) $target['user_id'];
        if ($defenderId === $attackerId) {
            throw new GameException('Eigene Sektoren können nicht angegriffen werden.');
        }

        $defender = $this->db->fetch('SELECT name, vacation_mode, vacation_since, protected_until, alliance_id FROM users WHERE id = ?', [$defenderId]);
        $attacker = $this->db->fetch('SELECT alliance_id FROM users WHERE id = ?', [$attackerId]);
        if ($defender === null || $attacker === null) {
            throw new GameException('Diesen Spieler gibt es nicht mehr.');
        }
        // Wer den Urlaub erst einschaltet, als der Angriff schon unterwegs ist, wird trotzdem angegriffen.
        $launchedBeforeVacation = $launchedAt !== null && $defender['vacation_since'] !== null && $launchedAt < (int) $defender['vacation_since'];
        if ((int) $defender['vacation_mode'] === 1 && !$launchedBeforeVacation) {
            throw new GameException('{player} befindet sich im Urlaubsmodus.', ['player' => (string) $defender['name']]);
        }
        if ($defender['protected_until'] !== null && (int) $defender['protected_until'] > $time) {
            throw new GameException('{player} steht bis {date} unter Anfängerschutz.', [
                'player' => (string) $defender['name'],
                'date' => datetime((int) $defender['protected_until']),
            ]);
        }
        if ($defender['alliance_id'] !== null && $defender['alliance_id'] === $attacker['alliance_id']) {
            throw new GameException('Mitglieder deiner eigenen Allianz kannst du nicht angreifen.');
        }
        $peace = $this->db->fetchInt(
            "SELECT COUNT(*) FROM contracts WHERE status = 'aktiv' AND type = 'friedensvertrag'
             AND ((requester_id = ? AND partner_id = ?) OR (requester_id = ? AND partner_id = ?))",
            [$attackerId, $defenderId, $defenderId, $attackerId],
        );
        if ($peace > 0) {
            throw new GameException('Mit {player} besteht ein Friedensvertrag.', ['player' => (string) $defender['name']]);
        }
    }

    /** Forschungseffekt eines Spielers in Prozent (z. B. "attack"). */
    private function researchPercent(int $userId, string $effect): float
    {
        $levels = [];
        foreach ($this->db->fetchAll('SELECT type, level FROM research WHERE user_id = ?', [$userId]) as $row) {
            $levels[(string) $row['type']] = (int) $row['level'];
        }

        return $this->catalog->researchEffect($levels, $effect);
    }

    /** @param array<string, int> $units */
    public function attackStrength(int $userId, array $units): float
    {
        return $this->sum($units, 'attack') * (1 + $this->researchPercent($userId, 'attack') / 100);
    }

    /** @param array<string, int> $units */
    public function defenseStrength(int $userId, array $units): float
    {
        return $this->sum($units, 'defense') * (1 + $this->researchPercent($userId, 'defense') / 100);
    }

    /**
     * @param array<string, int> $units
     * @param 'attack'|'defense' $value
     */
    private function sum(array $units, string $value): float
    {
        $total = 0;
        foreach ($units as $type => $quantity) {
            if ($this->catalog->isUnit($type)) {
                $total += $this->catalog->unit($type)[$value] * $quantity;
            }
        }

        return (float) $total;
    }

    /**
     * Reines Kampfergebnis aus beiden Stärken (ohne Datenbank, gut testbar).
     *
     * @return array{winner: 'angreifer'|'verteidiger', attacker_loss: float, defender_loss: float}
     */
    public static function resolve(float $attack, float $defense, float $exponent = 1.5): array
    {
        if ($attack > $defense) {
            return [
                'winner' => 'angreifer',
                'attacker_loss' => $defense > 0 ? ($defense / $attack) ** $exponent : 0.0,
                'defender_loss' => 1.0,
            ];
        }

        return [
            'winner' => 'verteidiger',
            'attacker_loss' => 1.0,
            'defender_loss' => $defense > 0 ? ($attack / $defense) ** $exponent : 0.0,
        ];
    }

    /**
     * Kampfrechner: berechnet einen Kampf mit denselben Regeln wie ein echter Angriff, aber ohne
     * Datenbank und ohne Folgen. Forschung wird als Stufe von Waffentechnik bzw. Verbundpanzerung angegeben.
     *
     * @param array<string, int> $attackers
     * @param array<string, int> $defenders
     * @return array{attack: float, defense: float, winner: string, attacker_loss: float, defender_loss: float,
     *               attacker_survivors: array<string, int>, defender_survivors: array<string, int>, captured: bool, loot_capacity: int}
     */
    public function simulate(array $attackers, array $defenders, int $weaponsLevel, int $armourLevel): array
    {
        $attackers = array_filter($attackers, static fn(int $quantity): bool => $quantity > 0);
        // Wie im echten Kampf verteidigen nur Einheiten mit Verteidigungswert.
        $defenders = array_filter(
            $defenders,
            fn(int $quantity, string $type): bool => $quantity > 0 && (!$this->catalog->isUnit($type) || $this->catalog->unit($type)['defense'] > 0),
            ARRAY_FILTER_USE_BOTH,
        );
        $attackBonus = $this->catalog->researchEffect(['waffentechnik' => max(0, $weaponsLevel)], 'attack');
        $defenseBonus = $this->catalog->researchEffect(['verbundpanzerung' => max(0, $armourLevel)], 'defense');
        $attack = $this->sum($attackers, 'attack') * (1 + $attackBonus / 100);
        $defense = $this->sum($defenders, 'defense') * (1 + $defenseBonus / 100);
        $result = self::resolve($attack, $defense, $this->catalog->combatFloat('loss_exponent'));
        $attackerSurvivors = $this->survivors($attackers, $result['attacker_loss']);

        return [
            'attack' => $attack,
            'defense' => $defense,
            ...$result,
            'attacker_survivors' => $attackerSurvivors,
            'defender_survivors' => $this->survivors($defenders, $result['defender_loss']),
            'captured' => $result['winner'] === 'angreifer' && $this->hasTrait($attackerSurvivors, 'capture'),
            'loot_capacity' => $result['winner'] === 'angreifer' ? $this->lootCapacity($attackerSurvivors) : 0,
        ];
    }

    /**
     * Überlebende nach einem Kampf. Einwegeinheiten (Minen, Angriffsraketen)
     * werden immer vollständig verbraucht.
     *
     * @param array<string, int> $units
     * @return array<string, int>
     */
    public function survivors(array $units, float $lossRatio): array
    {
        $result = [];
        foreach ($units as $type => $quantity) {
            $singleUse = $this->catalog->isUnit($type) && $this->catalog->unit($type)['single_use'];
            $lost = $singleUse ? $quantity : (int) min($quantity, round($quantity * $lossRatio));
            $result[$type] = $quantity - $lost;
        }

        return $result;
    }

    /**
     * Führt den Kampf beim Eintreffen eines Angriffs aus.
     *
     * @param array<string, mixed> $movement
     * @param array<string, int> $units angreifende Einheiten
     * @return array{survivors: array<string, int>, loot: array{stahl: float, wasser: float, uran: float}} überlebende Angreifer,
     *         die heimkehren, und ihre Beute
     */
    public function battle(array $movement, array $units, int $time): array
    {
        $attackerId = (int) $movement['user_id'];
        $place = sprintf('(%d|%d)', (int) $movement['target_x'], (int) $movement['target_y']);
        $target = $movement['target_sector_id'] === null
            ? null
            : $this->db->fetch('SELECT * FROM sectors WHERE id = ?', [(int) $movement['target_sector_id']]);

        if ($target === null || (int) $target['user_id'] === $attackerId) {
            $this->messenger->system(
                $attackerId,
                'Angriff abgebrochen',
                'Der Angriff auf {place} fand nicht statt: Das Ziel gehört inzwischen dir oder existiert nicht mehr. Deine Truppen kehren zurück.',
                ['place' => $place],
            );

            return ['survivors' => $units, 'loot' => ['stahl' => 0.0, 'wasser' => 0.0, 'uran' => 0.0]];
        }

        try {
            $this->assertAttackable($attackerId, $target, $time, (int) $movement['departed_at']);
        } catch (GameException $exception) {
            $this->messenger->systemComposed($attackerId, static fn(): array => [
                t('Angriff abgebrochen'),
                t('Der Angriff auf {place} fand nicht statt: {reason} Deine Truppen kehren zurück.', ['place' => $place, 'reason' => $exception->translated()]),
            ]);

            return ['survivors' => $units, 'loot' => ['stahl' => 0.0, 'wasser' => 0.0, 'uran' => 0.0]];
        }

        $sectorId = (int) $target['id'];
        $defenderId = (int) $target['user_id'];
        $this->economy->accrue($sectorId, $time);

        // Nur Einheiten mit Verteidigungswert verteidigen. Gelagerte Angriffsraketen (Verteidigung 0) halten sich
        // heraus – sonst würde jeder Angriff sie als Einwegwaffen „verbrauchen“, ohne dass sie etwas beitragen.
        $defenders = [];
        $stored = [];
        foreach ($this->db->fetchAll('SELECT type, quantity FROM units WHERE sector_id = ? AND quantity > 0', [$sectorId]) as $row) {
            $type = (string) $row['type'];
            if ($this->catalog->isUnit($type) && $this->catalog->unit($type)['defense'] <= 0) {
                $stored[$type] = (int) $row['quantity'];
            } else {
                $defenders[$type] = (int) $row['quantity'];
            }
        }

        $attack = $this->attackStrength($attackerId, $units);
        $defense = $this->defenseStrength($defenderId, $defenders);
        $result = self::resolve($attack, $defense, $this->catalog->combatFloat('loss_exponent'));

        $attackerSurvivors = $this->survivors($units, $result['attacker_loss']);
        $defenderSurvivors = $this->survivors($defenders, $result['defender_loss']);
        foreach ($defenderSurvivors as $type => $quantity) {
            $this->db->execute('UPDATE units SET quantity = ? WHERE sector_id = ? AND type = ?', [$quantity, $sectorId, $type]);
        }
        $this->db->execute('DELETE FROM units WHERE sector_id = ? AND quantity <= 0', [$sectorId]);

        $attackerWon = $result['winner'] === 'angreifer';
        // Übernehmen kann den Sektor nur, wer mit einem überlebenden Enterkommando siegt.
        $captured = $attackerWon && $this->hasTrait($attackerSurvivors, 'capture');
        $newSector = null;
        $loot = null;
        if ($captured) {
            // Gelagerte Raketen gehen bei der Eroberung verloren; der Eroberer erbeutet sie nicht.
            $this->db->execute('DELETE FROM units WHERE sector_id = ?', [$sectorId]);
            $newSector = $this->takeover($target, $attackerId, $time);
        } elseif ($attackerWon) {
            $loot = $this->plunder($target, $attackerSurvivors, $time);
        }
        $plundered = $loot !== null && $loot['stahl'] + $loot['wasser'] + $loot['uran'] > 0;

        $names = $this->names($attackerId, $defenderId);
        // Den Bericht schreibt jede Seite in ihrer eigenen Sprache.
        $report = fn(): string => $this->report($names, $target, $place, $attack, $defense, $units, $attackerSurvivors, $defenders, $defenderSurvivors, $attackerWon, $captured, $loot);
        $this->messenger->systemComposed($attackerId, static fn(): array => [
            $attackerWon ? t('Sieg bei {place}', ['place' => $place]) : t('Niederlage bei {place}', ['place' => $place]),
            $report() . match (true) {
                $captured => "\n\n" . t('Der Sektor gehört jetzt dir! Überlebende Truppen kehren zurück.'),
                $plundered => "\n\n" . t('Ohne überlebendes Enterkommando konnte der Sektor nicht besetzt werden. Deine Truppen kehren mit der Beute zurück.'),
                $attackerWon => "\n\n" . t('Ohne überlebendes Enterkommando konnte der Sektor nicht besetzt werden. Deine Truppen kehren zurück.'),
                default => '',
            },
        ]);
        $hours = (int) $this->catalog->combatFloat('newbie_protection_hours');
        // Bei einer Eroberung erfährt der Verteidiger, welche gelagerten Raketen verloren gingen.
        $lostStorage = fn(): string => $captured && $stored !== []
            ? "\n\n" . t('Im Sektor gelagerte Raketen wurden bei der Eroberung zerstört: {units}', ['units' => implode(', ', array_map(
                fn(string $type, int $quantity): string => fmt($quantity) . ' ' . $this->catalog->unitLabel($type),
                array_keys($stored),
                $stored,
            ))])
            : '';
        $this->messenger->systemComposed($defenderId, static fn(): array => [
            match (true) {
                $captured => t('Sektor verloren: {place}', ['place' => $place]),
                $plundered => t('Sektor geplündert: {place}', ['place' => $place]),
                $attackerWon => t('Verteidigung zerstört: {place}', ['place' => $place]),
                default => t('Angriff abgewehrt: {place}', ['place' => $place]),
            },
            $report() . $lostStorage() . ($newSector !== null
                ? "\n\n" . t('Du hast deinen letzten Sektor verloren. Zum Neuanfang erhältst du einen neuen Startsektor und {hours} Stunden Anfängerschutz.', ['hours' => $hours])
                : ''),
        ]);

        // Erfolge für den Sieger (für erfolgreiche Verteidigung gibt es keinen – darauf hat man keinen Einfluss).
        if ($attackerWon) {
            $this->achievements->award($attackerId, 'erster_sieg');
            if ($captured) {
                $this->achievements->award($attackerId, 'eroberer');
            }
            if ($plundered) {
                $this->achievements->award($attackerId, 'pluenderer');
            }
        }

        return [
            'survivors' => array_filter($attackerSurvivors, static fn(int $quantity): bool => $quantity > 0),
            'loot' => [
                'stahl' => (float) ($loot['stahl'] ?? 0),
                'wasser' => (float) ($loot['wasser'] ?? 0),
                'uran' => (float) ($loot['uran'] ?? 0),
            ],
        ];
    }

    /**
     * Laderaum der Einheiten für Beute.
     *
     * @param array<string, int> $units
     */
    public function lootCapacity(array $units): int
    {
        $capacity = 0;
        foreach ($units as $type => $quantity) {
            if ($quantity > 0 && $this->catalog->isUnit($type)) {
                $capacity += $this->catalog->unit($type)['cargo'] * $quantity;
            }
        }

        return $capacity;
    }

    /**
     * Plünderung nach einem Sieg ohne Eroberung: Die Überlebenden nehmen bis zu plunder_percent von Stahl,
     * Wasser und Uran mit, begrenzt durch ihren Laderaum und anteilig nach Vorrat. Credits bleiben unangetastet.
     * Nach einer Plünderung ist der Sektor plunder_protection_hours lang vor weiterer Plünderung geschützt.
     *
     * @param array<string, mixed> $target Zeile aus sectors (vor dem Kampf gelesen)
     * @param array<string, int> $survivors
     * @return array{stahl: float, wasser: float, uran: float, capacity: int, blocked: bool}
     */
    private function plunder(array $target, array $survivors, int $time): array
    {
        $sectorId = (int) $target['id'];
        $capacity = $this->lootCapacity($survivors);
        $none = ['stahl' => 0.0, 'wasser' => 0.0, 'uran' => 0.0, 'capacity' => $capacity, 'blocked' => false];
        if ($target['plundered_until'] !== null && (int) $target['plundered_until'] > $time) {
            return ['blocked' => true] + $none;
        }
        if ($capacity <= 0) {
            return $none;
        }

        $share = max(0.0, min(100.0, $this->catalog->combatFloat('plunder_percent'))) / 100;
        $stock = $this->economy->stock($sectorId);
        $available = [];
        foreach (Economy::STORABLE as $resource) {
            $available[$resource] = floor(max(0.0, $stock[$resource]) * $share);
        }
        $total = array_sum($available);
        if ($total <= 0) {
            return $none;
        }
        // Reicht der Laderaum nicht, wird jeder Rohstoff im Verhältnis zum Vorrat mitgenommen.
        $ratio = min(1.0, $capacity / $total);
        $loot = [];
        foreach ($available as $resource => $amount) {
            $loot[$resource] = floor($amount * $ratio);
        }

        $this->db->execute(
            'UPDATE sectors SET stahl = stahl - ?, wasser = wasser - ?, uran = uran - ?, plundered_until = ? WHERE id = ?',
            [
                $loot['stahl'], $loot['wasser'], $loot['uran'],
                $time + (int) round($this->catalog->combatFloat('plunder_protection_hours') * 3600),
                $sectorId,
            ],
        );

        return ['stahl' => $loot['stahl'], 'wasser' => $loot['wasser'], 'uran' => $loot['uran'], 'capacity' => $capacity, 'blocked' => false];
    }

    /**
     * Übergibt den Sektor an den Angreifer. Verliert der Verteidiger damit
     * seinen letzten Sektor, erhält er einen neuen Startsektor.
     *
     * @param array<string, mixed> $sector
     * @return int|null ID des neuen Startsektors des Verteidigers
     */
    private function takeover(array $sector, int $newOwnerId, int $time): ?int
    {
        $sectorId = (int) $sector['id'];
        $oldOwnerId = (int) $sector['user_id'];

        // Laufende Aufträge des Verteidigers in diesem Sektor verfallen, seine
        // Raumhafen-Angebote ebenso (die Ware lag im verlorenen Sektor).
        $this->db->execute("DELETE FROM orders WHERE sector_id = ? AND kind <> 'research'", [$sectorId]);
        $this->db->execute('DELETE FROM market_offers WHERE sector_id = ?', [$sectorId]);
        $this->db->execute('UPDATE sectors SET user_id = ? WHERE id = ?', [$newOwnerId, $sectorId]);

        $newStart = null;
        $remaining = $this->db->fetchInt('SELECT id FROM sectors WHERE user_id = ? ORDER BY id LIMIT 1', [$oldOwnerId]);
        if ($remaining === 0) {
            $remaining = $newStart = $this->sectors->createStartSector($oldOwnerId);
            $this->db->execute(
                'UPDATE users SET protected_until = ? WHERE id = ?',
                [$time + $this->protectionSeconds(), $oldOwnerId],
            );
        }
        $this->db->execute('UPDATE users SET home_sector_id = ? WHERE id = ? AND (home_sector_id = ? OR home_sector_id IS NULL)', [$remaining, $oldOwnerId, $sectorId]);
        // Forschung ist accountweit – sie läuft im verbleibenden Sektor weiter.
        $this->db->execute("UPDATE orders SET sector_id = ? WHERE sector_id = ? AND kind = 'research'", [$remaining, $sectorId]);

        return $newStart;
    }

    /** @param array<string, int> $units */
    private function hasTrait(array $units, string $trait): bool
    {
        foreach ($units as $type => $quantity) {
            if ($quantity > 0 && $this->catalog->unitHasTrait($type, $trait)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Aufklärung mit Drohnen: kein Kampf, sondern ein Bericht über die Einheiten
     * im Zielsektor. Steht dort ein Orbital-Relais, bemerkt der Besitzer die Drohnen.
     *
     * @param array<string, mixed> $movement
     * @param array<string, int> $units
     * @return array<string, int> Drohnen, die heimkehren
     */
    public function scout(array $movement, array $units, int $time): array
    {
        $scoutId = (int) $movement['user_id'];
        $place = sprintf('(%d|%d)', (int) $movement['target_x'], (int) $movement['target_y']);
        $target = $movement['target_sector_id'] === null
            ? null
            : $this->db->fetch('SELECT * FROM sectors WHERE id = ?', [(int) $movement['target_sector_id']]);

        if ($target === null) {
            $this->messenger->system($scoutId, 'Aufklärung {place}', 'An diesen Koordinaten gibt es keinen Sektor mehr. Die Drohnen kehren zurück.', ['place' => $place]);

            return $units;
        }

        $found = $this->db->fetchAll('SELECT type, quantity FROM units WHERE sector_id = ? AND quantity > 0 ORDER BY type', [(int) $target['id']]);
        $stationed = [];
        foreach ($found as $row) {
            $stationed[(string) $row['type']] = (int) $row['quantity'];
        }
        $owner = (string) ($this->db->fetchValue('SELECT name FROM users WHERE id = ?', [(int) $target['user_id']]) ?? 'Unbekannt');
        $strength = $this->defenseStrength((int) $target['user_id'], $stationed);
        $this->messenger->systemComposed($scoutId, fn(): array => [
            t('Aufklärung {place}', ['place' => $place]),
            t('[b]Aufklärung über {sector} {place}[/b] (Besitzer: {player})', ['sector' => (string) $target['name'], 'place' => $place, 'player' => $owner])
                . "\n\n" . ($found === []
                    ? t('Keine Einheiten oder Anlagen entdeckt.')
                    : implode("\n", array_map(
                        fn(array $row): string => sprintf('%s: %s', $this->catalog->unitLabel((string) $row['type']), fmt((int) $row['quantity'])),
                        $found,
                    )))
                . "\n\n" . t('Geschätzte Verteidigungsstärke: {strength}', ['strength' => $strength]),
        ]);

        $relayLevel = $this->db->fetchInt("SELECT COALESCE(MAX(level), 0) FROM buildings WHERE sector_id = ? AND type = 'relais'", [(int) $target['id']]);
        if ($relayLevel > 0 && (int) $target['user_id'] !== $scoutId) {
            if ($relayLevel >= $this->catalog->relayLevel('drone_origin')) {
                // Ab Relais-Stufe 2: Wer späht, und von wo?
                $this->messenger->system(
                    (int) $target['user_id'],
                    'Drohnen gesichtet: {place}',
                    'Dein Orbital-Relais hat über {sector} {place} Aufklärungsdrohnen von {player} erfasst. Sie kamen aus {origin}.',
                    [
                        'place' => $place,
                        'sector' => (string) $target['name'],
                        'player' => $this->names($scoutId, (int) $target['user_id'])['attacker'],
                        'origin' => sprintf('(%d|%d)', (int) $movement['origin_x'], (int) $movement['origin_y']),
                    ],
                );
            } else {
                $this->messenger->system(
                    (int) $target['user_id'],
                    'Drohnen gesichtet: {place}',
                    'Dein Orbital-Relais hat über {sector} {place} fremde Aufklärungsdrohnen erfasst. Jemand späht deine Verteidigung aus.',
                    ['place' => $place, 'sector' => (string) $target['name']],
                );
            }
        }

        return $units;
    }

    /** @return array{attacker: string, defender: string} */
    private function names(int $attackerId, int $defenderId): array
    {
        return [
            'attacker' => (string) ($this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$attackerId]) ?? 'Unbekannt'),
            'defender' => (string) ($this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$defenderId]) ?? 'Unbekannt'),
        ];
    }

    /**
     * @param array{attacker: string, defender: string} $names
     * @param array<string, mixed> $target
     * @param array<string, int> $attackers
     * @param array<string, int> $attackerSurvivors
     * @param array<string, int> $defenders
     * @param array<string, int> $defenderSurvivors
     * @param array{stahl: float, wasser: float, uran: float, capacity: int, blocked: bool}|null $loot
     */
    private function report(
        array $names,
        array $target,
        string $place,
        float $attack,
        float $defense,
        array $attackers,
        array $attackerSurvivors,
        array $defenders,
        array $defenderSurvivors,
        bool $attackerWon,
        bool $captured,
        ?array $loot = null,
    ): string {
        $lootLine = '';
        if ($loot !== null) {
            $lootLine = "\n" . t('[b]Beute:[/b]') . ' ' . match (true) {
                $loot['blocked'] => t('keine – der Sektor wurde in den letzten {hours} Stunden bereits geplündert.', ['hours' => (int) $this->catalog->combatFloat('plunder_protection_hours')]),
                $loot['capacity'] <= 0 => t('keine – die überlebenden Einheiten haben keinen Laderaum.'),
                $loot['stahl'] + $loot['wasser'] + $loot['uran'] <= 0 => t('keine – das Lager war leer.'),
                default => t('{steel} kg Stahl, {water} l Wasser und {uranium} kg Uran', [
                    'steel' => fmt($loot['stahl']),
                    'water' => fmt($loot['wasser']),
                    'uranium' => fmt($loot['uran']),
                ]),
            };
        }

        $lines = fn(array $before, array $after): string => $before === []
            ? t('keine')
            : implode("\n", array_map(
                fn(string $type): string => sprintf(
                    '%s: %s → %s (−%s)',
                    $this->catalog->unitLabel($type),
                    fmt($before[$type]),
                    fmt($after[$type] ?? 0),
                    fmt($before[$type] - ($after[$type] ?? 0)),
                ),
                array_keys($before),
            ));

        return t('[b]Kampf um {sector} {place}[/b]', ['sector' => (string) $target['name'], 'place' => $place]) . "\n\n"
            . t('Angreifer: {player} – Angriffsstärke {strength}', ['player' => $names['attacker'], 'strength' => $attack]) . "\n"
            . t('Verteidiger: {player} – Verteidigungsstärke {strength}', ['player' => $names['defender'], 'strength' => $defense]) . "\n\n"
            . t('[b]Truppen des Angreifers[/b]') . "\n" . $lines($attackers, $attackerSurvivors) . "\n\n"
            . t('[b]Truppen des Verteidigers[/b]') . "\n" . $lines($defenders, $defenderSurvivors) . "\n\n"
            . t('[b]Ergebnis:[/b]') . ' ' . match (true) {
                $captured => t('{player} hat gewonnen und den Sektor erobert.', ['player' => $names['attacker']]),
                $attackerWon => t('{player} hat gewonnen, den Sektor aber nicht besetzt.', ['player' => $names['attacker']]),
                default => t('{player} hat den Angriff abgewehrt.', ['player' => $names['defender']]),
            } . $lootLine;
    }
}
