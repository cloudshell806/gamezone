<?php
/**
 * =====================================================================
 *  GAMEZONE - Review model (ratings + written reviews)
 *  File: models/Review.php
 * =====================================================================
 */

declare(strict_types=1);

class Review
{
    public static function forGame(int $gameId, int $page = 1, int $perPage = 10): array
    {
        $total = (int) qVal(
            'SELECT COUNT(*) FROM reviews WHERE game_id = ? AND status = "approved"',
            [$gameId]
        );
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        $items = qAll(
            'SELECT r.id, r.rating, r.title, r.body, r.created_at,
                    u.username, u.avatar
               FROM reviews r JOIN users u ON u.id = r.user_id
              WHERE r.game_id = ? AND r.status = "approved"
              ORDER BY r.created_at DESC
              LIMIT ' . (int) $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            [$gameId]
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function hasReviewed(int $userId, int $gameId): bool
    {
        return (int) qVal(
            'SELECT COUNT(*) FROM reviews WHERE user_id = ? AND game_id = ?',
            [$userId, $gameId]
        ) > 0;
    }

    /** Create a review (one per user per game) and refresh aggregates. */
    public static function create(int $userId, int $gameId, int $rating, string $title, string $body): array
    {
        $rating = max(1, min(5, $rating));
        $title  = mb_substr(trim($title), 0, 150);
        $body   = trim($body);

        if ($body === '' || mb_strlen($body) < 10) {
            return ['ok' => false, 'error' => 'Please write at least 10 characters.'];
        }
        if (self::hasReviewed($userId, $gameId)) {
            return ['ok' => false, 'error' => 'You have already reviewed this game.'];
        }

        q(
            'INSERT INTO reviews (game_id, user_id, rating, title, body, status) VALUES (?, ?, ?, ?, ?, "approved")',
            [$gameId, $userId, $rating, $title !== '' ? $title : null, $body]
        );
        Game::recalcRating($gameId);

        return ['ok' => true];
    }

    /** Average rating distribution for the detail page bars. */
    public static function distribution(int $gameId): array
    {
        $rows = qAll(
            'SELECT rating, COUNT(*) AS n FROM reviews
              WHERE game_id = ? AND status = "approved" GROUP BY rating',
            [$gameId]
        );
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $total = 0;
        foreach ($rows as $r) {
            $dist[(int) $r['rating']] = (int) $r['n'];
            $total += (int) $r['n'];
        }
        return ['dist' => $dist, 'total' => $total];
    }

    /* ------------------------- Admin -------------------------------- */

    public static function adminList(int $page = 1, int $perPage = 15, string $status = 'all'): array
    {
        $where  = '1=1';
        $params = [];
        if ($status !== 'all') {
            $where   .= ' AND r.status = ?';
            $params[] = $status;
        }
        $total = (int) qVal("SELECT COUNT(*) FROM reviews r WHERE {$where}", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        $items = qAll(
            "SELECT r.*, u.username, g.title AS game_title, g.slug AS game_slug
               FROM reviews r
               JOIN users u ON u.id = r.user_id
               JOIN games g ON g.id = r.game_id
              WHERE {$where}
              ORDER BY r.created_at DESC
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function setStatus(int $id, string $status, ?int $gameId = null): void
    {
        q('UPDATE reviews SET status = ? WHERE id = ?', [$status, $id]);
        if ($gameId !== null) {
            Game::recalcRating($gameId);
        }
    }

    public static function delete(int $id, ?int $gameId = null): void
    {
        q('DELETE FROM reviews WHERE id = ?', [$id]);
        if ($gameId !== null) {
            Game::recalcRating($gameId);
        }
    }
}
