<?php

declare(strict_types=1);

namespace MarsBattle\Http;

/**
 * Unveränderliche Repräsentation einer HTTP-Anfrage. Alle Eingaben werden über
 * typisierte Zugriffsmethoden gelesen, nie direkt aus den Superglobals.
 */
final class Request
{
    /** @var array<string, string> */
    private array $routeParams = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     * @param array<string, mixed> $files
     * @param array<string, mixed> $cookies
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $server = [],
        private readonly array $files = [],
        private readonly array $cookies = [],
    ) {}

    public static function fromGlobals(): self
    {
        $uri = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '/';
        $path = '/' . trim($path, '/');

        $method = is_string($_SERVER['REQUEST_METHOD'] ?? null) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';

        return new self($method, $path, $_GET, $_POST, $_SERVER, $_FILES, $_COOKIE);
    }

    /** Abfrage-Parameter als Zeichenkette (für Weiterleitungen), leer ohne Parameter. */
    public function queryString(): string
    {
        return http_build_query($this->query);
    }

    /** @param array<string, string> $params */
    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;

        return $clone;
    }

    public function param(string $name): string
    {
        return $this->routeParams[$name] ?? '';
    }

    public function paramInt(string $name): int
    {
        return (int) $this->param($name);
    }

    public function query(string $name, string $default = ''): string
    {
        $value = $this->query[$name] ?? $default;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function queryInt(string $name, int $default = 0): int
    {
        $value = $this->query[$name] ?? null;

        return is_numeric($value) ? (int) $value : $default;
    }

    public function input(string $name, string $default = ''): string
    {
        $value = $this->post[$name] ?? $default;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    /** Wie input(), aber ohne trim() – für Passwörter. */
    public function raw(string $name): string
    {
        $value = $this->post[$name] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    public function inputInt(string $name, int $default = 0): int
    {
        $value = $this->post[$name] ?? null;
        if (is_string($value)) {
            $value = str_replace('.', '', trim($value));
        }

        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool(string $name): bool
    {
        return isset($this->post[$name]) && $this->post[$name] !== '' && $this->post[$name] !== '0';
    }

    /** @return list<int> */
    public function intList(string $name): array
    {
        $values = $this->post[$name] ?? [];
        if (!is_array($values)) {
            return [];
        }

        $ints = [];
        foreach ($values as $value) {
            if (is_numeric($value) && (int) $value > 0) {
                $ints[] = (int) $value;
            }
        }

        return array_values(array_unique($ints));
    }

    /** @return array{name: string, tmp_name: string, size: int, error: int}|null */
    public function file(string $name): ?array
    {
        $file = $this->files[$name] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null)) {
            return null;
        }

        return [
            'name' => is_string($file['name'] ?? null) ? $file['name'] : '',
            'tmp_name' => $file['tmp_name'],
            'size' => is_int($file['size'] ?? null) ? $file['size'] : 0,
            'error' => is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE,
        ];
    }

    public function acceptLanguage(): string
    {
        $value = $this->server['HTTP_ACCEPT_LANGUAGE'] ?? '';

        return is_string($value) ? $value : '';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function ip(): string
    {
        $ip = $this->server['REMOTE_ADDR'] ?? '';

        return is_string($ip) ? $ip : '';
    }

    public function userAgent(): string
    {
        $agent = $this->server['HTTP_USER_AGENT'] ?? '';

        return is_string($agent) ? mb_substr($agent, 0, 255) : '';
    }

    public function cookie(string $name): string
    {
        $value = $this->cookies[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    public function isSecure(): bool
    {
        $https = $this->server['HTTPS'] ?? '';
        $forwarded = $this->server['HTTP_X_FORWARDED_PROTO'] ?? '';

        return ($https !== '' && $https !== 'off') || $forwarded === 'https';
    }
}
