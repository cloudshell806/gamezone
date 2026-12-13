<?php
/**
 * GAMEZONE - Homepage view
 * Sections: hero+search, trending, most downloaded, latest, featured PC,
 *           android, browser, open source, categories, recently added, news
 */
$hero = $heroGame ?? null;
$totalGames  = (int) qVal('SELECT COUNT(*) FROM games WHERE status = "published"');
$totalCats   = count($categories ?? []);
$totalDl     = (int) qVal('SELECT COALESCE(SUM(downloads),0) FROM games');
?>

<!-- ============ HERO ============ -->
<section class="hero">
  <?php if ($hero): ?>
    <div class="hero-bg" aria-hidden="true">
      <img src="<?= e(url($hero['banner'])) ?>" alt="" width="1600" height="700" fetchpriority="high">
    </div>
  <?php endif; ?>
  <div class="hero-glow hero-glow-1" aria-hidden="true"></div>
  <div class="hero-glow hero-glow-2" aria-hidden="true"></div>

  <div class="container hero-inner">
    <p class="hero-kicker"><i class="bi bi-bolt-fill"></i> 100% legal downloads · PC · Android · Browser · Open source</p>
    <h1 class="hero-title">
      Your Ultimate <span class="gradient-text">Gaming</span> Destination
    </h1>
    <p class="hero-sub">
      <?php if ($totalGames > 0): ?>
        Discover <?= number_format($totalGames) ?>+ free games with verified official links,
        honest reviews and zero piracy. Press start on your next adventure.
      <?php else: ?>
        Fresh free games with verified official links, honest reviews and zero piracy —
        new titles land every week. Press start on your next adventure.
      <?php endif; ?>
    </p>

    <form class="hero-search" role="search" action="<?= e(url('/search')) ?>" method="get">
      <i class="bi bi-search"></i>
      <input type="search" name="q" id="heroSearchInput" autocomplete="off"
             placeholder="Search Valorant, Genshin, open source games..."
             aria-label="Search games">
      <button class="btn btn-primary" type="submit">Search</button>
      <div class="search-suggest" id="heroSuggest" hidden></div>
    </form>

    <?php $chipGames = qAll("SELECT slug, title FROM games WHERE status = 'published'
                             ORDER BY downloads DESC, created_at DESC, id DESC LIMIT 4"); ?>
    <?php if ($chipGames): ?>
    <div class="hero-chips">
      <span>Popular:</span>
      <?php foreach ($chipGames as $chip): ?>
        <a href="<?= e(url('/games/' . $chip['slug'])) ?>"><?= e($chip['title']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="hero-stats">
      <?php if ($totalGames > 0): ?>
        <div class="stat"><strong><?= number_format($totalGames) ?>+</strong><span>Games</span></div>
        <div class="stat"><strong><?= e(short_number($totalDl)) ?>+</strong><span>Downloads</span></div>
      <?php else: ?>
        <div class="stat"><strong>Daily</strong><span>New drops</span></div>
        <div class="stat"><strong>100%</strong><span>Free & legal</span></div>
      <?php endif; ?>
      <div class="stat"><strong><?= $totalCats ?>+</strong><span>Categories</span></div>
      <div class="stat"><strong>100%</strong><span>Official links</span></div>
    </div>
  </div>
</section>

<?php if ($totalGames === 0): ?>
<!-- Empty-catalog launch notice -->
<section class="section section-alt">
  <div class="container" style="text-align:center; padding:14px 0;">
    <p class="muted" style="margin:0;">
      <i class="bi bi-rocket-takeoff-fill" style="color:#9d4edd;"></i>
      The catalog is loading — fresh free games land every week.
      Subscribe below so you never miss a drop.
    </p>
  </div>
</section>
<?php endif; ?>

<?php
// Reusable section macro-ish block
$renderSection = function (string $title, string $icon, array $games, string $href, string $accent = 'green') use (&$renderSection) {
    if (!$games) { return; }
    ?>
    <section class="section">
      <div class="container">
        <div class="section-head accent-<?= e($accent) ?>">
          <h2><span class="sec-icon"><i class="bi <?= e($icon) ?>"></i></span><?= e($title) ?></h2>
          <a class="view-all" href="<?= e(url($href)) ?>">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="grid cards-grid">
          <?php foreach ($games as $g): ?>
            <?php $game = $g; require __DIR__ . '/../partials/game-card.php'; ?>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php
};
?>

<?= $renderSection('Trending Now', 'bi-fire', $trending ?? [], '/games?sort=downloads', 'purple') ?>
<?= $renderSection('Most Downloaded', 'bi-trophy-fill', $mostDownloaded ?? [], '/games?sort=downloads', 'green') ?>
<?= $renderSection('Latest PC Games', 'bi-plus-circle-fill', $latest ?? [], '/games?sort=release', 'cyan') ?>

<!-- Featured PC -->
<?php if (!empty($featuredPc)): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head accent-green">
      <h2><span class="sec-icon"><i class="bi bi-star-fill"></i></span>Featured PC Games</h2>
      <a class="view-all" href="<?= e(url('/games')) ?>?platform=pc">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="grid cards-grid">
      <?php foreach ($featuredPc as $g): $game = $g; require __DIR__ . '/../partials/game-card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?= $renderSection('Android Games', 'bi-google-play', $androidGames ?? [], '/games?platform=android', 'green') ?>
<?= $renderSection('Browser Games - Play Instantly', 'bi-globe2', $browserGames ?? [], '/games?platform=browser', 'cyan') ?>

<!-- Open Source -->
<?php if (!empty($openSource)): ?>
<section class="section">
  <div class="container">
    <div class="section-head accent-purple">
      <h2><span class="sec-icon"><i class="bi bi-code-slash"></i></span>Open Source Games</h2>
      <a class="view-all" href="<?= e(url('/search')) ?>?q=open">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="grid cards-grid">
      <?php foreach ($openSource as $g): $game = $g; require __DIR__ . '/../partials/game-card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ LIMITED-TIME FREE GIVEAWAYS ============ -->
<?php $homeGiveaways = Giveaway::active(4); if ($homeGiveaways): ?>
<section class="section">
  <div class="container">
    <div class="section-head accent-green">
      <h2><span class="sec-icon"><i class="bi bi-fire"></i></span>Free Right Now — Claim Before It Ends</h2>
      <a class="view-all" href="<?= e(url('/free-games')) ?>">All giveaways <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="grid giveaway-grid">
      <?php foreach ($homeGiveaways as $gw): ?>
        <article class="giveaway-card">
          <div class="giveaway-media">
            <?php if (!empty($gw['image_url'])): ?>
              <img src="<?= e($gw['image_url']) ?>" alt="<?= e($gw['game_name']) ?> free giveaway"
                   loading="lazy" width="400" height="225">
            <?php else: ?>
              <img src="<?= e(url('/assets/images/og-default.jpg')) ?>" alt="<?= e($gw['game_name']) ?>"
                   loading="lazy" width="400" height="225">
            <?php endif; ?>
            <span class="free-badge">100% FREE</span>
            <?php if (!empty($gw['regular_price'])): ?>
              <span class="was-price">was <?= e($gw['regular_price']) ?></span>
            <?php endif; ?>
          </div>
          <div class="giveaway-body">
            <span class="giveaway-store"><i class="bi bi-shop"></i> <?= e($gw['store']) ?></span>
            <h3 class="giveaway-title"><?= e($gw['game_name']) ?></h3>
            <?php if (!empty($gw['end_date'])): ?>
              <p class="giveaway-countdown" data-countdown="<?= e(date('c', strtotime($gw['end_date']))) ?>">
                <i class="bi bi-stopwatch"></i> <span class="cd-text">Ending soon…</span>
              </p>
            <?php endif; ?>
            <div class="giveaway-actions">
              <a class="btn btn-primary btn-sm" href="<?= e($gw['claim_url']) ?>" target="_blank" rel="noopener nofollow">
                Claim free <i class="bi bi-box-arrow-up-right"></i>
              </a>
              <a class="btn btn-ghost btn-sm" href="<?= e(url('/free-games')) ?>">Details</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Categories -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head accent-green">
      <h2><span class="sec-icon"><i class="bi bi-grid-fill"></i></span>Game Categories</h2>
      <a class="view-all" href="<?= e(url('/categories')) ?>">All genres <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="grid cat-grid">
      <?php foreach ($categories as $c): ?>
        <a class="cat-card" href="<?= e(url('/category/' . $c['slug'])) ?>"
           style="--cat: <?= e($c['color'] ?: '#39ff14') ?>">
          <span class="cat-icon"><i class="bi <?= e($c['icon'] ?: 'bi-joystick') ?>"></i></span>
          <span class="cat-name"><?= e($c['name']) ?></span>
          <?php $cc = (int) ($c['game_count'] ?? 0); ?>
          <span class="cat-count"><?= $cc > 0 ? $cc . ' game' . ($cc === 1 ? '' : 's') : 'Coming soon' ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?= $renderSection('Recently Added', 'bi-clock-history', $recentlyAdded ?? [], '/games?sort=latest', 'purple') ?>

<!-- Gaming News -->
<?php if (!empty($news)): ?>
<section class="section">
  <div class="container">
    <div class="section-head accent-cyan">
      <h2><span class="sec-icon"><i class="bi bi-newspaper"></i></span>Gaming News &amp; Articles</h2>
      <a class="view-all" href="<?= e(url('/blog')) ?>">All posts <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="grid news-grid">
      <?php foreach ($news as $post): ?>
        <article class="news-card">
          <a class="news-media" href="<?= e(url('/blog/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(url($post['cover_image'] ?: 'assets/images/blog/default.jpg')) ?>"
                 alt="<?= e($post['title']) ?>" width="640" height="360" loading="lazy" decoding="async">
          </a>
          <div class="news-body">
            <div class="news-meta">
              <time datetime="<?= e($post['published_at']) ?>"><?= e(date('M j, Y', strtotime($post['published_at']))) ?></time>
              <span class="dot">•</span>
              <span><i class="bi bi-eye"></i> <?= e(short_number((int) $post['views'])) ?></span>
            </div>
            <?php if ((int) ($post['is_sponsored'] ?? 0) === 1): ?>
              <span class="badge badge-amber" style="margin-bottom:.5rem"><i class="bi bi-award"></i> Sponsored</span>
            <?php endif; ?>
            <h3><a href="<?= e(url('/blog/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
            <p class="muted"><?= e(mb_strimwidth($post['excerpt'], 0, 130, '…')) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="section cta-band">
  <div class="container cta-inner">
    <div>
      <h2>Never miss a free game drop</h2>
      <p class="muted"><?php $nlCount = (int) Newsletter::countActive(); ?>
        <?= $nlCount > 0
            ? 'Join ' . e(short_number($nlCount)) . '+ gamers getting the weekly GameZone digest.'
            : 'Join our gamers and get the weekly free-game drop digest — no spam, unsubscribe anytime.' ?>
      </p>
    </div>
    <form class="newsletter-form big" id="ctaNewsletter" novalidate>
      <input type="email" name="email" placeholder="Enter your email" required aria-label="Email">
      <button class="btn btn-purple" type="submit">Subscribe</button>
    </form>
  </div>
</section>
