<?php
/**
 * =====================================================================
 *  GAMEZONE - Blog (gaming news & articles) controller
 *  File: controllers/BlogController.php
 * =====================================================================
 */

declare(strict_types=1);

class BlogController
{
    /** GET /blog */
    public static function index(): void
    {
        $page  = max(1, (int) ($_GET['page'] ?? 1));
        $tag   = preg_replace('/[^a-z0-9\-]/', '', strtolower($_GET['tag'] ?? '')) ?: '';
        $result = Blog::published($page, 6, $tag);

        render('blog/list', [
            'seo' => [
                'title'       => 'Gaming News & Articles | ' . SITE_NAME,
                'description' => 'Latest gaming news, download safety guides, game comparisons and beginner tips from the GameZone editorial team.',
                'path'        => '/blog',
                'json_ld'     => [[
                    '@context' => 'https://schema.org',
                    '@type'    => 'Blog',
                    'name'     => SITE_NAME . ' Blog',
                    'url'      => absolute_url('/blog'),
                ]],
            ],
            'result' => $result,
            'tag'    => $tag,
            'page'   => $page,
        ]);
    }

    /** GET /blog/{slug} */
    public static function details(string $slug): void
    {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?: '';
        $post = $slug !== '' ? Blog::getBySlug($slug) : null;

        if (!$post) {
            http_response_code(404);
            render('errors/404', [
                'seo' => [
                    'title'       => 'Article Not Found - ' . SITE_NAME,
                    'description' => 'This article does not exist.',
                    'noindex'     => true,
                ],
            ]);
            return;
        }

        Blog::incrementView((int) $post['id']);
        $others = Blog::latest(4);

        render('blog/details', [
            'seo' => [
                'title'       => $post['meta_title'] ?: ($post['title'] . ' | ' . SITE_NAME),
                'description' => $post['meta_description'] ?: mb_substr($post['excerpt'], 0, 155),
                'path'        => '/blog/' . $post['slug'],
                'og_type'     => 'article',
                'og_image'    => $post['cover_image'],
                'json_ld'     => [[
                    '@context'      => 'https://schema.org',
                    '@type'         => 'BlogPosting',
                    'headline'      => $post['title'],
                    'description'   => $post['excerpt'],
                    'url'           => absolute_url('/blog/' . $post['slug']),
                    'image'         => $post['cover_image'] ? absolute_url($post['cover_image']) : null,
                    'datePublished' => $post['published_at'],
                    'author'        => ['@type' => 'Person', 'name' => $post['author_name'] ?? SITE_NAME],
                    'publisher'     => ['@type' => 'Organization', 'name' => SITE_NAME],
                    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => absolute_url('/blog/' . $post['slug'])],
                ]],
            ],
            'post'   => $post,
            'others' => $others,
        ]);
    }
}
