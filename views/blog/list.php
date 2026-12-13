<?php
/** GAMEZONE - Blog list. Expected: $result, $tag, $page */
?>
<div class="page-head">
  <div class="container">
    <?= breadcrumbs([['label' => 'Home', 'url' => '/'], ['label' => 'News & Articles']]) ?>
    <h1 class="page-title">Gaming News &amp; Articles</h1>
    <p class="page-sub">Guides, comparisons, safety tips and everything worth reading before your next download.</p>
  </div>
</div>

<section class="section">
  <div class="container">
    <?php if (!$result['items']): ?>
      <div class="empty-state glass">
        <i class="bi bi-newspaper"></i>
        <h3>No articles yet</h3>
        <p class="muted">Check back soon — the editorial team is cooking.</p>
      </div>
    <?php else: ?>
      <div class="grid news-grid big">
        <?php foreach ($result['items'] as $post): ?>
          <article class="news-card tall">
            <a class="news-media" href="<?= e(url('/blog/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
              <img src="<?= e(url($post['cover_image'] ?: 'assets/images/blog/default.jpg')) ?>"
                   alt="<?= e($post['title']) ?>" width="640" height="360" loading="lazy" decoding="async">
            </a>
            <div class="news-body">
              <div class="news-meta">
                <time datetime="<?= e($post['published_at']) ?>"><?= e(date('M j, Y', strtotime($post['published_at']))) ?></time>
                <span class="dot">•</span>
                <span><i class="bi bi-person"></i> <?= e($post['author_name'] ?? 'GameZone Team') ?></span>
                <span class="dot">•</span>
                <span><i class="bi bi-eye"></i> <?= e(short_number((int) $post['views'])) ?></span>
              </div>
              <?php if ((int) ($post['is_sponsored'] ?? 0) === 1): ?>
                <span class="badge badge-amber" style="margin-bottom:.5rem"><i class="bi bi-award"></i> Sponsored</span>
              <?php endif; ?>
              <h2><a href="<?= e(url('/blog/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h2>
              <p class="muted"><?= e($post['excerpt']) ?></p>
              <a class="read-more" href="<?= e(url('/blog/' . $post['slug'])) ?>">Read article <i class="bi bi-arrow-right"></i></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <?php $basePath = '/blog'; $query = array_filter(['tag' => $tag]); require GAMEZONE_ROOT . '/views/partials/pagination.php'; ?>
    <?php endif; ?>
  </div>
</section>
