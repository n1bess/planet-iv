<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Funktionen des Datenkerns: Credit-Anlagen, Überweisungen und Hackangriffe.
 */
final class FinanceService
{
    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Economy $economy,
        private readonly SectorService $sectors,
        private readonly Messenger $messenger,
        private readonly Clock $clock,
    ) {}

    private function requireFinanceComplex(int $userId, int $sectorId): int
    {
        $this->sectors->requireOwned($userId, $sectorId);
        $level = $this->sectors->level($sectorId, 'datenkern');
        if ($level < 1) {
            throw new GameException('In diesem Sektor steht kein Datenkern.');
        }

        return $level;
    }

    // ---------------------------------------------------------------- Anlagen

    public function invest(int $userId, int $sectorId, int $option, int $capital): void
    {
        $options = $this->catalog->investmentOptions();
        if (!isset($options[$option])) {
            throw new GameException('Bitte wähle eine gültige Anlageform.');
        }
        if ($capital < 1) {
            throw new GameException('Bitte gib einen Betrag an.');
        }
        ['days' => $days, 'rate' => $rate] = $options[$option];

        $this->db->transaction(function () use ($userId, $sectorId, $capital, $days, $rate): void {
            $this->requireFinanceComplex($userId, $sectorId);
            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, new Cost(geld: $capital));

            // Zinsformel des Originals: Kapital × Tage × Zinssatz / 100
            $interest = intdiv($capital * $days * $rate, 100);
            $this->db->insert('investments', [
                'user_id' => $userId,
                'sector_id' => $sectorId,
                'capital' => $capital,
                'rate' => $rate,
                'days' => $days,
                'payout' => $capital + $interest,
                'created_at' => $now,
                'matures_at' => $now + $days * 86400,
            ]);
        });
    }

    /** @return list<array<string, mixed>> */
    public function investments(int $userId): array
    {
        return $this->db->fetchAll('SELECT * FROM investments WHERE user_id = ? ORDER BY matures_at', [$userId]);
    }

    public function payout(int $userId, int $investmentId, int $sectorId): int
    {
        return $this->db->transaction(function () use ($userId, $investmentId, $sectorId): int {
            $this->sectors->requireOwned($userId, $sectorId);
            $investment = $this->db->fetch('SELECT * FROM investments WHERE id = ? AND user_id = ?', [$investmentId, $userId]);
            if ($investment === null) {
                throw new GameException('Diese Credit-Anlage existiert nicht.');
            }
            if ((int) $investment['matures_at'] > $this->clock->now()) {
                throw new GameException('Die Credit-Anlage ist noch nicht fällig.');
            }
            if ($this->db->execute('DELETE FROM investments WHERE id = ?', [$investmentId]) !== 1) {
                throw new GameException('Diese Credit-Anlage wurde bereits ausgezahlt.');
            }
            $payout = (int) $investment['payout'];
            $this->economy->accrue($sectorId, $this->clock->now());
            $this->economy->credit($sectorId, $payout);

            return $payout;
        });
    }

    // ----------------------------------------------------------- Überweisung

    public function transfer(int $userId, int $sectorId, string $recipientName, int $amount): void
    {
        if ($amount < 1) {
            throw new GameException('Bitte gib einen Betrag größer 0 an.');
        }

        $this->db->transaction(function () use ($userId, $sectorId, $recipientName, $amount): void {
            $this->requireFinanceComplex($userId, $sectorId);
            $recipient = $this->db->fetch('SELECT id, name, home_sector_id FROM users WHERE name = ?', [trim($recipientName)]);
            if ($recipient === null) {
                throw new GameException('Diesen Spieler gibt es nicht.');
            }
            $recipientId = (int) $recipient['id'];
            if ($recipientId === $userId) {
                throw new GameException('Du kannst dir nicht selbst Credits überweisen.');
            }
            $targetSector = $this->homeSector($recipientId, $recipient['home_sector_id']);
            if ($targetSector === null) {
                throw new GameException('Der Empfänger besitzt keinen Sektor.');
            }

            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, new Cost(geld: $amount));
            $this->economy->accrue($targetSector, $now);
            $this->economy->credit($targetSector, $amount);

            $this->db->insert('transfers', ['sender_id' => $userId, 'recipient_id' => $recipientId, 'amount' => $amount, 'created_at' => $now]);
            $senderName = (string) $this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$userId]);
            $this->messenger->system($recipientId, 'Überweisung', 'Dir wurden {amount} ₡ von Spieler {player} gutgeschrieben.', ['amount' => $amount, 'player' => $senderName]);
        });
    }

    /**
     * Überweist Credits an einen bestimmten Sektor – an einen eigenen (z. B. um
     * einen neuen Sektor zu versorgen) oder an den Sektor eines Mitspielers.
     */
    public function transferToSector(int $userId, int $sectorId, int $x, int $y, int $amount): void
    {
        if ($amount < 1) {
            throw new GameException('Bitte gib einen Betrag größer 0 an.');
        }

        $this->db->transaction(function () use ($userId, $sectorId, $x, $y, $amount): void {
            $this->requireFinanceComplex($userId, $sectorId);
            $target = $this->db->fetch('SELECT id, user_id, name, x, y FROM sectors WHERE x = ? AND y = ?', [$x, $y]);
            if ($target === null) {
                throw new GameException('An diesen Koordinaten liegt kein Sektor.');
            }
            if ((int) $target['id'] === $sectorId) {
                throw new GameException('Start- und Zielsektor sind identisch.');
            }

            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, new Cost(geld: $amount));
            $this->economy->accrue((int) $target['id'], $now);
            $this->economy->credit((int) $target['id'], $amount);

            $recipientId = (int) $target['user_id'];
            if ($recipientId !== $userId) {
                $this->db->insert('transfers', ['sender_id' => $userId, 'recipient_id' => $recipientId, 'amount' => $amount, 'created_at' => $now]);
                $senderName = (string) $this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$userId]);
                $this->messenger->system($recipientId, 'Überweisung', 'Dir wurden {amount} ₡ von Spieler {player} nach {sector} ({x}|{y}) überwiesen.', [
                    'amount' => $amount,
                    'player' => $senderName,
                    'sector' => (string) $target['name'],
                    'x' => (string) (int) $target['x'],
                    'y' => (string) (int) $target['y'],
                ]);
            }
        });
    }

    private function homeSector(int $userId, mixed $homeSectorId): ?int
    {
        if (is_numeric($homeSectorId)) {
            $owned = $this->db->fetchInt('SELECT id FROM sectors WHERE id = ? AND user_id = ?', [(int) $homeSectorId, $userId]);
            if ($owned > 0) {
                return $owned;
            }
        }
        $first = $this->db->fetchInt('SELECT id FROM sectors WHERE user_id = ? ORDER BY id LIMIT 1', [$userId]);

        return $first > 0 ? $first : null;
    }

    // ---------------------------------------------------------------- Hacken

    /**
     * Hackangriff auf einen fremden Sektor.
     *
     * @param 'gebaeude'|'lager'|'einheiten' $kind
     * @return array{result: 'erfolg'|'fehlschlag'|'enttarnt', report_id: int|null}
     */
    public function hack(int $userId, int $sectorId, int $x, int $y, string $kind, ?int $roll = null): array
    {
        if (!in_array($kind, ['gebaeude', 'lager', 'einheiten'], true)) {
            throw new GameException('Bitte wähle aus, welche Informationen gehackt werden sollen.');
        }

        return $this->db->transaction(function () use ($userId, $sectorId, $x, $y, $kind, $roll): array {
            $level = $this->requireFinanceComplex($userId, $sectorId);
            $target = $this->db->fetch('SELECT * FROM sectors WHERE x = ? AND y = ?', [$x, $y]);
            if ($target === null) {
                throw new GameException('An diesen Koordinaten liegt kein Sektor.');
            }
            $victimId = (int) $target['user_id'];
            if ($victimId === $userId) {
                throw new GameException('Du kannst deine eigenen Sektoren nicht hacken.');
            }

            $now = $this->clock->now();
            $this->economy->accrue($sectorId, $now);
            $this->economy->pay($sectorId, new Cost(geld: $this->catalog->financeInt('hack_cost')));

            $chance = ($roll ?? random_int(1, 100)) + $level + $this->hackBonus($sectorId) + (int) $this->catalog->researchEffect($this->economy->researchLevels($userId), 'hack');
            $place = sprintf('(%d|%d)', $x, $y);

            if ($chance < $this->catalog->financeInt('hack_trace_threshold')) {
                $hacker = (string) $this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$userId]);
                $this->messenger->system(
                    $victimId,
                    'Hackangriff',
                    'Es fand ein Hackangriff auf {place} statt. Der Gegner konnte [b]keine Informationen hacken[/b] und hinterließ Spuren, so konnten unsere Leute die Herkunft feststellen. Es wird vermutet, dass {player} dahintersteckt.',
                    ['place' => $place, 'player' => $hacker],
                );

                return ['result' => 'enttarnt', 'report_id' => null];
            }

            if ($chance < $this->catalog->financeInt('hack_success_threshold')) {
                $this->messenger->system(
                    $victimId,
                    'Hackangriff',
                    'Es fand ein Hackangriff auf {place} statt. Der Gegner konnte zwar [b]keine Informationen hacken[/b], allerdings ist die Herkunft unbekannt.',
                    ['place' => $place],
                );

                return ['result' => 'fehlschlag', 'report_id' => null];
            }

            $this->economy->accrue((int) $target['id'], $now);
            $data = match ($kind) {
                'gebaeude' => $this->db->fetchAll('SELECT type, level, field FROM buildings WHERE sector_id = ? ORDER BY field', [(int) $target['id']]),
                'lager' => $this->economy->stock((int) $target['id']),
                'einheiten' => $this->db->fetchAll('SELECT type, quantity FROM units WHERE sector_id = ? AND quantity > 0', [(int) $target['id']]),
            };
            $reportId = $this->db->insert('hack_reports', [
                'hacker_id' => $userId,
                'victim_id' => $victimId,
                'kind' => $kind,
                'x' => $x,
                'y' => $y,
                'data' => json_encode($data, JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);
            $this->messenger->system(
                $victimId,
                'Hackangriff',
                'Es fand ein Hackangriff auf {place} statt. Dabei wurden [b]Informationen gehackt[/b] und keinerlei Spuren hinterlassen, welche auf die Herkunft der Hacker hindeuten.',
                ['place' => $place],
            );

            return ['result' => 'erfolg', 'report_id' => $reportId];
        });
    }

    /** Tunnelspäher im Sektor verbessern Hackangriffe: +2 je Späher, höchstens +20. */
    public function hackBonus(int $sectorId): int
    {
        $bonus = 0;
        foreach ($this->db->fetchAll('SELECT type, quantity FROM units WHERE sector_id = ? AND quantity > 0', [$sectorId]) as $row) {
            if ($this->catalog->unitHasTrait((string) $row['type'], 'hack_bonus')) {
                $bonus += 2 * (int) $row['quantity'];
            }
        }

        return min(20, $bonus);
    }

    /** @return list<array<string, mixed>> */
    public function hackReports(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT h.*, u.name AS victim_name FROM hack_reports h LEFT JOIN users u ON u.id = h.victim_id
             WHERE h.hacker_id = ? ORDER BY h.created_at DESC',
            [$userId],
        );
    }

    /** @return array<string, mixed>|null */
    public function hackReport(int $userId, int $reportId): ?array
    {
        $report = $this->db->fetch(
            'SELECT h.*, u.name AS victim_name FROM hack_reports h LEFT JOIN users u ON u.id = h.victim_id
             WHERE h.id = ? AND h.hacker_id = ?',
            [$reportId, $userId],
        );
        if ($report !== null) {
            $report['data'] = json_decode((string) $report['data'], true, 16, JSON_THROW_ON_ERROR);
        }

        return $report;
    }
}
