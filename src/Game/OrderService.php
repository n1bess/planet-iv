<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Database;

/**
 * Übersicht und Abbruch laufender Aufträge (Bau, Upgrade, Ausbildung, Forschung).
 * Wie im Original werden beim Abbruch keine Rohstoffe erstattet.
 */
final class OrderService
{
    public function __construct(private readonly Database $db) {}

    /** @return list<array<string, mixed>> */
    public function forUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT o.*, s.name AS sector_name, s.x, s.y FROM orders o JOIN sectors s ON s.id = o.sector_id
             WHERE o.user_id = ? ORDER BY o.finishes_at, o.id',
            [$userId],
        );
    }

    /** @return array<string, mixed> der abgebrochene Auftrag */
    public function cancel(int $userId, int $orderId): array
    {
        $order = $this->db->fetch('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$orderId, $userId]);
        if ($order === null || $this->db->execute('DELETE FROM orders WHERE id = ? AND user_id = ?', [$orderId, $userId]) !== 1) {
            throw new GameException('Dieser Auftrag existiert nicht (mehr).');
        }

        return $order;
    }
}
