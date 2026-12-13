<?php
/**
 * =====================================================================
 *  GAMEZONE - Authentication controller
 *  (register / login / logout / forgot password / email verification)
 *  File: controllers/AuthController.php
 *
 *  Security: password_hash(), CSRF tokens, login rate limiting,
 *  prepared statements, session regeneration on login.
 * =====================================================================
 */

declare(strict_types=1);

class AuthController
{
    private static function authSeo(string $title, string $desc, string $path = '/login'): array
    {
        return [
            'title'       => $title . ' | ' . SITE_NAME,
            'description' => $desc,
            'path'        => $path,
            'noindex'     => true,
        ];
    }

    private static function oauthStatus(): array
    {
        return [
            'google' => trim((string) getSettingCache('google_client_id')) !== ''
                && trim((string) getSettingCache('google_client_secret')) !== '',
            'github' => trim((string) getSettingCache('github_client_id')) !== ''
                && trim((string) getSettingCache('github_client_secret')) !== '',
        ];
    }

    /* ------------------------------ Login ---------------------------- */

    public static function loginForm(): void
    {
        if (is_logged_in()) {
            redirect(url('/profile'));
        }
        render_standalone('auth/login', [
            'seo'   => self::authSeo('Login', 'Log in to GameZone to manage your wishlist, downloads and reviews.'),
            'next'  => (string) ($_GET['next'] ?? ''),
            'oauth' => self::oauthStatus(),
        ]);
    }

    public static function loginSubmit(): void
    {
        csrf_verify();

        if (!login_attempt_allowed()) {
            flash_set('error', 'Too many attempts. Please wait 10 minutes and try again.');
            redirect(url('/login'));
        }

        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password   = (string) ($_POST['password'] ?? '');
        $next       = (string) ($_POST['next'] ?? '');

        if ($identifier === '' || $password === '') {
            flash_set('error', 'Please fill in both fields.');
            redirect(url('/login'));
        }

        $user = str_contains($identifier, '@')
            ? User::findByEmail($identifier)
            : User::findByUsername($identifier);

        // OAuth-only accounts have no password — they authenticate via
        // Google/GitHub, so a password attempt is always invalid.
        $hash = (string) ($user['password_hash'] ?? '');
        if (!$user || $hash === '' || !password_verify($password, $hash)) {
            flash_set('error', 'Invalid credentials. Please try again.');
            redirect(url('/login'));
        }
        if ((int) $user['status'] !== 1) {
            flash_set('error', 'This account has been suspended. Contact support@gamezone.example');
            redirect(url('/login'));
        }

        // Rehash if the algorithm strength changed.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT, HASH_OPTIONS)) {
            User::resetPassword((int) $user['id'], $password);
        }

        create_user_session($user);
        User::touchLogin((int) $user['id']);

