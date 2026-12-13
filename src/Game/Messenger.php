<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\I18n\Translator;

/**
 * Ingame-Nachrichten (IGM): Posteingang, Postausgang und Systemberichte.
 * Eine Nachricht existiert einmal und wird je Seite (Absender/Empfänger)
 * unabhängig als gelöscht markiert.
 *
 * Systemnachrichten werden in der Sprache des Empfängers geschrieben (users.language).
 * Einmal zugestellte Berichte behalten ihre Sprache.
 */
final class Messenger
{
    public const int SUBJECT_MAX = 50;
    public const int PAGE_SIZE = 10;

    public function __construct(
        private readonly Database $db,
        private readonly Clock $clock,
    ) {}

    /**
     * Systemnachricht aus deutschen Textvorlagen mit {platzhaltern}; Betreff und Text werden
     * in der Sprache des Empfängers übersetzt, Zahlen in dessen Format ausgegeben.
     *
     * @param array<string, string|int|float> $params
     */
    public function system(int $recipientId, string $subject, string $body, array $params = []): void
    {
        $this->systemComposed($recipientId, static fn(): array => [t($subject, $params), t($body, $params)]);
    }

    /**
     * Systemnachricht, deren Betreff und Text erst in der Sprache des Empfängers zusammengesetzt
     * werden (z. B. Kampfberichte mit Einheitennamen).
     *
     * @param callable(): array{string, string} $compose
     */
    public function systemComposed(int $recipientId, callable $compose): void
    {
        [$subject, $body] = Translator::inLocale($this->language($recipientId), $compose);
        $this->insertSystem($recipientId, $subject, $body);
    }

    /** Sprache eines Spielers (Standard Deutsch). */
    public function language(int $userId): string
    {
        $language = (string) ($this->db->fetchValue('SELECT language FROM users WHERE id = ?', [$userId]) ?? 'de');

        return Translator::isSupported($language) ? $language : 'de';
    }

    private function insertSystem(int $recipientId, string $subject, string $body): void
    {
        $this->db->insert('messages', [
            'sender_id' => null,
            'recipient_id' => $recipientId,
            'kind' => 'system',
            'subject' => mb_substr($subject, 0, 100),
            'body' => $body,
            'created_at' => $this->clock->now(),
        ]);
    }

