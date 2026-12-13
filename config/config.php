<?php
/**
 * =====================================================================
 *  GAMEZONE - Ultimate Gaming Download Website
 *  File:    config/config.php
 *  Purpose: Global configuration - site, database, security constants.
 *  Note:    Edit DB credentials here for your environment (XAMPP default
 *           is root with an empty password).
 * =====================================================================
 */

declare(strict_types=1);

/* ---------------------------------------------------------------------
 * Include guard — makes this file safe to load more than once
 * (prevents "Constant BASE_URL already defined" / function redeclare).
 * --------------------------------------------------------------------- */
if (!defined('GAMEZONE_CONFIG_LOADED')) {
define('GAMEZONE_CONFIG_LOADED', true);

function getSettingCache(string $key, ?string $default = null): ?string
{
    static $cache = null;
    static $failedAt = 0;

    if ($cache !== null) {
        return $cache[$key] ?? $default;
    }

    // If the previous call in this request failed, back off briefly instead of
    // issuing a failing query on every call — but still retry across requests.
    if ($failedAt && (time() - $failedAt) < 30) {
        return $default;
    }

    // db() lives in config/database.php which loads right after this file;
    // it is not defined yet at define() time — just return the default.
    if (!function_exists('db')) {
        return $default;
    }

    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
    } catch (Throwable $e) {
        $failedAt = time();
        return $default; // do not cache a failure — retry next request
    }

    $cache = [];
    foreach ($rows as $r) {
        $cache[$r['setting_key']] = $r['setting_value'];
    }

    return $cache[$key] ?? $default;
}


/* ---------------------------------------------------------------------
 * Database (MySQL / MariaDB)
 * --------------------------------------------------------------------- */
define('DB_HOST', getenv('GZ_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('GZ_DB_PORT') ?: '3306');
define('DB_NAME', getenv('GZ_DB_NAME') ?: 'gamezone');
define('DB_USER', getenv('GZ_DB_USER') ?: 'root');
define('DB_PASS', getenv('GZ_DB_PASS') !== false ? getenv('GZ_DB_PASS') : '');

/* ---------------------------------------------------------------------
 * Site
 * --------------------------------------------------------------------- */
define('SITE_NAME',    'GameZone');
define('SITE_TAGLINE', 'Ultimate Gaming Download Website');
define('SITE_EMAIL',   'support@gamezone.example');

/* Absolute base URL. Empty string = auto-detect from the request.
 * Set GZ_BASE_URL (e.g. https://gamezone.example.com) for production —
 * it beats auto-detection when present. */
if (!defined('BASE_URL')) {
    define('BASE_URL', (string) (getenv('GZ_BASE_URL') ?: ''));
}

/* ---------------------------------------------------------------------
 * Security
 * --------------------------------------------------------------------- */
$secureCookiesEnv = getenv('GZ_SECURE_COOKIES');
define('SECURE_COOKIES', $secureCookiesEnv !== false && $secureCookiesEnv !== ''
    && $secureCookiesEnv !== '0'); // set 1 when serving over HTTPS
define('SESSION_NAME',   'GZ_SESS');
define('CSRF_TOKEN_KEY', 'gz_csrf_token');
define('LOGIN_MAX_ATTEMPTS', 5);          // per window below
define('LOGIN_WINDOW_SECONDS', 600);      // 10 minutes
define('HASH_OPTIONS', ['cost' => 12]);   // password_hash() cost

/* ---------------------------------------------------------------------
 * Uploads
 * --------------------------------------------------------------------- */
define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('UPLOAD_URL_REL', 'uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_UPLOAD_MIME', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
]);

/* ---------------------------------------------------------------------
 * Features / limits
 * --------------------------------------------------------------------- */
define('GAMES_PER_PAGE',      (int) (getSettingCache('games_per_page') ?: 12));
define('RELATED_GAMES_COUNT', 4);
define('REVIEWS_PER_PAGE',    10);

/* ---------------------------------------------------------------------
 * Error reporting (disable display of errors on production)
 * --------------------------------------------------------------------- */
if (!defined('DEBUG_MODE')) {
    // Default off; enable with GZ_DEBUG=1 (dev only). Never on in production.
    $debugEnv = getenv('GZ_DEBUG');
    define('DEBUG_MODE', $debugEnv !== false && $debugEnv !== ''
        && $debugEnv !== '0');
}
if (DEBUG_MODE) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    // Auto-create the log directory (fresh zips / new checkouts may lack it).
    $logDir = __DIR__ . '/../storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    ini_set('error_log', $logDir . '/php-error.log');
}

/* ---------------------------------------------------------------------
 * Lightweight settings cache (reads `settings` table once per request)
 * --------------------------------------------------------------------- */

} // end GAMEZONE_CONFIG_LOADED guard
