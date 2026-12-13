    </div><!-- /.admin-body -->
  </div><!-- /.admin-main -->
</div><!-- /.admin-shell -->

<script>window.GZ_BASE = <?= json_encode(base_path()) ?>; window.GZ_CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script>
(function () {
  var b = document.getElementById('adminBurger');
  var s = document.getElementById('adminSide');
  if (b && s) b.addEventListener('click', function () { s.classList.toggle('open'); });

  var t = document.getElementById('themeToggle');
  if (t) t.addEventListener('click', function () {
    var r = document.documentElement;
    var next = r.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    r.setAttribute('data-theme', next);
    try { localStorage.setItem('gz-theme', next); } catch (e) {}
    t.querySelector('i').className = next === 'light' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
  });

  document.querySelectorAll('.alert-close').forEach(function (btn) {
    btn.addEventListener('click', function () { btn.closest('.alert').remove(); });
  });

  // Confirm destructive actions
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.dataset.confirm)) ev.preventDefault();
    });
  });

  // Repeatable download-link rows
  var addBtn = document.getElementById('addLinkRow');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      var wrap = document.getElementById('linkRows');
      var row = wrap.querySelector('.link-row').cloneNode(true);
      row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
      wrap.appendChild(row);
    });
    document.getElementById('linkRows').addEventListener('click', function (ev) {
      if (ev.target.classList.contains('del')) {
        var rows = document.querySelectorAll('#linkRows .link-row');
        if (rows.length > 1) ev.target.closest('.link-row').remove();
        else ev.target.closest('.link-row').querySelectorAll('input').forEach(function (i) { i.value = ''; });
      }
    });
  }

  // Auto slug from title
  var titleEl = document.getElementById('titleField');
  var slugEl  = document.getElementById('slugField');
  if (titleEl && slugEl && !slugEl.dataset.locked) {
    titleEl.addEventListener('input', function () {
      slugEl.value = titleEl.value.toLowerCase().trim()
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    });
  }

  // Live preview for uploaded images
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var img = document.querySelector(input.dataset.preview);
      if (img && input.files && input.files[0]) {
        img.src = URL.createObjectURL(input.files[0]);
        img.style.display = 'block';
      }
    });
  });
})();
</script>
</body>
</html>
