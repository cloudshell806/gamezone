<?php
/**
 * =====================================================================
 *  GAMEZONE - Admin panel front controller
 *  File: admin/index.php
 *
 *  Routes (pretty URLs via .htaccess / router.php):
 *    /admin/login   /admin/logout   /admin (dashboard)
 *    /admin/games[/add|/edit|/delete]
 *    /admin/categories
 *    /admin/blog[/add|/edit|/delete]
 *    /admin/users   /admin/reviews  /admin/messages
 *    /admin/newsletter  /admin/ads  /admin/settings
 * =====================================================================
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$route  = trim((string) ($_GET['route'] ?? ''), '/');
$parts  = $route === '' ? [] : explode('/', $route);
$seg    = $parts[0] ?? '';

/* --------------------------- Auth gates ----------------------------- */

if ($seg !== 'login' && !is_admin_logged_in()) {
    redirect(url('/admin/login'));
}

/* --------------------- Role gate (super admin) ---------------------- */
// Editors run day-to-day content; site config, user management and
// ad HTML (an XSS vector) are reserved for super_admin accounts.
$superOnly = ['settings', 'users', 'ads', 'admins'];
if (in_array($seg, $superOnly, true) && !is_super_admin()) {
    flash_set('error', 'This section requires a super admin account.');
    redirect(url('/admin'));
}

/* ------------------------------ Login ------------------------------- */

if ($seg === 'login') {
    if ($method === 'POST') {
        AdminController::loginSubmit();
    }
    if (is_admin_logged_in()) {
        redirect(url('/admin'));
    }
    AdminController::loginForm();
}

if ($seg === 'logout') {
    AdminController::logout();
}

/* ---------------------------- Dashboard ----------------------------- */

if ($seg === '') {
    AdminController::dashboard();
}

/* ------------------------------ Games ------------------------------- */

if ($seg === 'games') {
    $action = $parts[1] ?? '';
    if ($method === 'POST' && $action === 'delete') {
        AdminGameController::delete();
    }
    if ($method === 'POST' && $action === 'save') {
        AdminGameController::save();
    }

    /* API import (TheGamesDB) */
    if ($action === 'import') {
        AdminImportController::page();
        return;
    }
    if ($action === 'import-search') {
        AdminImportController::search();
        return;
    }
    if ($method === 'POST' && $action === 'import-run') {
        AdminImportController::run();
        return;
    }
    if ($action === 'add') {
        AdminGameController::form();
        return;
    }
    if ($action === 'edit') {
        AdminGameController::form((int) ($_GET['id'] ?? 0));
        return;
    }
    if ($method === 'POST' && $action === '') {
        AdminGameController::save();   // quick status toggles from list
        return;
    }
    AdminGameController::index();
    return;
}

/* --------------------------- Categories ----------------------------- */

if ($seg === 'categories') {
    if ($method === 'POST') {
        AdminGameController::saveCategory();
    }
    AdminGameController::categories();
    return;
}

/* -------------------------------- Blog ------------------------------ */

if ($seg === 'blog') {
    $action = $parts[1] ?? '';
    if ($method === 'POST' && $action === 'delete') {
        AdminContentController::deletePost();
    }
    if ($method === 'POST' && $action === 'save') {
        AdminContentController::savePost();
    }
    if ($action === 'add') {
        AdminContentController::postForm();
        return;
    }
    if ($action === 'edit') {
        AdminContentController::postForm((int) ($_GET['id'] ?? 0));
        return;
    }
    AdminContentController::posts();
    return;
}

/* ------------------------------- Users ------------------------------ */

if ($seg === 'users') {
    if ($method === 'POST') {
        AdminUserController::handle();
    }
    AdminUserController::index();
    return;
}

/* ------------------------------ Reviews ----------------------------- */

if ($seg === 'reviews') {
    if ($method === 'POST') {
        AdminContentController::reviewAction();
    }
    AdminContentController::reviews();
    return;
}

/* ----------------------------- Messages ----------------------------- */

if ($seg === 'messages') {
    if ($method === 'POST') {
        AdminContentController::messageAction();
    }
    AdminContentController::messages();
    return;
}

/* ---------------------------- Newsletter ---------------------------- */

if ($seg === 'newsletter') {
    if ($method === 'POST') {
        AdminContentController::newsletterAction();
    }
    AdminContentController::newsletter();
    return;
}

/* -------------------------------- Ads ------------------------------- */

if ($seg === 'ads') {
    if ($method === 'POST') {
        AdminContentController::adAction();
    }
    AdminContentController::ads();
    return;
}

/* ----------------------------- Settings ----------------------------- */

if ($seg === 'settings') {
    if ($method === 'POST') {
        AdminContentController::saveSettings();
    }
    AdminContentController::settings();
    return;
}

/* ---------------------------- Giveaways ---------------------------- */

if ($seg === 'giveaways') {
    $action = $parts[1] ?? '';
    if ($method === 'POST' && $action === 'delete') {
        AdminGiveawayController::delete();
    }
    if ($method === 'POST' && $action === 'save') {
        AdminGiveawayController::save();
    }
    if ($action === 'add') {
        AdminGiveawayController::form();
        return;
    }
    if ($action === 'edit') {
        AdminGiveawayController::form((int) ($_GET['id'] ?? 0));
        return;
    }
    AdminGiveawayController::index();
    return;
}

/* --------------------------- Price alerts --------------------------- */

if ($seg === 'account') {
    if ($method === 'POST') {
        AdminController::accountAction();
    }
    AdminController::account();
    return;
}

if ($seg === 'admins') {
    if ($method === 'POST') {
        AdminController::adminAction();
    }
    AdminController::admins();
    return;
}

if ($seg === 'alerts') {
    if ($method === 'POST') {
        AdminGiveawayController::alertAction();
    }
    AdminGiveawayController::alerts();
    return;
}

/* ------------------------------ 404 --------------------------------- */

http_response_code(404);
render_admin('admin/404', ['seo' => ['title' => '404']]);
