/* =====================================================================
 * Menü: tavsiye sihirbazı, kategori filtresi, sipariş tepsisi
 * ve masa ayırtma sayfasındaki ön sipariş listesi
 * =================================================================== */
jQuery(function ($) {
  'use strict';

  var A = window.ATELIER, esc = A.esc, M = window.ATELIER_MENU;
  if (!M) { return; }

  /* Ürün videoları: yalnızca ekrandayken ve animasyon açıkken oynar; animasyon kapalıyken durağan ilk kare durur */
  var calm = window.matchMedia('(prefers-reduced-motion: reduce)');
  var playGif = function (video) {
    var still = calm.matches || document.body.classList.contains('motion-off') || $(video).closest('.is-out').length > 0;
    if (still) {
      if (video.getAttribute('src')) { video.removeAttribute('src'); video.load(); } // yeniden durağan kare (poster)
    } else if (video.dataset.seen === '1') {
      if (!video.getAttribute('src')) { video.setAttribute('src', video.dataset.video); }
      video.muted = true;
      var started = video.play();
      if (started) { started.catch(function () {}); }
    } else if (video.getAttribute('src')) {
      video.pause();
    }
  };
  var seer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { en.target.dataset.seen = en.isIntersecting ? '1' : ''; playGif(en.target); });
  }, { rootMargin: '80px' }) : null;
  var watchGif = function (img) { if (seer) { seer.observe(img); } };
  var playAll = function () { $('video[data-video]').each(function () { playGif(this); }); };
  $('video[data-video]').each(function () { watchGif(this); });
  new MutationObserver(playAll).observe(document.body, { attributes: true, attributeFilter: ['class'] });
  if (calm.addEventListener) { calm.addEventListener('change', playAll); }

  var byId = {};
  M.items.forEach(function (m) { byId[m.id] = m; });

  /* Tepsi: tükenen ya da silinen ürünler sessizce çıkarılır */
  /* Tepsi anahtarı "urunId" ya da çeşitli üründe "urunId:çeşit" */
  function itemOf(key) { return byId[String(key).split(':')[0]]; }
  function variantOf(key) { var i = String(key).indexOf(':'); return i < 0 ? '' : String(key).slice(i + 1); }
  function labelOf(key) { var v = variantOf(key); return itemOf(key).name + (v ? ' · ' + v : ''); }
  function qtyOf(id) { return Object.keys(tray).reduce(function (a, k) { return a + (itemOf(k).id === id ? tray[k] : 0); }, 0); }
  /* Seçili çeşide göre ürünün tepsi anahtarı */
  function keyFor(id) {
    var m = byId[id];
    if (!m.options.length) { return String(id); }
    return id + ':' + ($('[data-variant="' + id + '"]:checked').val() || m.options[0]);
  }

  var tray = A.tray.get();
  Object.keys(tray).forEach(function (key) {
    var m = itemOf(key), v = variantOf(key);
    if (!m || (m.options.length ? m.options.indexOf(v) < 0 : v)) { delete tray[key]; }
  });
  A.tray.set(tray);

  function change(id, delta) {
    if (delta > 0 && qtyOf(itemOf(id).id) >= M.maxQty) { return tray[id] || 0; }
    var n = Math.max(0, (tray[id] || 0) + delta);
    if (n) { tray[id] = n; } else { delete tray[id]; }
    A.tray.set(tray);
    $(document).trigger('tray:change');
    return n;
  }
  function count() { return Object.keys(tray).reduce(function (a, id) { return a + tray[id]; }, 0); }
  function total() { return Object.keys(tray).reduce(function (a, id) { return a + itemOf(id).price * tray[id]; }, 0); }
  function stepper(key) {
    var name = esc(labelOf(key));
    return '<div class="stepper" data-id="' + esc(key) + '"><button type="button" data-step="-1" aria-label="' + name + ' azalt">−</button><output>' + (tray[key] || 0) +
      '</output><button type="button" data-step="1" aria-label="' + name + ' artır">+</button></div>';
  }

  /* Sayfa çevirir gibi süzülme (STORYBOOK: PAGE-GLIDE; .motion-off altında CSS durdurur) */
  function glide($el) {
    $el.removeClass('page-glide');
    $el.each(function () { void this.offsetWidth; });
    $el.addClass('page-glide');
  }

  /* Filtre */
  $('.menu-filter').on('click', '.chip', function () {
    var cat = $(this).data('cat');
    $('.menu-filter .chip').attr('aria-pressed', 'false');
    $(this).attr('aria-pressed', 'true');
    $('.menu-card').each(function () { this.hidden = cat === 'pick' && String($(this).data('pick')) !== '1'; });
    $('.menu-section').each(function () {
      this.hidden = cat !== 'all' && cat !== 'pick' && $(this).data('cat') !== cat || !$(this).find('.menu-card:not([hidden])').length;
    });
    glide($('.menu-section:not([hidden])'));
  });

  /* Bağlantıyla gelinen ürün filtreyle gizlenmiş olmasın */
  $(document).on('click', 'a[href^="#urun-"]', function () { $('.menu-filter .chip').first().trigger('click'); });

  /* ===================== MENÜ SAYFASI ================================== */
  if ($('#menuPage').length) {
    var drawer = window.matchMedia('(max-width: 1080px)');

    var paintTray = function () {
      var ids = Object.keys(tray), sum = total(), gift = null;
      if ($('#freeCoffee').prop('checked')) {
        ids.forEach(function (id) { if (itemOf(id).drink && (!gift || itemOf(id).price > gift.price)) { gift = itemOf(id); } });
      }
      $('#trayLines').html(ids.map(function (id) {
        return '<li><div><b>' + esc(labelOf(id)) + '</b><small>' + A.money(itemOf(id).price * tray[id]) + '</small></div>' + stepper(id) + '</li>';
      }).join('') + (gift ? '<li class="is-gift"><b>Hediye: ' + esc(gift.name) + '</b><span>−' + A.money(gift.price) + '</span></li>' : '') ||
        '<li class="empty">' + 'Henüz bir ürün eklemediniz.' + '</li>');
      sum -= gift ? gift.price : 0;
      $('#trayRest').prop('hidden', !ids.length);
      $('#trayTotal, #trayBarTotal').text(A.money(sum));
      $('#trayBarCount').text(count() + ' ürün');
      $('#trayBar').prop('hidden', !ids.length);
      $('[data-add]').each(function () {
        var n = qtyOf(Number($(this).data('add')));
        $(this).text(n ? '+ Ekle (' + n + ')' : '+ Ekle').toggleClass('is-in', n > 0);
      });
      if (!ids.length) { closeTray(); }
    };
    var openTray = function () { $('#tray').addClass('is-open'); $('body').addClass('has-drawer'); };
    var closeTray = function () { $('#tray').removeClass('is-open'); $('body').removeClass('has-drawer'); };
    var trayError = function (msg) { $('#trayError').text(msg).prop('hidden', !msg); };

    $(document).on('tray:change', paintTray)
      .on('click', '[data-add]', function () {
        var key = keyFor($(this).data('add'));
        change(key, 1);
        if (drawer.matches) { A.toast(labelOf(key) + ' siparişinize eklendi.'); }
      })
      .on('keydown', function (ev) { if (ev.key === 'Escape') { closeTray(); } });
    $('#trayLines').on('click', '[data-step]', function () {
      change($(this).closest('.stepper').attr('data-id'), Number($(this).data('step')));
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
      var $btn = $('#trayGo').prop('disabled', true).text("Fare'ye iletiliyor…");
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
        $btn.prop('disabled', false).text("Siparişi Fare'ye İlet");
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
      /* Soru aşaması: sağda o sorunun animasyonu */
      $('.wizard__art').each(function (i) { $(this).toggleClass('is-on', i === Math.min(at, 2)); });
      $('#wizStage').prop('hidden', false);
      $('#wizResult').prop('hidden', true);
      $('#sihirbaz fieldset button').each(function () {
        $(this).attr('aria-pressed', String(answers[$(this).closest('fieldset').data('step')] === $(this).data('val')));
      });
    };

    /* Sıcaklık belirleyicidir; kavrum ve tat puanlanır, eşitlikte Fare'nin tavsiyesi öne geçer */
    var recommend = function () {
      var order = { soft: 0, balanced: 1, strong: 2 };
      return M.items.filter(function (m) { return m.drink && m.roast !== 'none' && m.temp === answers.temp; }).map(function (m) {
        var score = m.flavors.indexOf(answers.flavor) >= 0 ? 4 : 0;
        score += m.roast in order ? 4 - 2 * Math.abs(order[m.roast] - order[answers.roast]) : 0;
        return { m: m, score: score + m.pick * 0.5 };
      }).sort(function (a, b) { return b.score - a.score; });
    };

    var paintResult = function () {
      var list = recommend();
      $('#wizStage').prop('hidden', true);
      $('#wizResult').prop('hidden', false);
      if (!list.length) {
        $('#wizResult').html('<p class="wizard__wait">Bu seçime uyan kahvemiz bugün tükendi. Önceki soruya dönüp bir daha deneyin.</p>');
        return;
      }
      var best = list[0].m, alt = list[1] && list[1].m, why = [];
      if (best.flavors.indexOf(answers.flavor) >= 0) { why.push(WHY[answers.flavor]); }
      if (best.roast === answers.roast) { why.push(WHY[answers.roast]); }
      var $gif = $('.menu-card[data-id="' + best.id + '"] video[data-video]');
      var art = $gif.length ? '<span class="mini__frame wizard__frame"><video class="gif" poster="' + esc($gif.data('still')) + '" data-still="' + esc($gif.data('still')) + '" data-video="' + esc($gif.data('video')) + '" muted loop playsinline preload="none"></video></span>' : '';
      $('#wizResult').html('<div class="wizard__card">' + art + '<div><h3>' + esc(best.name) + '</h3><p class="wizard__notes">' + esc(best.notes) + '</p>' +
        '<p>' + (why.length ? 'Seçimine ' + why.join(' ve ') + ' ile uyuyor. ' : 'Aradığına en yakın fincanımız. ') + esc(best.pairing) + '</p>' +
        '<div class="wizard__cta"><button type="button" class="btn btn--amber btn--small" data-add="' + best.id + '">+ Ekle</button><a href="#urun-' + best.id + '">Hikâyesini oku</a></div>' +
        (alt ? '<p class="wizard__alt">İkinci önerimiz: <a href="#urun-' + alt.id + '">' + esc(alt.name) + '</a></p>' : '') + '</div></div>');
      $('#wizResult video[data-video]').each(function () { watchGif(this); });
      paintTray();
    };

    $('#sihirbaz').on('click', 'fieldset button', function () {
      answers[$(this).closest('fieldset').data('step')] = $(this).data('val');
      at = Math.min(2, at + 1);
      var done = steps.every(function (s) { return answers[s]; });
      showStep();
      if (done && $(this).closest('fieldset').data('step') === steps[2]) { paintResult(); glide($('#wizResult')); }
      glide($('#sihirbaz fieldset:not([hidden])'));
    }).on('click', '.wizard__back', function () { at = Math.max(0, at - 1); showStep(); glide($('#sihirbaz fieldset:not([hidden])')); });

    showStep();
    paintTray();
  }

  /* ===================== MASA AYIRTMA VE ÖN SİPARİŞ ===================== */
  if ($('#resForm').length) {
    var paintPre = function () {
      $('.confirm__menu .menu-card').each(function () {
        var id = $(this).data('id');
        $(this).toggleClass('is-in', qtyOf(id) > 0).find('output').text(tray[keyFor(id)] || 0);
      });
      var ids = Object.keys(tray);
      $('#preLines').html(ids.map(function (id) {
        return '<li><span>' + tray[id] + ' × ' + esc(labelOf(id)) + '</span><span>' + A.money(itemOf(id).price * tray[id]) + '</span></li>';
      }).join('') || '<li class="empty">Ön sipariş eklemediniz. Masada da söyleyebilirsiniz.</li>');
      $('#preTotal').text(A.money(total()));
    };
    $('.confirm__menu').on('click', '[data-step]', function () { change(keyFor($(this).closest('.menu-card').data('id')), Number($(this).data('step'))); })
      .on('change', '[data-variant]', paintPre);
    $(document).on('tray:change', paintPre);

    var minutes = function () { return $('[name=minutes]:checked').val(); };
    var goText = function () { $('.res-go').text('Masayı ' + minutes() + ' Dakika Ayırt'); };
    $('[name=minutes]').on('change', goText);

    $('#resForm').on('submit', function (ev) {
      ev.preventDefault();
      $('.res-error').prop('hidden', true);
      var $btn = $('.res-go').prop('disabled', true).text('Masanız ayrılıyor…');
      A.api('POST', 'create_reservation.php', $.extend({}, window.ATELIER_RES, { minutes: minutes(), guests: $('#resGuests').val(), note: $('#resNote').val(), items: JSON.stringify(tray) }))
        .done(function (res) {
          A.tray.clear();
          A.flash(res.message);
          window.location.href = A.base + 'musteri_paneli.php';
        })
        .fail(function (err) {
          $('.res-error').text(err.message).prop('hidden', false);
          $btn.prop('disabled', false);
          goText();
        });
    });
    goText();
    paintPre();
  }
  /* ===================== İKON BİLGİ KARTI (mobilde dokununca) ============ */
  /* Üst kenara sığmıyorsa kart ikonun altına açılır */
  function placeMini($m) {
    var $c = $m.find('.mini__card'), head = document.querySelector('.site-header');
    var room = $m[0].getBoundingClientRect().top - (head ? head.getBoundingClientRect().bottom : 0);
    $m.toggleClass('is-below', room < $c.outerHeight() + 16);
  }
  $(document).on('pointerenter focusin', '.mini', function () { placeMini($(this)); })
    .on('click', '.mini', function (ev) {
      var $m = $(this), open = !$m.hasClass('is-open');
      $('.mini.is-open').removeClass('is-open');
      if (open) { placeMini($m); $m.addClass('is-open'); }
      ev.stopPropagation();
    })
    .on('keydown', '.mini', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); $(this).trigger('click'); }
    })
    .on('click', function () { $('.mini.is-open').removeClass('is-open'); })
    .on('keydown', function (ev) { if (ev.key === 'Escape') { $('.mini.is-open').removeClass('is-open'); } });

  /* ===================== CANLI SAYAÇLAR: bugünkü adetler, Haftanın Gözdesi ====== */
  if ($('[data-live]').length) {
    var paintStats = function (res) {
      var today = res.today || {}, stars = res.star || [];
      $('[data-live]').each(function () {
        var n = Number(today[$(this).data('live')] || 0), coffee = $(this).data('kind') === 'coffee';
        $(this).prop('hidden', !n).text(n ? (coffee ? 'Bugün ' + n + ' fincan demlendi' : 'Bugün ' + n + ' kişi tercih etti') : '');
      });
      $('[data-star]').each(function () { this.hidden = stars.indexOf(Number($(this).data('star'))) < 0; });
      $('#counterNoteText').html(res.note || '');
      $('#counterNote').prop('hidden', !res.note);
    };
    var pollStats = function () {
      if (document.hidden) { return; }
      A.api('GET', 'menu_stats.php').done(paintStats);
    };
    setInterval(pollStats, 10000);
    $(document).on('visibilitychange', pollStats);
  }
});
