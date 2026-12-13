<?php
/**
 * GAMEZONE - Advertisement slot partial.
 * Expected: $slot (string) - header | sidebar | footer | inline
 */
$slot = $slot ?? 'inline';
$ad   = Advertisement::activeForSlot($slot);
if (!$ad) {
    return;
}
Advertisement::trackImpression((int) $ad['id']);
?>
<aside class="ad-slot ad-<?= e($slot) ?>" aria-label="Advertisement">
  <span class="ad-label">Ad</span>
  <?php if (!empty($ad['html_code'])): ?>
    <?= $ad['html_code'] /* admin-provided HTML is sanitized at save time */ ?>
  <?php elseif (!empty($ad['image_url'])): ?>
    <a href="<?= e(url('/click/' . $ad['id'])) ?>" rel="sponsored nofollow" target="_blank" rel="noopener">
      <img src="<?= e(url($ad['image_url'])) ?>" alt="<?= e($ad['title'] ?? 'Advertisement') ?>" loading="lazy" width="728" height="90">
    </a>
  <?php endif; ?>
</aside>
