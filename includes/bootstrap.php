<?php
/**
 * =====================================================================
 *  GAMEZONE - Application bootstrap
 *  Loads configuration, helpers, models and defines render() +
 *  routing utilities used by index.php, admin/index.php and api/index.php
 * =====================================================================
 */

declare(strict_types=1);

define('GAMEZONE_ROOT', dirname(__DIR__));

require_once GAMEZONE_ROOT . '/config/config.php';
require_once GAMEZONE_ROOT . '/config/database.php';
require_once GAMEZONE_ROOT . '/includes/functions.php';
require_once GAMEZONE_ROOT . '/includes/csrf.php';
require_once GAMEZONE_ROOT . '/includes/auth.php';
require_once GAMEZONE_ROOT . '/includes/seo.php';
require_once GAMEZONE_ROOT . '/includes/tgdb.php';
require_once GAMEZONE_ROOT . '/includes/mailer.php';
require_once GAMEZONE_ROOT . '/includes/oauth.php';

$modelFiles = [
    'Game.php', 'Category.php', 'User.php', 'Review.php', 'Blog.php',
    'Newsletter.php',  // Newsletter + ContactMessage
    'Setting.php',     // SiteSetting + Advertisement
    'Admin.php',
    'Giveaway.php',    // Giveaway + giveaway_claims
    'PriceAlert.php',
    'Importer.php',    // TheGamesDB API import engine
];
foreach ($modelFiles as $file) {
    require_once GAMEZONE_ROOT . '/models/' . $file;
}

$controllerFiles = [
    'HomeController.php', 'GameController.php', 'CategoryController.php',
    'BlogController.php', 'AuthController.php', 'ProfileController.php',
    'ContactController.php',  // Contact + Newsletter controllers
    'SitemapController.php',
    'GiveawayController.php',
    'AdminController.php', 'AdminGameController.php',
    'AdminContentController.php', 'AdminUserController.php',
    'AdminGiveawayController.php', 'AdminImportController.php', 'OAuthController.php',
    'InstallController.php',
];
foreach ($controllerFiles as $file) {
    require_once GAMEZONE_ROOT . '/controllers/' . $file;
}

startSession();

/* ---------------------------------------------------------------------
 * Global error handler — log the real error, show a friendly 500.
 * Keeps a single white screen from leaking SQL/stack details to visitors.
 * --------------------------------------------------------------------- */

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    error_log("[GameZone] PHP error in {$file}:{$line}: {$message}");
    // Convert to a throwable for the exception handler's coverage.
    throw new ErrorException((string) $message, 0, $severity, (string) $file, (int) $line);
});

set_exception_handler(function ($e) {
    $logDir = GAMEZONE_ROOT . '/storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    $detail = '[GameZone] Exception: ' . get_class($e) . ': ' . $e->getMessage()
        . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString();
    @error_log($detail);
    $logFile = $logDir . '/php-error.log';
    if (is_writable($logFile) || is_writable($logDir)) {
        @file_put_contents($logFile, $detail . "\n", FILE_APPEND | LOCK_EX);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $siteName = defined('SITE_NAME') ? htmlspecialchars(SITE_NAME) : 'GameZone';
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>500 - ' . $siteName . '</title>'
        . '<div style="min-height:100vh;display:grid;place-items:center;background:#07090f;color:#e8ecf4;font-family:Inter,system-ui,sans-serif;padding:2rem">'
        . '<div style="text-align:center;max-width:460px">'
        . '<div style="font-size:2.6rem;margin-bottom:.8rem">⚠️</div>'
        . '<h1 style="font-size:1.5rem;margin:.4rem 0 .8rem">Something went wrong</h1>'
        . '<p style="color:#8b94a7;line-height:1.6">The page ran into a temporary problem. Our team has been notified. '
        . 'Please try again in a moment — if it keeps happening, contact support@gamezone.example.</p>'
        . '<p style="margin-top:1.4rem"><a href="/" style="color:#39ff14;text-decoration:none;font-weight:600">Back to home</a></p>'
        . '</div></div>';
    exit(1);
});

/* ---------------------------------------------------------------------
 * Rendering
 * --------------------------------------------------------------------- */

/**
 * Render a public page: layout header + view + layout footer.
 */
function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);

    ob_start();
    require GAMEZONE_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();

    $seo = $data['seo'] ?? [];
    require GAMEZONE_ROOT . '/views/layouts/header.php';
    echo $content;
    require GAMEZONE_ROOT . '/views/layouts/footer.php';
    exit; // a rendered page is always the end of the request
}

/**
 * Render a standalone (no public layout) page such as auth screens.
 */
function render_standalone(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require GAMEZONE_ROOT . '/views/' . $view . '.php';
    exit;
}

/**
 * Render an admin panel page.
 */
function render_admin(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);

    ob_start();
    require GAMEZONE_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();

    require GAMEZONE_ROOT . '/views/layouts/admin_header.php';
    echo $content;
    require GAMEZONE_ROOT . '/views/layouts/admin_footer.php';
    exit;
}

/**
 * Emit a JSON response and stop.
 */
function json_out(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------------------------------------------------------------------
 * Routing helpers
 * --------------------------------------------------------------------- */

/**
 * Normalize the current request path:
 *   /gamezone/games/valorant/  => games/valorant
 *   /game-details.php?slug=x   => game-details
 */
function current_path(): string
{
    $uri  = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';

    $base = base_path();
    if ($base !== '' && strpos($path, $base) === 0) {
        $path = substr($path, strlen($base));
    }
    $path = '/' . trim($path, '/');

    // Direct script access (e.g. /game-details.php)
    if (str_ends_with($path, '.php')) {
        $path = substr($path, 0, -4);
        if ($path === '' || $path === '/index') {
            $path = '/';
        }
    }
    return $path === '' ? '/' : $path;
}

/**
 * Split a path into segments: '/games/valorant' => ['games','valorant']
 */
function path_segments(string $path): array
{
    $path = trim($path, '/');
    return $path === '' ? [] : explode('/', $path);
}

/**
 * Trailing view path: does $path start with $prefix?
 * Returns the remainder string or null.
 */
function path_starts(string $path, string $prefix): ?string
{
    if ($path === $prefix) {
        return '';
    }
    if (str_starts_with($path, $prefix . '/')) {
        return substr($path, strlen($prefix) + 1);
    }
    return null;
}
