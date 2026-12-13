<?php

declare(strict_types=1);

namespace MarsBattle\Service;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;
use MarsBattle\Game\GameException;
use MarsBattle\Game\Messenger;
use MarsBattle\I18n\Translator;

/**
 * Ingame-Forum mit Rubriken, Foren, Themen und Beiträgen. Schreibrechte werden
 * über die Benutzerrolle gesteuert (1 = Spieler, 2 = Moderator, 3 = Admin).
 *
 * Rubriken und Foren haben deutsche und englische Bezeichnungen; Themen tragen die Sprache,
 * in der sie geschrieben sind (de/en). Beiträge werden nicht übersetzt.
 */
final class ForumService
{
    public const int ROLE_PLAYER = 1;
    public const int ROLE_MODERATOR = 2;
    public const int ROLE_ADMIN = 3;
    public const int PAGE_SIZE = 10;

    public function __construct(
        private readonly Database $db,
        private readonly Messenger $messenger,
        private readonly Clock $clock,
    ) {}

    /** @return list<array<string, mixed>> Rubriken mit ihren Foren und Statistiken */
    public function index(int $userId): array
    {
        // Fünf Abfragen für die ganze Übersicht statt vier je Forum.
        $categories = $this->db->fetchAll('SELECT * FROM forum_categories ORDER BY position, id');
        $boards = $this->db->fetchAll('SELECT * FROM forum_boards ORDER BY position, id');

        $stats = [];
        foreach ($this->db->fetchAll(
            'SELECT t.board_id, COUNT(DISTINCT t.id) AS threads, COUNT(p.id) AS posts
             FROM forum_threads t LEFT JOIN forum_posts p ON p.thread_id = t.id GROUP BY t.board_id',
        ) as $row) {
            $stats[(int) $row['board_id']] = ['threads' => (int) $row['threads'], 'posts' => (int) $row['posts']];
        }

        $unread = [];
        foreach ($this->db->fetchAll(
            'SELECT t.board_id FROM forum_threads t LEFT JOIN forum_reads r ON r.thread_id = t.id AND r.user_id = ?
             WHERE r.read_at IS NULL OR r.read_at < t.last_post_at GROUP BY t.board_id',
            [$userId],
        ) as $row) {
            $unread[(int) $row['board_id']] = true;
        }

        $lastPosts = [];
        foreach ($this->db->fetchAll(
            'SELECT board_id, created_at, author_name, thread_id, title FROM (
                 SELECT t.board_id, p.created_at, u.name AS author_name, t.id AS thread_id, t.title,
                        ROW_NUMBER() OVER (PARTITION BY t.board_id ORDER BY p.created_at DESC, p.id DESC) AS position_in_board
                 FROM forum_posts p JOIN forum_threads t ON t.id = p.thread_id LEFT JOIN users u ON u.id = p.author_id
             ) latest WHERE position_in_board = 1',
        ) as $row) {
            $boardId = (int) $row['board_id'];
            unset($row['board_id']);
            $lastPosts[$boardId] = $row;
        }

        $byCategory = [];
        foreach ($boards as $board) {
            $boardId = (int) $board['id'];
            $board['name'] = $this->localized($board, 'name');
            $board['description'] = $this->localized($board, 'description');
            $board['threads'] = $stats[$boardId]['threads'] ?? 0;
            $board['posts'] = $stats[$boardId]['posts'] ?? 0;
            $board['last_post'] = $lastPosts[$boardId] ?? null;
            $board['unread'] = $unread[$boardId] ?? false;
            $byCategory[(int) $board['category_id']][] = $board;
        }
        foreach ($categories as &$category) {
            $category['name'] = $this->localized($category, 'name');
            $category['boards'] = $byCategory[(int) $category['id']] ?? [];
        }

