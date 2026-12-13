<?php

/**
 * PriceAlert model — "notify me when this game goes free" requests.
 */
class PriceAlert
{
    /** Create an alert (guest email or logged-in user). */
    public static function create(string $gameTitle, ?string $email, ?int $userId = null): int
    {
        q(
            "INSERT INTO price_alerts (user_id, email, game_title, status, created_at)
             VALUES (?, ?, ?, 1, NOW())",
            [$userId, $email, $gameTitle]
        );
        return (int) db()->lastInsertId();
    }

    /** Validate + save. Returns error string or null on success. */
    public static function request(string $gameTitle, ?string $email, ?int $userId = null): ?string
    {
        $gameTitle = trim($gameTitle);
        if (mb_strlen($gameTitle) < 2 || mb_strlen($gameTitle) > 191) {
            return 'Please enter a game name (2–191 characters).';
        }
        if ($userId === null) {
            $email = trim((string) $email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return 'A valid email address is required.';
            }
            // light throttle: max3 pending alerts per email
            $pending = qVal(
                "SELECT COUNT(*) FROM price_alerts WHERE email = ? AND status = 1",
                [$email]
            );
            if ((int) $pending >= 3) {
                return 'You already have3 pending alerts. We will email you soon!';
            }
            $dup = qVal(
                "SELECT COUNT(*) FROM price_alerts
                 WHERE (email = ? OR user_id IS NULL) AND game_title = ? AND status = 1
                   AND created_at > (NOW() - INTERVAL24 HOUR)",
                [$email, $gameTitle]
            );
            if ((int) $dup > 0) {
                return 'You already asked for this game in the last24 hours.';
            }
        }
        self::create($gameTitle, $email, $userId);
        return null;
    }

    // ─── Admin ──────────────────────────────────────────────────────

    public static function all(int $limit = 300): array
    {
        return qAll(
            "SELECT a.*, u.username
             FROM price_alerts a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.status ASC, a.created_at DESC
             LIMIT " . (int) $limit
        );
    }

    public static function pendingCount(): int
    {
        return (int) qVal("SELECT COUNT(*) FROM price_alerts WHERE status = 1");
    }

    public static function markNotified(int $id): void
    {
        q("UPDATE price_alerts SET status = 2 WHERE id = ?", [$id]);
    }

    public static function delete(int $id): void
    {
        q("DELETE FROM price_alerts WHERE id = ?", [$id]);
    }

    /** CSV export for admin. */
    public static function exportCsv(): string
    {
        $rows = self::all(5000);
        $out  = fopen('php://temp', 'r+');
        fputcsv($out, ['ID', 'Game', 'Email', 'User', 'Status', 'Requested At'], ',', '"', '\\');
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['game_title'], $r['email'] ?? '', $r['username'] ?? '',
                $r['status'] == 1 ? 'pending' : 'notified', $r['created_at'],
            ], ',', '"', '\\');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return (string) $csv;
    }
}
