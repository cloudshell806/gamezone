<?php
/** GAMEZONE - Admin reviews. Expected: $result, $status */
$mk = function (string $s) use ($status): string {
    return url('/admin/reviews') . ($s !== 'all' ? '?status=' . $s : '');
};
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-star-fill"></i> Reviews (<?= (int) $result['total'] ?>)</h2>
    <div class="spacer" style="flex:1"></div>
    <div class="filter-tabs">
      <?php foreach (['all' => 'All', 'approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $k => $label): ?>
        <a class="<?= $status === $k ? 'active' : '' ?>" href="<?= e($mk($k)) ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>User</th><th>Game</th><th>Rating</th><th>Review</th><th>Status</th><th>Date</th><th style="width:210px">Actions</th></tr></thead>
      <tbody>
        <?php if (!$result['items']): ?>
          <tr><td colspan="7" class="muted center">No reviews here.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['items'] as $r): ?>
          <tr>
            <td><strong><?= e($r['username']) ?></strong></td>
            <td><a class="link" href="<?= e(url('/games/' . $r['game_slug'])) ?>" target="_blank"><?= e($r['game_title']) ?></a></td>
            <td><span class="stars sm"><i class="bi bi-star-fill"></i> <?= (int) $r['rating'] ?></span></td>
            <td style="max-width:340px">
              <?php if ($r['title']): ?><strong style="font-size:.9rem"><?= e($r['title']) ?></strong><?php endif; ?>
              <div class="muted small"><?= e(mb_strimwidth($r['body'], 0, 140, '…')) ?></div>
            </td>
            <td><span class="badge badge-<?= $r['status'] === 'approved' ? 'green' : ($r['status'] === 'pending' ? 'amber' : 'red') ?>"><?= e($r['status']) ?></span></td>
            <td class="muted"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
            <td>
              <div class="toolbar">
                <?php if ($r['status'] !== 'approved'): ?>
                  <form class="inline-form" method="post" action="<?= e(url('/admin/reviews')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="game_id" value="<?= (int) $r['game_id'] ?>">
                    <input type="hidden" name="action" value="approved">
                    <button class="btn btn-ghost btn-sm" type="submit" title="Approve"><i class="bi bi-check-lg" style="color:var(--green)"></i></button>
                  </form>
                <?php endif; ?>
                <?php if ($r['status'] !== 'rejected'): ?>
                  <form class="inline-form" method="post" action="<?= e(url('/admin/reviews')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <input type="hidden" name="game_id" value="<?= (int) $r['game_id'] ?>">
                    <input type="hidden" name="action" value="rejected">
                    <button class="btn btn-ghost btn-sm" type="submit" title="Reject"><i class="bi bi-x-lg" style="color:var(--amber)"></i></button>
                  </form>
                <?php endif; ?>
                <form class="inline-form" method="post" action="<?= e(url('/admin/reviews')) ?>" data-confirm="Delete this review?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <input type="hidden" name="game_id" value="<?= (int) $r['game_id'] ?>">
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
$basePath = '/admin/reviews';
$query = array_filter(['status' => $status !== 'all' ? $status : '']);
require GAMEZONE_ROOT . '/views/partials/pagination.php';
