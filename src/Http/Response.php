<?php

declare(strict_types=1);

namespace MarsBattle\Http;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $body = '',
        public readonly int $status = 200,
        public readonly array $headers = [],
    ) {}

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function redirect(string $location, int $status = 303): self
    {
        // Nur relative, interne Weiterleitungen zulassen (kein Open Redirect).
        if (!str_starts_with($location, '/') || str_starts_with($location, '//')) {
            $location = '/';
        }

        return new self('', $status, ['Location' => $location]);
    }

    public static function notFound(string $body = 'Seite nicht gefunden'): self
    {
        return self::html($body, 404);
    }

    public function withHeader(string $name, string $value): self
    {
        return new self($this->body, $this->status, [...$this->headers, $name => $value]);
    }

    /** Sicherheits-Header für jede Antwort (u. a. Content-Security-Policy ohne Inline-Skripte und -Styles). */
    public function withSecurityHeaders(): self
    {
        return $this
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'same-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            // Browser nutzen ein Jahr lang nur noch HTTPS (über http ignorieren sie den Header).
            ->withHeader('Strict-Transport-Security', 'max-age=31536000')
            ->withHeader(
                'Content-Security-Policy',
                "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'",
            );
    }

    public function send(): void
    {
        if (!headers_sent()) {
            header_remove('X-Powered-By'); // verrät sonst die PHP-Version
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        echo $this->body;
    }
}
