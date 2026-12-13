<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Database;

/**
 * Verarbeitet alle fälligen Ereignisse (fertige Aufträge, ankommende
 * Truppenbewegungen) in zeitlicher Reihenfolge. Vor jedem Ereignis wird die
 * Produktion der betroffenen Sektoren bis zum Ereigniszeitpunkt abgerechnet,
 * damit z. B. eine fertige Regolith-Schmelze erst ab ihrer Fertigstellung produziert.
 *
 * Die Verarbeitung ist idempotent: Ein Ereignis wird zuerst gelöscht und nur
 * angewendet, wenn genau dieser Aufruf es gelöscht hat.
 */
final class GameEngine
{
    public function __construct(
        private readonly Database $db,
        private readonly Economy $economy,
        private readonly Messenger $messenger,
        private readonly CombatService $combat,
        private readonly PointsService $points,
        private readonly UnitService $units,
    ) {}

    /**
     * Verarbeitet alle bis $now fälligen Ereignisse. Ereignisse können neue
     * Ereignisse auslösen (z. B. die Rückreise nach einem Kampf), die ebenfalls
     * schon fällig sein können – daher wird in Runden verarbeitet.
     *
     * @return int Anzahl verarbeiteter Ereignisse
     */
    public function catchUp(int $now, int $limit = 500): int
    {
        $total = 0;
        for ($round = 0; $round < 10; ++$round) {
            $processed = $this->processRound($now, $limit);
            $total += $processed;
            if ($processed === 0) {
                break;
            }
        }

        return $total;
    }

    private function processRound(int $now, int $limit): int
    {
        $orders = $this->db->fetchAll(
            'SELECT * FROM orders WHERE finishes_at <= ? ORDER BY finishes_at, id LIMIT ' . $limit,
            [$now],
        );
        $movements = $this->db->fetchAll(
            'SELECT * FROM movements WHERE arrives_at <= ? ORDER BY arrives_at, id LIMIT ' . $limit,
            [$now],
        );

        $events = [];
        foreach ($orders as $order) {
            $events[] = ['time' => (int) $order['finishes_at'], 'type' => 'order', 'row' => $order];
        }
        foreach ($movements as $movement) {
            $events[] = ['time' => (int) $movement['arrives_at'], 'type' => 'movement', 'row' => $movement];
        }
        usort($events, static fn(array $a, array $b): int => $a['time'] <=> $b['time']);

        $processed = 0;
        foreach ($events as $event) {
            $applied = $this->db->transaction(fn(): bool => $event['type'] === 'order'
                ? $this->applyOrder($event['row'])
                : $this->applyMovement($event['row']));
            if ($applied) {
                ++$processed;
            }
        }

        return $processed;
    }

    /** @param array<string, mixed> $order */
    private function applyOrder(array $order): bool
    {
        if ($this->db->execute('DELETE FROM orders WHERE id = ?', [(int) $order['id']]) !== 1) {
            return false; // bereits von einem parallelen Request verarbeitet
        }

        $sectorId = (int) $order['sector_id'];
        $userId = (int) $order['user_id'];
        $time = (int) $order['finishes_at'];
        $subject = (string) $order['subject'];

        $this->economy->accrue($sectorId, $time);
        if ($subject === 'habitatring') {
            // Habitatring ändert die EP pro Tag: bis hierhin mit der alten Stufe abrechnen.
            $this->economy->accrueExpansionPoints($userId, $time);
        }

        switch ((string) $order['kind']) {
            case 'build':
                $this->db->execute(
                    'INSERT INTO buildings (sector_id, type, level, field) VALUES (?, ?, 1, ?)',
                    [$sectorId, $subject, (int) $order['field']],
                );
                break;
            case 'upgrade':
                $this->db->execute(
                    'UPDATE buildings SET level = ? WHERE sector_id = ? AND type = ?',
                    [(int) $order['level'], $sectorId, $subject],
                );
                // Höhere Stufe = ein Ausbildungsplatz mehr: wartende Einheiten rücken nach.
                $this->units->reschedule($sectorId, $subject, $time);
                break;
            case 'unit':
                $this->addUnits($sectorId, $subject, 1);
                break;
            case 'research':
                // Forschung wirkt auf alle Sektoren: vorher mit den alten Werten abrechnen.
                $this->economy->accrueUser($userId, $time);
                if ($this->db->execute('UPDATE research SET level = ? WHERE user_id = ? AND type = ?', [(int) $order['level'], $userId, $subject]) === 0) {
                    $this->db->insert('research', ['user_id' => $userId, 'type' => $subject, 'level' => (int) $order['level']]);
                }
                break;
        }

        // Punkte richten sich nach dem aktuellen Besitz.
        $this->points->recalculate($userId);

        return true;
    }

