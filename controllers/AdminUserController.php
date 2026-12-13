<?php
/**
 * =====================================================================
 *  GAMEZONE - Admin: user accounts management
 *  File: controllers/AdminUserController.php
 * =====================================================================
 */

declare(strict_types=1);

class AdminUserController
{
    public static function index(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $q    = trim((string) ($_GET['q'] ?? ''));
        $result = User::adminList($page, 15, $q);

        render_admin('admin/users/list', [
            'seo'       => ['title' => 'Users | GameZone Admin', 'noindex' => true],
            'result'    => $result,
            'q'         => $q,
            'pageTitle' => 'Manage Users',
        ]);
    }

    public static function handle(): void
    {
        csrf_verify();
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);
        $meId   = (int) (current_admin()['id'] ?? 0);

        if ($action === 'delete') {
            if ($id === $meId) {
                flash_set('error', 'You cannot delete your own account.');
            } else {
                User::deleteUser($id);
                flash_set('success', 'User deleted.');
            }
        } elseif (in_array($action, ['ban', 'activate'], true)) {
            if ($id === $meId) {
                flash_set('error', 'You cannot change your own status.');
            } else {
                User::setStatus($id, $action === 'activate' ? 1 : 0);
                flash_set('success', $action === 'ban' ? 'User banned.' : 'User activated.');
            }
        }
        redirect(url('/admin/users') . (($_GET['q'] ?? '') !== '' ? '?q=' . urlencode((string) $_GET['q']) : ''));
    }
}
