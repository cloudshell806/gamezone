<?php
/**
 * GAMEZONE - User dashboard view.
 * Expected: $me, $tab, $stats, $wishlist, $history, $myReviews
 */
$flashes = flash_get_all();
$tabs = [
    'overview'  => ['icon' => 'bi-speedometer2', 'label' => 'Overview'],
    'wishlist'  => ['icon' => 'bi-heart-fill',   'label' => 'Wishlist'],
    'history'   => ['icon' => 'bi-clock-history','label' => 'Downloads'],
    'reviews'   => ['icon' => 'bi-star-fill',    'label' => 'My Reviews'],
    'library'   => ['icon' => 'bi-gift-fill',    'label' => 'Free Library'],
    'settings'  => ['icon' => 'bi-gear',         'label' => 'Settings'],
];
?>
<div class="page-head slim">
  <div class="container">
    <?= breadcrumbs([['label' => 'Home', 'url' => '/'], ['label' => 'Dashboard']]) ?>
    <div class="profile-hero glass">
      <span class="avatar xl">
        <?= $me['avatar'] ? '<img src="' . e(url($me['avatar'])) . '" alt="">' : '<i class="bi bi-person-fill"></i>' ?>
      </span>
      <div class="profile-id">
        <h1><?= e($me['username']) ?></h1>
        <p class="muted">
          <i class="bi bi-envelope"></i> <?= e($me['email']) ?>
          <?php if ((int) $me['email_verified'] === 1): ?>
            <span class="badge badge-green"><i class="bi bi-patch-check-fill"></i> Verified</span>
          <?php else: ?>
            <span class="badge badge-amber">Unverified</span>
          <?php endif; ?>
        </p>
        <p class="muted small">Member since <?= e(date('F Y', strtotime($me['created_at']))) ?></p>
      </div>
      <div class="profile-stats">
        <div class="stat"><strong><?= (int) $stats['wishlist'] ?></strong><span>Wishlist</span></div>
        <div class="stat"><strong><?= (int) $stats['downloads'] ?></strong><span>Downloads</span></div>
        <div class="stat"><strong><?= (int) $stats['reviews'] ?></strong><span>Reviews</span></div>
      </div>
    </div>
  </div>
</div>

