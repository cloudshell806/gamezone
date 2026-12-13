<?php
/**
 * =====================================================================
 *  GAMEZONE - Game model (catalog core)
 *  File: models/Game.php
 * =====================================================================
 */

declare(strict_types=1);

class Game
{
    /** Column list used by the public pages. */
    private const COLS = 'g.id, g.title, g.slug, g.summary, g.description, g.logo, g.banner,
        g.video_embed, g.developer, g.publisher, g.release_date, g.platforms, g.version,
        g.file_size, g.languages, g.sys_req_min, g.sys_req_rec, g.install_instructions,
        g.is_featured, g.is_trending, g.status, g.views, g.downloads, g.avg_rating,
        g.rating_count, g.meta_title, g.meta_description, g.affiliate_url, g.created_at, g.updated_at';

    /**
     * List games with filters, search, sorting and pagination.
     *
     * @param array $filters {platform?:string, category?:string, q?:string,
     *                        featured?:bool, trending?:bool, status?:string}
     * @return array{items:array,total:int,pages:int,page:int}
     */
    public static function list(array $filters = [], int $page = 1, int $perPage = 12, string $sort = 'latest'): array
    {
        $where  = ['1=1'];
        $params = [];

        $status = $filters['status'] ?? 'published';
        if ($status !== 'all') {
            $where[]  = 'g.status = ?';
            $params[] = $status;
        }
        if (!empty($filters['featured'])) {
            $where[] = 'g.is_featured = 1';
        }
        if (!empty($filters['trending'])) {
            $where[] = 'g.is_trending = 1';
        }
        if (!empty($filters['platform'])) {
            $where[]  = "FIND_IN_SET(?, g.platforms)";
            $params[] = $filters['platform'];
        }
        if (!empty($filters['category'])) {
            $where[]  = 'EXISTS (SELECT 1 FROM game_categories gc
                                 JOIN categories c ON c.id = gc.category_id
                                 WHERE gc.game_id = g.id AND c.slug = ?)';
            $params[] = $filters['category'];
        }
        if (!empty($filters['q'])) {
            $like     = '%' . $filters['q'] . '%';
            $where[]  = '(g.title LIKE ? OR g.summary LIKE ? OR g.developer LIKE ? OR g.publisher LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);

        $order = match ($sort) {
            'downloads' => 'g.downloads DESC, g.views DESC',
            'rating'    => 'g.avg_rating DESC, g.rating_count DESC',
            'views'     => 'g.views DESC',
            'release'   => 'g.release_date DESC, g.created_at DESC',
            'title'     => 'g.title ASC',
            default     => 'g.created_at DESC',
        };

        $total = (int) qVal(
            "SELECT COUNT(*) FROM games g WHERE {$whereSql}",
            $params
        );
        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page  = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $items = qAll(
            'SELECT ' . self::COLS . "
               FROM games g
              WHERE {$whereSql}
              ORDER BY {$order}
              LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function getBySlug(string $slug, string $status = 'published'): ?array
    {
        return qRow(
            'SELECT ' . self::COLS . ' FROM games g WHERE g.slug = ? AND g.status = ?',
            [$slug, $status]
        );
    }

    public static function getById(int $id): ?array
    {
        return qRow('SELECT ' . self::COLS . ' FROM games g WHERE g.id = ?', [$id]);
    }

    /** Quick search suggestions for the live search bar. */
    public static function suggest(string $q, int $limit = 8): array
    {
        $like = '%' . $q . '%';
        return qAll(
            'SELECT title, slug, logo, banner, platforms FROM games
              WHERE status = "published" AND (title LIKE ? OR developer LIKE ?)
              ORDER BY downloads DESC LIMIT ' . (int) $limit,
            [$like, $like]
        );
    }

    public static function trending(int $limit = 8): array
    {
        return qAll(
            'SELECT ' . self::COLS . ' FROM games g
              WHERE g.status = "published" AND g.is_trending = 1
              ORDER BY g.downloads DESC LIMIT ' . (int) $limit
        );
    }

    public static function featured(int $limit = 8): array
    {
        return qAll(
            'SELECT ' . self::COLS . ' FROM games g
              WHERE g.status = "published" AND g.is_featured = 1
              ORDER BY g.downloads DESC LIMIT ' . (int) $limit
        );
    }

    public static function mostDownloaded(int $limit = 8, string $platform = ''): array
    {
        $sql    = 'SELECT ' . self::COLS . ' FROM games g WHERE g.status = "published"';
        $params = [];
        if ($platform !== '') {
            $sql     .= ' AND FIND_IN_SET(?, g.platforms)';
            $params[] = $platform;
        }
        $sql .= ' ORDER BY g.downloads DESC, g.views DESC LIMIT ' . (int) $limit;
        return qAll($sql, $params);
    }

    public static function latest(int $limit = 8, string $platform = ''): array
    {
        $sql    = 'SELECT ' . self::COLS . ' FROM games g WHERE g.status = "published"';
        $params = [];
        if ($platform !== '') {
            $sql     .= ' AND FIND_IN_SET(?, g.platforms)';
            $params[] = $platform;
        }
        $sql .= ' ORDER BY g.created_at DESC LIMIT ' . (int) $limit;
        return qAll($sql, $params);
    }

    public static function byCategorySlug(string $slug, int $limit = 8): array
    {
        return qAll(
            'SELECT ' . self::COLS . ' FROM games g
               JOIN game_categories gc ON gc.game_id = g.id
               JOIN categories c ON c.id = gc.category_id
              WHERE c.slug = ? AND g.status = "published"
              ORDER BY g.downloads DESC LIMIT ' . (int) $limit,
            [$slug]
        );
    }

    /** Related games sharing at least one category. */
    public static function related(int $gameId, int $limit = 4): array
    {
        return qAll(
            'SELECT DISTINCT ' . self::COLS . ' FROM games g
               JOIN game_categories gc ON gc.game_id = g.id
              WHERE g.id <> ? AND g.status = "published"
                AND gc.category_id IN (SELECT category_id FROM game_categories WHERE game_id = ?)
              ORDER BY g.downloads DESC LIMIT ' . (int) $limit,
            [$gameId, $gameId]
        );
    }

    public static function categoriesOf(int $gameId): array
    {
        return qAll(
            'SELECT c.id, c.name, c.slug, c.icon, c.color FROM categories c
               JOIN game_categories gc ON gc.category_id = c.id
              WHERE gc.game_id = ? ORDER BY c.sort_order',
            [$gameId]
        );
    }

    public static function screenshotsOf(int $gameId): array
    {
        return qAll(
            'SELECT type, url, embed_id, alt_text FROM game_screenshots
              WHERE game_id = ? ORDER BY sort_order, id',
            [$gameId]
        );
    }

    public static function linksOf(int $gameId, bool $onlyActive = true): array
    {
        $sql = 'SELECT id, label, url, source_type, file_type, file_size, is_verified
                  FROM download_links WHERE game_id = ?';
        if ($onlyActive) {
            $sql .= ' AND status = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        return qAll($sql, [$gameId]);
    }

    public static function incrementView(int $id): void
    {
        q('UPDATE games SET views = views + 1 WHERE id = ?', [$id]);
    }

    public static function incrementDownload(int $id): void
    {
        q('UPDATE games SET downloads = downloads + 1 WHERE id = ?', [$id]);
    }

    /** Recompute avg_rating / rating_count from approved reviews. */
    public static function recalcRating(int $id): void
    {
        q(
            'UPDATE games g
                SET avg_rating   = COALESCE((SELECT ROUND(AVG(rating), 2) FROM reviews
                                             WHERE game_id = g.id AND status = "approved"), 0),
                    rating_count = (SELECT COUNT(*) FROM reviews
                                     WHERE game_id = g.id AND status = "approved")
              WHERE g.id = ?',
            [$id]
        );
    }

    public static function countAll(string $status = 'all'): int
    {
        if ($status === 'all') {
            return (int) qVal('SELECT COUNT(*) FROM games');
        }
        return (int) qVal('SELECT COUNT(*) FROM games WHERE status = ?', [$status]);
    }

    public static function existsSlug(string $slug, int $ignoreId = 0): bool
    {
        $n = (int) qVal('SELECT COUNT(*) FROM games WHERE slug = ? AND id <> ?', [$slug, $ignoreId]);
        return $n > 0;
    }

    /**
     * Insert or update a game row. $data must contain the matching keys.
     * Returns the new/existing id.
     */
    public static function save(array $data, int $id = 0): int
    {
        $fields = [
            'title', 'slug', 'summary', 'description', 'logo', 'banner', 'video_embed',
            'developer', 'publisher', 'release_date', 'platforms', 'version', 'file_size',
            'languages', 'sys_req_min', 'sys_req_rec', 'install_instructions',
            'is_featured', 'is_trending', 'status', 'meta_title', 'meta_description',
            'affiliate_url',
        ];

        if ($id > 0) {
            $set   = [];
            $params = [];
            foreach ($fields as $f) {
                if (array_key_exists($f, $data)) {
                    $set[]     = "{$f} = ?";
                    $params[]  = $data[$f];
                }
            }
            $params[] = $id;
            q('UPDATE games SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
            return $id;
        }

        $cols = [];
        $placeholders = [];
        $params = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $cols[]        = $f;
                $placeholders[] = '?';
                $params[]      = $data[$f];
            }
        }
        q('INSERT INTO games (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')', $params);
        return (int) db()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        q('DELETE FROM games WHERE id = ?', [$id]);
    }

    /** Replace the category pivot set for a game. */
    public static function syncCategories(int $gameId, array $categoryIds): void
    {
        q('DELETE FROM game_categories WHERE game_id = ?', [$gameId]);
        foreach (array_unique(array_map('intval', $categoryIds)) as $cid) {
            if ($cid > 0) {
                q('INSERT INTO game_categories (game_id, category_id) VALUES (?, ?)', [$gameId, $cid]);
            }
        }
    }

    /** Replace download links for a game. */
    public static function syncLinks(int $gameId, array $links): void
    {
        q('DELETE FROM download_links WHERE game_id = ?', [$gameId]);
        foreach ($links as $i => $link) {
            $url = trim((string) ($link['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            q(
                'INSERT INTO download_links (game_id, label, url, source_type, file_type, file_size, is_verified, sort_order, status)
                 VALUES (?, ?, ?, ?, ?, ?, 1, ?, 1)',
                [
                    $gameId,
                    $link['label'] ?? 'Official Download',
                    $url,
                    $link['source_type'] ?? 'developer',
                    $link['file_type'] ?? null,
                    $link['file_size'] ?? null,
                    $i,
                ]
            );
        }
    }
}
