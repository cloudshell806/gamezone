<?php
/** GAMEZONE - Forgot password (standalone). Expected: $seo */
$flashes = flash_get_all();
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= seo_head($seo ?? []) ?>
<link rel="icon" href="<?= e(url('/assets/images/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('/assets/css/tailwind.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/bootstrap-icons.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/main.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-shell">
  <a class="brand auth-brand" href="<?= e(url('/')) ?>"><span class="brand-text">Game<span class="accent">Zone</span></span></a>
  <div class="auth-card glass">
    <div class="auth-head">
      <span class="auth-icon"><i class="bi bi-key-fill"></i></span>
      <h1>Forgot password?</h1>
      <p class="muted">We will email you a secure reset link (valid 1 hour).</p>
    </div>

    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($f['message']) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('/forgot-password')) ?>" class="auth-form">
      <?= csrf_field() ?>
      <label class="field">
        <span>Account email</span>
        <div class="input-wrap">
          <i class="bi bi-envelope"></i>
          <input type="email" name="email" required autocomplete="email" placeholder="you@example.com">
        </div>
      </label>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Send reset link</button>
    </form>

    <p class="auth-alt"><a class="link" href="<?= e(url('/login')) ?>">← Back to login</a></p>
  </div>
</div>
<script>window.GZ_BASE = <?= json_encode(base_path()) ?>; window.GZ_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="<?= e(url('/assets/js/main.js')) ?>"></script>
<?= analytics_snippet() ?>
<?php adsterra_site_wide(); ?>
<?php consent_banner(); ?>
</body>
</html>
