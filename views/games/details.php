<?php
/**
 * GAMEZONE - Game details (SEO page)
 * Expected: $game, $categories, $screenshots, $links, $related,
 *           $reviews, $dist, $inWishlist, $hasReviewed, $breadcrumb
 */
$plats     = platform_labels($game['platforms']);
$rating    = (float) $game['avg_rating'];
$minReq    = array_filter(array_map('trim', explode("\n", (string) $game['sys_req_min'])));
$recReq    = array_filter(array_map('trim', explode("\n", (string) $game['sys_req_rec'])));
$langs     = array_filter(array_map('trim', explode(',', (string) $game['languages'])));
$totalRev  = (int) ($dist['total'] ?? 0);
$user      = current_user();
$videoId   = trim((string) ($game['video_embed'] ?? ''));
$liveGiveaway = Giveaway::forGame((string) $game['slug']);
?>

<div class="game-hero" style="--banner: url('<?= e(url($game['banner'])) ?>')">
  <div class="container">
    <?= breadcrumbs($breadcrumb) ?>

    <div class="game-head glass">
      <div class="game-logo">
        <img src="<?= e(url($game['logo'])) ?>" alt="<?= e($game['title']) ?> logo" width="120" height="120" decoding="async">
      </div>

      <div class="game-head-main">
        <div class="game-tags">
          <?php foreach ($categories as $c): ?>
            <a class="chip small" href="<?= e(url('/category/' . $c['slug'])) ?>"
               style="--cat: <?= e($c['color'] ?: '#39ff14') ?>"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
          <?php if ((int) $game['is_trending'] === 1): ?>
            <span class="flag flag-trending"><i class="bi bi-fire"></i> Trending</span>
          <?php endif; ?>
        </div>

        <h1 class="game-title"><?= e($game['title']) ?></h1>

        <?php if ($liveGiveaway): ?>
          <a class="giveaway-banner" href="<?= e(url('/free-games')) ?>">
            <span class="free-badge pulse">100% FREE NOW</span>
            <?php if (!empty($liveGiveaway['end_date'])): ?>
              <span class="giveaway-countdown" data-countdown="<?= e(date('c', strtotime($liveGiveaway['end_date']))) ?>">
                <i class="bi bi-stopwatch"></i> <span class="cd-text">Ending soon…</span>
              </span>
            <?php endif; ?>
            <span class="giveaway-banner-cta">Claim on <?= e($liveGiveaway['store']) ?> <i class="bi bi-arrow-right"></i></span>
          </a>
        <?php endif; ?>

        <div class="game-quickmeta">
          <span class="rating big" title="<?= e(number_format($rating, 2)) ?>">
            <i class="bi bi-star-fill"></i> <?= $rating > 0 ? e(number_format($rating, 1)) : '—' ?>
            <small>(<?= number_format($totalRev) ?> reviews)</small>
          </span>
          <span class="dot">•</span>
          <span><i class="bi bi-download"></i> <?= e(short_number((int) $game['downloads'])) ?> downloads</span>
          <span class="dot">•</span>
          <span><i class="bi bi-eye"></i> <?= e(short_number((int) $game['views'])) ?> views</span>
          <?php if ($game['release_date']): ?>
            <span class="dot">•</span>
            <span><i class="bi bi-calendar3"></i> <?= e(date('M j, Y', strtotime($game['release_date']))) ?></span>
          <?php endif; ?>
        </div>

        <div class="game-platrow">
          <?php foreach ($plats as $p): ?>
            <span class="chip platform"><i class="bi <?= e(['PC (Windows)' => 'bi-pc-display', 'Android' => 'bi-google-play', 'Web Browser' => 'bi-globe2'][$p] ?? 'bi-joystick') ?>"></i> <?= e($p) ?></span>
          <?php endforeach; ?>
          <span class="chip size"><i class="bi bi-hdd"></i> <?= e($game['file_size'] ?: 'N/A') ?></span>
          <span class="chip"><i class="bi bi-tag"></i> v<?= e($game['version'] ?: 'latest') ?></span>
        </div>
      </div>

      <div class="game-head-actions">
        <?php if ($links): ?>
          <a class="btn btn-primary btn-lg btn-block" id="mainDownloadBtn"
             href="<?= e(url('/download/' . $game['id'] . '?link=' . $links[0]['id'])) ?>">
            <i class="bi bi-download"></i> Free Download
          </a>
          <span class="verified-note"><i class="bi bi-patch-check-fill"></i> Verified official source</span>
        <?php endif; ?>
        <?php if (!empty($game['affiliate_url'])): ?>
          <a class="btn btn-ghost btn-block affiliate-cta" href="<?= e($game['affiliate_url']) ?>"
             target="_blank" rel="sponsored nofollow noopener">
            <i class="bi bi-shop"></i> Shop on store
          </a>
          <span class="verified-note affiliate-note"><i class="bi bi-info-circle"></i> Affiliate link — we may earn a small commission</span>
        <?php endif; ?>
        <button class="btn btn-ghost btn-block <?= $inWishlist ? 'active' : '' ?>" id="wishlistBtn"
                data-game="<?= (int) $game['id'] ?>" type="button">
          <i class="bi <?= $inWishlist ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
          <span><?= $inWishlist ? 'In Wishlist' : 'Add to Wishlist' ?></span>
        </button>
      </div>
    </div>
  </div>
