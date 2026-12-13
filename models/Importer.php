<?php

/**
 * Importer — pulls game metadata from the TheGamesDB API (api.thegamesdb.net)
 * and creates fully-populated catalog records (no manual entry needed).
 *
 * Source (single, keyed):
 *   - TheGamesDB    : game metadata, boxart, screenshots, genres, developers,
 *                    publishers — key lives in Admin → Settings.
 *
 * Import creates the catalog record with description, genres, release date,
 * banner / logo / screenshots (downloaded locally) and the developer/publisher.
 * TheGamesDB has no official store/download URL — after import, add the
 * official link manually in the game editor.
 */
class Importer
{
    private const MAX_BYTES = 6 * 1024 * 1024;

    /** Genre name (TheGamesDB/Steam/FreeToGame) → our category slug. */
    private const GENRE_MAP = [
        'action'              => 'action-games',
        'fighting'            => 'action-games',
        'adventure'           => 'adventure-games',
        'platformer'          => 'adventure-games',
        'rpg'                 => 'adventure-games',
        'racing'              => 'racing-games',
        'shooter'             => 'shooting-games',
        'simulation'          => 'simulation-games',
        'sports'              => 'sports-games',
        'strategy'            => 'strategy-games',
        'horror'              => 'horror-games',
        'puzzle'              => 'puzzle-games',
        'casual'              => 'puzzle-games',
        'massively multiplayer' => 'multiplayer-games',
        'multiplayer'         => 'multiplayer-games',
        'mmorpg'              => 'multiplayer-games',
        'mmo'                 => 'multiplayer-games',
        'mmoarpg'             => 'multiplayer-games',
        'moba'                => 'multiplayer-games',
        'battle-royale'       => 'shooting-games',
        'fps'                 => 'shooting-games',
        'arpg'                => 'adventure-games',
        'dungeon crawler'     => 'adventure-games',
        'survival'            => 'adventure-games',
        'sandbox'             => 'open-world-games',
        'open world'          => 'open-world-games',
        'open-world'          => 'open-world-games',
        'card'                => 'strategy-games',
        'turn-based'          => 'strategy-games',
        'social'              => 'simulation-games',
    ];

    /* ==================================================================
     * TheGamesDB API
     * ================================================================ */

