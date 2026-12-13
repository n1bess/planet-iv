<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\Core\Mailer;
use MarsBattle\Game\Economy;
use MarsBattle\Game\GameException;
use MarsBattle\Game\SectorService;

/**
 * Registrierung, Freischaltung, Login und Passwort-Wiederherstellung.
 *
 * Passwörter werden mit password_hash() gespeichert. Alte MD5-Hashes aus der
 * Originaldatenbank werden beim nächsten erfolgreichen Login automatisch
 * in einen sicheren Hash umgewandelt.
 */
final class AuthService
{
    public const int PASSWORD_MIN = 8;
    public const int NAME_MIN = 3;
    public const int NAME_MAX = 20;
    private const int MAX_ATTEMPTS = 5;
    private const int ATTEMPT_WINDOW = 900;
    private const int RESET_LIFETIME = 3600;
    private const int RESET_INTERVAL = 600;

    public function __construct(
        private readonly Database $db,
        private readonly SectorService $sectors,
        private readonly Economy $economy,
        private readonly Mailer $mailer,
        private readonly Clock $clock,
        private readonly string $appUrl,
        private readonly int $protectionSeconds = 0,
    ) {}

    public function register(string $name, string $email, string $password, string $passwordRepeat, bool $acceptedRules): int
    {
        $name = trim($name);
        $email = mb_strtolower(trim($email));

        if (preg_match('/^[\p{L}\p{N}_\-]{' . self::NAME_MIN . ',' . self::NAME_MAX . '}$/u', $name) !== 1) {
            throw new GameException('Der Spielername muss {min}–{max} Zeichen lang sein und darf nur Buchstaben, Ziffern, _ und - enthalten.', [
                'min' => self::NAME_MIN,
                'max' => self::NAME_MAX,
            ]);
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
            throw new GameException('Bitte gib eine gültige E-Mail-Adresse an.');
        }
        $this->validateNewPassword($password, $passwordRepeat);
        if (!$acceptedRules) {
            throw new GameException('Bitte akzeptiere die Regeln.');
        }

        return $this->db->transaction(function () use ($name, $email, $password): int {
            if ($this->db->fetchInt('SELECT COUNT(*) FROM users WHERE LOWER(name) = LOWER(?)', [$name]) > 0) {
                throw new GameException('Dieser Spielername ist bereits vergeben.');
            }
            if ($this->db->fetchInt('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
                throw new GameException('Mit dieser E-Mail-Adresse existiert bereits ein Konto.');
            }

            $token = bin2hex(random_bytes(32));
            $now = $this->clock->now();
            $userId = $this->db->insert('users', [
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'created_at' => $now,
                'activation_token' => hash('sha256', $token),
                'language' => \MarsBattle\I18n\Translator::current()->locale(),
                'expansion_updated_at' => $now,
            ]);

            // In der Sprache, in der sich der Spieler registriert.
            $this->mailer->send(
                $email,
                t('Planet IV: Konto freischalten'),
                t('Hallo {name},', ['name' => $name]) . "\n\n"
                . t('willkommen bei Planet IV! Bitte schalte dein Konto über folgenden Link frei:') . "\n\n"
                . $this->appUrl . '/activate/' . $token . "\n\n"
                . t('Falls du dich nicht registriert hast, kannst du diese E-Mail ignorieren.'),
            );

            return $userId;
        });
    }

    public function activate(string $token): int
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            throw new GameException('Der Freischaltungslink ist ungültig.');
        }

