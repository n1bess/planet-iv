<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\Core\Mailer;
use MarsBattle\Game\Economy;
use MarsBattle\Game\GameException;

/**
 * Kontrollzentrum: Account- und Profileinstellungen, Netzwerke (Mehrfach-
 * accounts am selben Anschluss), Vertretung, Urlaubsmodus und Kontolöschung.
 */
final class AccountService
{
    public const int SIGNATURE_MAX = 160;
    public const int PROFILE_MAX = 5000;

    public function __construct(
        private readonly Database $db,
        private readonly AuthService $auth,
        private readonly Economy $economy,
        private readonly ImageUploader $uploader,
        private readonly Mailer $mailer,
        private readonly Clock $clock,
    ) {}

    /** @return array<string, mixed> */
    public function user(int $userId): array
    {
        return $this->db->fetch('SELECT * FROM users WHERE id = ?', [$userId]) ?? throw new GameException('Unbekannter Spieler.');
    }

    public function changeEmail(int $userId, string $email, string $password): bool
    {
        $email = mb_strtolower(trim($email));
        $user = $this->user($userId);
        if ($email === (string) $user['email']) {
            return false;
        }
        // Sonst könnte jeder mit Zugriff auf eine offene Sitzung die Adresse ändern und per
        // „Passwort vergessen“ das Konto dauerhaft übernehmen.
        if (!$this->auth->checkPassword($userId, $password)) {
            throw new GameException('Bitte gib zum Ändern der E-Mail-Adresse dein aktuelles Passwort ein.');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
            throw new GameException('Die E-Mail-Adresse ist ungültig.');
        }
        if ($this->db->fetchInt('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $userId]) > 0) {
            throw new GameException('Diese E-Mail-Adresse wird bereits verwendet.');
        }

        $this->db->execute('UPDATE users SET email = ? WHERE id = ?', [$email, $userId]);
        // Sicherheitshinweis an die bisherige Adresse (wie im Original).
        // In der Sprache des Spielers.
        [$subject, $body] = \MarsBattle\I18n\Translator::inLocale((string) ($user['language'] ?? 'de'), static fn(): array => [
            t('Planet IV: E-Mail-Adresse geändert'),
            t('Hallo {name},', ['name' => (string) $user['name']]) . "\n\n"
            . t('die E-Mail-Adresse deines Kontos wurde soeben geändert. Sicherheitshalber informieren wir dich darüber. Falls du das nicht warst, wende dich bitte an den Support.'),
        ]);
        $this->mailer->send((string) $user['email'], $subject, $body);

        return true;
    }

    public function updateSettings(int $userId, bool $showTips, string $sectorView, int $homeSectorId): void
    {
        $sectorView = in_array($sectorView, ['grafik', 'tabelle'], true) ? $sectorView : 'grafik';
        $this->db->execute('UPDATE users SET show_tips = ?, sector_view = ? WHERE id = ?', [$showTips ? 1 : 0, $sectorView, $userId]);
        // Startsektor nur übernehmen, wenn er dem Spieler gehört.
        $this->db->execute(
            'UPDATE users SET home_sector_id = ? WHERE id = ? AND EXISTS (SELECT 1 FROM sectors WHERE id = ? AND user_id = ?)',
            [$homeSectorId, $userId, $homeSectorId, $userId],
        );
    }

    public function updateProfile(int $userId, string $profile, string $signature): void
    {
        $profile = trim($profile);
        $signature = trim($signature);
        if (mb_strlen($signature) > self::SIGNATURE_MAX) {
            throw new GameException('Die Signatur darf maximal 160 Zeichen lang sein.');
        }
        if (mb_strlen($profile) > self::PROFILE_MAX) {
            throw new GameException('Der persönliche Text ist zu lang (maximal 5.000 Zeichen).');
        }
        $this->db->execute('UPDATE users SET profile_text = ?, signature = ? WHERE id = ?', [$profile, $signature, $userId]);
    }

    /** @param array{name: string, tmp_name: string, size: int, error: int}|null $file */
    public function uploadAvatar(int $userId, ?array $file): void
    {
        $extension = $this->uploader->store($file, 'avatars', $userId);
        $this->db->execute('UPDATE users SET avatar_ext = ? WHERE id = ?', [$extension, $userId]);
    }

    public function deleteAvatar(int $userId): void
    {
        $this->uploader->delete('avatars', $userId);
        $this->db->execute('UPDATE users SET avatar_ext = NULL WHERE id = ?', [$userId]);
    }

    // ------------------------------------------------------------- Netzwerke

    /** @return list<array<string, mixed>> inkl. Gegenseitigkeit ("valid") */
    public function networks(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT n.id, n.partner_id, u.name AS partner_name,
                    (SELECT COUNT(*) FROM network_entries r WHERE r.user_id = n.partner_id AND r.partner_id = n.user_id) AS valid
             FROM network_entries n JOIN users u ON u.id = n.partner_id WHERE n.user_id = ? ORDER BY u.name',
            [$userId],
        );
    }

