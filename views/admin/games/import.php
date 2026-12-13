<?php
/**
 * GAMEZONE - Admin: Import games from TheGamesDB.
 */
?>
<div class="admin-panel">
  <div class="admin-panel-head">
    <h2><i class="bi bi-cloud-download"></i> Import Games from TheGamesDB</h2>
    <div class="spacer" style="flex:1"></div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/games')) ?>"><i class="bi bi-arrow-left"></i> Back to games</a>
  </div>

  <div class="import-layout">
    <!-- ─────────────── search column ─────────────── -->
    <div class="import-main">
      <label class="field">
        <span>Search by game name — <small>metadata, boxart &amp; screenshots from TheGamesDB</small></span>
        <div class="import-search-row">
          <input type="search" id="importQ" placeholder="e.g. Warframe, Path of Exile, Dota 2…" autocomplete="off" maxlength="80">
          <button class="btn btn-primary" type="button" id="importSearchBtn"><i class="bi bi-search"></i> Search</button>
        </div>
      </label>

      <p class="import-status" id="importStatus" role="status"></p>

      <div class="import-results" id="importResults">
        <div class="empty-state">
          <i class="bi bi-cloud-arrow-down"></i>
          <h3>Search to import</h3>
          <p>Results come from the TheGamesDB database — click Import and the record is created with
             description, genres, release date, banner, logo and screenshots (downloaded locally).</p>
        </div>
      </div>
    </div>

    <!-- ─────────────── side panel ─────────────── -->
    <aside class="import-side glass">
      <span class="panel-icon"><i class="bi bi-shield-check"></i></span>
      <h3>How imports work</h3>
      <p>Every imported game is downloaded and stored <strong>locally</strong> — no hotlinking.
         Duplicates are detected by title &amp; slug and skipped.</p>

      <div class="sync-notes">
        <h4><i class="bi bi-info-circle"></i> What to know</h4>
        <ul>
          <li><strong>Official download link</strong> — TheGamesDB only provides metadata &amp; images, not the store URL. Add the official link in the game editor: <a href="<?= e(url('/admin/games')) ?>">Games → edit</a>.</li>
          <li><strong>API key</strong> — set in Admin → Settings (<code>tgdb_api_key</code>). Keyless or invalid keys are rejected with a friendly error.</li>
          <li><strong>Manual entry</strong> — for anything outside TheGamesDB, add a game manually: <a href="<?= e(url('/admin/games/add')) ?>">Add game</a>.</li>
        </ul>
      </div>

      <div class="sync-notes">
        <h4><i class="bi bi-lightning-charge"></i> Also available</h4>
        <ul>
          <li><a href="<?= e(url('/admin/giveaways')) ?>">Giveaways</a> — add 100%-off drops manually</li>
          <li><a href="<?= e(url('/admin/games/add')) ?>">Add game manually</a> for anything else</li>
        </ul>
      </div>
    </aside>
  </div>
</div>

<style>
.import-layout { display:grid; grid-template-columns: 1fr 320px; gap:20px; align-items:start; }
.import-search-row { display:flex; gap:8px; }
.import-search-row input { flex:1; }
.import-status { min-height:1.2em; font-size:13px; color:var(--text-dim); margin:6px 0 10px; }
.import-status.err { color:#f87171; }
.import-status.ok { color:var(--green); }
.import-results { display:grid; gap:10px; }
.import-hit {
  display:flex; gap:12px; align-items:center; padding:10px 12px;
  background:var(--glass-bg); border:1px solid var(--glass-border); border-radius:12px;
}
.import-hit img { width:74px; height:42px; object-fit:cover; border-radius:8px; background:#000; }
.import-hit .hit-info { flex:1; min-width:0; }
.import-hit .hit-name { font-weight:700; font-size:14px; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.import-hit .hit-sub { font-size:12px; color:var(--text-dim); margin-top:2px; }
.import-side { padding:22px; display:flex; flex-direction:column; gap:12px; position:sticky; top:16px; }
.import-side h3 { font-family:var(--font-display); font-size:1.05rem; }
.import-side p { font-size:13px; color:var(--text-dim); line-height:1.6; }
.sync-notes h4 { font-size:13px; margin:6px 0 4px; color:var(--text); display:flex; gap:6px; align-items:center; }
.sync-notes ul { margin:0; padding-left:18px; font-size:12.5px; color:var(--text-dim); line-height:1.7; }
.sync-notes a { color:var(--green); }
@media (max-width: 900px) { .import-layout { grid-template-columns:1fr; } .import-side { position:static; } }
</style>

<script>
(function () {
  var qInput = document.getElementById('importQ');
  var status = document.getElementById('importStatus');
  var box    = document.getElementById('importResults');
  var timer  = null;

  function setStatus(msg, cls) {
    status.textContent = msg || '';
    status.className = 'import-status' + (cls ? ' ' + cls : '');
  }

  function esc(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function doSearch() {
    var q = qInput.value.trim();
    if (q.length < 2) { setStatus('Type at least 2 characters.', 'err'); return; }
    setStatus('Searching TheGamesDB…');
    box.innerHTML = '';

    fetch(window.GZ_BASE + '/admin/games/import-search?q=' + encodeURIComponent(q))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) { setStatus(res.error || 'Search failed.', 'err'); return; }
        if (!res.items.length) { setStatus('No results — try another name or spelling.', 'err'); return; }
        setStatus(res.items.length + ' result(s) — click Import on the right one.', 'ok');
        res.items.forEach(function (it) { box.appendChild(renderHit(it)); });
      })
      .catch(function () { setStatus('Network error — try again.', 'err'); });
  }

  function renderHit(it) {
    var el = document.createElement('div');
    el.className = 'import-hit';
    var sub = [it.sub || ''].filter(Boolean).map(esc).join(' · ');
    el.innerHTML =
      (it.image ? '<img src="' + esc(it.image) + '" alt="" loading="lazy">' : '<img alt="">') +
      '<div class="hit-info">' +
        '<div class="hit-name">' + esc(it.name) + '</div>' +
        '<div class="hit-sub">' + (sub || 'TheGamesDB') + '</div>' +
      '</div>' +
      '<button class="btn btn-primary btn-sm" type="button"><i class="bi bi-download"></i> Import</button>';

    var btn = el.querySelector('button');
    btn.addEventListener('click', function () {
      btn.disabled = true;
      btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Importing…';
      setStatus('Fetching full details & downloading images… this can take a few seconds.');

      var fd = new FormData();
      fd.append('remote_id', String(it.id));
      fd.append('_csrf', window.GZ_CSRF);

      fetch(window.GZ_BASE + '/admin/games/import-run', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': window.GZ_CSRF },
        body: fd
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.ok && res.redirect) {
            setStatus('Imported! Opening the game editor…', 'ok');
            window.location.href = res.redirect;
          } else {
            setStatus(res.error || 'Import failed.', 'err');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-download"></i> Import';
          }
        })
        .catch(function () {
          setStatus('Network error — try again.', 'err');
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-download"></i> Import';
        });
    });
    return el;
  }

  document.getElementById('importSearchBtn').addEventListener('click', doSearch);
  qInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); doSearch(); } });
  qInput.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { if (qInput.value.trim().length >= 3) doSearch(); }, 550);
  });
})();
</script>
