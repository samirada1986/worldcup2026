/* Samira Dadashi — the few behaviours the pages need. No libraries. Everything works without it. */
(function () {
  'use strict';
  var doc = document;
  var rtl = doc.documentElement.dir === 'rtl';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ── Header: a hairline once scrolled ── */
  var header = doc.querySelector('[data-header]');
  if (header) {
    var onScroll = function () { header.setAttribute('data-scrolled', window.scrollY > 24 ? 'true' : 'false'); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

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

  /* ── Gallery: one work at a time, or a uniform index ── */
  var viewerOpen = function () { var d = doc.querySelector('[role=dialog][aria-modal]'); return d && d.style.display !== 'none'; };
  doc.querySelectorAll('[data-gallery]').forEach(function (g) {
    var lis = g.querySelectorAll('.g-item');
    if (!lis.length) return;
    var notes = g.querySelectorAll('.g-note');
    var countEl = g.querySelector('[data-g-count]');
    var viewBtns = g.querySelectorAll('[data-g-view]');
    var cur = 0;
    var two = function (n) { var s = n < 10 ? '0' + n : String(n); return rtl ? s.replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }) : s; };
    var steps = g.querySelectorAll('[data-g-step]');
    var nextLink = g.querySelector('[data-g-next]');
    var show = function (i) {
      cur = Math.max(0, Math.min(lis.length - 1, i));
      lis.forEach(function (li, k) {
        li.classList.toggle('is-on', k === cur);
        if (k !== cur) { var v = li.querySelector('video'); if (v) v.pause(); }
      });
      var from = null;
      notes.forEach(function (n) { if (+n.getAttribute('data-from') <= cur) from = n; });
      notes.forEach(function (n) { n.classList.toggle('is-on', n === from); });
      countEl.textContent = two(cur + 1) + g.getAttribute('data-of') + two(lis.length);
      steps.forEach(function (b) { b.setAttribute('aria-disabled', String(cur + +b.getAttribute('data-g-step') < 0 || cur + +b.getAttribute('data-g-step') > lis.length - 1)); });
      if (nextLink) nextLink.hidden = cur !== lis.length - 1;
      var shown = lis[cur].querySelector('img');
      if (shown) g.style.setProperty('--r', Math.min(1.5, shown.getAttribute('height') / shown.getAttribute('width')).toFixed(3));
      var nx = lis[cur + 1] && lis[cur + 1].querySelector('img');
      if (nx) nx.loading = 'eager';
    };
    // The address remembers the photograph, so Back, reload and the language switch return to it.
    var remember = function () {
      if (location.hash && !/^#plate-/.test(location.hash)) return;
      try { history.replaceState(history.state, '', cur ? '#plate-' + (cur + 1) : location.pathname + location.search); } catch (e) {}
    };
    var paintView = function (v) {
      g.setAttribute('data-view', v);
      viewBtns.forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-g-view') === v)); });
      if (v === 'index') lis.forEach(function (li) { var im = li.querySelector('img'); if (im) { im.loading = 'eager'; im.sizes = '(max-width: 760px) 50vw, 24vw'; } });
      else lis.forEach(function (li) { var im = li.querySelector('img'); if (im) im.sizes = '(max-width: 760px) 100vw, 76vw'; });
    };
    var fromHash = function () {
      var m = /^#plate-(\d+)$/.exec(location.hash);
      if (m && lis[m[1] - 1]) show(m[1] - 1);
      paintView(location.hash === '#index' ? 'index' : 'single');
    };
    var setView = function (v) {
      if (g.getAttribute('data-view') === v) return;
      try { history.pushState(null, '', v === 'index' ? '#index' : (cur ? '#plate-' + (cur + 1) : location.pathname + location.search)); } catch (e) {}
      paintView(v);
    };
    // Leaving full screen keeps the photograph that was last looked at.
    g.syncFromViewer = function (i) {
      if (i === cur || g.getAttribute('data-view') !== 'single') return null;
      show(i);
      remember();
      return lis[cur].querySelector('.g-photo');
    };
    g.classList.add('is-live');
    g.querySelector('[data-g-bar]').hidden = false;
    show(0);
    fromHash();
    window.addEventListener('popstate', fromHash);
    viewBtns.forEach(function (b) { b.addEventListener('click', function () { setView(b.getAttribute('data-g-view')); }); });
    g.querySelectorAll('[data-g-step]').forEach(function (b) {
      b.addEventListener('click', function () { setView('single'); show(cur + +b.getAttribute('data-g-step')); remember(); });
    });
    // In the overview a photograph opens full screen directly (data-lb-open); films go back to the stage.
    g.addEventListener('click', function (e) {
      var li = g.getAttribute('data-view') === 'index' && e.target.closest('.g-item');
      if (!li || !li.querySelector('video')) return;
      show(+li.getAttribute('data-i'));
      setView('single');
    }, true);
    doc.addEventListener('keydown', function (e) {
      if (e.altKey || e.ctrlKey || e.metaKey || viewerOpen() || g.getAttribute('data-view') !== 'single') return;
      if (e.target.closest && e.target.closest('input, textarea, select, video')) return;
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      var r = g.getBoundingClientRect();
      if (r.bottom < 0 || r.top > window.innerHeight) return;
      e.preventDefault();
      show(cur + ((e.key === 'ArrowRight') !== rtl ? 1 : -1));
      remember();
    });
    var stage = g.querySelector('[data-g-stage]'), x = null, y = 0, swiped = false;
    stage.addEventListener('touchstart', function (e) { x = e.touches[0].clientX; y = e.touches[0].clientY; swiped = false; }, { passive: true });
    stage.addEventListener('touchend', function (e) {
      if (x === null || g.getAttribute('data-view') !== 'single') return;
      var dx = e.changedTouches[0].clientX - x;
      x = null;
      if (Math.abs(dx) > 45 && Math.abs(dx) > 1.5 * Math.abs(e.changedTouches[0].clientY - y)) { swiped = true; show(cur + ((dx < 0) !== rtl ? 1 : -1)); remember(); }
    }, { passive: true });
    stage.addEventListener('click', function (e) { if (swiped) { swiped = false; e.stopPropagation(); } }, true);
  });

  /* The other language opens on the same page and the same photograph. */
  doc.querySelectorAll('a[data-locale]').forEach(function (a) {
    a.addEventListener('click', function () { if (location.hash) a.hash = location.hash; });
  });
  doc.querySelectorAll('[data-open]').forEach(function (a) {
    a.addEventListener('click', function () { var t = doc.getElementById(a.getAttribute('data-open')); if (t) t.open = true; });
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

  var box, img, vid, cap, count, closeBtn, warm, index = 0, opened = 0, returnFocus = null, touchX = null, touchY = 0;
  var chevron = function (d) {
    return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true" class="rtl:rotate-180"><path d="' + d + '" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  };

  function build() {
    box = doc.createElement('div');
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.className = 'fixed inset-0 z-[100] flex flex-col opacity-0 transition-opacity duration-300';
    box.style.backgroundColor = 'rgb(248 248 247 / 0.98)';
    box.innerHTML =
      '<div class="flex items-center justify-between px-5 py-4 text-stone">' +
        '<span data-count aria-live="polite" class="font-sans text-caption tabular-nums tracking-[0.18em]"></span>' +
        '<button type="button" data-close class="flex min-h-11 items-center font-sans text-caption uppercase tracking-[0.18em] text-stone transition-colors hover:text-ink"></button>' +
      '</div>' +
      '<div data-stage class="relative flex min-h-0 flex-1 items-center justify-center px-4 pb-4 sm:px-16">' +
        (items.length > 1
          ? '<button type="button" data-prev class="absolute start-1 z-10 flex h-11 w-11 items-center justify-center text-stone transition-colors hover:text-ink sm:start-4">' + chevron('M15 18l-6-6 6-6') + '</button>' +
            '<button type="button" data-next class="absolute end-1 z-10 flex h-11 w-11 items-center justify-center text-stone transition-colors hover:text-ink sm:end-4">' + chevron('M9 6l6 6-6 6') + '</button>'
          : '') +
        '<figure class="flex max-h-full flex-col items-center"><img alt="" class="max-h-[76vh] w-auto max-w-full object-contain">' +
        '<video controls playsinline preload="metadata" class="max-h-[76vh] w-auto max-w-full" style="display:none"></video>' +
        '<figcaption class="caption mt-4 text-center text-stone"></figcaption></figure>' +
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
    box.addEventListener('touchstart', function (e) { touchX = e.touches[0].clientX; touchY = e.touches[0].clientY; }, { passive: true });
    box.addEventListener('touchend', function (e) {
      if (touchX === null) return;
      var dx = e.changedTouches[0].clientX - touchX;
      touchX = null;
      if (Math.abs(dx) > 50 && Math.abs(dx) > 1.5 * Math.abs(e.changedTouches[0].clientY - touchY)) go((rtl ? dx > 0 : dx < 0) ? 1 : -1);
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
    count.textContent = pad(index + 1) + (rtl ? ' از ' : ' / ') + pad(items.length);
    box.setAttribute('aria-label', it.alt);
    var p = box.querySelector('[data-prev]'), n = box.querySelector('[data-next]');
    if (p) p.setAttribute('aria-disabled', String(index === 0));
    if (n) n.setAttribute('aria-disabled', String(index === items.length - 1));
    var nx = items[index + 1];
    if (nx && nx.type !== 'video') warm.src = nx.src;
  }

  function go(step) { var i = index + step; if (i < 0 || i >= items.length) return; index = i; show(); }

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

  // The viewer is a history entry: the browser's Back button closes it, and the page keeps its place.
  var pushed = false;
  window.addEventListener('popstate', function () {
    if (pushed && box && box.style.display !== 'none') { pushed = false; close(true); }
  });

  function open(i) {
    if (!box) build();
    try { history.pushState({ viewer: true }, ''); pushed = true; } catch (e) { pushed = false; }
    returnFocus = doc.activeElement;
    index = opened = i;
    show();
    box.style.display = 'flex';
    doc.body.style.overflow = 'hidden';
    requestAnimationFrame(function () { box.style.opacity = '1'; });
    closeBtn.focus();
    doc.addEventListener('keydown', onKey);
  }

  function close(fromHistory) {
    if (!fromHistory && pushed) { history.back(); return; }
    vid.pause();
    box.style.opacity = '0';
    doc.removeEventListener('keydown', onKey);
    var gal = doc.querySelector('[data-gallery]');
    var seen = gal && gal.syncFromViewer && gal.syncFromViewer(index);
    if (seen) returnFocus = seen;
    // In a chaptered series the page follows the viewer to the photograph last looked at.
    var there = !gal && index !== opened && doc.querySelector('[data-lb-open="' + index + '"]');
    if (there) {
      returnFocus = there;
      try { history.replaceState(history.state, '', '#plate-' + (index + 1)); } catch (e) {}
    }
    setTimeout(function () {
      box.style.display = 'none';
      doc.body.style.overflow = '';
      if (there) there.scrollIntoView({ block: 'center' });
      if (returnFocus && returnFocus.focus) returnFocus.focus({ preventScroll: true });
    }, 260);
  }

  doc.querySelectorAll('[data-lb-open]').forEach(function (b) {
    b.addEventListener('click', function () { open(parseInt(b.getAttribute('data-lb-open'), 10) || 0); });
  });
})();
