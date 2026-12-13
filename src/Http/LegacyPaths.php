<?php

declare(strict_types=1);

namespace MarsBattle\Http;

/**
 * Übersetzt die früheren deutschen Adressen (z. B. /spiel/rangliste) in die heutigen englischen (/game/ranking).
 * Der Kernel leitet alte Adressen damit dauerhaft weiter, damit Lesezeichen und bereits verschickte Mails
 * (Aktivierung, Passwort zurücksetzen) weiter funktionieren.
 */
final class LegacyPaths
{
    /** Erstes Segment der Adresse. */
    private const array TOP = [
        'spiel' => 'game',
        'registrieren' => 'register',
        'aktivieren' => 'activate',
        'sprache' => 'language',
        'passwort-vergessen' => 'forgot-password',
        'passwort-zuruecksetzen' => 'reset-password',
        'regeln' => 'rules',
        'impressum' => 'imprint',
        'kontakt' => 'contact',
        'spieler' => 'player',
        'allianz' => 'alliance',
        'urlaubsmodus' => 'vacation',
        'wartung' => 'maintenance',
    ];

    /** Weitere Segmente innerhalb des Spiels. */
    private const array SEGMENTS = [
        'sektor' => 'sector',
        'wechseln' => 'switch',
        'umbenennen' => 'rename',
        'gruenden' => 'found',
        'sektoransicht' => 'sector-view',
        'gebaeude' => 'buildings',
        'bauen' => 'build',
        'abriss' => 'demolish',
        'einheiten' => 'units',
        'forschung' => 'research',
        'aufgabe' => 'quest',
        'auftraege' => 'orders',
        'abbrechen' => 'cancel',
        'finanzen' => 'finance',
        'anlage' => 'investment',
        'auszahlen' => 'payout',
        'ueberweisung' => 'transfer',
        'hacken' => 'hack',
        'hackbericht' => 'hack-report',
        'raumhafen' => 'spaceport',
        'angebot' => 'offer',
        'zurueckziehen' => 'withdraw',
        'kaufen' => 'buy',
        'truppen' => 'troops',
        'kampfrechner' => 'calculator',
        'erfolge' => 'achievements',
        'operationen' => 'operations',
        'planen' => 'plan',
        'zurueckrufen' => 'recall',
        'karte' => 'map',
        'merken' => 'bookmarks',
        'loeschen' => 'delete',
        'rangliste' => 'ranking',
        'allianzen' => 'alliances',
        'suche' => 'search',
        'nachrichten' => 'messages',
        'neu' => 'new',
        'eingang' => 'inbox',
        'ausgang' => 'outbox',
        'berichte' => 'reports',
        'thema' => 'thread',
        'antworten' => 'reply',
        'moderieren' => 'moderate',
        'sprache' => 'language',
        'beitrag' => 'post',
        'bearbeiten' => 'edit',
        'melden' => 'report',
        'allianz' => 'alliance',
        'mitglieder' => 'members',
        'logbuch' => 'log',
        'verwaltung' => 'manage',
        'beitreten' => 'join',
        'verlassen' => 'leave',
        'aufloesen' => 'dissolve',
        'einstellungen' => 'settings',
        'passwort' => 'password',
        'bild' => 'image',
        'vertraege' => 'contracts',
        'annehmen' => 'accept',
        'ablehnen' => 'decline',
        'kuendigen' => 'terminate',
        'kontrollzentrum' => 'control-center',
        'netzwerk' => 'network',
        'beenden' => 'end',
        'vertretung' => 'deputy',
        'entfernen' => 'remove',
        'profil' => 'profile',
        'urlaub' => 'vacation',
        'spieler' => 'players',
        'verwarnen' => 'warn',
        'sperren' => 'ban',
        'entsperren' => 'unban',
        'rolle' => 'role',
        'sektoren' => 'sectors',
        'protokoll' => 'log',
        'rundmail' => 'broadcast',
        'schliessen' => 'close',
        'meldungen' => 'reports',
        'erledigt' => 'resolve',
        'zugang' => 'access',
    ];

    /** Kapitel des Wikis (/spiel/wiki/<kapitel>); Gebäude-, Einheiten- und Forschungsseiten behalten ihre Kennung. */
    public const array WIKI = [
        'seitenaufbau' => 'interface',
        'rohstoffe' => 'resources',
        'gebaeude' => 'buildings',
        'einheiten' => 'units',
        'forschung' => 'research',
        'wetter' => 'weather',
        'operationen' => 'operations',
        'vertraege' => 'contracts',
        'erfolge' => 'achievements',
    ];

    /** Übersetzt eine Adresse; Kennungen (Gebäude, Namen, Tokens, Zahlen, {Platzhalter}) bleiben unverändert. */
    public static function translate(string $path): string
    {
        $segments = explode('/', ltrim($path, '/'));
        $first = $segments[0];
        if (!isset(self::TOP[$first])) {
            return $path;
        }
        $result = [];
        foreach ($segments as $i => $segment) {
            $previous = $segments[$i - 1] ?? '';
            $result[] = match (true) {
                $i === 0 => self::TOP[$segment],
                // Namen und Tokens: /spieler/<name>, /allianz/<tag>, /aktivieren/<token> …
                $i === 1 && $first !== 'spiel' && $first !== 'urlaubsmodus' && $first !== 'wartung' => $segment,
                // Gebäudekennung: /spiel/gebaeude/<typ>
                $i === 2 && $first === 'spiel' && $previous === 'gebaeude' => $segment,
                $previous === 'wiki' => self::WIKI[$segment] ?? $segment,
                default => self::SEGMENTS[$segment] ?? $segment,
            };
        }

        return '/' . implode('/', $result);
    }

    /** Einzelnes Segment (für zusammengesetzte Adressen in Vorlagen). */
    public static function segment(string $segment): ?string
    {
        return self::SEGMENTS[$segment] ?? self::TOP[$segment] ?? null;
    }
}
