<?php
/**
 * GAMEZONE - Star rating display partial.
 * Expected: $score (float 0-5), optional $size ('sm'|'lg')
 */
$score = (float) ($score ?? 0);
$size  = $size ?? '';
$full  = (int) floor($score);
$half  = ($score - $full) >= 0.5;
?>
<span class="stars <?= e($size) ?>" aria-label="<?= e(number_format($score, 1)) ?> out of 5 stars">
  <?php for ($i = 0; $i < 5; $i++): ?>
    <?php if ($i < $full): ?>
      <i class="bi bi-star-fill"></i>
    <?php elseif ($i === $full && $half): ?>
      <i class="bi bi-star-half"></i>
    <?php else: ?>
      <i class="bi bi-star"></i>
    <?php endif; ?>
  <?php endfor; ?>
</span>
