<?php
/**
 * =====================================================================
 *  GAMEZONE - Settings + Advertisement models
 *  File: models/Setting.php  (SiteSetting, Advertisement)
 * =====================================================================
 */

declare(strict_types=1);

class SiteSetting
{
    public static function all(): array
    {
        $out = [];
        foreach (qAll('SELECT setting_key, setting_value FROM settings') as $r) {
            $out[$r['setting_key']] = $r['setting_value'];
        }
        return $out;
    }

    public static function get(string $key, string $default = ''): string
    {
        return (string) qVal('SELECT setting_value FROM settings WHERE setting_key = ?', [$key], $default);
    }

    public static function set(string $key, string $value): void
    {
        q(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            [$key, $value]
        );
    }

    /** Save an array of key => value pairs. */
    public static function saveMany(array $pairs): void
    {
        foreach ($pairs as $k => $v) {
            self::set((string) $k, (string) $v);
        }
    }
}

class Advertisement
{
    public static function activeForSlot(string $slot): ?array
    {
        return qRow(
            'SELECT * FROM advertisements
              WHERE slot = ? AND status = 1
                AND (start_date IS NULL OR start_date <= CURDATE())
                AND (end_date IS NULL OR end_date >= CURDATE())
              ORDER BY impressions ASC LIMIT 1',
            [$slot]
        );
    }

    public static function trackImpression(int $id): void
    {
        q('UPDATE advertisements SET impressions = impressions + 1 WHERE id = ?', [$id]);
    }

    public static function trackClick(int $id): void
    {
        q('UPDATE advertisements SET clicks = clicks + 1 WHERE id = ?', [$id]);
    }

    public static function all(): array
    {
        return qAll('SELECT * FROM advertisements ORDER BY slot, id');
    }

    public static function save(array $d, int $id = 0): int
    {
        $cols = ['slot', 'title', 'image_url', 'target_url', 'html_code', 'start_date', 'end_date', 'status'];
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
            q('UPDATE advertisements SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
            return $id;
        }
        $ph = [];
        $params = [];
        foreach ($cols as $c) {
            if (array_key_exists($c, $d)) {
                $ph[]      = '?';
                $params[]  = $d[$c];
            }
        }
        q('INSERT INTO advertisements (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $ph) . ')', $params);
        return (int) db()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        q('DELETE FROM advertisements WHERE id = ?', [$id]);
    }

    public static function stats(): array
    {
        return qRow(
            'SELECT COALESCE(SUM(impressions),0) AS imp, COALESCE(SUM(clicks),0) AS clk
               FROM advertisements'
        ) ?? ['imp' => 0, 'clk' => 0];
    }
}
