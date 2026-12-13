<?php
/**
 * GAMEZONE - Reusable game card partial.
 * Expected: $game (array). Optional: $rank (int) for leaderboard style.
 */
$game    = $game ?? null;
$rank    = $rank ?? null;
$plats   = platform_labels($game['platforms'] ?? 'pc');
$rating  = (float) ($game['avg_rating'] ?? 0);
?>
<article class="game-card<?= $rank ? ' ranked' : '' ?>">
  <a class="card-media" href="<?= e(url('/games/' . $game['slug'])) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(url($game['banner'])) ?>"
         alt="<?= e($game['title']) ?> banner" width="640" height="360" loading="lazy" decoding="async">
    <?php if ($rank): ?><span class="rank-badge">#<?= (int) $rank ?></span><?php endif; ?>
    <?php if (!empty($game['is_featured'])): ?><span class="flag flag-featured">Featured</span><?php endif; ?>
    <span class="card-platform"><?= e($plats[0] ?? 'PC') ?></span>
  </a>
  <div class="card-body">
    <h3 class="card-title"><a href="<?= e(url('/games/' . $game['slug'])) ?>"><?= e($game['title']) ?></a></h3>
    <p class="card-summary"><?= e(mb_strimwidth($game['summary'] ?? '', 0, 90, '…')) ?></p>
    <div class="card-meta">
      <span class="rating" title="<?= e(number_format($rating, 2)) ?> / 5">
        <i class="bi bi-star-fill"></i> <?= $rating > 0 ? e(number_format($rating, 1)) : 'New' ?>
      </span>
      <span class="dot" aria-hidden="true">•</span>
      <span class="downloads"><i class="bi bi-download"></i> <?= e(short_number((int) ($game['downloads'] ?? 0))) ?></span>
      <?php if (!empty($game['file_size'])): ?>
        <span class="dot" aria-hidden="true">•</span>
        <span class="size"><?= e($game['file_size']) ?></span>
      <?php endif; ?>
    </div>
    <a class="btn btn-primary btn-block btn-sm" href="<?= e(url('/games/' . $game['slug'])) ?>">
      <i class="bi bi-download"></i> Get Game
    </a>
  </div>
</article>
