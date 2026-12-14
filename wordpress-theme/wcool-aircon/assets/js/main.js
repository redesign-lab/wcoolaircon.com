/* W COOL AIRCON — interactions */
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
      var bottom = header.getBoundingClientRect().bottom;
      nav.style.top = Math.max(0, Math.round(bottom)) + 'px';
    } else if (nav) {
      nav.style.removeProperty('top');
      // close any open mega groups when the panel shuts
      nav.querySelectorAll('[data-mega].is-open').forEach(function (li) {
        li.classList.remove('is-open');
        var b = li.querySelector('button[aria-expanded]');
        if (b) b.setAttribute('aria-expanded', 'false');
      });
    }
  }

  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });

    nav.addEventListener('click', function (e) {
      var link = e.target.closest('a');
      if (link && !link.closest('[data-mega]')) setMenu(false);
      // links inside a mega group still close the panel on mobile
      if (link && link.closest('[data-mega]') && window.matchMedia('(max-width:1023.98px)').matches) {
        setMenu(false);
      }
    });

    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        var open = nav.querySelector('[data-mega].is-open');
        if (open) {
          open.classList.remove('is-open');
          var b = open.querySelector('button[aria-expanded]');
          if (b) b.setAttribute('aria-expanded', 'false');
          if (b) b.focus();
        } else if (body.classList.contains('nav-open')) {
          setMenu(false);
          toggle.focus();
        }
      }
    });

    var mq = window.matchMedia('(min-width: 1024px)');
    var handleMq = function (e) { if (e.matches) setMenu(false); };
    if (mq.addEventListener) mq.addEventListener('change', handleMq);
    else if (mq.addListener) mq.addListener(handleMq);
  }

  /* ---------- Mega menu groups ---------- */
  var megaItems = doc.querySelectorAll('[data-mega]');
  megaItems.forEach(function (li) {
    var btn = li.querySelector('button[aria-expanded]');
    if (!btn) return;
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var isOpen = li.classList.contains('is-open');
      megaItems.forEach(function (other) {
        other.classList.remove('is-open');
        var ob = other.querySelector('button[aria-expanded]');
        if (ob) ob.setAttribute('aria-expanded', 'false');
      });
      if (!isOpen) {
        li.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });
  doc.addEventListener('click', function (e) {
    if (!e.target.closest('[data-mega]')) {
      megaItems.forEach(function (li) {
        li.classList.remove('is-open');
        var b = li.querySelector('button[aria-expanded]');
        if (b) b.setAttribute('aria-expanded', 'false');
      });
    }
  });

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

    revealEls.forEach(function (el) {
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

  /* ---------- Active nav link while scrolling (homepage sections) ---------- */
  var sections = ['about', 'services', 'solutions', 'why', 'process', 'areas', 'faq']
    .map(function (id) { return doc.getElementById(id); })
    .filter(Boolean);
  var navLinks = doc.querySelectorAll('.nav__list a[href^="#"]');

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

  /* ---------- FAQ: close others when one opens ---------- */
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

  /* ---------- Talk-to-us form → WhatsApp hand-off ---------- */
  doc.querySelectorAll('form[data-wa]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var data = new FormData(form);
      var name = String(data.get('name') || '').trim();
      var phone = String(data.get('phone') || '').trim();
      var service = String(data.get('service') || '').trim();
      var desc = String(data.get('desc') || '').trim();

      if (!name || !phone) {
        var missing = !name
          ? form.querySelector('[name="name"]')
          : form.querySelector('[name="phone"]');
        if (missing) {
          missing.focus();
          missing.reportValidity && missing.reportValidity();
        }
        return;
      }

      var lines = [
        'Hello W COOL AIRCON — website enquiry',
        'Name: ' + name,
        'Phone: ' + phone,
        'Service: ' + (service || 'Not specified')
      ];
      if (desc) lines.push('Details: ' + desc);

      var url = 'https://wa.me/' + form.dataset.wa + '?text=' +
        encodeURIComponent(lines.join('\n'));
      window.open(url, '_blank', 'noopener');

      var note = form.querySelector('.talkform__note');
      if (note && !form.querySelector('.talkform__hint')) {
        var hint = doc.createElement('p');
        hint.className = 'talkform__hint';
        hint.textContent = 'WhatsApp is opening with your details ready to send.';
        form.insertBefore(hint, note);
      }
    });
  });

  /* ---------- Footer year ---------- */
  var yearEl = doc.getElementById('year');
  if (yearEl) yearEl.textContent = String(new Date().getFullYear());
})();
