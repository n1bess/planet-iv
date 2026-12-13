<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\I18n\Translator;
use MarsBattle\Tests\TestCase;

/**
 * Systemnachrichten, E-Mails, Logbuch und Forum in der Sprache des jeweiligen Spielers.
 */
final class MultilingualTest extends TestCase
{
    private function english(int $userId): void
    {
        $this->app->db->execute("UPDATE users SET language = 'en' WHERE id = ?", [$userId]);
    }

    /** @return array{subject: string, body: string} */
    private function lastSystemMessage(int $userId): array
    {
        $row = $this->app->db->fetch("SELECT subject, body FROM messages WHERE recipient_id = ? AND kind = 'system' ORDER BY id DESC LIMIT 1", [$userId]);
        self::assertNotNull($row, 'Keine Systemnachricht gefunden.');

        return ['subject' => (string) $row['subject'], 'body' => (string) $row['body']];
    }

    public function testSystemMessagesAreWrittenInTheRecipientsLanguage(): void
    {
        ['user' => $sender, 'sector' => $sectorId] = $this->player('Sender');
        $this->setBuilding($sectorId, 'datenkern', 1, 6);
        ['user' => $englishUser] = $this->player('Receiver');
        $this->english($englishUser);
        ['user' => $germanUser] = $this->player('Empfaenger');

        $this->app->finance()->transfer($sender, $sectorId, 'Receiver', 1500);
        $this->app->finance()->transfer($sender, $sectorId, 'Empfaenger', 1500);

        $english = $this->lastSystemMessage($englishUser);
        self::assertSame('Transfer', $english['subject']);
        self::assertSame('You have been credited 1,500 ₡ by player Sender.', $english['body']);
        $german = $this->lastSystemMessage($germanUser);
        self::assertSame('Überweisung', $german['subject']);
        self::assertSame('Dir wurden 1.500 ₡ von Spieler Sender gutgeschrieben.', $german['body']);
        self::assertSame('de', Translator::current()->locale(), 'Die Sprache der Anfrage bleibt unverändert.');
    }

    public function testComposedMessagesTranslateGameTermsForTheRecipient(): void
    {
        ['user' => $sender] = $this->player('Diplomat');
        ['user' => $partner] = $this->player('Partner');
        $this->english($partner);

        $this->app->contracts()->request($sender, 'Partner', 'friedensvertrag');

        $message = $this->lastSystemMessage($partner);
        self::assertSame('Treaty request', $message['subject']);
        self::assertStringContainsString('Diplomat offers you a peace treaty.', $message['body']);
    }

    public function testBattleReportsAreWrittenPerSide(): void
    {
        ['user' => $attacker, 'sector' => $attackerSector] = $this->player('Angreifer');
        ['user' => $defender, 'sector' => $defenderSector] = $this->player('Defender');
        $this->english($defender);
        $this->app->db->execute('UPDATE users SET protected_until = NULL');
        $this->setUnits($attackerSector, 'staublaeufer', 50);
        $this->setUnits($defenderSector, 'kolonialmiliz', 1);
        $target = $this->app->db->fetch('SELECT x, y FROM sectors WHERE id = ?', [$defenderSector]);
        self::assertNotNull($target);

        $this->app->movements()->dispatch($attacker, $attackerSector, (int) $target['x'], (int) $target['y'], 'attack', ['staublaeufer' => 50], ['stahl' => 0, 'wasser' => 0, 'uran' => 0]);
        $this->travel(86400);

        $german = $this->app->db->fetch("SELECT subject, body FROM messages WHERE recipient_id = ? AND kind = 'system' AND subject LIKE 'Sieg%'", [$attacker]);
        self::assertNotNull($german);
        self::assertStringContainsString('[b]Truppen des Angreifers[/b]', (string) $german['body']);
        self::assertStringContainsString('Staubläufer', (string) $german['body']);
        $english = $this->app->db->fetch("SELECT subject, body FROM messages WHERE recipient_id = ? AND kind = 'system' AND subject LIKE 'Sector plundered%'", [$defender]);
        self::assertNotNull($english);
        self::assertStringContainsString("[b]Attacker's troops[/b]", (string) $english['body']);
        self::assertStringContainsString('[b]Loot:[/b]', (string) $english['body']);
        self::assertStringContainsString('kg steel', (string) $english['body']);
        self::assertStringContainsString('Dust Runner', (string) $english['body']);
        self::assertStringContainsString('Colonial Militia', (string) $english['body']);
    }