        return $this->db->transaction(function () use ($token): int {
            $user = $this->db->fetch(
                'SELECT id FROM users WHERE activation_token = ? AND activated_at IS NULL',
                [hash('sha256', $token)],
            );
            if ($user === null) {
                throw new GameException('Der Freischaltungslink ist ungültig oder wurde bereits verwendet.');
            }
            $this->activateUser((int) $user['id']);

            return (int) $user['id'];
        });
    }

    /** Schaltet ein Konto frei und vergibt den Startsektor. */
    public function activateUser(int $userId): void
    {
        $this->db->transaction(function () use ($userId): void {
            $now = $this->clock->now();
            $sectorId = $this->sectors->createStartSector($userId);
            $updated = $this->db->execute(
                'UPDATE users SET activated_at = ?, activation_token = NULL, home_sector_id = ?, expansion_updated_at = ?,
                    protected_until = ?
                 WHERE id = ? AND activated_at IS NULL',
                [$now, $sectorId, $now, $now + $this->protectionSeconds, $userId],
            );
            if ($updated !== 1) {
                throw new GameException('Dieses Konto ist bereits freigeschaltet.');
            }
        });
    }

    /**
     * Prüft die Zugangsdaten und liefert den Benutzer.
     *
     * @return array<string, mixed>
     */
    public function login(string $name, string $password, string $ip, string $userAgent): array
    {
        $now = $this->clock->now();
        $recent = $this->db->fetchInt(
            'SELECT COUNT(*) FROM login_attempts WHERE (ip = ? OR identifier = ?) AND created_at > ?',
            [$ip, mb_strtolower($name), $now - self::ATTEMPT_WINDOW],
        );
        if ($recent >= self::MAX_ATTEMPTS) {
            throw new GameException('Zu viele fehlgeschlagene Anmeldeversuche. Bitte warte 15 Minuten.');
        }

        $user = $this->db->fetch('SELECT * FROM users WHERE LOWER(name) = LOWER(?)', [trim($name)]);
        if ($user === null || !$this->verifyPassword($user, $password)) {
            $this->db->insert('login_attempts', ['ip' => $ip, 'identifier' => mb_strtolower($name), 'created_at' => $now]);
            throw new GameException('Benutzername oder Passwort ist falsch.');
        }
        if ($user['activated_at'] === null) {
            throw new GameException('Dein Konto ist noch nicht freigeschaltet. Bitte nutze den Link aus der E-Mail.');
        }
        if (AdminService::isBanned($user, $now)) {
            throw $user['banned_until'] === null
                ? new GameException('Dein Konto wurde dauerhaft gesperrt. Grund: {reason}', ['reason' => (string) $user['ban_reason']])
                : new GameException('Dein Konto ist bis {date} gesperrt. Grund: {reason}', ['date' => datetime((int) $user['banned_until']), 'reason' => (string) $user['ban_reason']]);
        }
        if ((int) $user['banned'] === 1) {
            // Befristete Sperre ist abgelaufen.
            $this->db->execute("UPDATE users SET banned = 0, banned_until = NULL, ban_reason = '' WHERE id = ?", [(int) $user['id']]);
        }

        // Alle Schreibvorgänge des Logins in einer Transaktion: ein einziger Abgleich mit der Platte.
        $this->db->transaction(function () use ($name, $now, $ip, $userAgent, $user): void {
            $this->db->execute('DELETE FROM login_attempts WHERE identifier = ?', [mb_strtolower($name)]);
            $this->db->execute(
                'UPDATE users SET last_login_at = ?, last_active_at = ?, last_ip = ?, last_user_agent = ? WHERE id = ?',
                [$now, $now, $ip, $userAgent, (int) $user['id']],
            );
            $this->economy->accrueUser((int) $user['id'], $now);
        });

        return $user;
    }

    /** @param array<string, mixed> $user */
    private function verifyPassword(array $user, string $password): bool
    {
        $hash = (string) $user['password_hash'];

        // Übernahme von Altkonten: MD5-Hash prüfen und sofort ersetzen.
        if (preg_match('/^[a-f0-9]{32}$/', $hash) === 1) {
            if (!hash_equals($hash, md5($password))) {
                return false;
            }
            $this->updatePasswordHash((int) $user['id'], $password);

            return true;
        }

        if (!password_verify($password, $hash)) {
            return false;
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->updatePasswordHash((int) $user['id'], $password);
        }

        return true;
    }

    private function updatePasswordHash(int $userId, string $password): void
    {
        $this->db->execute('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
    }

    public function logout(int $userId): void
    {
        $this->db->execute('UPDATE users SET last_logout_at = ? WHERE id = ?', [$this->clock->now(), $userId]);
    }

    public function validateNewPassword(string $password, string $repeat): void
    {
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            throw new GameException('Das Passwort muss mindestens {min} Zeichen lang sein.', ['min' => self::PASSWORD_MIN]);
        }
        if (mb_strlen($password) > 200) {
            throw new GameException('Das Passwort ist zu lang.');
        }
        if (!hash_equals($password, $repeat)) {
            throw new GameException('Die Passwörter stimmen nicht überein.');
        }
    }

    public function checkPassword(int $userId, string $password): bool
    {
        $user = $this->db->fetch('SELECT id, password_hash FROM users WHERE id = ?', [$userId]);

        return $user !== null && $this->verifyPassword($user, $password);
    }

    /** @return int neue Sitzungs-Generation – die eigene Sitzung übernimmt sie, alle anderen enden */
    public function changePassword(int $userId, string $current, string $new, string $repeat): int
    {
        if (!$this->checkPassword($userId, $current)) {
            throw new GameException('Das aktuelle Passwort ist falsch.');
        }
        $this->validateNewPassword($new, $repeat);
        $this->updatePasswordHash($userId, $new);

        return $this->endOtherSessions($userId);
    }

    /** Erhöht die Sitzungs-Generation; Sitzungen mit älterer Generation werden beim nächsten Aufruf abgemeldet. */
    private function endOtherSessions(int $userId): int
    {
        $this->db->execute('UPDATE users SET session_epoch = session_epoch + 1 WHERE id = ?', [$userId]);

        return $this->db->fetchInt('SELECT session_epoch FROM users WHERE id = ?', [$userId]);
    }

    /**
     * Versendet einen Link zum Zurücksetzen des Passworts. Gibt aus
     * Datenschutzgründen nie preis, ob die Adresse registriert ist.
     */
    public function requestPasswordReset(string $email): void
    {
        $user = $this->db->fetch('SELECT id, name, email, language, reset_expires_at FROM users WHERE email = ? AND activated_at IS NOT NULL', [mb_strtolower(trim($email))]);
        if ($user === null) {
            return;
        }
        // Höchstens ein Link alle RESET_INTERVAL Sekunden – sonst ließe sich jedes Postfach mit Mails fluten.
        $issuedAt = (int) ($user['reset_expires_at'] ?? 0) - self::RESET_LIFETIME;
        if ($issuedAt > $this->clock->now() - self::RESET_INTERVAL) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $this->db->execute(
            'UPDATE users SET reset_token_hash = ?, reset_expires_at = ? WHERE id = ?',
            [hash('sha256', $token), $this->clock->now() + self::RESET_LIFETIME, (int) $user['id']],
        );
        // In der Sprache des Spielers.
        $link = $this->appUrl . '/reset-password/' . $token;
        [$subject, $body] = \MarsBattle\I18n\Translator::inLocale((string) ($user['language'] ?? 'de'), static fn(): array => [
            t('Planet IV: Passwort zurücksetzen'),
            t('Hallo {name},', ['name' => (string) $user['name']]) . "\n\n"
            . t('über folgenden Link kannst du innerhalb einer Stunde ein neues Passwort festlegen:') . "\n\n"
            . $link . "\n\n"
            . t('Falls du das nicht angefordert hast, ignoriere diese E-Mail einfach.'),
        ]);
        $this->mailer->send((string) $user['email'], $subject, $body);
    }

    public function isValidResetToken(string $token): bool
    {
        return $this->userIdForResetToken($token) !== null;
    }

    private function userIdForResetToken(string $token): ?int
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }
        $id = $this->db->fetchInt(
            'SELECT id FROM users WHERE reset_token_hash = ? AND reset_expires_at > ?',
            [hash('sha256', $token), $this->clock->now()],
        );

        return $id > 0 ? $id : null;
    }

    public function resetPassword(string $token, string $password, string $repeat): void
    {
        $userId = $this->userIdForResetToken($token);
        if ($userId === null) {
            throw new GameException('Der Link ist ungültig oder abgelaufen.');
        }
        $this->validateNewPassword($password, $repeat);
        $this->updatePasswordHash($userId, $password);
        $this->db->execute('UPDATE users SET reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?', [$userId]);
        $this->endOtherSessions($userId);
    }
}
