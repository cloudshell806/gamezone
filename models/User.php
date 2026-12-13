<?php
/**
 * =====================================================================
 *  GAMEZONE - User model (registration, profile, wishlist, history)
 *  File: models/User.php
 * =====================================================================
 */

declare(strict_types=1);

class User
{
    public static function findById(int $id): ?array
    {
        return qRow(
            'SELECT id, username, email, avatar, bio, email_verified, status, last_login_at, created_at
               FROM users WHERE id = ?',
            [$id]
        );
    }

    public static function findByEmail(string $email): ?array
    {
        return qRow('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function findByUsername(string $username): ?array
    {
        return qRow('SELECT * FROM users WHERE username = ?', [$username]);
    }

    public static function findByOAuth(string $provider, string $id): ?array
    {
        return qRow(
            'SELECT * FROM users WHERE oauth_provider = ? AND oauth_id = ?',
            [$provider, $id]
        );
    }

    /* ---------------------- OAuth account handling -------------------- */

    /**
     * Create an account created via OAuth (no password — the provider is the
     * identity). username must already be unique (see uniqueUsername).
     */
    public static function createOAuth(string $provider, string $oauthId, string $username, string $email, ?string $bio = null): int
    {
        q(
            'INSERT INTO users (username, email, password_hash, email_verified, oauth_provider, oauth_id, status, bio)
             VALUES (?, ?, NULL, 1, ?, ?, 1, ?)',
            [$username, $email, $provider, $oauthId, $bio]
        );
        return (int) db()->lastInsertId();
    }

    /**
     * Link an EXISTING account (matched by email) to a provider identity.
     * Never changes email/username — the provider proves ownership only.
     */
    public static function linkOAuth(int $userId, string $provider, string $oauthId): void
    {
        q(
            'UPDATE users SET oauth_provider = ?, oauth_id = ?, email_verified = 1, updated_at = NOW()
              WHERE id = ?',
            [$provider, $oauthId, $userId]
        );
    }

    /**
     * Generate a username that does not collide with an existing account.
     * Falls back to appending a random suffix after the first attempts.
     */
    public static function uniqueUsername(string $base): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9_]/', '', strtolower($base)) ?? '');
        $base = substr(trim($base, '_'), 0, 40);
        if (strlen($base) < 3) {
            $base = 'user';
        }
        $candidate = $base;
        for ($i = 0; $i < 20; $i++) {
            if (!self::findByUsername($candidate)) {
                return $candidate;
            }
            $candidate = $base . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
        }
        return $base . '_' . bin2hex(random_bytes(4));
    }

    public static function create(string $username, string $email, string $password): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT, HASH_OPTIONS);
        $token = bin2hex(random_bytes(24));

        q(
            'INSERT INTO users (username, email, password_hash, verify_token, email_verified, status)
             VALUES (?, ?, ?, ?, 0, 1)',
            [$username, $email, $hash, $token]
        );
        return (int) db()->lastInsertId();
    }

    public static function markVerified(int $id): void
    {
        q('UPDATE users SET email_verified = 1, verify_token = NULL WHERE id = ?', [$id]);
    }

    public static function setResetToken(string $email, string $token, string $expires): bool
    {
        $r = q('UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?', [$token, $expires, $email]);
        return $r->rowCount() > 0;
    }

    public static function findByResetToken(string $token): ?array
    {
        return qRow(
            'SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()',
            [$token]
        );
    }

    public static function resetPassword(int $userId, string $password): void
    {
        $hash = password_hash($password, PASSWORD_DEFAULT, HASH_OPTIONS);
        q(
            'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL,
                    updated_at = NOW() WHERE id = ?',
            [$hash, $userId]
        );
    }

    public static function touchLogin(int $id): void
    {
        q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public static function updateProfile(int $id, string $bio, ?string $avatar): void
    {
        if ($avatar !== null) {
            q('UPDATE users SET bio = ?, avatar = ?, updated_at = NOW() WHERE id = ?', [$bio, $avatar, $id]);
        } else {
            q('UPDATE users SET bio = ?, updated_at = NOW() WHERE id = ?', [$bio, $id]);
        }
    }

    /* --------------------------- Wishlist --------------------------- */

    public static function inWishlist(int $userId, int $gameId): bool
    {
        return (int) qVal(
            'SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND game_id = ?',
            [$userId, $gameId]
        ) > 0;
    }

    public static function toggleWishlist(int $userId, int $gameId): bool
    {
        if (self::inWishlist($userId, $gameId)) {
            q('DELETE FROM wishlist WHERE user_id = ? AND game_id = ?', [$userId, $gameId]);
            return false;
        }
        q('INSERT IGNORE INTO wishlist (user_id, game_id) VALUES (?, ?)', [$userId, $gameId]);
        return true;
    }

    public static function wishlistGames(int $userId): array
    {
        return qAll(
            'SELECT g.id, g.title, g.slug, g.summary, g.banner, g.logo, g.platforms,
                    g.avg_rating, g.downloads, g.file_size, w.created_at AS saved_at
               FROM wishlist w JOIN games g ON g.id = w.game_id
              WHERE w.user_id = ? AND g.status = "published"
              ORDER BY w.created_at DESC',
            [$userId]
        );
    }

    /* ------------------------ Download history ---------------------- */

    public static function logDownload(int $userId, int $gameId, ?int $linkId): void
    {
        q(
            'INSERT INTO download_history (user_id, game_id, link_id, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?)',
            [
                $userId,
                $gameId,
                $linkId,
                substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]
        );
    }

    public static function downloadHistory(int $userId): array
    {
        return qAll(
            'SELECT d.created_at, g.title, g.slug, g.banner, g.platforms, l.label, l.url
               FROM download_history d
               JOIN games g ON g.id = d.game_id
               LEFT JOIN download_links l ON l.id = d.link_id
              WHERE d.user_id = ?
              ORDER BY d.created_at DESC LIMIT 50',
            [$userId]
        );
    }

    /* ---------------------- Profile aggregates ---------------------- */

    public static function stats(int $userId): array
    {
        return [
            'wishlist' => (int) qVal('SELECT COUNT(*) FROM wishlist WHERE user_id = ?', [$userId]),
            'downloads' => (int) qVal('SELECT COUNT(*) FROM download_history WHERE user_id = ?', [$userId]),
            'reviews'  => (int) qVal('SELECT COUNT(*) FROM reviews WHERE user_id = ?', [$userId]),
        ];
    }

    /* --------------------- Admin: user management ------------------- */

    public static function adminList(int $page = 1, int $perPage = 15, string $qSearch = ''): array
    {
        $where  = '1=1';
        $params = [];
        if ($qSearch !== '') {
            $where   .= ' AND (username LIKE ? OR email LIKE ?)';
            $like     = '%' . $qSearch . '%';
            $params[] = $like;
            $params[] = $like;
        }
        $total = (int) qVal("SELECT COUNT(*) FROM users WHERE {$where}", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $pages));
        $items = qAll(
            "SELECT id, username, email, email_verified, status, last_login_at, created_at
               FROM users WHERE {$where}
              ORDER BY created_at DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
            $params
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public static function setStatus(int $id, int $status): void
    {
        q('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function deleteUser(int $id): void
    {
        q('DELETE FROM users WHERE id = ?', [$id]);
    }
}