    public function testMailsUseTheLanguageOfTheAccount(): void
    {
        $this->get('/language/en?zurueck=/register');
        $this->post('/register', ['name' => 'Newcomer', 'email' => 'new@mars.test', 'password' => 'geheim123', 'password_repeat' => 'geheim123', 'rules' => '1']);
        $mails = $this->mailer->sent();
        self::assertSame('Planet IV: activate your account', end($mails)['subject'] ?? null);

        ['user' => $german] = $this->player('Deutsch');
        $this->app->db->execute("UPDATE users SET language = 'de' WHERE id = ?", [$german]);
        $this->app->auth()->requestPasswordReset('Deutsch@mars.test');
        $mails = $this->mailer->sent();
        self::assertSame('Planet IV: Passwort zurücksetzen', end($mails)['subject'] ?? null, 'Der Spieler erhält die Mail in seiner Sprache, nicht in der der Anfrage.');
        self::assertGreaterThan(0, $german);
    }

    public function testAllianceLogIsShownInTheReadersLanguage(): void
    {
        ['user' => $founder] = $this->player('Gruender');
        $allianceId = $this->app->alliances()->found($founder, 'MB', 'Mars Brigade', 'geheim');

        $german = $this->app->alliances()->logEntries($allianceId);
        self::assertSame('Gruender hat die Allianz gegründet.', $german[0]['message']);
        $english = Translator::inLocale('en', fn(): array => $this->app->alliances()->logEntries($allianceId));
        self::assertSame('Gruender founded the alliance.', $english[0]['message']);
    }

    public function testStartSectorIsNamedInThePlayersLanguage(): void
    {
        Translator::setCurrent(Translator::current()->withLocale('en'));
        $userId = $this->app->auth()->register('Pioneer', 'pioneer@mars.test', 'geheim123', 'geheim123', true);
        $this->app->auth()->activateUser($userId);

        self::assertSame('Main base', $this->app->db->fetchValue('SELECT s.name FROM sectors s JOIN users u ON u.home_sector_id = s.id WHERE u.id = ?', [$userId]));
    }

    public function testForumShowsEnglishNamesAndFiltersTopicsByLanguage(): void
    {
        ['user' => $user] = $this->player('Forist');
        $this->loginAs($user);
        $this->app->forum()->createThread($user, 3, 'Deutsche Frage', 'Hallo zusammen', 'de');

        $this->get('/language/en?zurueck=/game/forum');
        $index = $this->get('/game/forum')->body;
        self::assertStringContainsString('Questions &amp; help', $index);
        self::assertStringContainsString('Community', $index);
        self::assertStringNotContainsString('International', $index);

        $this->post('/game/forum/3/new', ['title' => 'English question', 'body' => 'Hello everyone', 'language' => 'en']);
        self::assertSame('en', $this->app->db->fetchValue("SELECT language FROM forum_threads WHERE title = 'English question'"));

        $all = $this->get('/game/forum/3?sprache=alle')->body;
        self::assertStringContainsString('Deutsche Frage', $all);
        self::assertStringContainsString('English question', $all);
        $mine = $this->get('/game/forum/3?sprache=meine')->body;
        self::assertStringNotContainsString('Deutsche Frage', $mine);
        self::assertStringContainsString('English question', $mine);
        self::assertStringNotContainsString('Deutsche Frage', $this->get('/game/forum/3')->body, 'Der Filter bleibt gespeichert.');

        $threadId = $this->app->db->fetchInt("SELECT id FROM forum_threads WHERE title = 'Deutsche Frage'");
        self::assertSame(1, substr_count($this->get('/game/forum/thread/' . $threadId)->body, '/language"'), 'Das Formular für die Sprache steht nur einmal auf der Seite.');
        $this->post('/game/forum/thread/' . $threadId . '/language', ['language' => 'en']);
        self::assertSame('en', $this->app->db->fetchValue('SELECT language FROM forum_threads WHERE id = ?', [$threadId]));
    }

    public function testOnlyAuthorOrModeratorMayChangeTheTopicLanguage(): void
    {
        ['user' => $author] = $this->player('Autor');
        ['user' => $other] = $this->player('Fremder');
        $threadId = $this->app->forum()->createThread($author, 3, 'Titel', 'Text', 'de');

        $this->expectException(\MarsBattle\Game\GameException::class);
        $this->app->forum()->setLanguage($other, $threadId, 'en');
    }
}
