<?php
/**
 * GAMEZONE - Download & Install guide (legal)
 * Expected: $seo
 */
?>
<div class="page-head">
  <div class="container">
    <?= breadcrumbs([['label' => 'Home', 'url' => '/'], ['label' => 'Download &amp; Install']]) ?>
    <h1 class="page-title">Download &amp; Install <span class="gradient-text">Legal</span> Free Games</h1>
    <p class="page-sub">The official, legal way to get and install free games. GameZone only links to official stores, authorized platforms and developers — we never host or distribute files.</p>
  </div>
</div>

<section class="section">
  <div class="container layout-2col">

    <div class="col-main">

      <!-- The law of the land -->
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-patch-check-fill"></i> The rule that matters</h2></div>
        <p>Every game on GameZone links to an <strong>official store page, developer website or authorized platform</strong>. Nothing is hosted by GameZone, and the platform handles the download, verification, updates and warranty.</p>
        <p class="muted">That is the legal path. If the file lands on your PC via anything else — random installer sites, torrent sites, modded "cracked" downloads — the game is unverified, the file is tampered with, and whoever published it is not its owner.</p>
        <div class="alert alert-info">
          <i class="bi bi-shield-lock-fill"></i>
          <span><strong>Free ≠ pirated.</strong> Free-to-play games are official games, free to download — the game itself is yours to keep. Let the developer or platform bring you the game.</span>
        </div>
      </div>

      <!-- The 4 steps -->
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-list-ol"></i> How it works — four steps</h2></div>
        <ol class="steps">
          <li><strong>Find the game</strong> in the catalog — PC, Android, browser or open-source. Every listing carries a link to the official source.</li>
          <li><strong>Click "Free Download"</strong> — GameZone records a click and opens the official page in a new tab. You are always redirected, never to a file GameZone hosts.</li>
          <li><strong>Complete the official page's own step</strong> — sign in, create an account or, for browser games, simply play in the page itself.</li>
          <li><strong>Install or launch</strong> exactly as the official page tells you. For PC games the official store/platform handles the download and the installer; for browser games no install is needed at all; for Android the official app page installs it for you.</li>
        </ol>
      </div>

      <!-- Platform table -->
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-pc-display"></i> Platform by platform</h2></div>
        <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Platform</th><th>The official way</th><th>Install?</th></tr></thead>
          <tbody>
            <tr><td><strong>PC — Windows / Linux / macOS</strong></td><td>Official game store or authorized platform page (Steam, Epic, GOG, official store)</td><td>Yes — the official store or platform installs it</td></tr>
            <tr><td><strong>Browser (in-browser play)</strong></td><td>Open the official page in a modern browser</td><td>No — play in-browser</td></tr>
            <tr><td><strong>Android</strong></td><td>Official app store or official platform app page (Google Play / authorized store)</td><td>Yes — the official app page installs it</td></tr>
            <tr><td><strong>Open source / free-to-play open-source games</strong></td><td>Official repository or publisher page (GitHub, official site)</td><td>Per the official page's instructions</td></tr>
          </tbody>
        </table>
        </div>
      </div>

      <!-- Visual download flow -->
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-box-arrow-down-right"></i> What happens when you download</h2></div>
        <ol class="steps">
          <li>The link on the game page points to the <strong>official game page</strong>, never to a file GameZone hosts.</li>
          <li>GameZone logs the visit so you can see it, nothing more.</li>
          <li>The official page does the rest — its store, its CDN, its installer, its updates.</li>
        </ol>
      </div>

      <!-- Safety checklist -->
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-shield-fill-check"></i> Install safely — do this</h2></div>
        <ul class="checklist">
          <li><i class="bi bi-check2-circle"></i> Only use the official link on the game page — never a random installer site.</li>
          <li><i class="bi bi-check2-circle"></i> Only download APKs from the official app store or the official app page.</li>
          <li><i class="bi bi-check2-circle"></i> Keep your OS and browsers updated — modern installers rely on them.</li>
          <li><i class="bi bi-check2-circle"></i> Let your antivirus/defender scan the download when it runs.</li>
        </ul>
        <h3 class="checklist-title"><i class="bi bi-x-octagon"></i> Never</h3>
        <ul class="checklist danger">
          <li><i class="bi bi-x-circle"></i> Do not install games from "cracked", "free" or "modded" download sites.</li>
          <li><i class="bi bi-x-circle"></i> Do not install random "setup.exe"/".exe" or ".apk" files from unofficial mirrors — they are not verified and can carry malware.</li>
          <li><i class="bi bi-x-circle"></i> Do not enable "Unknown Sources" on Android unless an official app clearly instructs it.</li>
        </ul>
      </div>

    </div>

    <aside class="col-side">
      <div class="panel glass side-info">
        <h3><i class="bi bi-info-circle-fill"></i> The official way, in short</h3>
        <ul class="kv">
          <li><span>Where</span><strong>GameZone catalog</strong></li>
          <li><span>How</span><strong>Official link → official page</strong></li>
          <li><span>Files</span><strong>Never hosted by GameZone</strong></li>
          <li><span>Verification</span><strong>Official source verified</strong></li>
          <li><span>You</span><strong>Own the game</strong></li>
        </ul>
        <a class="btn btn-primary btn-block" href="<?= e(url('/games')) ?>"><i class="bi bi-grid-fill"></i> Browse the catalog</a>
        <a class="btn btn-ghost btn-block" href="<?= e(url('/free-games')) ?>" style="margin-top:.6rem"><i class="bi bi-gift-fill"></i> Free games hub</a>
      </div>
      <div class="panel glass side-info">
        <h3><i class="bi bi-question-circle-fill"></i> FAQs</h3>
        <ul class="faq">
          <li><strong>Is it legal to install free games?</strong><span>Yes — on official platforms. Free games are free to download and keep.</span></li>
          <li><strong>Why is my download slower than a torrent?</strong><span>Because the file comes from the official source, verified and tracked. Speed varies by source.</span></li>
          <li><strong>Can I play in the browser?</strong><span>Browser games need no install — just open the official page and play.</span></li>
          <li><strong>What about mods?</strong><span>Not offered here — mods are third-party content, not official game files. Only official installs are supported.</span></li>
        </ul>
      </div>
    </aside>

  </div>
</section>