    /** @param array<string, mixed> $movement */
    private function applyMovement(array $movement): bool
    {
        $id = (int) $movement['id'];
        $units = $this->movementUnits($id);
        if ($this->db->execute('DELETE FROM movements WHERE id = ?', [$id]) !== 1) {
            return false;
        }

        $time = (int) $movement['arrives_at'];
        $userId = (int) $movement['user_id'];
        $targetId = $movement['target_sector_id'] === null ? null : (int) $movement['target_sector_id'];
        $cargo = [
            'stahl' => (float) $movement['stahl'],
            'wasser' => (float) $movement['wasser'],
            'uran' => (float) $movement['uran'],
        ];

        $target = $targetId === null ? null : $this->db->fetch('SELECT id, user_id, name, x, y FROM sectors WHERE id = ?', [$targetId]);
        // Wer vor dem Ereignis Besitzer des Ziels war, dessen Punkte können sich ändern (Kampf, Eroberung).
        $affected = array_unique([$userId, $target === null ? $userId : (int) $target['user_id']]);

        switch ((string) $movement['kind']) {
            case 'transport':
                if ($target !== null) {
                    $this->economy->accrue((int) $target['id'], $time);
                    $delivered = $this->economy->deliver((int) $target['id'], $cargo);
                    $this->notifyDelivery($userId, (int) $target['user_id'], $target, $delivered, $time);
                    // Was nicht ins Lager passt, fährt mit den Einheiten zurück.
                    $cargo = [
                        'stahl' => $cargo['stahl'] - $delivered['stahl'],
                        'wasser' => $cargo['wasser'] - $delivered['wasser'],
                        'uran' => $cargo['uran'] - $delivered['uran'],
                    ];
                    if (array_sum($cargo) > 0.5) {
                        $this->messenger->system(
                            $userId,
                            'Lager voll: {sector}',
                            'In {sector} ({x}|{y}) war nicht genug Lagerplatz. {steel} kg Stahl, {water} l Wasser und {uranium} kg Uran kommen mit deinen Einheiten zurück.',
                            [
                                'sector' => (string) $target['name'],
                                'x' => (string) (int) $target['x'],
                                'y' => (string) (int) $target['y'],
                                'steel' => $cargo['stahl'],
                                'water' => $cargo['wasser'],
                                'uranium' => $cargo['uran'],
                            ],
                        );
                    }
                }
                $this->createReturn($movement, $units, $cargo, $time);
                break;

            case 'station':
                if ($target !== null && (int) $target['user_id'] === $userId) {
                    foreach ($units as $type => $quantity) {
                        $this->addUnits((int) $target['id'], $type, $quantity);
                    }
                } else {
                    $this->createReturn($movement, $units, $cargo, $time);
                }
                break;

            case 'attack':
                // Die Überlebenden bringen ihre Beute mit nach Hause.
                ['survivors' => $survivors, 'loot' => $loot] = $this->combat->battle($movement, $units, $time);
                if ($survivors !== []) {
                    $this->createReturn($movement, $survivors, $loot, $time);
                }
                break;

            case 'scout':
                $this->createReturn($movement, $this->combat->scout($movement, $units, $time), ['stahl' => 0.0, 'wasser' => 0.0, 'uran' => 0.0], $time);
                break;

            case 'delivery':
                if ($target !== null) {
                    $this->economy->accrue((int) $target['id'], $time);
                    $this->economy->credit((int) $target['id'], 0, $cargo['stahl'], $cargo['wasser'], $cargo['uran']);
                    $this->messenger->system(
                        $userId,
                        'Lieferung angekommen',
                        'Eine Raumhafen-Lieferung ist in {sector} ({x}|{y}) angekommen.',
                        ['sector' => (string) $target['name'], 'x' => (string) (int) $target['x'], 'y' => (string) (int) $target['y']],
                    );
                }
                break;

            case 'return':
                $origin = $targetId === null ? null : $this->db->fetch('SELECT id, user_id FROM sectors WHERE id = ?', [$targetId]);
                if ($origin !== null && (int) $origin['user_id'] === $userId) {
                    foreach ($units as $type => $quantity) {
                        $this->addUnits((int) $origin['id'], $type, $quantity);
                    }
                    if ($cargo['stahl'] + $cargo['wasser'] + $cargo['uran'] > 0) {
                        // Zurückgebrachte Ladung (nicht abgeladene Transporte oder Beute) wird im Heimatsektor
                        // vollständig abgeladen – auch wenn das Lager inzwischen voll ist.
                        $this->economy->accrue((int) $origin['id'], $time);
                        $this->economy->deliver((int) $origin['id'], $cargo, ignoreCapacity: true);
                    }
                }
                // Existiert der Heimatsektor nicht mehr, gehen die Einheiten verloren.
                break;
        }

        foreach ($affected as $affectedUserId) {
            $this->points->recalculate($affectedUserId);
        }

        return true;
    }

