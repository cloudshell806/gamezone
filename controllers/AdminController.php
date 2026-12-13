<?php
/**
 * =====================================================================
 *  GAMEZONE - Admin auth + dashboard controller
 *  File: controllers/AdminController.php
 * =====================================================================
 */

declare(strict_types=1);

class AdminController
{
    public static function loginForm(): void
    {
        render_standalone('admin/login', [
            'seo' => ['title' => 'Admin Login | ' . SITE_NAME, 'noindex' => true, 'description' => 'Admin control panel.'],
        ]);
    }

    public static function loginSubmit(): void
    {
        csrf_verify();

        if (!rate_limit_ok('admin_login', 5, 600)) {
            flash_set('error', 'Too many attempts. Try again in 10 minutes.');
            redirect(url('/admin/login'));
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $admin = $username !== '' ? Admin::findByUsername($username) : null;

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            error_log('[GameZone] Failed admin login for: ' . $username);
            flash_set('error', 'Invalid admin credentials.');
            redirect(url('/admin/login'));
        }

        create_admin_session($admin);
        Admin::touchLogin((int) $admin['id'], (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        rate_limit_reset('admin_login');

        redirect(url('/admin'));
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        flash_set('success', 'Logged out of the admin panel.');
        redirect(url('/admin/login'));
    }

    public static function dashboard(): void
    {
        $stats   = Admin::dashboardStats();
        $chart   = Admin::downloadsChart(14);
        $top     = Admin::topGames(5);
        $recent  = qAll(
            'SELECT r.created_at, r.rating, u.username, g.title, g.slug
               FROM reviews r JOIN users u ON u.id = r.user_id JOIN games g ON g.id = r.game_id
              ORDER BY r.created_at DESC LIMIT 6'
        );
        $latestGames = qAll(
            'SELECT title, slug, status, created_at, downloads FROM games ORDER BY created_at DESC LIMIT 6'
        );
        $maxChart = max(1, max(array_column($chart, 'count')));

        render_admin('admin/dashboard', [
            'seo'        => ['title' => 'Dashboard | GameZone Admin', 'noindex' => true],
            'stats'      => $stats,
            'chart'      => $chart,
            'maxChart'   => $maxChart,
            'top'        => $top,
            'recent'     => $recent,
            'latestGames'=> $latestGames,
            'pageTitle'  => 'Dashboard',
        ]);
    }

    /* --------------------------- My Account -------------------------- */

    public static function account(): void
    {
        $me  = current_admin();
        $row = qRow(
            'SELECT id, username, email, full_name, role, status,
                    last_login_at, last_login_ip, created_at
               FROM admins WHERE id = ?',
            [(int) ($me['id'] ?? 0)]
        );
        render_admin('admin/account', [
            'seo'       => ['title' => 'My Account | GameZone Admin', 'noindex' => true],
            'me'        => $row ?: ['role' => 'editor', 'username' => ''],
            'pageTitle' => 'My Account',
        ]);
    }

    public static function accountAction(): void
    {
        csrf_verify();
        $me     = current_admin();
        $id     = (int) ($me['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'profile') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $name  = trim((string) ($_POST['full_name'] ?? ''));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 100) {
                flash_set('error', 'Please enter a valid email address.');
                redirect(url('/admin/account'));
            }
            try {
                q('UPDATE admins SET email = ?, full_name = ? WHERE id = ?', [
                    $email, $name !== '' ? $name : null, $id,
                ]);
                flash_set('success', 'Profile updated.');
            } catch (Throwable $e) {
                flash_set('error', 'That email is already used by another admin account.');
            }
            redirect(url('/admin/account'));
        }

        if ($action === 'password') {
            $current = (string) ($_POST['current_password'] ?? '');
            $new     = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');

            $hash = (string) qVal('SELECT password_hash FROM admins WHERE id = ?', [$id]);
            if ($hash === '' || !verify_user_password($current, $hash)) {
                flash_set('error', 'Current password is incorrect.');
                redirect(url('/admin/account'));
            }
            if (strlen($new) < 8) {
                flash_set('error', 'New password must be at least 8 characters long.');
                redirect(url('/admin/account'));
            }
            if ($new !== $confirm) {
                flash_set('error', 'New passwords do not match.');
                redirect(url('/admin/account'));
            }
            q('UPDATE admins SET password_hash = ? WHERE id = ?', [
                password_hash($new, PASSWORD_DEFAULT, HASH_OPTIONS),
                $id,
            ]);
            session_regenerate_id(true); // new session id after credential change
            flash_set('success', 'Password changed. Use the new password from next login.');
            redirect(url('/admin/account'));
        }

        flash_set('error', 'Unknown action.');
        redirect(url('/admin/account'));
    }

    /* ------------------- Admin accounts (super admin) ---------------- */

    public static function admins(): void
    {
        $edit = null;
        $eid  = (int) ($_GET['edit'] ?? 0);
        if ($eid > 0) {
            $edit = qRow(
                'SELECT id, username, email, full_name, role, status, last_login_at
                   FROM admins WHERE id = ?', [$eid]
            );
        }
        render_admin('admin/admins/list', [
            'seo'       => ['title' => 'Admin Accounts | GameZone Admin', 'noindex' => true],
            'admins'    => Admin::all(),
            'edit'      => $edit,
            'pageTitle' => 'Admin Accounts',
        ]);
    }

    public static function adminAction(): void
    {
        csrf_verify();
        $action = (string) ($_POST['action'] ?? '');
        $me     = current_admin();
        $myId   = (int) ($me['id'] ?? 0);

        if ($action === 'create') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $email    = trim((string) ($_POST['email'] ?? ''));
            $name     = trim((string) ($_POST['full_name'] ?? ''));
            $pass     = (string) ($_POST['password'] ?? '');
            $role     = ($_POST['role'] ?? '') === 'super_admin' ? 'super_admin' : 'editor';

            if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
                flash_set('error', 'Username must be3-50 characters (letters, numbers, dot, underscore).');
                redirect(url('/admin/admins'));
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 100) {
                flash_set('error', 'Please enter a valid email address.');
                redirect(url('/admin/admins'));
            }
            if (strlen($pass) < 8) {
                flash_set('error', 'Password must be at least8 characters long.');
                redirect(url('/admin/admins'));
            }
            try {
                Admin::save([
                    'username'      => $username,
                    'email'         => $email,
                    'full_name'     => $name !== '' ? $name : null,
                    'role'          => $role,
                    'status'        => 1,
                    'password_hash' => password_hash($pass, PASSWORD_DEFAULT, HASH_OPTIONS),
                ]);
                flash_set('success', 'Admin account "' . $username . '" created.');
            } catch (Throwable $e) {
                flash_set('error', 'Username or email already exists.');
            }
            redirect(url('/admin/admins'));
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                flash_set('error', 'Invalid admin id.');
                redirect(url('/admin/admins'));
            }
            $email = trim((string) ($_POST['email'] ?? ''));
            $name  = trim((string) ($_POST['full_name'] ?? ''));
            $role  = ($_POST['role'] ?? '') === 'super_admin' ? 'super_admin' : 'editor';
            $status = isset($_POST['status']) ? 1 : 0;

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 100) {
                flash_set('error', 'Please enter a valid email address.');
                redirect(url('/admin/admins'));
            }