    /**
     * Sendet eine Nachricht an einen oder mehrere (kommagetrennte) Empfänger.
     *
     * @return int Anzahl zugestellter Nachrichten
     */
    public function send(int $senderId, string $recipients, string $subject, string $body): int
    {
        $subject = trim($subject);
        $body = trim($body);
        if ($subject === '' || $body === '') {
            throw new GameException('Ein wichtiges Eingabefeld wurde leer gelassen.');
        }
        if (mb_strlen($subject) > self::SUBJECT_MAX) {
            throw new GameException('Der Betreff darf maximal {max} Zeichen betragen.', ['max' => self::SUBJECT_MAX]);
        }
        if (mb_strlen($body) > 10000) {
            throw new GameException('Die Nachricht ist zu lang (maximal 10.000 Zeichen).');
        }

        $names = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $recipients)),
            static fn(string $name): bool => $name !== '',
        )));
        if ($names === [] || count($names) > 20) {
            throw new GameException('Bitte gib einen bis zwanzig Empfänger an.');
        }

        $ids = [];
        foreach ($names as $name) {
            $id = $this->db->fetchInt('SELECT id FROM users WHERE name = ?', [$name]);
            if ($id === 0) {
                throw new GameException('Der Empfänger „{name}“ existiert nicht.', ['name' => $name]);
            }
            $ids[] = $id;
        }

        $now = $this->clock->now();
        $this->db->transaction(function () use ($ids, $senderId, $subject, $body, $now): void {
            foreach ($ids as $recipientId) {
                $this->db->insert('messages', [
                    'sender_id' => $senderId,
                    'recipient_id' => $recipientId,
                    'kind' => 'nachricht',
                    'subject' => $subject,
                    'body' => $body,
                    'created_at' => $now,
                ]);
            }
        });

        return count($ids);
    }

    /** Rundmail des Administrators an alle Spieler (als Systemnachricht). */
    public function broadcast(string $subject, string $body): int
    {
        $count = 0;
        $this->db->transaction(function () use ($subject, $body, &$count): void {
            foreach ($this->db->fetchAll('SELECT id FROM users') as $row) {
                // Freier Text des Administrators – wird nicht übersetzt.
                $this->insertSystem((int) $row['id'], $subject, $body);
                ++$count;
            }
        });

        return $count;
    }

    /**
     * @param 'eingang'|'ausgang'|'berichte' $box
     * @return array{messages: list<array<string, mixed>>, total: int, pages: int}
     */
    public function box(int $userId, string $box, int $page): array
    {
        [$where, $params] = match ($box) {
            'eingang' => ["m.recipient_id = ? AND m.recipient_deleted = 0 AND m.kind = 'nachricht'", [$userId]],
            'berichte' => ["m.recipient_id = ? AND m.recipient_deleted = 0 AND m.kind = 'system'", [$userId]],
            'ausgang' => ['m.sender_id = ? AND m.sender_deleted = 0', [$userId]],
        };

        $total = $this->db->fetchInt('SELECT COUNT(*) FROM messages m WHERE ' . $where, $params);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $messages = $this->db->fetchAll(
            'SELECT m.*, s.name AS sender_name, r.name AS recipient_name
             FROM messages m
             LEFT JOIN users s ON s.id = m.sender_id
             LEFT JOIN users r ON r.id = m.recipient_id
             WHERE ' . $where . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset,
            $params,
        );

        return ['messages' => $messages, 'total' => $total, 'pages' => $pages];
    }

    /**
     * Liefert eine Nachricht, wenn der Spieler Absender oder Empfänger ist.
     * Beim Öffnen durch den Empfänger wird sie als gelesen markiert.
     *
     * @return array<string, mixed>|null
     */
    public function read(int $userId, int $messageId): ?array
    {
        $message = $this->db->fetch(
            'SELECT m.*, s.name AS sender_name, s.avatar_ext AS sender_avatar, r.name AS recipient_name, r.avatar_ext AS recipient_avatar
             FROM messages m
             LEFT JOIN users s ON s.id = m.sender_id
             LEFT JOIN users r ON r.id = m.recipient_id
             WHERE m.id = ? AND ((m.recipient_id = ? AND m.recipient_deleted = 0) OR (m.sender_id = ? AND m.sender_deleted = 0))',
            [$messageId, $userId, $userId],
        );
        if ($message === null) {
            return null;
        }

        if ((int) $message['recipient_id'] === $userId && $message['read_at'] === null) {
            $this->db->execute('UPDATE messages SET read_at = ? WHERE id = ?', [$this->clock->now(), $messageId]);
        }

        return $message;
    }

    /** @param list<int> $messageIds */
    public function delete(int $userId, array $messageIds): int
    {
        $deleted = 0;
        foreach ($messageIds as $id) {
            $deleted += $this->db->execute('UPDATE messages SET recipient_deleted = 1 WHERE id = ? AND recipient_id = ?', [$id, $userId]);
            $deleted += $this->db->execute('UPDATE messages SET sender_deleted = 1 WHERE id = ? AND sender_id = ?', [$id, $userId]);
        }
        // Von beiden Seiten gelöschte Nachrichten endgültig entfernen.
        $this->db->execute('DELETE FROM messages WHERE recipient_deleted = 1 AND (sender_deleted = 1 OR sender_id IS NULL)');

        return $deleted;
    }

    public function markReplied(int $userId, int $messageId): void
    {
        $this->db->execute('UPDATE messages SET replied = 1 WHERE id = ? AND recipient_id = ?', [$messageId, $userId]);
    }

    /** @return array{nachricht: int, system: int} ungelesene Nachrichten bzw. Berichte */
    public function unreadCounts(int $userId): array
    {
        $counts = ['nachricht' => 0, 'system' => 0];
        foreach ($this->db->fetchAll(
            'SELECT kind, COUNT(*) AS n FROM messages WHERE recipient_id = ? AND recipient_deleted = 0 AND read_at IS NULL GROUP BY kind',
            [$userId],
        ) as $row) {
            $kind = (string) $row['kind'];
            if (array_key_exists($kind, $counts)) {
                $counts[$kind] = (int) $row['n'];
            }
        }

        return $counts;
    }

    public function unreadCount(int $userId): int
    {
        return $this->db->fetchInt(
            'SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND recipient_deleted = 0 AND read_at IS NULL',
            [$userId],
        );
    }
}
