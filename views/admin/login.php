<?php
/** GAMEZONE - Admin login (standalone). Expected: $seo */
$flashes = flash_get_all();
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login | GameZone</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= e(url('/assets/images/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('/assets/css/bootstrap-icons.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/main.css')) ?>">
</head>
<body class="admin-login-body">

<div class="auth-shell">
  <a class="brand auth-brand" href="<?= e(url('/')) ?>">
    <span class="brand-text">Game<span class="accent">Zone</span></span>
    <span class="badge badge-purple">Admin</span>
  </a>

  <div class="auth-card glass">
    <div class="auth-head">
      <span class="auth-icon purple"><i class="bi bi-shield-lock-fill"></i></span>
      <h1>Control Panel</h1>
      <p class="muted">Authorized personnel only</p>
    </div>

    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($f['message']) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('/admin/login')) ?>" class="auth-form">
      <?= csrf_field() ?>
      <label class="field"><span>Username</span>
        <div class="input-wrap"><i class="bi bi-person"></i>
          <input type="text" name="username" required autofocus autocomplete="username" placeholder="admin">
        </div>
      </label>
      <label class="field"><span>Password</span>
        <div class="input-wrap"><i class="bi bi-lock"></i>
          <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        </div>
      </label>
      <button class="btn btn-purple btn-lg btn-block" type="submit"><i class="bi bi-box-arrow-in-right"></i> Log in</button>
    </form>

    <?php if (defined('DEBUG_MODE') && DEBUG_MODE): ?>
      <p class="auth-alt">Demo: <code>admin / Admin@GameZone123</code></p>
    <?php endif; ?>
  </div>

  <p class="muted small auth-foot"><a class="link" href="<?= e(url('/')) ?>">← Back to site</a></p>
</div>
</body>
</html>
