<?php
/**
 * GAMEZONE - Free Games Hub (/free-games)
 * Limited-time giveaways with countdowns, claim tracker, F2P spotlight,
 * curated free alternatives, price alerts and the Freebie Champions board.
 */
$active   = $active ?? [];
$expired  = $expired ?? [];
$f2p      = $f2p ?? [];
$lists    = $lists ?? [];
$champions = $champions ?? [];
?>

<!-- ============ HUB HERO ============ -->
<section class="hero hero-compact">
  <div class="hero-glow hero-glow-1" aria-hidden="true"></div>
  <div class="hero-glow hero-glow-2" aria-hidden="true"></div>
  <div class="container hero-inner">
    <p class="hero-kicker"><i class="bi bi-gift-fill"></i> 100% legit · official store claim links only</p>
    <h1 class="hero-title">Free Games <span class="gradient-text">Hub</span></h1>
    <p class="hero-sub">
      Every limited-time giveaway from the official stores, in one place.
      Countdowns, official claim links and your personal <strong>Free Library</strong>.
      <?php if ($activeCount ?? 0): ?>
        <span class="live-pill"><span class="live-dot"></span> <?= (int) $activeCount ?> live right now</span>
      <?php endif; ?>
    </p>
    <div class="hero-stats">
      <div class="stat"><span class="stat-num"><?= (int) $activeCount ?></span><span class="stat-label">Live giveaways</span></div>
      <div class="stat"><span class="stat-num"><?= count($expired) ?>+</span><span class="stat-label">Recently ended</span></div>
      <div class="stat"><span class="stat-num">₹0</span><span class="stat-label">Cost to claim</span></div>
    </div>
  </div>
</section>

<!-- ============ ACTIVE GIVEAWAYS ============ -->
<section class="section">
  <div class="container">
    <div class="section-head accent-green">
      <h2><span class="sec-icon"><i class="bi bi-fire"></i></span>Claim Now — Ending Soon</h2>
    </div>

    <?php if ($active): ?>
      <div class="grid giveaway-grid">
        <?php foreach ($active as $gw):
          $claimed = is_logged_in() && Giveaway::claimedBy((int) $gw['id'], (int) current_user()['id']); ?>
          <article class="giveaway-card" data-giveaway="<?= (int) $gw['id'] ?>">
            <div class="giveaway-media">
              <?php if (!empty($gw['image_url'])): ?>
                <img src="<?= e($gw['image_url']) ?>" alt="<?= e($gw['game_name']) ?> free on <?= e($gw['store']) ?>"
                     loading="lazy" width="400" height="225">
              <?php else: ?>
                <img src="<?= e(url('/assets/images/og-default.jpg')) ?>" alt="<?= e($gw['game_name']) ?>"
                     loading="lazy" width="400" height="225">
              <?php endif; ?>
              <span class="free-badge pulse">100% FREE</span>
              <?php if (!empty($gw['regular_price'])): ?>
                <span class="was-price">was <?= e($gw['regular_price']) ?></span>
              <?php endif; ?>
            </div>
            <div class="giveaway-body">
              <span class="giveaway-store"><i class="bi bi-shop"></i> <?= e($gw['store']) ?></span>
              <h3 class="giveaway-title"><?= e($gw['game_name']) ?></h3>
              <?php if (!empty($gw['description'])): ?>
                <p class="giveaway-desc"><?= e(truncate_text($gw['description'], 110)) ?></p>
              <?php endif; ?>
              <?php if (!empty($gw['end_date'])): ?>
                <p class="giveaway-countdown" data-countdown="<?= e(date('c', strtotime($gw['end_date']))) ?>">
                  <i class="bi bi-stopwatch"></i> <span class="cd-text">Loading…</span>
                </p>
              <?php else: ?>
                <p class="giveaway-countdown"><i class="bi bi-infinity"></i> No fixed end date</p>
              <?php endif; ?>
              <div class="giveaway-actions">
                <a class="btn btn-primary btn-sm" href="<?= e($gw['claim_url']) ?>" target="_blank" rel="noopener nofollow">
                  Claim on <?= e($gw['store']) ?> <i class="bi bi-box-arrow-up-right"></i>
                </a>
                <button class="btn btn-ghost btn-sm claim-btn <?= $claimed ? 'is-claimed' : '' ?>"
                        data-claim="<?= (int) $gw['id'] ?>" <?= $claimed ? 'disabled' : '' ?>>
                  <i class="bi <?= $claimed ? 'bi-check-circle-fill' : 'bi-bookmark-plus' ?>"></i>
                  <?= $claimed ? 'In library' : 'Save' ?>
                </button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state glass">
        <i class="bi bi-hourglass-split"></i>
        <h3>No live giveaways at this moment</h3>
        <p>Add giveaways manually and they'll appear here with countdowns and official claim links.</p>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ FREE-TO-PLAY SPOTLIGHT ============ -->
