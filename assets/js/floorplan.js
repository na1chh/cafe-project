/* =====================================================================
 * Kroki etkileşimleri. Çizim sunucuda (includes/floorplan_svg.php) üretilir.
 *  1) AtelierPlan : masa durumu, seçim, yakınlaştırma ve masanın yanında açılan
 *                   kutucuk (yönetim paneli kutucuk olmadan kullanır)
 *  2) AtelierLive : canlı durumu 10 saniyede bir yeniler
 *  3) masa_sec.php: oturulan masayı seçme
 *  4) kroki.php   : müsait masayı ayırtma
 * =================================================================== */

/* ===================== 1) ORTAK KROKİ DAVRANIŞI ===================== */
window.AtelierPlan = (function ($) {
  'use strict';

  var STATES = 'is-available is-reserved is-occupied';

  /**
   * onPick(id) : masaya tıklanınca / Enter'a basılınca
   * popHtml(id): verilirse masanın kutucuğunun içeriği; fareyle gelince de açılır
   */
  function init(onPick, popHtml) {
    var $frame = $('#planFrame');
    var svg = document.getElementById('plan');
    var scroll = $frame.find('.plan-scroll')[0];
    var zoom = 1;

    /* Dar ekranda plan geniş tutulup kaydırılır; "Sığdır" tamamını ekrana indirir. */
    function fit() {
      return window.matchMedia('(max-width: 820px)').matches ? Math.min(1, scroll.clientWidth / 920) : 1;
    }
    function setZoom(z) {
      var cx = (scroll.scrollLeft + scroll.clientWidth / 2) / scroll.scrollWidth;
      var cy = (scroll.scrollTop + scroll.clientHeight / 2) / scroll.scrollHeight;
      zoom = Math.min(2.5, Math.max(fit(), z));
      svg.style.setProperty('--zoom', zoom);
      scroll.scrollLeft = cx * scroll.scrollWidth - scroll.clientWidth / 2;
      scroll.scrollTop = cy * scroll.scrollHeight - scroll.clientHeight / 2;
      place();
    }
    $frame.find('.plan-zoom').on('click', 'button', function () {
      var d = Number($(this).data('z'));
      setZoom(d === 0 ? fit() : zoom + d * 0.35);
    });
    /* Plan ekrandan genişse (telefon) sol kenardan değil, ortadan açılır */
    scroll.scrollLeft = (scroll.scrollWidth - scroll.clientWidth) / 2;

    function node(id) { return $(svg).find('.tbl[data-id="' + id + '"]'); }

    /* ---- Kutucuk ------------------------------------------------------ */
    var $pop = popHtml ? $('<div class="plan-pop" role="dialog" hidden></div>').appendTo($frame) : null;
    var shownId = 0, pinned = false, lastHtml = '', openTimer = 0, closeTimer = 0;

    function paintPop() {
      var html = popHtml(shownId);
      if (!html) { closePop(); return; }
      if (html !== lastHtml) {
        lastHtml = html;
        $pop.html('<button type="button" class="plan-pop__close" aria-label="Kapat">×</button>' + html);
      }
      $pop.attr('aria-label', node(shownId).data('label'));
    }

    function openPop(id, pin) {
      if (!$pop) { return; }
      clearTimeout(closeTimer);
      clearTimeout(openTimer);
      shownId = id;
      pinned = pin || false;
      $pop.prop('hidden', false);
      paintPop();
      place();
      if (pinned) {
        /* Dokununca açılan kutucuk ekranın altında kalmasın */
        var low = $pop[0].getBoundingClientRect().bottom - window.innerHeight + 12;
        if (low > 0) { window.scrollBy(0, low); }
      }
    }

    function closePop() {
      clearTimeout(closeTimer);
      clearTimeout(openTimer);
      shownId = 0;
      pinned = false;
      lastHtml = '';
      if ($pop) { $pop.prop('hidden', true).empty(); }
    }

    /* Önce masanın üstü, sığmazsa altı, sağı, solu denenir; krokinin dışına hiç taşmaz. */
    function place() {
      if (!$pop || !shownId) { return; }
      var n = node(shownId).find('.tbl__rim')[0] || node(shownId)[0];
      var f = $frame[0].getBoundingClientRect(), v = scroll.getBoundingClientRect(), r = n.getBoundingClientRect();
      var t = { l: r.left - f.left, t: r.top - f.top, r: r.right - f.left, b: r.bottom - f.top };
      var cx = (t.l + t.r) / 2, cy = (t.t + t.b) / 2;
      var W = v.width, H = v.height, gap = 12, pad = 8;
      /* Masa kaydırılan alanın dışında kaldıysa kutucuk da görünmez */
      var out = cx < 0 || cx > W || cy < 0 || cy > H;
      $pop.toggleClass('is-out', out);
      if (out) { return; }

      $pop.css('max-height', H - pad * 2);
      var w = $pop.outerWidth(), h = $pop.outerHeight();
      /* Krokinin o an ekranda görünen dikey dilimi; üst menünün ve ekranın dışında açılmaz */
      var head = document.querySelector('.site-header').getBoundingClientRect();
      var top = Math.max(pad, head.bottom - f.top + pad), bottom = Math.min(H, window.innerHeight - f.top) - pad;
      var clamp = function (x, max) { return Math.max(pad, Math.min(x, max - pad)); };
      var find = function () {
        return t.t - gap - h >= top ? 'top'
          : t.b + gap + h <= bottom ? 'bottom'
            : t.r + gap + w <= W - pad ? 'right'
              : t.l - gap - w >= pad ? 'left' : '';
      };
      var side = bottom - top >= h ? find() : '';
      /* Ekranda görünen dilim yetmezse krokinin tamamı denenir */
      if (!side) { top = pad; bottom = H - pad; side = find() || 'over'; }
      var x = side === 'right' ? t.r + gap : side === 'left' ? t.l - gap - w : clamp(cx - w / 2, W - w);
      var y = side === 'top' ? t.t - gap - h : side === 'bottom' ? t.b + gap : Math.max(top, Math.min(cy - h / 2, bottom - h));
      $pop.attr('data-side', side).css({ left: x, top: y });
    }

    if ($pop) {
      /* Fareyle gelmek yeterli; kutucuğa geçerken kapanmaz. Tıklama kutucuğu sabitler. */
      $(svg).on('pointerover', '.tbl', function (ev) {
        if (ev.originalEvent.pointerType !== 'mouse' || pinned) { return; }
        var id = Number($(this).data('id'));
        clearTimeout(closeTimer);
        if (id === shownId) { return; }
        clearTimeout(openTimer);
        openTimer = setTimeout(function () { openPop(id, false); }, 90);
      }).on('pointerout', '.tbl', function (ev) {
        if (ev.originalEvent.pointerType !== 'mouse') { return; }
        clearTimeout(openTimer);
        leaveSoon();
      });
      $pop.on('pointerenter', function () { clearTimeout(closeTimer); })
        .on('pointerleave', leaveSoon)
        .on('click', '.plan-pop__close', closePop);
      $(document).on('click', function (ev) {
        /* Kutucuk tazelenirken DOM'dan çıkan öğe "dışarısı" sayılmasın */
        if (shownId && document.contains(ev.target) && !$(ev.target).closest('.tbl, .plan-pop, .plan-zoom, [data-pop-open]').length) { closePop(); }
      }).on('keydown', function (ev) {
        if (ev.key === 'Escape' && shownId) {
          var back = node(shownId)[0];
          closePop();
          if (back) { back.focus({ preventScroll: true }); }
        }
      });
      scroll.addEventListener('scroll', place, { passive: true });
      $(window).on('resize', place);
    }
    function leaveSoon() {
      clearTimeout(closeTimer);
      if (!pinned) { closeTimer = setTimeout(closePop, 260); }
    }

    function pick(id, byKey) {
      onPick(id);
      openPop(id, true);
      if ($pop && byKey) { $pop.find('a, button').not('.plan-pop__close').add($pop.find('.plan-pop__close')).last().trigger('focus'); }
    }
    $(svg).on('click', '.tbl', function () { pick(Number($(this).data('id')), false); })
      .on('keydown', '.tbl', function (ev) {
        if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); pick(Number($(this).data('id')), true); }
      });

    return {
      svg: svg,
      node: node,
      open: function (id) { openPop(id, true); },
      /* Canlı durum değişince açık kutucuğu kapatmadan tazeler */
      refreshPop: function () { if (shownId) { paintPop(); place(); } },
      /* state: available | reserved | occupied; label masanın üzerine, aria ekran okuyucuya yazılır */
      setState: function (id, state, label, aria) {
        var $n = node(id).removeClass(STATES).addClass('is-' + state);
        $n.find('.tbl__state').text(label);
        $n.attr('aria-label', $n.data('label') + '. ' + aria);
      },
      dim: function (id, on) { node(id).toggleClass('is-dimmed', on); },
      select: function (id) {
        $(svg).find('.tbl').removeClass('is-picked').removeAttr('aria-pressed');
        if (id) { node(id).addClass('is-picked').attr('aria-pressed', 'true'); }
      },
      /* Seçilen masa kaydırılan alanın dışındaysa ortaya getirir */
      reveal: function (id) {
        var n = node(id)[0];
        if (!n || scroll.scrollWidth <= scroll.clientWidth) { return; }
        var r = n.getBoundingClientRect(), s = scroll.getBoundingClientRect();
        scroll.scrollLeft += r.left + r.width / 2 - s.left - s.width / 2;
      },
      setLight: function (mode) { $(svg).removeClass('light-morning light-afternoon light-evening').addClass('light-' + mode); },
      /* Ekran koordinatını 1200x750 düzlemine çevirir */
      toPlan: function (x, y) {
        if (!svg.createSVGPoint) {
          /* 2D kroki görseli: yüzdelik zemin 1200x750 düzlemine çevrilir */
          var r = svg.getBoundingClientRect();
          return { x: (x - r.left) / r.width * 1200, y: (y - r.top) / r.height * 750 };
        }
        var pt = svg.createSVGPoint();
        pt.x = x;
        pt.y = y;
        return pt.matrixTransform(svg.getScreenCTM().inverse());
      }
    };
  }

  /* Masanın üzerindeki kısa yazı ve ekran okuyucu metni */
  function stateText(s) {
    return {
      available: ['MÜSAİT', 'Müsait.'],
      reserved: [s.minutes + ' DK', s.minutes + ' dakika içinde gelecek bir misafir için rezerve.'],
      occupied: ['DOLU', 'Müşteri oturuyor.']
    }[s.status];
  }

  /* Kutucuğun ortak gövdesi; action: duruma göre düğme ya da açıklama */
  function card(t, s, action) {
    var esc = window.ATELIER.esc;
    var state = !s ? 'Durum alınamadı' : s.mine && s.status === 'reserved' ? 'Sizin için ayrıldı, ' + s.minutes + ' dk kaldı'
      : { available: 'Müsait', reserved: 'Rezerve, ' + s.minutes + ' dk içinde gelecek', occupied: 'Şu an oturuyor' }[s.status];
    var tags = [t.zone, t.capacity + ' kişilik', t.outlet ? 'Priz var' : 'Priz yok'];
    if (t.quiet) { tags.push('Sessiz köşe'); }
    return '<header><b class="plan-pop__code">' + esc(t.code) + '</b><div><h2>' + esc(t.name) + '</h2>' +
      '<p class="plan-pop__state is-' + (s ? s.status : 'unknown') + '">' + esc(state) + '</p></div></header>' +
      '<ul class="tags">' + tags.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' +
      '<p class="plan-pop__about">' + esc(t.description) + '</p>' + action;
  }

  return { init: init, card: card, stateText: stateText };
})(jQuery);