        flash_set('success', 'Welcome back, ' . $user['username'] . '!');
        // Open-redirect guard: allow only clean internal paths.
        // Rejects "//host", "/\host" (browsers normalize \ to /), control
        // chars (tabs/newlines get stripped by URL parsers) and absolutes.
        $nextOk = $next !== ''
            && str_starts_with($next, '/')
            && !str_starts_with($next, '//')
            && !str_contains($next, '\\')
            && !preg_match('/[\x00-\x1f\x7f]/', $next);
        if ($nextOk) {
            redirect($next);
        }
        redirect(url('/profile'));
    }

    /* ----------------------------- Register -------------------------- */

    public static function registerForm(): void
    {
        if (is_logged_in()) {
            redirect(url('/profile'));
        }
        if (getSettingCache('registration_enabled', '1') !== '1') {
            flash_set('warning', 'Registration is currently disabled.');
            redirect(url('/login'));
        }
        render_standalone('auth/register', [
            'seo'   => self::authSeo('Create Account', 'Join GameZone to build a wishlist, track downloads and review games.', '/register'),
            'next'  => (string) ($_GET['next'] ?? ''),
            'oauth' => self::oauthStatus(),
        ]);
    }

    public static function registerSubmit(): void
    {
        csrf_verify();

        if (getSettingCache('registration_enabled', '1') !== '1') {
            flash_set('warning', 'Registration is currently disabled.');
            redirect(url('/login'));
        }
        if (!rate_limit_ok('register', 5, 600)) {
            flash_set('error', 'Too many attempts. Please try again later.');
            redirect(url('/register'));
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');

        // Validation
        if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
            flash_set('error', 'Username must be 3-50 characters (letters, numbers, underscore).');
            redirect(url('/register'));
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 100) {
            flash_set('error', 'Please enter a valid email address.');
            redirect(url('/register'));
        }
        if (strlen($password) < 8) {
            flash_set('error', 'Password must be at least 8 characters long.');
            redirect(url('/register'));
        }
        if ($password !== $confirm) {
            flash_set('error', 'Passwords do not match.');
            redirect(url('/register'));
        }
        if (User::findByUsername($username)) {
            flash_set('error', 'That username is already taken.');
            redirect(url('/register'));
        }
        if (User::findByEmail($email)) {
            flash_set('error', 'An account with that email already exists.');
            redirect(url('/register'));
        }

        $id = User::create($username, $email, $password);

        // Auto-login after registration (email verification is optional to browse).
        $user = User::findById($id);
        create_user_session($user);

        // Verification email (token lives in users.verify_token).
        $vtoken = (string) qVal('SELECT verify_token FROM users WHERE id = ?', [$id]);
        if ($vtoken !== '') {
            $vlink = absolute_url('/verify-email') . '?token=' . $vtoken;
            send_email(
                $email,
                'Verify your ' . (defined('SITE_NAME') ? SITE_NAME : 'GameZone') . ' account',
                email_template(
                    'Confirm your email address',
                    '<p>Welcome aboard! Click the button below to verify <strong>'
                    . htmlspecialchars($email, ENT_QUOTES) . '</strong> and unlock downloads, wishlist and reviews.</p>',
                    $vlink,
                    'Verify my email'
                )
            );
        }
        flash_set('success', 'Account created! Check your email for the verification link.');
        redirect(url('/profile'));
    }

    /* ------------------------------ Logout --------------------------- */

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        flash_set('success', 'You have been logged out.');
        redirect(url('/'));
    }

    /* ------------------------- Forgot password ----------------------- */

    public static function forgotForm(): void
    {
        render_standalone('auth/forgot', [
            'seo' => self::authSeo('Forgot Password', 'Reset your GameZone account password securely.'),
        ]);
    }

    public static function forgotSubmit(): void
    {
        csrf_verify();
        if (!rate_limit_ok('forgot', 5, 600)) {
            flash_set('error', 'Too many requests. Please try again later.');
            redirect(url('/forgot-password'));
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $user  = filter_var($email, FILTER_VALIDATE_EMAIL) ? User::findByEmail($email) : null;

        // Always show the same message to avoid account enumeration.
        $done = 'If that email exists, a password reset link has been sent.';

        if ($user) {
            $token   = bin2hex(random_bytes(24));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            User::setResetToken($email, $token, $expires);

            $link = absolute_url('/reset-password') . '?token=' . $token;
            error_log('[GameZone] Password reset link for ' . $email . ': ' . $link); // backup trail
            send_email(
                $email,
                'Reset your ' . (defined('SITE_NAME') ? SITE_NAME : 'GameZone') . ' password',
                email_template(
                    'Password reset requested',
                    '<p>We received a request to reset the password for <strong>'
                    . htmlspecialchars($email, ENT_QUOTES)
                    . '</strong>. The link below is valid for <strong>1 hour</strong> and can be used once.</p>',
                    $link,
                    'Choose a new password'
                )
            );
        }

        flash_set('success', $done);
        redirect(url('/forgot-password'));
    }

    /* --------------------------- Reset form -------------------------- */

    public static function resetForm(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $user  = $token !== '' ? User::findByResetToken($token) : null;

        if (!$user) {
            flash_set('error', 'This reset link is invalid or has expired.');
            redirect(url('/forgot-password'));
        }

        render_standalone('auth/reset', [
            'seo'   => self::authSeo('Reset Password', 'Choose a new password for your GameZone account.'),
            'token' => $token,
        ]);
    }

    public static function resetSubmit(): void
    {
        csrf_verify();

        $token    = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');
        $user     = User::findByResetToken($token);

        if (!$user) {
            flash_set('error', 'This reset link is invalid or has expired.');
            redirect(url('/forgot-password'));
        }
        if (strlen($password) < 8) {
            flash_set('error', 'Password must be at least 8 characters long.');
            redirect(url('/reset-password') . '?token=' . urlencode($token));
        }
        if ($password !== $confirm) {
            flash_set('error', 'Passwords do not match.');
            redirect(url('/reset-password') . '?token=' . urlencode($token));
        }

        User::resetPassword((int) $user['id'], $password);
        flash_set('success', 'Password updated! You can log in now.');
        redirect(url('/login'));
    }

    /* ------------------------ Email verification --------------------- */

    public static function verifyNotice(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if ($token !== '' && is_logged_in()) {
            $me = current_user();
            $row = qRow('SELECT id FROM users WHERE id = ? AND verify_token = ?', [$me['id'], $token]);
            if ($row) {
                User::markVerified((int) $me['id']);
                flash_set('success', 'Email verified successfully!');
                redirect(url('/profile'));
            }
        }
        flash_set('warning', 'Open the verification link from your email while logged in.');
        redirect(url('/profile'));
    }
}
