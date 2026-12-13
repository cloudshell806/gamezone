<?php
/**
 * =====================================================================
 *  GAMEZONE - OAuth controller (Google + GitHub social login)
 *  File: controllers/OAuthController.php
 *
 *  Standard OAuth2 authorization-code flow.
 *    GET /auth/{provider}          -> redirect to the provider
 *    GET /auth/{provider}/callback -> verify state, exchange code, log in
 *
 *  Security:
 *    - Single-use, 10-minute state token stored in the session
 *    - TLS-only token exchange (loopback allowed for local test stubs)
 *    - Email-verified account linking (never auto-create a shadow account)
 *    - Suspended accounts are blocked
 *    - Session regenerated on login (same as password login)
 * =====================================================================
 */

declare(strict_types=1);

class OAuthController
{
    /* ------------------------------ Start ---------------------------- */

    public static function start(string $provider): void
    {
        if (!in_array($provider, oauth_providers(), true)) {
            http_response_code(404);
            exit;
        }

        if (is_logged_in()) {
            redirect(url('/profile'));
        }

        if (!rate_limit_ok('oauth', 10, 600)) {
            flash_set('error', 'Too many attempts. Please wait and try again.');
            redirect(url('/login'));
        }

        $cfg = oauth_provider_config($provider);
        if (!$cfg['configured']) {
            flash_set(
                'warning',
                ucfirst($provider) . ' sign-in is not configured yet. Please use your email and password instead.'
            );
            redirect(url('/login'));
        }

        $state = oauth_issue_state($provider);
        $_SESSION['oauth_next_' . $provider] = self::safeNext((string) ($_GET['next'] ?? ''), '/profile');

        $q = [
            'client_id'    => $cfg['client_id'],
            'redirect_uri' => oauth_redirect_uri($provider),
            'response_type'=> 'code',
            'scope'        => $cfg['scope'],
            'state'        => $state,
        ];
        if ($provider === 'google') {
            $q['prompt'] = 'select_account'; // always show the account chooser
        }

        redirect($cfg['auth_url'] . '?' . http_build_query($q));
    }

    public static function startGoogle(): void
    {
        self::start('google');
    }

    public static function startGitHub(): void
    {
        self::start('github');
    }

    /* ---------------------------- Callback ---------------------------- */

    public static function callback(string $provider): void
    {
        if (!in_array($provider, oauth_providers(), true)) {
            http_response_code(404);
            exit;
        }

        $next = (string) ($_SESSION['oauth_next_' . $provider] ?? '');
        unset($_SESSION['oauth_next_' . $provider]);

        if (!rate_limit_ok('oauth', 10, 600)) {
            flash_set('error', 'Too many attempts. Please wait and try again.');
            redirect(url('/login'));
        }

        // Provider error (user cancelled / declined).
        if (trim((string) ($_GET['error'] ?? '')) !== '') {
            flash_set('warning', 'Login cancelled or denied by ' . ucfirst($provider) . '. Please try again.');
            redirect(url('/login'));
        }

        $state = (string) ($_GET['state'] ?? '');
        $code  = (string) ($_GET['code'] ?? '');

        // Single-use, 10-minute, session-bound state — this is the CSRF guard.
        if (!oauth_consume_state($provider, $state)) {
            flash_set('error', 'Invalid or expired login request. Please try again.');
            redirect(url('/login'));
        }

        $cfg = oauth_provider_config($provider);
        if (!$cfg['configured']) {
            flash_set('error', ucfirst($provider) . ' sign-in is not configured. Please use your email and password.');
            redirect(url('/login'));
        }
        if ($code === '') {
            flash_set('error', 'The provider did not return a login code. Please try again.');
            redirect(url('/login'));
        }

        // 1) Exchange the code for an access token (TLS only).
        $token = oauth_http_post_form($cfg['token_url'], [
            'client_id'     => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'code'          => $code,
            'redirect_uri'  => oauth_redirect_uri($provider),
        ], [
            'Accept'               => 'application/json',
            'Content-Type'         => 'application/x-www-form-urlencoded',
            'User-Agent'           => 'GameZone/1.0',
            'X-GitHub-OAuth-Scope' => $cfg['scope'],
        ]);

        $accessToken = is_array($token) ? trim((string) ($token['access_token'] ?? '')) : '';
        if ($accessToken === '') {
            flash_set('error', 'Could not verify your ' . ucfirst($provider) . ' identity. Please try again.');
            redirect(url('/login'));
        }

        // 2) Fetch the profile.
        $profile = oauth_fetch_profile($provider, $accessToken, $cfg);
        $email   = $profile['email'] ?? '';
        if (!$profile || ($profile['id'] ?? '') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Could not read your ' . ucfirst($provider) . ' profile. Check that you allowed email access, then try again.');
            redirect(url('/login'));
        }
        if (empty($profile['email_verified'])) {
            flash_set('error', 'Your ' . ucfirst($provider) . ' email is not verified. Please verify it there first.');
            redirect(url('/login'));
        }

        // 3) Resolve the account — never create a shadow account for an
        //    existing email: link it instead.
        $user = User::findByOAuth($provider, $profile['id']);
        if (!$user) {
            $user = User::findByEmail($email);
            if ($user) {
                User::linkOAuth((int) $user['id'], $provider, $profile['id']);
                $user = User::findByEmail($email);
            }
        }
        if (!$user) {
            $base = $profile['name'] ?: strstr($email, '@', true) ?: 'user';
            $username = User::uniqueUsername($base);
            $id = User::createOAuth($provider, $profile['id'], $username, $email);
            $user = User::findById($id);
        }

        if (!$user) {
            flash_set('error', 'Could not create your account. Please contact support.');
            redirect(url('/login'));
        }

        if ((int) $user['status'] !== 1) {
            flash_set('error', 'This account has been suspended. Contact support@gamezone.example');
            redirect(url('/login'));
        }

        // 4) Log in (session regenerated, login throttled, last_login set).
        create_user_session($user);
        User::touchLogin((int) $user['id']);

        flash_set('success', 'Welcome, ' . $user['username'] . '! (signed in with ' . ucfirst($provider) . ')');
        redirect(self::safeNext($next, '/profile'));
    }

    public static function callbackGoogle(): void
    {
        self::callback('google');
    }

    public static function callbackGitHub(): void
    {
        self::callback('github');
    }

    /* ----------------------------- Helpers ---------------------------- */

    /**
     * Open-redirect guard: allow only clean internal paths.
     * Same rules as the password login flow.
     */
    private static function safeNext(string $next, string $fallback): string
    {
        if ($next !== ''
            && str_starts_with($next, '/')
            && !str_starts_with($next, '//')
            && !str_contains($next, '\\')
            && !preg_match('/[\x00-\x1f\x7f]/', $next)) {
            return $next;
        }
        return $fallback;
    }
}
