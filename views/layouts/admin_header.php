<?php
/**
 * GAMEZONE - Admin layout header.
 * Expected: $pageTitle, $seo; content echoed after.
 */
$admin = current_admin();
$path  = $_GET['route'] ?? '';
$unreadMessages = (int) qVal('SELECT COUNT(*) FROM contact_messages WHERE status = "new"');
$pendingReviews = (int) qVal('SELECT COUNT(*) FROM reviews WHERE status = "pending"');
$pendingAlerts  = PriceAlert::pendingCount();

$nav = [
    ''            => ['icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
    'games'       => ['icon' => 'bi-controller',   'label' => 'Games'],
    'categories'  => ['icon' => 'bi-tags-fill',    'label' => 'Categories'],
    'blog'        => ['icon' => 'bi-newspaper',    'label' => 'Blog'],
    'reviews'     => ['icon' => 'bi-star-fill',    'label' => 'Reviews',  'badge' => $pendingReviews],
    'users'       => ['icon' => 'bi-people-fill',  'label' => 'Users'],
    'messages'    => ['icon' => 'bi-envelope-fill','label' => 'Messages', 'badge' => $unreadMessages],
    'newsletter'  => ['icon' => 'bi-mailbox',      'label' => 'Newsletter'],
    'giveaways'   => ['icon' => 'bi-gift-fill',    'label' => 'Giveaways'],
    'alerts'      => ['icon' => 'bi-bell-fill',    'label' => 'Price Alerts', 'badge' => $pendingAlerts],
    'ads'         => ['icon' => 'bi-badge-ad',     'label' => 'Ads'],
];
if (is_super_admin()) {
    $nav['admins'] = ['icon' => 'bi-shield-lock-fill', 'label' => 'Admins'];
}
$nav['settings'] = ['icon' => 'bi-gear-fill', 'label' => 'Settings & SEO'];
$nav['account']  = ['icon' => 'bi-person-circle', 'label' => 'My Account'];
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Admin') ?> | GameZone Admin</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= e(url('/assets/images/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('/assets/css/tailwind.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/bootstrap-icons.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/main.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/admin.css')) ?>">
</head>
<body>
<div class="admin-shell">

  <aside class="admin-side" id="adminSide">
    <a class="brand" href="<?= e(url('/admin')) ?>">
      <span class="brand-text">Game<span class="accent">Zone</span></span>
      <span class="badge badge-purple" style="margin-left:.4rem">Admin</span>
    </a>

    <span class="side-label">Main</span>
    <?php foreach ($nav as $key => $item): ?>
      <?php if ($key === 'users' && ($admin['role'] ?? '') !== 'super_admin') continue; ?>
      <?php $active = ($path === $key) || ($key !== '' && str_starts_with($path, $key)); ?>
      <a class="side-link <?= $active ? 'active' : '' ?>" href="<?= e(url('/admin' . ($key !== '' ? '/' . $key : ''))) ?>">
        <i class="bi <?= e($item['icon']) ?>"></i> <?= e($item['label']) ?>
        <?php if (!empty($item['badge'])): ?><span class="count"><?= (int) $item['badge'] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>

    <hr>
    <a class="side-link" href="<?= e(url('/')) ?>" target="_blank"><i class="bi bi-globe"></i> View site</a>
    <a class="side-link" href="<?= e(url('/logout')) ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <button class="icon-btn admin-burger" id="adminBurger" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
      <h1><?= e($pageTitle ?? 'Admin') ?></h1>
      <div class="spacer"></div>
      <span class="muted small"><i class="bi bi-person-circle"></i>
        <?= e($admin['full_name'] ?? $admin['username'] ?? 'Admin') ?>
        <span class="badge badge-green"><?= e(ucfirst($admin['role'] ?? 'admin')) ?></span>
      </span>
      <button class="icon-btn" id="themeToggle" aria-label="Toggle theme"><i class="bi bi-moon-stars-fill"></i></button>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/logout')) ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </header>

    <div class="admin-body">
      <?php foreach (flash_get_all() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>">
          <i class="bi <?= e(['success' => 'bi-check-circle-fill', 'error' => 'bi-x-octagon-fill', 'warning' => 'bi-exclamation-triangle-fill'][$f['type']] ?? 'bi-info-circle-fill') ?>"></i>
          <span><?= e($f['message']) ?></span>
          <button class="alert-close" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button>
        </div>
      <?php endforeach; ?>
