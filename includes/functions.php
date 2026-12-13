<?php
/**
 * =====================================================================
 *  GAMEZONE - Shared helper functions
 *  File: includes/functions.php
 * =====================================================================
 */

declare(strict_types=1);

/**
 * HTML-escape a value for safe output (XSS protection).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Start the session with hardened cookie settings.
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => SECURE_COOKIES,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Auto-detect the install base path (works in a subfolder like /gamezone).
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    if (BASE_URL !== '') {
        $base = rtrim(parse_url(BASE_URL, PHP_URL_PATH) ?: '', '/');
        return $base;
    }

    $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    // '/admin' MUST be checked before '/login' & '/logout' — otherwise
    // "/admin/login" matches the '/login' token first and yields base '/admin'.
    $tokens = [
        '/admin',
        '/games', '/category', '/categories', '/blog', '/search', '/login',
        '/register', '/auth', '/logout', '/forgot-password', '/reset-password',
        '/verify-email', '/profile', '/contact', '/api',
        '/sitemap.xml', '/newsletter', '/wishlist', '/free-games',
    ];

    foreach ($tokens as $token) {
        $pos = strpos($uri, $token);
        if ($pos !== false) {
            $base = $pos > 0 ? rtrim(substr($uri, 0, $pos), '/') : '';
            return $base;
        }
    }

    // Direct file access (e.g. /gamezone/games.php)
    if (preg_match('#^(.*)/[^/]+\.php$#', $uri, $m)) {
        $base = rtrim($m[1], '/');
        return $base;
    }

    $base = '';
    return $base;
}

/**
 * Build an internal URL: url('/games/valorant') => /gamezone/games/valorant
 * Null/empty paths fall back to the default OG artwork (safe for missing media).
 */
function url(?string $path = '/'): string
{
    if ($path === null || $path === '') {
        $path = '/assets/images/og-default.jpg';
    }
    return base_path() . '/' . ltrim($path, '/');
}

/**
 * Build an absolute URL for canonical/OG tags (null-safe like url()).
 */
function absolute_url(?string $path = '/'): string
{
    // External URLs (giveaway images from CDN stores) stay untouched
    if ($path !== null && preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . url($path);
}

/**
 * Redirect and stop execution.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * URL-friendly slug.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . substr(md5((string) mt_rand()), 0, 8);
}

/**
 * Flash message helpers (one-shot notifications).
 */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get_all(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

/**
 * Simple server-side rate limiter keyed by session (login / API abuse).
 */
/**
 * Dual-layer rate limiter: fast session layer + per-IP persisted layer.
 * The IP layer survives cookie drops / fresh sessions, so scripted
 * brute-force cannot reset the counter by discarding its session.
 */
function rate_limit_ok(string $bucket, int $max, int $windowSeconds): bool
{
    $now = time();

    // ── Layer1: session (no I/O, stops casual abusers) ──────────────
    $sessHits = $_SESSION['rate_' . $bucket] ?? [];
    $sessHits = array_values(array_filter($sessHits, fn($t) => ($now - $t) < $windowSeconds));
    if (count($sessHits) >= $max) {
        $_SESSION['rate_' . $bucket] = $sessHits;
        return false;
    }

    // ── Layer2: per-IP file (survives session churn) ────────────────
    $ip    = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    $dir   = GAMEZONE_ROOT . '/storage/rate';
    $file  = $dir . '/' . preg_replace('/[^a-z0-9_]/', '', strtolower($bucket)) . '.json';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $locked = false;
    $store  = [];
    $handle = @fopen($file, 'c+');
    if ($handle !== false) {
        if (flock($handle, LOCK_EX)) {
            $locked = true;
            $decoded = json_decode((string) @stream_get_contents($handle), true);
            $store   = is_array($decoded) ? $decoded : [];

            $ipHits = array_values(array_filter($store[$ip] ?? [], fn($t) => ($now - $t) < $windowSeconds));
            if (count($ipHits) >= $max) {
                // Mirror into the session so the user sees the blocked message too.
                $_SESSION['rate_' . $bucket] = $ipHits;
                flock($handle, LOCK_UN);
                fclose($handle);
                return false;
            }

            // Record the attempt (prune stale IPs while we're here).
            $ipHits[] = $now;
            $store[$ip] = $ipHits;
            foreach ($store as $key => $ts) {
                $keep = array_values(array_filter($ts, fn($t) => ($now - $t) < $windowSeconds));
                if ($keep) { $store[$key] = $keep; } else { unset($store[$key]); }
            }
            $payload = (string) json_encode($store);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, $payload);
            fflush($handle);
        }
        if ($locked) {
            flock($handle, LOCK_UN);
        }
        fclose($handle);
    }
    if (!$locked) {
        // File store unavailable (permissions etc.) — fall back to session-only.
        $_SESSION['rate_' . $bucket][] = $now;
        return true;
    }

    $_SESSION['rate_' . $bucket][] = $now;
    return true;
}

/** Clear both rate-limit layers for the current IP + bucket (login success). */
function rate_limit_reset(string $bucket): void
{
    unset($_SESSION['rate_' . $bucket]);

    $ip   = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    $dir  = GAMEZONE_ROOT . '/storage/rate';
    $file = $dir . '/' . preg_replace('/[^a-z0-9_]/', '', strtolower($bucket)) . '.json';
    if (!is_dir($dir)) {
        return;
    }
    $handle = @fopen($file, 'c+');
    if ($handle === false) {
        return;
    }
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return;
    }
    $decoded = json_decode((string) @stream_get_contents($handle), true);
    $store   = is_array($decoded) ? $decoded : [];
    unset($store[$ip]);
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, (string) json_encode($store));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
}