/* ===================== 2) CANLI DURUM ================================= */
window.AtelierLive = function (plan, onData, onFail) {
  'use strict';
  var A = window.ATELIER, $ = jQuery, busy = false;

  function refresh() {
    if (busy) { return; }
    busy = true;
    A.api('GET', 'get_availability.php').done(function (res) {
      var byId = {};
      res.tables.forEach(function (s) {
        byId[s.id] = s;
        var text = window.AtelierPlan.stateText(s);
        plan.setState(s.id, s.status, text[0], text[1]);
      });
      plan.setLight(res.light);
      onData(res, byId);
      plan.refreshPop();
    }).fail(onFail || $.noop).always(function () { busy = false; });
  }
  refresh();
  setInterval(function () { if (!document.hidden) { refresh(); } }, 10000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { refresh(); } });
  return refresh;
};


/* ===================== 3) OTURDUĞUN MASAYI SEÇ ======================= */
jQuery(function ($) {
  'use strict';
  if (!$('#seatPage').length) { return; }

  var A = window.ATELIER, esc = A.esc, data = window.ATELIER_SEATS, info = {}, live = null, selected = 0, first = true;
  data.tables.forEach(function (t) { info[t.id] = t; });

  /* Masanın gideceği sayfa; başkasına ayrılmışsa boş döner */
  function target(id) {
    var s = live && live[id];
    if (s && s.status === 'reserved') { return s.mine ? 'checkin.php?table_id=' + id : ''; }
    return 'menu.php?mode=dine_in&table_id=' + id;
  }

  var plan = window.AtelierPlan.init(pick, function (id) {
    var t = info[id], s = live && live[id], url = target(id);
    if (!t) { return ''; }
    return window.AtelierPlan.card(t, s, !url
      ? '<p class="plan-pop__hint">Bu masa yolda olan bir misafirimize ayrıldı. Lütfen müsait bir masa seçin.</p>'
      : (s && s.status === 'occupied' ? '<p class="plan-pop__hint">Bu masada siz ya da arkadaşlarınız oturuyorsa devam edin.</p>' : '') +
        '<a class="btn" href="' + esc(url) + '">' + (s && s.mine ? 'Masaya Geldim, Oturdum' : 'Bu Masadan Sipariş Ver') + '</a>');
  });

  function pick(id) {
    if (!info[id]) { return; }
    selected = id;
    plan.select(id);
    paintBar();
  }

  function paintBar() {
    if (!selected) { return; }
    var t = info[selected], s = live && live[selected], url = target(selected);
    $('.code-btn').attr('aria-pressed', function () { return String(Number($(this).data('id')) === selected); });
    var extra = !s ? '' : s.status === 'reserved'
      ? (s.mine ? ' Sizin için ayrıldı; geldiyseniz oturduğunuzu bildirin.' : ' Bu masa yolda olan bir misafirimize ayrıldı.')
      : s.status === 'occupied' ? ' Masada açık bir oturum var; arkadaşlarınıza katıldıysanız devam edin.' : '';
    $('#seatText').html('<b>Masa ' + esc(t.code) + '</b> <span>' + esc(t.name) + ', ' + esc(t.zone) + '.' + esc(extra) + '</span>');
    $('#seatBar').addClass('is-ready');
    $('#seatGo').toggleClass('is-disabled', !url).attr({ href: url || '#', 'aria-disabled': url ? null : 'true', tabindex: url ? null : -1 });
  }

  $('.code-btn').on('click', function () {
    var id = Number($(this).data('id'));
    pick(id);
    plan.reveal(id);
    plan.open(id);
  });
  $('#seatGo').on('click', function (ev) { if ($(this).hasClass('is-disabled')) { ev.preventDefault(); } });

  window.AtelierLive(plan, function (res, byId) {
    live = byId;
    $('.code-btn').each(function () {
      var s = byId[$(this).data('id')];
      $(this).toggleClass('is-busy', !!s && s.status === 'occupied').toggleClass('is-held', !!s && s.status === 'reserved');
    });
    paintBar();
    if (first && data.selected && info[data.selected]) { pick(data.selected); plan.reveal(data.selected); }
    first = false;
  });
});


