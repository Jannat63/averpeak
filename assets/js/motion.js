(function () {
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!calm && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (list) {
      list.forEach(function (e) {
        if (!e.isIntersecting) return;
        var el = e.target; io.unobserve(el); el.classList.add('is-in');
        setTimeout(function () { el.classList.remove('will-reveal', 'is-in'); el.style.transitionDelay = ''; }, 800);
      });
    }, { rootMargin: '0px 0px -6% 0px' });
    document.querySelectorAll('.card,.cs-card,.person-card,.blog-invite,.cs-section,.author,.page .post>*,.contact>*,.layout .post>h2,.layout .post>figure').forEach(function (el) {
      if (el.getBoundingClientRect().top < innerHeight) return; // never hide what is already on screen
      el.style.transitionDelay = (Array.prototype.indexOf.call(el.parentNode.children, el) % 3) * 60 + 'ms';
      el.classList.add('will-reveal'); io.observe(el);
    });
  }
  var drops = Array.prototype.slice.call(document.querySelectorAll('.nav-drop'));
  var toggleBtn = document.querySelector('.nav-toggle');
  var drawer = document.getElementById('mobile-nav');
  function closeDrops(except) {
    drops.forEach(function (d) { if (d !== except) d.open = false; });
  }
  drops.forEach(function (d) {
    d.addEventListener('toggle', function () { if (d.open) closeDrops(d); });
  });
  function setDrawer(open) {
    if (!toggleBtn || !drawer) return;
    drawer.hidden = !open;
    toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggleBtn.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
  }
  if (toggleBtn && drawer) {
    toggleBtn.addEventListener('click', function () { setDrawer(drawer.hidden); });
    drawer.addEventListener('click', function (e) { if (e.target.closest('a')) setDrawer(false); });
  }
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.nav-drop')) closeDrops(null);
    if (drawer && !drawer.hidden && !e.target.closest('.site-header')) setDrawer(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    drops.forEach(function (d) { if (d.open) { d.open = false; var s = d.querySelector('summary'); if (s) s.focus(); } });
    if (drawer && !drawer.hidden) { setDrawer(false); toggleBtn.focus(); }
  });
  document.addEventListener('submit', function (e) {
    var b = e.submitter;
    if (!e.defaultPrevented && b && document.body.classList.contains('dash')) b.classList.add('busy');
  });
  addEventListener('pageshow', function () { document.querySelectorAll('.busy').forEach(function (b) { b.classList.remove('busy'); }); });
})();
