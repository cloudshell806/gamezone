<?php
/** GAMEZONE - Admin advertisements. Expected: $ads, $stats */
$editing = null;
if (!empty($_GET['edit'])) {
    foreach ($ads as $a) {
        if ((int) $a['id'] === (int) $_GET['edit']) { $editing = $a; break; }
    }
}
?>
<div class="dash-stats" style="margin-bottom:.4rem">
  <div class="dash-stat"><i class="bi bi-impressions"></i><strong><?= e(short_number((int) $stats['imp'])) ?></strong><span>Total impressions</span></div>
  <div class="dash-stat purple"><i class="bi bi-hand-index-thumb"></i><strong><?= e(short_number((int) $stats['clk'])) ?></strong><span>Total clicks</span></div>
  <div class="dash-stat cyan"><i class="bi bi-badge-ad"></i><strong><?= count($ads) ?></strong><span>Ad creatives</span></div>
</div>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-badge-ad"></i> Advertisements</h2>
    <div class="spacer" style="flex:1"></div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/ads')) ?>#new"><i class="bi bi-plus-lg"></i> New ad</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>Slot</th><th>Target</th><th>Impr.</th><th>Clicks</th><th>Status</th><th style="width:130px">Actions</th></tr></thead>
      <tbody>
        <?php if (!$ads): ?>
          <tr><td colspan="7" class="muted center">No ads yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($ads as $a): ?>
          <tr>
            <td><strong><?= e($a['title'] ?? 'Untitled') ?></strong></td>
            <td><span class="badge badge-purple"><?= e($a['slot']) ?></span></td>
            <td class="muted small"><?= e(mb_strimwidth((string) $a['target_url'], 0, 45, '…')) ?></td>
            <td><?= e(short_number((int) $a['impressions'])) ?></td>
            <td><?= e(short_number((int) $a['clicks'])) ?></td>
            <td><span class="badge badge-<?= (int) $a['status'] === 1 ? 'green' : 'amber' ?>"><?= (int) $a['status'] === 1 ? 'active' : 'paused' ?></span></td>
            <td>
              <div class="toolbar">
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ads')) ?>?edit=<?= (int) $a['id'] ?>#form"><i class="bi bi-pencil"></i></a>
                <form class="inline-form" method="post" action="<?= e(url('/admin/ads')) ?>" data-confirm="Delete this ad?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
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

<div class="form-section" id="form" style="margin-top:1.2rem">
  <h3><i class="bi bi-plus-circle-fill"></i> <?= $editing ? 'Edit ad' : 'New advertisement' ?></h3>
  <form class="admin-form" method="post" action="<?= e(url('/admin/ads')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
    <div class="form-grid3">
      <label class="field"><span>Title</span>
        <input type="text" name="title" value="<?= e($editing['title'] ?? '') ?>" placeholder="Weekend Game Sale">
      </label>
      <label class="field"><span>Slot</span>
        <select name="slot">
          <?php foreach (['header' => 'Header (728x90)', 'sidebar' => 'Sidebar (300x250)', 'footer' => 'Footer', 'inline' => 'Inline'] as $k => $l): ?>
            <option value="<?= $k ?>" <?= ($editing['slot'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>Status</span>
        <select name="status">
          <option value="1" <?= (int) ($editing['status'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
          <option value="0" <?= (int) ($editing['status'] ?? 1) === 0 ? 'selected' : '' ?>>Paused</option>
        </select>
      </label>
    </div>
    <div class="form-grid3">
      <label class="field"><span>Image URL (relative or absolute)</span>
        <input type="text" name="image_url" value="<?= e($editing['image_url'] ?? '') ?>" placeholder="assets/images/ads/leaderboard.jpg">
      </label>
      <label class="field"><span>Target URL</span>
        <input type="url" name="target_url" value="<?= e($editing['target_url'] ?? '') ?>" placeholder="https://example.com">
      </label>
      <label class="field"><span>End date (optional)</span>
        <input type="date" name="end_date" value="<?= e($editing['end_date'] ?? '') ?>">
      </label>
    </div>
    <label class="field"><span>Custom HTML (optional — overrides image)</span>
      <textarea name="html_code" rows="3" class="code" placeholder="&lt;script&gt;... or &lt;ins&gt;... ad code"><?= e($editing['html_code'] ?? '') ?></textarea>
    </label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save ad</button>
      <?php if ($editing): ?>
        <a class="btn btn-ghost" href="<?= e(url('/admin/ads')) ?>">Cancel edit</a>
      <?php endif; ?>
    </div>
  </form>
</div>