    public function addNetwork(int $userId, string $partnerName, string $ip): void
    {
        $partnerId = $this->userIdByName($partnerName);
        if ($partnerId === $userId) {
            throw new GameException('Du kannst dich nicht selbst eintragen.');
        }
        if ($this->db->fetchInt('SELECT COUNT(*) FROM network_entries WHERE user_id = ? AND partner_id = ?', [$userId, $partnerId]) > 0) {
            throw new GameException('Dieser Spieler ist bereits eingetragen.');
        }
        $this->db->insert('network_entries', ['user_id' => $userId, 'partner_id' => $partnerId, 'ip' => $ip, 'created_at' => $this->clock->now()]);
    }

    public function removeNetwork(int $userId, int $entryId): void
    {
        $this->db->execute('DELETE FROM network_entries WHERE id = ? AND user_id = ?', [$entryId, $userId]);
    }

    // ------------------------------------------------------------- Vertretung

    public function deputyName(int $userId): ?string
    {
        $name = $this->db->fetchValue('SELECT u.name FROM deputies d JOIN users u ON u.id = d.deputy_id WHERE d.user_id = ?', [$userId]);

        return is_string($name) ? $name : null;
    }

    public function setDeputy(int $userId, string $deputyName): void
    {
        $deputyId = $this->userIdByName($deputyName);
        if ($deputyId === $userId) {
            throw new GameException('Du kannst dich nicht selbst als Vertretung eintragen.');
        }
        $this->db->transaction(function () use ($userId, $deputyId): void {
            $this->db->execute('DELETE FROM deputies WHERE user_id = ?', [$userId]);
            $this->db->insert('deputies', ['user_id' => $userId, 'deputy_id' => $deputyId, 'created_at' => $this->clock->now()]);
        });
    }

    public function removeDeputy(int $userId): void
    {
        $this->db->execute('DELETE FROM deputies WHERE user_id = ?', [$userId]);
    }

    private function userIdByName(string $name): int
    {
        $id = $this->db->fetchInt('SELECT id FROM users WHERE name = ? AND activated_at IS NOT NULL', [trim($name)]);
        if ($id === 0) {
            throw new GameException('Den Spieler „{name}“ gibt es nicht.', ['name' => trim($name)]);
        }

        return $id;
    }

    // ---------------------------------------------------------- Urlaubsmodus

    public function enableVacation(int $userId): void
    {
        $now = $this->clock->now();
        // Produktion bis jetzt abrechnen, danach ruht der Account.
        $this->economy->accrueUser($userId, $now);
        $this->db->execute('UPDATE users SET vacation_mode = 1, vacation_since = ? WHERE id = ?', [$now, $userId]);
    }

    public function disableVacation(int $userId): void
    {
        $now = $this->clock->now();
        $this->economy->accrueUser($userId, $now); // rechnet die Urlaubszeit ohne Produktion ab
        $this->db->execute('UPDATE users SET vacation_mode = 0, vacation_since = NULL WHERE id = ?', [$userId]);
    }

    // -------------------------------------------------------------- Löschung

    public function requestDeletion(int $userId, string $password, string $reason): void
    {
        if (!$this->auth->checkPassword($userId, $password)) {
            throw new GameException('Das Passwort ist falsch.');
        }
        $this->db->execute(
            'UPDATE users SET deletion_requested_at = ?, deletion_reason = ? WHERE id = ?',
            [$this->clock->now(), mb_substr(trim($reason), 0, 2000), $userId],
        );
    }

    public function cancelDeletion(int $userId): void
    {
        $this->db->execute('UPDATE users SET deletion_requested_at = NULL, deletion_reason = NULL WHERE id = ?', [$userId]);
    }
}
