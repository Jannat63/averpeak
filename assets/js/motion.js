(function () {
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var revealSel = [
    '.card', '.cs-card', '.cs-featured', '.cs-owner-banner', '.person-card',
    '.blog-invite', '.cs-section', '.cs-chart-card', '.cs-callout', '.cs-cta-banner',
    '.author', '.home-contact-card', '.home-contact-form-card',
    '.about-founder-card', '.about-evidence-card', '.author-cs-mini', '.author-cta-box',
    '.faq-hub-card', '.faq-group', '.faq-cta-band', '.policy-card', '.policy-switcher',
    '.hero-kpi-card', '.hero-kpi-sub', '.cap-item', '.expertise-card',
    '.cs-showcase-card', '.process-step', '.process-cta-card', '.home-insight-card',
    '.svc-stat-card', '.svc-dash-card', '.hub-choose', '.hub-svc',
    '.hub-together-card', '.svc-proof', '.hub-trust > div', '.step',
    '.hub-mode', '.hub-fit-card', '.price-card', '.hub-custom', '.hub-from',
    '.svc-faq-item', '.svc-cta-band', '.metric-item', '.empty-panel',
    '.page .post > *', '.contact > *', '.layout .post > h2', '.layout .post > figure'
  ].join(',');

  var io = null;
  if (!calm && 'IntersectionObserver' in window) {
    io = new IntersectionObserver(function (list) {
      list.forEach(function (e) {
        if (!e.isIntersecting) return;
        var el = e.target;
        io.unobserve(el);
        el.classList.add('is-in');
        setTimeout(function () {
          el.classList.remove('will-reveal', 'is-in');
          el.style.transitionDelay = '';
        }, 850);
      });
    }, { rootMargin: '0px 0px -5% 0px', threshold: 0.02 });
  }

  function initReveal(scope) {
    if (calm || !io) return;
    var root = scope && scope.querySelectorAll ? scope : document;
    var nodes = root.querySelectorAll(revealSel);
    nodes.forEach(function (el) {
      if (el.dataset.revealInit) return;
      el.dataset.revealInit = '1';
      if (el.getBoundingClientRect().top < innerHeight * 0.96) return;
      var idx = el.parentNode ? Array.prototype.indexOf.call(el.parentNode.children, el) : 0;
      el.style.transitionDelay = (Math.max(0, idx) % 4) * 55 + 'ms';
      el.classList.add('will-reveal');
      io.observe(el);
    });
  }

  window.averpeakReveal = initReveal;
  initReveal(document);

  var csTabs = document.querySelectorAll('[data-cs-filter]');
  var csGrid = document.getElementById('home-cs-grid');
  if (csTabs.length && csGrid) {
    var csCards = Array.prototype.slice.call(csGrid.querySelectorAll('.cs-showcase-card'));
    csTabs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var mode = btn.getAttribute('data-cs-filter') || 'all';
        csTabs.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
        csCards.forEach(function (card) {
          var show = mode === 'all'
            ? card.getAttribute('data-default') === '1'
            : card.getAttribute('data-specialist') === mode;
          card.hidden = !show;
          if (show) {
            card.classList.remove('will-reveal', 'is-in');
            card.style.transitionDelay = '';
          }
        });
      });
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
  // A panel closes when keyboard focus moves on to something outside it.
  drops.forEach(function (d) {
    d.addEventListener('focusout', function (e) { if (e.relatedTarget && !d.contains(e.relatedTarget)) d.open = false; });
  });
  // Mega menus: the result panel follows the row under the pointer or keyboard focus.
  function showProof(e) {
    var row = e.target.closest('[data-proof]'); if (!row) return;
    var panel = row.closest('.nav-mega-panel'), id = row.getAttribute('data-proof');
    panel.querySelectorAll('[data-proof]').forEach(function (r) { r.classList.toggle('is-on', r === row); });
    panel.querySelectorAll('[data-proof-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-proof-panel') !== id; });
  }
  document.addEventListener('mouseover', showProof);
  document.addEventListener('focusin', showProof);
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
    drops.forEach(function (d) {
      if (!d.open) return;
      var inside = d.contains(document.activeElement), s = d.querySelector('summary');
      d.open = false;
      if (inside && s) s.focus();
    });
    if (drawer && !drawer.hidden) { setDrawer(false); toggleBtn.focus(); }
  });
  document.addEventListener('submit', function (e) {
    var b = e.submitter;
    if (!e.defaultPrevented && b && document.body.classList.contains('dash')) b.classList.add('busy');
  });
  addEventListener('pageshow', function () {
    document.querySelectorAll('.busy').forEach(function (b) { b.classList.remove('busy'); });
    document.querySelectorAll('.will-reveal').forEach(function (el) {
      if (el.getBoundingClientRect().top < innerHeight) {
        el.classList.remove('will-reveal', 'is-in');
      }
    });
  });
})();
