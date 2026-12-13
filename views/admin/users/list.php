<?php
/** GAMEZONE - Admin users list. Expected: $result, $q */
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-people-fill"></i> Users (<?= (int) $result['total'] ?>)</h2>
    <div class="spacer" style="flex:1"></div>
    <form class="search-form" method="get" action="<?= e(url('/admin/users')) ?>">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search username or email...">
      <button class="btn btn-ghost btn-sm" type="submit"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>User</th><th>Email</th><th>Verified</th><th>Status</th><th>Last login</th><th>Joined</th><th style="width:170px">Actions</th></tr></thead>
      <tbody>
        <?php if (!$result['items']): ?>
          <tr><td colspan="7" class="muted center">No users found.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['items'] as $u): ?>
          <tr>
            <td><strong><?= e($u['username']) ?></strong></td>
            <td class="muted"><?= e($u['email']) ?></td>
            <td><?= (int) $u['email_verified'] === 1
                ? '<span class="badge badge-green">yes</span>'
                : '<span class="badge badge-amber">no</span>' ?></td>
            <td><?= (int) $u['status'] === 1
                ? '<span class="badge badge-green">active</span>'
                : '<span class="badge badge-red">banned</span>' ?></td>
            <td class="muted"><?= $u['last_login_at'] ? e(date('M j, Y g:i A', strtotime($u['last_login_at']))) : 'Never' ?></td>
            <td class="muted"><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
            <td>
              <div class="toolbar">
                <form class="inline-form" method="post" action="<?= e(url('/admin/users')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <input type="hidden" name="action" value="<?= (int) $u['status'] === 1 ? 'ban' : 'activate' ?>">
                  <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('<?= (int) $u['status'] === 1 ? 'Ban this user?' : 'Activate this user?' ?>')">
                    <i class="bi <?= (int) $u['status'] === 1 ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                    <?= (int) $u['status'] === 1 ? 'Ban' : 'Activate' ?>
                  </button>
                </form>
                <form class="inline-form" method="post" action="<?= e(url('/admin/users')) ?>" data-confirm="Permanently delete this user and all their reviews/wishlist/history?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);border-color:rgba(248,113,113,.4)"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$basePath = '/admin/users';
$query = array_filter(['q' => $q]);
require GAMEZONE_ROOT . '/views/partials/pagination.php';
