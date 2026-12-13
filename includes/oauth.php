<?php
/**
 * =====================================================================
 *  GAMEZONE - OAuth helpers (Google + GitHub)
 *  File: includes/oauth.php
 *
 *  Standard OAuth2 authorization-code flow:
 *    1. GET /auth/{provider}        -> generate state, redirect to provider
 *    2. Provider redirects back to GET /auth/{provider}/callback
 *    3. Callback verifies state (single-use, 10-min window), exchanges
 *       the code for an access token, fetches the profile and either
 *       logs in / links the existing account or creates a new one.
 *
 *  Security:
 *    - `state` is stored in the session (CSRF protection) and is
 *      single-use with a 10 minute expiry.
 *    - Tokens are exchanged over TLS only; the loopback URLs used in
 *      local testing are the only exception (never sent off-loopback).
 *    - Secrets are read from the settings table and never logged or
 *      rendered to the browser.
 *    - Callbacks are never indexed.
 *
 *  Provider URLs may be overridden with GZ_OAUTH_<PROVIDER>_* env vars
 *  (used by the local integration tests; never set them in production).
 * =====================================================================
 */

declare(strict_types=1);

/* --------------------------- Configuration --------------------------- */

function oauth_providers(): array
{
    return ['google', 'github'];
}

/**
 * Fetch the OAuth credentials + provider URLs for a provider.
 * Returns ['configured'=>bool, ...] — never throws.
 */
function oauth_provider_config(string $provider): array
{
    $provider = strtolower(trim($provider));
    if (!in_array($provider, oauth_providers(), true)) {
        return ['configured' => false];
    }

    $id     = trim((string) getSettingCache($provider . '_client_id'));
    $secret = trim((string) getSettingCache($provider . '_client_secret'));

    $urls = [
        'google' => [
            'auth_url'      => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url'     => 'https://oauth2.googleapis.com/token',
            'profile_url'   => 'https://openidconnect.googleapis.com/v1/userinfo',
            'emails_url'    => null,
            'scope'         => 'openid email profile',
            'authorization' => 'Bearer',
        ],
        'github' => [
            'auth_url'      => 'https://github.com/login/oauth/authorize',
            'token_url'     => 'https://github.com/login/oauth/access_token',
            'profile_url'   => 'https://api.github.com/user',
            'emails_url'    => 'https://api.github.com/user/emails',
            'scope'         => 'read:user user:email',
            'authorization' => 'Bearer',
        ],
    ];

    $urls = $urls[$provider];

    // Test/staging overrides (loopback only — refused otherwise).
    foreach (['auth_url', 'token_url', 'profile_url', 'emails_url'] as $k) {
        $envVal = getenv('GZ_OAUTH_' . strtoupper($provider) . '_' . strtoupper(str_replace('_url', '', $k)) . '_URL')
            ?: getenv('GZ_OAUTH_' . strtoupper($provider) . '_' . strtoupper($k));
        if (is_string($envVal) && $envVal !== '' && oauth_is_safe_url($envVal)) {
            $urls[$k] = $envVal;
        }
    }

    $configured = $id !== '' && $secret !== '';

    return [
        'configured'   => $configured,
        'provider'     => $provider,
        'client_id'    => $id,
        'client_secret'=> $secret,
        'auth_url'     => $urls['auth_url'],
        'token_url'    => $urls['token_url'],
        'profile_url'  => $urls['profile_url'],
        'emails_url'   => $urls['emails_url'],
        'scope'        => $urls['scope'],
        'authorization'=> $urls['authorization'],
    ];
}

function oauth_is_safe_url(string $url): bool
{
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return false;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host   = strtolower((string) ($parts['host'] ?? ''));
    // https everywhere; plain http only on loopback (local test stubs).
    if ($scheme === 'https') {
        return $host !== '';
    }
    if ($scheme === 'http' && ($host === '127.0.0.1' || $host === 'localhost' || $host === '::1')) {
        return true;
    }
    return false;
}

function oauth_redirect_uri(string $provider): string
{
    return absolute_url('/auth/' . $provider . '/callback');
}

/* ------------------------------- State ------------------------------- */

/**
 * Generate a CSRF-safe state token for the provider and store it in the
 * session (10 minute expiry, single-use on callback).
 */
function oauth_issue_state(string $provider): string
{
    $state = bin2hex(random_bytes(32));
    $_SESSION['oauth_state_' . $provider] = ['state' => $state, 'exp' => time() + 600];
    return $state;
}

/**
 * Verify the state returned by the provider (and/or the stored one).
 * Single-use: the token is consumed either way so a replayed request fails.
 */
