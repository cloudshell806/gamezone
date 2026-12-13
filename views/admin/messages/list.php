<?php
/** GAMEZONE - Admin contact messages. Expected: $result, $status */
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-envelope-fill"></i> Messages (<?= (int) $result['total'] ?>)</h2>
    <div class="spacer" style="flex:1"></div>
    <div class="filter-tabs">
      <?php foreach (['all' => 'All', 'new' => 'New', 'read' => 'Read', 'replied' => 'Replied'] as $k => $label): ?>
        <a class="<?= $status === $k ? 'active' : '' ?>"
           href="<?= e(url('/admin/messages') . ($k !== 'all' ? '?status=' . $k : '')) ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>From</th><th>Subject</th><th>Message</th><th>Status</th><th>Received</th><th style="width:190px">Actions</th></tr></thead>
      <tbody>
        <?php if (!$result['items']): ?>
          <tr><td colspan="6" class="muted center">No messages.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['items'] as $m): ?>
          <tr>
            <td>
              <strong><?= e($m['name']) ?></strong>
              <small class="muted" style="display:block"><?= e($m['email']) ?></small>
            </td>
            <td><?= e($m['subject']) ?></td>
            <td style="max-width:360px"><div class="muted small"><?= e(mb_strimwidth($m['message'], 0, 160, '…')) ?></div></td>
            <td><span class="badge badge-<?= $m['status'] === 'new' ? 'amber' : ($m['status'] === 'replied' ? 'green' : 'purple') ?>"><?= e($m['status']) ?></span></td>
            <td class="muted"><?= e(date('M j, Y g:i A', strtotime($m['created_at']))) ?></td>
            <td>
              <div class="toolbar">
                <a class="btn btn-ghost btn-sm" href="mailto:<?= e($m['email']) ?>?subject=Re: <?= e($m['subject']) ?>" title="Reply via email"><i class="bi bi-reply"></i></a>
                <?php if ($m['status'] !== 'replied'): ?>
                  <form class="inline-form" method="post" action="<?= e(url('/admin/messages')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <input type="hidden" name="action" value="<?= $m['status'] === 'new' ? 'read' : 'replied' ?>">
                    <button class="btn btn-ghost btn-sm" type="submit" title="Mark <?= $m['status'] === 'new' ? 'read' : 'replied' ?>">
                      <i class="bi bi-check2"></i>
                    </button>
                  </form>
                <?php endif; ?>
                <form class="inline-form" method="post" action="<?= e(url('/admin/messages')) ?>" data-confirm="Delete this message?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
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
$basePath = '/admin/messages';
$query = array_filter(['status' => $status !== 'all' ? $status : '']);
require GAMEZONE_ROOT . '/views/partials/pagination.php';
