<?php
/** GAMEZONE - Admin games list. Expected: $result, $status, $q */
$mk = function (array $over) use ($status, $q): string {
    $p = array_filter(['status' => $over['status'] ?? $status, 'q' => $over['q'] ?? $q, 'page' => $over['page'] ?? 1]);
    if (($p['status'] ?? '') === 'all') unset($p['status']);
    if (($p['q'] ?? '') === '') unset($p['q']);
    if (($p['page'] ?? 1) == 1) unset($p['page']);
    $qs = http_build_query($p);
    return url('/admin/games') . ($qs ? '?' . $qs : '');
};
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-controller"></i> Games (<?= (int) $result['total'] ?>)</h2>
    <div class="spacer" style="flex:1"></div>
    <form class="search-form" method="get" action="<?= e(url('/admin/games')) ?>">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, developer...">
      <button class="btn btn-ghost btn-sm" type="submit"><i class="bi bi-search"></i></button>
    </form>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/games/import')) ?>"><i class="bi bi-cloud-download"></i> Import from API</a>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/games/add')) ?>"><i class="bi bi-plus-lg"></i> Add game</a>
  </div>

  <div class="admin-panel-body" style="padding-bottom:0">
    <div class="filter-tabs">
      <?php foreach (['all' => 'All', 'published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $k => $label): ?>
        <a class="<?= $status === $k ? 'active' : '' ?>" href="<?= e($mk(['status' => $k])) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="table-wrap" style="padding-top:1rem">
    <table class="table">
      <thead>
        <tr>
          <th>Game</th><th>Platforms</th><th>Status</th><th>Rating</th>
          <th>Downloads</th><th>Views</th><th style="width:190px">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$result['items']): ?>
          <tr><td colspan="7" class="muted center">No games match this filter.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['items'] as $g): ?>
          <tr>
            <td>
              <div class="table-game">
                <img src="<?= e(url($g['banner'])) ?>" alt="" loading="lazy">
                <span>
                  <a class="link" href="<?= e(url('/admin/games/edit?id=' . (int) $g['id'])) ?>"><?= e($g['title']) ?></a>
                  <small class="muted" style="display:block">/games/<?= e($g['slug']) ?></small>
                </span>
              </div>
            </td>
            <td><span class="muted small"><?= e(str_replace(',', ' · ', $g['platforms'])) ?></span></td>
            <td><span class="badge badge-<?= $g['status'] === 'published' ? 'green' : ($g['status'] === 'draft' ? 'amber' : 'red') ?>"><?= e($g['status']) ?></span></td>
            <td><span class="stars sm"><i class="bi bi-star-fill"></i> <?= number_format((float) $g['avg_rating'], 1) ?></span></td>
            <td><?= e(short_number((int) $g['downloads'])) ?></td>
            <td><?= e(short_number((int) $g['views'])) ?></td>
            <td>
              <div class="toolbar">
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/games/' . $g['slug'])) ?>" target="_blank" title="View"><i class="bi bi-eye"></i></a>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/games/edit?id=' . (int) $g['id'])) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                <form class="inline-form" method="post" action="<?= e(url('/admin/games/delete')) ?>" data-confirm="Delete <?= e($g['title']) ?> and ALL its data?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                  <button class="btn btn-ghost btn-sm" type="submit" title="Delete" style="color:var(--red);border-color:rgba(248,113,113,.4)"><i class="bi bi-trash"></i></button>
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
$basePath = '/admin/games';
$query = array_filter(['status' => $status !== 'all' ? $status : '', 'q' => $q]);
require GAMEZONE_ROOT . '/views/partials/pagination.php';
