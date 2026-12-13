<?php

declare(strict_types=1);

namespace MarsBattle\Core;

/**
 * Versendet E-Mails über PHPs mail() oder schreibt sie (Entwicklung/Tests) in
 * eine Logdatei. Header werden gegen Header-Injection abgesichert.
 */
final class Mailer
{
    /** @var list<array{to: string, subject: string, body: string}> */
    private array $sent = [];

    public function __construct(
        private readonly string $driver,
        private readonly string $from,
        private readonly string $logFile,
    ) {}

    public function send(string $to, string $subject, string $body): bool
    {
        $to = trim($to);
        $subject = trim(str_replace(["\r", "\n"], ' ', $subject));
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $this->sent[] = ['to' => $to, 'subject' => $subject, 'body' => $body];

        if ($this->driver === 'mail') {
            $headers = [
                'From' => 'Planet IV <' . $this->from . '>',
                'Content-Type' => 'text/plain; charset=UTF-8',
                'MIME-Version' => '1.0',
            ];

            return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        }

        if ($this->driver === 'log') {
            $directory = dirname($this->logFile);
            if (!is_dir($directory)) {
                mkdir($directory, 0o775, true);
            }
            $entry = sprintf("[%s] An: %s\nBetreff: %s\n\n%s\n%s\n", date('c'), $to, $subject, $body, str_repeat('-', 60));
            file_put_contents($this->logFile, $entry, FILE_APPEND | LOCK_EX);
        }

        return true;
    }

    /** @return list<array{to: string, subject: string, body: string}> */
    public function sent(): array
    {
        return $this->sent;
    }
}
