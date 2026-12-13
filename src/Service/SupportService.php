<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\Core\Mailer;
use MarsBattle\Game\GameException;

/**
 * Support-Tickets aus dem Spiel und das öffentliche Kontaktformular.
 */
final class SupportService
{
    public const array CATEGORIES = [
        'bug' => 'Schwerwiegender Bug/Fehler',
        'verstoss' => 'Verstoß melden',
        'sonstiges' => 'Sonstiges',
    ];

    /** Kontaktformular: höchstens so viele Nachrichten je Anschluss und Stunde. */
    public const int CONTACT_PER_HOUR = 3;
    /** Kontaktformular: höchstens so viele Links in Betreff und Nachricht. */
    public const int CONTACT_MAX_LINKS = 2;

    public function __construct(
        private readonly Database $db,
        private readonly Mailer $mailer,
        private readonly Clock $clock,
        private readonly string $contactAddress,
    ) {}

    public function createTicket(int $userId, string $category, string $body, bool $confirmed, string $ip): void
    {
        if (!array_key_exists($category, self::CATEGORIES)) {
            throw new GameException('Bitte wähle einen Betreff aus.');
        }
        $body = trim($body);
        if (mb_strlen($body) < 10 || mb_strlen($body) > 5000) {
            throw new GameException('Bitte beschreibe dein Anliegen in 10–5.000 Zeichen.');
        }
        if (!$confirmed) {
            throw new GameException('Bitte bestätige, dass du den Hinweis gelesen hast.');
        }
        $this->db->insert('tickets', [
            'user_id' => $userId,
            'category' => $category,
            'body' => $body,
            'ip' => $ip,
            'created_at' => $this->clock->now(),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function tickets(string $status = 'offen'): array
    {
        return $this->db->fetchAll(
            'SELECT t.*, u.name AS user_name FROM tickets t LEFT JOIN users u ON u.id = t.user_id WHERE t.status = ? ORDER BY t.created_at DESC',
            [$status],
        );
    }

    public function closeTicket(int $ticketId): void
    {
        $this->db->execute("UPDATE tickets SET status = 'erledigt' WHERE id = ?", [$ticketId]);
    }

    /**
     * Nachricht aus dem öffentlichen Kontaktformular an den Betreiber.
     *
     * @param string $ipKey HMAC der Absender-IP für die Bremse je Anschluss; leer = keine Bremse
     *                      (lokale oder private Adresse, etwa hinter einem Proxy)
     */
    public function contact(string $name, string $email, string $subject, string $message, string $ipKey = ''): void
    {
        $name = trim($name);
        $email = trim($email);
        $subject = trim($subject);
        $message = trim($message);
        if ($name === '' || $subject === '' || $message === '') {
            throw new GameException('Bitte fülle alle Felder aus.');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new GameException('Bitte gib eine gültige E-Mail-Adresse an.');
        }
        if (mb_strlen($message) > 5000 || mb_strlen($subject) > 100 || mb_strlen($name) > 50) {
            throw new GameException('Deine Nachricht ist zu lang.');
        }
        $this->rejectSpamContent($name, $subject, $message);

        $now = $this->clock->now();
        if ($ipKey !== '' && $this->db->fetchInt(
            'SELECT COUNT(*) FROM contact_attempts WHERE ip_hash = ? AND created_at > ?',
            [$ipKey, $now - 3600],
        ) >= self::CONTACT_PER_HOUR) {
            throw new GameException('Von deinem Anschluss kamen in der letzten Stunde schon mehrere Nachrichten. Bitte versuche es später noch einmal.');
        }

        // Absenderadresse nur im Text, nie als Mail-Header (Schutz vor Header-Injection).
        $this->mailer->send(
            $this->contactAddress,
            'Kontaktformular: ' . $subject,
            sprintf("%s <%s> schreibt:\n\n%s", $name, $email, $message),
        );

        if ($ipKey !== '') {
            $this->db->transaction(function () use ($ipKey, $now): void {
                $this->db->execute('DELETE FROM contact_attempts WHERE created_at <= ?', [$now - 3600]);
                $this->db->insert('contact_attempts', ['ip_hash' => $ipKey, 'created_at' => $now]);
            });
        }
    }

    /** Öffentliche IP-Adresse? Lokale, private und reservierte Adressen (Proxy, Entwicklung) zählen nicht. */
    public static function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /** Typische Merkmale von Werbe-Spam: Links im Namen, viele Links, Nachricht nur aus einem Link. */
    private function rejectSpamContent(string $name, string $subject, string $message): void
    {
        $link = '~https?://|www\.|\[url~i';
        if (preg_match($link, $name) === 1) {
            throw new GameException('Bitte gib deinen Namen ohne Webadresse an.');
        }
        if (preg_match_all($link, $subject . ' ' . $message) > self::CONTACT_MAX_LINKS) {
            throw new GameException('Bitte schicke höchstens {max} Links mit.', ['max' => self::CONTACT_MAX_LINKS]);
        }
        $withoutLinks = trim((string) preg_replace('~(https?://|www\.)\S+~i', '', $message));
        if (mb_strlen($withoutLinks) < 10) {
            throw new GameException('Bitte beschreibe dein Anliegen in ein paar Worten.');
        }
    }
}
