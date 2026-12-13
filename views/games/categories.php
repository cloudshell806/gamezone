<?php
/**
 * GAMEZONE - All categories page
 * Expected: $categories (with game_count)
 */
?>
<div class="page-head">
  <div class="container">
    <?= breadcrumbs([
        ['label' => 'Home', 'url' => '/'],
        ['label' => 'Categories'],
    ]) ?>
    <h1 class="page-title">Game Categories</h1>
    <p class="page-sub">Pick a genre and start downloading — every category is packed with free, legally distributed games.</p>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="grid cat-grid big">
      <?php foreach ($categories as $c): ?>
        <a class="cat-card tall" href="<?= e(url('/category/' . $c['slug'])) ?>"
           style="--cat: <?= e($c['color'] ?: '#39ff14') ?>">
          <span class="cat-icon"><i class="bi <?= e($c['icon'] ?: 'bi-joystick') ?>"></i></span>
          <span class="cat-name"><?= e($c['name']) ?></span>
          <span class="cat-count"><?= (int) ($c['game_count'] ?? 0) ?> games</span>
          <?php if (!empty($c['description'])): ?>
            <span class="cat-desc"><?= e(mb_strimwidth($c['description'], 0, 110, '…')) ?></span>
          <?php endif; ?>
          <span class="cat-cta">Explore <i class="bi bi-arrow-right"></i></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
