<?php
/**
 * =====================================================================
 *  GAMEZONE - Blog model (gaming news & articles)
 *  File: models/Blog.php
 * =====================================================================
 */

declare(strict_types=1);

class Blog
{
    public static function published(int $page = 1, int $perPage = 6, string $tag = ''): array
    {
        $where  = 'b.status = "published"';
        $params = [];
        if ($tag !== '') {
            $where   .= ' AND FIND_IN_SET(?, b.tags)';
            $params[] = $tag;
        }
        $total = (int) qVal("SELECT COUNT(*) FROM blog_posts b WHERE {$where}", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        $items = qAll(
            "SELECT b.id, b.title, b.slug, b.excerpt, b.cover_image, b.author_name, b.tags,
                    b.views, b.published_at, b.is_sponsored, b.sponsor_url
               FROM blog_posts b WHERE {$where}
              ORDER BY b.published_at DESC
              LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function latest(int $limit = 4): array
    {
        return qAll(
            'SELECT id, title, slug, excerpt, cover_image, author_name, views, published_at, is_sponsored
               FROM blog_posts WHERE status = "published"
              ORDER BY published_at DESC LIMIT ' . (int) $limit
        );
    }

    public static function getBySlug(string $slug): ?array
    {
        return qRow(
            'SELECT * FROM blog_posts WHERE slug = ? AND status = "published"',
            [$slug]
        );
    }

    public static function getById(int $id): ?array
    {
        return qRow('SELECT * FROM blog_posts WHERE id = ?', [$id]);
    }

    public static function incrementView(int $id): void
    {
        q('UPDATE blog_posts SET views = views + 1 WHERE id = ?', [$id]);
    }

    public static function existsSlug(string $slug, int $ignoreId = 0): bool
    {
        return (int) qVal('SELECT COUNT(*) FROM blog_posts WHERE slug = ? AND id <> ?', [$slug, $ignoreId]) > 0;
    }

    public static function save(array $d, int $id = 0): int
    {
        $cols = ['title', 'slug', 'excerpt', 'content', 'cover_image', 'author_name',
                 'tags', 'status', 'meta_title', 'meta_description', 'published_at',
                 'is_sponsored', 'sponsor_url'];

        if ($id > 0) {
            $set = [];
            $params = [];
            foreach ($cols as $c) {
                if (array_key_exists($c, $d)) {
                    $set[]    = "{$c} = ?";
                    $params[] = $d[$c];
                }
            }
            $params[] = $id;
            q('UPDATE blog_posts SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
            return $id;
        }

        $placeholders = [];
        $params = [];
        foreach ($cols as $c) {
            if (array_key_exists($c, $d)) {
                $placeholders[] = '?';
                $params[]       = $d[$c];
            }
        }
        q('INSERT INTO blog_posts (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')', $params);
        return (int) db()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        q('DELETE FROM blog_posts WHERE id = ?', [$id]);
    }

    public static function allForAdmin(int $page = 1, int $perPage = 15): array
    {
        $total = (int) qVal('SELECT COUNT(*) FROM blog_posts');
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        $items = qAll(
            'SELECT id, title, slug, author_name, status, views, published_at, is_sponsored
               FROM blog_posts ORDER BY created_at DESC
              LIMIT ' . (int) $perPage . ' OFFSET ' . (($page - 1) * $perPage)
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }
}
