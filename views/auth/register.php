<?php
/** GAMEZONE - Register page (standalone layout). Expected: $seo */
$flashes = flash_get_all();
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= seo_head($seo ?? []) ?>
<meta name="theme-color" content="#07090f">
<link rel="icon" href="<?= e(url('/assets/images/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('/assets/css/tailwind.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/bootstrap-icons.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/main.css')) ?>">
</head>
<body class="auth-body">

<div class="auth-shell">
  <a class="brand auth-brand" href="<?= e(url('/')) ?>">
    <span class="brand-text">Game<span class="accent">Zone</span></span>
  </a>

  <div class="auth-card glass">
    <div class="auth-head">
      <span class="auth-icon purple"><i class="bi bi-rocket-takeoff-fill"></i></span>
      <h1>Create your account</h1>
      <p class="muted">Wishlist games, track downloads, write reviews</p>
    </div>

    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($f['message']) ?></span></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('/register')) ?>" class="auth-form" id="registerForm">
      <?= csrf_field() ?>

      <label class="field">
        <span>Username</span>
        <div class="input-wrap">
          <i class="bi bi-person"></i>
          <input type="text" name="username" required minlength="3" maxlength="50"
                 pattern="[A-Za-z0-9_]+" title="Letters, numbers and underscore only"
                 autocomplete="username" placeholder="NeonGamer" value="<?= e($_POST['username'] ?? '') ?>">
        </div>
      </label>

      <label class="field">
        <span>Email</span>
        <div class="input-wrap">
          <i class="bi bi-envelope"></i>
          <input type="email" name="email" required maxlength="100"
                 autocomplete="email" placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
      </label>

      <label class="field">
        <span>Password</span>
        <div class="input-wrap">
          <i class="bi bi-lock"></i>
          <input type="password" name="password" id="regPassword" required minlength="8"
                 autocomplete="new-password" placeholder="Min 8 characters">
        </div>
        <span class="pw-strength" id="pwStrength" aria-live="polite"></span>
      </label>

      <label class="field">
        <span>Confirm password</span>
        <div class="input-wrap">
          <i class="bi bi-lock-fill"></i>
          <input type="password" name="password_confirm" required minlength="8"
                 autocomplete="new-password" placeholder="Repeat your password">
        </div>
      </label>

      <label class="check">
        <input type="checkbox" name="terms" required value="1">
        I agree to the <a class="link" href="<?= e(url('/contact')) ?>">terms</a> — I will only download games from official sources.
      </label>

      <button class="btn btn-purple btn-lg btn-block" type="submit">Create account</button>
    </form>

<?php $oauthNext = trim((string) ($next ?? '')); ?>
    <?php $oauth = $oauth ?? ['google' => false, 'github' => false]; ?>
    <?php if ($oauth['google'] || $oauth['github']): ?>
      <div class="oauth-divider"><span>or continue with</span></div>
      <div class="oauth-buttons">
        <?php if ($oauth['google']): ?>
          <a class="oauth-btn oauth-btn-google" href="<?= e(url('/auth/google' . ($oauthNext !== '' ? '?next=' . urlencode($oauthNext) : ''))) ?>"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.27-1.93-6.13-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.87 14.1c-.22-.66-.35-1.36-.35-2.1s.13-1.44.35-2.1V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.79-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.2 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.69 2.84c.86-2.6 3.27-4.52 6.13-4.52z"/></svg><span>Continue with Google</span></a>
        <?php endif; ?>
        <?php if ($oauth['github']): ?>
          <a class="oauth-btn oauth-btn-github" href="<?= e(url('/auth/github' . ($oauthNext !== '' ? '?next=' . urlencode($oauthNext) : ''))) ?>"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.386-1.333-1.756-1.333-1.756-1.089-.745.083-.728.083-.728 1.205.084 1.839 1.236 1.839 1.236 1.07 1.834 2.809 1.305 3.492.998.108-.776.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.534-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.958-.266 1.983-.399 3.003-.404 1.02.005 2.045.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.652.242 2.873.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.37.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/></svg><span>Continue with GitHub</span></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <p class="auth-alt">Already registered? <a class="link" href="<?= e(url('/login')) ?>">Log in</a></p>
  </div>

  <p class="muted small auth-foot"><a class="link" href="<?= e(url('/')) ?>">← Back to games</a></p>
</div>

<script>window.GZ_BASE = <?= json_encode(base_path()) ?>; window.GZ_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="<?= e(url('/assets/js/main.js')) ?>"></script>
<?= analytics_snippet() ?>
<?php adsterra_site_wide(); ?>
<?php consent_banner(); ?>
</body>
</html>
