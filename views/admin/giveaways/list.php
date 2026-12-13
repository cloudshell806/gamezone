<?php
/**
 * GAMEZONE - Admin giveaways list. Expected: $items, $live
 */
$live = $live ?? 0;
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-gift-fill"></i> Giveaways (<?= count($items) ?> · <?= (int) $live ?> live)</h2>
    <div class="spacer" style="flex:1"></div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/giveaways/add')) ?>"><i class="bi bi-plus-lg"></i> New giveaway</a>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Game</th><th>Store</th><th>Regular price</th><th>Ends</th>
          <th>Claims</th><th>Source</th><th>Status</th><th style="width:140px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$items): ?>
          <tr><td colspan="8" class="muted center">No giveaways yet — add one manually.</td></tr>
        <?php endif; ?>
        <?php foreach ($items as $g):
          $isLive = (int) $g['status'] === 1
            && (!$g['start_date'] || strtotime($g['start_date']) <= time())
            && (!$g['end_date'] || strtotime($g['end_date']) > time());
        ?>
          <tr>
            <td>
              <strong><?= e($g['game_name']) ?></strong>
              <div class="muted" style="font-size:12px"><?= e(truncate_text($g['title'], 60)) ?></div>
            </td>
            <td><span class="badge badge-cyan"><?= e($g['store']) ?></span></td>
            <td><?= $g['regular_price'] ? '<s class="muted">' . e($g['regular_price']) . '</s>' : '—' ?></td>
            <td class="muted"><?= $g['end_date'] ? e(date('M j, Y H:i', strtotime($g['end_date']))) : 'no limit' ?></td>
            <td><?= (int) ($g['claims'] ?? 0) ?></td>
            <td><span class="badge badge-<?= $g['source'] === 'epic' ? 'purple' : 'amber' ?>"><?= e($g['source']) ?></span></td>
            <td><span class="badge badge-<?= $isLive ? 'green' : 'gray' ?>"><?= $isLive ? 'live' : ((int) $g['status'] === 1 ? 'scheduled' : 'hidden') ?></span></td>
            <td>
              <a class="btn btn-ghost btn-sm" href="<?= e($g['claim_url']) ?>" target="_blank" rel="noopener" title="Open store"><i class="bi bi-box-arrow-up-right"></i></a>
              <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/giveaways/edit?id=' . (int) $g['id'])) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
              <form class="inline-form" method="post" action="<?= e(url('/admin/giveaways/delete')) ?>" data-confirm="Delete this giveaway permanently?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);border-color:rgba(248,113,113,.4)" title="Delete"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
