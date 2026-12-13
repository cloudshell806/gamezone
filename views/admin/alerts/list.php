<?php
/**
 * GAMEZONE - Admin price alerts inbox. Expected: $items, $pending
 */
$items   = $items ?? [];
$pending = $pending ?? 0;
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-bell-fill"></i> Price Alerts (<?= count($items) ?> · <?= (int) $pending ?> pending)</h2>
    <div class="spacer" style="flex:1"></div>
    <form class="inline-form" method="post" action="<?= e(url('/admin/alerts')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="export">
      <button class="btn btn-ghost btn-sm" type="submit"><i class="bi bi-download"></i> Export CSV</button>
    </form>
    <?php if ($pending): ?>
      <form class="inline-form" method="post" action="<?= e(url('/admin/alerts')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="notify_all">
        <button class="btn btn-primary btn-sm" type="submit" data-confirm="Mark ALL pending alerts as notified?">
          <i class="bi bi-check2-all"></i> Mark all notified
        </button>
      </form>
    <?php endif; ?>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Requested game</th><th>Email</th><th>User</th><th>Status</th><th>Requested</th><th style="width:150px"></th></tr>
      </thead>
      <tbody>
        <?php if (!$items): ?>
          <tr><td colspan="6" class="muted center">No alerts yet — visitors can request them from the Free Games Hub.</td></tr>
        <?php endif; ?>
        <?php foreach ($items as $a): ?>
          <tr>
            <td><strong><?= e($a['game_title']) ?></strong></td>
            <td class="muted"><?= e($a['email'] ?? '—') ?></td>
            <td class="muted"><?= e($a['username'] ?? 'guest') ?></td>
            <td><span class="badge badge-<?= $a['status'] == 1 ? 'amber' : 'green' ?>"><?= $a['status'] == 1 ? 'pending' : 'notified' ?></span></td>
            <td class="muted"><?= e(date('M j, Y H:i', strtotime($a['created_at']))) ?></td>
            <td>
              <?php if ($a['status'] == 1): ?>
                <form class="inline-form" method="post" action="<?= e(url('/admin/alerts')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                  <input type="hidden" name="action" value="notify">
                  <button class="btn btn-ghost btn-sm" type="submit" title="Mark as notified"><i class="bi bi-envelope-check"></i></button>
                </form>
              <?php endif; ?>
              <form class="inline-form" method="post" action="<?= e(url('/admin/alerts')) ?>" data-confirm="Delete this alert?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);border-color:rgba(248,113,113,.4)"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