/* ===================== 4) MASA AYIRTMA KROKİSİ ======================== */
jQuery(function ($) {
  'use strict';
  if (!$('#bookPage').length) { return; }

  var A = window.ATELIER, esc = A.esc, data = window.ATELIER_BOOK, info = {}, live = null, all = null, first = true;
  data.tables.forEach(function (t) { info[t.id] = t; });

  var guests = function () { return Number($('#fGuests').val()); };
  var plan = window.AtelierPlan.init(function (id) { plan.select(id); }, function (id) {
    return info[id] ? window.AtelierPlan.card(info[id], live && live[id], action(info[id], live && live[id])) : '';
  });

  function hint(text) { return '<p class="plan-pop__hint">' + esc(text) + '</p>'; }

  function action(t, s) {
    if (!s) { return hint('Canlı durum alınamadı, birazdan yeniden denenecek.'); }
    if (s.status === 'reserved') {
      return s.mine ? '<a class="btn" href="checkin.php?table_id=' + t.id + '">Masaya Geldim, Oturdum</a>'
        : hint('Misafir gelmezse masa kendiliğinden yeşile döner.');
    }
    if (s.status === 'occupied') {
      return hint('Bu masada siz oturuyorsanız:') + '<a class="btn btn--ghost" href="menu.php?mode=dine_in&amp;table_id=' + t.id + '">Bu Masadan Sipariş Ver</a>';
    }
    if (all.blocked) { return hint('Son 2 saatteki gelmemeler nedeniyle ' + all.blocked + ' dakika sonra yeniden masa ayırtabilirsiniz.'); }
    if (all.mine) { return hint(all.mine.code + ' masası zaten adınıza ayrılmış. Başka masa için önce panelinizden onu iptal edin.'); }
    if (t.capacity < guests()) { return hint(guests() + ' kişi için daha geniş bir masa seçin.'); }
    return '<a class="btn" href="rezervasyon.php?table_id=' + t.id + '&amp;guests=' + guests() + '">Bu Masayı Ayırt</a>';
  }

  function paint() {
    if (!live) { return; }
    var need = $('.chip[data-filter][aria-pressed="true"]').map(function () { return $(this).data('filter'); }).get();
    var zone = $('.chip[data-zone][aria-pressed="true"]').data('zone') || '';
    var n = 0;
    data.tables.forEach(function (t) {
      var ok = t.capacity >= guests() && (!zone || t.zone === zone) && need.every(function (k) { return t[k]; });
      plan.dim(t.id, !ok);
      if (ok && live[t.id] && live[t.id].status === 'available') { n++; }
    });
    $('#mood').html(all.mine
      ? '<b>' + esc(all.mine.code) + ' adınıza ayrıldı,</b> ' + all.mine.minutes + ' dakikanız var. <a href="musteri_paneli.php">Yönet</a>'
      : n ? '<b>' + n + ' masa şu an müsait.</b> ' + esc(all.mood) + '.'
        : '<b>Bu seçimle müsait masa yok.</b> Yer açılınca krokide yeşil görünecek.');
    plan.refreshPop();
  }

  $('#fGuests').on('change', paint);
  $('#slotForm').on('submit', function (ev) { ev.preventDefault(); });
  $('.chip[data-filter]').on('click', function () {
    $(this).attr('aria-pressed', $(this).attr('aria-pressed') !== 'true');
    paint();
  });
  /* Bölge düğmeleri tek seçimlidir */
  $('.chip[data-zone]').on('click', function () {
    $('.chip[data-zone]').attr('aria-pressed', 'false');
    $(this).attr('aria-pressed', 'true');
    paint();
  });

  window.AtelierLive(plan, function (res, byId) {
    all = res;
    live = byId;
    paint();
    if (first && info[data.selected]) { plan.select(data.selected); plan.reveal(data.selected); plan.open(data.selected); }
    first = false;
  }, function () {
    $('#mood').text('Canlı durum alınamadı. Bağlantınızı kontrol edin; birazdan yeniden deneyeceğiz.');
  });
});