        return $categories;
    }

    /** @return array<string, mixed> */
    public function board(int $boardId): array
    {
        $board = $this->db->fetch(
            'SELECT b.*, c.name AS category_name, c.name_en AS category_name_en FROM forum_boards b JOIN forum_categories c ON c.id = b.category_id WHERE b.id = ?',
            [$boardId],
        ) ?? throw new GameException('Dieses Forum existiert nicht.');
        $board['name'] = $this->localized($board, 'name');
        $board['description'] = $this->localized($board, 'description');
        $board['category_name'] = $this->localized($board, 'category_name');

        return $board;
    }

    /**
     * Bezeichnung in der aktuellen Sprache; fehlt die englische Fassung, gilt die deutsche.
     *
     * @param array<string, mixed> $row
     */
    private function localized(array $row, string $field): string
    {
        $english = (string) ($row[$field . '_en'] ?? '');

        return Translator::current()->locale() === 'en' && $english !== '' ? $english : (string) ($row[$field] ?? '');
    }

    /**
     * @param string|null $language nur Themen in dieser Sprache, null = alle
     * @return array{threads: list<array<string, mixed>>, pages: int, page: int}
     */
    public function threads(int $userId, int $boardId, int $page, ?string $language = null): array
    {
        $filter = $language !== null ? ' AND t.language = ?' : '';
        $filterParams = $language !== null ? [$language] : [];
        $total = $this->db->fetchInt('SELECT COUNT(*) FROM forum_threads t WHERE t.board_id = ?' . $filter, [$boardId, ...$filterParams]);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);
        $threads = $this->db->fetchAll(
            'SELECT t.*, u.name AS author_name,
                    (SELECT COUNT(*) FROM forum_posts p WHERE p.thread_id = t.id) AS post_count,
                    CASE WHEN r.read_at IS NULL OR r.read_at < t.last_post_at THEN 1 ELSE 0 END AS unread
             FROM forum_threads t
             LEFT JOIN users u ON u.id = t.author_id
             LEFT JOIN forum_reads r ON r.thread_id = t.id AND r.user_id = ?
             WHERE t.board_id = ?' . $filter . ' ORDER BY t.last_post_at DESC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . (($page - 1) * self::PAGE_SIZE),
            [$userId, $boardId, ...$filterParams],
        );

        return ['threads' => $threads, 'pages' => $pages, 'page' => $page];
    }

    /** @return array<string, mixed> */
    public function thread(int $threadId): array
    {
        return $this->db->fetch('SELECT * FROM forum_threads WHERE id = ?', [$threadId])
            ?? throw new GameException('Dieses Thema existiert nicht.');
    }

    /** @return array{posts: list<array<string, mixed>>, pages: int, page: int} */
    public function posts(int $userId, int $threadId, int $page): array
    {
        $total = $this->db->fetchInt('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$threadId]);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = $page === PHP_INT_MAX ? $pages : min(max(1, $page), $pages);
        $posts = $this->db->fetchAll(
            'SELECT p.*, u.name AS author_name, u.role AS author_role, u.signature, u.avatar_ext,
                    (SELECT COUNT(*) FROM forum_posts c WHERE c.author_id = p.author_id) AS author_posts
             FROM forum_posts p LEFT JOIN users u ON u.id = p.author_id
             WHERE p.thread_id = ? ORDER BY p.id LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . (($page - 1) * self::PAGE_SIZE),
            [$threadId],
        );

        $now = $this->clock->now();
        if ($this->db->execute('UPDATE forum_reads SET read_at = ? WHERE user_id = ? AND thread_id = ?', [$now, $userId, $threadId]) === 0) {
            $this->db->insert('forum_reads', ['user_id' => $userId, 'thread_id' => $threadId, 'read_at' => $now]);
        }

        return ['posts' => $posts, 'pages' => $pages, 'page' => $page];
    }

    /** @return list<array<string, mixed>> Neueste Beiträge für die Startseite */
    public function latestPosts(int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT p.id, p.created_at, t.id AS thread_id, t.title, u.name AS author_name, u.role AS author_role
             FROM forum_posts p JOIN forum_threads t ON t.id = p.thread_id LEFT JOIN users u ON u.id = p.author_id
             ORDER BY p.created_at DESC, p.id DESC LIMIT ' . max(1, $limit),
        );
    }

    private function role(int $userId): int
    {
        return $this->db->fetchInt('SELECT role FROM users WHERE id = ?', [$userId]);
    }

    private function assertCanWrite(int $userId, int $boardId): void
    {
        if ($this->role($userId) < (int) $this->board($boardId)['write_role']) {
            throw new GameException('In diesem Forum darfst du nicht schreiben.');
        }
    }

    private function validateBody(string $body): string
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 20000) {
            throw new GameException('Der Beitrag muss 1–20.000 Zeichen lang sein.');
        }

        return $body;
    }

    public function createThread(int $userId, int $boardId, string $title, string $body, string $language = 'de'): int
    {
        if (!Translator::isSupported($language)) {
            throw new GameException('Bitte wähle die Sprache des Themas.');
        }
        $title = trim($title);
        if ($title === '' || mb_strlen($title) > 100) {
            throw new GameException('Der Titel muss 1–100 Zeichen lang sein.');
        }
        $body = $this->validateBody($body);
        $this->assertCanWrite($userId, $boardId);

        return $this->db->transaction(function () use ($userId, $boardId, $title, $body, $language): int {
            $now = $this->clock->now();
            $threadId = $this->db->insert('forum_threads', [
                'board_id' => $boardId,
                'title' => $title,
                'author_id' => $userId,
                'created_at' => $now,
                'last_post_at' => $now,
                'language' => $language,
            ]);
            $this->db->insert('forum_posts', ['thread_id' => $threadId, 'author_id' => $userId, 'body' => $body, 'created_at' => $now]);

            return $threadId;
        });
    }

    public function reply(int $userId, int $threadId, string $body): void
    {
        $body = $this->validateBody($body);
        $thread = $this->thread($threadId);
        $this->assertCanWrite($userId, (int) $thread['board_id']);
        if ((int) $thread['locked'] === 1 && $this->role($userId) < self::ROLE_MODERATOR) {
            throw new GameException('Dieses Thema ist gesperrt.');
        }

        $this->db->transaction(function () use ($userId, $threadId, $body): void {
            $now = $this->clock->now();
            $this->db->insert('forum_posts', ['thread_id' => $threadId, 'author_id' => $userId, 'body' => $body, 'created_at' => $now]);
            $this->db->execute('UPDATE forum_threads SET last_post_at = ? WHERE id = ?', [$now, $threadId]);
        });
    }

    /** @return array<string, mixed> */
    public function postForEdit(int $userId, int $postId): array
    {
        $post = $this->db->fetch(
            'SELECT p.*, t.title, t.board_id FROM forum_posts p JOIN forum_threads t ON t.id = p.thread_id WHERE p.id = ?',
            [$postId],
        ) ?? throw new GameException('Dieser Beitrag existiert nicht.');
        if ((int) $post['author_id'] !== $userId && $this->role($userId) < self::ROLE_MODERATOR) {
            throw new GameException('Du darfst diesen Beitrag nicht bearbeiten.');
        }

        return $post;
    }

    public function edit(int $userId, int $postId, string $body): int
    {
        $post = $this->postForEdit($userId, $postId);
        $this->db->execute(
            'UPDATE forum_posts SET body = ?, edited_at = ? WHERE id = ?',
            [$this->validateBody($body), $this->clock->now(), $postId],
        );

        return (int) $post['thread_id'];
    }

    /** @return int ID des Themas, oder 0 wenn das Thema mitgelöscht wurde */
    public function delete(int $userId, int $postId): int
    {
        $post = $this->postForEdit($userId, $postId);
        $threadId = (int) $post['thread_id'];

        return $this->db->transaction(function () use ($postId, $threadId): int {
            $this->db->execute('DELETE FROM forum_posts WHERE id = ?', [$postId]);
            if ($this->db->fetchInt('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$threadId]) === 0) {
                $this->db->execute('DELETE FROM forum_threads WHERE id = ?', [$threadId]);

                return 0;
            }

            return $threadId;
        });
    }

    public function report(int $userId, int $postId): int
    {
        $post = $this->db->fetch('SELECT id, thread_id FROM forum_posts WHERE id = ?', [$postId])
            ?? throw new GameException('Dieser Beitrag existiert nicht.');
        $this->db->insert('forum_reports', ['post_id' => $postId, 'reporter_id' => $userId, 'created_at' => $this->clock->now()]);
        $this->messenger->system(
            $userId,
            'Meldung des Beitrags {id}',
            'Deine Meldung wurde erfolgreich registriert. Moderatoren werden sich umgehend darum kümmern.',
            ['id' => (string) $postId],
        );

        return (int) $post['thread_id'];
    }

    /** Ändert die Sprache eines Themas – erlaubt für den Verfasser und für Moderatoren. */
    public function setLanguage(int $userId, int $threadId, string $language): void
    {
        if (!Translator::isSupported($language)) {
            throw new GameException('Bitte wähle die Sprache des Themas.');
        }
        $thread = $this->thread($threadId);
        if ((int) $thread['author_id'] !== $userId && $this->role($userId) < self::ROLE_MODERATOR) {
            throw new GameException('Nur der Verfasser oder ein Moderator kann die Sprache des Themas ändern.');
        }
        $this->db->execute('UPDATE forum_threads SET language = ? WHERE id = ?', [$language, $threadId]);
    }

    /** @param 'sperren'|'entsperren'|'erledigt'|'offen' $action */
    public function moderate(int $userId, int $threadId, string $action): void
    {
        if ($this->role($userId) < self::ROLE_MODERATOR) {
            throw new GameException('Dafür benötigst du Moderatorrechte.');
        }
        [$column, $value] = match ($action) {
            'sperren' => ['locked', 1],
            'entsperren' => ['locked', 0],
            'erledigt' => ['done', 1],
            'offen' => ['done', 0],
        };
        $this->db->execute('UPDATE forum_threads SET ' . $column . ' = ? WHERE id = ?', [$value, $threadId]);
    }

    /** @return list<array<string, mixed>> */
    public function openReports(): array
    {
        return $this->db->fetchAll(
            'SELECT r.*, p.thread_id, u.name AS reporter_name, t.title FROM forum_reports r
             JOIN forum_posts p ON p.id = r.post_id JOIN forum_threads t ON t.id = p.thread_id JOIN users u ON u.id = r.reporter_id
             WHERE r.resolved = 0 ORDER BY r.created_at',
        );
    }

    public function resolveReport(int $reportId): void
    {
        $this->db->execute('UPDATE forum_reports SET resolved = 1 WHERE id = ?', [$reportId]);
    }
}
