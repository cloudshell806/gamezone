/* =====================================================================
   GAMEZONE - main.js
   Vanilla UI + React 18 search autocomplete (no build step / no JSX)
   ===================================================================== */
(function () {
  'use strict';

  var BASE = window.GZ_BASE || '';
  var CSRF = window.GZ_CSRF || '';

  /* ---------------------------- Theme ------------------------------ */
  var root = document.documentElement;
  try {
    var saved = localStorage.getItem('gz-theme');
    if (saved === 'light' || saved === 'dark') root.setAttribute('data-theme', saved);
  } catch (e) { /* private mode */ }

  function bindThemeToggle() {
    var btn = document.getElementById('themeToggle');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('gz-theme', next); } catch (e) {}
      var icon = btn.querySelector('i');
      if (icon) icon.className = next === 'light' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    });
  }

  /* ------------------------- Mobile nav ---------------------------- */
  function bindNav() {
    var burger = document.getElementById('navBurger');
    var links = document.getElementById('navLinks');
    if (burger && links) {
      burger.addEventListener('click', function () {
        var open = links.classList.toggle('open');
        burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      // close the slide-down menu once the visitor taps a link
      links.addEventListener('click', function (e) {
        if (e.target.closest('a')) {
          links.classList.remove('open');
          burger.setAttribute('aria-expanded', 'false');
        }
      });
      // close on Escape
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && links.classList.contains('open')) {
          links.classList.remove('open');
          burger.setAttribute('aria-expanded', 'false');
        }
      });
    }
    var uBtn = document.getElementById('userMenuBtn');
    var uDrop = document.getElementById('userDropdown');
    if (uBtn && uDrop) {
      uBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        uDrop.classList.toggle('open');
        uBtn.setAttribute('aria-expanded', uDrop.classList.contains('open') ? 'true' : 'false');
      });
      document.addEventListener('click', function () { uDrop.classList.remove('open'); });
    }
  }

  /* --------------------------- Alerts ------------------------------ */
  function bindAlerts() {
    document.querySelectorAll('.alert-close').forEach(function (b) {
      b.addEventListener('click', function () { b.closest('.alert').remove(); });
    });
    setTimeout(function () {
      document.querySelectorAll('.flash-stack .alert').forEach(function (a) {
        a.style.transition = 'opacity .4s, transform .4s';
        a.style.opacity = '0';
        a.style.transform = 'translateX(30px)';
        setTimeout(function () { a.remove(); }, 420);
      });
    }, 5200);
  }

  /* ------------------------- Back to top --------------------------- */
  function bindToTop() {
    var btn = document.getElementById('toTop');
    if (!btn) return;
    window.addEventListener('scroll', function () {
      btn.classList.toggle('show', window.scrollY > 500);
    }, { passive: true });
    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ------------------------ Reveal on scroll ----------------------- */
  function bindReveal() {
    var els = document.querySelectorAll(
      '.section .game-card, .section .news-card, .section .cat-card, .panel, .stat-card'
    );
    if (!('IntersectionObserver' in window)) return;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.08 });
    els.forEach(function (el, i) {
      el.classList.add('reveal');
      el.style.transitionDelay = (i % 8) * 45 + 'ms';
      io.observe(el);
    });
  }

  /* --------------------------- Utilities --------------------------- */
  function post(url, data) {
    data = data || {};
    data._csrf = CSRF;
    var body = new URLSearchParams(data);
    return fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': CSRF },
      body: body
    }).then(function (r) { return r.json(); });
  }

  /* ------------------------ Wishlist button ------------------------ */
  function bindWishlist() {
    var btn = document.getElementById('wishlistBtn');
    if (!btn) return;
    btn.addEventListener('click', function () {
      btn.disabled = true;
      post(BASE + '/wishlist', { game_id: btn.dataset.game })
        .then(function (res) {
          if (!res.ok) {
            if (res.error && /log in/i.test(res.error)) {
              window.location.href = BASE + '/login?next=' + encodeURIComponent(location.pathname);
              return;
            }
            throw new Error(res.error || 'Failed');
          }
          var icon = btn.querySelector('i');
          var label = btn.querySelector('span');
          btn.classList.toggle('active', res.added);
          icon.className = res.added ? 'bi bi-heart-fill' : 'bi bi-heart';
          label.textContent = res.added ? 'In Wishlist' : 'Add to Wishlist';
          toast(res.message, 'success');
        })
        .catch(function (e) { toast(e.message || 'Something went wrong', 'error'); })
        .finally(function () { btn.disabled = false; });
    });
  }

  /* --------------------------- Reviews ----------------------------- */
  function bindReviewForm() {
    var form = document.getElementById('reviewForm');
    if (!form) return;
    var picker = form.querySelector('.star-picker');
    var input = document.getElementById('ratingInput');
    var msg = document.getElementById('reviewMsg');

    picker.querySelectorAll('.star-pick').forEach(function (star) {
      star.addEventListener('click', function () {
        var val = parseInt(star.dataset.val, 10);
        input.value = val;
        picker.querySelectorAll('.star-pick').forEach(function (s, i) {
          s.classList.toggle('on', i < val);
          s.setAttribute('aria-checked', i + 1 === val ? 'true' : 'false');
          s.querySelector('i').className = i < val ? 'bi bi-star-fill' : 'bi bi-star';
        });
      });
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (parseInt(input.value, 10) < 1) {
        msg.textContent = 'Please pick a star rating first.';
        msg.className = 'form-msg err';
        return;
      }
      var fd = new FormData(form);
      fd.append('_csrf', CSRF);
      fd.append('game_id', form.dataset.game);
      msg.textContent = 'Submitting...';
      msg.className = 'form-msg';

      fetch(BASE + '/review', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': CSRF },
        body: fd
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.ok) {
            msg.textContent = res.message || 'Thanks for your review!';
            msg.className = 'form-msg ok';
            setTimeout(function () { location.reload(); }, 900);
          } else {
            msg.textContent = res.error || 'Could not submit review.';
            msg.className = 'form-msg err';
          }
        })
        .catch(function () {
          msg.textContent = 'Network error - please try again.';
          msg.className = 'form-msg err';
        });
    });
  }

  /* ------------------------- Newsletter ---------------------------- */
  function bindNewsletter() {
    document.querySelectorAll('#newsletterForm, #ctaNewsletter').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var email = form.querySelector('input[name=email]').value.trim();
        var box = form.parentElement.querySelector('#newsletterMsg') ||
                  form.nextElementSibling;
        post(BASE + '/newsletter/subscribe', { email: email }).then(function (res) {
          if (box && box.classList.contains('newsletter-msg')) {
            box.textContent = res.message || res.error || '';
            box.classList.toggle('err', !res.ok);
          } else {
            toast(res.message || res.error || '', res.ok ? 'success' : 'error');
          }
          if (res.ok) form.reset();
        }).catch(function () {
          toast('Network error - please try again.', 'error');
        });
      });
    });
  }

  /* ------------------------ Sort select ---------------------------- */
  function bindSort() {
    var sel = document.getElementById('sortSelect');
    if (!sel) return;
    sel.addEventListener('change', function () {
      var params = new URLSearchParams(window.location.search);
      if (sel.value === 'latest') params.delete('sort');
      else params.set('sort', sel.value);
      params.delete('page');
      var qs = params.toString();
      window.location.href = window.location.pathname + (qs ? '?' + qs : '');
    });
  }

  /* ---------------------- Password strength ------------------------ */
  function bindPasswordStrength() {
    var pw = document.getElementById('regPassword');
    var out = document.getElementById('pwStrength');
    if (!pw || !out) return;
    pw.addEventListener('input', function () {
      var v = pw.value, score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      if (v.length === 0) { out.textContent = ''; out.className = 'pw-strength'; return; }
      var labels = ['Weak', 'Weak', 'Okay', 'Good', 'Strong', 'Excellent'];
      out.textContent = 'Strength: ' + labels[score];
      out.className = 'pw-strength ' + (score >= 4 ? 'good' : 'weak');
    });
  }

  /* ----------------------------- Toast ----------------------------- */
  function toast(text, type) {
    if (!text) return;
    var stack = document.getElementById('flashStack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'flashStack';
      stack.className = 'flash-stack';
      document.body.appendChild(stack);
    }
    var el = document.createElement('div');
    el.className = 'alert alert-' + (type === 'error' ? 'error' : 'success');
    el.innerHTML = '<i class="bi ' + (type === 'error' ? 'bi-x-octagon-fill' : 'bi-check-circle-fill') +
      '"></i><span></span><button class="alert-close" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button>';
    el.querySelector('span').textContent = text;
    el.querySelector('.alert-close').addEventListener('click', function () { el.remove(); });
    stack.appendChild(el);
    setTimeout(function () { el.remove(); }, 4500);
  }

  /* =====================================================================
     React 18 search autocomplete (React.createElement - no JSX/build)
     ===================================================================== */
  function mountSearchSuggest() {
    if (!window.React || !window.ReactDOM) return; // graceful fallback
    var e = React.createElement;

    function SuggestBox(props) {
      var _s = React.useState(false);
      var open = _s[0], setOpen = _s[1];
      var _s2 = React.useState([]);
      var items = _s2[0], setItems = _s2[1];
      var _s3 = React.useState('');
      var term = _s3[0], setTerm = _s3[1];
      var inputRef = React.useRef(null);
      var boxRef = React.useRef(null);
      var timer = React.useRef(null);

      React.useEffect(function () {
        var input = document.getElementById(props.inputId);
        inputRef.current = input;
        if (!input) return;

        function onInput() {
          var v = input.value.trim();
          setTerm(v);
          if (v.length < 2) { setItems([]); setOpen(false); return; }
          clearTimeout(timer.current);
          timer.current = setTimeout(function () {
            fetch(BASE + '/api/search?q=' + encodeURIComponent(v))
              .then(function (r) { return r.json(); })
              .then(function (res) {
                if (input.value.trim() !== v) return;
                setItems(res.items || []);
                setOpen(true);
              })
              .catch(function () { setItems([]); });
          }, 180);
        }
        function onFocus() { if (items.length) setOpen(true); }
        function onDoc(ev) {
          if (boxRef.current && !boxRef.current.contains(ev.target) && ev.target !== input) setOpen(false);
        }

        input.addEventListener('input', onInput);
        input.addEventListener('focus', onFocus);
        document.addEventListener('click', onDoc);
        return function () {
          input.removeEventListener('input', onInput);
          input.removeEventListener('focus', onFocus);
          document.removeEventListener('click', onDoc);
          clearTimeout(timer.current);
        };
      }, [props.inputId]);

      if (!open) return null;

      return e('div', { className: 'search-suggest', ref: boxRef },
        items.length === 0
          ? e('div', { className: 'empty' }, 'No games found for “' + term + '”')
          : items.map(function (it) {
              return e('a', {
                key: it.slug,
                href: BASE + '/games/' + it.slug,
                onMouseDown: function (ev) { ev.preventDefault(); }
              },
                e('img', { src: BASE + '/' + it.banner, alt: '', loading: 'lazy' }),
                e('span', null,
                  e('span', { className: 's-title' }, it.title),
                  e('span', { className: 's-plat' }, (it.platforms || '').split(',').join(' · ').toUpperCase())
                )
              );
            })
      );
    }

    [['navSearchInput', 'navSuggestSlot'], ['heroSearchInput', 'heroSuggestSlot']].forEach(function (pair) {
      var input = document.getElementById(pair[0]);
      if (!input) return;
      // Remove any server-side placeholder box, mount React next to the input
      var host = document.createElement('span');
      host.style.position = 'relative';
      host.style.display = 'contents';
      var box = document.createElement('div');
      box.id = pair[1];
      input.parentNode.appendChild(box);
      ReactDOM.createRoot(box).render(e(SuggestBox, { inputId: pair[0] }));
    });
  }

  /* ----------------------- Free Games Hub -------------------------- */
  function startCountdowns() {
    var els = document.querySelectorAll('[data-countdown]');
    if (!els.length) return;
    function tick() {
      els.forEach(function (el) {
        var end = new Date(el.getAttribute('data-countdown')).getTime();
        var txt = el.querySelector('.cd-text');
        if (!txt) return;
        var diff = end - Date.now();
        if (isNaN(end)) { txt.textContent = 'Check store for end date'; return; }
        if (diff <= 0) { txt.textContent = 'Ended — check if it extended!'; el.classList.add('ended'); return; }
        var d = Math.floor(diff / 86400000);
        var h = Math.floor(diff % 86400000 / 3600000);
        var m = Math.floor(diff % 3600000 / 60000);
        var s = Math.floor(diff % 60000 / 1000);
        txt.textContent = (d > 0 ? d + 'd ' : '') +
          String(h).padStart(2, '0') + ':' +
          String(m).padStart(2, '0') + ':' +
          String(s).padStart(2, '0') + ' left';
      });
    }
    tick();
    setInterval(tick, 1000);
  }

  function bindGiveawayClaim() {
    document.querySelectorAll('.claim-btn[data-claim]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-claim');
        post(BASE + '/giveaway/claim', { giveaway_id: id }).then(function (res) {
          if (res.ok) {
            btn.classList.add('is-claimed');
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> In library';
            toast('Added to your Free Library!', 'success');
          } else {
            toast(res.error || 'Could not save — please try again.', 'error');
            if (res.error && /log in/i.test(res.error)) {
              setTimeout(function () { window.location.href = BASE + '/login'; }, 900);
            }
          }
        }).catch(function () {
          toast('Network error — please try again.', 'error');
        });
      });
    });
  }

  function bindPriceAlert() {
    var form = document.getElementById('alertForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = document.getElementById('alertMsg');
      var title = (document.getElementById('alertGame') || {}).value || '';
      var email = (document.getElementById('alertEmail') || {}).value || '';
      if (msg) { msg.textContent = 'Saving…'; msg.className = 'form-msg'; }
      post(BASE + '/giveaway/alert', { game_title: title, email: email }).then(function (res) {
        if (msg) {
          msg.textContent = res.message || res.error || '';
          msg.className = 'form-msg' + (res.ok ? '' : ' err');
        }
        if (res.ok) { form.reset(); toast(res.message, 'success'); }
      }).catch(function () {
        if (msg) { msg.textContent = 'Network error — try again.'; msg.className = 'form-msg err'; }
      });
    });
  }

  /* ------------------------------ Init ----------------------------- */
  document.addEventListener('DOMContentLoaded', function () {
    bindThemeToggle();
    bindNav();
    bindAlerts();
    bindToTop();
    bindReveal();
    bindWishlist();
    bindReviewForm();
    bindNewsletter();
    bindSort();
    bindPasswordStrength();
    mountSearchSuggest();
    startCountdowns();
    bindGiveawayClaim();
    bindPriceAlert();
  });
})();
