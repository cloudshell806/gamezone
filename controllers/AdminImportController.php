<?php

/**
 * AdminImportController — TheGamesDB-driven game import.
 *
 *   GET  /admin/games/import           import UI
 *   GET  /admin/games/import-search    JSON search
 *   POST /admin/games/import-run       fetch details + create the game
 */
class AdminImportController
{
    public static function page(): void
    {
        render_admin('admin/games/import', [
            'seo' => ['title' => 'Import Games', 'noindex' => true],
        ]);
    }

    /** GET /admin/games/import-search?q=… → JSON */
    public static function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));

        if (mb_strlen($q) < 2) {
            json_out(['ok' => false, 'error' => 'Type at least 2 characters to search.'], 422);
        }

        try {
            $items = Importer::tgdbSearch($q);
            json_out(['ok' => true, 'items' => $items, 'source' => 'tgdb']);
        } catch (Throwable $e) {
            error_log('[Import] search failed: ' . $e->getMessage());
            json_out(['ok' => false, 'error' => $e->getMessage()], 502);
        }
    }

    /** POST /admin/games/import-run (remote_id, _csrf) → JSON */
    public static function run(): void
    {
        csrf_verify_api();

        $rid = (int) ($_POST['remote_id'] ?? 0);
        if ($rid <= 0) {
            json_out(['ok' => false, 'error' => 'Missing or invalid game id.'], 422);
        }

        try {
            $result = Importer::importTgdb($rid);
        } catch (Throwable $e) {
            error_log('[Import] run failed: ' . $e->getMessage());
            json_out(['ok' => false, 'error' => $e->getMessage()], 502);
            return;
        }

        json_out($result, $result['ok'] ? 200 : 422);
    }
}
