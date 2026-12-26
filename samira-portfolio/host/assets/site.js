/* Samira Dadashi — the few behaviours the pages need. No libraries. Everything works without it. */
(function () {
  'use strict';
  var doc = document;
  var rtl = doc.documentElement.dir === 'rtl';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ── Header: soft background once scrolled; full-screen menu on phones ── */
  var header = doc.querySelector('[data-header]');
  if (header) {
    var onScroll = function () { header.setAttribute('data-scrolled', window.scrollY > 24 ? 'true' : 'false'); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    var toggle = header.querySelector('[data-menu-toggle]');
    var setOpen = function (open) {
      header.setAttribute('data-open', open ? 'true' : 'false');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', toggle.getAttribute(open ? 'data-label-close' : 'data-label-open'));
      doc.body.style.overflow = open ? 'hidden' : '';
    };
    if (toggle) {
      toggle.addEventListener('click', function () { setOpen(header.getAttribute('data-open') !== 'true'); });
      doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && header.getAttribute('data-open') === 'true') setOpen(false); });
    }
  }

  /* Theme: black or white. The choice is kept in a cookie so the server renders it without a flash. */
  var root = doc.documentElement;
  var sys = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  var current = function () { return root.getAttribute('data-theme') || (sys && sys.matches ? 'dark' : 'light'); };
  var themeBtns = doc.querySelectorAll('[data-theme-toggle]');
  var paintThemeBtns = function () {
    var next = current() === 'dark' ? 'light' : 'dark';
    themeBtns.forEach(function (b) {
      b.textContent = b.getAttribute('data-' + next);
      b.setAttribute('aria-label', b.getAttribute('data-label').replace('%s', b.getAttribute('data-' + next)));
      b.hidden = false;
    });
  };
  themeBtns.forEach(function (b) {
    b.addEventListener('click', function () {
      var next = current() === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      doc.cookie = 'theme=' + next + '; path=/; max-age=31536000; samesite=lax';
      paintThemeBtns();
    });
  });
  paintThemeBtns();
  if (sys && sys.addEventListener) sys.addEventListener('change', paintThemeBtns);

  /* Remember the chosen language for the bare address. */
  doc.querySelectorAll('[data-locale]').forEach(function (a) {
    a.addEventListener('click', function () {
      doc.cookie = 'locale=' + a.getAttribute('data-locale') + '; path=/; max-age=31536000; samesite=lax';
    });
  });

  /* "Now exhibiting" card: once closed, it stays closed until its text changes. */
  var ann = doc.querySelector('[data-announce]');
  if (ann) {
    var key = 'announce-' + ann.getAttribute('data-announce');
    try { if (localStorage.getItem(key)) ann.remove(); } catch (e) { /* private mode */ }
    var x = ann.querySelector('[data-announce-close]');
    if (x) x.addEventListener('click', function () {
      ann.style.opacity = '0';
      setTimeout(function () { ann.remove(); }, 500);
      try { localStorage.setItem(key, '1'); } catch (e) { /* private mode */ }
    });
  }

  /* CV: "Download PDF" opens the print dialog (Save as PDF). */
  doc.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

  /* ── Reveal: anything below the fold is released once as it enters the viewport ── */
  if (!reduce && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.setAttribute('data-state', 'shown'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    var armed = [];
    doc.querySelectorAll('[data-reveal]').forEach(function (el) {
      if (el.hasAttribute('data-priority')) return;
      var r = el.getBoundingClientRect();
      if (r.bottom > 0 && r.top < window.innerHeight * 0.92) return; // already in view: leave it alone
      el.setAttribute('data-state', 'armed');
      io.observe(el);
      armed.push(el);
    });
    // A fast scroll (or a jump to #plate-n) can pass an element without it ever intersecting:
    // release anything that is now above the bottom of the screen.
    var ticking = false;
    var sweep = function () {
      ticking = false;
      armed = armed.filter(function (el) {
        if (el.getAttribute('data-state') !== 'armed') return false;
        if (el.getBoundingClientRect().top < window.innerHeight) { el.setAttribute('data-state', 'shown'); io.unobserve(el); return false; }
        return true;
      });
      if (!armed.length) window.removeEventListener('scroll', onSweep);
    };
    var onSweep = function () { if (!ticking) { ticking = true; requestAnimationFrame(sweep); } };
    if (armed.length) { window.addEventListener('scroll', onSweep, { passive: true }); window.addEventListener('load', sweep); }
  }

  /* ── Films: play silently while on screen; the visitor can always pause (WCAG 2.2.2) ── */
  var lbl = doc.querySelector('[data-lb-labels]');
  doc.querySelectorAll('[data-film]').forEach(function (v) {
    var fig = v.closest('figure');
    var btn = fig && fig.querySelector('[data-film-toggle]');
    var userPaused = reduce;
    var paint = function () { if (btn) btn.textContent = lbl.getAttribute(v.paused ? 'data-play' : 'data-pause'); };
    v.addEventListener('play', paint);
    v.addEventListener('pause', paint);
    if (btn) btn.addEventListener('click', function () {
      if (v.paused) { userPaused = false; v.play(); } else { userPaused = true; v.pause(); }
    });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (en) {
        if (en[0].isIntersecting && !userPaused) { var p = v.play(); if (p && p.catch) p.catch(function () {}); }
        else if (!en[0].isIntersecting && !v.paused) v.pause();
      }, { threshold: 0.5 }).observe(v);
    }
    paint();
  });

  /* ── Viewer ── */
  var itemsEl = doc.querySelector('[data-lb-items]');
  if (!itemsEl) return;
  var items;
  try { items = JSON.parse(itemsEl.textContent); } catch (e) { return; }
  var labels = doc.querySelector('[data-lb-labels]');
  var L = { close: labels.getAttribute('data-close'), prev: labels.getAttribute('data-prev'), next: labels.getAttribute('data-next') };
  var faDigits = function (s) { return rtl ? String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }) : String(s); };
  var pad = function (n) { return faDigits(n < 10 ? '0' + n : String(n)); };

  var box, img, vid, cap, count, closeBtn, warm, index = 0, returnFocus = null, touchX = null;
  var chevron = function (d) {
    return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true" class="rtl:rotate-180"><path d="' + d + '" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  };

  function build() {
    box = doc.createElement('div');
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.className = 'fixed inset-0 z-[100] flex flex-col opacity-0 transition-opacity duration-300';
    box.style.backgroundColor = 'rgb(8 8 8 / 0.98)';
    box.innerHTML =
      '<div class="flex items-center justify-between px-5 py-4 text-paper/70">' +
        '<span data-count class="font-sans text-caption tabular-nums tracking-[0.18em]"></span>' +
        '<button type="button" data-close class="flex min-h-11 items-center font-sans text-caption uppercase tracking-[0.18em] text-paper/70 transition-colors hover:text-paper"></button>' +
      '</div>' +
      '<div data-stage class="relative flex min-h-0 flex-1 items-center justify-center px-4 pb-4 sm:px-16">' +
        (items.length > 1
          ? '<button type="button" data-prev class="absolute start-1 z-10 flex h-11 w-11 items-center justify-center text-paper/60 transition-colors hover:text-paper sm:start-4">' + chevron('M15 18l-6-6 6-6') + '</button>' +
            '<button type="button" data-next class="absolute end-1 z-10 flex h-11 w-11 items-center justify-center text-paper/60 transition-colors hover:text-paper sm:end-4">' + chevron('M9 6l6 6-6 6') + '</button>'
          : '') +
        '<figure class="flex max-h-full flex-col items-center"><img alt="" class="max-h-[76vh] w-auto max-w-full object-contain">' +
        '<video controls playsinline preload="metadata" class="max-h-[76vh] w-auto max-w-full" style="display:none"></video>' +
        '<figcaption class="caption mt-4 text-center text-paper/55"></figcaption></figure>' +
      '</div>';
    doc.body.appendChild(box);
    img = box.querySelector('img');
    vid = box.querySelector('video');
    cap = box.querySelector('figcaption');
    count = box.querySelector('[data-count]');
    closeBtn = box.querySelector('[data-close]');
    closeBtn.textContent = L.close + ' ✕';
    var p = box.querySelector('[data-prev]'), n = box.querySelector('[data-next]');
    if (p) { p.setAttribute('aria-label', L.prev); p.addEventListener('click', function (e) { e.stopPropagation(); go(-1); }); }
    if (n) { n.setAttribute('aria-label', L.next); n.addEventListener('click', function (e) { e.stopPropagation(); go(1); }); }
    closeBtn.addEventListener('click', function (e) { e.stopPropagation(); close(); });
    box.addEventListener('click', function (e) { if (e.target === box || e.target.hasAttribute('data-stage')) close(); });
    box.addEventListener('touchstart', function (e) { touchX = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) {
      if (touchX === null) return;
      var dx = e.changedTouches[0].clientX - touchX;
      touchX = null;
      if (Math.abs(dx) > 50) go((rtl ? dx > 0 : dx < 0) ? 1 : -1);
    });
    warm = new Image();
  }

  function show() {
    var it = items[index];
    var film = it.type === 'video';
    vid.pause();
    img.style.display = film ? 'none' : '';
    vid.style.display = film ? '' : 'none';
    if (film) {
      vid.src = it.src;
      vid.width = it.w;
      vid.height = it.h;
      vid.setAttribute('aria-label', it.alt || '');
      var pl = vid.play(); if (pl && pl.catch) pl.catch(function () {});
    } else {
      vid.removeAttribute('src');
      img.src = it.src;
      img.width = it.w;
      img.height = it.h;
      img.alt = it.alt;
    }
    img.parentNode.style.maxWidth = it.w + 'px';
    cap.textContent = it.caption || '';
    cap.hidden = !it.caption;
    count.textContent = pad(index + 1) + ' / ' + pad(items.length);
    box.setAttribute('aria-label', it.alt);
    var nx = items[(index + 1) % items.length];
    if (items.length > 1 && nx.type !== 'video') warm.src = nx.src;
  }

  function go(step) { index = (index + step + items.length) % items.length; show(); }

  function onKey(e) {
    if (e.key === 'Escape') close();
    else if (e.target === vid) return; // arrows seek inside the film
    else if (e.key === 'ArrowRight') go(rtl ? -1 : 1);
    else if (e.key === 'ArrowLeft') go(rtl ? 1 : -1);
    else if (e.key === 'Tab') {
      var f = box.querySelectorAll('button, video[src]');
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  function open(i) {
    if (!box) build();
    returnFocus = doc.activeElement;
    index = i;
    show();
    box.style.display = 'flex';
    doc.body.style.overflow = 'hidden';
    requestAnimationFrame(function () { box.style.opacity = '1'; });
    closeBtn.focus();
    doc.addEventListener('keydown', onKey);
  }

  function close() {
    vid.pause();
    box.style.opacity = '0';
    doc.removeEventListener('keydown', onKey);
    setTimeout(function () {
      box.style.display = 'none';
      doc.body.style.overflow = '';
      if (returnFocus && returnFocus.focus) returnFocus.focus();
    }, 260);
  }

  doc.querySelectorAll('[data-lb-open]').forEach(function (b) {
    b.addEventListener('click', function () { open(parseInt(b.getAttribute('data-lb-open'), 10) || 0); });
  });
})();
