<?php

/**
 * GAMEZONE - TheGamesDB API client (api.thegamesdb.net)
 *
 * The single source of game metadata for the catalog importer.
 * Endpoint layout (Swagger spec: https://api.thegamesdb.net/spec.yaml):
 *   v1.1 games by name  -> search
 *   v1.1/v1 games by ID -> detail (fields: overview, genres, developers,
 *                         publishers, rating, players, platform, …)
 *   v1 images           -> screenshots / banner
 *   v1 genres           -> genre ids -> names (file-cached)
 *
 * API key lives in Admin → Settings (tgdb_api_key) — never hardcoded.
 */

/** The admin-configured TheGamesDB key (empty = not configured). */
function tgdb_key(): string
{
    return trim((string) getSettingCache('tgdb_api_key', ''));
}

/**
 * Generic GET against the TheGamesDB API.
 * @param string $path  URL path including query (e.g. 'v1.1/Games/ByGameName?name=x')
 * @throws RuntimeException with a user-friendly message on failure
 */
function tgdb_request(string $path, string $context = 'TheGamesDB request'): array
{
    $key = tgdb_key();
    if ($key === '') {
        throw new RuntimeException('TheGamesDB API key is not configured — add it in Admin → Settings (tgdb_api_key).');
    }
    $sep = str_contains($path, '?') ? '&' : '?';
    $url = 'https://api.thegamesdb.net/' . $path . $sep . 'apikey=' . rawurlencode($key);

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 18,
            'header'  => "User-Agent: GameZone/1.0 (catalog importer)\r\nAccept: application/json\r\n",
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false || $raw === '') {
        throw new RuntimeException($context . ' could not be reached — the API may be down or your host is blocked.');
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException($context . ' returned invalid JSON.');
    }
    $code = (int) ($data['code'] ?? 0);
    if ($code === 200) {
        return $data;
    }
    if ($code === 403) {
        throw new RuntimeException('TheGamesDB rejected the API key (403). Check Admin → Settings.');
    }
    if ($code === 406) {
        throw new RuntimeException('TheGamesDB rejected the request parameters (406).');
    }
    if ($code === 418) {
        // Missing/invalid apikey
        throw new RuntimeException('TheGamesDB rejected the API key. Check Admin → Settings (tgdb_api_key).');
    }
    if ($code === 429) {
        throw new RuntimeException('TheGamesDB rate limit hit — wait a minute and try again.');
    }
    throw new RuntimeException(
        (string) ($data['status'] ?? 'TheGamesDB returned an error') . ' (code ' . $code . ').'
    );
}

/**
 * TheGamesDB genre map (id -> name), file-cached for 24h.
 * @return array<int,string>
 */
function tgdb_genres(): array
{
    $cacheDir  = GAMEZONE_ROOT . '/storage/cache';
    $cacheFile = $cacheDir . '/tgdb-genres.json';
    if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < 86400) {
        $cached = json_decode((string) @file_get_contents($cacheFile), true);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }
    }

    $data = tgdb_request('v1/Genres', 'Genre list');
    $out  = [];
    foreach (($data['data']['genres'] ?? []) as $g) {
        $id   = (int) ($g['id'] ?? 0);
        $name = trim((string) ($g['name'] ?? ''));
        if ($id > 0 && $name !== '') {
            $out[$id] = $name;
        }
    }
    if ($out !== []) {
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents($cacheFile, (string) json_encode($out), LOCK_EX);
    }
    return $out;
}

/** Map a game's platform id + the game's include block to our platform values. */
function tgdb_platform_for(array $game, array $platformInclude): string
{
    $platformId = (int) ($game['platform'] ?? 0);
    $data  = is_array($platformInclude['data'] ?? null) ? $platformInclude['data'] : [];
    $byId  = $data[(string) $platformId] ?? ($data[$platformId] ?? null);
    $alias = '';
    if (is_array($byId)) {
        $alias = strtolower(trim((string) ($byId['alias'] ?? '')));
    }
    if ($alias === '') {
        // Fall back across every included platform
        foreach ($data as $p) {
            if (is_array($p) && !empty($p['alias'])) {
                $alias = strtolower(trim((string) $p['alias']));
                break;
            }
        }
    }
    if (str_contains($alias, 'browser') || str_contains($alias, 'web')) {
        return 'browser';
    }
    if (str_contains($alias, 'android') || str_contains($alias, 'ios') || str_contains($alias, 'mobile')) {
        return 'android';
    }
    return 'pc';
}
