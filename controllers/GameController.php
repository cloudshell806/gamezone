<?php
/**
 * =====================================================================
 *  GAMEZONE - Games catalog / details / search / reviews / downloads
 *  File: controllers/GameController.php
 * =====================================================================
 */

declare(strict_types=1);

class GameController
{
    /** GET /games  (filters: platform, category, q, sort, page) */
    public static function index(): void
    {
        $platform = preg_replace('/[^a-z]/', '', $_GET['platform'] ?? '') ?: '';
        $category = preg_replace('/[^a-z0-9\-]/', '', $_GET['category'] ?? '') ?: '';
        $q        = trim((string) ($_GET['q'] ?? ''));
        $sort     = in_array($_GET['sort'] ?? '', ['latest', 'downloads', 'rating', 'views', 'release', 'title'], true)
            ? $_GET['sort'] : 'latest';
        $page     = max(1, (int) ($_GET['page'] ?? 1));

        $filters = [];
        if ($platform !== '') { $filters['platform'] = $platform; }
        if ($category !== '') { $filters['category'] = $category; }
        if ($q !== '')        { $filters['q'] = $q; }

        $perPage  = (int) (getSettingCache('games_per_page') ?: 12);
        $result   = Game::list($filters, $page, $perPage, $sort);

        $catName = '';
        if ($category !== '' && ($c = Category::getBySlug($category))) {
            $catName = $c['name'];
        }

        $heading = $catName !== '' ? $catName : ($q !== '' ? 'Search: ' . $q : 'All Games');
        $desc    = $catName !== ''
            ? 'Download free ' . $catName . ' for PC, Android and browser. Verified official links, ratings and reviews on GameZone.'
            : 'Browse the full GameZone catalog of legally free PC, Android, browser and open source games. Sort by popularity, rating or release date.';

        $query = array_filter([
            'platform' => $platform,
            'category' => $category,
            'q'        => $q,
            'sort'     => $sort !== 'latest' ? $sort : '',
        ]);

        render('games/list', [
            'seo' => [
                'title'       => $heading . ' - Free Game Downloads | ' . SITE_NAME,
                'description' => $desc,
                'path'        => '/games',
                'keywords'    => $catName !== '' ? $catName . ', free games, download' : 'free games, pc games, android games',
            ],
            'result'    => $result,
            'heading'   => $heading,
            'platform'  => $platform,
            'category'  => $category,
            'q'         => $q,
            'sort'      => $sort,
            'categories'=> Category::allActive(true),
            'query'     => $query,
        ]);
    }

    /** GET /games/{slug} - SEO-friendly game detail page. */
    public static function details(string $slug): void
    {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?: '';
        $game = $slug !== '' ? Game::getBySlug($slug) : null;

        if (!$game) {
            http_response_code(404);
            render('errors/404', [
                'seo' => [
                    'title'       => 'Game Not Found - ' . SITE_NAME,
                    'description' => 'This game page does not exist.',
                    'noindex'     => true,
                ],
            ]);
            return;
        }

        Game::incrementView((int) $game['id']);

        $categories  = Game::categoriesOf((int) $game['id']);
        $screenshots = Game::screenshotsOf((int) $game['id']);
        $links       = Game::linksOf((int) $game['id']);
        $related     = Game::related((int) $game['id'], RELATED_GAMES_COUNT);
        $reviews     = Review::forGame((int) $game['id'], max(1, (int) ($_GET['review_page'] ?? 1)), REVIEWS_PER_PAGE);
        $dist        = Review::distribution((int) $game['id']);
        $inWishlist  = is_logged_in() && User::inWishlist((int) current_user()['id'], (int) $game['id']);
        $hasReviewed = is_logged_in() && Review::hasReviewed((int) current_user()['id'], (int) $game['id']);

        $primaryCat = $categories[0]['name'] ?? 'Games';
        $title = $game['meta_title']
            ?: sprintf('%s Free Download for %s - Official Source', $game['title'], platform_labels($game['platforms'])[0]);
        $description = $game['meta_description']
            ?: mb_substr('Download ' . $game['title'] . ' free for ' . implode(', ', platform_labels($game['platforms']))
                . '. ' . $game['summary'], 0, 155);

        $breadcrumb = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Games', 'url' => '/games'],
        ];
        if ($categories) {
            $breadcrumb[] = ['label' => $categories[0]['name'], 'url' => '/category/' . $categories[0]['slug']];
        }
        $breadcrumb[] = ['label' => $game['title']];

