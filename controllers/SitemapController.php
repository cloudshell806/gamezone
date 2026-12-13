<?php
/**
 * =====================================================================
 *  GAMEZONE - XML Sitemap controller (dynamic, always up to date)
 *  File: controllers/SitemapController.php
 * =====================================================================
 */

declare(strict_types=1);

class SitemapController
{
    public static function xml(): void
    {
        header('Content-Type: application/xml; charset=utf-8');

        $urls = [];

        // Core pages
        $statics = [
            '/'            => '1.0',
            '/games'       => '0.9',
            '/free-games'  => '0.9',
            '/install'    => '0.7',
            '/categories'  => '0.8',
            '/blog'        => '0.8',
            '/contact'     => '0.5',
            '/login'       => '0.3',
            '/register'    => '0.3',
        ];
        foreach ($statics as $path => $priority) {
            $urls[] = ['loc' => absolute_url($path), 'priority' => $priority, 'freq' => 'weekly'];
        }

        // Games (SEO pages)
        foreach (qAll('SELECT slug, updated_at FROM games WHERE status = "published"') as $g) {
            $urls[] = [
                'loc'      => absolute_url('/games/' . $g['slug']),
                'lastmod'  => date('Y-m-d', strtotime($g['updated_at'])),
                'priority' => '0.9',
                'freq'     => 'daily',
            ];
        }

        // Categories
        foreach (qAll('SELECT slug FROM categories WHERE status = 1') as $c) {
            $urls[] = ['loc' => absolute_url('/category/' . $c['slug']), 'priority' => '0.8', 'freq' => 'weekly'];
        }

        // Blog posts
        foreach (qAll('SELECT slug, published_at FROM blog_posts WHERE status = "published"') as $b) {
            $urls[] = [
                'loc'      => absolute_url('/blog/' . $b['slug']),
                'lastmod'  => date('Y-m-d', strtotime($b['published_at'])),
                'priority' => '0.7',
                'freq'     => 'monthly',
            ];
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '  <url>' . "\n";
            echo '    <loc>' . e($u['loc']) . '</loc>' . "\n";
            if (!empty($u['lastmod'])) {
                echo '    <lastmod>' . e($u['lastmod']) . '</lastmod>' . "\n";
            }
            echo '    <changefreq>' . e($u['freq']) . '</changefreq>' . "\n";
            echo '    <priority>' . e($u['priority']) . '</priority>' . "\n";
            echo '  </url>' . "\n";
        }
        echo '</urlset>' . "\n";
        exit;
    }
}
