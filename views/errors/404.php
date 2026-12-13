<?php
/** GAMEZONE - 404 error page. Expected: $seo */
?>
<section class="section error-page">
  <div class="container">
    <div class="error-code gradient-text">404</div>
    <h1>Respawn point not found</h1>
    <p class="muted">The page you are looking for was looted, moved or never existed.</p>
    <div class="error-actions">
      <a class="btn btn-primary btn-lg" href="<?= e(url('/')) ?>"><i class="bi bi-house-fill"></i> Back home</a>
      <a class="btn btn-ghost btn-lg" href="<?= e(url('/games')) ?>"><i class="bi bi-controller"></i> Browse games</a>
    </div>
    <form class="hero-search slim" role="search" action="<?= e(url('/search')) ?>" method="get">
      <i class="bi bi-search"></i>
      <input type="search" name="q" placeholder="Search for a game..." aria-label="Search games">
      <button class="btn btn-purple" type="submit">Search</button>
    </form>
  </div>
</section>
