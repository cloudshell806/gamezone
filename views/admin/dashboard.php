<?php
/** GAMEZONE - Admin dashboard. Expected: $stats, $chart, $maxChart, $top, $recent, $latestGames */
?>
<div class="dash-stats">
  <div class="dash-stat"><i class="bi bi-controller"></i><strong><?= (int) $stats['games'] ?></strong><span>Total games (<?= (int) $stats['published'] ?> published)</span></div>
  <div class="dash-stat purple"><i class="bi bi-download"></i><strong><?= e(short_number((int) $stats['downloads'])) ?></strong><span>Downloads all-time</span></div>
  <div class="dash-stat cyan"><i class="bi bi-eye"></i><strong><?= e(short_number((int) $stats['views'])) ?></strong><span>Page views</span></div>
  <div class="dash-stat pink"><i class="bi bi-people"></i><strong><?= (int) $stats['users'] ?></strong><span>Registered users</span></div>
  <div class="dash-stat"><i class="bi bi-star-fill"></i><strong><?= (int) $stats['reviews'] ?></strong><span>Reviews (<?= (int) $stats['pending_rev'] ?> pending)</span></div>
  <div class="dash-stat purple"><i class="bi bi-envelope"></i><strong><?= (int) $stats['messages'] ?></strong><span>Unread messages</span></div>
  <div class="dash-stat cyan"><i class="bi bi-mailbox"></i><strong><?= (int) $stats['subscribers'] ?></strong><span>Newsletter subscribers</span></div>
  <div class="dash-stat pink"><i class="bi bi-newspaper"></i><strong><?= (int) $stats['blog'] ?></strong><span>Blog posts</span></div>
</div>

<div class="dash-grid">
  <section class="admin-panel">
    <div class="admin-panel-head">
      <h2><i class="bi bi-graph-up-arrow"></i> Downloads - last 14 days</h2>
      <div class="spacer" style="flex:1"></div>
      <span class="muted small">Logged downloads from user history</span>
    </div>
    <div class="admin-panel-body">
      <div class="chart">
        <?php foreach ($chart as $d): ?>
          <div class="bar-col" title="<?= e($d['date']) ?>: <?= (int) $d['count'] ?>">
            <b><?= $d['count'] ?: '' ?></b>
            <span class="bar" style="height: <?= max(4, (int) round($d['count'] / $maxChart * 100)) ?>%"></span>
            <small><?= e(substr($d['date'], 5)) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="admin-panel">
    <div class="admin-panel-head"><h2><i class="bi bi-trophy-fill"></i> Top games by downloads</h2></div>
    <div class="admin-panel-body" style="padding-top:.6rem">
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>#</th><th>Game</th><th>Downloads</th><th>Rating</th></tr></thead>
          <tbody>
            <?php foreach ($top as $i => $g): ?>
              <tr>
                <td><strong><?= $i + 1 ?></strong></td>
                <td><a class="link" href="<?= e(url('/admin/games/edit?id=' . (int) qVal('SELECT id FROM games WHERE slug = ?', [$g['slug']]))) ?>"><?= e($g['title']) ?></a></td>
                <td><?= e(short_number((int) $g['downloads'])) ?></td>
                <td><span class="stars sm"><i class="bi bi-star-fill"></i> <?= number_format((float) $g['avg_rating'], 1) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<div class="dash-grid">
  <section class="admin-panel">
    <div class="admin-panel-head">
      <h2><i class="bi bi-clock-history"></i> Latest games</h2>
      <div style="flex:1"></div>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/games/add')) ?>"><i class="bi bi-plus-lg"></i> Add game</a>
    </div>
    <div class="admin-panel-body" style="padding-top:.6rem">
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Title</th><th>Status</th><th>Added</th><th>Downloads</th></tr></thead>
          <tbody>
            <?php foreach ($latestGames as $g): ?>
              <tr>
                <td><a class="link" href="<?= e(url('/admin/games/edit?id=' . (int) qVal('SELECT id FROM games WHERE slug = ?', [$g['slug']]))) ?>"><?= e($g['title']) ?></a></td>
                <td><span class="badge badge-<?= $g['status'] === 'published' ? 'green' : 'amber' ?>"><?= e($g['status']) ?></span></td>
                <td class="muted"><?= e(date('M j, Y', strtotime($g['created_at']))) ?></td>
                <td><?= e(short_number((int) $g['downloads'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <section class="admin-panel">
    <div class="admin-panel-head">
      <h2><i class="bi bi-star-fill"></i> Recent reviews</h2>
      <div style="flex:1"></div>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/reviews')) ?>">All reviews</a>
    </div>
    <div class="admin-panel-body" style="padding-top:.6rem">
      <?php if (!$recent): ?>
        <p class="muted">No reviews yet.</p>
      <?php endif; ?>
      <div class="mini-list">
        <?php foreach ($recent as $r): ?>
          <div class="mini-card">
            <span class="avatar"><i class="bi bi-person-fill"></i></span>
            <span>
              <strong><?= e($r['username']) ?> <span class="stars sm"><i class="bi bi-star-fill"></i> <?= (int) $r['rating'] ?></span></strong>
              <small><?= e($r['title'] ?: 'on ' . $r['title']) ?> · <?= e(date('M j', strtotime($r['created_at']))) ?></small>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</div>
