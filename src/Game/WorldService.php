<?php

declare(strict_types=1);

namespace MarsBattle\Game;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Database;

/**
 * Welt-Informationen: Wetter, Karte, Kartennotizen, Ranglisten, Suche und
 * öffentliche Profile.
 */
final class WorldService
{
    public const int RANKING_PAGE_SIZE = 15;

    public function __construct(
        private readonly Database $db,
        private readonly Catalog $catalog,
        private readonly Clock $clock,
    ) {}

    /**
     * Das aktuelle Mars-Wetter (wechselt täglich, für alle Spieler gleich).
     *
     * @return array{key: string, label: string, icon: string, weight: int, travel_modifier: int, production_modifier: int, grounds_air: bool, blinds_relay: bool, solar: int, description: string}
     */
    public function weather(?int $timestamp = null): array
    {
        return $this->catalog->weatherAt($timestamp ?? $this->clock->now());
    }

    /** Höchste Stufe einer Wetterstation in den Sektoren des Spielers = Tage der Vorhersage (0 = keine). */
    public function forecastDays(int $userId): int
    {
        return $this->db->fetchInt(
            "SELECT COALESCE(MAX(b.level), 0) FROM buildings b JOIN sectors s ON s.id = b.sector_id WHERE s.user_id = ? AND b.type = 'wetterstation'",
            [$userId],
        );
    }

    /**
     * Wettervorhersage für die nächsten Tage (das Wetter steht für jeden Tag fest, siehe Catalog::weatherAt).
     *
     * @return list<array{day: int, weather: array{key: string, label: string, icon: string, weight: int, travel_modifier: int, production_modifier: int, grounds_air: bool, blinds_relay: bool, solar: int, description: string}}> day = Beginn des Tages (UTC)
     */
    public function forecast(int $days): array
    {
        $today = intdiv($this->clock->now(), 86400) * 86400;
        $forecast = [];
        for ($i = 1; $i <= $days; ++$i) {
            $day = $today + $i * 86400;
            $forecast[] = ['day' => $day, 'weather' => $this->catalog->weatherAt($day)];
        }

        return $forecast;
    }

    public static function distance(int $x1, int $y1, int $x2, int $y2): float
    {
        return sqrt(($x2 - $x1) ** 2 + ($y2 - $y1) ** 2);
    }

    // ------------------------------------------------------------------- Karte

    /** Zoomstufen der Karte: Name => Radius (Ausschnitt = 2 × Radius + 1). */
    public const array MAP_ZOOM = ['nah' => 2, 'normal' => 3, 'weit' => 5];

    /** Vulkane der Tharsis-Region (Olympus Mons und die drei Tharsis Montes). */
    private const array VOLCANOES = [[12, 31], [18, 27], [20, 31], [22, 35]];

    /**
     * Gelände eines Kartenfelds – fest und für alle Spieler gleich: Polkappen im
     * Norden und Süden, Valles Marineris als Graben, Vulkane in Tharsis, sonst
     * zufällig verteilte Ebenen, Dünen, Krater und Gebirge.
     */
    public static function terrain(int $x, int $y): string
    {
        if ($y >= 48 || $y <= 3) {
            return 'polar';
        }
        if ($y >= 23 && $y <= 25 && $x >= 24 && $x <= 44) {
            return 'canyon';
        }
        foreach (self::VOLCANOES as [$vx, $vy]) {
            $distance = self::distance($x, $y, $vx, $vy);
            if ($distance < 1) {
                return 'vulkan';
            }
            if ($distance < 2.3) {
                return 'gebirge';
            }
        }
        $roll = crc32('terrain:' . $x . ':' . $y) % 100;

        return match (true) {
            $roll < 12 => 'krater',
            $roll < 26 => 'gebirge',
            $roll < 50 => 'duenen',
            default => 'ebene',
        };
    }

    /** Name der Marsregion eines Kartenfelds (nur Anzeige). */
    public static function region(int $x, int $y): string
    {
        return match (true) {
            $y >= 46 => t('Planum Boreum (Nordpolkappe)'),
            $y <= 5 => t('Planum Australe (Südpolkappe)'),
            $y >= 22 && $y <= 26 && $x >= 24 && $x <= 44 => 'Valles Marineris',
            $x <= 15 && $y >= 26 && $y <= 36 => 'Olympus Mons',
            $x <= 26 && $y >= 24 && $y <= 38 => 'Tharsis',
            $x >= 28 && $y >= 34 => 'Utopia Planitia',
            $x <= 22 && $y >= 37 => 'Arcadia Planitia',
            $x >= 30 && $y <= 18 => 'Hellas Planitia',
            $x <= 24 && $y <= 21 => 'Terra Sirenum',
            default => 'Arabia Terra',
        };
    }

