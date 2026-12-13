<?php

declare(strict_types=1);

namespace MarsBattle\Http;

/**
 * Kapselt die PHP-Session mit sicheren Cookie-Einstellungen, CSRF-Token und
 * Flash-Nachrichten. In Tests wird ein reiner In-Memory-Speicher genutzt.
 */
class Session
{
    /** @var array<string, mixed> */
    protected array $data = [];

    public function start(bool $secure): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->data = &$_SESSION;

            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('mb_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $this->data = &$_SESSION;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function getInt(string $key): int
    {
        $value = $this->data[$key] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    /** Neue Session-ID nach Login/Logout (Schutz vor Session Fixation). */
    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function destroy(): void
    {
        foreach (array_keys($this->data) as $key) {
            unset($this->data[$key]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function csrfToken(): string
    {
        $token = $this->data['_csrf'] ?? null;
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->data['_csrf'] = $token;
        }

        return $token;
    }

    public function isValidCsrfToken(string $token): bool
    {
        $expected = $this->data['_csrf'] ?? null;

        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    public function flash(string $type, string $message): void
    {
        $messages = $this->data['_flash'] ?? [];
        if (!is_array($messages)) {
            $messages = [];
        }
        $messages[] = ['type' => $type, 'message' => $message];
        $this->data['_flash'] = $messages;
    }

    /** @return list<array{type: string, message: string}> */
    public function takeFlashes(): array
    {
        $messages = $this->data['_flash'] ?? [];
        unset($this->data['_flash']);
        if (!is_array($messages)) {
            return [];
        }

        $result = [];
        foreach ($messages as $message) {
            if (is_array($message) && is_string($message['type'] ?? null) && is_string($message['message'] ?? null)) {
                $result[] = ['type' => $message['type'], 'message' => $message['message']];
            }
        }

        return $result;
    }

    /** Speichert alte Formularwerte für die erneute Anzeige nach einem Fehler. */
    /** @param array<string, string> $values */
    public function flashInput(array $values): void
    {
        $this->data['_old'] = $values;
    }

    /** @return array<string, string> */
    public function takeOldInput(): array
    {
        $old = $this->data['_old'] ?? [];
        unset($this->data['_old']);
        if (!is_array($old)) {
            return [];
        }

        return array_filter($old, static fn($v, $k): bool => is_string($v) && is_string($k), ARRAY_FILTER_USE_BOTH);
    }
}
