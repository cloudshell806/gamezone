<?php
/**
 * =====================================================================
 *  GAMEZONE - Category pages controller
 *  File: controllers/CategoryController.php
 * =====================================================================
 */

declare(strict_types=1);

class CategoryController
{
    /** GET /categories - all genres */
    public static function index(): void
    {
        $categories = Category::allActive(true);

        render('games/categories', [
            'seo' => [
                'title'       => 'Game Categories - All Genres | ' . SITE_NAME,
                'description' => 'Browse GameZone by genre: action, adventure, racing, shooting, simulation, sports, strategy, horror, open world, puzzle, multiplayer and offline games.',
                'path'        => '/categories',
                'json_ld'     => [[
                    '@context' => 'https://schema.org',
                    '@type'    => 'CollectionPage',
                    'name'     => 'Game Categories',
                    'url'      => absolute_url('/categories'),
                ]],
            ],
            'categories' => $categories,
        ]);
    }

    /** GET /category/{slug} - one genre with paginated games */
    public static function show(string $slug): void
    {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?: '';
        $cat  = $slug !== '' ? Category::getBySlug($slug) : null;

        if (!$cat) {
            http_response_code(404);
            render('errors/404', [
                'seo' => [
                    'title'       => 'Category Not Found - ' . SITE_NAME,
                    'description' => 'This game category does not exist.',
                    'noindex'     => true,
                ],
            ]);
            return;
        }

        $platform = preg_replace('/[^a-z]/', '', $_GET['platform'] ?? '') ?: '';
        $sort     = in_array($_GET['sort'] ?? '', ['latest', 'downloads', 'rating', 'views', 'release', 'title'], true)
            ? $_GET['sort'] : 'downloads';
        $page     = max(1, (int) ($_GET['page'] ?? 1));

        $filters = ['category' => $slug];
        if ($platform !== '') {
            $filters['platform'] = $platform;
        }

        $result   = Game::list($filters, $page, (int) (getSettingCache('games_per_page') ?: 12), $sort);
        $catGames = Game::byCategorySlug($slug, 6);

        render('games/list', [
            'seo' => [
                'title'       => $cat['meta_title'] ?: ($cat['name'] . ' - Free Download Games | ' . SITE_NAME),
                'description' => $cat['meta_description']
                    ?: mb_substr('Download free ' . $cat['name'] . ' for PC, Android and browser. ' . ($cat['description'] ?? ''), 0, 155),
                'path'        => '/category/' . $cat['slug'],
                'keywords'    => $cat['name'] . ', free ' . $cat['name'] . ', download games',
                'json_ld'     => [[
                    '@context' => 'https://schema.org',
                    '@type'    => 'CollectionPage',
                    'name'     => $cat['name'],
                    'url'      => absolute_url('/category/' . $cat['slug']),
                    'description' => $cat['description'] ?? null,
                ]],
            ],
            'result'     => $result,
            'heading'    => $cat['name'],
            'categoryObj'=> $cat,
            'platform'   => $platform,
            'category'   => $slug,
            'q'          => '',
            'sort'       => $sort,
            'categories' => Category::allActive(true),
            'query'      => array_filter([
                'platform' => $platform,
                'sort'     => $sort !== 'downloads' ? $sort : '',
            ]),
            'catGames'   => $catGames,
        ]);
    }
}
