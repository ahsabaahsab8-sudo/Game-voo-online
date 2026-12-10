(function () {
  var d = document, de = d.documentElement;
  var tb = d.getElementById('themeBtn');
  function icon() { if (tb) tb.textContent = de.getAttribute('data-theme') === 'light' ? '\u263E' : '\u2600'; }
  icon();
  if (tb) tb.addEventListener('click', function () {
    var n = de.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    de.setAttribute('data-theme', n); try { localStorage.setItem('theme', n); } catch (e) {} icon();
  });
  var mb = d.getElementById('menuBtn'), nav = d.getElementById('mainNav');
  if (mb && nav) mb.addEventListener('click', function () { var o = nav.classList.toggle('open'); mb.setAttribute('aria-expanded', o); });

  // header "More" dropdown menu: viewport edge guard, click-outside & Escape close
  var mores = d.querySelectorAll('.main-nav details.more');
  if (mores.length) {
    mores.forEach(function (det) {
      var list = det.querySelector('.more-list');
      det.addEventListener('toggle', function () {
        if (!det.open) { if (list) list.classList.remove('align-right'); return; }
        mores.forEach(function (other) { if (other !== det) other.open = false; });
        if (list) {
          list.classList.remove('align-right');
          var r = list.getBoundingClientRect();
          if (r.right > window.innerWidth - 12) list.classList.add('align-right');
        }
      });
    });
    d.addEventListener('click', function (e) {
      mores.forEach(function (det) { if (det.open && !det.contains(e.target)) det.open = false; });
    });
    d.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') mores.forEach(function (det) { det.open = false; });
    });
  }

  // broken thumbnail fallback
  d.addEventListener('error', function (e) {
    var t = e.target;
    if (t && t.tagName === 'IMG' && !t.dataset.fb) { t.dataset.fb = 1; var base = (d.querySelector('link[rel=stylesheet]') || {}).href || ''; t.src = base.replace(/assets\/css\/.*$/, 'assets/img/placeholder.svg'); }
  }, true);

  // game player
  var p = d.getElementById('player'), play = d.getElementById('playBtn');
  if (p && play) {
    var cover = p.querySelector('.cover');
    function start() {
      var f = d.createElement('iframe');
      f.src = p.getAttribute('data-src'); f.id = 'gameFrame'; f.title = d.title;
      f.setAttribute('allow', 'autoplay *; fullscreen *; gamepad *; accelerometer *; gyroscope *; clipboard-write *; midi *; xr-spatial-tracking *');
      f.setAttribute('allowfullscreen', ''); f.setAttribute('scrolling', 'no');
      f.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups allow-forms allow-pointer-lock allow-orientation-lock allow-modals allow-popups-to-escape-sandbox allow-presentation');
      if (cover) cover.style.display = 'none';
      var old = p.querySelector('iframe'); if (old) old.remove();
      p.appendChild(f); f.focus();
    }
    play.addEventListener('click', start);
    var rb = d.getElementById('reloadBtn'); if (rb) rb.addEventListener('click', function () { var f = p.querySelector('iframe'); if (f) f.src = f.src; else start(); });
    var fb = d.getElementById('fsBtn');
    if (fb) fb.addEventListener('click', function () {
      if (!p.querySelector('iframe')) start();
      var el = p;
      if (d.fullscreenElement || p.classList.contains('pseudo-fs')) { if (d.exitFullscreen && d.fullscreenElement) d.exitFullscreen(); p.classList.remove('pseudo-fs'); return; }
      var req = el.requestFullscreen || el.webkitRequestFullscreen;
      if (req) { try { var r = req.call(el); if (r && r.catch) r.catch(function () { p.classList.add('pseudo-fs'); }); } catch (e) { p.classList.add('pseudo-fs'); } }
      else p.classList.add('pseudo-fs');
    });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') p.classList.remove('pseudo-fs'); });
  }
})();