            // Never demote/disable the last active super admin (lockout guard).
            if ($id === $myId && ($role !== 'super_admin' || !$status)) {
                $supers = (int) qVal("SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND status = 1");
                if ($supers <= 1) {
                    flash_set('error', 'You are the last active super admin — promote another account first.');
                    redirect(url('/admin/admins'));
                }
            }
            if ($id !== $myId) {
                $target = qRow('SELECT role, status FROM admins WHERE id = ?', [$id]);
                if ($target && $target['role'] === 'super_admin' && ($role !== 'super_admin' || !$status)) {
                    $supers = (int) qVal("SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND status = 1");
                    if ($supers <= 1) {
                        flash_set('error', 'Cannot demote/disable the last active super admin.');
                        redirect(url('/admin/admins'));
                    }
                }
            }

            $d = ['email' => $email, 'full_name' => $name !== '' ? $name : null, 'role' => $role, 'status' => $status];
            $np = (string) ($_POST['new_password'] ?? '');
            if ($np !== '') {
                if (strlen($np) < 8) {
                    flash_set('error', 'New password must be at least8 characters long.');
                    redirect(url('/admin/admins'));
                }
                $d['password_hash'] = password_hash($np, PASSWORD_DEFAULT, HASH_OPTIONS);
            }
            try {
                Admin::save($d, $id);
                flash_set('success', $np !== ''
                    ? 'Admin updated — password reset. That account must re-login.'
                    : 'Admin updated.');
            } catch (Throwable $e) {
                flash_set('error', 'That email is already used by another admin.');
            }
            redirect(url('/admin/admins'));
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id === $myId) {
                flash_set('error', 'You cannot delete your own account.');
                redirect(url('/admin/admins'));
            }
            $target = $id > 0 ? qRow('SELECT role, status FROM admins WHERE id = ?', [$id]) : null;
            if (!$target) {
                flash_set('error', 'Admin not found.');
                redirect(url('/admin/admins'));
            }
            if ($target['role'] === 'super_admin' && (int) qVal("SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND status = 1") <= 1) {
                flash_set('error', 'Cannot delete the last active super admin.');
                redirect(url('/admin/admins'));
            }
            Admin::delete($id, $myId);
            flash_set('success', 'Admin account deleted.');
            redirect(url('/admin/admins'));
        }

        flash_set('error', 'Unknown action.');
        redirect(url('/admin/admins'));
    }
}
