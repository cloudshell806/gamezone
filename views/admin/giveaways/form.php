<?php
/**
 * GAMEZONE - Admin giveaway form. Expected: $item, $games
 */
$item  = $item ?? null;
$games = $games ?? [];
$v = fn(string $k, string $d = '') => e($item[$k] ?? $d);
$dt = fn(?string $s) => $s ? date('Y-m-d\TH:i', strtotime($s)) : '';
?>
<div class="admin-panel" style="max-width:860px">
  <div class="admin-panel-head">
    <h2><i class="bi bi-gift-fill"></i> <?= $item ? 'Edit Giveaway' : 'New Giveaway' ?></h2>
    <div class="spacer" style="flex:1"></div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/giveaways')) ?>"><i class="bi bi-arrow-left"></i> Back</a>
  </div>

  <form class="admin-form" method="post" action="<?= e(url('/admin/giveaways/save')) ?>">
    <?= csrf_field() ?>
    <?php if ($item): ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><?php endif; ?>

    <div class="form-grid">
      <label class="field">
        <span>Game title *</span>
        <input type="text" name="game_name" required maxlength="191" value="<?= $v('game_name') ?>"
               placeholder="e.g. Game Title">
      </label>
      <label class="field">
        <span>Headline *</span>
        <input type="text" name="title" required maxlength="191" value="<?= $v('title') ?>"
               placeholder="e.g. Game Title — Free on <Store Name>">
      </label>

      <label class="field">
        <span>Store *</span>
        <select name="store">
          <?php foreach (['Epic Games Store', 'Steam', 'GOG', 'Prime Gaming', 'itch.io', 'PlayStation Plus', 'Xbox Games with Gold', 'Other'] as $s): ?>
            <option value="<?= e($s) ?>" <?= ($item['store'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">
        <span>Regular price (display)</span>
        <input type="text" name="regular_price" maxlength="64" value="<?= $v('regular_price') ?>"
               placeholder="e.g. ₹1,799 / $39.99">
      </label>

      <label class="field span2">
        <span>Official claim URL * <small>(must be the official store page)</small></span>
        <input type="url" name="claim_url" required maxlength="500" value="<?= $v('claim_url') ?>"
               placeholder="https://store.example.com/game/…">
      </label>

      <label class="field span2">
        <span>Image URL (banner / cover)</span>
        <input type="url" name="image_url" maxlength="500" value="<?= $v('image_url') ?>"
               placeholder="https://… or upload and paste the path">
      </label>

      <label class="field span2">
        <span>Description</span>
        <textarea name="description" rows="3" maxlength="2000" placeholder="Short description shown on the card…"><?= $v('description') ?></textarea>
      </label>

      <label class="field">
        <span>Starts (optional)</span>
        <input type="datetime-local" name="start_date" value="<?= $dt($item['start_date'] ?? null) ?>">
      </label>
      <label class="field">
        <span>Ends (optional — drives the countdown)</span>
        <input type="datetime-local" name="end_date" value="<?= $dt($item['end_date'] ?? null) ?>">
      </label>

      <label class="field">
        <span>Link to a catalog game (optional — shows the FREE banner on its page)</span>
        <select name="game_slug">
          <option value="">— none —</option>
          <?php foreach ($games as $g): ?>
            <option value="<?= e($g['slug']) ?>" <?= ($item['game_slug'] ?? '') === $g['slug'] ? 'selected' : '' ?>>
              <?= e($g['title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field checkbox">
        <input type="checkbox" name="status" value="1" <?= !$item || (int) $item['status'] === 1 ? 'checked' : '' ?>>
        <span>Active (visible on the site)</span>
      </label>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <?= $item ? 'Save changes' : 'Create giveaway' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('/admin/giveaways')) ?>">Cancel</a>
    </div>
  </form>
</div>
