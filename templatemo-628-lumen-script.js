/*
  Lumen Eighty Template
  https://templatemo.com/tm-628-lumen-eighty
*/

(function () {
  'use strict';

  /* ============ SPA ROUTER ============ */
  var pages = document.querySelectorAll('.page');
  var routeLinks = document.querySelectorAll('[data-route]');
  var navLinks = document.querySelectorAll('.main-nav .nav-link, .mobile-nav .m-link[data-route]');
  var validRoutes = ['home', 'formation', 'admission', 'contact'];
  var currentRoute = null;
  var transitioning = false;

  /* Chaque entrée d'historique retient sa page ET sa position de défilement,
     pour que le bouton « Retour » ramène exactement là où l'on était. */
  try { if ('scrollRestoration' in history) history.scrollRestoration = 'manual'; } catch (e) {}

  var scrollTimer = null;

  function saveScroll() {
    try {
      var st = history.state || {};
      history.replaceState({ route: st.route || currentRoute, y: window.pageYOffset }, '', location.href);
    } catch (err) { /* sandboxed */ }
  }

  function updateHash(route) {
    clearTimeout(scrollTimer);
    saveScroll();
    try {
      history.pushState({ route: route, y: 0 }, '', '#' + route);
    } catch (err) {
      try { location.hash = route; } catch (err2) { /* in-memory routing only */ }
    }
  }

  window.addEventListener('scroll', function () {
    clearTimeout(scrollTimer);
    scrollTimer = setTimeout(saveScroll, 120);
  }, { passive: true });

  function setActiveNav(route) {
    navLinks.forEach(function (link) {
      link.classList.toggle('is-active', link.getAttribute('data-route') === route);
    });
  }

  function showPage(route, anchor, restoreY) {
    var target = document.getElementById('page-' + route);
    if (!target) return;
    pages.forEach(function (p) { p.classList.remove('active'); });
    target.classList.add('active');
    setActiveNav(route);
    currentRoute = route;
    observeReveals(target);
    if (typeof restoreY === 'number') {
      window.scrollTo({ top: restoreY, behavior: 'auto' });
      return;
    }
    if (anchor) {
      var el = document.getElementById(anchor);
      if (el) {
        var top = el.getBoundingClientRect().top + window.pageYOffset - 90;
        window.scrollTo({ top: top, behavior: 'smooth' });
        return;
      }
    }
    window.scrollTo({ top: 0, behavior: 'auto' });
  }

  function navigate(route, anchor, pushHash, restoreY) {
    if (validRoutes.indexOf(route) === -1) route = 'home';
    if (transitioning) {
      if (pushHash === false) setTimeout(function () { navigate(route, anchor, pushHash, restoreY); }, 320);
      return;
    }
    if (route === currentRoute) {
      if (typeof restoreY === 'number') {
        window.scrollTo({ top: restoreY, behavior: 'auto' });
        return;
      }
      if (anchor) {
        var el = document.getElementById(anchor);
        if (el) {
          var top = el.getBoundingClientRect().top + window.pageYOffset - 90;
          window.scrollTo({ top: top, behavior: 'smooth' });
        }
      }
      if (pushHash !== false && anchor) updateHash(route);
      return;
    }
    var current = document.getElementById('page-' + currentRoute);
    if (pushHash !== false) updateHash(route);
    if (current) {
      transitioning = true;
      current.style.transition = 'opacity 0.3s ' + 'cubic-bezier(0.16, 1, 0.3, 1)' + ', transform 0.3s cubic-bezier(0.16, 1, 0.3, 1)';
      current.style.opacity = '0';
      current.style.transform = 'translateY(-16px)';
      setTimeout(function () {
        current.style.transition = '';
        current.style.opacity = '';
        current.style.transform = '';
        transitioning = false;
        showPage(route, anchor, restoreY);
      }, 300);
    } else {
      showPage(route, anchor, restoreY);
    }
  }

  routeLinks.forEach(function (link) {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      var route = link.getAttribute('data-route');
      var anchor = link.getAttribute('data-anchor');
      closeMobileNav();
      navigate(route, anchor);
    });
  });

  window.addEventListener('popstate', function (e) {
    var st = e.state || {};
    var route = st.route || location.hash.replace('#', '') || 'home';
    navigate(route, null, false, typeof st.y === 'number' ? st.y : 0);
  });

  /* ============ REVEAL ON SCROLL ============ */
  var observer = null;
  if ('IntersectionObserver' in window) {
    observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
  }

  function observeReveals(scope) {
    var items = (scope || document).querySelectorAll('.reveal:not(.visible)');
    items.forEach(function (item) {
      if (observer) { observer.observe(item); } else { item.classList.add('visible'); }
    });
  }

  /* Mandatory fallback so content is never hidden in iframe previews */
  setTimeout(function () {
    document.querySelectorAll('.page.active .reveal:not(.visible)').forEach(function (item) {
      item.classList.add('visible');
    });
  }, 3000);

  /* ============ MOBILE NAV ============ */
  var menuToggle = document.getElementById('menuToggle');
  var mobileNav = document.getElementById('mobileNav');

  function closeMobileNav() {
    menuToggle.classList.remove('open');
    mobileNav.classList.remove('open');
    menuToggle.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  }

  menuToggle.addEventListener('click', function () {
    var isOpen = mobileNav.classList.toggle('open');
    menuToggle.classList.toggle('open', isOpen);
    menuToggle.setAttribute('aria-expanded', String(isOpen));
    document.body.style.overflow = isOpen ? 'hidden' : '';
  });

  document.querySelectorAll('.m-sub-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var sub = btn.closest('li').querySelector('.m-sub');
      var isOpen = sub.classList.toggle('open');
      btn.setAttribute('aria-expanded', String(isOpen));
      btn.querySelector('.caret').style.transform = isOpen ? 'rotate(225deg)' : 'rotate(45deg)';
    });
  });

  /* ============ DESKTOP DROPDOWN KEYBOARD SUPPORT ============ */
  document.querySelectorAll('.has-drop').forEach(function (item) {
    var trigger = item.querySelector('.nav-link');
    trigger.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        item.classList.add('drop-open');
        var first = item.querySelector('.dropdown a');
        if (first) first.focus();
      }
      if (e.key === 'Escape') item.classList.remove('drop-open');
    });
    item.addEventListener('focusout', function () {
      setTimeout(function () {
        if (!item.contains(document.activeElement)) item.classList.remove('drop-open');
      }, 10);
    });
  });

  /* ============ CONTACT FORM (opens the visitor's mail client) ============ */
  var form = document.getElementById('contactForm');
  var note = document.getElementById('formNote');
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!form.checkValidity()) { form.reportValidity(); return; }
    var btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    note.classList.remove('error');
    fetch('submit.php', { method: 'POST', body: new FormData(form) })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        note.textContent = res.message;
        note.classList.toggle('error', !res.ok);
        note.classList.add('show');
        if (res.ok) form.reset();
      })
      .catch(function () {
        note.textContent = 'Impossible d’envoyer le message. Ouvrez le site via http://localhost/ (XAMPP) et vérifiez que MySQL est démarré.';
        note.classList.add('error', 'show');
      })
      .then(function () { btn.disabled = false; });
  });

  /* ============ INIT ============ */
  document.getElementById('year').textContent = new Date().getFullYear();
  var initial = location.hash.replace('#', '');
  if (validRoutes.indexOf(initial) === -1) initial = 'home';
  var initState = history.state || {};
  try { history.replaceState({ route: initial, y: initState.y || 0 }, '', '#' + initial); } catch (e) {}
  showPage(initial, null, typeof initState.y === 'number' && initState.route === initial ? initState.y : undefined);
})();
