<?php
/**
 * =====================================================================
 *  GAMEZONE - Admin model (control panel accounts + dashboard stats)
 *  File: models/Admin.php
 * =====================================================================
 */

declare(strict_types=1);

class Admin
{
    public static function findByUsername(string $username): ?array
    {
        return qRow('SELECT * FROM admins WHERE username = ? AND status = 1', [$username]);
    }

    public static function findById(int $id): ?array
    {
        return qRow(
            'SELECT id, username, email, full_name, role, status, last_login_at, created_at
               FROM admins WHERE id = ?',
            [$id]
        );
    }

    public static function touchLogin(int $id, string $ip): void
    {
        q('UPDATE admins SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?', [
            substr($ip, 0, 45),
            $id,
        ]);
    }

    public static function all(): array
    {
        return qAll(
            'SELECT id, username, email, full_name, role, status, last_login_at, created_at
               FROM admins ORDER BY id'
        );
    }

    public static function save(array $d, int $id = 0): int
    {
        $cols = ['username', 'email', 'full_name', 'role', 'status'];
        $withPassword = !empty($d['password_hash']);

        if ($id > 0) {
            $set = [];
            $params = [];
            foreach ($cols as $c) {
                if (array_key_exists($c, $d)) {
                    $set[]    = "{$c} = ?";
                    $params[] = $d[$c];
                }
            }
            if ($withPassword) {
                $set[]    = 'password_hash = ?';
                $params[] = $d['password_hash'];
            }
            $params[] = $id;
            q('UPDATE admins SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
            return $id;
        }

        $all = array_intersect_key($d, array_flip($cols));
        if ($withPassword) {
            $all['password_hash'] = $d['password_hash'];
        }
        $ph = implode(', ', array_fill(0, count($all), '?'));
        q('INSERT INTO admins (' . implode(', ', array_keys($all)) . ') VALUES (' . $ph . ')', array_values($all));
        return (int) db()->lastInsertId();
    }

    public static function delete(int $id, int $actingAdminId): void
    {
        if ($id === $actingAdminId) {
            return; // never delete yourself
        }
        q('DELETE FROM admins WHERE id = ?', [$id]);
    }

    /** Aggregated dashboard statistics. */
    public static function dashboardStats(): array
    {
        return [
            'games'       => (int) qVal('SELECT COUNT(*) FROM games'),
            'published'   => (int) qVal('SELECT COUNT(*) FROM games WHERE status = "published"'),
            'downloads'   => (int) qVal('SELECT COALESCE(SUM(downloads), 0) FROM games'),
            'views'       => (int) qVal('SELECT COALESCE(SUM(views), 0) FROM games'),
            'users'       => (int) qVal('SELECT COUNT(*) FROM users'),
            'reviews'     => (int) qVal('SELECT COUNT(*) FROM reviews'),
            'pending_rev' => (int) qVal('SELECT COUNT(*) FROM reviews WHERE status = "pending"'),
            'messages'    => ContactMessage::unreadCount(),
            'subscribers' => Newsletter::countActive(),
            'blog'        => (int) qVal('SELECT COUNT(*) FROM blog_posts'),
            'categories'  => (int) qVal('SELECT COUNT(*) FROM categories'),
            'links'       => (int) qVal('SELECT COUNT(*) FROM download_links'),
        ];
    }

    /** Downloads over the last 14 days (for the dashboard chart). */
    public static function downloadsChart(int $days = 14): array
    {
        $rows = qAll(
            'SELECT DATE(created_at) AS d, COUNT(*) AS n
               FROM download_history
              WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
              GROUP BY d ORDER BY d',
            [$days]
        );
        $map = array_column($rows, 'n', 'd');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $out[] = ['date' => $day, 'count' => (int) ($map[$day] ?? 0)];
        }
        return $out;
    }

    /** Top games by downloads for the dashboard. */
    public static function topGames(int $limit = 5): array
    {
        return qAll(
            'SELECT title, slug, downloads, views, avg_rating
               FROM games ORDER BY downloads DESC LIMIT ' . (int) $limit
        );
    }
}
