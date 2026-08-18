(function () {
  if (typeof elementorFrontend !== 'undefined' && elementorFrontend.isEditMode && elementorFrontend.isEditMode()) {
    // Elementor szerkesztő preview: ne futtassunk sticky/scroll observer logikát.
  }

  // sticky topbar
  var tb = document.getElementById('topbar');
  if (tb) {
    var onScroll = function () {
      tb.classList.toggle('solid', window.scrollY > 40);
    };
    window.addEventListener('scroll', onScroll);
    onScroll();
  }

  // reveal on scroll
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (e.isIntersecting) {
          e.target.classList.add('in');
          io.unobserve(e.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('.nfb-landing .reveal').forEach(function (el) {
      io.observe(el);
    });
  }
  document.querySelectorAll('.nfb-landing .hero .reveal').forEach(function (el) {
    el.classList.add('in');
  });

  // FAQ accordion
  document.querySelectorAll('.nfb-landing .faq-item').forEach(function (item) {
    var q = item.querySelector('.faq-q');
    if (!q) return;
    q.addEventListener('click', function () {
      var open = item.classList.contains('open');
      document.querySelectorAll('.nfb-landing .faq-item').forEach(function (i) {
        i.classList.remove('open');
        var a = i.querySelector('.faq-a');
        if (a) a.style.maxHeight = null;
      });
      if (!open) {
        item.classList.add('open');
        var ans = item.querySelector('.faq-a');
        if (ans) ans.style.maxHeight = ans.scrollHeight + 'px';
      }
    });
  });

  // TOC chapter accordion
  document.querySelectorAll('.nfb-landing .toc-list .it.toc-has').forEach(function (item) {
    var q = item.querySelector('button.toc-q');
    var a = item.querySelector('.toc-a');
    if (!q || !a) return;
    q.addEventListener('click', function () {
      var open = item.classList.contains('open');
      document.querySelectorAll('.nfb-landing .toc-list .it.open').forEach(function (i) {
        i.classList.remove('open');
        var btn = i.querySelector('button.toc-q');
        var ans = i.querySelector('.toc-a');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (ans) ans.style.maxHeight = null;
      });
      if (!open) {
        item.classList.add('open');
        q.setAttribute('aria-expanded', 'true');
        a.style.maxHeight = a.scrollHeight + 'px';
      }
    });
  });

  // Testimonial expand — egyforma magasság soronként, kinyitáskor csak az adott kártya nő
  function equalizeQuoteRows() {
    var grids = document.querySelectorAll('.nfb-landing .testi-grid');
    grids.forEach(function (grid) {
      var cards = Array.from(grid.querySelectorAll('.quote-acc'));
      // reset
      cards.forEach(function (c) { c.style.minHeight = ''; });
      // számítsuk ki az oszlopszámot a grid aktuális szélessége alapján
      if (cards.length === 0) return;
      var colCount = Math.round(grid.offsetWidth / cards[0].offsetWidth) || 1;
      for (var i = 0; i < cards.length; i += colCount) {
        var row = cards.slice(i, i + colCount);
        var maxH = Math.max.apply(null, row.map(function (c) { return c.offsetHeight; }));
        row.forEach(function (c) { c.style.minHeight = maxH + 'px'; });
      }
    });
  }

  document.querySelectorAll('.nfb-landing .quote-acc').forEach(function (card) {
    var btn = card.querySelector('.quote-more');
    var full = card.querySelector('.quote-full');
    if (!btn || !full) return;
    btn.addEventListener('click', function () {
      var open = card.classList.contains('open');
      if (open) {
        full.style.maxHeight = null;
        card.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
        btn.textContent = 'Teljes ajánlás +';
        card.style.minHeight = '';
        setTimeout(equalizeQuoteRows, 350);
      } else {
        card.style.minHeight = '';
        card.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
        btn.textContent = 'Kevesebb –';
        full.style.maxHeight = full.scrollHeight + 'px';
      }
    });
  });

  // első futtatás + resize
  if (document.readyState === 'complete') {
    equalizeQuoteRows();
  } else {
    window.addEventListener('load', equalizeQuoteRows);
  }
  window.addEventListener('resize', equalizeQuoteRows);
})();

/* ===== Rendelési modul: kalkulátor + „Megrendelem" pénztár-URL ===== */
(function () {
  function fmt(n) {
    return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  var CFG = typeof NFB !== 'undefined' ? NFB : null;
  function orderUrl(pid, qty) {
    if (!CFG || !CFG.orderBase || !CFG.nonce || !pid || pid === '0') return '#';
    var sep = CFG.orderBase.indexOf('?') > -1 ? '&' : '?';
    return CFG.orderBase + sep + 'nfb_order=1&pid=' + encodeURIComponent(pid) +
      '&qty=' + encodeURIComponent(qty) +
      '&_wpnonce=' + encodeURIComponent(CFG.nonce);
  }
  document.querySelectorAll('.nfb-landing .order-card').forEach(function (card) {
    var price = parseFloat(card.getAttribute('data-price')) || 0;
    var pid = card.getAttribute('data-pid') || '0';
    var input = card.querySelector('.step-input');
    if (!input) return;
    var minus = card.querySelector('.step-minus');
    var plus = card.querySelector('.step-plus');
    var sumQty = card.querySelector('.sum-qty');
    var sumTotal = card.querySelector('.sum-total');
    var btn = card.querySelector('.order-btn');
    function q() {
      var v = parseInt(input.value, 10);
      if (isNaN(v) || v < 1) v = 1;
      return v;
    }
    function recalc() {
      var n = q();
      input.value = n;
      var total = n * price;
      if (sumQty) sumQty.textContent = n + ' db';
      if (sumTotal) sumTotal.textContent = fmt(total) + ' Ft';
      if (btn) {
        btn.setAttribute('data-qty', n);
        btn.setAttribute('href', orderUrl(pid, n));
      }
    }
    if (minus) {
      minus.addEventListener('click', function () {
        input.value = Math.max(1, q() - 1);
        recalc();
      });
    }
    if (plus) {
      plus.addEventListener('click', function () {
        input.value = q() + 1;
        recalc();
      });
    }
    input.addEventListener('input', recalc);
    input.addEventListener('change', recalc);
    recalc();
  });
})();

/* ===== Kapcsolati űrlap ===== */
(function () {
  var form = document.getElementById('nfb-contact-form');
  if (!form || typeof NFB === 'undefined' || !NFB.ajaxUrl) return;
  var status = document.getElementById('nfb-cf-status');
  var btn = form.querySelector('.nfb-cf-submit');

  function setStatus(ok, msg) {
    if (!status) return;
    status.hidden = false;
    status.className = 'nfb-cf-status ' + (ok ? 'is-ok' : 'is-err');
    status.textContent = msg;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (btn) btn.disabled = true;
    var fd = new FormData(form);
    fd.append('action', 'nfb_contact');
    fd.append('nonce', NFB.contactNonce || '');

    fetch(NFB.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var msg = (data && data.data && data.data.message)
          ? data.data.message
          : (data && data.success
            ? 'Köszönjük! Üzenetét megkaptuk.'
            : 'Az üzenet küldése nem sikerült.');
        setStatus(!!(data && data.success), msg);
        if (data && data.success) form.reset();
      })
      .catch(function () {
        setStatus(false, 'Hálózati hiba történt. Kérjük, próbálja újra, vagy írjon az info@nemesfembiblia.hu címre.');
      })
      .finally(function () {
        if (btn) btn.disabled = false;
      });
  });
})();