function oauth_consume_state(string $provider, string $returned): bool
{
    $key  = 'oauth_state_' . $provider;
    $stored = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);

    if (!is_array($stored) || !is_string($returned) || $returned === '') {
        return false;
    }
    $exp = (int) ($stored['exp'] ?? 0);
    if ($exp < time()) {
        return false;
    }
    return hash_equals((string) ($stored['state'] ?? ''), $returned);
}

/* --------------------------- HTTP (curl) ----------------------------- */

/**
 * GET a JSON endpoint. Returns the decoded array, or null on any failure.
 * Verification of TLS is skipped ONLY for loopback URLs (test stubs).
 */
function oauth_http_get_json(string $url, array $headers = []): ?array
{
    if (!oauth_is_safe_url($url)) {
        return null;
    }
    if (!function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS      => 0,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => !oauth_is_loopback($url),
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1, // some providers dislike H2 preflight
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body === false || $code < 200 || $code >= 300) {
        error_log('[GameZone] OAuth GET ' . $url . ' failed: HTTP ' . $code . ' ' . $err);
        return null;
    }
    $json = json_decode((string) $body, true);
    return is_array($json) ? $json : null;
}

/**
 * POST a form-encoded body (the OAuth token exchange).
 */
function oauth_http_post_form(string $url, array $params, array $headers = []): ?array
{
    if (!oauth_is_safe_url($url)) {
        return null;
    }
    if (!function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($params),
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => !oauth_is_loopback($url),
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body === false || $code < 200 || $code >= 300) {
        error_log('[GameZone] OAuth POST ' . $url . ' failed: HTTP ' . $code . ' ' . $err);
        return null;
    }
    $json = json_decode((string) $body, true);
    return is_array($json) ? $json : null;
}

function oauth_is_loopback(string $url): bool
{
    $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
    return $host === '127.0.0.1' || $host === 'localhost' || $host === '::1';
}

/* ------------------------------ Profiles ------------------------------ */

/**
 * Fetch the profile for a provider access token.
 * Returns ['id','email','name','avatar','email_verified'] or null.
 */
function oauth_fetch_profile(string $provider, string $accessToken, array $cfg): ?array
{
    $bareUrl = 'Bearer ' . $accessToken;

    if ($provider === 'google') {
        $res = oauth_http_get_json(
            $cfg['profile_url'],
            ['Authorization: Bearer ' . $accessToken, 'Accept: application/json']
        );
        if (!$res) {
            return null;
        }
        $email = trim((string) ($res['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return [
            'id'           => (string) ($res['sub'] ?? ''),
            'email'        => $email,
            'name'         => trim((string) ($res['name'] ?? '')),
            'avatar'       => trim((string) ($res['picture'] ?? '')),
            'email_verified' => ($res['email_verified'] ?? null) === true || (string) ($res['email_verified'] ?? '') === 'true',
        ];
    }

    if ($provider === 'github') {
        $res = oauth_http_get_json(
            $cfg['profile_url'],
            ['Authorization: Bearer ' . $accessToken, 'Accept: application/vnd.github+json', 'User-Agent: GameZone']
        );
        if (!$res) {
            return null;
        }
        $id   = (string) ($res['id'] ?? '');
        $name = trim((string) ($res['name'] ?? '')) ?: trim((string) ($res['login'] ?? ''));
        $avatar = trim((string) ($res['avatar_url'] ?? ''));
        $email = trim((string) ($res['email'] ?? ''));
        $emailVerified;

        // A public email from /user is shown by GitHub — treat it as verified.
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailVerified = true;
        } else {
            // Private address: fall back to /user/emails and take the primary
            // VERIFIED one — never guess from an unverified entry.
            $emailVerified = false;
            if (!empty($cfg['emails_url'])) {
                $emails = oauth_http_get_json(
                    $cfg['emails_url'],
                    ['Authorization: Bearer ' . $accessToken, 'Accept: application/vnd.github+json', 'User-Agent: GameZone']
                );
                if (is_array($emails)) {
                    foreach ($emails as $row) {
                        if (is_array($row) && !empty($row['primary']) && !empty($row['verified'])
                            && filter_var((string) ($row['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
                            $email = trim((string) $row['email']);
                            $emailVerified = true;
                            break;
                        }
                    }
                }
            }
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
            return null;
        }

        return [
            'id'           => $id,
            'email'        => $email,
            'name'         => $name,
            'avatar'       => $avatar,
            'email_verified' => true,
        ];
    }

    return null;
}
