<?php
/** GAMEZONE - Admin blog list. Expected: $result */
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-newspaper"></i> Blog posts (<?= (int) $result['total'] ?>)</h2>
    <div class="spacer" style="flex:1"></div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/blog/add')) ?>"><i class="bi bi-plus-lg"></i> New post</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>Author</th><th>Status</th><th>Views</th><th>Published</th><th style="width:130px">Actions</th></tr></thead>
      <tbody>
        <?php if (!$result['items']): ?>
          <tr><td colspan="6" class="muted center">No posts yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['items'] as $p): ?>
          <tr>
            <td>
              <a class="link" href="<?= e(url('/admin/blog/edit?id=' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a>
              <small class="muted" style="display:block">/blog/<?= e($p['slug']) ?></small>
              <?php if ((int) ($p['is_sponsored'] ?? 0) === 1): ?>
                <span class="badge badge-amber" style="margin-top:.35rem"><i class="bi bi-award"></i> Sponsored</span>
              <?php endif; ?>
            </td>
            <td class="muted"><?= e($p['author_name'] ?? '—') ?></td>
            <td><span class="badge badge-<?= $p['status'] === 'published' ? 'green' : 'amber' ?>"><?= e($p['status']) ?></span></td>
            <td><?= e(short_number((int) $p['views'])) ?></td>
            <td class="muted"><?= $p['published_at'] ? e(date('M j, Y', strtotime($p['published_at']))) : '—' ?></td>
            <td>
              <div class="toolbar">
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/blog/edit?id=' . (int) $p['id'])) ?>"><i class="bi bi-pencil"></i></a>
                <form class="inline-form" method="post" action="<?= e(url('/admin/blog/delete')) ?>" data-confirm="Delete this post?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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
$basePath = '/admin/blog';
$query = [];
require GAMEZONE_ROOT . '/views/partials/pagination.php';
