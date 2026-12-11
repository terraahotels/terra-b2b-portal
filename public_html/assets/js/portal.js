/* Terraa Hotels B2B Partner Portal — Public JS (vanilla, < 6 KB) */
(function () {
  'use strict';

  // 1. Progressive enhancement for destination filter pills (works without JS via ?d=)
  var pillsWrap = document.querySelector('[data-dest-filters]');
  var grid = document.querySelector('[data-hotel-grid]');
  var countEl = document.querySelector('[data-hotel-count]');
  if (pillsWrap && grid) {
    var pills = Array.prototype.slice.call(pillsWrap.querySelectorAll('[data-dest-slug]'));
    var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-hotel-dest]'));
    var soonCards = Array.prototype.slice.call(grid.querySelectorAll('[data-coming-soon]'));

    var applyFilter = function (slug, updateUrl) {
      var shown = 0;
      cards.forEach(function (card) {
        var match = !slug || slug === 'all' || card.getAttribute('data-hotel-dest') === slug;
        card.hidden = !match;
        if (match) shown++;
      });
      soonCards.forEach(function (card) {
        var cardDest = card.getAttribute('data-coming-soon-dest') || '';
        card.hidden = Boolean(slug && slug !== 'all' && cardDest && cardDest !== slug);
      });
      pills.forEach(function (pill) {
        var active = (pill.getAttribute('data-dest-slug') || 'all') === (slug || 'all');
        pill.classList.toggle('is-active', active);
        pill.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      if (countEl) countEl.textContent = String(shown);
      if (updateUrl && window.history && window.history.replaceState) {
        var nextUrl = slug && slug !== 'all' ? ('/?d=' + encodeURIComponent(slug)) : '/';
        window.history.replaceState(null, '', nextUrl);
      }
    };

    pills.forEach(function (pill) {
      pill.addEventListener('click', function (e) {
        e.preventDefault();
        applyFilter(pill.getAttribute('data-dest-slug') || 'all', true);
      });
    });
  }

  // 2. Photo Gallery Lightbox (keyboard arrows, Escape, swipe, focus management)
  var lb = document.getElementById('photo-lightbox');
  var photoDataEl = document.getElementById('hotel-photos-json');
  if (lb && photoDataEl) {
    var photos = [];
    try { photos = JSON.parse(photoDataEl.textContent || '[]'); } catch (_) { photos = []; }
    if (!photos.length) return;

    var imgEl = lb.querySelector('[data-lb-img]');
    var captionEl = lb.querySelector('[data-lb-caption]');
    var thumbsWrap = lb.querySelector('[data-lb-thumbs]');
    var closeBtn = lb.querySelector('[data-lb-close]');
    var prevBtn = lb.querySelector('[data-lb-prev]');
    var nextBtn = lb.querySelector('[data-lb-next]');

    var index = 0;
    var triggerEl = null;
    var touchStartX = null;

    var thumbButtons = photos.map(function (p, i) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'lightbox__thumb';
      btn.setAttribute('aria-label', 'Photo ' + (i + 1));
      var im = document.createElement('img');
      im.src = p.thumb || p.src;
      im.alt = '';
      im.loading = 'lazy';
      btn.appendChild(im);
      btn.addEventListener('click', function () { show(i); });
      if (thumbsWrap) thumbsWrap.appendChild(btn);
      return btn;
    });

    var show = function (i) {
      index = (i + photos.length) % photos.length;
      var cur = photos[index];
      if (imgEl) {
        imgEl.src = cur.src;
        imgEl.alt = cur.alt || '';
      }
      if (captionEl) {
        captionEl.textContent = (index + 1) + ' / ' + photos.length + (cur.alt ? ' · ' + cur.alt : '');
      }
      thumbButtons.forEach(function (b, bi) {
        b.classList.toggle('is-active', bi === index);
      });
    };

    var open = function (i, sourceEl) {
      triggerEl = sourceEl || document.activeElement;
      show(i);
      lb.hidden = false;
      document.body.style.overflow = 'hidden';
      lb.focus();
    };

    var close = function () {
      lb.hidden = true;
      document.body.style.overflow = '';
      if (triggerEl && typeof triggerEl.focus === 'function') {
        triggerEl.focus();
      }
    };

    document.querySelectorAll('[data-lb-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = parseInt(btn.getAttribute('data-lb-open') || '0', 10) || 0;
        open(idx, btn);
      });
    });

    if (closeBtn) closeBtn.addEventListener('click', close);
    if (prevBtn) prevBtn.addEventListener('click', function () { show(index - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { show(index + 1); });

    lb.addEventListener('click', function (e) {
      if (e.target === lb) close();
    });

    lb.addEventListener('keydown', function (e) {
      if (lb.hidden) return;
      if (e.key === 'Escape') { e.preventDefault(); close(); }
      else if (e.key === 'ArrowLeft') { e.preventDefault(); show(index - 1); }
      else if (e.key === 'ArrowRight') { e.preventDefault(); show(index + 1); }
    });

    lb.addEventListener('touchstart', function (e) {
      if (e.changedTouches && e.changedTouches.length) {
        touchStartX = e.changedTouches[0].clientX;
      }
    }, { passive: true });

    lb.addEventListener('touchend', function (e) {
      if (touchStartX === null || !e.changedTouches || !e.changedTouches.length) return;
      var dx = e.changedTouches[0].clientX - touchStartX;
      touchStartX = null;
      if (Math.abs(dx) > 40) {
        show(dx > 0 ? index - 1 : index + 1);
      }
    }, { passive: true });
  }
})();
