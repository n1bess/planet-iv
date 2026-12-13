<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use RuntimeException;

/**
 * Fachlicher Fehler, dessen Meldung dem Spieler angezeigt werden darf
 * (z. B. "Nicht genügend Stahl"). Technische Fehler nutzen andere Exceptions.
 *
 * Die Meldung ist der deutsche Text; veränderliche Teile stehen als Platzhalter
 * ({name}) darin und kommen über $params, damit die Meldung bei der Anzeige in
 * die Sprache des Spielers übersetzt werden kann. getMessage() liefert den
 * deutschen Text mit eingesetzten Werten.
 */
final class GameException extends RuntimeException
{
    private readonly string $template;

    /** @param array<string, string|int|float> $params */
    public function __construct(string $message, private readonly array $params = [])
    {
        $this->template = $message;
        $replace = [];
        foreach ($params as $key => $value) {
            $replace['{' . $key . '}'] = is_string($value) ? $value : number_format($value, 0, ',', '.');
        }
        parent::__construct(strtr($message, $replace));
    }

    /** Deutscher Text mit Platzhaltern (Schlüssel für die Übersetzung). */
    public function template(): string
    {
        return $this->template;
    }

    /** @return array<string, string|int|float> */
    public function params(): array
    {
        return $this->params;
    }

    /** Meldung in der aktuellen Sprache. */
    public function translated(): string
    {
        return t($this->template, $this->params);
    }
}
