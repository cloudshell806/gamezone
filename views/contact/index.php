<?php
/** GAMEZONE - Contact page. Expected: $seo */
$flashes = flash_get_all();
?>
<div class="page-head">
  <div class="container">
    <?= breadcrumbs([['label' => 'Home', 'url' => '/'], ['label' => 'Contact']]) ?>
    <h1 class="page-title">Contact Us</h1>
    <p class="page-sub">Broken link? Game request? Feedback? We read everything.</p>
  </div>
</div>

<section class="section">
  <div class="container layout-2col">
    <div class="col-main">
      <div class="panel glass">
        <div class="panel-head"><h2><i class="bi bi-envelope-fill"></i> Send a message</h2></div>

        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?>"><i class="bi bi-info-circle"></i><span><?= e($f['message']) ?></span></div>
        <?php endforeach; ?>

        <form method="post" action="<?= e(url('/contact')) ?>" class="contact-form">
          <?= csrf_field() ?>
          <div class="form-grid">
            <label class="field"><span>Your name</span>
              <div class="input-wrap"><i class="bi bi-person"></i>
                <input type="text" name="name" required maxlength="100" placeholder="Rohan Mehta"
                       value="<?= e($_POST['name'] ?? '') ?>">
              </div>
            </label>
            <label class="field"><span>Email</span>
              <div class="input-wrap"><i class="bi bi-envelope"></i>
                <input type="email" name="email" required maxlength="100" placeholder="you@example.com"
                       value="<?= e($_POST['email'] ?? '') ?>">
              </div>
            </label>
          </div>
          <label class="field"><span>Subject</span>
            <div class="input-wrap"><i class="bi bi-pencil"></i>
              <input type="text" name="subject" required maxlength="200" placeholder="What is this about?"
                     value="<?= e($_POST['subject'] ?? '') ?>">
            </div>
          </label>
          <label class="field"><span>Message</span>
            <textarea name="message" rows="6" required minlength="10" maxlength="5000"
                      placeholder="Write your message here..."><?= e($_POST['message'] ?? '') ?></textarea>
          </label>
          <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-send-fill"></i> Send message</button>
        </form>
      </div>
    </div>

    <aside class="col-side">
      <div class="panel glass side-info">
        <h3><i class="bi bi-info-circle-fill"></i> Other ways to reach us</h3>
        <ul class="kv">
          <li><span>Email</span><strong><?= e(SITE_EMAIL) ?></strong></li>
          <li><span>Response time</span><strong>1-2 business days</strong></li>
          <li><span>Game requests</span><strong>Usually added in 48h</strong></li>
        </ul>
        <p class="muted small">
          <i class="bi bi-shield-check"></i> Remember: GameZone only distributes links to
          official and authorized sources. We cannot help with pirated copies.
        </p>
      </div>
    </aside>
  </div>
</section>