/**
 * Sanitize a string for use inside a URL segment / filename.
 */
function safe_filename(string $name): string
{
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $base = slugify(pathinfo($name, PATHINFO_FILENAME));
    return $base . ($ext ? '.' . $ext : '');
}

/**
 * Handle a validated file upload. Returns the relative path or null.
 * Validates MIME type + size, regenerates the name, moves the file.
 */
function store_upload(array $file, string $subdir = ''): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return null;
    }

    $mime = mime_content_type($file['tmp_name']);
    if (!isset(ALLOWED_UPLOAD_MIME[$mime])) {
        return null;
    }

    $dir = UPLOAD_DIR . ($subdir !== '' ? '/' . trim($subdir, '/') : '');
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return null;
    }

    $name = slugify(pathinfo($file['name'], PATHINFO_FILENAME))
          . '-' . bin2hex(random_bytes(4))
          . '.' . ALLOWED_UPLOAD_MIME[$mime];

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return null;
    }

    return UPLOAD_URL_REL . ($subdir !== '' ? '/' . trim($subdir, '/') : '') . '/' . $name;
}

/**
 * Compute a dynamic rating label ("Excellent" etc.) for a numeric score.
 */
function rating_label(float $score): string
{
    return match (true) {
        $score >= 4.5 => 'Excellent',
        $score >= 4.0 => 'Very Good',
        $score >= 3.5 => 'Good',
        $score >= 3.0 => 'Average',
        default       => 'Mixed',
    };
}

/**
 * Human-friendly number: 1234567 => 1.2M
 */
/**
 * Only allow http(s) URLs — blocks javascript:, data:, vbscript: etc.
 * Used for every outbound link an admin can supply (download links,
 * ad targets, giveaway claim pages).
 */
