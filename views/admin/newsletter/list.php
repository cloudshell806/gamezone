<?php
/** GAMEZONE - Admin newsletter. Expected: $result */
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-mailbox"></i> Subscribers (<?= (int) $result['total'] ?>)</h2>
    <div class="spacer" style="flex:1"></div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/newsletter')) ?>?export=csv"><i class="bi bi-download"></i> Export CSV</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Email</th><th>Status</th><th>Subscribed</th><th>Unsubscribed</th><th style="width:90px"></th></tr></thead>
      <tbody>
        <?php if (!$result['items']): ?>
          <tr><td colspan="5" class="muted center">No subscribers yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['items'] as $s): ?>
          <tr>
            <td><strong><?= e($s['email']) ?></strong></td>
            <td><span class="badge badge-<?= $s['status'] === 'active' ? 'green' : 'amber' ?>"><?= e($s['status']) ?></span></td>
            <td class="muted"><?= e(date('M j, Y', strtotime($s['subscribed_at']))) ?></td>
            <td class="muted"><?= $s['unsubscribed_at'] ? e(date('M j, Y', strtotime($s['unsubscribed_at']))) : '—' ?></td>
            <td>
              <form class="inline-form" method="post" action="<?= e(url('/admin/newsletter')) ?>" data-confirm="Remove this subscriber?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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

<?php
$basePath = '/admin/newsletter';
$query = [];
require GAMEZONE_ROOT . '/views/partials/pagination.php';