    /**
     * Kartenausschnitt um den Mittelpunkt (Standard 7 × 7).
     *
     * @return array{center_x: int, center_y: int, radius: int, region: string, rows: list<list<array<string, mixed>>>}
     */
    public function mapWindow(int $centerX, int $centerY, int $radius = 3): array
    {
        $size = $this->catalog->worldInt('size');
        $centerX = min(max($centerX, 1 + $radius), $size - $radius);
        $centerY = min(max($centerY, 1 + $radius), $size - $radius);

        $sectors = [];
        foreach ($this->db->fetchAll(
            'SELECT s.id, s.name, s.x, s.y, s.user_id, u.name AS owner_name, u.points, a.tag AS alliance_tag
             FROM sectors s JOIN users u ON u.id = s.user_id LEFT JOIN alliances a ON a.id = u.alliance_id
             WHERE s.x BETWEEN ? AND ? AND s.y BETWEEN ? AND ?',
            [$centerX - $radius, $centerX + $radius, $centerY - $radius, $centerY + $radius],
        ) as $row) {
            $sectors[(int) $row['x'] . ':' . (int) $row['y']] = $row;
        }
        $ports = [];
        foreach ($this->db->fetchAll('SELECT * FROM spaceports') as $row) {
            $ports[(int) $row['x'] . ':' . (int) $row['y']] = $row;
        }

        $rows = [];
        for ($y = $centerY + $radius; $y >= $centerY - $radius; --$y) {
            $row = [];
            for ($x = $centerX - $radius; $x <= $centerX + $radius; ++$x) {
                $key = $x . ':' . $y;
                $row[] = ['x' => $x, 'y' => $y, 'terrain' => self::terrain($x, $y), 'sector' => $sectors[$key] ?? null, 'spaceport' => $ports[$key] ?? null];
            }
            $rows[] = $row;
        }

        return ['center_x' => $centerX, 'center_y' => $centerY, 'radius' => $radius, 'region' => self::region($centerX, $centerY), 'rows' => $rows];
    }