    /** @return array<int, array{id:int, name:string, image:?string, sub:string}> */
    public static function tgdbSearch(string $q): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return [];
        }

        $params = http_build_query([
            'name'   => $q,
            'fields' => 'overview,genres,release_date',
            'include' => 'boxart,platform',
        ]);
        $data = tgdb_request('v1.1/Games/ByGameName?' . $params, 'TheGamesDB search');

        $boxart  = $data['include']['boxart']['data'] ?? [];
        $plat    = $data['include']['platform']['data'] ?? [];
        $out     = [];

        foreach (array_slice($data['data']['games'] ?? [], 0, 10) as $g) {
            $id    = (int) ($g['id'] ?? 0);
            $title = trim((string) ($g['game_title'] ?? ''));
            if ($id <= 0 || $title === '') {
                continue;
            }
            $image = null;
            foreach ($boxart[(string) $id] ?? [] as $img) {
                if (($img['side'] ?? '') === 'front' && !empty($img['filename'])) {
                    $base  = (string) ($data['include']['boxart']['base_url']['small'] ?? '');
                    $image = $base . $img['filename'];
                    break;
                }
            }
            $plats = self::platformNames($g, $plat);
            $genres = self::genreNames($g['genres'] ?? []);
            $sub    = implode(' · ', array_filter([
                $plats ?: '',
                implode(', ', $genres),
            ]));
            $out[] = [
                'id'    => $id,
                'name'  => $title,
                'image' => $image,
                'sub'   => $sub,
            ];
            if (count($out) >= 12) {
                break;
            }
        }
        return $out;
    }

    /** Fetch one TheGamesDB game and normalize to the import payload. */
    public static function tgdbDetails(int $tgdbId): array
    {
        $params = http_build_query([
            'id'     => $tgdbId,
            'fields' => 'overview,genres,developers,publishers,rating,players,last_updated',
            'include' => 'boxart,platform',
        ]);
        $data = tgdb_request('v1/Games/ByGameID?' . $params, 'TheGamesDB game detail');

        $game = $data['data']['games'][0] ?? null;
        if (!is_array($game) || (int) ($game['id'] ?? 0) !== $tgdbId) {
            throw new RuntimeException('TheGamesDB returned no data for that game id.');
        }

        $boxartData = $data['include']['boxart']['data'][(string) $tgdbId] ?? [];
        $boxes      = $boxartData ?: ($data['include']['boxart']['data'][$tgdbId] ?? []);
        $platform   = $data['include']['platform']['data'][(string) ($game['platform'] ?? 0)]
                   ?? ($data['include']['platform']['data'][$game['platform'] ?? 0] ?? null);

        $release  = self::parseDate((string) ($game['release_date'] ?? ''));
        $genres   = self::genreNames($game['genres'] ?? []);
        $devName  = self::nameForId('Developers', $game['developers'][0] ?? null);
        $pubName  = self::nameForId('Publishers', $game['publishers'][0] ?? null);
        $overview = trim((string) ($game['overview'] ?? ''));

        // Banner + logo from the boxart image(s)
        $banner  = null;
        $logo    = null;
        foreach ($boxes as $img) {
            if (!is_array($img) || ($img['side'] ?? '') !== 'front' || empty($img['filename'])) {
                continue;
            }
            $b = $data['include']['boxart']['base_url'] ?? [];
            $banner = (string) ($b['large'] ?? $b['original'] ?? '') . $img['filename'];
            $logo   = (string) ($b['medium'] ?? $b['small'] ?? $b['thumb'] ?? '') . $img['filename'];
            break;
        }

        // Screenshots from the dedicated images endpoint
        $screens = self::tgdbScreenshots($tgdbId);

        // Platform: map via included platform info, else default PC
        $platforms = tgdb_platform_for($game, $data['include']['platform'] ?? []);

        $summary = mb_substr($overview, 0, 200);

        return [
            'title'           => (string) ($game['game_title'] ?? ''),
            'summary'         => $summary,
            'description'     => self::buildDescription($game, $overview, $genres, $devName, $pubName, $release),
            'developer'       => $devName,
            'publisher'       => $pubName,
            'release_date'    => $release,
            'platforms'       => $platforms,
            'languages'       => 'English',
            'sys_req_min'     => null,
            'sys_req_rec'     => null,
            'genres'          => $genres,
            'store_url'       => '', // TheGamesDB exposes no official URL — add one manually
            'banner_url'      => $banner,
            'logo_url'        => $logo ?: $banner,
            'screenshot_urls' => $screens,
            'source'          => 'thegamesdb',
            'source_id'       => $tgdbId,
        ];
    }

    /** Screenshot URLs for a game (up to 5, small/medium sizes). */
    private static function tgdbScreenshots(int $id): array
    {
        try {
            $params = http_build_query([
                'games_id'      => $id,
                'filter[type]'  => 'screenshot',
                'page'          => 1,
            ]);
            $data = tgdb_request('v1/Games/Images?' . $params, 'TheGamesDB screenshots');
        } catch (Throwable $e) {
            error_log('[Importer] screenshots unavailable for' . $id . ': ' . $e->getMessage());
            return [];
        }
        $imgs = $data['data']['images'][(string) $id]
             ?? $data['data']['images'][$id]
             ?? [];
        $out  = [];
        $b    = $data['data']['base_url'] ?? [];
        foreach ($imgs as $img) {
            if (!is_array($img) || empty($img['filename'])) {
                continue;
            }
            $out[] = (string) ($b['medium'] ?? $b['small'] ?? $b['original'] ?? '') . $img['filename'];
            if (count($out) >= 5) {
                break;
            }
        }
        return $out;
    }

    /** Resolve a TheGamesDB developer/publisher id → name (first match). */
    private static function nameForId(string $kind, $id): ?string
    {
        $id = (int) ($id ?? 0);
        if ($id <= 0) {
            return null;
        }
        $endpoint = [
            'Developers' => 'v1/Developers/ByDeveloperID',
            'Publishers' => 'v1/Publishers/ByPublisherID',
        ][$kind] ?? null;
        if ($endpoint === null) {
            return null;
        }
        try {
            $data = tgdb_request($endpoint . '?id=' . $id, ucfirst($kind) . ' lookup');
        } catch (Throwable $e) {
            error_log('[Importer] ' . $kind . ' #' . $id . ' lookup failed: ' . $e->getMessage());
            return null;
        }
        $items = $data['data'][strtolower($kind)] ?? [];
        foreach ($items as $item) {
            if (is_array($item) && !empty($item['name'])) {
                return (string) $item['name'];
            }
        }
        return null;
    }

    /** Genre names for a game's genre id list. */
    private static function genreNames(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $genres = tgdb_genres();
        $names  = [];
        foreach ($ids as $id) {
            $n = $genres[(int) $id] ?? null;
            if ($n) {
                $names[] = $n;
            }
        }
        return array_values(array_unique($names));
    }

    /** Platform names included with the game (for the search subtitle). */
    private static function platformNames(array $game, array $platformData): string
    {
        $platformId = (int) ($game['platform'] ?? 0);
        $p = $platformData[(string) $platformId] ?? ($platformData[$platformId] ?? null);
        if (is_array($p) && !empty($p['name'])) {
            return (string) $p['name'];
        }
        return '';
    }

    private static function buildDescription(array $game, string $overview, array $genres, ?string $dev, ?string $pub, ?string $release): string
    {
        $esc = fn(string $s): string => e($s);
        $html = '';
        if ($overview !== '') {
            $html .= '<p>' . $esc($overview) . '</p>';
        }
        $meta = implode('<br>', array_filter([
            $genres ? '<strong>Genre:</strong> ' . $esc(implode(', ', $genres)) : '',
            $dev ? '<strong>Developer:</strong> ' . $esc($dev) : '',
            $pub ? '<strong>Publisher:</strong> ' . $esc($pub) : '',
            $release ? '<strong>Release:</strong> ' . $esc(date('M j, Y', strtotime($release))) : '',
        ]));
        if ($meta !== '') {
            $html .= '<p>' . $meta . '</p>';
        }
        return trim($html);
    }

    /** @return array{ok:bool, id?:int, redirect?:string, error?:string} */
    public static function importTgdb(int $id): array
    {
        $p = self::tgdbDetails($id);
        return self::persist($p, 'published');
    }

    /* ==================================================================
     * Persist a normalized payload into the catalog
     * ================================================================ */

    /** @return array{ok:bool, id?:int, redirect?:string, error?:string} */
    private static function persist(array $p, string $status): array
    {
        $title = trim($p['title'] ?? '');
        if ($title === '') {
            return ['ok' => false, 'error' => 'Payload has no title.'];
        }
        if (mb_strlen($p['summary'] ?? '') < 20) {
            return ['ok' => false, 'error' => 'Source summary too short (min20 chars) — add manually.'];
        }
        if (mb_strlen($p['description'] ?? '') < 50) {
            return ['ok' => false, 'error' => 'Source description too short (min50 chars) — add manually.'];
        }
        if (self::existsInCatalog($title)) {
            return ['ok' => false, 'error' => '"' . $title . '" is already in the catalog.'];
        }

        $slug = slugify($title);
        if (Game::existsSlug($slug, 0)) {
            $slug .= '-' . substr(md5((string) microtime(true)), 0, 4);
        }

        // Images: download to local assets (keeps site offline-safe, no hotlinking)
        $madeFiles = [];   // track for cleanup if the DB write fails
        $banner = self::grabImage($p['banner_url'] ?? null, $slug . '-banner');
        if ($banner) { $madeFiles[] = $banner; }
        $logo   = self::grabImage($p['logo_url'] ?? null, $slug . '-logo');
        if ($logo) { $madeFiles[] = $logo; }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $gameId = Game::save([
                'title'               => mb_substr($title, 0, 150),
                'slug'                => $slug,
                'summary'             => trim($p['summary']),
                'description'         => $p['description'],
                'logo'                => $logo,
                'banner'              => $banner,
                'developer'           => $p['developer'] ?? null,
                'publisher'           => $p['publisher'] ?? null,
                'release_date'        => $p['release_date'] ?? null,
                'platforms'           => in_array($p['platforms'] ?? '', ['pc', 'android', 'browser'], true)
                                            ? $p['platforms'] : 'pc',
                'version'             => null,
                'file_size'           => null,
                'languages'           => $p['languages'] ?? null,
                'sys_req_min'         => $p['sys_req_min'] ?? null,
                'sys_req_rec'         => $p['sys_req_rec'] ?? null,
                'install_instructions'=> null,
                'is_featured'         => 0,
                'is_trending'         => 0,
                'status'              => $status,
                'meta_title'          => mb_substr($title . ' Free Download | GameZone', 0, 191),
                'meta_description'    => mb_substr(
                    strip_tags($p['summary']) . ' — download ' . $title . ' free from the official source.',
                    0, 290
                ),
            ], 0);

            // Categories (best-effort genre mapping)
            Game::syncCategories($gameId, self::mapCategories($p['genres'] ?? []));

            // Official download link when a URL exists (TheGamesDB has none —
            // admins add it manually in the game editor)
            $storeUrl = (string) ($p['store_url'] ?? '');
            if (is_safe_url($storeUrl)) {
                Game::syncLinks($gameId, [[
                    'label'       => 'Official Store Page',
                    'url'         => $storeUrl,
                    'source_type' => 'developer',
                    'file_type'   => null,
                    'file_size'   => null,
                ]]);
            }

            // Screenshots (download locally, up to 5)
            $order = 10;
            foreach (array_slice($p['screenshot_urls'] ?? [], 0, 5) as $i => $shot) {
                $path = self::grabImage($shot, $slug . '-shot' . ($i + 1));
                if ($path) {
                    $madeFiles[] = $path;
                    q(
                        'INSERT INTO game_screenshots (game_id, type, url, alt_text, sort_order)
                         VALUES (?, "image", ?, ?, ?)',
                        [$gameId, $path, $title . ' screenshot', $order++]
                    );
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // remove any images downloaded for the failed record
            foreach ($madeFiles as $rel) {
                $abs = GAMEZONE_ROOT . '/' . ltrim($rel, '/');
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            throw $e;
        }

        return [
            'ok'       => true,
            'id'       => $gameId,
            'redirect' => url('/admin/games/edit?id=' . $gameId),
        ];
    }

    private static function existsInCatalog(string $title): bool
    {
        $slug = slugify($title);
        return (bool) qVal(
            'SELECT id FROM games WHERE title = ? OR slug = ? LIMIT 1',
            [$title, $slug]
        );
    }

    /** @param string[] $genres @return int[] category ids */
    private static function mapCategories(array $genres): array
    {
        $ids = [];
        foreach ($genres as $g) {
            $key = strtolower(trim($g));
            if (isset(self::GENRE_MAP[$key])) {
                $row = qRow(
                    'SELECT id FROM categories WHERE slug = ? AND status = 1',
                    [self::GENRE_MAP[$key]]
                );
                if ($row) {
                    $ids[] = (int) $row['id'];
                }
            }
        }
        return array_values(array_unique($ids));
    }

    /** Download a remote image into assets/images/import/ (mime-verified). */
    private static function grabImage(?string $url, string $name): ?string
    {
        if ($url === null || $url === '' || !is_safe_url($url)) {
            return null;
        }
        $ctx = stream_context_create([
            'http' => ['timeout' => 18, 'header' => "User-Agent: GameZone/1.0 (game catalog importer)\r\n"],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $bin = @file_get_contents($url, false, $ctx);
        if ($bin === false || $bin === '' || strlen($bin) > self::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($bin);
        if ($info === false) {
            return null;
        }
        $ext = match ($info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_GIF  => 'gif',
            IMAGETYPE_WEBP => 'webp',
            default        => null,
        };
        if ($ext === null) {
            return null;
        }

        $dir = GAMEZONE_ROOT . '/assets/images/import';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $safe = preg_replace('/[^a-z0-9\-]/', '', strtolower($name)) ?: 'import';
        $file = substr($safe, 0, 60) . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (@file_put_contents($dir . '/' . $file, $bin) === false) {
            return null;
        }
        return 'assets/images/import/' . $file;
    }

    /** Parse "12 Mar,2020" / "2020-03-12" / "March12,2020" → Y-m-d|null. */
    private static function parseDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '' || strtolower($raw) === 'coming soon') {
            return null;
        }
        $ts = strtotime($raw);
        if ($ts === false) {
            return null;
        }
        return date('Y-m-d', $ts);
    }
}
