<?php

declare(strict_types=1);

namespace MarsBattle\View;

/**
 * Wandelt die im Spiel erlaubte Syntax (BBCode und Smilies) in HTML um.
 * Der Text wird vollständig escaped – erzeugt wird nur fest definiertes
 * Markup. Benutzereingaben können so kein eigenes HTML/JavaScript einschleusen.
 */
final class BbCode
{
    public const array SMILIES = [
        ':thumbsup' => 'thumbsup',
        ':confused' => 'confused',
        ':twisted' => 'twisted',
        ':cool' => 'cool',
        ':lol' => 'lol',
        ':cry' => 'cry',
        ';)' => 'wink',
        ':)' => 'smile',
        '=|' => 'neutral',
        ':(' => 'sad',
        ':P' => 'razz',
        ':D' => 'biggrin',
    ];

    public static function render(?string $text): string
    {
        // Steuerzeichen entfernen; \x01 dient intern als Platzhalter-Begrenzer.
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $text);

        // Smilies vor dem Escapen durch Platzhalter ersetzen, damit sie nicht
        // mit HTML-Entities (z. B. "&quot;)") kollidieren.
        $codes = array_keys(self::SMILIES);
        $placeholders = [];
        foreach ($codes as $index => $code) {
            $placeholders[$code] = "\x01" . $index . "\x01";
        }
        $text = strtr($text, $placeholders);

        $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');

        $html = preg_replace(
            ['/\[b\](.*?)\[\/b\]/su', '/\[i\](.*?)\[\/i\]/su', '/\[u\](.*?)\[\/u\]/su', '/\[center\](.*?)\[\/center\]/su'],
            ['<strong>$1</strong>', '<em>$1</em>', '<span class="underline">$1</span>', '<span class="center">$1</span>'],
            $html,
        ) ?? '';

        // [user=Name] verlinkt auf das öffentliche Profil.
        $html = preg_replace_callback(
            '/\[user=([\p{L}\p{N}_\-]{1,20})\]/u',
            static fn(array $m): string => '<a class="link" href="/player/' . rawurlencode($m[1]) . '">' . $m[1] . '</a>',
            $html,
        ) ?? '';

        $images = [];
        foreach ($codes as $index => $code) {
            $images["\x01" . $index . "\x01"] = sprintf(
                '<img class="smiley" src="/image/smilies/%s.svg" alt="%s">',
                self::SMILIES[$code],
                htmlspecialchars($code, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );
        }

        return nl2br(strtr($html, $images), false);
    }
}