    /**
     * @param array<string, mixed> $movement
     * @param array<string, int> $units
     * @param array{stahl: float, wasser: float, uran: float} $cargo
     */
    private function createReturn(array $movement, array $units, array $cargo, int $time): void
    {
        $travel = max(1, (int) $movement['arrives_at'] - (int) $movement['departed_at']);
        $returnId = $this->db->insert('movements', [
            'user_id' => (int) $movement['user_id'],
            'kind' => 'return',
            'origin_sector_id' => $movement['target_sector_id'] === null ? null : (int) $movement['target_sector_id'],
            'target_sector_id' => $movement['origin_sector_id'] === null ? null : (int) $movement['origin_sector_id'],
            'origin_x' => (int) $movement['target_x'],
            'origin_y' => (int) $movement['target_y'],
            'target_x' => (int) $movement['origin_x'],
            'target_y' => (int) $movement['origin_y'],
            'departed_at' => $time,
            'arrives_at' => $time + $travel,
            'stahl' => $cargo['stahl'],
            'wasser' => $cargo['wasser'],
            'uran' => $cargo['uran'],
        ]);
        foreach ($units as $type => $quantity) {
            $this->db->insert('movement_units', ['movement_id' => $returnId, 'type' => $type, 'quantity' => $quantity]);
        }
    }

    /**
     * @param array<string, mixed> $target
     * @param array{stahl: float, wasser: float, uran: float} $cargo
     */
    private function notifyDelivery(int $senderId, int $recipientId, array $target, array $cargo, int $time): void
    {
        if ($senderId === $recipientId) {
            return;
        }
        // Verlauf für die Multi-Account-Prüfung in der Adminkonsole.
        $this->db->insert('deliveries', [
            'sender_id' => $senderId,
            'recipient_id' => $recipientId,
            'stahl' => $cargo['stahl'],
            'wasser' => $cargo['wasser'],
            'uran' => $cargo['uran'],
            'created_at' => $time,
        ]);
        $sender = (string) ($this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$senderId]) ?? 'Unbekannt');
        $this->messenger->system(
            $recipientId,
            'Rohstofflieferung',
            '{player} hat dir {steel} kg Stahl, {water} l Wasser und {uranium} kg Uran nach {sector} ({x}|{y}) geliefert.',
            [
                'player' => $sender,
                'steel' => $cargo['stahl'],
                'water' => $cargo['wasser'],
                'uranium' => $cargo['uran'],
                'sector' => (string) $target['name'],
                'x' => (string) (int) $target['x'],
                'y' => (string) (int) $target['y'],
            ],
        );
    }

    /** @return array<string, int> */
    public function movementUnits(int $movementId): array
    {
        $units = [];
        foreach ($this->db->fetchAll('SELECT type, quantity FROM movement_units WHERE movement_id = ?', [$movementId]) as $row) {
            $units[(string) $row['type']] = (int) $row['quantity'];
        }

        return $units;
    }

    public function addUnits(int $sectorId, string $type, int $quantity): void
    {
        if ($quantity === 0) {
            return;
        }
        if ($this->db->execute('UPDATE units SET quantity = quantity + ? WHERE sector_id = ? AND type = ?', [$quantity, $sectorId, $type]) === 0) {
            $this->db->insert('units', ['sector_id' => $sectorId, 'type' => $type, 'quantity' => max(0, $quantity)]);
        }
    }

    /**
     * Regelmäßige Aufräumarbeiten: abgelaufene Verträge, Kartennotizen und
     * Accounts, deren Löschung vor mehr als 10 Tagen beantragt wurde.
     *
     * @return array{contracts: int, bookmarks: int, accounts: int}
     */
    public function maintenance(int $now): array
    {
        $contracts = $this->db->execute("DELETE FROM contracts WHERE status = 'aktiv' AND valid_until < ?", [$now]);
        $bookmarks = $this->db->execute('DELETE FROM bookmarks WHERE created_at < ?', [$now - 30 * 3600]);
        $doomed = $this->db->fetchAll(
            'SELECT id FROM users WHERE deletion_requested_at IS NOT NULL AND deletion_requested_at < ?',
            [$now - 10 * 86400],
        );
        foreach ($doomed as $row) {
            $userId = (int) $row['id'];
            $this->db->transaction(function () use ($userId): void {
                $this->db->execute('UPDATE alliances SET founder_id = NULL WHERE founder_id = ?', [$userId]);
                $this->db->execute('DELETE FROM users WHERE id = ?', [$userId]);
            });
        }

        // Verwaiste Allianzen ohne Mitglieder auflösen.
        $this->db->execute('DELETE FROM alliances WHERE id NOT IN (SELECT alliance_id FROM users WHERE alliance_id IS NOT NULL)');

        return ['contracts' => $contracts, 'bookmarks' => $bookmarks, 'accounts' => count($doomed)];
    }
}
