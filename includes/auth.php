<?php
/**
 * =====================================================================
 *  GAMEZONE - Authentication helpers (users + admins)
 *  File: includes/auth.php
 *  Passwords use PHP password_hash() (bcrypt) and are never stored or
 *  logged in plain text. Sessions are regenerated on privilege change.
 * =====================================================================
 */

declare(strict_types=1);

/* ------------------------------ Users -------------------------------- */

function current_user(): ?array
{
    static $cached = false;
    static $user = null;
    if ($cached) {
        return $user;
    }
    $cached = true;

    $uid = $_SESSION['user_id'] ?? null;
    if (!$uid) {
        return null;
    }

    $user = qRow(
        'SELECT id, username, email, avatar, bio, email_verified, status, created_at
           FROM users WHERE id = ? AND status = 1',
        [$uid]
    );
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash_set('warning', 'Please log in to continue.');
        redirect(url('/login') . '?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    }
}

/**
 * Simple per-session login throttle (brute-force mitigation).
 */
function login_attempt_allowed(): bool
{
    return rate_limit_ok('login', LOGIN_MAX_ATTEMPTS, LOGIN_WINDOW_SECONDS);
}

function verify_user_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

function create_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_name']  = $user['username'];
    rate_limit_reset('login');
}

/* ------------------------------ Admins ------------------------------- */

function current_admin(): ?array
{
    static $cached = false;
    static $admin = null;
    if ($cached) {
        return $admin;
    }
    $cached = true;

    $aid = $_SESSION['admin_id'] ?? null;
    if (!$aid) {
        return null;
    }

    $admin = qRow(
        'SELECT id, username, email, full_name, role, status
           FROM admins WHERE id = ? AND status = 1',
        [$aid]
    );
    if (!$admin) {
        unset($_SESSION['admin_id']);
    }
    return $admin;
}

function is_admin_logged_in(): bool
{
    return current_admin() !== null;
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        redirect(url('/admin/login'));
    }
}

function is_super_admin(): bool
{
    return (current_admin()['role'] ?? '') === 'super_admin';
}

function create_admin_session(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']   = (int) $admin['id'];
    $_SESSION['admin_name'] = $admin['username'];
    $_SESSION['admin_role'] = $admin['role'];
    rate_limit_reset('admin_login');
}
