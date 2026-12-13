<?php
/**
 * =====================================================================
 *  GAMEZONE - Router for PHP's built-in web server (development only)
 *  Usage:  php -S 0.0.0.0:8080 router.php
 *  Production on Apache/XAMPP uses .htaccess instead.
 * =====================================================================
 */

declare(strict_types=1);

$uri     = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$root    = __DIR__;
$script  = $_SERVER['SCRIPT_NAME'] ?? '/';

// ── Deny internal directories (never web-executable) ───────────────
$blockedPrefixes = [
    '/config/', '/includes/', '/models/', '/controllers/',
    '/database/', '/tools/', '/storage/', '/node_modules/',
];
foreach ($blockedPrefixes as $prefix) {
    if ($uri === rtrim($prefix, '/') || str_starts_with($uri, $prefix)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

// Serve real files (assets, uploads...) directly. robots.txt & sitemap.xml
// are dynamic (domain-aware) and routed through index.php.
$file = $root . $uri;
if ($uri !== '/' && is_file($file)) {
    $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $base = basename($file);

    // Never expose dumps, logs, env files or internal config sources.
    $blockedExts  = ['sql', 'log', 'env', 'ini', 'sh', 'bak', 'git'];
    $blockedFiles = [
        '.htaccess', '.htpasswd', '.gitignore', '.gitattributes',
        'router.php', 'package.json', 'package-lock.json',
        'tailwind.config.js', 'composer.json', 'composer.lock',
    ];
    if (in_array($ext, $blockedExts, true) || in_array($base, $blockedFiles, true)) {
        http_response_code(403);
        exit('Forbidden');
    }
    return false; // let the built-in server stream the file
}

// Admin panel entry.
if ($uri === '/admin' || str_starts_with($uri, '/admin/')) {
    $sub = ltrim(substr($uri, strlen('/admin')), '/');
    $_GET['route'] = $sub;
    require $root . '/admin/index.php';
    return true;
}

// REST API entry.
if ($uri === '/api' || str_starts_with($uri, '/api/')) {
    $sub = ltrim(substr($uri, strlen('/api')), '/');
    $_GET['route'] = $sub;
    require $root . '/api/index.php';
    return true;
}

// Everything else goes through the front controller.
require $root . '/index.php';
return true;
