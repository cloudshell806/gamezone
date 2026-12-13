<?php
/** GAMEZONE - Reset password (standalone). Expected: $seo, $token */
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
      <span class="auth-icon purple"><i class="bi bi-shield-lock-fill"></i></span>
      <h1>Set a new password</h1>
      <p class="muted">Choose a strong password you have not used before.</p>
    </div>

    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($f['message']) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('/reset-password')) ?>" class="auth-form">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
      <label class="field">
        <span>New password</span>
        <div class="input-wrap"><i class="bi bi-lock"></i>
          <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Min 8 characters">
        </div>
      </label>
      <label class="field">
        <span>Confirm new password</span>
        <div class="input-wrap"><i class="bi bi-lock-fill"></i>
          <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="Repeat password">
        </div>
      </label>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Update password</button>
    </form>
  </div>
</div>
<script>window.GZ_BASE = <?= json_encode(base_path()) ?>; window.GZ_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="<?= e(url('/assets/js/main.js')) ?>"></script>
<?= analytics_snippet() ?>
<?php adsterra_site_wide(); ?>
<?php consent_banner(); ?>
</body>
</html>