<section class="section">
  <div class="container layout-2col">
    <aside class="col-side order-first-mobile">
      <nav class="panel glass tab-nav" aria-label="Dashboard">
        <?php foreach ($tabs as $key => $t): ?>
          <a class="tab-link <?= $tab === $key ? 'active' : '' ?>" href="<?= e(url('/profile')) ?>?tab=<?= e($key) ?>">
            <i class="bi <?= e($t['icon']) ?>"></i> <?= e($t['label']) ?>
          </a>
        <?php endforeach; ?>
        <hr>
        <a class="tab-link danger" href="<?= e(url('/logout')) ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </nav>
    </aside>

    <div class="col-main">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($f['message']) ?></span></div>
      <?php endforeach; ?>

      <?php if ($tab === 'overview'): ?>
        <div class="panel glass">
          <div class="panel-head"><h2><i class="bi bi-speedometer2"></i> Welcome back, <?= e($me['username']) ?>!</h2></div>
          <div class="grid stat-cards">
            <div class="stat-card"><i class="bi bi-heart-fill pink"></i><strong><?= (int) $stats['wishlist'] ?></strong><span>Games in wishlist</span></div>
            <div class="stat-card"><i class="bi bi-download green"></i><strong><?= (int) $stats['downloads'] ?></strong><span>Downloads logged</span></div>
            <div class="stat-card"><i class="bi bi-star-fill gold"></i><strong><?= (int) $stats['reviews'] ?></strong><span>Reviews written</span></div>
          </div>
          <h3 class="sub-head">Recent downloads</h3>
          <?php if (!$history): ?>
            <p class="muted">No downloads yet — <a class="link" href="<?= e(url('/games')) ?>">find your first game</a>.</p>
          <?php else: ?>
            <div class="mini-list">
              <?php foreach (array_slice($history, 0, 5) as $h): ?>
                <a class="mini-card" href="<?= e(url('/games/' . $h['slug'])) ?>">
                  <img src="<?= e(url($h['banner'])) ?>" alt="" width="96" height="54" loading="lazy">
                  <span><strong><?= e($h['title']) ?></strong>
                    <small><?= e(date('M j, Y', strtotime($h['created_at']))) ?> · <?= e($h['label'] ?? 'Official source') ?></small></span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($tab === 'wishlist'): ?>
        <div class="panel glass">
          <div class="panel-head"><h2><i class="bi bi-heart-fill"></i> My Wishlist</h2>
            <span class="muted"><?= count($wishlist) ?> games</span></div>
          <?php if (!$wishlist): ?>
            <div class="empty-state">
              <i class="bi bi-heart"></i>
              <h3>Your wishlist is empty</h3>
              <p class="muted">Tap the heart on any game page to save it here.</p>
              <a class="btn btn-primary" href="<?= e(url('/games')) ?>">Browse games</a>
            </div>
          <?php else: ?>
            <div class="grid cards-grid">
              <?php foreach ($wishlist as $g): $game = $g; require GAMEZONE_ROOT . '/views/partials/game-card.php'; endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($tab === 'history'): ?>
        <div class="panel glass">
          <div class="panel-head"><h2><i class="bi bi-clock-history"></i> Download History</h2>
            <span class="muted"><?= count($history) ?> entries</span></div>
          <?php if (!$history): ?>
            <div class="empty-state">
              <i class="bi bi-download"></i>
              <h3>No downloads yet</h3>
              <p class="muted">Games you download will appear here.</p>
            </div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th>Game</th><th>Source</th><th>Date</th><th></th></tr></thead>
                <tbody>
                  <?php foreach ($history as $h): ?>
                    <tr>
                      <td>
                        <a class="table-game" href="<?= e(url('/games/' . $h['slug'])) ?>">
                          <img src="<?= e(url($h['banner'])) ?>" alt="" width="64" height="36" loading="lazy">
                          <?= e($h['title']) ?>
                        </a>
                      </td>
                      <td><?= e($h['label'] ?? 'Official') ?></td>
                      <td class="muted"><?= e(date('M j, Y g:i A', strtotime($h['created_at']))) ?></td>
                      <td>
                        <?php if ($h['url']): ?>
                          <a class="btn btn-ghost btn-sm" href="<?= e($h['url']) ?>" target="_blank" rel="noopener nofollow">Open</a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($tab === 'reviews'): ?>
        <div class="panel glass">
          <div class="panel-head"><h2><i class="bi bi-star-fill"></i> My Reviews</h2></div>
          <?php if (!$myReviews): ?>
            <div class="empty-state">
              <i class="bi bi-chat-dots"></i>
              <h3>No reviews yet</h3>
              <p class="muted">Review the games you have played to help others.</p>
            </div>
          <?php else: ?>
            <div class="review-list">
              <?php foreach ($myReviews as $r): ?>
                <article class="review-item">
                  <div class="review-body">
                    <?php $score = (float) $r['rating']; $size = 'sm'; require GAMEZONE_ROOT . '/views/partials/stars.php'; ?>
                    <h4>
                      <a class="link" href="<?= e(url('/games/' . $r['game_slug'])) ?>"><?= e($r['game_title']) ?></a>
                      <?php if ($r['title']): ?> — <?= e($r['title']) ?><?php endif; ?>
                    </h4>
                    <p><?= nl2br(e($r['body'])) ?></p>
                    <div class="review-foot">
                      <span class="badge badge-<?= $r['status'] === 'approved' ? 'green' : 'amber' ?>"><?= e(ucfirst($r['status'])) ?></span>
                      <span class="muted small"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></span>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($tab === 'library'): ?>
        <div class="panel glass">
          <div class="panel-head">
            <h2><i class="bi bi-gift-fill"></i> My Free Library</h2>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/free-games')) ?>">
              <i class="bi bi-fire"></i> Browse live giveaways
            </a>
          </div>
          <?php if (!empty($library)): ?>
            <div class="giveaway-grid library-grid">
              <?php foreach ($library as $gw): ?>
                <article class="giveaway-card">
                  <div class="giveaway-media">
                    <?php if (!empty($gw['image_url'])): ?>
                      <img src="<?= e($gw['image_url']) ?>" alt="<?= e($gw['title']) ?>"
                           loading="lazy" width="400" height="225">
                    <?php else: ?>
                      <img src="<?= e(url('/assets/images/og-default.jpg')) ?>" alt="<?= e($gw['title']) ?>"
                           loading="lazy" width="400" height="225">
                    <?php endif; ?>
                    <span class="free-badge">CLAIMED ✓</span>
                  </div>
                  <div class="giveaway-body">
                    <span class="giveaway-store"><i class="bi bi-shop"></i> <?= e($gw['store']) ?></span>
                    <h3 class="giveaway-title"><?= e($gw['title']) ?></h3>
                    <p class="giveaway-countdown">
                      <i class="bi bi-check2-circle"></i> Claimed <?= e(date('M j, Y', strtotime($gw['claimed_at']))) ?>
                    </p>
                    <div class="giveaway-actions">
                      <a class="btn btn-primary btn-sm" href="<?= e($gw['claim_url']) ?>" target="_blank" rel="noopener nofollow">
                        Open store <i class="bi bi-box-arrow-up-right"></i>
                      </a>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <i class="bi bi-gift"></i>
              <h3>Your library is empty</h3>
              <p>Save giveaways from the <a href="<?= e(url('/free-games')) ?>">Free Games Hub</a> and they'll show up here.</p>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($tab === 'settings'): ?>
        <div class="panel glass">
          <div class="panel-head"><h2><i class="bi bi-gear"></i> Profile Settings</h2></div>
          <form method="post" action="<?= e(url('/profile')) ?>" enctype="multipart/form-data" class="settings-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-grid">
              <label class="field"><span>Username</span>
                <input type="text" value="<?= e($me['username']) ?>" disabled>
              </label>
              <label class="field"><span>Email</span>
                <input type="email" value="<?= e($me['email']) ?>" disabled>
              </label>
            </div>

            <label class="field"><span>Bio</span>
              <textarea name="bio" rows="3" maxlength="255"
                        placeholder="Tell other gamers about yourself..."><?= e($me['bio'] ?? '') ?></textarea>
            </label>

            <label class="field"><span>Avatar (JPG/PNG/WEBP, max 5 MB)</span>
              <input type="file" name="avatar" accept="image/*">
            </label>

            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Save changes</button>
          </form>

          <hr>
          <div class="danger-zone">
            <h3><i class="bi bi-exclamation-triangle-fill"></i> Account</h3>
            <p class="muted small">Password changes use the secure email reset flow.</p>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/forgot-password')) ?>">Reset password via email</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
