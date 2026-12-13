<?php
/**
 * =====================================================================
 *  GAMEZONE - Homepage controller
 *  File: controllers/HomeController.php
 * =====================================================================
 */

declare(strict_types=1);

class HomeController
{
    public static function index(): void
    {
        $openSourceSlugs = array_filter(array_map(
            'trim',
            explode(',', (string) getSettingCache('open_source_slugs', ''))
        ));

        $openSource = [];
        if ($openSourceSlugs) {
            $in  = implode(',', array_fill(0, count($openSourceSlugs), '?'));
            $openSource = qAll(
                'SELECT g.id, g.title, g.slug, g.summary, g.logo, g.banner, g.platforms,
                        g.avg_rating, g.downloads, g.file_size, g.developer
                   FROM games g
                  WHERE g.status = "published" AND g.slug IN (' . $in . ')
                  ORDER BY g.downloads DESC',
                array_values($openSourceSlugs)
            );
        }

        $data = [
            'seo' => [
                'title'       => getSettingCache('meta_default_title') ?: SITE_NAME . ' - Free Game Downloads',
                'description' => getSettingCache('meta_default_description') ?: '',
                'path'        => '/',
                'json_ld'     => [
                    [
                        '@context' => 'https://schema.org',
                        '@type'    => 'WebSite',
                        'name'     => SITE_NAME,
                        'url'      => absolute_url('/'),
                        'potentialAction' => [
                            '@type'       => 'SearchAction',
                            'target'      => absolute_url('/search') . '?q={search_term_string}',
                            'query-input' => 'required name=search_term_string',
                        ],
                    ],
                ],
            ],
            'heroGame'      => Game::mostDownloaded(1)[0] ?? null,
            'trending'      => Game::trending(8),
            'mostDownloaded'=> Game::mostDownloaded(8),
            'latest'        => Game::latest(8, 'pc'),
            'featuredPc'    => Game::list(['featured' => true, 'platform' => 'pc'], 1, 8, 'downloads')['items'],
            'androidGames'  => Game::latest(8, 'android'),
            'browserGames'  => Game::latest(8, 'browser'),
            'openSource'    => $openSource,
            'categories'    => Category::allActive(true),
            'recentlyAdded' => Game::latest(8),
            'news'          => Blog::latest(3),
        ];

        render('home/index', $data);
    }
}
