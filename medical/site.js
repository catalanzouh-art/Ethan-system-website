(function () {
  var root = document.documentElement;
  var nav = document.getElementById('nav');
  var hamburger = document.getElementById('hamburger');

  function applyLang(lang) {
    var isAr = lang === 'ar';
    root.lang = lang;
    root.dir = isAr ? 'rtl' : 'ltr';
    document.title = isAr ? root.dataset.titleAr : root.dataset.titleEn;
    document.getElementById('lang-label').textContent = isAr ? 'EN' : 'AR';
    document.querySelectorAll('[data-en][data-ar]').forEach(function (el) {
      el.textContent = isAr ? el.dataset.ar : el.dataset.en;
    });
    document.querySelectorAll('[data-ph-en]').forEach(function (el) {
      el.placeholder = isAr ? el.dataset.phAr : el.dataset.phEn;
    });
    try { localStorage.setItem('etta-lang', lang); } catch (e) {}
  }

  function setMenu(open) {
    nav.classList.toggle('open', open);
    hamburger.classList.toggle('open', open);
    hamburger.setAttribute('aria-expanded', String(open));
    document.body.style.overflow = open ? 'hidden' : '';
  }

  document.getElementById('lang-btn').addEventListener('click', function () {
    applyLang(root.lang === 'ar' ? 'en' : 'ar');
  });
  hamburger.addEventListener('click', function () { setMenu(!nav.classList.contains('open')); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  window.matchMedia('(min-width: 961px)').addEventListener('change', function () { setMenu(false); });

  applyLang(root.lang);
})();