</div>

<section class="section">
  <div class="container layout-2col">

    <div class="col-main">

      <!-- Gallery -->
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-images"></i> Screenshots &amp; Media</h2></div>
        <div class="gallery">
          <figure class="gallery-item wide">
            <img src="<?= e(url($game['banner'])) ?>" alt="<?= e($game['title']) ?> key art"
                 width="960" height="540" decoding="async">
          </figure>
          <?php foreach ($screenshots as $i => $s): ?>
            <?php if ($s['type'] === 'video' && $s['embed_id']): ?>
              <figure class="gallery-item video">
                <iframe src="https://www.youtube-nocookie.com/embed/<?= e($s['embed_id']) ?>"
                        title="<?= e($s['alt_text'] ?: $game['title'] . ' trailer') ?>"
                        loading="lazy" allowfullscreen></iframe>
              </figure>
            <?php else: ?>
              <figure class="gallery-item">
                <img src="<?= e(url($s['url'])) ?>"
                     alt="<?= e($s['alt_text'] ?: $game['title'] . ' screenshot ' . ($i + 1)) ?>"
                     width="480" height="270" loading="lazy" decoding="async">
              </figure>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php if ($videoId): ?>
            <figure class="gallery-item video">
              <iframe src="https://www.youtube-nocookie.com/embed/<?= e($videoId) ?>"
                      title="<?= e($game['title']) ?> official trailer" loading="lazy" allowfullscreen></iframe>
            </figure>
          <?php endif; ?>
        </div>
      </div>

      <!-- Description -->
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-file-text"></i> About This Game</h2></div>
        <div class="prose">
          <p class="lead"><?= e($game['summary']) ?></p>
          <?= nl2br(e($game['description'])) ?>
        </div>

        <?php adsterra('inline'); // in-content banner ?>

        <div class="info-table">
          <div><span>Developer</span><strong><?= e($game['developer'] ?: 'Unknown') ?></strong></div>
          <div><span>Publisher</span><strong><?= e($game['publisher'] ?: 'Unknown') ?></strong></div>
          <div><span>Release Date</span><strong><?= $game['release_date'] ? e(date('F j, Y', strtotime($game['release_date']))) : 'TBA' ?></strong></div>
          <div><span>Platform</span><strong><?= e(implode(', ', $plats)) ?></strong></div>
          <div><span>Version</span><strong><?= e($game['version'] ?: 'Latest') ?></strong></div>
          <div><span>File Size</span><strong><?= e($game['file_size'] ?: 'N/A') ?></strong></div>
          <div><span>Languages</span><strong><?= e(implode(', ', $langs) ?: 'English') ?></strong></div>
          <div><span>Category</span><strong>
            <?php foreach ($categories as $i => $c): ?>
              <a href="<?= e(url('/category/' . $c['slug'])) ?>"><?= e($c['name']) ?></a><?= $i < count($categories) - 1 ? ', ' : '' ?>
            <?php endforeach; ?>
          </strong></div>
        </div>
      </div>

      <!-- System requirements -->
      <?php if ($minReq): ?>
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-pc-display"></i> System Requirements</h2></div>
        <div class="sysreq-grid">
          <div class="sysreq min">
            <h3><i class="bi bi-check-circle"></i> Minimum</h3>
            <ul><?php foreach ($minReq as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
          </div>
          <?php if ($recReq): ?>
          <div class="sysreq rec">
            <h3><i class="bi bi-rocket-takeoff"></i> Recommended</h3>
            <ul><?php foreach ($recReq as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Install instructions -->
      <?php if ($game['install_instructions']): ?>
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-list-steps"></i> Installation Instructions</h2></div>
        <ol class="steps">
          <?php foreach (array_filter(array_map('trim', explode("\n", $game['install_instructions']))) as $step): ?>
            <li><?= e(preg_replace('/^\d+\.\s*/', '', $step)) ?></li>
          <?php endforeach; ?>
        </ol>
        <p class="muted small" style="margin-top:.5rem"><i class="bi bi-arrow-right-circle"></i> <a class="link" href="<?= e(url('/install')) ?>">Full legal download &amp; install guide</a></p>
      </div>
      <?php endif; ?>

      <!-- Download links -->
      <div class="panel glass" id="downloads">
        <div class="panel-head"><h2><i class="bi bi-link-45deg"></i> Download Links</h2></div>
        <p class="muted small"><i class="bi bi-shield-check"></i> All sources are official stores, developer websites or authorized platforms. GameZone never hosts pirated files.</p>
        <div class="dl-list">
          <?php foreach ($links as $i => $l): ?>
            <a class="dl-item" href="<?= e(url('/download/' . $game['id'] . '?link=' . $l['id'])) ?>"
               rel="nofollow noopener" target="_blank">
              <span class="dl-icon"><i class="bi <?= e(['official_store' => 'bi-steam', 'platform' => 'bi-globe', 'developer' => 'bi-shop', 'authorized' => 'bi-patch-check'][$l['source_type']] ?? 'bi-download') ?>"></i></span>
              <span class="dl-main">
                <strong><?= e($l['label']) ?></strong>
                <small><?= e(ucfirst(str_replace('_', ' ', $l['source_type']))) ?>
                  <?= $l['file_type'] ? ' · ' . e(strtoupper($l['file_type'])) : '' ?>
                  <?= $l['file_size'] ? ' · ' . e($l['file_size']) : '' ?></small>
              </span>
              <?php if ((int) $l['is_verified'] === 1): ?>
                <span class="badge badge-green"><i class="bi bi-patch-check-fill"></i> Verified</span>
              <?php endif; ?>
              <span class="btn btn-primary btn-sm">Download</span>
            </a>
          <?php endforeach; ?>
          <?php if (!$links): ?>
            <p class="muted">No download source available yet — check back soon.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Reviews -->
      <div class="panel glass" id="reviews">
        <div class="panel-head">
          <h2><i class="bi bi-chat-dots"></i> Ratings &amp; Reviews</h2>
          <span class="muted"><?= number_format($totalRev) ?> total</span>
        </div>

        <div class="review-summary">
          <div class="score-block">
            <div class="score"><?= $rating > 0 ? e(number_format($rating, 1)) : '—' ?></div>
            <?php $score = $rating; require __DIR__ . '/../partials/stars.php'; ?>
            <span class="muted small"><?= number_format($totalRev) ?> reviews</span>
          </div>
          <div class="dist-bars">
            <?php for ($n = 5; $n >= 1; $n--):
                $count = (int) ($dist['dist'][$n] ?? 0);
                $pct = $totalRev > 0 ? round($count / $totalRev * 100) : 0; ?>
              <div class="dist-row">
                <span class="dist-star"><?= $n ?> <i class="bi bi-star-fill"></i></span>
                <span class="bar"><span style="width: <?= $pct ?>%"></span></span>
                <span class="dist-num"><?= $count ?></span>
              </div>
            <?php endfor; ?>
          </div>
        </div>

        <!-- Review form -->
        <div class="review-form-wrap">
          <?php if (!is_logged_in()): ?>
            <div class="notice">
              <i class="bi bi-info-circle"></i>
              <a href="<?= e(url('/login')) ?>?next=<?= urlencode('/games/' . $game['slug'] . '#reviews') ?>">Log in</a>
              to write a review.
            </div>
          <?php elseif ($hasReviewed): ?>
            <div class="notice success"><i class="bi bi-check2-circle"></i> You have already reviewed this game. Thanks!</div>
          <?php else: ?>
            <form class="review-form" id="reviewForm" data-game="<?= (int) $game['id'] ?>">
              <h3>Write a review</h3>
              <div class="star-picker" role="radiogroup" aria-label="Your rating">
                <?php for ($n = 1; $n <= 5; $n++): ?>
                  <button type="button" class="star-pick" data-val="<?= $n ?>" role="radio" aria-checked="false" aria-label="<?= $n ?> stars">
                    <i class="bi bi-star"></i>
                  </button>
                <?php endfor; ?>
                <input type="hidden" name="rating" id="ratingInput" value="0">
              </div>
              <input type="text" name="title" maxlength="150" placeholder="Review headline (optional)" aria-label="Review headline">
              <textarea name="body" rows="4" required minlength="10" maxlength="4000"
                        placeholder="Share your experience with <?= e($game['title']) ?>... (min 10 characters)" aria-label="Review text"></textarea>
              <button class="btn btn-purple" type="submit"><i class="bi bi-send"></i> Submit review</button>
              <p class="form-msg" id="reviewMsg" role="status"></p>
            </form>
          <?php endif; ?>
        </div>

        <!-- Review list -->
        <div class="review-list">
          <?php if (!$reviews['items']): ?>
            <p class="muted">No reviews yet — be the first to share your thoughts!</p>
          <?php endif; ?>
          <?php foreach ($reviews['items'] as $r): ?>
            <article class="review-item">
              <div class="reviewer">
                <span class="avatar"><?= $r['avatar'] ? '<img src="' . e(url($r['avatar'])) . '" alt="">' : '<i class="bi bi-person-fill"></i>' ?></span>
                <div>
                  <strong><?= e($r['username']) ?></strong>
                  <time class="muted small" datetime="<?= e($r['created_at']) ?>"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></time>
                </div>
              </div>
              <div class="review-body">
                <?php $score = (float) $r['rating']; $size = 'sm'; require __DIR__ . '/../partials/stars.php'; ?>
                <?php if ($r['title']): ?><h4><?= e($r['title']) ?></h4><?php endif; ?>
                <p><?= nl2br(e($r['body'])) ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($reviews['pages'] > 1): ?>
          <?php
          $result = ['page' => $reviews['page'], 'pages' => $reviews['pages']];
          $query  = ['review_page' => 1];
          $basePath = '/games/' . $game['slug'];
          // pagination for reviews uses review_page param - custom build:
          ?>
          <nav class="pagination" aria-label="Review pages">
            <?php for ($i = 1; $i <= $reviews['pages']; $i++): ?>
              <?php if ($i === $reviews['page']): ?>
                <span class="page-btn current" aria-current="page"><?= $i ?></span>
              <?php else: ?>
                <a class="page-btn" href="<?= e(url('/games/' . $game['slug'])) ?>?review_page=<?= $i ?>#reviews"><?= $i ?></a>
              <?php endif; ?>
            <?php endfor; ?>
          </nav>
        <?php endif; ?>
      </div>

    </div>

    <!-- Sidebar -->
    <aside class="col-side">
      <div class="panel glass side-info">
        <h3><i class="bi bi-info-circle-fill"></i> Game Info</h3>
        <ul class="kv">
          <li><span>Developer</span><strong><?= e($game['developer'] ?: '—') ?></strong></li>
          <li><span>Publisher</span><strong><?= e($game['publisher'] ?: '—') ?></strong></li>
          <li><span>Released</span><strong><?= $game['release_date'] ? e(date('M Y', strtotime($game['release_date']))) : '—' ?></strong></li>
          <li><span>Size</span><strong><?= e($game['file_size'] ?: '—') ?></strong></li>
          <li><span>Version</span><strong><?= e($game['version'] ?: '—') ?></strong></li>
          <li><span>Rating</span><strong><?= $rating > 0 ? e(number_format($rating, 1)) . ' / 5' : 'Not yet rated' ?></strong></li>
        </ul>
        <?php if ($links): ?>
          <a class="btn btn-primary btn-block" href="<?= e(url('/download/' . $game['id'] . '?link=' . $links[0]['id'])) ?>">
            <i class="bi bi-download"></i> Download <?= e($game['title']) ?>
          </a>
        <?php endif; ?>
        <?php if (!empty($game['affiliate_url'])): ?>
          <a class="btn btn-ghost btn-block affiliate-cta" href="<?= e($game['affiliate_url']) ?>"
             target="_blank" rel="sponsored nofollow noopener" style="margin-top:.6rem">
            <i class="bi bi-shop"></i> Shop on store
          </a>
          <p class="affiliate-note small muted" style="margin:.45rem 0 0; text-align:center">
            <i class="bi bi-info-circle"></i> Affiliate link — we may earn a small commission
          </p>
        <?php endif; ?>
      </div>

      <?php $slot = 'sidebar'; require __DIR__ . '/../partials/ad.php'; ?>
      <?php adsterra('sidebar'); // Adsterra sidebar banner ?>

      <?php if ($related): ?>
        <div class="panel glass side-related">
          <h3><i class="bi bi-collection-fill"></i> Related Games</h3>
          <?php foreach ($related as $g): ?>
            <a class="mini-card" href="<?= e(url('/games/' . $g['slug'])) ?>">
              <img src="<?= e(url($g['banner'])) ?>" alt="" width="96" height="54" loading="lazy" decoding="async">
              <span>
                <strong><?= e($g['title']) ?></strong>
                <small><i class="bi bi-star-fill"></i> <?= $g['avg_rating'] > 0 ? e(number_format((float) $g['avg_rating'], 1)) : 'New' ?>
                  · <?= e(short_number((int) $g['downloads'])) ?> dl</small>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </aside>

  </div>
</section>