function is_safe_url(?string $url): bool
{
    if ($url === null) {
        return false;
    }
    $url = trim($url);
    if ($url === '' || mb_strlen($url) > 500) {
        return false;
    }
    // No whitespace allowed — JavaScript-style 'javascript:' and spaces in
    // paths/query strings are never legitimate external links.
    if (preg_match('/\s/', $url)) {
        return false;
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    return in_array(strtolower($parts['scheme']), ['http', 'https'], true);
}

/**
 * Defense-in-depth sanitizer for admin-authored HTML (blog bodies,
 * ad embed codes). Allows rich text but removes script-capable
 * elements, event handlers and dangerous URL schemes.
 */
/**
 * Echo an Adsterra embed code stored in settings (super-admin field).
 * Slots: header | sidebar | inline | footer | social_bar | push | interstitial
 */
/**
 * GDPR consent: third-party scripts (GA4, Adsterra) load only after the
 * visitor clicks "Accept". Cookie gz_consent = granted | denied.
 */
function has_consent(): bool
{
    return (($_COOKIE['gz_consent'] ?? '') === 'granted');
}

/** Floating cookie-consent banner (public pages, until a choice is stored). */
function consent_banner(): void
{
    if (isset($_COOKIE['gz_consent'])) {
        return; // already chose — accepted or rejected
    }
    ?>
    <div class="cookie-banner" role="dialog" aria-label="Cookie consent" id="cookieBanner">
      <div class="cookie-inner">
        <p><i class="bi bi-cookie" style="color:#39ff14;"></i>
          We use cookies for <strong>analytics</strong> and <strong>ads</strong>
          (Google Analytics, Adsterra). Accept to support the site — reject and only
          essential cookies remain. <a href="<?= e(url('/contact')) ?>">Questions?</a>
        </p>
        <div class="cookie-actions">
          <button type="button" class="btn btn-primary" onclick="gzConsent('granted')">Accept</button>
          <button type="button" class="btn btn-ghost" onclick="gzConsent('denied')">Reject</button>
        </div>
      </div>
    </div>
    <script>
    function gzConsent(v) {
      var secure = location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = 'gz_consent=' + v + '; path=/; max-age=31536000; SameSite=Lax' + secure;
      location.reload();
    }
    </script>
    <?php
}

function adsterra(string $slot): void
{
    if (!has_consent()) {
        return; // no consent yet — never load third-party ad scripts
    }
    $code = trim((string) getSettingCache('adsterra_' . $slot, ''));
    if ($code !== '') {
        echo $code, "\n";
    }
}

/** Site-wide Adsterra units (social bar, push, interstitial) — public pages only. */
function adsterra_site_wide(): void
{
    adsterra('social_bar');
    adsterra('push');
    adsterra('interstitial');
}

function sanitize_html(string $html): string
{
    // Drop dangerous elements entirely (with their inner content).
    $html = preg_replace(
        '#<(script|iframe|object|embed|form|link|meta|base|svg|math|applet)\b[^>]*>.*?</\1>#is',
        '',
        $html
    );
    // …and any leftover unclosed dangerous tags.
    $html = preg_replace(
        '#<(script|iframe|object|embed|form|link|meta|base|svg|math|applet)\b[^>]*/?>#is',
        '',
        $html
    );
    // Strip inline event handlers (onclick, onerror, onload, …).
    $html = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    // Neutralize javascript:/data:text/html URL schemes in attributes
    // (consumes the surrounding quotes so no stray characters remain).
    $html = preg_replace(
        '/\b(href|src|action|formaction|xlink:href)\s*=\s*(["\']?)\s*(javascript|data\s*:\s*text\/html)[^>"\']*\2?/i',
        '$1="#"',
        $html
    );
    return $html;
}

/**
 * Truncate text to a length and append an ellipsis.
 */
function truncate_text(?string $text, int $length = 120): string
{
    $text = trim((string) $text);
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length)) . '…';
}

function short_number(int $n): string
{
    if ($n >= 1_000_000) {
        return round($n / 1_000_000, 1) . 'M';
    }
    if ($n >= 1_000) {
        return round($n / 1_000, 1) . 'K';
    }
    return (string) $n;
}

/**
 * Standard "coming from" pagination builder.
 */
function build_pagination(int $page, int $totalPages, string $baseUrl): array
{
    $pages = [];
    $start = max(1, $page - 2);
    $end   = min($totalPages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        $pages[] = $i;
    }
    return [
        'page'      => $page,
        'total'     => $totalPages,
        'pages'     => $pages,
        'base_url'  => $baseUrl,
        'has_prev'  => $page > 1,
        'has_next'  => $page < $totalPages,
        'prev_url'  => $page > 1 ? $baseUrl . ($page - 1 === 1 ? '' : '/' . ($page - 1)) : null,
        'next_url'  => $page < $totalPages ? $baseUrl . '/' . ($page + 1) : null,
    ];
}
