<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Core\Database;
use MarsBattle\Tests\TestCase;

/** Forumsübersicht: Zahlen je Forum mit wenigen Abfragen für alle Foren zusammen. */
final class ForumOverviewTest extends TestCase
{
    public function testOverviewCountsLastPostAndUnreadPerBoard(): void
    {
        ['user' => $alice] = $this->player('Alice');
        ['user' => $bob] = $this->player('Bob');
        $forum = $this->app->forum();

        $first = $forum->createThread($alice, 3, 'Erste Frage', 'Hallo');
        $this->clock->advance(60);
        $forum->reply($bob, $first, 'Antwort');
        $this->clock->advance(60);
        $forum->createThread($bob, 3, 'Zweite Frage', 'Noch was');
        $this->clock->advance(60);
        $forum->createThread($alice, 9, 'Kneipe', 'Prost');

        Database::$queryCount = 0;
        $boards = [];
        foreach ($forum->index($alice) as $category) {
            foreach ($category['boards'] as $board) {
                $boards[(int) $board['id']] = $board;
            }
        }
        self::assertLessThanOrEqual(5, Database::$queryCount, 'Abfragen unabhängig von der Zahl der Foren');

        self::assertSame(2, $boards[3]['threads']);
        self::assertSame(3, $boards[3]['posts']);
        self::assertSame('Zweite Frage', $boards[3]['last_post']['title']);
        self::assertSame('Bob', $boards[3]['last_post']['author_name']);
        self::assertTrue($boards[3]['unread']);

        self::assertSame(1, $boards[9]['threads']);
        self::assertSame('Kneipe', $boards[9]['last_post']['title']);

        self::assertSame(0, $boards[6]['threads']);
        self::assertSame(0, $boards[6]['posts']);
        self::assertNull($boards[6]['last_post']);
        self::assertFalse($boards[6]['unread']);

        // Gelesen: Alice öffnet alle Themen in Forum 3.
        foreach ($this->app->db->fetchAll('SELECT id FROM forum_threads WHERE board_id = 3') as $thread) {
            $forum->posts($alice, (int) $thread['id'], 1);
        }
        $after = [];
        foreach ($forum->index($alice) as $category) {
            foreach ($category['boards'] as $board) {
                $after[(int) $board['id']] = $board['unread'];
            }
        }
        self::assertFalse($after[3]);
        self::assertSame(['Ankündigungen', 'Hilfe & Feedback', 'Gemeinschaft'], array_column($forum->index($alice), 'name'));
    }
}
