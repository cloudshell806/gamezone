</main>

<?php adsterra('footer'); // footer banner slot ?>
<footer class="footer">
  <div class="container footer-grid">

    <div class="footer-brand">
      <a class="brand" href="<?= e(url('/')) ?>">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 48 48" width="30" height="30" fill="none">
            <defs><linearGradient id="gzgf" x1="0" y1="0" x2="48" y2="48">
              <stop offset="0" stop-color="#39ff14"/><stop offset="1" stop-color="#a855f7"/>
            </linearGradient></defs>
            <path d="M14 10h20c6 0 10 4.5 11 10.5l2.2 12.2C47.8 38.5 44 43 38.5 43c-3.6 0-6.4-2-8.5-4.6l-2.3-2.8h-13l-2.3 2.8C18.4 41 15.6 43 12 43 6.5 43 2.7 38.5 3.8 32.7L6 20.5C6.9 14.5 8.5 10 14 10z" fill="url(#gzgf)" opacity=".92"/>
            <rect x="14" y="19" width="8" height="3" rx="1.5" fill="#07090f"/>
            <rect x="16.5" y="16.5" width="3" height="8" rx="1.5" fill="#07090f"/>
          </svg>
        </span>
        <span class="brand-text">Game<span class="accent">Zone</span></span>
      </a>
      <p class="muted"><?= e(SITE_TAGLINE) ?>. Discover, explore and download <strong>legally free</strong> PC, Android, browser and open-source games — every link points to an official or authorized source.</p>
      <div class="socials">
        <a href="<?= e(getSettingCache('facebook_url') ?: '#') ?>" aria-label="Facebook" rel="noopener nofollow" target="_blank"><i class="bi bi-facebook"></i></a>
        <a href="<?= e(getSettingCache('instagram_url') ?: '#') ?>" aria-label="Instagram" rel="noopener nofollow" target="_blank"><i class="bi bi-instagram"></i></a>
        <a href="<?= e(getSettingCache('youtube_url') ?: '#') ?>" aria-label="YouTube" rel="noopener nofollow" target="_blank"><i class="bi bi-youtube"></i></a>
        <a href="<?= e(getSettingCache('twitter_handle') ?: '#') ?>" aria-label="X / Twitter" rel="noopener nofollow" target="_blank"><i class="bi bi-twitter-x"></i></a>
        <a href="<?= e(getSettingCache('discord_url') ?: '#') ?>" aria-label="Discord" rel="noopener nofollow" target="_blank"><i class="bi bi-discord"></i></a>
      </div>
    </div>

    <nav class="footer-col" aria-label="Explore">
      <h4>Explore</h4>
      <a href="<?= e(url('/install')) ?>">Download &amp; Install</a>
      <a href="<?= e(url('/games')) ?>">All Games</a>
      <a href="<?= e(url('/category/action-games')) ?>">Action Games</a>
      <a href="<?= e(url('/category/shooting-games')) ?>">Shooting Games</a>
      <a href="<?= e(url('/category/strategy-games')) ?>">Strategy Games</a>
      <a href="<?= e(url('/category/racing-games')) ?>">Racing Games</a>
      <a href="<?= e(url('/categories')) ?>">All Categories</a>
    </nav>

    <nav class="footer-col" aria-label="Platforms">
      <h4>Platforms</h4>
      <a href="<?= e(url('/games')) ?>?platform=pc">PC Games</a>
      <a href="<?= e(url('/games')) ?>?platform=android">Android Games</a>
      <a href="<?= e(url('/games')) ?>?platform=browser">Browser Games</a>
      <a href="<?= e(url('/blog')) ?>">Gaming News</a>
      <a href="<?= e(url('/contact')) ?>">Contact Us</a>
    </nav>

    <div class="footer-col footer-news">
      <h4>Level up your inbox</h4>
      <p class="muted">Weekly drops: new free games, guides and deals. No spam.</p>
      <form class="newsletter-form" id="newsletterForm" novalidate>
        <input type="email" name="email" placeholder="you@example.com" required aria-label="Email address">
        <button class="btn btn-primary" type="submit">Join</button>
      </form>
      <p class="newsletter-msg" id="newsletterMsg" role="status"></p>
    </div>

  </div>

  <div class="footer-bottom">
    <div class="container">
      <p><?= e(getSettingCache('footer_copyright') ?: '© 2026 GameZone. All rights reserved.') ?></p>
      <p class="muted small">GameZone only links to official stores, developer sites and open-source projects. We never host pirated games.</p>
      <p class="muted small">
        Game metadata: <a href="https://www.thegamesdb.net" target="_blank" rel="noopener nofollow">TheGamesDB.net</a>
      </p>
    </div>
  </div>
</footer>

<button class="to-top" id="toTop" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>

<script>window.GZ_BASE = <?= json_encode(base_path()) ?>; window.GZ_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="<?= e(url('/assets/js/vendor/react.production.min.js')) ?>"></script>
<script src="<?= e(url('/assets/js/vendor/react-dom.production.min.js')) ?>"></script>
<script src="<?= e(url('/assets/js/main.js')) ?>?v=<?= (int) @filemtime(GAMEZONE_ROOT . '/assets/js/main.js') ?>"></script>
<script>
/* PWA: register the service worker (secure contexts only) */
if ('serviceWorker' in navigator && window.isSecureContext) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('<?= e(url('/sw.js')) ?>').catch(function () {});
  });
}
</script>
<?= analytics_snippet() ?>
<?php adsterra_site_wide(); // social bar / push / interstitial ?>
<?php consent_banner(); ?>
</body>
</html>
