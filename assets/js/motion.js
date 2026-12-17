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
  var menu = document.querySelector('.menu');
  if (menu) {
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) menu.open = false; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); } });
  }
  document.addEventListener('submit', function (e) {
    var b = e.submitter;
    if (!e.defaultPrevented && b && document.body.classList.contains('dash')) b.classList.add('busy');
  });
  addEventListener('pageshow', function () { document.querySelectorAll('.busy').forEach(function (b) { b.classList.remove('busy'); }); });
})();
