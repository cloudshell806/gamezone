<?php
/**
 * =====================================================================
 *  GAMEZONE - SEO helpers
 *  File: includes/seo.php
 *  Builds unique <title>/meta descriptions, canonical + Open Graph +
 *  Twitter tags, breadcrumbs and Schema.org JSON-LD for every page.
 * =====================================================================
 */

declare(strict_types=1);

/** Render the <head> SEO block for the current page. */
function seo_head(array $seo): string
{
    $siteName = getSettingCache('site_name') ?: SITE_NAME;
    $title    = $seo['title'] ?? (($siteName . ' - ' . (getSettingCache('site_tagline') ?: SITE_TAGLINE)));
    $desc     = $seo['description'] ?? (getSettingCache('meta_default_description') ?: '');
    $canonical = absolute_url($seo['path'] ?? '/');
    $ogImage  = $seo['og_image'] ?? (getSettingCache('og_image') ?: 'assets/images/og-default.jpg');
    $ogType   = $seo['og_type'] ?? 'website';
    $noIndex  = !empty($seo['noindex']);

    $html  = '<title>' . e($title) . "</title>\n";
    $html .= '<meta name="description" content="' . e($desc) . "\">\n";
    $html .= '<link rel="canonical" href="' . e($canonical) . "\">\n";
    if ($noIndex) {
        $html .= '<meta name="robots" content="noindex, follow">' . "\n";
    }
    if (!empty($seo['keywords'])) {
        $html .= '<meta name="keywords" content="' . e($seo['keywords']) . "\">\n";
    }

    // Open Graph
    $html .= '<meta property="og:type" content="' . e($ogType) . "\">\n";
    $html .= '<meta property="og:site_name" content="' . e($siteName) . "\">\n";
    $html .= '<meta property="og:title" content="' . e($title) . "\">\n";
    $html .= '<meta property="og:description" content="' . e($desc) . "\">\n";
    $html .= '<meta property="og:url" content="' . e($canonical) . "\">\n";
    $html .= '<meta property="og:image" content="' . e(absolute_url($ogImage)) . "\">\n";

    // Twitter Cards
    $html .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $html .= '<meta name="twitter:site" content="' . e(getSettingCache('twitter_handle') ?: '@gamezone') . "\">\n";
    $html .= '<meta name="twitter:title" content="' . e($title) . "\">\n";
    $html .= '<meta name="twitter:description" content="' . e($desc) . "\">\n";
    $html .= '<meta name="twitter:image" content="' . e(absolute_url($ogImage)) . "\">\n";

    // Google Search Console verification (from admin settings)
    $gsc = trim((string) getSettingCache('gsc_verification_code', ''));
    if ($gsc !== '') {
        $html .= '<meta name="google-site-verification" content="' . e($gsc) . "\">\n";
    }

    // JSON-LD structured data
    if (!empty($seo['json_ld'])) {
        foreach ($seo['json_ld'] as $ld) {
            $html .= '<script type="application/ld+json">'
                   . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                   . "</script>\n";
        }
    }

    return $html;
}

/** Google Analytics 4 (measurement ID from admin settings). */
function analytics_snippet(): string
{
    if (!has_consent()) {
        return ''; // GDPR: no analytics before "Accept"
    }
    $id = trim((string) getSettingCache('ga4_measurement_id', ''));
    if ($id === '' || str_contains($id, 'XXXX')) {
        return '';
    }
    $id = preg_replace('/[^A-Za-z0-9\-]/', '', $id) ?? '';
    return <<<HTML
<!-- Google Analytics 4 -->
<script async src="https://www.googletagmanager.com/gtag/js?id={$id}"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '{$id}');
</script>
HTML;
}

/** Breadcrumb navigation (HTML + BreadcrumbList JSON-LD). */
function breadcrumbs(array $items): string
{
    // $items = [['label' => 'Home', 'url' => '/'], ..., ['label' => 'Current']]
    $html = '<nav class="breadcrumbs" aria-label="Breadcrumb"><ol>';
    $count = count($items);
    foreach ($items as $i => $item) {
        $html .= '<li>';
        if ($i < $count - 1 && !empty($item['url'])) {
            $html .= '<a href="' . e(url($item['url'])) . '">' . e($item['label']) . '</a>';
        } else {
            $html .= '<span aria-current="page">' . e($item['label']) . '</span>';
        }
        $html .= '</li>';
    }
    $html .= '</ol></nav>';

    $ld = [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [],
    ];
    foreach ($items as $i => $item) {
        $ld['itemListElement'][] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => $item['label'],
            ...(isset($item['url']) && $i < $count - 1 ? ['item' => absolute_url($item['url'])] : []),
        ];
    }
    $html .= '<script type="application/ld+json">'
           . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
           . '</script>';

    return $html;
}

/** Schema.org VideoGame JSON-LD for a game detail page. */
function game_json_ld(array $game, array $categories, array $links): array
{
    $data = [
        '@context'        => 'https://schema.org',
        '@type'           => 'VideoGame',
        'name'            => $game['title'],
        'description'     => mb_substr($game['summary'], 0, 300),
        'url'             => absolute_url('/games/' . $game['slug']),
        'gamePlatform'    => platform_labels($game['platforms']),
        'author'          => ['@type' => 'Organization', 'name' => $game['developer'] ?: 'Unknown'],
        'publisher'       => ['@type' => 'Organization', 'name' => $game['publisher'] ?: 'Unknown'],
        'aggregateRating' => ((float) $game['avg_rating'] > 0 && (int) $game['rating_count'] > 0)
            ? [
                '@type'       => 'AggregateRating',
                'ratingValue' => (float) $game['avg_rating'],
                'ratingCount' => (int) $game['rating_count'],
                'bestRating'  => 5,
                'worstRating' => 1,
            ]
            : null,
        'offers'          => $links ? [
            '@type'          => 'Offer',
            'price'          => '0',
            'priceCurrency'  => 'USD',
            'availability'   => 'https://schema.org/InStock',
            'url'            => $links[0]['url'] ?? null,
        ] : null,
        'genre'           => array_values(array_map(fn($c) => $c['name'], $categories)),
        'datePublished'   => $game['release_date'] ?? null,
    ];
    return array_filter($data, fn($v) => $v !== null);
}

/** Convert platforms csv ("pc,android") to human labels. */
function platform_labels(string $csv): array
{
    $map = [
        'pc'      => 'PC (Windows)',
        'android' => 'Android',
        'browser' => 'Web Browser',
    ];
    $out = [];
    foreach (array_filter(array_map('trim', explode(',', $csv))) as $p) {
        $out[] = $map[$p] ?? ucfirst($p);
    }
    return $out ?: ['PC'];
}
