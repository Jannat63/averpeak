// Cookie notice for analytics. Tag Manager starts with analytics denied (see analytics_head in lib.php).
(function () {
  var KEY = 'cookie-consent';
  window.dataLayer = window.dataLayer || [];
  function gtag() { dataLayer.push(arguments); }
  function read() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function save(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }
  function choose(v) {
    save(v); gtag('consent', 'update', { analytics_storage: v === 'granted' ? 'granted' : 'denied' });
    var b = document.querySelector('.consent-bar'); if (b) b.remove();
  }
  function show() {
    if (document.querySelector('.consent-bar')) return;
    var b = document.createElement('div'); b.className = 'consent-bar'; b.setAttribute('role', 'dialog'); b.setAttribute('aria-label', 'Cookie notice');
    b.innerHTML = '<p>We use analytics cookies to understand how visitors use this site. They stay off unless you accept. <a href="/privacy-policy">Privacy information</a></p><div><button type="button" data-v="denied">Decline</button><button type="button" class="primary" data-v="granted">Accept</button></div>';
    b.addEventListener('click', function (e) { var v = e.target.getAttribute && e.target.getAttribute('data-v'); if (v) choose(v); });
    document.body.appendChild(b);
  }
  function init() {
    if (!read()) show();
    document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('[data-cookie-settings]')) { e.preventDefault(); show(); } });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
