<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Tests\TestCase;

/**
 * Rendert alle Seiten auf Englisch und sucht nach übrig gebliebenem deutschem Text.
 * Ergänzt den TranslationCoverageTest, der nur t('…')-Aufrufe im Code findet.
 */
final class EnglishPagesTest extends TestCase
{
    /**
     * Typisch deutsche Wörter und Zeichen. Bewusst kurz gehalten, damit Eigennamen
     * (Mars-Regionen, Spielernamen) keine Fehlalarme auslösen.
     */
    private const array GERMAN_MARKERS = [
        'ä', 'ö', 'ü', 'Ä', 'Ö', 'Ü', 'ß',
        ' und ', ' der ', ' die ', ' das ', ' den ', ' dem ', ' des ', ' ein ', ' eine ', ' einen ',
        ' nicht ', ' ist ', ' sind ', ' wird ', ' werden ', ' mit ', ' für ', ' von ', ' auf ', ' noch ',
        ' kein ', ' keine ', ' oder ', ' bei ', ' zum ', ' zur ', ' im ', ' bis ', ' Stufe ', ' Sektor ',
        'Gebäude', 'Einheit', 'Spieler', 'Nachricht', 'Allianz', 'Kosten', 'Rohstoff', 'Zurück', 'Speichern',
    ];

    /** Erlaubte Fundstellen: Eigennamen und Schreibweisen, die auch im Englischen vorkommen. */
    private const array ALLOWED = [
        'Planum Boreum', 'Deutsch', // Sprachumschalter zeigt „Deutsch“ als Name der Sprache
    ];

    /** @return list<string> deutsch wirkende Textstellen der Seite */
    private function germanFragments(string $html): array
    {
        // Nur sichtbarer Text und Attribute, die Nutzer sehen (title, alt, placeholder, aria-label, data-confirm).
        $html = (string) preg_replace('#<(script|style)\b.*?</\1>#s', ' ', $html);
        $html = (string) preg_replace('#<a [^>]*lang="de"[^>]*>.*?</a>#s', ' ', $html);
        preg_match_all('#\b(?:title|alt|placeholder|aria-label|data-confirm|data-label)="([^"]*)"#', $html, $attributes);
        $text = strip_tags($html) . ' ' . implode(' | ', $attributes[1]);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        foreach (self::ALLOWED as $allowed) {
            $text = str_replace($allowed, ' ', $text);
        }
        $text = ' ' . (string) preg_replace('/\s+/u', ' ', $text) . ' ';

        $found = [];
        foreach (self::GERMAN_MARKERS as $marker) {
            $offset = 0;
            while (($pos = mb_strpos($text, $marker, $offset)) !== false) {
                $found[] = '…' . trim(mb_substr($text, max(0, $pos - 40), 80 + mb_strlen($marker))) . '…';
                $offset = $pos + mb_strlen($marker);
            }
        }

        return array_values(array_unique($found));
    }

    /** @return list<string> */
    private function pages(int $userId, string $userName): array
    {
        $catalog = $this->app->catalog();
        $pages = [
            '/', '/register', '/rules', '/imprint', '/contact', '/forgot-password', '/screenshots',
            '/player/' . $userName, '/gibt-es-nicht',
            '/game', '/game/sector-view?ansicht=grafik', '/game/sector-view?ansicht=tabelle', '/game/buildings',
            '/game/build?feld=12', '/game/troops', '/game/orders', '/game/operations', '/game/map',
            '/game/map?zoom=weit', '/game/ranking', '/game/ranking/alliances', '/game/search?begriff=xyz&art=spieler',
            '/game/messages/inbox', '/game/messages/outbox', '/game/messages/reports', '/game/messages/new',
            '/game/forum', '/game/forum/3', '/game/forum/3/new', '/game/alliance', '/game/contracts',
            '/game/control-center', '/game/control-center/account', '/game/control-center/profile',
            '/game/control-center/delete', '/game/support', '/game/syntax', '/game/admin',
            '/game/buildings/datenkern?tab=anlagen', '/game/buildings/datenkern?tab=ueberweisung', '/game/buildings/datenkern?tab=hacken',
        ];
        foreach ($catalog->buildingTypes() as $type) {
            $pages[] = '/game/buildings/' . $type;
            $pages[] = '/game/wiki/' . $type;
        }
        foreach ([...$catalog->unitTypes(), ...$catalog->researchTypes()] as $type) {
            $pages[] = '/game/wiki/' . $type;
        }
        foreach (['interface', 'resources', 'buildings', 'units', 'research', 'weather', 'operations', 'contracts', 'achievements', 'faq'] as $wiki) {
            $pages[] = '/game/wiki/' . $wiki;
        }
        $pages[] = '/game/buildings/zentrale/demolish';
        $pages[] = '/game/buildings/schmelze/demolish';
        self::assertGreaterThan(0, $userId);

        return $pages;
    }

