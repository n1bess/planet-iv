<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\Game\Catalog;
use MarsBattle\Game\GameException;

/**
 * Allianzen: Gründung, Beitritt per Passwort, Austritt, Verwaltung (Ränge,
 * Rechte, Rauswurf), Allianzboard, Logbuch und Allianzkasse.
 */
final class AllianceService
{
    public const int TAG_MAX = 5;
    public const int NAME_MAX = 50;
    public const int POST_MAX = 160;

    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly ImageUploader $uploader,
        private readonly Clock $clock,
    ) {}

    /** @return array<string, mixed>|null */
    public function find(int $allianceId): ?array
    {
        $alliance = $this->db->fetch('SELECT * FROM alliances WHERE id = ?', [$allianceId]);
        if ($alliance !== null) {
            $alliance['points'] = $this->db->fetchInt('SELECT COALESCE(SUM(points), 0) FROM users WHERE alliance_id = ?', [$allianceId]);
            $alliance['member_count'] = $this->db->fetchInt('SELECT COUNT(*) FROM users WHERE alliance_id = ?', [$allianceId]);
        }

        return $alliance;
    }

    /** @return array<string, mixed>|null */
    public function findByTag(string $tag): ?array
    {
        $id = $this->db->fetchInt('SELECT id FROM alliances WHERE tag = ?', [$tag]);

        return $id > 0 ? $this->find($id) : null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll('SELECT id, name, tag FROM alliances ORDER BY name');
    }

    /** @return array{0: int, 1: bool} [Allianz-ID, Admin?] des Spielers */
    private function membership(int $userId): array
    {
        $row = $this->db->fetch('SELECT alliance_id, alliance_admin FROM users WHERE id = ?', [$userId]);

        return [(int) ($row['alliance_id'] ?? 0), (int) ($row['alliance_admin'] ?? 0) === 1];
    }

    private function requireMember(int $userId): int
    {
        [$allianceId] = $this->membership($userId);
        if ($allianceId === 0) {
            throw new GameException('Du bist in keiner Allianz.');
        }

        return $allianceId;
    }

    private function requireAdmin(int $userId): int
    {
        [$allianceId, $admin] = $this->membership($userId);
        if ($allianceId === 0 || !$admin) {
            throw new GameException('Dafür benötigst du Administratorrechte in deiner Allianz.');
        }

        return $allianceId;
    }

    /**
     * Schreibt einen Logbucheintrag als deutsche Textvorlage mit Platzhaltern; übersetzt wird erst
     * bei der Anzeige, damit jedes Mitglied den Eintrag in seiner Sprache liest.
     *
     * @param array<string, string|int|float> $params
     */
    private function log(int $allianceId, string $category, string $text, array $params = []): void
    {
        $this->db->insert('alliance_log', [
            'alliance_id' => $allianceId,
            'category' => $category,
            'text' => mb_substr($text, 0, 255),
            'params' => $params === [] ? null : json_encode($params, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => $this->clock->now(),
        ]);
    }

    private function userName(int $userId): string
    {
        return (string) $this->db->fetchValue('SELECT name FROM users WHERE id = ?', [$userId]);
    }

    // ------------------------------------------------------ Gründen/Beitreten

    public function found(int $userId, string $tag, string $name, string $password): int
    {
        $tag = trim($tag);
        $name = trim($name);
        if ($tag === '' || $name === '') {
            throw new GameException('Ein Eingabefeld wurde leer gelassen.');
        }
        if (mb_strlen($tag) > self::TAG_MAX || mb_strlen($name) > self::NAME_MAX) {
            throw new GameException('Der Allianztag darf maximal 5, der Name maximal 50 Zeichen lang sein.');
        }
        if (mb_strlen($password) < 4) {
            throw new GameException('Das Allianzpasswort muss mindestens 4 Zeichen lang sein.');
        }

        return $this->db->transaction(function () use ($userId, $tag, $name, $password): int {
            if ($this->membership($userId)[0] !== 0) {
                throw new GameException('Du bist schon in einer Allianz.');
            }
            if ($this->db->fetchInt('SELECT COUNT(*) FROM alliances WHERE LOWER(name) = LOWER(?) OR LOWER(tag) = LOWER(?)', [$name, $tag]) > 0) {
                throw new GameException('Der Allianzname oder Tag ist schon vergeben.');
            }
            $allianceId = $this->db->insert('alliances', [
                'name' => $name,
                'tag' => $tag,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'founder_id' => $userId,
                'founded_at' => $this->clock->now(),
                'description' => '',
            ]);
            $this->db->execute(
                "UPDATE users SET alliance_id = ?, alliance_rank = 'Admin', alliance_admin = 1 WHERE id = ?",
                [$allianceId, $userId],
            );
            $this->log($allianceId, 'beitritt', '{player} hat die Allianz gegründet.', ['player' => $this->userName($userId)]);

            return $allianceId;
        });
    }

    public function join(int $userId, int $allianceId, string $password): void
    {
        $this->db->transaction(function () use ($userId, $allianceId, $password): void {
            if ($this->membership($userId)[0] !== 0) {
                throw new GameException('Du bist schon in einer Allianz.');
            }
            $alliance = $this->db->fetch('SELECT id, password_hash FROM alliances WHERE id = ?', [$allianceId]);
            if ($alliance === null || !password_verify($password, (string) $alliance['password_hash'])) {
                throw new GameException('Allianz oder Passwort ist falsch.');
            }
            $this->db->execute(
                "UPDATE users SET alliance_id = ?, alliance_rank = 'Mitglied', alliance_admin = 0 WHERE id = ?",
                [$allianceId, $userId],
            );
            $this->log($allianceId, 'beitritt', '{player} ist der Allianz beigetreten.', ['player' => $this->userName($userId)]);
        });
    }

    public function leave(int $userId): void
    {
        $this->db->transaction(function () use ($userId): void {
            $allianceId = $this->requireMember($userId);
            $admins = $this->db->fetchInt('SELECT COUNT(*) FROM users WHERE alliance_id = ? AND alliance_admin = 1 AND id <> ?', [$allianceId, $userId]);
            $members = $this->db->fetchInt('SELECT COUNT(*) FROM users WHERE alliance_id = ? AND id <> ?', [$allianceId, $userId]);
            if ($members > 0 && $admins === 0 && $this->membership($userId)[1]) {
                throw new GameException('Ernenne zuerst einen anderen Administrator, bevor du die Allianz verlässt.');
            }
            $this->db->execute("UPDATE users SET alliance_id = NULL, alliance_rank = '', alliance_admin = 0 WHERE id = ?", [$userId]);
            if ($members === 0) {
                $this->dissolveAlliance($allianceId);

                return;
            }
            $this->log($allianceId, 'austritt', '{player} hat die Allianz verlassen.', ['player' => $this->userName($userId)]);
        });
    }

    public function dissolve(int $userId): void
    {
        $this->db->transaction(function () use ($userId): void {
            $allianceId = $this->requireAdmin($userId);
            $this->db->execute("UPDATE users SET alliance_id = NULL, alliance_rank = '', alliance_admin = 0 WHERE alliance_id = ?", [$allianceId]);
            $this->dissolveAlliance($allianceId);
        });
    }

    private function dissolveAlliance(int $allianceId): void
    {
        $this->uploader->delete('alliances', $allianceId);
        $this->db->execute('DELETE FROM alliances WHERE id = ?', [$allianceId]);
    }

    // ------------------------------------------------------------- Mitglieder

    /** @return list<array<string, mixed>> */
    public function members(int $allianceId): array
    {
        return $this->db->fetchAll(
            'SELECT id, name, points, alliance_rank, alliance_admin, last_active_at, avatar_ext FROM users
             WHERE alliance_id = ? ORDER BY points DESC, name',
            [$allianceId],
        );
    }

    /** @param 'rang'|'befoerdern'|'degradieren'|'kick' $action */
    public function manageMember(int $userId, int $memberId, string $action, string $rank = ''): void
    {
        $this->db->transaction(function () use ($userId, $memberId, $action, $rank): void {
            $allianceId = $this->requireAdmin($userId);
            $member = $this->db->fetch('SELECT id, name, alliance_id FROM users WHERE id = ?', [$memberId]);
            if ($member === null || (int) $member['alliance_id'] !== $allianceId) {
                throw new GameException('Dieser Spieler ist nicht in deiner Allianz.');
            }
            $name = (string) $member['name'];
            $admin = $this->userName($userId);

            switch ($action) {
                case 'rang':
                    $rank = mb_substr(trim($rank), 0, 50);
                    $this->db->execute('UPDATE users SET alliance_rank = ? WHERE id = ?', [$rank, $memberId]);
                    $this->log($allianceId, 'profil', '{admin} hat den Rang von {player} auf „{rank}“ gesetzt.', ['admin' => $admin, 'player' => $name, 'rank' => $rank]);
                    break;
                case 'befoerdern':
                    $this->db->execute('UPDATE users SET alliance_admin = 1 WHERE id = ?', [$memberId]);
                    $this->log($allianceId, 'profil', '{admin} hat {player} Administratorrechte gegeben.', ['admin' => $admin, 'player' => $name]);
                    break;
                case 'degradieren':
                    if ($memberId === $userId) {
                        throw new GameException('Du kannst dir die Rechte nicht selbst entziehen.');
                    }
                    $this->db->execute('UPDATE users SET alliance_admin = 0 WHERE id = ?', [$memberId]);
                    $this->log($allianceId, 'profil', '{admin} hat {player} die Administratorrechte entzogen.', ['admin' => $admin, 'player' => $name]);
                    break;
                case 'kick':
                    if ($memberId === $userId) {
                        throw new GameException('Du kannst dich nicht selbst hinauswerfen. Nutze „Allianz verlassen“.');
                    }
                    $this->db->execute("UPDATE users SET alliance_id = NULL, alliance_rank = '', alliance_admin = 0 WHERE id = ?", [$memberId]);
                    $this->log($allianceId, 'kick', '{admin} hat {player} aus der Allianz geworfen.', ['admin' => $admin, 'player' => $name]);
                    break;
            }
        });
    }

    // ---------------------------------------------------------- Einstellungen

    public function updateSettings(int $userId, string $name, string $description, string $website, bool $boardEnabled): void
    {
        $name = trim($name);
        $website = trim($website);
        if ($name === '' || mb_strlen($name) > self::NAME_MAX) {
            throw new GameException('Der Allianzname muss 1–50 Zeichen lang sein.');
        }
        if ($website !== '' && (filter_var($website, FILTER_VALIDATE_URL) === false || preg_match('#^https?://#i', $website) !== 1)) {
            throw new GameException('Die Webseite muss mit http:// oder https:// beginnen.');
        }
        if (mb_strlen($description) > 5000) {
            throw new GameException('Der Allianztext ist zu lang.');
        }

        $this->db->transaction(function () use ($userId, $name, $description, $website, $boardEnabled): void {
            $allianceId = $this->requireAdmin($userId);
            if ($this->db->fetchInt('SELECT COUNT(*) FROM alliances WHERE LOWER(name) = LOWER(?) AND id <> ?', [$name, $allianceId]) > 0) {
                throw new GameException('Dieser Allianzname ist schon vergeben.');
            }
            $this->db->execute(
                'UPDATE alliances SET name = ?, description = ?, website = ?, board_enabled = ? WHERE id = ?',
                [$name, trim($description), $website, $boardEnabled ? 1 : 0, $allianceId],
            );
            $this->log($allianceId, 'profil', '{player} hat das Allianzprofil bearbeitet.', ['player' => $this->userName($userId)]);
        });
    }

    public function changePassword(int $userId, string $password): void
    {
        if (mb_strlen($password) < 4) {
            throw new GameException('Das Allianzpasswort muss mindestens 4 Zeichen lang sein.');
        }
        $allianceId = $this->requireAdmin($userId);
        $this->db->execute('UPDATE alliances SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $allianceId]);
        $this->log($allianceId, 'profil', 'Allianzpasswort wurde geändert.');
    }

    /** @param array{name: string, tmp_name: string, size: int, error: int}|null $file */
    public function uploadAvatar(int $userId, ?array $file): void
    {
        $allianceId = $this->requireAdmin($userId);
        $extension = $this->uploader->store($file, 'alliances', $allianceId);
        $this->db->execute('UPDATE alliances SET avatar_ext = ? WHERE id = ?', [$extension, $allianceId]);
    }

    // ------------------------------------------------------------ Board/Log

    public function post(int $userId, string $body): void
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > self::POST_MAX) {
            throw new GameException('Ein Eintrag muss 1–160 Zeichen lang sein.');
        }
        $allianceId = $this->requireMember($userId);
        $enabled = $this->db->fetchInt('SELECT board_enabled FROM alliances WHERE id = ?', [$allianceId]) === 1;
        if (!$enabled) {
            throw new GameException('Das Allianzboard ist deaktiviert.');
        }
        $this->db->insert('alliance_posts', ['alliance_id' => $allianceId, 'user_id' => $userId, 'body' => $body, 'created_at' => $this->clock->now()]);
    }

    /** @return list<array<string, mixed>> */
    public function posts(int $allianceId): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, u.name AS author_name, u.avatar_ext FROM alliance_posts p LEFT JOIN users u ON u.id = p.user_id
             WHERE p.alliance_id = ? ORDER BY p.created_at DESC, p.id DESC LIMIT ' . $this->catalog->allianceBoardLimit(),
            [$allianceId],
        );
    }

    /** @return list<array<string, mixed>> Einträge mit "message" in der aktuellen Sprache */
    public function logEntries(int $allianceId, string $category = ''): array
    {
        $entries = array_key_exists($category, $this->catalog->allianceLogCategories())
            ? $this->db->fetchAll(
                'SELECT * FROM alliance_log WHERE alliance_id = ? AND category = ? ORDER BY created_at DESC, id DESC LIMIT 200',
                [$allianceId, $category],
            )
            : $this->db->fetchAll('SELECT * FROM alliance_log WHERE alliance_id = ? ORDER BY created_at DESC, id DESC LIMIT 200', [$allianceId]);

        foreach ($entries as &$entry) {
            $params = is_string($entry['params'] ?? null) ? json_decode($entry['params'], true) : null;
            /** @var array<string, string|int|float> $values */
            $values = is_array($params) ? $params : [];
            // Ältere Einträge enthalten den fertigen deutschen Text und bleiben so, wie sie sind.
            $entry['message'] = t((string) $entry['text'], $values);
        }

        return $entries;
    }

    public function deleteLogEntry(int $userId, int $entryId): void
    {
        $allianceId = $this->requireAdmin($userId);
        $this->db->execute('DELETE FROM alliance_log WHERE id = ? AND alliance_id = ?', [$entryId, $allianceId]);
    }
}
