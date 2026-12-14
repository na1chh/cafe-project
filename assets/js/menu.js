/* =====================================================================
 * Menü: tavsiye sihirbazı, kategori filtresi, sipariş tepsisi
 * ve masa ayırtma sayfasındaki ön sipariş listesi
 * =================================================================== */
jQuery(function ($) {
  'use strict';

  var A = window.ATELIER, esc = A.esc, M = window.ATELIER_MENU;
  if (!M) { return; }

  var byId = {};
  M.items.forEach(function (m) { byId[m.id] = m; });

  /* Tepsi: tükenen ya da silinen ürünler sessizce çıkarılır */
  var tray = A.tray.get();
  Object.keys(tray).forEach(function (id) { if (!byId[id]) { delete tray[id]; } });
  A.tray.set(tray);

  function change(id, delta) {
    var n = Math.min(M.maxQty, Math.max(0, (tray[id] || 0) + delta));
    if (n) { tray[id] = n; } else { delete tray[id]; }
    A.tray.set(tray);
    $(document).trigger('tray:change');
    return n;
  }
  function count() { return Object.keys(tray).reduce(function (a, id) { return a + tray[id]; }, 0); }
  function total() { return Object.keys(tray).reduce(function (a, id) { return a + byId[id].price * tray[id]; }, 0); }
  function stepper(m) {
    return '<div class="stepper" data-id="' + m.id + '"><button type="button" data-step="-1" aria-label="' + esc(m.name) + ' azalt">−</button><output>' + (tray[m.id] || 0) +
      '</output><button type="button" data-step="1" aria-label="' + esc(m.name) + ' artır">+</button></div>';
  }

  /* ===================== MENÜ SAYFASI ================================== */
  if ($('#menuPage').length) {
    var drawer = window.matchMedia('(max-width: 1080px)');

    var paintTray = function () {
      var ids = Object.keys(tray), sum = total(), gift = null;
      if ($('#freeCoffee').prop('checked')) {
        ids.forEach(function (id) { if (byId[id].coffee && (!gift || byId[id].price > gift.price)) { gift = byId[id]; } });
      }
      $('#trayLines').html(ids.map(function (id) {
        var m = byId[id];
        return '<li><div><b>' + esc(m.name) + '</b><small>' + A.money(m.price * tray[id]) + '</small></div>' + stepper(m) + '</li>';
      }).join('') + (gift ? '<li class="is-gift"><b>Hediye: ' + esc(gift.name) + '</b><span>−' + A.money(gift.price) + '</span></li>' : '') ||
        '<li class="empty">Tepsiniz boş. Canınızın çektiğini menüden ekleyin.</li>');
      sum -= gift ? gift.price : 0;
      $('#trayRest').prop('hidden', !ids.length);
      $('#trayTotal, #trayBarTotal').text(A.money(sum));
      $('#trayBarCount').text(count() + ' ürün');
      $('#trayBar').prop('hidden', !ids.length);
      $('[data-add]').each(function () {
        var n = tray[$(this).data('add')] || 0;
        $(this).text(n ? 'Tepside ' + n + ', bir daha ekle' : 'Tepsiye ekle').toggleClass('is-in', n > 0);
      });
      if (!ids.length) { closeTray(); }
    };
    var openTray = function () { $('#tray').addClass('is-open'); $('body').addClass('has-drawer'); };
    var closeTray = function () { $('#tray').removeClass('is-open'); $('body').removeClass('has-drawer'); };
    var trayError = function (msg) { $('#trayError').text(msg).prop('hidden', !msg); };

    $(document).on('tray:change', paintTray)
      .on('click', '[data-add]', function () {
        var id = $(this).data('add');
        change(id, 1);
        if (drawer.matches) { A.toast(byId[id].name + ' tepside.'); }
      })
      .on('keydown', function (ev) { if (ev.key === 'Escape') { closeTray(); } });
    $('#trayLines').on('click', '[data-step]', function () {
      change($(this).closest('.stepper').data('id'), Number($(this).data('step')));
    });
    $('#freeCoffee').on('change', paintTray);
    $('#trayBar').on('click', openTray);
    $('.tray__close').on('click', closeTray);

    /* Not ve ad, sayfa değişse de kaybolmasın */
    $('#orderNote, #guestName').each(function () {
      var key = 'atelier.' + this.id;
      try { this.value = sessionStorage.getItem(key) || ''; } catch (err) { /* özel mod */ }
      $(this).on('input', function () { try { sessionStorage.setItem(key, this.value); } catch (err) { /* özel mod */ } });
    });

    $('#trayForm').on('submit', function (ev) {
      ev.preventDefault();
      if (!M.table) { return; }
      trayError('');
      if ($('#guestName').length && $.trim($('#guestName').val()).length < 2) {
        trayError('Siparişi masanıza getirebilmemiz için adınızı yazın.');
        $('#guestName').trigger('focus');
        return;
      }
      var $btn = $('#trayGo').prop('disabled', true).text('Baristaya iletiliyor…');
      A.api('POST', 'create_table_order.php', {
        table_id: M.table,
        customer_name: $('#guestName').val() || '',
        order_note: $('#orderNote').val(),
        items: JSON.stringify(tray),
        use_free_coffee: $('#freeCoffee').prop('checked') ? 1 : 0
      }).done(function (res) {
        A.tray.clear();
        try { sessionStorage.removeItem('atelier.orderNote'); } catch (err) { /* özel mod */ }
        A.flash(res.message);
        window.location.href = A.base + res.redirect;
      }).fail(function (err) {
        trayError(err.message);
        $btn.prop('disabled', false).text('Siparişi Baristaya İlet');
      });
    });

    /* Filtre */
    $('.menu-filter').on('click', '.chip', function () {
      var cat = $(this).data('cat');
      $('.menu-filter .chip').attr('aria-pressed', 'false');
      $(this).attr('aria-pressed', 'true');
      $('.menu-card').each(function () { this.hidden = cat === 'pick' && String($(this).data('pick')) !== '1'; });
      $('.menu-section').each(function () {
        this.hidden = cat !== 'all' && cat !== 'pick' && $(this).data('cat') !== cat || !$(this).find('.menu-card:not([hidden])').length;
      });
    });

    /* ---- Tavsiye sihirbazı ---- */
    var steps = ['temp', 'roast', 'flavor'], at = 0, answers = {};
    var WHY = {
      fruity: 'meyvemsi ve çiçeksi kokusu', cocoa: 'kakao ve kuruyemiş notaları', spice: 'karamel ve baharat sıcaklığı',
      soft: 'yumuşak içimi', balanced: 'dengeli gövdesi', strong: 'güçlü gövdesi'
    };

    var showStep = function () {
      $('#sihirbaz fieldset').each(function () { this.hidden = $(this).data('step') !== steps[Math.min(at, 2)]; });
      $('.wizard__progress i').each(function (i) { $(this).toggleClass('is-done', i <= at); });
      $('.wizard__back').prop('hidden', at === 0);
      $('#sihirbaz fieldset button').each(function () {
        $(this).attr('aria-pressed', String(answers[$(this).closest('fieldset').data('step')] === $(this).data('val')));
      });
    };

    /* Sıcaklık belirleyicidir; kavrum ve tat puanlanır, eşitlikte barista tavsiyesi öne geçer */
    var recommend = function () {
      var order = { soft: 0, balanced: 1, strong: 2 };
      return M.items.filter(function (m) { return m.coffee && m.temp === answers.temp; }).map(function (m) {
        var score = m.flavors.indexOf(answers.flavor) >= 0 ? 4 : 0;
        score += m.roast in order ? 4 - 2 * Math.abs(order[m.roast] - order[answers.roast]) : 0;
        return { m: m, score: score + m.pick * 0.5 };
      }).sort(function (a, b) { return b.score - a.score; });
    };

    var paintResult = function () {
      var list = recommend();
      if (!list.length) {
        $('#wizResult').html('<p class="wizard__wait">Bu seçime uyan kahvemiz bugün tükendi. Önceki soruya dönüp bir daha deneyin.</p>');
        return;
      }
      var best = list[0].m, alt = list[1] && list[1].m, why = [];
      if (best.flavors.indexOf(answers.flavor) >= 0) { why.push(WHY[answers.flavor]); }
      if (best.roast === answers.roast) { why.push(WHY[answers.roast]); }
      var art = $('.menu-card[data-id="' + best.id + '"] .menu-art').prop('outerHTML') || '';
      /* Kopyalanan çizimin clipPath kimliği menüdekiyle çakışmasın */
      art = art.replace(/gl(\d+)/g, 'wz$1');
      $('#wizResult').html('<div class="wizard__card">' + art + '<div><h3>' + esc(best.name) + '</h3><p class="wizard__notes">' + esc(best.notes) + '</p>' +
        '<p>' + (why.length ? 'Seçimine ' + why.join(' ve ') + ' ile uyuyor. ' : 'Aradığına en yakın fincanımız. ') + esc(best.pairing) + '</p>' +
        '<div class="wizard__cta"><button type="button" class="btn btn--amber btn--small" data-add="' + best.id + '">Tepsiye ekle</button><a href="#urun-' + best.id + '">Hikâyesini oku</a></div>' +
        (alt ? '<p class="wizard__alt">İkinci önerimiz: <a href="#urun-' + alt.id + '">' + esc(alt.name) + '</a></p>' : '') + '</div></div>');
      paintTray();
    };

    $('#sihirbaz').on('click', 'fieldset button', function () {
      answers[$(this).closest('fieldset').data('step')] = $(this).data('val');
      at = Math.min(2, at + 1);
      var done = steps.every(function (s) { return answers[s]; });
      showStep();
      if (done) { paintResult(); }
    }).on('click', '.wizard__back', function () { at = Math.max(0, at - 1); showStep(); });

    /* Bağlantıyla gelinen ürün filtreyle gizlenmiş olmasın */
    $(document).on('click', 'a[href^="#urun-"]', function () { $('.menu-filter .chip').first().trigger('click'); });

    showStep();
    paintTray();
  }

  /* ===================== MASA AYIRTMA VE ÖN SİPARİŞ ===================== */
  if ($('#resForm').length) {
    var paintPre = function () {
      $('.pre-list li').each(function () {
        var n = tray[$(this).data('id')] || 0;
        $(this).toggleClass('is-in', n > 0).find('output').text(n);
      });
      var ids = Object.keys(tray);
      $('#preLines').html(ids.map(function (id) {
        return '<li><span>' + tray[id] + ' × ' + esc(byId[id].name) + '</span><span>' + A.money(byId[id].price * tray[id]) + '</span></li>';
      }).join('') || '<li class="empty">Ön sipariş eklemediniz. Masada da söyleyebilirsiniz.</li>');
      $('#preTotal').text(A.money(total()));
    };
    $('.pre-list').on('click', '[data-step]', function () { change($(this).closest('li').data('id'), Number($(this).data('step'))); });
    $(document).on('tray:change', paintPre);

    var minutes = function () { return $('[name=minutes]:checked').val(); };
    var goText = function () { $('#resGo').text('Masayı ' + minutes() + ' Dakika Ayırt'); };
    $('[name=minutes]').on('change', goText);

    $('#resForm').on('submit', function (ev) {
      ev.preventDefault();
      $('#resError').prop('hidden', true);
      var $btn = $('#resGo').prop('disabled', true).text('Masanız ayrılıyor…');
      A.api('POST', 'create_reservation.php', $.extend({}, window.ATELIER_RES, { minutes: minutes(), guests: $('#resGuests').val(), note: $('#resNote').val(), items: JSON.stringify(tray) }))
        .done(function (res) {
          A.tray.clear();
          A.flash(res.message);
          window.location.href = A.base + 'musteri_paneli.php';
        })
        .fail(function (err) {
          $('#resError').text(err.message).prop('hidden', false);
          $btn.prop('disabled', false);
          goText();
        });
    });
    goText();
    paintPre();
  }
});
