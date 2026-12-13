<?php
/**
 * =====================================================================
 *  GAMEZONE - CSRF protection
 *  File: includes/csrf.php
 *  Every state-changing (POST) form must include csrf_field() and is
 *  validated by csrf_verify() before any write happens.
 * =====================================================================
 */

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION[CSRF_TOKEN_KEY])) {
        $_SESSION[CSRF_TOKEN_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_KEY];
}

/**
 * Render a hidden input for use inside <form>.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Validate the token on a POST request; aborts with 403 on failure.
 */
function csrf_verify(): void
{
    $sent   = $_POST['_csrf'] ?? '';
    $known  = $_SESSION[CSRF_TOKEN_KEY] ?? '';

    if (!is_string($sent) || $sent === '' || $known === '' || !hash_equals($known, $sent)) {
        http_response_code(403);
        echo '<!doctype html><meta charset="utf-8"><title>403 - Forbidden</title>'
           . '<div style="font-family:sans-serif;text-align:center;padding:60px">'
           . '<h1>403 Forbidden</h1><p>Invalid or expired security token. '
           . '<a href="javascript:history.back()">Go back</a> and try again.</p></div>';
        exit;
    }
}

/**
 * For JSON API endpoints.
 */
function csrf_verify_api(): void
{
    $sent  = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $known = $_SESSION[CSRF_TOKEN_KEY] ?? '';
    if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
}
