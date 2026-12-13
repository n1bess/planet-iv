<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\Game\GameException;
use MarsBattle\Game\Messenger;

/**
 * Werkzeuge der Spielleitung: Spieler verwalten (verwarnen, sperren, Rollen, Namen), Hinweise auf
 * Multi-Accounts und Pushing, Statistik. Jede Aktion landet mit Begründung im Admin-Protokoll.
 */
final class AdminService
{
    public const int ROLE_PLAYER = 1;
    public const int ROLE_MODERATOR = 2;
    public const int ROLE_ADMIN = 3;

    public function __construct(
        private readonly Database $db,
        private readonly Messenger $messenger,
        private readonly AuthService $auth,
        private readonly Clock $clock,
        private readonly int $worldSize,
        private readonly int $onlineThreshold,
    ) {}

    /**
     * Ist die Sperre eines Spielers gerade wirksam? Abgelaufene befristete Sperren zählen nicht.
     *
     * @param array<string, mixed> $user
     */
    public static function isBanned(array $user, int $now): bool
    {
        if ((int) ($user['banned'] ?? 0) !== 1) {
            return false;
        }
        $until = $user['banned_until'] ?? null;

        return $until === null || (int) $until > $now;
    }

    // ------------------------------------------------------------- Statistik

    /** @return array<string, int|float> */
    public function statistics(): array
    {
        $now = $this->clock->now();
        /** @param list<int> $params */
        $count = fn(string $sql, array $params = []): int => $this->db->fetchInt($sql, $params);
        $sectors = $count('SELECT COUNT(*) FROM sectors');

        return [
            'players' => $count('SELECT COUNT(*) FROM users WHERE activated_at IS NOT NULL'),
            'online' => $count('SELECT COUNT(*) FROM users WHERE last_active_at >= ?', [$now - $this->onlineThreshold]),
            'active_day' => $count('SELECT COUNT(*) FROM users WHERE last_active_at >= ?', [$now - 86400]),
            'active_week' => $count('SELECT COUNT(*) FROM users WHERE last_active_at >= ?', [$now - 7 * 86400]),
            'new_week' => $count('SELECT COUNT(*) FROM users WHERE created_at >= ?', [$now - 7 * 86400]),
            'unactivated' => $count('SELECT COUNT(*) FROM users WHERE activated_at IS NULL'),
            'vacation' => $count('SELECT COUNT(*) FROM users WHERE vacation_mode = 1'),
            'banned' => $count('SELECT COUNT(*) FROM users WHERE banned = 1 AND (banned_until IS NULL OR banned_until > ?)', [$now]),
            'sectors' => $sectors,
            'occupancy' => round($sectors * 100 / max(1, $this->worldSize ** 2), 1),
            'alliances' => $count('SELECT COUNT(*) FROM alliances'),
            'movements' => $count('SELECT COUNT(*) FROM movements'),
            'posts_week' => $count('SELECT COUNT(*) FROM forum_posts WHERE created_at >= ?', [$now - 7 * 86400]),
            'messages_day' => $count("SELECT COUNT(*) FROM messages WHERE kind = 'nachricht' AND created_at >= ?", [$now - 86400]),
            'open_tickets' => $count("SELECT COUNT(*) FROM tickets WHERE status = 'offen'"),
            'open_reports' => $count('SELECT COUNT(*) FROM forum_reports WHERE resolved = 0'),
        ];
    }

    /** @return list<array{day: int, count: int}> Neuanmeldungen der letzten Tage (ältester zuerst) */
    public function registrationsPerDay(int $days = 14): array
    {
        $today = intdiv($this->clock->now(), 86400) * 86400;
        $result = [];
        for ($i = $days - 1; $i >= 0; --$i) {
            $start = $today - $i * 86400;
            $result[] = ['day' => $start, 'count' => $this->db->fetchInt('SELECT COUNT(*) FROM users WHERE created_at >= ? AND created_at < ?', [$start, $start + 86400])];
        }

        return $result;
    }

    // --------------------------------------------------------------- Spieler

    /** @return list<array<string, mixed>> */
    public function search(string $term): array
    {
        $term = trim($term);
        $columns = 'id, name, email, role, created_at, last_active_at, last_ip, banned, banned_until, vacation_mode, points, activated_at';
        if ($term === '') {
            return $this->db->fetchAll("SELECT $columns FROM users ORDER BY created_at DESC LIMIT 50");
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)) . '%';

