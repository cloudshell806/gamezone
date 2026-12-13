<?php
/**
 * GAMEZONE admin - My Account (profile + password change).
 * Expects: $me (admin row incl. last_login_at / last_login_ip).
 */
$me = $me ?? [];
$roleLabel = ($me['role'] ?? '') === 'super_admin' ? 'Super Admin' : 'Editor';
$roleClass = ($me['role'] ?? '') === 'super_admin' ? 'badge-purple' : 'badge-green';
?>
<section class="form-section">
  <h2><i class="bi bi-person-circle"></i> Account overview</h2>
  <div class="form-grid3">
    <div class="field"><span>Username</span>
      <strong><?= e($me['username'] ?? '') ?></strong>
    </div>
    <div class="field"><span>Role</span>
      <span class="badge <?= e($roleClass) ?>"><?= e($roleLabel) ?></span>
      <?= ($me['role'] ?? '') === 'super_admin'
          ? '<small class="muted"> — full control: settings, users, ads, admin accounts</small>' : '' ?>
    </div>
    <div class="field"><span>Member since</span>
      <strong><?= e(!empty($me['created_at']) ? date('M j, Y', strtotime((string) $me['created_at'])) : '—') ?></strong>
    </div>
    <div class="field"><span>Last login</span>
      <strong><?= e(!empty($me['last_login_at']) ? date('M j, Y g:i A', strtotime((string) $me['last_login_at'])) : '—') ?></strong>
    </div>
    <div class="field"><span>Last login IP</span>
      <strong><?= e($me['last_login_ip'] ?? '—') ?></strong>
    </div>
  </div>
</section>

<section class="form-section">
  <h2><i class="bi bi-pencil-square"></i> Profile</h2>
  <form class="admin-form" method="post" action="<?= e(url('/admin/account')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="profile">
    <div class="form-grid3">
      <label class="field"><span>Email address</span>
        <input type="email" name="email" required maxlength="100"
               value="<?= e($me['email'] ?? '') ?>">
      </label>
      <label class="field"><span>Full name</span>
        <input type="text" name="full_name" maxlength="100"
               value="<?= e($me['full_name'] ?? '') ?>" placeholder="Optional">
      </label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save profile</button>
    </div>
  </form>
</section>

<section class="form-section">
  <h2><i class="bi bi-key-fill"></i> Change password</h2>
  <p class="muted" style="margin-bottom:.8rem">
    Your current password is required. After changing it, use the new password
    at the next login — other open sessions should log in again too.
  </p>
  <form class="admin-form" method="post" action="<?= e(url('/admin/account')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="password">
    <div class="form-grid3">
      <label class="field"><span>Current password</span>
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <label class="field"><span>New password (min8 chars)</span>
        <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
      </label>
      <label class="field"><span>Confirm new password</span>
        <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
      </label>
    </div>
    <div class="form-actions">
      <button class="btn btn-purple" type="submit">Change password</button>
    </div>
  </form>
</section>
