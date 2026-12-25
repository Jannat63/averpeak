(function () {
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var revealSel = [
    '.card', '.cs-card', '.cs-featured', '.cs-owner-banner', '.person-card',
    '.blog-invite', '.cs-section', '.cs-chart-card', '.cs-callout', '.cs-cta-banner',
    '.author', '.home-contact-card', '.home-contact-form-card',
    '.about-founder-card', '.about-evidence-card', '.author-cs-mini', '.author-cta-box',
    '.faq-hub-card', '.faq-group', '.faq-cta-band', '.policy-card', '.policy-switcher',
    '.hero-kpi-card', '.hero-kpi-sub', '.cap-item', '.expertise-card',
    '.section-head-row', '.section-head-split', '.expertise-intro', '.svc-head',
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

  // Result figures count up to their published value the first time they are seen.
  var figureSel = '.cs-showcase-stat strong, .cs-featured-metrics strong, .cs-metrics strong, .metric-item strong, .cap-stat strong, .svc-proof-metrics b, .mega-feat strong, .mega-figure em';
  // Charts wait until they are on screen before they draw.
  var drawSel = '.cs-home-viz, .expertise-chart, .svc-dash-card';

  function countUp(el) {
    var full = el.textContent;
    // One plain number only. Rankings such as #1 and ranges such as 3 → 47 stay still.
    var m = el.children.length ? null : full.match(/^([^\d#]*)(\d+(?:,\d{3})*(?:\.\d+)?)(\D*)$/);
    if (!m) return;
    var end = parseFloat(m[2].replace(/,/g, '')), places = (m[2].split('.')[1] || '').length, start = null;
    el.style.fontVariantNumeric = 'tabular-nums';
    function step(now) {
      if (start === null) start = now;
      var t = Math.min(1, (now - start) / 900), v = end * (1 - Math.pow(1 - t, 3));
      var n = v.toFixed(places);
      if (m[2].indexOf(',') > -1) n = Number(n).toLocaleString('en-US', { minimumFractionDigits: places });
      el.textContent = t < 1 ? m[1] + n + m[3] : full;
      if (t < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  var seen = !calm && 'IntersectionObserver' in window && new IntersectionObserver(function (list) {
    list.forEach(function (e) {
      if (!e.isIntersecting) return;
      seen.unobserve(e.target);
      if (e.target.matches(drawSel)) e.target.classList.remove('draw-wait');
      else countUp(e.target);
    });
  }, { threshold: 0.4 });

  function initFigures(root) {
    if (!seen || document.body.classList.contains('dash')) return;
    root.querySelectorAll(figureSel + ', ' + drawSel).forEach(function (el) {
      if (el.dataset.motion) return;
      el.dataset.motion = '1';
      if (el.matches(drawSel)) el.classList.add('draw-wait');
      seen.observe(el);
    });
  }

  function initReveal(scope) {
    if (calm || !io) return;
    var root = scope && scope.querySelectorAll ? scope : document;
    initFigures(root);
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
    var csCards = Array.prototype.slice.call(document.querySelectorAll('.cs-home-featured, #home-cs-grid .cs-showcase-card'));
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
  // One soft highlight glides between the header menu items.
  var nav = document.querySelector('.main-nav');
  if (nav) {
    var glide = document.createElement('span');
    glide.className = 'nav-glide';
    glide.setAttribute('aria-hidden', 'true');
    nav.insertBefore(glide, nav.firstChild);
    var moveGlide = function (e) {
      var item = e.target.closest('.main-nav > a, .nav-drop > summary');
      if (!item) return;
      // Measured against the header, so the menu panels keep their full width.
      var a = item.getBoundingClientRect(), b = glide.offsetParent.getBoundingClientRect();
      glide.style.width = a.width + 'px';
      glide.style.height = a.height + 'px';
      glide.style.translate = (a.left - b.left) + 'px ' + (a.top - b.top) + 'px';
      nav.classList.add('is-gliding');
    };
    nav.addEventListener('mouseover', moveGlide);
    nav.addEventListener('focusin', moveGlide);
    nav.addEventListener('mouseleave', function () { nav.classList.remove('is-gliding'); });
    nav.addEventListener('focusout', function (e) { if (!nav.contains(e.relatedTarget)) nav.classList.remove('is-gliding'); });
  }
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

  /* Modern accessible Plan / Service dropdown enhancement */
  var planSelects = document.querySelectorAll('select[data-plan-select]');
  if (planSelects.length) {
    var openSelectClosers = [];
    planSelects.forEach(function (sel) {
      if (sel.dataset.enhanced === '1') return;
      sel.dataset.enhanced = '1';
      var field = sel.closest('.cf-field');
      if (!field) return;

      var wrap = document.createElement('div');
      wrap.className = 'cf-select-wrap';

      var trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'cf-select-btn';
      trigger.setAttribute('aria-haspopup', 'listbox');
      trigger.setAttribute('aria-expanded', 'false');

      var valSpan = document.createElement('span');
      valSpan.className = 'cf-select-val';
      var chev = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      chev.setAttribute('viewBox', '0 0 20 20');
      chev.setAttribute('width', '16');
      chev.setAttribute('height', '16');
      chev.setAttribute('aria-hidden', 'true');
      chev.setAttribute('class', 'cf-select-chev');
      var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', 'M5 7.5l5 5 5-5');
      path.setAttribute('fill', 'none');
      path.setAttribute('stroke', 'currentColor');
      path.setAttribute('stroke-width', '1.8');
      path.setAttribute('stroke-linecap', 'round');
      path.setAttribute('stroke-linejoin', 'round');
      chev.appendChild(path);

      trigger.appendChild(valSpan);
      trigger.appendChild(chev);

      var menu = document.createElement('div');
      menu.className = 'cf-select-menu';
      menu.setAttribute('role', 'listbox');
      menu.hidden = true;

      var optBtns = [];
      function parseOptionText(txt) {
        var m = txt.match(/^(.*?)\s*\(([^)]+)\)\s*$/);
        return m ? { main: m[1], tag: m[2] } : { main: txt, tag: '' };
      }

      Array.prototype.slice.call(sel.options).forEach(function (opt) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cf-select-opt';
        btn.setAttribute('role', 'option');
        btn.setAttribute('data-val', opt.value);

        var parsed = parseOptionText(opt.textContent || '');
        var left = document.createElement('span');
        left.className = 'cf-select-opt-main';
        left.textContent = parsed.main;
        btn.appendChild(left);

        var right = document.createElement('span');
        right.className = 'cf-select-opt-right';
        if (parsed.tag) {
          var badge = document.createElement('small');
          badge.className = 'cf-select-tag';
          badge.textContent = parsed.tag;
          right.appendChild(badge);
        }
        var chk = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chk.setAttribute('viewBox', '0 0 16 16');
        chk.setAttribute('width', '14');
        chk.setAttribute('height', '14');
        chk.setAttribute('aria-hidden', 'true');
        chk.setAttribute('class', 'cf-select-chk');
        var cp = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        cp.setAttribute('d', 'M3.2 8.4l3.1 3.1L12.8 4.8');
        cp.setAttribute('fill', 'none');
        cp.setAttribute('stroke', 'currentColor');
        cp.setAttribute('stroke-width', '2');
        cp.setAttribute('stroke-linecap', 'round');
        cp.setAttribute('stroke-linejoin', 'round');
        chk.appendChild(cp);
        right.appendChild(chk);
        btn.appendChild(right);

        btn.addEventListener('click', function () {
          sel.value = opt.value;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          setOpen(false);
          trigger.focus();
        });
        menu.appendChild(btn);
        optBtns.push(btn);
      });

      function sync() {
        var cur = sel.options[sel.selectedIndex] || sel.options[0];
        valSpan.textContent = cur ? cur.textContent : '';
        var curVal = cur ? cur.value : '';
        optBtns.forEach(function (b) {
          var isSel = b.getAttribute('data-val') === curVal;
          b.setAttribute('aria-selected', isSel ? 'true' : 'false');
          b.classList.toggle('is-selected', isSel);
        });
      }

      function setOpen(next) {
        if (next) {
          openSelectClosers.forEach(function (fn) { fn(wrap); });
        }
        menu.hidden = !next;
        wrap.classList.toggle('is-open', next);
        trigger.setAttribute('aria-expanded', next ? 'true' : 'false');
        if (next) {
          var activeBtn = menu.querySelector('.cf-select-opt.is-selected') || optBtns[0];
          if (activeBtn && typeof activeBtn.scrollIntoView === 'function') {
            activeBtn.scrollIntoView({ block: 'nearest' });
          }
        }
      }

      openSelectClosers.push(function (exceptWrap) {
        if (exceptWrap !== wrap && !menu.hidden) setOpen(false);
      });

      trigger.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        setOpen(menu.hidden);
      });

      trigger.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          if (menu.hidden) { setOpen(true); }
          var idx = Math.max(0, optBtns.findIndex(function (b) { return b.classList.contains('is-selected'); }));
          var target = optBtns[e.key === 'ArrowDown' ? Math.min(optBtns.length - 1, idx + 1) : Math.max(0, idx - 1)];
          if (target) target.focus();
        } else if (e.key === 'Escape' && !menu.hidden) {
          setOpen(false);
        }
      });

      menu.addEventListener('keydown', function (e) {
        var idx = optBtns.indexOf(document.activeElement);
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          (optBtns[Math.min(optBtns.length - 1, idx + 1)] || optBtns[0]).focus();
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          (optBtns[Math.max(0, idx - 1)] || optBtns[0]).focus();
        } else if (e.key === 'Home') {
          e.preventDefault();
          if (optBtns[0]) optBtns[0].focus();
        } else if (e.key === 'End') {
          e.preventDefault();
          if (optBtns[optBtns.length - 1]) optBtns[optBtns.length - 1].focus();
        } else if (e.key === 'Escape') {
          e.preventDefault();
          setOpen(false);
          trigger.focus();
        }
      });

      sel.addEventListener('change', sync);
      document.addEventListener('click', function (e) {
        if (!menu.hidden && !wrap.contains(e.target)) setOpen(false);
      });

      sel.classList.add('cf-native-select');
      sel.setAttribute('tabindex', '-1');
      sel.setAttribute('aria-hidden', 'true');
      wrap.appendChild(trigger);
      wrap.appendChild(menu);
      field.appendChild(wrap);
      sync();
    });
  }
})();