        return $this->db->fetchAll(
            "SELECT $columns FROM users WHERE LOWER(name) LIKE ? OR LOWER(email) LIKE ? OR last_ip = ? ORDER BY name LIMIT 100",
            [$like, $like, $term],
        );
    }

    /** @return array<string, mixed> Spieler mit Sektoren, Allianz, verbundenen Accounts, Verkehr und Protokoll */
    public function player(int $userId): array
    {
        $user = $this->db->fetch(
            'SELECT u.*, a.tag AS alliance_tag, a.name AS alliance_name FROM users u LEFT JOIN alliances a ON a.id = u.alliance_id WHERE u.id = ?',
            [$userId],
        ) ?? throw new GameException('Unbekannter Spieler.');

        $user['sectors'] = $this->db->fetchAll('SELECT id, name, x, y FROM sectors WHERE user_id = ? ORDER BY id', [$userId]);
        $user['same_ip'] = $user['last_ip'] === ''
            ? []
            : $this->db->fetchAll('SELECT id, name, last_active_at FROM users WHERE last_ip = ? AND id <> ? ORDER BY name', [$user['last_ip'], $userId]);
        $user['networks'] = $this->db->fetchAll(
            'SELECT DISTINCT u.id, u.name FROM network_entries n JOIN users u ON u.id = CASE WHEN n.user_id = ? THEN n.partner_id ELSE n.user_id END
             WHERE n.user_id = ? OR n.partner_id = ? ORDER BY u.name',
            [$userId, $userId, $userId],
        );
        $user['transfers'] = $this->db->fetchAll(
            'SELECT t.amount, t.created_at, t.sender_id, s.name AS sender_name, r.name AS recipient_name FROM transfers t
             LEFT JOIN users s ON s.id = t.sender_id LEFT JOIN users r ON r.id = t.recipient_id
             WHERE t.sender_id = ? OR t.recipient_id = ? ORDER BY t.created_at DESC LIMIT 20',
            [$userId, $userId],
        );
        $user['deliveries'] = $this->db->fetchAll(
            'SELECT d.stahl, d.wasser, d.uran, d.created_at, d.sender_id, s.name AS sender_name, r.name AS recipient_name FROM deliveries d
             LEFT JOIN users s ON s.id = d.sender_id LEFT JOIN users r ON r.id = d.recipient_id
             WHERE d.sender_id = ? OR d.recipient_id = ? ORDER BY d.created_at DESC LIMIT 20',
            [$userId, $userId],
        );
        $user['log'] = $this->log($userId);

        return $user;
    }

    /** Verwarnung als Systemnachricht; der Text der Spielleitung wird nicht übersetzt. */
    public function warn(int $adminId, int $userId, string $text): void
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > 2000) {
            throw new GameException('Bitte gib einen Grund mit höchstens 2.000 Zeichen an.');
        }
        $this->requireTarget($adminId, $userId);
        $this->messenger->systemComposed($userId, static fn(): array => [
            t('Verwarnung durch die Spielleitung'),
            $text . "\n\n" . t('Bei weiteren Verstößen droht eine Sperre. Fragen beantwortet der Support.'),
        ]);
        $this->record($adminId, 'warn', $userId, $text);
    }

    /** Sperrt einen Spieler; $days = null bedeutet dauerhaft. */
    public function ban(int $adminId, int $userId, ?int $days, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 255) {
            throw new GameException('Bitte gib einen Grund mit höchstens 255 Zeichen an.');
        }
        if ($days !== null && ($days < 1 || $days > 365)) {
            throw new GameException('Eine befristete Sperre dauert 1 bis 365 Tage.');
        }
        $target = $this->requireTarget($adminId, $userId);
        if ((int) $target['role'] >= self::ROLE_ADMIN) {
            throw new GameException('Administratoren können nicht gesperrt werden. Entziehe zuerst die Rechte.');
        }
        $until = $days === null ? null : $this->clock->now() + $days * 86400;
        $this->db->execute('UPDATE users SET banned = 1, banned_until = ?, ban_reason = ? WHERE id = ?', [$until, $reason, $userId]);
        $this->record($adminId, 'ban', $userId, ($days === null ? '∞' : $days . ' d') . ': ' . $reason);
    }

    public function unban(int $adminId, int $userId): void
    {
        $this->requireTarget($adminId, $userId);
        $this->db->execute("UPDATE users SET banned = 0, banned_until = NULL, ban_reason = '' WHERE id = ?", [$userId]);
        $this->record($adminId, 'unban', $userId, '');
    }

    public function setRole(int $adminId, int $userId, int $role): void
    {
        if (!in_array($role, [self::ROLE_PLAYER, self::ROLE_MODERATOR, self::ROLE_ADMIN], true)) {
            throw new GameException('Unbekannte Rolle.');
        }
        $target = $this->requireTarget($adminId, $userId);
        $this->db->execute('UPDATE users SET role = ? WHERE id = ?', [$role, $userId]);
        $this->record($adminId, 'role', $userId, (int) $target['role'] . ' → ' . $role);
    }

    public function sendPasswordReset(int $adminId, int $userId): void
    {
        $target = $this->requireTarget($adminId, $userId);
        if ($target['activated_at'] === null) {
            throw new GameException('Das Konto ist noch nicht freigeschaltet.');
        }
        $this->auth->requestPasswordReset((string) $target['email']);
        $this->record($adminId, 'password_reset', $userId, '');
    }

    public function renamePlayer(int $adminId, int $userId, string $name): void
    {
        $name = trim($name);
        if (preg_match('/^[\p{L}\p{N}_\-]{' . AuthService::NAME_MIN . ',' . AuthService::NAME_MAX . '}$/u', $name) !== 1) {
            throw new GameException('Der Spielername muss {min}–{max} Zeichen lang sein und darf nur Buchstaben, Ziffern, _ und - enthalten.', [
                'min' => AuthService::NAME_MIN,
                'max' => AuthService::NAME_MAX,
            ]);
        }
        $target = $this->requireTarget($adminId, $userId, allowSelf: true);
        if ($this->db->fetchInt('SELECT COUNT(*) FROM users WHERE LOWER(name) = LOWER(?) AND id <> ?', [$name, $userId]) > 0) {
            throw new GameException('Dieser Spielername ist bereits vergeben.');
        }
        $this->db->execute('UPDATE users SET name = ? WHERE id = ?', [$name, $userId]);
        $this->record($adminId, 'rename_player', $userId, $target['name'] . ' → ' . $name);
    }

    public function renameSector(int $adminId, int $sectorId, string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 25) {
            throw new GameException('Der Sektorname muss mindestens 1 Zeichen und darf maximal 25 Zeichen lang sein.');
        }
        $sector = $this->db->fetch('SELECT id, user_id, name FROM sectors WHERE id = ?', [$sectorId])
            ?? throw new GameException('An diesen Koordinaten liegt kein Sektor.');
        $this->db->execute('UPDATE sectors SET name = ? WHERE id = ?', [$name, $sectorId]);
        $this->record($adminId, 'rename_sector', (int) $sector['user_id'], $sector['name'] . ' → ' . $name);
    }

    public function renameAlliance(int $adminId, int $allianceId, string $tag, string $name): void
    {
        $tag = trim($tag);
        $name = trim($name);
        if ($tag === '' || $name === '' || mb_strlen($tag) > 5 || mb_strlen($name) > 50) {
            throw new GameException('Der Allianztag darf maximal 5, der Name maximal 50 Zeichen lang sein.');
        }
        $alliance = $this->db->fetch('SELECT id, tag, name, founder_id FROM alliances WHERE id = ?', [$allianceId])
            ?? throw new GameException('Diese Allianz existiert nicht.');
        if ($this->db->fetchInt('SELECT COUNT(*) FROM alliances WHERE (LOWER(tag) = LOWER(?) OR LOWER(name) = LOWER(?)) AND id <> ?', [$tag, $name, $allianceId]) > 0) {
            throw new GameException('Der Allianzname oder Tag ist schon vergeben.');
        }
        $this->db->execute('UPDATE alliances SET tag = ?, name = ? WHERE id = ?', [$tag, $name, $allianceId]);
        $founder = $alliance['founder_id'] !== null ? (int) $alliance['founder_id'] : null;
        $this->record($adminId, 'rename_alliance', $founder, sprintf('[%s] %s → [%s] %s', $alliance['tag'], $alliance['name'], $tag, $name));
    }

    // --------------------------------------------------------- Multi-Accounts

    /**
     * Hinweise auf Mehrfach-Accounts und Pushing: Spieler mit gleicher IP-Adresse sowie Credits und
     * Rohstoffe, die zwischen verbundenen Accounts (gleiche IP oder eingetragenes Netzwerk) geflossen sind.
     *
     * @return array{groups: list<array{ip: string, members: list<array<string, mixed>>}>, flows: list<array<string, mixed>>}
     */
    public function multiAccounts(): array
    {
        $groups = [];
        foreach ($this->db->fetchAll(
            "SELECT last_ip FROM users WHERE last_ip <> '' AND activated_at IS NOT NULL GROUP BY last_ip HAVING COUNT(*) > 1 ORDER BY COUNT(*) DESC LIMIT 50",
        ) as $row) {
            $groups[] = [
                'ip' => (string) $row['last_ip'],
                'members' => $this->db->fetchAll(
                    'SELECT id, name, last_active_at, banned, banned_until FROM users WHERE last_ip = ? AND activated_at IS NOT NULL ORDER BY name',
                    [$row['last_ip']],
                ),
            ];
        }

        // Verbundene Paare: gleiche IP oder Netzwerk-Eintrag.
        $pairs = [];
        foreach ($groups as $group) {
            $ids = array_map(static fn(array $m): int => (int) $m['id'], $group['members']);
            foreach ($ids as $a) {
                foreach ($ids as $b) {
                    if ($a < $b) {
                        $pairs[$a . '-' . $b] = [$a, $b, 'ip'];
                    }
                }
            }
        }
        foreach ($this->db->fetchAll('SELECT user_id, partner_id FROM network_entries') as $row) {
            [$a, $b] = [min((int) $row['user_id'], (int) $row['partner_id']), max((int) $row['user_id'], (int) $row['partner_id'])];
            $pairs[$a . '-' . $b] ??= [$a, $b, 'network'];
        }

        $flows = [];
        foreach ($pairs as [$a, $b, $reason]) {
            $credits = $this->db->fetchInt(
                'SELECT COALESCE(SUM(amount), 0) FROM transfers WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)',
                [$a, $b, $b, $a],
            );
            $resources = (float) ($this->db->fetchValue(
                'SELECT COALESCE(SUM(stahl + wasser + uran), 0) FROM deliveries WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)',
                [$a, $b, $b, $a],
            ) ?? 0);
            if ($credits === 0 && $resources <= 0) {
                continue;
            }
            $names = $this->db->fetchAll('SELECT id, name FROM users WHERE id IN (?, ?) ORDER BY id', [$a, $b]);
            $flows[] = ['players' => $names, 'reason' => $reason, 'credits' => $credits, 'resources' => $resources];
        }
        usort($flows, static fn(array $x, array $y): int => ($y['credits'] + $y['resources']) <=> ($x['credits'] + $x['resources']));

        return ['groups' => $groups, 'flows' => $flows];
    }

    // ------------------------------------------------------------- Protokoll

    /** @return list<array<string, mixed>> */
    public function log(?int $userId = null, int $limit = 200): array
    {
        $sql = 'SELECT l.*, a.name AS admin_name, t.name AS target_name FROM admin_log l
                LEFT JOIN users a ON a.id = l.admin_id LEFT JOIN users t ON t.id = l.target_user_id';

        return $userId === null
            ? $this->db->fetchAll($sql . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . max(1, $limit))
            : $this->db->fetchAll($sql . ' WHERE l.target_user_id = ? ORDER BY l.created_at DESC, l.id DESC LIMIT ' . max(1, $limit), [$userId]);
    }

    /** Hält eine allgemeine Admin-Aktion fest (z. B. Rundmail). */
    public function record(int $adminId, string $action, ?int $targetUserId, string $details): void
    {
        $this->db->insert('admin_log', [
            'admin_id' => $adminId,
            'action' => $action,
            'target_user_id' => $targetUserId,
            'details' => mb_substr($details, 0, 2000),
            'created_at' => $this->clock->now(),
        ]);
    }

    /** @return array<string, mixed> */
    private function requireTarget(int $adminId, int $userId, bool $allowSelf = false): array
    {
        if (!$allowSelf && $adminId === $userId) {
            throw new GameException('Diese Aktion kannst du nicht auf dein eigenes Konto anwenden.');
        }

        return $this->db->fetch('SELECT * FROM users WHERE id = ?', [$userId]) ?? throw new GameException('Unbekannter Spieler.');
    }
}
