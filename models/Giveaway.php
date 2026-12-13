<?php

/**
 * Giveaway model — limited-time FREE game giveaways (Epic/Steam/GOG/...)
 * plus the user claim ("My Free Library") gamification.
 */
class Giveaway
{
    // ─── Public queries ─────────────────────────────────────────────

    /** Giveaways that are live right now (and starting now), soonest to end first. */
    public static function active(?int $limit = null): array
    {
        $sql = "SELECT * FROM giveaways
                WHERE status = 1
                  AND (start_date IS NULL OR start_date <= NOW())
                  AND (end_date IS NULL OR end_date > NOW())
                ORDER BY (end_date IS NULL), end_date ASC, id DESC";
        if ($limit !== null) {
            $sql .= " LIMIT " . (int) $limit;
        }
        return qAll($sql);
    }

    /** Recently ended / hidden giveaways (archive view). */
    public static function expired(int $limit = 12): array
    {
        return qAll(
            "SELECT * FROM giveaways
             WHERE status = 1
               AND (end_date IS NOT NULL AND end_date <= NOW())
             ORDER BY end_date DESC LIMIT " . (int) $limit
        );
    }

    public static function find(int $id): ?array
    {
        return qRow("SELECT * FROM giveaways WHERE id = ?", [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return qRow("SELECT * FROM giveaways WHERE slug = ?", [$slug]);
    }

    /** Live giveaway attached to a catalog game (game page badge). */
    public static function forGame(string $gameSlug): ?array
    {
        return qRow(
            "SELECT * FROM giveaways
             WHERE game_slug = ? AND status = 1
               AND (start_date IS NULL OR start_date <= NOW())
               AND (end_date IS NULL OR end_date > NOW())
             ORDER BY end_date ASC LIMIT 1",
            [$gameSlug]
        );
    }

    // ─── Gamification ───────────────────────────────────────────────

    /** Has the user already claimed this giveaway? */
    public static function claimedBy(int $giveawayId, int $userId): bool
    {
        return qVal(
            "SELECT COUNT(*) FROM giveaway_claims WHERE giveaway_id = ? AND user_id = ?",
            [$giveawayId, $userId]
        ) > 0;
    }

    /** Claim a giveaway for the user (idempotent). Returns ['ok'=>bool,'claimed'=>int]. */
    public static function claim(int $giveawayId, int $userId): array
    {
        $g = self::find($giveawayId);
        if (!$g) {
            return ['ok' => false, 'message' => 'Giveaway not found'];
        }
        if (!self::claimedBy($giveawayId, $userId)) {
            q("INSERT INTO giveaway_claims (giveaway_id, user_id, claimed_at) VALUES (?, ?, NOW())",
                [$giveawayId, $userId]);
        }
        $count = self::claimCount($giveawayId);
        return ['ok' => true, 'claimed' => 1, 'count' => $count];
    }

    public static function claimCount(int $giveawayId): int
    {
        return (int) qVal(
            "SELECT COUNT(*) FROM giveaway_claims WHERE giveaway_id = ?",
            [$giveawayId]
        );
    }

    /** The user's free library (claimed giveaways, newest claim first). */
    public static function libraryFor(int $userId): array
    {
        return qAll(
            "SELECT g.title, g.store, g.image_url, g.claim_url, g.end_date, c.claimed_at
             FROM giveaway_claims c
             JOIN giveaways g ON g.id = c.giveaway_id
             WHERE c.user_id = ?
             ORDER BY c.claimed_at DESC",
            [$userId]
        );
    }

    public static function libraryCount(int $userId): int
    {
        return (int) qVal(
            "SELECT COUNT(*) FROM giveaway_claims WHERE user_id = ?",
            [$userId]
        );
    }

    /** Top claimers for the Freebie Champions leaderboard. */
    public static function topClaimers(int $limit = 5): array
    {
        return qAll(
            "SELECT u.username, COUNT(*) AS claims, MAX(c.claimed_at) AS last_claim
             FROM giveaway_claims c
             JOIN users u ON u.id = c.user_id
             GROUP BY u.id, u.username
             ORDER BY claims DESC, last_claim DESC
             LIMIT " . (int) $limit
        );
    }

    /** Total live giveaway count (dashboard / homepage). */
    public static function activeCount(): int
    {
        return (int) qVal(
            "SELECT COUNT(*) FROM giveaways
             WHERE status = 1
               AND (start_date IS NULL OR start_date <= NOW())
               AND (end_date IS NULL OR end_date > NOW())"
        );
    }

    // ─── Admin CRUD ─────────────────────────────────────────────────

    public static function all(): array
    {
        return qAll(
            "SELECT g.*, (SELECT COUNT(*) FROM giveaway_claims c WHERE c.giveaway_id = g.id) AS claims
             FROM giveaways g
             ORDER BY g.status DESC, (g.end_date IS NULL), g.end_date DESC"
        );
    }

    /** @param array<string,mixed> $d */
    public static function create(array $d): int
    {
        q(
            "INSERT INTO giveaways (title, slug, game_name, description, image_url, claim_url,
                store, regular_price, start_date, end_date, game_slug, source, external_id,
                status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [
                $d['title'], self::slugify($d['title']), $d['game_name'],
                $d['description'] ?? null, $d['image_url'] ?? null, $d['claim_url'],
                $d['store'] ?? 'Other', $d['regular_price'] ?? null,
                $d['start_date'] ?? null, $d['end_date'] ?? null,
                $d['game_slug'] ?? null, $d['source'] ?? 'manual', $d['external_id'] ?? null,
                (int) ($d['status'] ?? 1),
            ]
        );
        return (int) db()->lastInsertId();
    }

    /** @param array<string,mixed> $d */
    public static function update(int $id, array $d): void
    {
        $slug = self::slugify($d['title']);
        // keep slug unique if title collides with another giveaway
        $dup = qVal(
            "SELECT id FROM giveaways WHERE slug = ? AND id <> ?",
            [$slug, $id]
        );
        if ($dup) {
            $slug .= '-' . $id;
        }
        q(
            "UPDATE giveaways
                SET title = ?, slug = ?, game_name = ?, description = ?, image_url = ?,
                    claim_url = ?, store = ?, regular_price = ?, start_date = ?, end_date = ?,
                    game_slug = ?, status = ?
              WHERE id = ?",
            [
                $d['title'], $slug, $d['game_name'],
                $d['description'] ?? null, $d['image_url'] ?? null, $d['claim_url'],
                $d['store'] ?? 'Other', $d['regular_price'] ?? null,
                $d['start_date'] ?: null, $d['end_date'] ?: null,
                $d['game_slug'] ?: null, (int) ($d['status'] ?? 1), $id,
            ]
        );
    }

    public static function delete(int $id): void
    {
        q("DELETE FROM giveaways WHERE id = ?", [$id]);
    }

    /** Toggle active status. */
    public static function toggle(int $id): void
    {
        q("UPDATE giveaways SET status = 1 - status WHERE id = ?", [$id]);
    }

    // ─── Helpers ────────────────────────────────────────────────────

    public static function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim((string) $text, '-');
        return $text !== '' ? substr($text, 0, 180) : 'giveaway-' . time();
    }
}