    public function testAllPagesAreFreeOfGermanText(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Tester');
        $this->app->db->execute("UPDATE users SET role = 3, language = 'en' WHERE id = ?", [$user]);
        // Jedes Gebäude einmal, damit alle Gebäudeseiten mit ihren Funktionen erscheinen.
        $field = 3;
        foreach ($this->app->catalog()->buildingTypes() as $type) {
            if ($type !== 'kaverne' && $type !== 'zentrale') {
                $this->setBuilding($sector, $type, 1, $field++);
            }
        }
        $this->setUnits($sector, 'staublaeufer', 5);
        $this->setUnits($sector, 'rotordrohne', 2);
        $this->setUnits($sector, 'regolithcrawler', 2);

        // Spielstand, damit auch Listen, Berichte und Allianzseiten mit Inhalt erscheinen.
        \MarsBattle\I18n\Translator::setCurrent(\MarsBattle\I18n\Translator::current()->withLocale('en'));
        ['user' => $other, 'sector' => $otherSector] = $this->player('Neighbour');
        $this->setBuilding($otherSector, 'datenkern', 1, 6);
        $allianceId = $this->app->alliances()->found($user, 'MB', 'Mars Brigade', 'geheim');
        $this->app->contracts()->request($other, 'Tester', 'handelsvertrag');
        $this->app->finance()->transfer($other, $otherSector, 'Tester', 1500);
        $target = $this->app->db->fetch('SELECT x, y FROM sectors WHERE id = ?', [$otherSector]);
        self::assertNotNull($target);
        $this->app->movements()->dispatch($user, $sector, (int) $target['x'], (int) $target['y'], 'transport', ['regolithcrawler' => 1], ['stahl' => 100, 'wasser' => 0, 'uran' => 0]);
        $this->app->research()->start($user, $sector, 'grundlagenforschung');
        $threadId = $this->app->forum()->createThread($user, 3, 'Question', 'Hello', 'en');
        $postId = $this->app->db->fetchInt('SELECT id FROM forum_posts WHERE thread_id = ?', [$threadId]);
        $messageId = $this->app->db->fetchInt("SELECT id FROM messages WHERE recipient_id = ? AND kind = 'system' ORDER BY id LIMIT 1", [$user]);
        self::assertGreaterThan(0, $allianceId + $messageId);
        $this->session->set('locale', 'en');

        $extra = [
            '/game/alliance/members', '/game/alliance/log', '/game/alliance/manage',
            '/alliance/MB', '/game/forum/thread/' . $threadId, '/game/forum/post/' . $postId . '/edit',
            '/game/messages/' . $messageId,
            '/game/admin/players', '/game/admin/players/' . $other, '/game/admin/players/' . $user,
            '/game/admin/multi-accounts', '/game/admin/moderation', '/game/admin/log',
        ];
        // Ein paar Admin-Aktionen, damit Protokoll und Spielerseite Inhalt haben.
        $this->app->admin()->warn($user, $other, 'Please stay fair.');
        $this->app->admin()->ban($user, $other, 3, 'Pushing');

        $problems = [];
        foreach ([...$this->pages($user, 'Tester'), ...$extra] as $page) {
            // Öffentliche Seiten als Gast, Spielseiten angemeldet.
            if ($page === '/game') {
                $this->loginAs($user);
            }
            $response = $this->get($page);
            self::assertSame($page === '/gibt-es-nicht' ? 404 : 200, $response->status, $page . ' liefert ' . $response->status);
            foreach ($this->germanFragments($response->body) as $fragment) {
                $problems[] = $page . ': ' . $fragment;
            }
        }

        self::assertSame([], $problems, 'Deutsche Textreste auf englischen Seiten');
    }

    public function testDetectorRecognisesGermanPages(): void
    {
        $this->session->set('locale', 'de');
        self::assertNotSame([], $this->germanFragments($this->get('/rules')->body), 'Die Prüfung muss deutsche Seiten erkennen.');
        $this->session->set('locale', 'en');
        self::assertSame([], $this->germanFragments($this->get('/rules')->body));
    }
}
