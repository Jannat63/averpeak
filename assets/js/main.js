/* ==========================================================================
   Averpeak — calm landing page behaviour
   Deliberately small: scroll reveal, header state, copy-email, privacy link.
   No dependencies. Does nothing flashy, and respects prefers-reduced-motion.
   ========================================================================== */
(function () {
  'use strict';

  var root = document.documentElement;
  // Runs from <head>, so reveal styles apply before first paint.
  root.classList.add('js');

  var mqReduce = window.matchMedia('(prefers-reduced-motion: reduce)');

  function qs(sel, ctx) { return (ctx || document).querySelector(sel); }
  function qsa(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  /* Header gets a soft frosted background once the page has scrolled */
  function initHeader() {
    var header = qs('[data-header]');
    if (!header) return;

    var ticking = false;
    function frame() {
      ticking = false;
      header.classList.toggle('is-scrolled', (window.pageYOffset || root.scrollTop || 0) > 12);
    }
    window.addEventListener('scroll', function () {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(frame);
      }
    }, { passive: true });
    frame();
  }

  /* Reveal on scroll, with a gentle stagger for grouped items */
  function initReveal() {
    qsa('[data-stagger]').forEach(function (group) {
      Array.prototype.forEach.call(group.children, function (child, i) {
        child.style.setProperty('--d', (i * 0.1).toFixed(2) + 's');
      });
    });

    var items = qsa('[data-reveal]');
    if (!items.length) return;

    if (!('IntersectionObserver' in window) || mqReduce.matches) {
      items.forEach(function (el) { el.classList.add('is-in'); });
      return;
    }

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15, rootMargin: '0px 0px -6% 0px' });

    items.forEach(function (el) { io.observe(el); });
  }

  /* Copy email */
  function legacyCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;top:-1000px;opacity:0';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text).then(
        function () { return true; },
        function () { return legacyCopy(text); }
      );
    }
    return Promise.resolve(legacyCopy(text));
  }

  function initCopy() {
    var status = qs('[data-copy-status]');

    qsa('[data-copy]').forEach(function (btn) {
      var label = qs('[data-copy-label]', btn);
      var original = label ? label.textContent : '';
      var timer = 0;

      btn.addEventListener('click', function () {
        copyText(btn.getAttribute('data-copy')).then(function (ok) {
          if (label) label.textContent = ok ? 'Copied ✓' : 'Copy failed';
          btn.classList.toggle('is-copied', ok);
          if (status) status.textContent = ok ? 'Email address copied to clipboard.' : 'Could not copy the email address.';

          window.clearTimeout(timer);
          timer = window.setTimeout(function () {
            if (label) label.textContent = original;
            btn.classList.remove('is-copied');
          }, 2200);
        });
      });
    });
  }

  /* Privacy <details> opens when linked to */
  function initPrivacy() {
    var details = qs('#privacy');
    if (!details) return;

    function open() { details.open = true; }
    qsa('a[href="#privacy"]').forEach(function (a) { a.addEventListener('click', open); });
    window.addEventListener('hashchange', function () { if (location.hash === '#privacy') open(); });
    if (location.hash === '#privacy') open();
  }

  function initYear() {
    var y = String(new Date().getFullYear());
    qsa('[data-year]').forEach(function (el) { el.textContent = y; });
  }

  function boot() {
    initYear();
    initHeader();
    initReveal();
    initCopy();
    initPrivacy();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
