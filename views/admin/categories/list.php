<?php
/** GAMEZONE - Admin categories. Expected: $categories */
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-tags-fill"></i> Categories (<?= count($categories) ?>)</h2>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Name</th><th>Slug</th><th>Icon</th><th>Games</th><th>Status</th><th style="width:70px"></th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td>
              <span class="chip small" style="--cat: <?= e($c['color'] ?: '#39ff14') ?>">
                <i class="bi <?= e($c['icon'] ?: 'bi-joystick') ?>"></i> <?= e($c['name']) ?>
              </span>
            </td>
            <td class="muted">/category/<?= e($c['slug']) ?></td>
            <td class="muted small"><?= e($c['icon']) ?></td>
            <td><?= (int) $c['game_count'] ?></td>
            <td><span class="badge badge-<?= ((int) $c['status'] === 1) ? 'green' : 'amber' ?>"><?= (int) $c['status'] === 1 ? 'active' : 'hidden' ?></span></td>
            <td>
              <button class="btn btn-ghost btn-sm" type="button" onclick="editCat(this)"
                      data-id="<?= (int) $c['id'] ?>"
                      data-name="<?= e($c['name']) ?>"
                      data-slug="<?= e($c['slug']) ?>"
                      data-desc="<?= e($c['description'] ?? '') ?>"
                      data-icon="<?= e($c['icon'] ?? '') ?>"
                      data-color="<?= e($c['color'] ?? '') ?>"
                      data-sort="<?= (int) $c['sort_order'] ?>"
                      data-status="<?= (int) $c['status'] ?>"
                      data-meta-title="<?= e($c['meta_title'] ?? '') ?>"
                      data-meta-desc="<?= e($c['meta_description'] ?? '') ?>"><i class="bi bi-pencil"></i></button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="form-section" id="catFormSection" style="margin-top:1.2rem">
  <h3><i class="bi bi-plus-circle-fill"></i> <span id="catFormTitle">Add category</span></h3>
  <form class="admin-form" method="post" action="<?= e(url('/admin/categories')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="cat_id" value="0">
    <div class="form-grid3">
      <label class="field"><span>Name *</span><input type="text" name="name" id="cat_name" required placeholder="Action Games"></label>
      <label class="field"><span>Slug</span><input type="text" name="slug" id="cat_slug" placeholder="action-games"></label>
      <label class="field"><span>Sort order</span><input type="number" name="sort_order" id="cat_sort" value="0"></label>
    </div>
    <label class="field"><span>Description</span><textarea name="description" id="cat_desc" rows="2"></textarea></label>
    <div class="form-grid3">
      <label class="field"><span>Bootstrap icon class</span><input type="text" name="icon" id="cat_icon" placeholder="bi-lightning-charge-fill"></label>
      <label class="field"><span>Accent color</span><input type="text" name="color" id="cat_color" placeholder="#39ff14" value="#39ff14"></label>
      <label class="field"><span>Status</span>
        <select name="status" id="cat_status"><option value="1">Active</option><option value="0">Hidden</option></select>
      </label>
    </div>
    <div class="form-grid">
      <label class="field"><span>Meta title</span><input type="text" name="meta_title" id="cat_meta_title"></label>
      <label class="field"><span>Meta description</span><input type="text" name="meta_description" id="cat_meta_desc"></label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save category</button>
      <button class="btn btn-ghost" type="button" onclick="resetCat()">Clear</button>
    </div>
  </form>

  <form id="catDeleteForm" method="post" action="<?= e(url('/admin/categories')) ?>" data-confirm="Delete this category? Games keep their other categories." hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="cat_del_id">
    <button class="btn btn-ghost" type="submit" style="color:var(--red)"><i class="bi bi-trash"></i> Delete category</button>
  </form>
</div>

<script>
function editCat(btn) {
  var d = btn.dataset;
  document.getElementById('catFormTitle').textContent = 'Edit: ' + d.name;
  document.getElementById('cat_id').value = d.id;
  document.getElementById('cat_name').value = d.name;
  document.getElementById('cat_slug').value = d.slug;
  document.getElementById('cat_desc').value = d.desc;
  document.getElementById('cat_icon').value = d.icon;
  document.getElementById('cat_color').value = d.color;
  document.getElementById('cat_sort').value = d.sort;
  document.getElementById('cat_status').value = d.status;
  document.getElementById('cat_meta_title').value = d.metaTitle;
  document.getElementById('cat_meta_desc').value = d.metaDesc;
  var del = document.getElementById('catDeleteForm');
  del.hidden = false;
  document.getElementById('cat_del_id').value = d.id;
  document.getElementById('catFormSection').scrollIntoView({ behavior: 'smooth' });
}
function resetCat() {
  document.getElementById('catFormTitle').textContent = 'Add category';
  document.getElementById('cat_id').value = 0;
  document.querySelectorAll('#catFormSection input:not([type=hidden]), #catFormSection textarea').forEach(function (el) {
    el.value = el.name === 'color' ? '#39ff14' : (el.name === 'sort_order' ? 0 : '');
  });
  document.getElementById('catDeleteForm').hidden = true;
}
</script>
