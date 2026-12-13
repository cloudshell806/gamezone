<?php
/**
 * GAMEZONE - Admin add/edit game form.
 * Expected: $game, $categories, $catIds, $links, $screenshots
 */
$isEdit = !empty($game);
$g = $game ?: [];
$existing = fn(string $k): string => (string) ($g[$k] ?? '');
?>
<form class="admin-form" method="post" action="<?= e(url('/admin/games/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($g['id'] ?? 0) ?>">

  <!-- BASICS -->
  <section class="form-section">
    <h3><i class="bi bi-info-circle-fill"></i> Basic information</h3>
    <div class="form-grid">
      <label class="field"><span>Title *</span>
        <input type="text" id="titleField" name="title" required maxlength="150"
               value="<?= e($existing('title')) ?>" placeholder="e.g. Valorant">
      </label>
      <label class="field"><span>URL slug (auto from title)</span>
        <input type="text" id="slugField" name="slug" data-locked="<?= $isEdit ? '1' : '0' ?>"
               value="<?= e($existing('slug')) ?>" placeholder="valorant">
      </label>
    </div>
    <label class="field"><span>Short summary (card text) * — min 20 chars</span>
      <textarea name="summary" rows="2" required maxlength="500"
                placeholder="One or two punchy sentences..."><?= e($existing('summary')) ?></textarea>
    </label>
    <label class="field"><span>Full description * — min 50 chars</span>
      <textarea name="description" rows="8" required
                placeholder="Everything a player needs to know about the game..."><?= e($existing('description')) ?></textarea>
    </label>
    <div class="form-grid3">
      <label class="field"><span>Developer</span>
        <input type="text" name="developer" value="<?= e($existing('developer')) ?>" placeholder="Riot Games">
      </label>
      <label class="field"><span>Publisher</span>
        <input type="text" name="publisher" value="<?= e($existing('publisher')) ?>" placeholder="Riot Games">
      </label>
      <label class="field"><span>Release date</span>
        <input type="date" name="release_date" value="<?= e($existing('release_date')) ?>">
      </label>
    </div>
  </section>

  <!-- PLATFORM & META -->
  <section class="form-section">
    <h3><i class="bi bi-tags-fill"></i> Platforms, version &amp; categories</h3>
    <div class="form-grid3">
      <label class="field"><span>Platforms (comma separated)</span>
        <input type="text" name="platforms" value="<?= e($existing('platforms') ?: 'pc') ?>" placeholder="pc,android,browser">
      </label>
      <label class="field"><span>Version</span>
        <input type="text" name="version" value="<?= e($existing('version')) ?>" placeholder="1.0 / Latest">
      </label>
      <label class="field"><span>File size</span>
        <input type="text" name="file_size" value="<?= e($existing('file_size')) ?>" placeholder="8.5 GB">
      </label>
    </div>
    <label class="field"><span>Supported languages (comma separated)</span>
      <input type="text" name="languages" value="<?= e($existing('languages')) ?>" placeholder="English, Hindi, French...">
    </label>
    <div class="field">
      <span>Categories</span>
      <div class="checks">
        <?php foreach ($categories as $c): ?>
          <label>
            <input type="checkbox" name="categories[]" value="<?= (int) $c['id'] ?>"
                   <?= in_array((int) $c['id'], $catIds, true) ? 'checked' : '' ?>>
            <?= e($c['name']) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="checks" style="margin-top:.7rem">
      <label><input type="checkbox" name="is_featured" <?= !empty($g['is_featured']) ? 'checked' : '' ?>> Featured</label>
      <label><input type="checkbox" name="is_trending" <?= !empty($g['is_trending']) ? 'checked' : '' ?>> Trending</label>
    </div>
    <div class="form-grid" style="margin-top:1rem">
      <label class="field"><span>Status</span>
        <select name="status">
          <?php foreach (['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $k => $label): ?>
            <option value="<?= $k ?>" <?= ($g['status'] ?? 'draft') === $k ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>YouTube video ID (optional, for trailer)</span>
        <input type="text" name="video_embed" value="<?= e($existing('video_embed')) ?>" placeholder="dQw4w9WgXcQ">
      </label>
    </div>
  </section>

  <!-- MEDIA -->
  <section class="form-section">
    <h3><i class="bi bi-images"></i> Media</h3>
    <div class="form-grid">
      <div class="field">
        <span>Logo (square, PNG/JPG ≤5MB)</span>
        <input type="file" name="logo" accept="image/*" data-preview="#logoPreview">
        <div style="display:flex;gap:.8rem;align-items:center;margin-top:.5rem">
          <?php if (!empty($g['logo'])): ?>
            <img id="logoPreview" class="thumb-preview" style="width:80px;height:80px" src="<?= e(url($g['logo'])) ?>" alt="Current logo">
          <?php else: ?>
            <img id="logoPreview" class="thumb-preview" style="width:80px;height:80px;display:none" alt="Preview">
          <?php endif; ?>
          <input type="hidden" name="logo_existing" value="<?= e($existing('logo')) ?>">
        </div>
      </div>
      <div class="field">
        <span>Banner (16:9, JPG/PNG ≤5MB)</span>
        <input type="file" name="banner" accept="image/*" data-preview="#bannerPreview">
        <div style="display:flex;gap:.8rem;align-items:center;margin-top:.5rem">
          <?php if (!empty($g['banner'])): ?>
            <img id="bannerPreview" class="thumb-preview" src="<?= e(url($g['banner'])) ?>" alt="Current banner">
          <?php else: ?>
            <img id="bannerPreview" class="thumb-preview" style="display:none" alt="Preview">
          <?php endif; ?>
          <input type="hidden" name="banner_existing" value="<?= e($existing('banner')) ?>">
        </div>
      </div>
    </div>
    <label class="field" style="margin-top:.8rem"><span>Add screenshots (multi-select, ≤5MB each)</span>
      <input type="file" name="screenshots[]" accept="image/*" multiple>
    </label>
    <?php if ($screenshots): ?>
      <div class="field" style="margin-top:.8rem">
        <span>Current screenshots</span>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap">
          <?php foreach ($screenshots as $s): ?>
            <img class="thumb-preview" src="<?= e(url($s['url'])) ?>" alt="<?= e($s['alt_text'] ?? '') ?>" loading="lazy">
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <!-- SYSTEM REQUIREMENTS -->
  <section class="form-section">
    <h3><i class="bi bi-pc-display"></i> System requirements &amp; install</h3>
    <div class="form-grid">
      <label class="field"><span>Minimum requirements (one line per part)</span>
        <textarea name="sys_req_min" rows="6" class="code" placeholder="OS: Windows 10 64-bit&#10;CPU: Intel Core i3&#10;RAM: 8 GB&#10;GPU: GTX 1050&#10;Storage: 20 GB"><?= e($existing('sys_req_min')) ?></textarea>
      </label>
      <label class="field"><span>Recommended requirements</span>
        <textarea name="sys_req_rec" rows="6" class="code" placeholder="OS: Windows 11&#10;CPU: Intel Core i5&#10;RAM: 16 GB&#10;GPU: GTX 1060&#10;Storage: 20 GB SSD"><?= e($existing('sys_req_rec')) ?></textarea>
      </label>
    </div>
    <label class="field"><span>Installation instructions (one step per line)</span>
      <textarea name="install_instructions" rows="5" placeholder="1. Open the official page&#10;2. Complete the official install (or play in browser)&#10;3. Play!"><?= e($existing('install_instructions')) ?></textarea>
    </label>
  </section>

  <!-- DOWNLOAD LINKS -->
  <section class="form-section">
    <h3><i class="bi bi-link-45deg"></i> Download links (official / authorized only)</h3>
    <div class="link-rows" id="linkRows">
      <?php $rows = $links ?: [['label' => '', 'url' => '', 'source_type' => 'developer', 'file_type' => '', 'file_size' => '']]; ?>
      <?php foreach ($rows as $i => $l): ?>
        <div class="link-row">
          <input type="text" name="link_label[]" placeholder="Label (Steam - Official)" value="<?= e($l['label'] ?? '') ?>">
          <input type="url" name="link_url[]" placeholder="https://official-store.example/..." value="<?= e($l['url'] ?? '') ?>">
          <select name="link_type[]">
            <?php foreach (['developer' => 'Developer', 'official_store' => 'Official store', 'platform' => 'Platform (free-to-play / authorized aggregator)', 'authorized' => 'Authorized'] as $k => $label): ?>
              <option value="<?= $k ?>" <?= ($l['source_type'] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="link_filesize[]" placeholder="Size (8.5 GB)" value="<?= e($l['file_size'] ?? '') ?>">
          <button type="button" class="del" aria-label="Remove row"><i class="bi bi-trash"></i></button>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn-ghost btn-sm" id="addLinkRow" style="margin-top:.7rem">
      <i class="bi bi-plus-lg"></i> Add another link
    </button>
  </section>

  <!-- MONETIZATION (affiliate) -->
  <section class="form-section">
    <h3><i class="bi bi-cash-coin"></i> Affiliate store link (optional)</h3>
    <label class="field"><span>Affiliate store URL</span>
      <input type="url" name="affiliate_url" maxlength="500" value="<?= e($existing('affiliate_url')) ?>"
             placeholder="https://amazon.in/... or https://humblebundle.com/..." spellcheck="false">
    </label>
    <p class="muted small" style="margin:.6rem 0 0">
      <i class="bi bi-info-circle"></i> Optional. When set, the game page shows a clearly-labelled
      "Affiliate link — we may earn a commission" CTA next to the download button.
      Paste your own affiliate URL (Amazon / Humble Bundle / corporate store link / etc.) —
      we never invent one. Leave empty to hide the CTA entirely.
    </p>
  </section>

  <!-- SEO -->
  <section class="form-section">
    <h3><i class="bi bi-search"></i> SEO metadata</h3>
    <label class="field"><span>Meta title (unique, ≤70 chars — blank = auto)</span>
      <input type="text" name="meta_title" maxlength="255" value="<?= e($existing('meta_title')) ?>"
             placeholder="Valorant Free Download for PC - Official Source">
    </label>
    <label class="field"><span>Meta description (unique, ≤155 chars — blank = auto)</span>
      <textarea name="meta_description" rows="2" maxlength="500"
                placeholder="Download Valorant free for PC from the official Riot Games source..."><?= e($existing('meta_description')) ?></textarea>
    </label>
  </section>

  <div class="form-actions">
    <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-check2-circle"></i> <?= $isEdit ? 'Save changes' : 'Create game' ?></button>
    <a class="btn btn-ghost btn-lg" href="<?= e(url('/admin/games')) ?>">Cancel</a>
    <?php if ($isEdit): ?>
      <a class="btn btn-ghost btn-lg" href="<?= e(url('/games/' . $g['slug'])) ?>" target="_blank"><i class="bi bi-eye"></i> Preview</a>
    <?php endif; ?>
  </div>
</form>
