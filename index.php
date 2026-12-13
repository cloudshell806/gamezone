<?php
/**
 * =====================================================================
 *  GAMEZONE - Front controller (all public pages route through here)
 *  File: index.php
 *
 *  Pretty URLs handled via .htaccess (Apache) / router.php (dev server):
 *    /                     Home
 *    /games                Game catalog (+ ?platform= &category= &q= &sort=)
 *    /games/{slug}         Game details (SEO page)
 *    /categories           All categories
 *    /category/{slug}      One category
 *    /search               Search results
 *    /blog, /blog/{slug}   News & articles
 *    /login /register      Authentication
 *    /profile              User dashboard (wishlist, history, reviews)
 *    /contact              Contact form
 *    /download/{id}        Log + redirect to the authorized source
 *    /sitemap.xml          XML sitemap
 * =====================================================================
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path   = current_path();

/* ------------------------------ Routes ------------------------------- */

if ($path === '/' || $path === '/index') {
    HomeController::index();
}

if (($rest = path_starts($path, '/games')) !== null) {
    if ($rest === '') {
        GameController::index();
    }
    GameController::details($rest);
}

if (($rest = path_starts($path, '/categories')) !== null && $rest === '') {
    CategoryController::index();
}

if (($rest = path_starts($path, '/category')) !== null) {
    CategoryController::show($rest);
}

if (($rest = path_starts($path, '/search')) !== null && $rest === '') {
    GameController::search();
}

if (($rest = path_starts($path, '/blog')) !== null) {
    if ($rest === '') {
        BlogController::index();
    }
    BlogController::details($rest);
}

/* --------------------------- Auth routes ----------------------------- */

if ($path === '/login' && $method === 'GET')  { AuthController::loginForm(); }
if ($path === '/login' && $method === 'POST') { AuthController::loginSubmit(); }
if ($path === '/register' && $method === 'GET')  { AuthController::registerForm(); }
if ($path === '/register' && $method === 'POST') { AuthController::registerSubmit(); }
if ($path === '/logout') { AuthController::logout(); }
if ($path === '/forgot-password' && $method === 'GET')  { AuthController::forgotForm(); }
if ($path === '/forgot-password' && $method === 'POST') { AuthController::forgotSubmit(); }
if ($path === '/reset-password' && $method === 'GET')  { AuthController::resetForm(); }
if ($path === '/reset-password' && $method === 'POST') { AuthController::resetSubmit(); }
if ($path === '/verify-email') { AuthController::verifyNotice(); }

/* ------------------------ Social login (OAuth) ----------------------- */

if ($path === '/auth/google' && $method === 'GET') { OAuthController::startGoogle(); }
if ($path === '/auth/google/callback' && $method === 'GET') { OAuthController::callbackGoogle(); }
if ($path === '/auth/github' && $method === 'GET') { OAuthController::startGitHub(); }
if ($path === '/auth/github/callback' && $method === 'GET') { OAuthController::callbackGitHub(); }

/* -------------------------- User dashboard -------------------------- */

if ($path === '/profile' && $method === 'GET') {
    ProfileController::index();
}
if ($path === '/profile' && $method === 'POST') {
    ProfileController::updateSettings();
}
if ($path === '/wishlist' && $method === 'POST') {
    ProfileController::toggleWishlist();          // AJAX JSON
}
if ($path === '/review' && $method === 'POST') {
    GameController::submitReview();              // AJAX JSON
}

/* ---------------- Download & Install guide ------------------------- */

if ($path === '/install' && $method === 'GET') {
    InstallController::index();
}

/* --------------------------- Contact -------------------------------- */

if ($path === '/contact' && $method === 'GET')  { ContactController::index(); }
if ($path === '/contact' && $method === 'POST') { ContactController::submit(); }

if ($path === '/newsletter/subscribe' && $method === 'POST') {
    NewsletterController::subscribe();
}
if ($path === '/newsletter/unsubscribe') {
    NewsletterController::unsubscribe();
}

/* -------------------------- Free Games Hub ------------------------- */

if ($path === '/free-games' && $method === 'GET') {
    GiveawayController::index();
}
if ($path === '/giveaway/claim' && $method === 'POST') {
    GiveawayController::claim();
}
if ($path === '/giveaway/alert' && $method === 'POST') {
    GiveawayController::alert();
}

/* ------------------------- Ad click tracking ------------------------ */

if (preg_match('#^/click/(\d+)$#', $path, $m)) {
    $ad = qRow('SELECT id, target_url FROM advertisements WHERE id = ? AND status = 1', [(int) $m[1]]);
    if ($ad && is_safe_url($ad['target_url'] ?? null)) {
        Advertisement::trackClick((int) $ad['id']);
        header('Location: ' . $ad['target_url'], true, 302);
        exit;
    }
    redirect(url('/'));
}

/* --------------------------- Downloads ------------------------------ */

if (path_starts($path, '/download') !== null && $method === 'GET') {
    $rest  = path_starts($path, '/download');
    $parts = array_values(array_filter(explode('/', $rest)));
    GameController::download((int) ($parts[0] ?? 0), (int) ($_GET['link'] ?? 0));
}

/* --------------------------- Sitemap -------------------------------- */

if ($path === '/sitemap.xml') {
    SitemapController::xml();
}

/* --------------------------- PWA manifest -------------------------- */

if ($path === '/manifest.json') {
    header('Content-Type: application/manifest+json; charset=UTF-8');
    echo json_encode([
        'name'             => 'GameZone - Ultimate Gaming Download Website',
        'short_name'       => 'GameZone',
        'description'      => 'Discover and download legally free PC, Android and browser games with verified official links.',
        'id'               => '/',
        'start_url'        => '/',
        'scope'            => '/',
        'display'          => 'standalone',
        'orientation'      => 'any',
        'background_color' => '#07090f',
        'theme_color'      => '#07090f',
        'lang'             => 'en',
        'categories'       => ['games', 'entertainment'],
        'icons'            => [
            ['src' => '/assets/images/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/assets/images/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/assets/images/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/* --------------------------- robots.txt (dynamic domain) ------------ */

if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo "# GAMEZONE robots.txt\n"
        . "User-agent: *\n"
        . "Allow: /\n"
        . "Disallow: /admin\n"
        . "Disallow: /api\n"
        . "Disallow: /profile\n"
        . "Disallow: /login\n"
        . "Disallow: /register\n"
        . "Disallow: /forgot-password\n"
        . "Disallow: /reset-password\n"
        . "Disallow: /auth\n"
        . "Disallow: /newsletter\n"
        . "Disallow: /download/\n"
        . "Disallow: /config/\n"
        . "Disallow: /includes/\n"
        . "Disallow: /models/\n"
        . "Disallow: /controllers/\n"
        . "Disallow: /database/\n"
        . "Disallow: /storage/\n"
        . "Disallow: /uploads/\n"
        . "\n# Clean up crawl budget\n"
        . "Clean-param: page\n"
        . "Clean-param: sort\n"
        . "Clean-param: review_page\n"
        . "Clean-param: next\n"
        . "\nUser-agent: AhrefsBot\n"
        . "Disallow: /\n"
        . "\nSitemap: " . absolute_url('/sitemap.xml') . "\n";
    exit;
}

/* ----------------------------- 404 ---------------------------------- */

http_response_code(404);
render('errors/404', [
    'seo' => [
        'title'       => '404 Not Found - ' . SITE_NAME,
        'description' => 'The page you are looking for does not exist.',
        'path'        => $path,
        'noindex'     => true,
    ],
]);
