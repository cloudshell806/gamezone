<?php
/**
 * GAMEZONE admin - Admin accounts (super_admin only).
 * Expects: $admins (all rows), $edit (row being edited or null).
 */
$edit = $edit ?? null;
$selfId = (int) (current_admin()['id'] ?? 0);
?>
<?php if (!$edit): ?>
<section class="form-section">
  <h2><i class="bi bi-person-plus-fill"></i> Add admin</h2>
  <form class="admin-form" method="post" action="<?= e(url('/admin/admins')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div class="form-grid3">
      <label class="field"><span>Username</span>
        <input type="text" name="username" required maxlength="50"
               pattern="[A-Za-z0-9_.]{3,50}" placeholder="e.g. lead.editor">
      </label>
      <label class="field"><span>Email</span>
        <input type="email" name="email" required maxlength="100">
      </label>
      <label class="field"><span>Full name</span>
        <input type="text" name="full_name" maxlength="100" placeholder="Optional">
      </label>
      <label class="field"><span>Password (min8 chars)</span>
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
      </label>
      <label class="field"><span>Role</span>
        <select name="role">
          <option value="editor">Editor — content only</option>
          <option value="super_admin">Super admin — full control</option>
        </select>
      </label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Create admin</button>
    </div>
  </form>
</section>
<?php else: ?>
<section class="form-section">
  <h2><i class="bi bi-pencil-fill"></i> Edit: <?= e($edit['username']) ?></h2>
  <form class="admin-form" method="post" action="<?= e(url('/admin/admins')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
    <div class="form-grid3">
      <label class="field"><span>Username (read-only)</span>
        <input type="text" value="<?= e($edit['username']) ?>" disabled>
      </label>
      <label class="field"><span>Email</span>
        <input type="email" name="email" required maxlength="100"
               value="<?= e($edit['email']) ?>">
      </label>
      <label class="field"><span>Full name</span>
        <input type="text" name="full_name" maxlength="100"
               value="<?= e($edit['full_name'] ?? '') ?>">
      </label>
      <label class="field"><span>Role</span>
        <select name="role" <?= ((int) $edit['id'] === $selfId) ? 'data-self="1"' : '' ?>>
          <option value="editor" <?= ($edit['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Editor</option>
          <option value="super_admin" <?= ($edit['role'] ?? '') === 'super_admin' ? 'selected' : '' ?>>Super admin</option>
        </select>
      </label>
      <label class="field"><span>Status</span>
        <label style="display:flex;gap:8px;align-items:center;margin-top:.5rem">
          <input type="checkbox" name="status" <?= (int) ($edit['status'] ?? 1) === 1 ? 'checked' : '' ?>>
          Active (can log in)
        </label>
      </label>
      <label class="field"><span>Set new password (optional)</span>
        <input type="password" name="new_password" minlength="8" autocomplete="new-password"
               placeholder="Leave empty to keep current">
      </label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save changes</button>
      <a class="btn btn-ghost" href="<?= e(url('/admin/admins')) ?>">Cancel</a>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="form-section">
  <h2><i class="bi bi-shield-lock-fill"></i> All admin accounts (<?= count($admins) ?>)</h2>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>#</th><th>Username</th><th>Email</th><th>Name</th>
          <th>Role</th><th>Status</th><th>Last login</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($admins as $a): ?>
        <tr>
          <td><?= (int) $a['id'] ?></td>
          <td><strong><?= e($a['username']) ?></strong>
            <?php if ((int) $a['id'] === $selfId): ?><span class="badge badge-green">you</span><?php endif; ?>
          </td>
          <td><?= e($a['email']) ?></td>
          <td><?= e($a['full_name'] ?? '—') ?></td>
          <td>
            <span class="badge <?= ($a['role'] ?? '') === 'super_admin' ? 'badge-purple' : 'badge-amber' ?>">
              <?= ($a['role'] ?? '') === 'super_admin' ? 'super admin' : 'editor' ?>
            </span>
          </td>
          <td>
            <span class="badge <?= (int) $a['status'] === 1 ? 'badge-green' : 'badge-red' ?>">
              <?= (int) $a['status'] === 1 ? 'active' : 'disabled' ?>
            </span>
          </td>
          <td><?= e(!empty($a['last_login_at']) ? date('M j, g:i A', strtotime((string) $a['last_login_at'])) : 'never') ?></td>
          <td>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/admins?edit=' . (int) $a['id'])) ?>">
              <i class="bi bi-pencil"></i> Edit
            </a>
            <?php if ((int) $a['id'] !== $selfId): ?>
            <form method="post" action="<?= e(url('/admin/admins')) ?>" style="display:inline"
                  onsubmit="return confirm('Delete admin <?= e($a['username']) ?>?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <button class="btn btn-ghost btn-sm" type="submit" style="color:#ff4d6d">
                <i class="bi bi-trash"></i> Delete
              </button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="muted" style="margin-top:.7rem">
    <i class="bi bi-info-circle"></i>
    The last active super admin can never be demoted or deleted (lockout guard).
    Editors can manage content but cannot touch settings, users, ads or this page.
  </p>
</section>
