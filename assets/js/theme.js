// Light and dark theme. Runs in <head> so the page never flashes the wrong colours.
(function () {
  var root = document.documentElement, saved;
  try { saved = localStorage.getItem('theme'); } catch (e) {}
  root.dataset.theme = saved || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  document.addEventListener('DOMContentLoaded', function () {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'theme-btn';
    function label() {
      var dark = root.dataset.theme === 'dark';
      b.textContent = dark ? '☀' : '☾';
      b.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    }
    b.onclick = function () {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('theme', root.dataset.theme); } catch (e) {}
      label();
      if (window.tinymce && tinymce.activeEditor) alert('Save your work and reload to recolour the editor.');
    };
    label();
    (document.querySelector('.header-actions, .top nav, .login-topbar, .dash > aside') || document.body).appendChild(b);
  });
})();
