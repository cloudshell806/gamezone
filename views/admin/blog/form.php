<?php
/** GAMEZONE - Admin blog form. Expected: $post */
$isEdit = !empty($post);
$p = $post ?: [];
$val = fn(string $k): string => (string) ($p[$k] ?? '');
?>
<form class="admin-form" method="post" action="<?= e(url('/admin/blog/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($p['id'] ?? 0) ?>">

  <section class="form-section">
    <h3><i class="bi bi-file-earmark-text"></i> Article</h3>
    <label class="field"><span>Title *</span>
      <input type="text" id="titleField" name="title" required maxlength="200" value="<?= e($val('title')) ?>">
    </label>
    <div class="form-grid">
      <label class="field"><span>Slug (URL)</span>
        <input type="text" id="slugField" name="slug" value="<?= e($val('slug')) ?>">
      </label>
      <label class="field"><span>Author</span>
        <input type="text" name="author_name" value="<?= e($val('author_name') ?: 'GameZone Team') ?>">
      </label>
    </div>
    <label class="field"><span>Excerpt (shown in cards &amp; meta description)</span>
      <textarea name="excerpt" rows="2" maxlength="500"><?= e($val('excerpt')) ?></textarea>
    </label>
    <label class="field"><span>Content (HTML allowed: &lt;p&gt; &lt;h2&gt; &lt;strong&gt; ...) *</span>
      <textarea name="content" rows="16" class="code" required placeholder="<p>Write your article...</p>"><?= e($val('content')) ?></textarea>
    </label>
  </section>

  <section class="form-section">
    <h3><i class="bi bi-image"></i> Cover &amp; publish</h3>
    <div class="form-grid">
      <div class="field">
        <span>Cover image (≤5MB)</span>
        <input type="file" name="cover_image" accept="image/*" data-preview="#coverPreview">
        <div style="margin-top:.5rem">
          <?php if (!empty($p['cover_image'])): ?>
            <img id="coverPreview" class="thumb-preview" src="<?= e(url($p['cover_image'])) ?>" alt="Current cover">
          <?php else: ?>
            <img id="coverPreview" class="thumb-preview" style="display:none" alt="Preview">
          <?php endif; ?>
          <input type="hidden" name="cover_existing" value="<?= e($val('cover_image')) ?>">
        </div>
      </div>
      <div class="field">
        <span>Tags (comma separated)</span>
        <input type="text" name="tags" value="<?= e($val('tags')) ?>" placeholder="guides, pc, security">
        <span style="margin-top:.8rem;display:block">Published at</span>
        <input type="datetime-local" name="published_at"
               value="<?= $val('published_at') ? e(date('Y-m-d\TH:i', strtotime($p['published_at']))) : '' ?>">
      </div>
    </div>
    <div class="form-grid" style="margin-top:1rem">
      <label class="field"><span>Status</span>
        <select name="status">
          <option value="published" <?= ($p['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Published</option>
          <option value="draft" <?= ($p['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
        </select>
      </label>
      <label class="field"><span>Meta title</span>
        <input type="text" name="meta_title" maxlength="255" value="<?= e($val('meta_title')) ?>">
      </label>
    </div>
    <label class="field" style="margin-top:.8rem"><span>Meta description</span>
      <textarea name="meta_description" rows="2" maxlength="500"><?= e($val('meta_description')) ?></textarea>
    </label>
  </section>

  <section class="form-section">
    <h3><i class="bi bi-award"></i> Monetization</h3>
    <label class="field"><input type="checkbox" name="is_sponsored" value="1" <?= !empty($p['is_sponsored']) ? 'checked' : '' ?>>
      <span style="margin-left:.4rem"><strong>This is a sponsored post</strong></span>
    </label>
    <label class="field" style="margin-top:.6rem"><span>Sponsor link (optional — shown as a sponsored CTA on the article)</span>
      <input type="url" name="sponsor_url" maxlength="500" value="<?= e($val('sponsor_url')) ?>"
             placeholder="https://sponsored-brand.com/..." spellcheck="false">
    </label>
    <p class="muted small" style="margin:.6rem 0 0">
      <i class="bi bi-info-circle"></i> A clearly labelled "Sponsored" disclosure appears at the top of the article
      — Google and India's ASCI warn against hiding paid placement. Only mark sponsored posts
      if a brand actually pays you to write about their product.
    </p>
  </section>

  <div class="form-actions">
    <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-check2-circle"></i> <?= $isEdit ? 'Save changes' : 'Publish post' ?></button>
    <a class="btn btn-ghost btn-lg" href="<?= e(url('/admin/blog')) ?>">Cancel</a>
    <?php if ($isEdit && ($p['status'] ?? '') === 'published'): ?>
      <a class="btn btn-ghost btn-lg" href="<?= e(url('/blog/' . $p['slug'])) ?>" target="_blank"><i class="bi bi-eye"></i> Preview</a>
    <?php endif; ?>
  </div>
</form>
