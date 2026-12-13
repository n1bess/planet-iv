<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\Game\Catalog;
use MarsBattle\Game\GameException;
use MarsBattle\Game\Messenger;

/**
 * Verträge zwischen Spielern (Frieden, Handel, Kooperation). Eine Anfrage wird
 * vom Partner angenommen oder abgelehnt; angenommene Verträge gelten 14 Tage.
 */
final class ContractService
{
    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Messenger $messenger,
        private readonly Clock $clock,
    ) {}

    public function request(int $userId, string $partnerName, string $type): void
    {
        if (!array_key_exists($type, $this->catalog->contractTypes())) {
            throw new GameException('Bitte wähle eine Vertragsform.');
        }
        $partner = $this->db->fetch('SELECT id, name FROM users WHERE name = ? AND activated_at IS NOT NULL', [trim($partnerName)]);
        if ($partner === null) {
            throw new GameException('Diesen Spieler gibt es nicht.');
        }
        $partnerId = (int) $partner['id'];
        if ($partnerId === $userId) {
            throw new GameException('Du kannst keinen Vertrag mit dir selbst schließen.');
        }

        $this->db->transaction(function () use ($userId, $partnerId, $type): void {
            $existing = $this->db->fetchInt(
                'SELECT COUNT(*) FROM contracts WHERE (requester_id = ? AND partner_id = ?) OR (requester_id = ? AND partner_id = ?)',
                [$userId, $partnerId, $partnerId, $userId],
            );
            if ($existing > 0) {
                throw new GameException('Mit diesem Spieler besteht bereits ein Vertrag oder eine Anfrage.');
            }
            $this->db->insert('contracts', [
                'requester_id' => $userId,
                'partner_id' => $partnerId,
                'type' => $type,
                'status' => 'offen',
                'created_at' => $this->clock->now(),
            ]);
            $name = (string) $this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$userId]);
            $this->messenger->systemComposed($partnerId, fn(): array => [
                t('Vertragsanfrage'),
                t('{player} bietet dir einen {treaty} an. Du kannst die Anfrage unter „Verträge“ annehmen oder ablehnen.', [
                    'player' => $name,
                    'treaty' => $this->catalog->contractTypes()[$type],
                ]),
            ]);
        });
    }

    /** @return array{outgoing: list<array<string, mixed>>, incoming: list<array<string, mixed>>, active: list<array<string, mixed>>} */
    public function overview(int $userId): array
    {
        $sql = 'SELECT c.*, r.name AS requester_name, p.name AS partner_name FROM contracts c
                JOIN users r ON r.id = c.requester_id JOIN users p ON p.id = c.partner_id WHERE ';

        return [
            'outgoing' => $this->db->fetchAll($sql . "c.requester_id = ? AND c.status = 'offen' ORDER BY c.created_at DESC", [$userId]),
            'incoming' => $this->db->fetchAll($sql . "c.partner_id = ? AND c.status = 'offen' ORDER BY c.created_at DESC", [$userId]),
            'active' => $this->db->fetchAll(
                $sql . "(c.requester_id = ? OR c.partner_id = ?) AND c.status = 'aktiv' ORDER BY c.valid_until",
                [$userId, $userId],
            ),
        ];
    }

    public function accept(int $userId, int $contractId): void
    {
        $valid = $this->clock->now() + $this->catalog->contractValidityDays() * 86400;
        $updated = $this->db->execute(
            "UPDATE contracts SET status = 'aktiv', valid_until = ? WHERE id = ? AND partner_id = ? AND status = 'offen'",
            [$valid, $contractId, $userId],
        );
        if ($updated !== 1) {
            throw new GameException('Diese Anfrage existiert nicht.');
        }
        $requester = $this->db->fetchInt('SELECT requester_id FROM contracts WHERE id = ?', [$contractId]);
        $name = (string) $this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$userId]);
        $this->messenger->system($requester, 'Vertrag angenommen', '{player} hat deine Vertragsanfrage angenommen.', ['player' => $name]);
    }

    public function reject(int $userId, int $contractId): void
    {
        if ($this->db->execute("DELETE FROM contracts WHERE id = ? AND partner_id = ? AND status = 'offen'", [$contractId, $userId]) !== 1) {
            throw new GameException('Diese Anfrage existiert nicht.');
        }
    }

    public function withdraw(int $userId, int $contractId): void
    {
        if ($this->db->execute("DELETE FROM contracts WHERE id = ? AND requester_id = ? AND status = 'offen'", [$contractId, $userId]) !== 1) {
            throw new GameException('Diese Anfrage existiert nicht.');
        }
    }

    public function terminate(int $userId, int $contractId): void
    {
        $deleted = $this->db->execute(
            "DELETE FROM contracts WHERE id = ? AND status = 'aktiv' AND (requester_id = ? OR partner_id = ?)",
            [$contractId, $userId, $userId],
        );
        if ($deleted !== 1) {
            throw new GameException('Dieser Vertrag existiert nicht.');
        }
    }
}
