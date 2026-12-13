<?php
/**
 * =====================================================================
 *  GAMEZONE - Category model
 *  File: models/Category.php
 * =====================================================================
 */

declare(strict_types=1);

class Category
{
    public static function allActive(bool $withCounts = false): array
    {
        if ($withCounts) {
            return qAll(
                'SELECT c.*, COUNT(gc.game_id) AS game_count
                   FROM categories c
                   LEFT JOIN game_categories gc ON gc.category_id = c.id
                   LEFT JOIN games g ON g.id = gc.game_id AND g.status = "published"
                  WHERE c.status = 1
                  GROUP BY c.id
                  ORDER BY c.sort_order, c.name'
            );
        }
        return qAll('SELECT * FROM categories WHERE status = 1 ORDER BY sort_order, name');
    }

    public static function allForAdmin(): array
    {
        return qAll(
            'SELECT c.*, COUNT(gc.game_id) AS game_count
               FROM categories c
               LEFT JOIN game_categories gc ON gc.category_id = c.id
              GROUP BY c.id ORDER BY c.sort_order, c.name'
        );
    }

    public static function getBySlug(string $slug): ?array
    {
        return qRow('SELECT * FROM categories WHERE slug = ? AND status = 1', [$slug]);
    }

    public static function getById(int $id): ?array
    {
        return qRow('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function existsSlug(string $slug, int $ignoreId = 0): bool
    {
        return (int) qVal('SELECT COUNT(*) FROM categories WHERE slug = ? AND id <> ?', [$slug, $ignoreId]) > 0;
    }

    public static function save(array $d, int $id = 0): int
    {
        $cols = ['name', 'slug', 'description', 'icon', 'color', 'meta_title', 'meta_description', 'sort_order', 'status'];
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
            q('UPDATE categories SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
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
        q('INSERT INTO categories (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')', $params);
        return (int) db()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        q('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
