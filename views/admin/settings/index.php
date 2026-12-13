<?php
/**
 * GAMEZONE - Admin settings (site, SEO, integrations).
 * Expected: $settings (assoc array)
 */
$s = fn(string $k, string $d = ''): string => (string) ($settings[$k] ?? $d);
?>
<form class="admin-form" method="post" action="<?= e(url('/admin/settings')) ?>">
  <input type="hidden" name="_settings_form" value="1">
  <?= csrf_field() ?>

  <section class="form-section">
    <h3><i class="bi bi-gear-fill"></i> General</h3>
    <div class="form-grid3">
      <label class="field"><span>Site name</span>
        <input type="text" name="site_name" value="<?= e($s('site_name', 'GameZone')) ?>">
      </label>
      <label class="field"><span>Tagline</span>
        <input type="text" name="site_tagline" value="<?= e($s('site_tagline')) ?>">
      </label>
      <label class="field"><span>Contact email</span>
        <input type="email" name="contact_email" value="<?= e($s('contact_email')) ?>">
      </label>
    </div>
    <div class="form-grid3" style="margin-top:1rem">
      <label class="field"><span>Games per page</span>
        <input type="number" name="games_per_page" min="4" max="48" value="<?= e($s('games_per_page', '12')) ?>">
      </label>
      <label class="field"><span>Related games count</span>
        <input type="number" name="related_games_count" min="2" max="12" value="<?= e($s('related_games_count', '4')) ?>">
      </label>
      <label class="field"><span>Footer copyright</span>
        <input type="text" name="footer_copyright" value="<?= e($s('footer_copyright')) ?>">
      </label>
    </div>
    <div class="checks" style="margin-top:1rem">
      <label><input type="checkbox" name="registration_enabled" <?= $s('registration_enabled', '1') === '1' ? 'checked' : '' ?>> Allow user registration</label>
      <label><input type="checkbox" name="newsletter_enabled" <?= $s('newsletter_enabled', '1') === '1' ? 'checked' : '' ?>> Enable newsletter</label>
    </div>
  </section>

  <section class="form-section">
    <h3><i class="bi bi-search"></i> SEO (global defaults)</h3>
    <label class="field"><span>Default meta title (≤70 chars)</span>
      <input type="text" name="meta_default_title" maxlength="255" value="<?= e($s('meta_default_title')) ?>">
    </label>
    <label class="field"><span>Default meta description (≤155 chars)</span>
      <textarea name="meta_default_description" rows="2" maxlength="500"><?= e($s('meta_default_description')) ?></textarea>
    </label>
    <div class="form-grid3">
      <label class="field"><span>Default OG image</span>
        <input type="text" name="og_image" value="<?= e($s('og_image', 'assets/images/og-default.jpg')) ?>">
      </label>
      <label class="field"><span>Open source game slugs (comma list)</span>
        <input type="text" name="open_source_slugs" value="<?= e($s('open_source_slugs')) ?>"
               placeholder="0-ad,super-tux-kart,xonotic">
      </label>
      <label class="field"><span>Google Search Console verification code</span>
        <input type="text" name="gsc_verification_code" value="<?= e($s('gsc_verification_code')) ?>"
               placeholder="paste meta content value">
      </label>
    </div>
    <p class="muted small" style="margin-top:.6rem">
      <i class="bi bi-info-circle"></i> Submit <code><?= e(absolute_url('/sitemap.xml')) ?></code> in Google Search Console,
      and add the verification code above. GA4 ID below is injected on every page.
    </p>
  </section>

  <section class="form-section">
    <h3><i class="bi bi-bar-chart-fill"></i> Analytics &amp; integrations</h3>
    <div class="form-grid3">
      <label class="field"><span>Google Analytics 4 measurement ID</span>
        <input type="text" name="ga4_measurement_id" value="<?= e($s('ga4_measurement_id')) ?>" placeholder="G-XXXXXXXXXX">
      </label>
      <label class="field"><span>X / Twitter handle</span>
        <input type="text" name="twitter_handle" value="<?= e($s('twitter_handle')) ?>" placeholder="@gamezone">
      </label>
      <label class="field"><span>Discord invite</span>
        <input type="text" name="discord_url" value="<?= e($s('discord_url')) ?>" placeholder="https://discord.gg/...">
      </label>
      <label class="field"><span>TheGamesDB API key</span>
        <input type="text" name="tgdb_api_key" value="<?= e($s('tgdb_api_key')) ?>" placeholder="TheGamesDB API key — required for game import" spellcheck="false" autocomplete="off">
      </label>
    </div>
    <p class="muted small" style="margin-top:.6rem">
      <i class="bi bi-info-circle"></i> TheGamesDB (api.thegamesdb.net) is the <strong>only</strong> game-metadata
      source — Admin → Games → Import uses it. Get a free key sign-up: <code>thegamesdb.net</code> → dashboard → API access.
      Stored server-side only.
    </p>
    <div class="form-grid3" style="margin-top:1rem">
      <label class="field"><span>Facebook URL</span>
        <input type="url" name="facebook_url" value="<?= e($s('facebook_url')) ?>">
      </label>
      <label class="field"><span>Instagram URL</span>
        <input type="url" name="instagram_url" value="<?= e($s('instagram_url')) ?>">
      </label>
      <label class="field"><span>YouTube URL</span>
        <input type="url" name="youtube_url" value="<?= e($s('youtube_url')) ?>">
      </label>
    </div>
  </section>

  <section class="form-section">
    <h2><i class="bi bi-envelope-at"></i> Email delivery</h2>
    <p class="muted" style="margin-bottom:.8rem">
      Used by <strong>email verification</strong>, <strong>password reset</strong> and
      <strong>contact-form notifications</strong>. Leave <em>SMTP host</em> empty to use the
      server's <code>mail()</code> (works on most shared hosting / XAMPP). For reliable delivery
      (Gmail, Brevo, Mailgun, Postmark…) fill the SMTP fields — port587 with TLS is typical.
    </p>
    <div class="form-grid3">
      <label class="field"><span>From address</span>
        <input type="email" name="mail_from" value="<?= e($s('mail_from')) ?>" placeholder="no-reply@yourdomain.com">
      </label>
      <label class="field"><span>From name</span>
        <input type="text" name="mail_from_name" value="<?= e($s('mail_from_name')) ?>" placeholder="GameZone">
      </label>
      <label class="field"><span>SMTP host (empty = mail())</span>
        <input type="text" name="smtp_host" value="<?= e($s('smtp_host')) ?>" placeholder="smtp.brevo.com" spellcheck="false">
      </label>
    </div>
    <div class="form-grid3" style="margin-top:1rem">
      <label class="field"><span>SMTP port</span>
        <input type="number" name="smtp_port" value="<?= e($s('smtp_port', '587')) ?>" min="1" max="65535">
      </label>
      <label class="field"><span>Encryption</span>
        <select name="smtp_encryption">
          <option value="tls" <?= $s('smtp_encryption', 'tls') === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option>
          <option value="ssl" <?= $s('smtp_encryption') === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
          <option value="none" <?= $s('smtp_encryption') === 'none' ? 'selected' : '' ?>>None</option>
        </select>
      </label>
      <label class="field"><span>SMTP username</span>
        <input type="text" name="smtp_user" value="<?= e($s('smtp_user')) ?>" placeholder="user@example.com" spellcheck="false">
      </label>
    </div>
    <div class="form-grid3" style="margin-top:1rem">
      <label class="field"><span>SMTP password</span>
        <input type="password" name="smtp_pass" value="<?= e($s('smtp_pass')) ?>" placeholder="••••••••" autocomplete="new-password">
      </label>
    </div>
  </section>

  <section class="form-section">
    <h2><i class="bi bi-shield-lock-fill"></i> Social login (OAuth)</h2>
    <p class="muted" style="margin-bottom:.8rem">
      Enable "Continue with Google" / "Continue with GitHub" on the login and registration pages.
      Empty fields keep social login disabled (buttons stay hidden).
      <strong>Google</strong> → Google Cloud Console → Credentials → OAuth 2.0 Client ID (Web).
      <strong>GitHub</strong> → GitHub → Settings → Developer settings → OAuth Apps → New OAuth App.
    </p>
    <div class="form-grid2">
      <label class="field"><span>Google Client ID</span>
        <input type="text" name="google_client_id" value="<?= e($s('google_client_id')) ?>" placeholder="xxxxxxxx.apps.googleusercontent.com" spellcheck="false" autocomplete="off">
      </label>
      <label class="field"><span>Google Client Secret</span>
        <input type="password" name="google_client_secret" value="<?= e($s('google_client_secret')) ?>" placeholder="Paste the secret — stored server-side only" autocomplete="new-password">
      </label>
      <label class="field"><span>GitHub Client ID</span>
        <input type="text" name="github_client_id" value="<?= e($s('github_client_id')) ?>" placeholder="e.g. 1a2b3c4d5e6f..." spellcheck="false" autocomplete="off">
      </label>
      <label class="field"><span>GitHub Client Secret</span>
        <input type="password" name="github_client_secret" value="<?= e($s('github_client_secret')) ?>" placeholder="Paste the secret — stored server-side only" autocomplete="new-password">
      </label>
    </div>
    <div class="form-section" style="margin-top:1rem; padding:1rem 1.1rem; background:var(--panel-2); border:1px solid var(--border); border-radius:12px;">
      <p class="small" style="margin:0 0 .35rem; font-weight:600"><i class="bi bi-link-45deg"></i> Register these exact callback URLs in the provider dashboards:</p>
      <code style="display:block; overflow-wrap:anywhere; font-size:.8rem">Google: <?= e(absolute_url('/auth/google/callback')) ?></code>
      <code style="display:block; overflow-wrap:anywhere; font-size:.8rem; margin-top:.25rem">GitHub: <?= e(absolute_url('/auth/github/callback')) ?></code>
      <p class="muted small" style="margin:.6rem 0 0">On production (HTTPS) both providers require this exact URL — keep it identical in the dashboard, don't add a trailing slash or change http/https.</p>
    </div>
  </section>

  <section class="form-section">
    <h2><i class="bi bi-cash-coin"></i> Adsterra monetization</h2>
    <p class="muted" style="margin-bottom:.8rem">
      Paste your Adsterra ad-unit codes below (Adsterra → <strong>Websites → Manage → Get code</strong>).
      Each field accepts the full embed code (<code>&lt;script&gt;</code> / iframe). Leave a field empty
      to hide that placement. Codes render on <strong>public pages only</strong> — never in the admin panel.
      The site-wide units (social bar, push, interstitial) load on every public page.
    </p>
    <div class="form-grid2">
      <label class="field"><span>Header banner (top of every public page)</span>
        <textarea name="adsterra_header" rows="3" spellcheck="false" placeholder="&lt;script ...&gt; atOptions = {...}&lt;/script&gt;"><?= e($s('adsterra_header')) ?></textarea>
      </label>
      <label class="field"><span>Sidebar banner (game pages)</span>
        <textarea name="adsterra_sidebar" rows="3" spellcheck="false" placeholder="&lt;script ...&gt;...&lt;/script&gt;"><?= e($s('adsterra_sidebar')) ?></textarea>
      </label>
      <label class="field"><span>In-content banner (game &amp; article body)</span>
        <textarea name="adsterra_inline" rows="3" spellcheck="false" placeholder="&lt;script ...&gt;...&lt;/script&gt;"><?= e($s('adsterra_inline')) ?></textarea>
      </label>
      <label class="field"><span>Footer banner (above site footer)</span>
        <textarea name="adsterra_footer" rows="3" spellcheck="false" placeholder="&lt;script ...&gt;...&lt;/script&gt;"><?= e($s('adsterra_footer')) ?></textarea>
      </label>
    </div>
    <div class="form-grid3" style="margin-top:1rem">
      <label class="field"><span>Social Bar (site-wide overlay)</span>
        <textarea name="adsterra_social_bar" rows="3" spellcheck="false" placeholder="&lt;script src=.../invoke.js&gt;"><?= e($s('adsterra_social_bar')) ?></textarea>
      </label>
      <label class="field"><span>Push notifications (site-wide)</span>
        <textarea name="adsterra_push" rows="3" spellcheck="false" placeholder="&lt;script src=...&gt;"><?= e($s('adsterra_push')) ?></textarea>
      </label>
      <label class="field"><span>Interstitial / vignette (site-wide)</span>
        <textarea name="adsterra_interstitial" rows="3" spellcheck="false" placeholder="&lt;script src=...&gt;"><?= e($s('adsterra_interstitial')) ?></textarea>
      </label>
    </div>
  </section>

  <div class="form-actions">
    <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-check2-circle"></i> Save settings</button>
    <a class="btn btn-ghost btn-lg" href="<?= e(url('/')) ?>" target="_blank"><i class="bi bi-eye"></i> View site</a>
  </div>
</form>
