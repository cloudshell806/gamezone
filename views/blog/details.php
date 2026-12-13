<?php
/** GAMEZONE - Blog article. Expected: $post, $others */
?>
<div class="page-head slim">
  <div class="container narrow">
    <?= breadcrumbs([
        ['label' => 'Home', 'url' => '/'],
        ['label' => 'News', 'url' => '/blog'],
        ['label' => $post['title']],
    ]) ?>
    <h1 class="page-title"><?= e($post['title']) ?></h1>
    <div class="article-meta">
      <?php if ((int) ($post['is_sponsored'] ?? 0) === 1): ?>
        <span class="badge badge-amber"><i class="bi bi-award"></i> Sponsored</span>
        <span class="dot">•</span>
      <?php endif; ?>
      <span><i class="bi bi-person-fill"></i> <?= e($post['author_name'] ?? 'GameZone Team') ?></span>
      <span class="dot">•</span>
      <time datetime="<?= e($post['published_at']) ?>"><?= e(date('F j, Y', strtotime($post['published_at']))) ?></time>
      <span class="dot">•</span>
      <span><i class="bi bi-eye"></i> <?= e(short_number((int) $post['views'])) ?> views</span>
      <?php if ($post['tags']): ?>
        <span class="dot">•</span>
        <span class="tag-row">
          <?php foreach (array_filter(array_map('trim', explode(',', $post['tags']))) as $t): ?>
            <a class="chip small" href="<?= e(url('/blog')) ?>?tag=<?= e(urlencode($t)) ?>">#<?= e($t) ?></a>
          <?php endforeach; ?>
        </span>
      <?php endif; ?>
    </div>
  </div>
</div>

<article class="section">
  <div class="container narrow">
    <?php if ($post['cover_image']): ?>
      <img class="article-cover" src="<?= e(url($post['cover_image'])) ?>"
           alt="<?= e($post['title']) ?>" width="960" height="540" decoding="async">
    <?php endif; ?>

    <?php if ((int) ($post['is_sponsored'] ?? 0) === 1): ?>
      <div class="sponsored-disclosure" role="note">
        <i class="bi bi-info-circle-fill"></i>
        <span>This article is <strong>sponsored</strong>. The sponsor paid for this placement —
          GameZone still only recommends products we personally like or have tested.</span>
      </div>
    <?php endif; ?>

    <div class="prose article-body">
      <?= $post['content'] /* trusted admin-authored HTML */ ?>
    </div>

    <?php if ((int) ($post['is_sponsored'] ?? 0) === 1 && !empty($post['sponsor_url'])): ?>
      <div class="sponsored-cta glass">
        <p class="small"><i class="bi bi-award"></i> This article was sponsored by the publisher below. If you
          visit their store we may earn a small commission — at no cost to you.</p>
        <a class="btn btn-purple btn-lg" href="<?= e($post['sponsor_url']) ?>"
           target="_blank" rel="sponsored nofollow noopener">
          <i class="bi bi-arrow-right"></i> Visit the sponsor
        </a>
      </div>
    <?php endif; ?>

    <div class="article-share glass">
      <strong>Share this article</strong>
      <div class="socials">
        <a href="https://twitter.com/intent/tweet?url=<?= e(urlencode(absolute_url('/blog/' . $post['slug']))) ?>&text=<?= e(urlencode($post['title'])) ?>"
           target="_blank" rel="noopener nofollow" aria-label="Share on X"><i class="bi bi-twitter-x"></i></a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= e(urlencode(absolute_url('/blog/' . $post['slug']))) ?>"
           target="_blank" rel="noopener nofollow" aria-label="Share on Facebook"><i class="bi bi-facebook"></i></a>
        <a href="https://wa.me/?text=<?= e(urlencode($post['title'] . ' ' . absolute_url('/blog/' . $post['slug']))) ?>"
           target="_blank" rel="noopener nofollow" aria-label="Share on WhatsApp"><i class="bi bi-whatsapp"></i></a>
      </div>
    </div>
  </div>
  <?php adsterra('inline'); // in-content banner ?>
</article>

<?php if ($others): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head accent-green">
      <h2><span class="sec-icon"><i class="bi bi-journal-text"></i></span>More Articles</h2>
      <a class="view-all" href="<?= e(url('/blog')) ?>">All posts <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="grid news-grid">
      <?php foreach ($others as $o): ?>
        <?php if ($o['slug'] === $post['slug']) { continue; } ?>
        <article class="news-card">
          <a class="news-media" href="<?= e(url('/blog/' . $o['slug'])) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(url($o['cover_image'] ?: 'assets/images/blog/default.jpg')) ?>"
                 alt="<?= e($o['title']) ?>" width="640" height="360" loading="lazy" decoding="async">
          </a>
          <div class="news-body">
            <div class="news-meta"><time datetime="<?= e($o['published_at']) ?>"><?= e(date('M j, Y', strtotime($o['published_at']))) ?></time></div>
            <h3><a href="<?= e(url('/blog/' . $o['slug'])) ?>"><?= e($o['title']) ?></a></h3>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
