<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class CommunicationTest extends TestCase
{
    public function testMessagesToMultipleRecipients(): void
    {
        ['user' => $alice] = $this->player('Alice');
        ['user' => $bob] = $this->player('Bob');
        ['user' => $carol] = $this->player('Carol');

        self::assertSame(2, $this->app->messenger()->send($alice, 'Bob, Carol', 'Hallo', 'Wie geht es euch?'));
        self::assertSame(1, $this->app->messenger()->unreadCount($bob));
        self::assertSame(2, $this->app->messenger()->box($alice, 'ausgang', 1)['total']);

        $message = $this->app->messenger()->box($carol, 'eingang', 1)['messages'][0];
        $this->app->messenger()->read($carol, (int) $message['id']);
        self::assertSame(0, $this->app->messenger()->unreadCount($carol));
    }

    public function testUnknownRecipientIsRejected(): void
    {
        ['user' => $alice] = $this->player('Alice');

        $this->expectExceptionMessage('existiert nicht');
        $this->app->messenger()->send($alice, 'Niemand', 'Hallo', 'Text');
    }

    public function testStrangersCannotReadOrDeleteMessages(): void
    {
        ['user' => $alice] = $this->player('Alice');
        ['user' => $bob] = $this->player('Bob');
        ['user' => $eve] = $this->player('Eve');
        $this->app->messenger()->send($alice, 'Bob', 'Geheim', 'Nur für Bob');
        $id = (int) $this->app->messenger()->box($bob, 'eingang', 1)['messages'][0]['id'];

        self::assertNull($this->app->messenger()->read($eve, $id));
        self::assertSame(0, $this->app->messenger()->delete($eve, [$id]));

        // Löschen auf einer Seite lässt die andere unberührt.
        $this->app->messenger()->delete($bob, [$id]);
        self::assertSame(0, $this->app->messenger()->box($bob, 'eingang', 1)['total']);
        self::assertSame(1, $this->app->messenger()->box($alice, 'ausgang', 1)['total']);
    }

    public function testForumThreadsRepliesAndPermissions(): void
    {
        ['user' => $player] = $this->player('Schreiber');
        ['user' => $other] = $this->player('Leser');

        // "Neuigkeiten" (Forum 1) ist nur für Admins beschreibbar.
        try {
            $this->app->forum()->createThread($player, 1, 'Spam', 'Text');
            self::fail();
        } catch (GameException) {
        }

        $threadId = $this->app->forum()->createThread($player, 3, 'Eine Frage', 'Wie baue ich?');
        $this->app->forum()->reply($other, $threadId, 'So!');
        $posts = $this->app->forum()->posts($player, $threadId, 1)['posts'];
        self::assertCount(2, $posts);

        // Fremde Beiträge dürfen nicht bearbeitet werden.
        $this->expectException(GameException::class);
        $this->app->forum()->edit($player, (int) $posts[1]['id'], 'manipuliert');
    }

    public function testLockedThreadsRejectReplies(): void
    {
        ['user' => $player] = $this->player('Spieler');
        ['user' => $mod] = $this->player('Moderator');
        $this->app->db->execute('UPDATE users SET role = 2 WHERE id = ?', [$mod]);
        $threadId = $this->app->forum()->createThread($player, 9, 'Kneipe', 'Prost');

        $this->app->forum()->moderate($mod, $threadId, 'sperren');

        $this->expectExceptionMessage('gesperrt');
        $this->app->forum()->reply($player, $threadId, 'Noch eins');
    }

    public function testContractsLifecycle(): void
    {
        ['user' => $a] = $this->player('Diplomat');
        ['user' => $b] = $this->player('Partner');

        $this->app->contracts()->request($a, 'Partner', 'friedensvertrag');
        $incoming = $this->app->contracts()->overview($b)['incoming'];
        self::assertCount(1, $incoming);

        $this->app->contracts()->accept($b, (int) $incoming[0]['id']);
        $active = $this->app->contracts()->overview($a)['active'];
        self::assertCount(1, $active);
        self::assertSame(self::START + 14 * 86400, (int) $active[0]['valid_until']);

        $this->clock->advance(15 * 86400);
        $this->app->engine()->maintenance($this->clock->now());
        self::assertSame([], $this->app->contracts()->overview($a)['active']);
    }
}