<?php if ($f2p): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head accent-purple">
      <h2><span class="sec-icon"><i class="bi bi-stars"></i></span>Always Free — Free-to-Play Spotlight</h2>
      <a class="view-all" href="<?= e(url('/games')) ?>">All free games <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="grid cards-grid">
      <?php foreach ($f2p as $g): $game = $g; require GAMEZONE_ROOT . '/views/partials/game-card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ PRICE ALERT + NEWSLETTER ============ -->
<section class="section">
  <div class="container">
    <div class="alert-split">
      <div class="glass alert-panel">
        <span class="panel-icon"><i class="bi bi-bell-fill"></i></span>
        <h3>Waiting for a paid game to go free?</h3>
        <p>Tell us which game you want — we'll email you the moment it hits a 100% off giveaway.</p>
        <form class="alert-form" id="alertForm">
          <div class="input-row">
            <input type="text" name="game_title" id="alertGame" required maxlength="191"
                   placeholder="e.g. GTA V, Cyberpunk2077…" aria-label="Game name">
            <input type="email" name="email" id="alertEmail" maxlength="191"
                   placeholder="you@example.com" aria-label="Email"
                   <?= is_logged_in() ? 'value="' . e(current_user()['email'] ?? '') . '"' : 'required' ?>>
          </div>
          <button class="btn btn-primary" type="submit">
            <i class="bi bi-bell"></i> Notify me when it's free
          </button>
          <p class="form-msg" id="alertMsg" role="status"></p>
        </form>
      </div>

      <div class="glass alert-panel">
        <span class="panel-icon purple"><i class="bi bi-envelope-paper-fill"></i></span>
        <h3>Weekly Freebie Digest</h3>
        <p>One email each week — every giveaway that's live, ending soon and newly announced.</p>
        <form class="alert-form" id="newsletterForm">
          <div class="input-row">
            <input type="email" name="email" required maxlength="191"
                   placeholder="you@example.com" aria-label="Email for newsletter">
          </div>
          <button class="btn btn-primary" type="submit">
            <i class="bi bi-send"></i> Subscribe to the digest
          </button>
          <p class="form-msg" id="newsletterMsg" role="status"></p>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ============ CURATED FREE ALTERNATIVES ============ -->
<?php foreach ($lists as $i => $list): ?>
<section class="section <?= $i % 2 ? '' : 'section-alt' ?>">
  <div class="container">
    <div class="section-head accent-cyan">
      <h2><span class="sec-icon"><i class="bi bi-compass-fill"></i></span><?= e($list['title']) ?></h2>
      <span class="section-note"><?= e($list['note']) ?></span>
    </div>
    <div class="grid cards-grid">
      <?php foreach ($list['items'] as $g): $game = $g; require GAMEZONE_ROOT . '/views/partials/game-card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<!-- ============ FREEBIE CHAMPIONS ============ -->
<?php if ($champions): ?>
<section class="section">
  <div class="container">
    <div class="section-head accent-green">
      <h2><span class="sec-icon"><i class="bi bi-trophy-fill"></i></span>Freebie Champions</h2>
      <span class="section-note">Members who grabbed the most free games this month</span>
    </div>
    <div class="champions-row">
      <?php foreach ($champions as $i => $c): ?>
        <div class="champion-chip glass">
          <span class="champion-rank"><?= ['🥇','🥈','🥉','4th','5th'][$i] ?? ($i + 1) ?></span>
          <span class="champion-name"><?= e($c['username']) ?></span>
          <span class="champion-count"><?= (int) $c['claims'] ?> claimed</span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ ENDED ARCHIVE ============ -->
<?php if ($expired): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head accent-purple">
      <h2><span class="sec-icon"><i class="bi bi-clock-history"></i></span>Recently Ended</h2>
      <span class="section-note">Missed these? Set an alert above — they often come back.</span>
    </div>
    <div class="ended-row">
      <?php foreach ($expired as $gw): ?>
        <div class="ended-chip glass">
          <span class="ended-name"><?= e($gw['game_name']) ?></span>
          <span class="ended-store"><?= e($gw['store']) ?></span>
          <?php if (!empty($gw['end_date'])): ?>
            <span class="ended-date">ended <?= e(date('M j, Y', strtotime($gw['end_date']))) ?></span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
