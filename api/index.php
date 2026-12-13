<?php
/**
 * =====================================================================
 *  GAMEZONE - REST API entry point
 *  File: api/index.php
 *
 *  Endpoints (all JSON):
 *    GET  /api/search?q=valorant      Live search suggestions
 *    GET  /api/games?platform=pc&sort=downloads&page=1
 *    GET  /api/games/{slug}           Single game + links + categories
 *    GET  /api/categories             All active categories
 *    GET  /api/blog/latest            Latest articles
 *    GET  /api/stats                  Public site statistics
 *
 *  State-changing endpoints (POST /wishlist, /review, /newsletter/subscribe)
 *  are handled by the front controller with CSRF verification.
 * =====================================================================
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60');

$route = trim((string) ($_GET['route'] ?? ''), '/');
$parts = $route === '' ? [] : explode('/', $route);
$verb  = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    /* ------------------------------ search --------------------------- */
    if (($parts[0] ?? '') === 'search' || ($parts === [] && isset($_GET['q']))) {
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q === '') {
            json_out(['ok' => true, 'items' => []]);
        }
        json_out([
            'ok'    => true,
            'items' => array_map(fn($g) => [
                'title'     => $g['title'],
                'slug'      => $g['slug'],
                'logo'      => $g['logo'],
                'banner'    => $g['banner'],
                'platforms' => $g['platforms'],
            ], Game::suggest($q, 8)),
        ]);
    }

    /* ------------------------------ games ---------------------------- */
    if (($parts[0] ?? '') === 'games') {
        if (isset($parts[1]) && $parts[1] !== '') {
            $game = Game::getBySlug($parts[1]);
            if (!$game) {
                json_out(['ok' => false, 'error' => 'Game not found'], 404);
            }
            json_out([
                'ok'   => true,
                'game' => [
                    'title'        => $game['title'],
                    'slug'         => $game['slug'],
                    'summary'      => $game['summary'],
                    'description'  => $game['description'],
                    'logo'         => absolute_url($game['logo']),
                    'banner'       => absolute_url($game['banner']),
                    'developer'    => $game['developer'],
                    'publisher'    => $game['publisher'],
                    'release_date' => $game['release_date'],
                    'platforms'    => platform_labels($game['platforms']),
                    'version'      => $game['version'],
                    'file_size'    => $game['file_size'],
                    'languages'    => $game['languages'],
                    'rating'       => (float) $game['avg_rating'],
                    'rating_count' => (int) $game['rating_count'],
                    'downloads'    => (int) $game['downloads'],
                    'views'        => (int) $game['views'],
                    'url'          => absolute_url('/games/' . $game['slug']),
                    'categories'   => Game::categoriesOf((int) $game['id']),
                    'download_links' => array_map(
                        fn($l) => ['label' => $l['label'], 'url' => $l['url'], 'verified' => (bool) $l['is_verified']],
                        Game::linksOf((int) $game['id'])
                    ),
                    'screenshots'  => Game::screenshotsOf((int) $game['id']),
                ],
            ]);
        }

        $filters = [];
        if (!empty($_GET['platform'])) { $filters['platform'] = preg_replace('/[^a-z]/', '', $_GET['platform']); }
        if (!empty($_GET['category'])) { $filters['category'] = preg_replace('/[^a-z0-9\-]/', '', $_GET['category']); }
        if (!empty($_GET['q']))        { $filters['q'] = trim((string) $_GET['q']); }
        if (!empty($_GET['featured'])) { $filters['featured'] = true; }
        if (!empty($_GET['trending'])) { $filters['trending'] = true; }

        $sort = in_array($_GET['sort'] ?? '', ['latest', 'downloads', 'rating', 'views', 'release', 'title'], true)
            ? $_GET['sort'] : 'latest';
        $page  = max(1, (int) ($_GET['page'] ?? 1));
        $limit = min(48, max(1, (int) ($_GET['limit'] ?? 12)));

        $result = Game::list($filters, $page, $limit, $sort);
        json_out([
            'ok'    => true,
            'page'  => $result['page'],
            'pages' => $result['pages'],
            'total' => $result['total'],
            'items' => array_map(fn($g) => [
                'title'     => $g['title'],
                'slug'      => $g['slug'],
                'summary'   => $g['summary'],
                'banner'    => absolute_url($g['banner']),
                'logo'      => absolute_url($g['logo']),
                'platforms' => $g['platforms'],
                'rating'    => (float) $g['avg_rating'],
                'downloads' => (int) $g['downloads'],
                'file_size' => $g['file_size'],
                'url'       => absolute_url('/games/' . $g['slug']),
            ], $result['items']),
        ]);
    }

    /* --------------------------- categories -------------------------- */
    if (($parts[0] ?? '') === 'categories') {
        json_out([
            'ok'    => true,
            'items' => array_map(fn($c) => [
                'name'       => $c['name'],
                'slug'       => $c['slug'],
                'icon'       => $c['icon'],
                'color'      => $c['color'],
                'games'      => (int) ($c['game_count'] ?? 0),
                'url'        => absolute_url('/category/' . $c['slug']),
            ], Category::allActive(true)),
        ]);
    }

    /* ------------------------------ blog ----------------------------- */
    if (($parts[0] ?? '') === 'blog') {
        json_out([
            'ok'    => true,
            'items' => array_map(fn($b) => [
                'title'    => $b['title'],
                'slug'     => $b['slug'],
                'excerpt'  => $b['excerpt'],
                'author'   => $b['author_name'],
                'date'     => $b['published_at'],
                'views'    => (int) $b['views'],
                'url'      => absolute_url('/blog/' . $b['slug']),
            ], Blog::latest(10)),
        ]);
    }

    /* --------------------------- giveaways -------------------------- */
    if (($parts[0] ?? '') === 'giveaways') {
        $items = array_map(fn($g) => [
            'id'            => (int) $g['id'],
            'title'         => $g['title'],
            'game_name'     => $g['game_name'],
            'store'         => $g['store'],
            'regular_price' => $g['regular_price'],
            'image'         => absolute_url($g['image_url'] ?? null),
            'claim_url'     => $g['claim_url'],
            'end_date'      => $g['end_date'],
            'claims'        => Giveaway::claimCount((int) $g['id']),
            'url'           => absolute_url('/free-games'),
        ], Giveaway::active(20));
        json_out(['ok' => true, 'items' => $items, 'total' => count($items)]);
    }

    /* ------------------------------ stats ---------------------------- */
    if (($parts[0] ?? '') === 'stats') {
        json_out([
            'ok'   => true,
            'stats' => [
                'games'       => Game::countAll(),
                'categories'  => (int) qVal('SELECT COUNT(*) FROM categories WHERE status = 1'),
                'downloads'   => (int) qVal('SELECT COALESCE(SUM(downloads),0) FROM games'),
                'reviews'     => (int) qVal('SELECT COUNT(*) FROM reviews WHERE status = "approved"'),
                'blog_posts'  => (int) qVal('SELECT COUNT(*) FROM blog_posts WHERE status = "published"'),
                'subscribers' => Newsletter::countActive(),
            ],
        ]);
    }

    /* --------------------------- endpoints --------------------------- */
    if (($parts[0] ?? '') === '') {
        json_out([
            'ok'        => true,
            'service'   => 'GameZone API',
            'endpoints' => [
                'GET /api/search?q={term}',
                'GET /api/games?platform=pc&sort=downloads&page=1',
                'GET /api/games/{slug}',
                'GET /api/categories',
                'GET /api/blog',
                'GET /api/giveaways',
                'GET /api/stats',
                'POST /wishlist   (form: game_id, _csrf)',
                'POST /review     (form: game_id, rating, title, body, _csrf)',
                'POST /newsletter/subscribe (form: email, _csrf)',
            ],
        ]);
    }

    json_out(['ok' => false, 'error' => 'Unknown endpoint'], 404);
} catch (Throwable $ex) {
    error_log('API error: ' . $ex->getMessage());
    json_out(['ok' => false, 'error' => 'Server error'], 500);
}