    /** @return list<array<string, mixed>> */
    public function bookmarks(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM bookmarks WHERE user_id = ? AND created_at >= ? ORDER BY created_at DESC',
            [$userId, $this->clock->now() - 30 * 3600],
        );
    }

    public function addBookmark(int $userId, int $x, int $y, string $note): void
    {
        $size = $this->catalog->worldInt('size');
        if ($x < 1 || $y < 1 || $x > $size || $y > $size) {
            throw new GameException('Ungültige Koordinaten.');
        }
        if ($this->db->fetchInt('SELECT COUNT(*) FROM bookmarks WHERE user_id = ?', [$userId]) >= 50) {
            throw new GameException('Du kannst maximal 50 Koordinaten vormerken.');
        }
        $this->db->insert('bookmarks', [
            'user_id' => $userId,
            'x' => $x,
            'y' => $y,
            'note' => mb_substr(trim($note), 0, 200),
            'created_at' => $this->clock->now(),
        ]);
    }

    public function deleteBookmark(int $userId, int $bookmarkId): void
    {
        $this->db->execute('DELETE FROM bookmarks WHERE id = ? AND user_id = ?', [$bookmarkId, $userId]);
    }

    // -------------------------------------------------------------- Rangliste

    public function playerRank(int $userId): int
    {
        $points = $this->db->fetchInt('SELECT points FROM users WHERE id = ?', [$userId]);

        return 1 + $this->db->fetchInt(
            'SELECT COUNT(*) FROM users WHERE activated_at IS NOT NULL AND (points > ? OR (points = ? AND id < ?))',
            [$points, $points, $userId],
        );
    }

    /** @return array{rows: list<array<string, mixed>>, pages: int, page: int} */
    public function playerRanking(int $page, string $sort = 'punkte'): array
    {
        $total = $this->db->fetchInt('SELECT COUNT(*) FROM users WHERE activated_at IS NOT NULL');
        [$page, $pages, $offset] = $this->paginate($total, $page);
        // Sortierung nur aus einer festen Liste – nie ungeprüft in die Abfrage übernehmen.
        $column = match ($sort) {
            'militaer' => 'u.military_points',
            'wirtschaft' => 'u.economy_points',
            default => 'u.points',
        };
        $rows = $this->db->fetchAll(
            'SELECT u.id, u.name, u.points, u.military_points, u.economy_points, a.tag AS alliance_tag,
                    (SELECT COUNT(*) FROM sectors s WHERE s.user_id = u.id) AS sectors
             FROM users u LEFT JOIN alliances a ON a.id = u.alliance_id
             WHERE u.activated_at IS NOT NULL
             ORDER BY ' . $column . ' DESC, u.points DESC, u.id ASC LIMIT ' . self::RANKING_PAGE_SIZE . ' OFFSET ' . $offset,
        );

        return ['rows' => $rows, 'pages' => $pages, 'page' => $page];
    }

    /** @return array{rows: list<array<string, mixed>>, pages: int, page: int} */
    public function allianceRanking(int $page): array
    {
        $total = $this->db->fetchInt('SELECT COUNT(*) FROM alliances');
        [$page, $pages, $offset] = $this->paginate($total, $page);
        $rows = $this->db->fetchAll(
            'SELECT a.id, a.name, a.tag, COUNT(u.id) AS members, COALESCE(SUM(u.points), 0) AS points
             FROM alliances a LEFT JOIN users u ON u.alliance_id = a.id
             GROUP BY a.id, a.name, a.tag
             ORDER BY points DESC, a.id ASC LIMIT ' . self::RANKING_PAGE_SIZE . ' OFFSET ' . $offset,
        );

        return ['rows' => $rows, 'pages' => $pages, 'page' => $page];
    }

    /** @return array{int, int, int} [Seite, Seitenzahl, Offset] */
    private function paginate(int $total, int $page): array
    {
        $pages = max(1, (int) ceil($total / self::RANKING_PAGE_SIZE));
        $page = min(max(1, $page), $pages);

        return [$page, $pages, ($page - 1) * self::RANKING_PAGE_SIZE];
    }

    // ------------------------------------------------------------------ Suche

    /** @return list<array<string, mixed>> */
    public function searchPlayers(string $term): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return [];
        }

        return $this->db->fetchAll(
            'SELECT u.id, u.name, u.points, a.tag AS alliance_tag FROM users u LEFT JOIN alliances a ON a.id = u.alliance_id
             WHERE u.activated_at IS NOT NULL AND u.name LIKE ? ORDER BY u.name LIMIT 50',
            ['%' . $this->escapeLike($term) . '%'],
        );
    }

    /** @return list<array<string, mixed>> */
    public function searchAlliances(string $term): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return [];
        }

        return $this->db->fetchAll(
            'SELECT a.id, a.name, a.tag, (SELECT COUNT(*) FROM users u WHERE u.alliance_id = a.id) AS members
             FROM alliances a WHERE a.name LIKE ? OR a.tag LIKE ? ORDER BY a.name LIMIT 50',
            ['%' . $this->escapeLike($term) . '%', '%' . $this->escapeLike($term) . '%'],
        );
    }

    private function escapeLike(string $term): string
    {
        return addcslashes($term, '%_\\');
    }

    // --------------------------------------------------------------- Profile

    /** @return array<string, mixed>|null */
    public function publicPlayer(string $name): ?array
    {
        $player = $this->db->fetch(
            'SELECT u.id, u.name, u.created_at, u.points, u.military_points, u.economy_points, u.profile_text,
                    u.avatar_ext, u.role, u.last_active_at, u.alliance_rank, u.protected_until, a.name AS alliance_name, a.tag AS alliance_tag
             FROM users u LEFT JOIN alliances a ON a.id = u.alliance_id
             WHERE u.name = ? AND u.activated_at IS NOT NULL',
            [$name],
        );
        if ($player === null) {
            return null;
        }
        $player['sectors'] = $this->db->fetchAll('SELECT name, x, y FROM sectors WHERE user_id = ? ORDER BY id', [(int) $player['id']]);
        $player['rank'] = $this->playerRank((int) $player['id']);

        return $player;
    }

    public function isOnline(int $lastActiveAt): bool
    {
        return $lastActiveAt >= $this->clock->now() - $this->catalog->worldInt('online_threshold');
    }
}
