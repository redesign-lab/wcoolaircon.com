/* W Cool Aircon Engineering — interactions */
(function () {
  'use strict';

  var doc = document;
  var body = doc.body;

  /* ---------- Sticky header shadow ---------- */
  var header = doc.querySelector('.header');
  var onScroll = function () {
    if (!header) return;
    header.classList.toggle('is-scrolled', window.scrollY > 8);
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Mobile navigation ---------- */
  var toggle = doc.getElementById('nav-toggle');
  var nav = doc.getElementById('site-nav');

  function setMenu(open) {
    if (!toggle) return;
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    body.classList.toggle('nav-open', open);
    if (open && nav && header) {
      // anchor the panel directly beneath the (possibly sticky) header
      var bottom = header.getBoundingClientRect().bottom;
      nav.style.top = Math.max(0, Math.round(bottom)) + 'px';
    } else if (nav) {
      nav.style.removeProperty('top');
    }
  }

  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });

    nav.addEventListener('click', function (e) {
      var link = e.target.closest('a');
      if (link) setMenu(false);
    });

    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && body.classList.contains('nav-open')) {
        setMenu(false);
        toggle.focus();
      }
    });

    // Close the panel if the viewport grows to desktop width
    var mq = window.matchMedia('(min-width: 1024px)');
    var handleMq = function (e) { if (e.matches) setMenu(false); };
    if (mq.addEventListener) mq.addEventListener('change', handleMq);
    else if (mq.addListener) mq.addListener(handleMq);
  }

  /* ---------- Reveal on scroll ---------- */
  var revealEls = doc.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && revealEls.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    revealEls.forEach(function (el, i) {
      // gentle stagger inside grids
      if (el.parentElement && el.parentElement.children.length > 1) {
        var siblings = Array.prototype.filter.call(el.parentElement.children, function (c) {
          return c.hasAttribute && c.hasAttribute('data-reveal');
        });
        var idx = siblings.indexOf(el);
        if (idx > 0 && idx < 6) el.style.setProperty('--d', idx);
        if (el.classList.contains('why__item') || el.classList.contains('steps__item') || el.classList.contains('trust__item')) {
          el.style.transitionDelay = (Math.min(idx, 5) * 90) + 'ms';
        }
      }
      io.observe(el);
    });
  } else {
    revealEls.forEach(function (el) { el.classList.add('in-view'); });
  }

  /* ---------- Active nav link while scrolling ---------- */
  var sections = ['about', 'services', 'solutions', 'why', 'process', 'areas', 'faq']
    .map(function (id) { return doc.getElementById(id); })
    .filter(Boolean);
  var navLinks = doc.querySelectorAll('.nav__list a');

  if ('IntersectionObserver' in window && sections.length && navLinks.length) {
    var current = null;
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) current = entry.target.id;
      });
      navLinks.forEach(function (a) {
        a.classList.toggle('is-active', a.getAttribute('href') === '#' + current);
      });
    }, { rootMargin: '-38% 0px -55% 0px', threshold: 0 });
    sections.forEach(function (s) { spy.observe(s); });
  }

  /* ---------- FAQ: close others when one opens (progressive enhancement) ---------- */
  var faqItems = doc.querySelectorAll('.faq__item');
  faqItems.forEach(function (item) {
    item.addEventListener('toggle', function () {
      if (item.open) {
        faqItems.forEach(function (other) {
          if (other !== item) other.open = false;
        });
      }
    });
  });

  /* ---------- Footer year ---------- */
  var yearEl = doc.getElementById('year');
  if (yearEl) yearEl.textContent = String(new Date().getFullYear());
})();
