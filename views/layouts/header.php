<?php
/**
 * GAMEZONE - Public layout header (doctype, SEO head, navbar, alerts)
 * Variables expected: $seo (array), $content is echoed after this file.
 */
$user = current_user();
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= seo_head($seo ?? []) ?>
<meta name="theme-color" content="#07090f">
<link rel="icon" href="<?= e(url('/assets/images/favicon.svg')) ?>" type="image/svg+xml">
<link rel="manifest" href="<?= e(url('/manifest.json')) ?>">
<link rel="apple-touch-icon" href="<?= e(url('/assets/images/icons/apple-touch-icon.png')) ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="stylesheet" href="<?= e(url('/assets/css/tailwind.css')) ?>?v=<?= (int) @filemtime(GAMEZONE_ROOT . '/assets/css/tailwind.css') ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/bootstrap-icons.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/main.css')) ?>?v=<?= (int) @filemtime(GAMEZONE_ROOT . '/assets/css/main.css') ?>">
</head>
<body>

<a class="skip-link" href="#main">Skip to content</a>

<header class="navbar" id="topbar">
  <div class="container nav-inner">

    <a class="brand" href="<?= e(url('/')) ?>" aria-label="GameZone home">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 48 48" width="34" height="34" fill="none">
          <defs>
            <linearGradient id="gzg" x1="0" y1="0" x2="48" y2="48">
              <stop offset="0" stop-color="#39ff14"/><stop offset="1" stop-color="#a855f7"/>
            </linearGradient>
          </defs>
          <path d="M14 10h20c6 0 10 4.5 11 10.5l2.2 12.2C47.8 38.5 44 43 38.5 43c-3.6 0-6.4-2-8.5-4.6l-2.3-2.8h-13l-2.3 2.8C18.4 41 15.6 43 12 43 6.5 43 2.7 38.5 3.8 32.7L6 20.5C6.9 14.5 8.5 10 14 10z" fill="url(#gzg)" opacity=".92"/>
          <rect x="14" y="19" width="8" height="3" rx="1.5" fill="#07090f"/>
          <rect x="16.5" y="16.5" width="3" height="8" rx="1.5" fill="#07090f"/>
          <circle cx="31" cy="19.5" r="2" fill="#07090f"/>
          <circle cx="35" cy="23.5" r="2" fill="#07090f"/>
        </svg>
      </span>
      <span class="brand-text">Game<span class="accent">Zone</span></span>
    </a>

    <nav class="nav-links" id="navLinks" aria-label="Main navigation">
      <a href="<?= e(url('/')) ?>">Home</a>
      <a href="<?= e(url('/games')) ?>">Games</a>
      <a href="<?= e(url('/free-games')) ?>">🔥 Free</a>
      <a href="<?= e(url('/categories')) ?>">Categories</a>
      <a href="<?= e(url('/blog')) ?>">News</a>
      <a href="<?= e(url('/contact')) ?>">Contact</a>
      <?php if ($user): ?>
        <a href="<?= e(url('/profile')) ?>">Dashboard</a>
      <?php else: ?>
        <span class="mobile-auth-divider" aria-hidden="true"></span>
        <a class="mobile-auth-link" href="<?= e(url('/login')) ?>"><i class="bi bi-box-arrow-in-right"></i> Log in</a>
        <a class="mobile-auth-link mobile-signup" href="<?= e(url('/register')) ?>"><i class="bi bi-person-plus"></i> Sign up</a>
      <?php endif; ?>
    </nav>

    <div class="nav-actions">
      <form class="nav-search" role="search" action="<?= e(url('/search')) ?>" method="get">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" id="navSearchInput"
               placeholder="Search games..." autocomplete="off"
               value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search games">
        <div class="search-suggest" id="searchSuggest" hidden></div>
      </form>

      <button class="icon-btn" id="themeToggle" type="button"
              aria-label="Toggle light and dark theme" title="Toggle theme">
        <i class="bi bi-moon-stars-fill"></i>
      </button>

      <?php if ($user): ?>
        <div class="user-menu">
          <button class="user-btn" type="button" id="userMenuBtn" aria-haspopup="true" aria-expanded="false">
            <span class="avatar">
              <?= $user['avatar']
                  ? '<img src="' . e(url($user['avatar'])) . '" alt="">'
                  : '<i class="bi bi-person-fill"></i>' ?>
            </span>
            <span class="user-name"><?= e($user['username']) ?></span>
            <i class="bi bi-chevron-down small"></i>
          </button>
          <div class="dropdown" id="userDropdown">
            <a href="<?= e(url('/profile')) ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="<?= e(url('/profile')) ?>?tab=wishlist"><i class="bi bi-heart-fill"></i> Wishlist</a>
            <a href="<?= e(url('/profile')) ?>?tab=history"><i class="bi bi-clock-history"></i> Downloads</a>
            <a href="<?= e(url('/profile')) ?>?tab=settings"><i class="bi bi-gear"></i> Settings</a>
            <hr>
            <a class="danger" href="<?= e(url('/logout')) ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
          </div>
        </div>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/login')) ?>">Log in</a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/register')) ?>">Sign up</a>
      <?php endif; ?>

      <button class="icon-btn nav-burger" id="navBurger" type="button"
              aria-label="Open menu" aria-expanded="false">
        <i class="bi bi-list"></i>
      </button>
    </div>
  </div>
</header>

<?php $flashes = flash_get_all(); if ($flashes): ?>
<div class="flash-stack" id="flashStack">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="status">
      <i class="bi <?= e(['success' => 'bi-check-circle-fill', 'error' => 'bi-x-octagon-fill', 'warning' => 'bi-exclamation-triangle-fill', 'info' => 'bi-info-circle-fill'][$f['type']] ?? 'bi-info-circle-fill') ?>"></i>
      <span><?= e($f['message']) ?></span>
      <button class="alert-close" type="button" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php adsterra('header'); // top banner slot ?>
<main id="main">