        render('games/details', [
            'seo' => [
                'title'       => $title,
                'description' => $description,
                'path'        => '/games/' . $game['slug'],
                'og_type'     => 'article',
                'og_image'    => $game['banner'],
                'json_ld'     => [game_json_ld($game, $categories, $links)],
            ],
            'game'        => $game,
            'categories'  => $categories,
            'screenshots' => $screenshots,
            'links'       => $links,
            'related'     => $related,
            'reviews'     => $reviews,
            'dist'        => $dist,
            'inWishlist'  => $inWishlist,
            'hasReviewed' => $hasReviewed,
            'breadcrumb'  => $breadcrumb,
            'primaryCat'  => $primaryCat,
        ]);
    }

    /** GET /search */
    public static function search(): void
    {
        $q    = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $sort = in_array($_GET['sort'] ?? '', ['latest', 'downloads', 'rating', 'title'], true)
            ? $_GET['sort'] : 'downloads';

        $filters = $q !== '' ? ['q' => $q] : [];
        $result  = Game::list($filters, $page, 12, $sort);

        render('games/list', [
            'seo' => [
                'title'       => ($q !== '' ? '"' . $q . '" Search Results' : 'Search Games') . ' | ' . SITE_NAME,
                'description' => $q !== ''
                    ? 'Search results for "' . $q . '" across PC, Android, browser and open source games on GameZone.'
                    : 'Search the GameZone catalog of free games.',
                'path'        => '/search',
                'noindex'     => true,
            ],
            'result'     => $result,
            'heading'    => $q !== '' ? 'Results for "' . $q . '"' : 'Search Games',
            'platform'   => '',
            'category'   => '',
            'q'          => $q,
            'sort'       => $sort,
            'categories' => Category::allActive(true),
            'query'      => array_filter(['q' => $q, 'sort' => $sort !== 'downloads' ? $sort : '']),
            'isSearch'   => true,
        ]);
    }

    /** GET /download/{id}?link= - count the download, then bounce to the authorized source. */
    public static function download(int $gameId, int $linkId = 0): void
    {
        $game = Game::getById($gameId);
        if (!$game || $game['status'] !== 'published') {
            redirect(url('/'));
        }

        $links = Game::linksOf($gameId);
        $link  = null;
        if ($linkId > 0) {
            foreach ($links as $l) {
                if ((int) $l['id'] === $linkId) {
                    $link = $l;
                    break;
                }
            }
        }
        if (!$link && $links) {
            $link = $links[0];
        }
        if (!$link) {
            flash_set('warning', 'No download source is available for this game yet.');
            redirect(url('/games/' . $game['slug']));
        }

        // Only allow verified, active, same-game links (never arbitrary URLs).
        Game::incrementDownload($gameId);
        if (is_logged_in()) {
            User::logDownload((int) current_user()['id'], $gameId, (int) $link['id']);
        }

        // External official / authorized source.
        header('Location: ' . $link['url'], true, 302);
        exit;
    }

    /** POST /review  (AJAX JSON) */
    public static function submitReview(): void
    {
        if (!is_logged_in()) {
            json_out(['ok' => false, 'error' => 'Please log in to write a review.'], 401);
        }
        csrf_verify_api();

        $gameId = (int) ($_POST['game_id'] ?? 0);
        $game   = $gameId > 0 ? Game::getById($gameId) : null;
        if (!$game) {
            json_out(['ok' => false, 'error' => 'Game not found.'], 404);
        }

        $result = Review::create(
            (int) current_user()['id'],
            $gameId,
            (int) ($_POST['rating'] ?? 0),
            (string) ($_POST['title'] ?? ''),
            (string) ($_POST['body'] ?? '')
        );

        if (!$result['ok']) {
            json_out($result, 422);
        }

        $fresh = Game::getById($gameId);
        json_out([
            'ok'         => true,
            'avg_rating' => (float) $fresh['avg_rating'],
            'rating_count' => (int) $fresh['rating_count'],
            'message'    => 'Thanks for your review!',
        ]);
    }
}
