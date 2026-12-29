/* =====================================================================
 * İşletme paneli: canlı siparişler, salon, rezervasyonlar, menü, mesajlar
 * =================================================================== */
jQuery(function ($) {
  'use strict';

  var A = window.ATELIER, esc = A.esc, D = window.ATELIER_ADMIN;
  var post = function (file, data) { return A.api('POST', file, data); };
  var fail = function (err) { if (!err.aborted) { A.toast(err.message, 'error'); } };
  var tab = 'siparis';

  /* ---- Onay penceresi ------------------------------------------------- */
  var ask = document.getElementById('askDialog'), onYes = $.noop;
  function confirmBox(title, text, button, yes) {
    $('#askTitle').text(title);
    $('#askText').text(text);
    $('#askGo').text(button);
    onYes = yes;
    ask.showModal();
  }
  $('#askGo').on('click', function () { ask.close(); onYes(); });
  $('dialog').on('click', '[data-dismiss]', function () { $(this).closest('dialog')[0].close(); });

  /* ---- Sekmeler --------------------------------------------------------- */
  var loaders = { siparis: loadOrders, salon: loadTables, rezerv: loadReservations, menu: loadMenu, mesaj: loadThreads };
  function openTab(key) {
    tab = key;
    $('.admin-tabs [role=tab]').each(function () {
      var on = $(this).data('tab') === key;
      $(this).attr({ 'aria-selected': on, tabindex: on ? 0 : -1 });
    });
    $('[role=tabpanel]').each(function () { this.hidden = this.id !== 'pane-' + key; });
    window.history.replaceState(null, '', '#' + key);
    loaders[key]();
  }
  $('.admin-tabs').on('click', '[role=tab]', function () { openTab($(this).data('tab')); })
    .on('keydown', '[role=tab]', function (ev) {
      var step = { ArrowRight: 1, ArrowLeft: -1 }[ev.key];
      if (!step) { return; }
      var $all = $('.admin-tabs [role=tab]');
      $all.eq(($all.index(this) + step + $all.length) % $all.length).trigger('focus').trigger('click');
    });

  function badge(key, n) {
    $('[data-badge="' + key + '"]').text(n).prop('hidden', !n);
    if (key === 'mesaj') { $('.site-nav .dot').text(n).prop('hidden', !n); }
  }

  /* ===================== 1) CANLI SİPARİŞLER ============================= */
  var known = null, billed = null;

  function waitText(min) {
    return min < 1 ? 'şimdi geldi' : min < 60 ? min + ' dk önce' : min < 1440 ? Math.floor(min / 60) + ' sa önce' : Math.floor(min / 1440) + ' gün önce';
  }

  function ticket(o) {
    var late = o.status !== 'served' && o.minutes >= 10;
    var act = {
      received: '<button type="button" class="btn btn--small" data-status="preparing">Hazırlamaya başla</button>',
      preparing: '<button type="button" class="btn btn--small btn--sage" data-status="served">Servis edildi</button>',
      served: '<button type="button" class="btn btn--small btn--ghost" data-close="' + o.table_id + '">Hesabı kapat, masayı boşalt</button>'
    }[o.status];
    return '<article class="order' + (late ? ' is-late' : '') + '" data-order="' + o.id + '"><header><b class="order__table">' + esc(o.table_code) + '</b><div><b>' + esc(o.customer_name) + '</b><small>#' + o.id + ', ' + o.time + ', ' + waitText(o.minutes) + '</small></div></header>' +
      (o.preorder || o.bill ? '<p class="order__flags">' + (o.preorder ? '<span>Ön sipariş · Masada</span>' : '') + (o.bill ? '<span class="is-bill">Hesap istendi</span>' : '') + '</p>' : '') +
      '<ul>' + o.items.map(function (i) { return '<li><b>' + i.quantity + '</b> ' + esc(i.name) + (i.unit_price ? '' : ' <em>hediye</em>') + '</li>'; }).join('') + '</ul>' +
      (o.note ? '<p class="ticket__note">' + esc(o.note) + '</p>' : '') +
      '<footer><span class="price">' + A.money(o.total) + '</span>' + act + '</footer></article>';
  }

  function loadOrders() {
    return post('admin_order_action.php', { action: 'list' }).done(function (res) {
      if (known) {
        res.orders.forEach(function (o) { if (known.indexOf(o.id) < 0) { A.toast('Yeni sipariş: masa ' + o.table_code + ', ' + o.customer_name, 'info'); } });
      }
      known = res.orders.map(function (o) { return o.id; });
      /* Yeni hesap isteği masa başına bir kez haber verilir */
      var bills = res.orders.filter(function (o) { return o.bill; });
      if (billed) {
        var said = {};
        bills.forEach(function (o) {
          if (billed.indexOf(o.id) < 0 && !said[o.table_id]) { said[o.table_id] = true; A.toast('Hesap istendi: masa ' + o.table_code, 'info'); }
        });
      }
      billed = bills.map(function (o) { return o.id; });
      var empty = { received: 'Bekleyen yeni sipariş yok.', preparing: 'Şu an hazırlanan sipariş yok.', served: 'Açık hesap yok.' };
      var n = {};
      ['received', 'preparing', 'served'].forEach(function (s) {
        var list = res.orders.filter(function (o) { return o.status === s; });
        n[s] = list.length;
        $('[data-lane="' + s + '"]').html(list.map(ticket).join('') || '<p class="empty">' + empty[s] + '</p>');
        $('[data-lane-count="' + s + '"]').text(list.length || '');
      });
      badge('siparis', n.received);
      badge('mesaj', res.unread);
      document.title = (n.received ? '(' + n.received + ') ' : '') + 'İşletme paneli | Fare\'nin Evi';
      $('#counts').html('<li><b>' + (n.received + n.preparing) + '</b> bekleyen sipariş</li><li><b>' + res.closed_today + '</b> kapanan sipariş</li><li><b>' + A.money(res.sales_today) + '</b> bugün</li>');
    }).fail(fail);
  }

  function closeTable(tableId, force) {
    post('admin_order_action.php', { action: 'close', table_id: tableId, force: force ? 1 : 0 }).done(function (res) {
      A.toast(res.message);
      loadOrders();
      if (tab === 'salon') { loadTables(); }
    }).fail(function (err) {
      if (err.body && err.body.needs_confirm) {
        confirmBox('Yine de kapatalım mı?', err.message + ' Hesabı kapatırsanız bu siparişler hazırlanmaz.', 'Hesabı kapat', function () { closeTable(tableId, true); });
      } else { fail(err); }
    });
  }

  $('.board').on('click', '[data-status]', function () {
    $(this).prop('disabled', true);
    post('admin_order_action.php', { action: 'status', order_id: $(this).closest('.order').data('order'), status: $(this).data('status') })
      .done(function (res) { A.toast(res.message); }).fail(fail).always(loadOrders);
  }).on('click', '[data-close]', function () {
    var id = $(this).data('close'), code = $(this).closest('.order').find('.order__table').text();
    confirmBox('Masa ' + code + ' hesabı kapatılsın mı?', 'Bu masadaki tüm açık siparişler tek hesapta kapanır, masa krokide müsait görünür ve üye misafirlere damgaları işlenir.', 'Hesabı kapat', function () { closeTable(id, false); });
  });

  /* ===================== 2) SALON ========================================= */
  var info = {}, states = {}, picked = 0, placing = false;
  D.tables.forEach(function (t) { info[t.id] = t; });
  var plan = window.AtelierPlan.init(function (id) { if (!placing) { picked = id; plan.select(id); paintTable(); } });

  function loadTables() {
    return post('admin_table_action.php', { action: 'list' }).done(function (res) {
      states = {};
      res.tables.forEach(function (t) {
        states[t.id] = t;
        var text = window.AtelierPlan.stateText(t);
        plan.setState(t.id, t.status, text[0], text[1]);
      });
      paintTable();
    }).fail(fail);
  }

  var lastPanel = '';
  function paintTable() {
    var t = info[picked], s = states[picked];
    if (!t || !s) { return; }
    var who = s.person ? ' <b>' + esc(s.person.name) + '</b>, ' + s.person.guests + ' kişi.' : '';
    var url = window.location.origin + A.base + 'qr_checkin.php?table=' + encodeURIComponent(t.code);
    var html = '<h2>' + esc(t.code) + ', ' + esc(t.name) + '</h2><p>' + esc(t.zone) + ', ' + t.capacity + ' kişilik. <b>' +
      { available: 'Müsait.', reserved: 'Rezerve.', occupied: 'Müşteri oturuyor.' }[s.status] + '</b></p>' +
      (s.status === 'reserved' ? '<p class="notice notice--amber">' + s.minutes + ' dk içinde gelecek:' + who + '</p>' : who ? '<p>Masayı ayırtıp gelen:' + who + '</p>' : '') +
      (s.orders ? '<p>' + s.orders + ' açık sipariş, toplam <b>' + A.money(s.total) + '</b></p><button type="button" class="btn" data-act="close">Hesabı kapat, masayı boşalt</button>' : '') +
      (s.status !== 'occupied' ? '<button type="button" class="btn" data-act="occupy">Oturuyor Yap</button>' : '') +
      (s.status !== 'available' && !s.orders ? '<button type="button" class="btn btn--sage" data-act="release">Masayı Boşalt (Müsait)</button>' : '') +
      '<div class="qr-box"><div class="qr-code">' + window.AtelierQR.svg(url) + '</div><div><b>Masanın QR kodu</b><a class="text-link" href="' + esc(url) + '" target="_blank" rel="noopener">QR okutulmuş gibi aç</a><span class="empty">Yeni sekmede check-in ekranı açılır.</span></div></div>' +
      '<button type="button" class="btn btn--small btn--danger" data-act="delete">Masayı krokiden kaldır</button>';
    /* Canlı yoklamada değişmeyen panel yeniden çizilmez; odak kaybolmaz */
    if (html !== lastPanel) { lastPanel = html; $('#tablePanel').html(html); }
  }

  function tableAction(act, t) {
    post('admin_table_action.php', { action: act, table_id: t.id })
      .done(function (res) { A.toast(res.message); }).fail(fail).always(loadTables);
  }
  $('#tablePanel').on('click', '[data-act]', function () {
    var act = $(this).data('act'), t = info[picked], s = states[picked];
    if (act === 'close') {
      closeTable(t.id, false);
    } else if (act === 'delete') {
      confirmBox(t.code + ' krokiden kaldırılsın mı?', 'Yalnızca hiç siparişi ve rezervasyonu olmamış masalar kaldırılabilir.', 'Kaldır', function () {
        post('admin_table_action.php', { action: 'delete', table_id: t.id }).done(function (res) { A.flash(res.message); window.location.reload(); }).fail(fail);
      });
    } else if (act === 'release' && s.status === 'reserved') {
      confirmBox(t.code + ' müsait yapılsın mı?', s.person.name + ' adına yapılan rezervasyon iptal edilir. Bu iptal misafirin gelmeme sayısına eklenmez.', 'Masayı boşalt', function () { tableAction('release', t); });
    } else { tableAction(act, t); }
  });

  /* Yeni masanın yeri krokiye tıklanarak seçilir */
  function setPlacing(on) {
    placing = on;
    $('#placeBtn').attr('aria-pressed', on);
    $('#planFrame').toggleClass('is-placing', on);
  }
  $('#placeBtn').on('click', function () {
    setPlacing(!placing);
    $(this).text(placing ? 'Krokide boş bir noktaya tıklayın' : 'Yerini krokide göster');
    if (placing) { document.getElementById('planFrame').scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  });
  $(plan.svg).on('click', function (ev) {
    if (!placing) { return; }
    var p = plan.toPlan(ev.clientX, ev.clientY);
    var x = Math.round(Math.min(1150, Math.max(50, p.x))), y = Math.round(Math.min(700, Math.max(50, p.y)));
    $('#tableForm [name=pos_x]').val(x);
    $('#tableForm [name=pos_y]').val(y);
    $(plan.svg).find('.fp-ghost, .fp-ghost-dot').remove();
    if (plan.svg.createSVGPoint) {
      $(document.createElementNS('http://www.w3.org/2000/svg', 'circle')).attr({ 'class': 'fp-ghost', cx: x, cy: y, r: 32 }).appendTo(plan.svg);
    } else {
      $('<span class="fp-ghost-dot"></span>').css({ '--x': (x / 12) + '%', '--y': (y / 7.5) + '%' }).appendTo(plan.svg);
    }
    setPlacing(false);
    $('#placeBtn').text('Yeri seçildi, değiştir');
  });
  $('#tableForm').on('submit', function (ev) {
    ev.preventDefault();
    post('admin_table_action.php', $(this).serialize() + '&action=add').done(function (res) {
      A.flash(res.message);
      window.location.reload();
    }).fail(fail);
  });

  /* ===================== 3) REZERVASYONLAR ================================ */
  var resFilter = 'active';
  function loadReservations() {
    return post('admin_table_action.php', { action: 'reservations', filter: resFilter }).done(function (res) {
      $('#resRows').html(res.reservations.map(function (r) {
        var sum = r.items.reduce(function (a, i) { return a + i.quantity * i.unit_price; }, 0);
        var acts = r.status === 'reserved' ? '<button type="button" data-next="seated">Geldi, oturdu</button><button type="button" class="is-danger" data-next="cancelled">İptal et</button>'
          : r.status === 'seated' ? '<button type="button" data-next="completed">Kalktı, boşalt</button>' : '';
        return '<tr data-res="' + r.id + '"><td class="num"><b>' + r.when + '</b><small>' + esc(r.date_label) + ', ' + r.hold + ' dk</small></td>' +
          '<td><b>' + esc(r.table_code) + '</b><small>' + esc(r.table_name) + '</small></td>' +
          '<td><b>' + esc(r.customer) + '</b><small>' + r.guests + ' kişi, ' + esc(r.phone) + '</small></td>' +
          '<td>' + (r.items.map(function (i) { return i.quantity + ' × ' + esc(i.name); }).join('<br>') || '<span class="empty">Ön sipariş yok</span>') + (sum ? '<small>' + A.money(sum) + '</small>' : '') + (r.note ? '<p class="ticket__note">' + esc(r.note) + '</p>' : '') + '</td>' +
          '<td><span class="status status--' + r.status + '">' + esc(r.label) + '</span>' + (r.stage ? '<small>' + esc(r.stage) + '</small>' : '') + (r.minutes ? '<small>' + r.minutes + ' dk kaldı</small>' : '') + '</td><td class="acts">' + acts + '</td></tr>';
      }).join('') || '<tr><td colspan="6" class="empty">Bu listede rezervasyon yok.</td></tr>');
    }).fail(fail);
  }
  $('[data-res-filter]').on('click', function () {
    resFilter = $(this).data('res-filter');
    $('[data-res-filter]').attr('aria-pressed', 'false');
    $(this).attr('aria-pressed', 'true');
    loadReservations();
  });
  $('#resRows').on('click', '[data-next]', function () {
    var $tr = $(this).closest('tr'), next = $(this).data('next');
    var send = function () {
      post('admin_table_action.php', { action: 'reservation_status', reservation_id: $tr.data('res'), status: next })
        .done(function (res) { A.toast(res.message); }).fail(fail).always(loadReservations);
    };
    if (next === 'cancelled') {
      confirmBox('Rezervasyon iptal edilsin mi?', $tr.find('td').eq(2).find('b').text() + ' adına ayrılan masa yeniden açılacak. Misafirin gelmeme sayısına eklenmez.', 'İptal et', send);
    } else { send(); }
  });

  /* ===================== 4) MENÜ ============================================ */
  var items = {}, itemDialog = document.getElementById('itemDialog'), form = document.getElementById('itemForm');
  function loadMenu() {
    return post('admin_menu_action.php', { action: 'list' }).done(function (res) {
      items = {};
      $('#menuRows').html(res.items.map(function (m) {
        items[m.id] = m;
        return '<tr data-item="' + m.id + '"' + (m.is_available ? '' : ' class="is-out"') + '><td><b>' + esc(m.name) + '</b><small>' + esc(m.tasting_notes) + '</small></td><td>' + esc(m.category) + '</td><td class="num">' + A.money(m.price) + '</td>' +
          '<td><button type="button" class="switch" role="switch" aria-checked="' + !!m.is_barista_pick + '" data-toggle="is_barista_pick" aria-label="' + esc(m.name) + ' Fare\'nin tavsiyesi"></button></td>' +
          '<td><button type="button" class="switch" role="switch" aria-checked="' + !!m.is_available + '" data-toggle="is_available" aria-label="' + esc(m.name) + ' stokta"></button></td>' +
          '<td class="acts"><button type="button" data-edit>Düzenle</button><button type="button" class="is-danger" data-del>Sil</button></td></tr>';
      }).join(''));
      paintUndo(res.undo);
    }).fail(fail);
  }
  function editItem(m) {
    form.reset();
    $(form).find('[name=id]').val('');
    $('#itemError').prop('hidden', true);
    $('#itemTitle').text(m ? m.name : 'Yeni ürün');
    m = m || { is_available: 1 };
    $(form).find('[name]').each(function () {
      if (this.type === 'checkbox') { this.checked = !!m[this.name]; }
      else if (this.name === 'options') { this.value = (m.options || '').split('|').join(', '); }
      else if (m[this.name] !== undefined) { this.value = this.name === 'price' ? String(m.price).replace('.', ',') : m[this.name]; }
    });
    itemDialog.showModal();
  }
  $('#newItem').on('click', function () { editItem(null); });
  $('#menuRows').on('click', '[data-edit]', function () { editItem(items[$(this).closest('tr').data('item')]); })
    .on('click', '[data-toggle]', function () {
      post('admin_menu_action.php', { action: 'toggle', field: $(this).data('toggle'), id: $(this).closest('tr').data('item') })
        .done(function (res) { A.toast(res.message); }).fail(fail).always(loadMenu);
    })
    .on('click', '[data-del]', function () {
      var m = items[$(this).closest('tr').data('item')];
      confirmBox(m.name + ' silinsin mi?', 'Bu işlem geri alınamaz. Ürün yalnızca bugün bittiyse stok anahtarını kapatmanız yeterli.', 'Sil', function () {
        post('admin_menu_action.php', { action: 'delete', id: m.id }).done(function (res) { A.toast(res.message); }).fail(fail).always(loadMenu);
      });
    });
  $(form).on('submit', function (ev) {
    ev.preventDefault();
    post('admin_menu_action.php', $(form).serialize() + '&action=save').done(function (res) {
      itemDialog.close();
      A.toast(res.message);
      loadMenu();
    }).fail(function (err) { $('#itemError').text(err.message).prop('hidden', false); });
  });

  /* ---- Toplu fiyat güncelleme ------------------------------------------------ */
  var bulkDialog = document.getElementById('bulkDialog'), bulkForm = document.getElementById('bulkForm');
  var STEP = { none: 1, integer: 100, five: 500 };
  var bulkOff = {}; /* tiki kaldırılan ürünler: { id: true } */

  function paintUndo(undo) {
    $('#bulkUndo').prop('hidden', !undo);
    if (undo) { $('#bulkUndoText').text('Son toplu işlem: ' + undo.summary + ', ' + undo.count + ' ürün (' + undo.time + ').'); }
  }

  /* api/admin_menu_action.php içindeki bulk_price() ile aynı tam sayı hesabı (kuruş) */
  function bulkPrice(old, basis, step) {
    var den = 20000 * step, num = 2 * old * (10000 + basis) + den / 2;
    return Math.max(100, (num - num % den) / den * step);
  }

  function readBulk() {
    var f = bulkForm.elements, up = f.mode.value === 'increase', raw = $.trim(f.percent.value).replace(',', '.'), limit = up ? 500 : 90;
    var basis = /^\d{1,3}(\.\d{1,2})?$/.test(raw) ? Math.round(Number(raw) * 100) : 0;
    var plan = { mode: f.mode.value, percent: raw, category: f.category.value, rounding: f.rounding.value, up: up, rows: [], ids: [], hit: 0, still: 0, odd: 0 };
    plan.ready = basis >= 1 && basis <= limit * 100;
    $.each(items, function (id, m) {
      if (plan.category !== 'all' && m.category !== plan.category) { return; }
      var was = Math.round(m.price * 100), now = plan.ready ? bulkPrice(was, up ? basis : -basis, STEP[plan.rounding]) : was, on = !bulkOff[id];
      plan.rows.push({ id: id, name: m.name, was: was / 100, now: now / 100, on: on });
      if (!on) { return; }
      plan.ids.push(id);
      if (now === was) { plan.still++; } else { plan.hit++; }
      if (now !== was && (now > was) !== up) { plan.odd++; }
    });
    plan.whole = plan.ids.length === plan.rows.length;
    plan.scope = plan.whole ? (plan.category === 'all' ? 'Tüm ürünlere' : plan.category + ' ürünlerine')
      : (plan.category === 'all' ? 'Seçilen ' : plan.category + ' kategorisinden seçilen ') + plan.ids.length + ' ürüne';
    plan.label = '%' + String(basis / 100).replace('.', ',') + (up ? ' zam' : ' indirim');
    if (!plan.ready && raw !== '') {
      plan.error = (up ? 'Zam' : 'İndirim') + ' oranı 0,01 ile ' + limit + ' arasında olmalı, en fazla iki ondalık yazın.';
    }
    return plan;
  }

  /* keepRows: yalnız tik değiştiğinde satırlar yeniden çizilmez; odak ve kaydırma yeri korunur */
  function paintBulk(keepRows) {
    var plan = readBulk(), n = plan.hit, notes = [];
    $('[data-percent]').attr('aria-pressed', function () { return String(Number(plan.percent) === $(this).data('percent')); });
    $('#bulkError').text(plan.error || '').prop('hidden', !plan.error);
    $('#bulkCount').text(!plan.ids.length ? 'En az bir ürün seçin' : !plan.ready ? 'Önizleme için bir yüzde yazın' : n ? n + ' ürün etkilenecek' : 'Bu seçimle fiyatı değişen ürün yok');
    $('#bulkPicked').text(plan.ids.length + ' / ' + plan.rows.length + ' seçili');
    $('#bulkAll').prop({ checked: plan.whole, indeterminate: !plan.whole && plan.ids.length > 0 });
    if (keepRows !== true) {
      $('#bulkRows').html(plan.rows.map(function (r) {
        return '<li><label><input type="checkbox" data-pick="' + r.id + '"' + (r.on ? ' checked' : '') + '><span>' + esc(r.name) + '</span><span class="num">' +
          (r.now === r.was ? A.money(r.was) : '<s>' + A.money(r.was) + '</s> <i aria-hidden="true">→</i><span class="sr-only"> yeni fiyat </span> <b>' + A.money(r.now) + '</b>') + '</span></label></li>';
      }).join(''));
    }
    if (plan.ready && plan.still) { notes.push(plan.still + ' ürünün fiyatı yuvarlama nedeniyle aynı kalıyor.'); }
    if (plan.odd) { notes.push('Dikkat: ' + plan.odd + ' ürünün fiyatı yuvarlama ya da 1 TL alt sınırı yüzünden ters yönde değişiyor.'); }
    $('#bulkNote').text(notes.join(' ')).prop('hidden', !notes.length);
    $('#bulkApply').prop('disabled', !n);
  }

  $('#bulkOpen').on('click', function () {
    loadMenu().done(function () {
      bulkForm.reset();
      bulkOff = {};
      paintBulk();
      bulkDialog.showModal();
    });
  });
  $(bulkForm).on('change', '[data-pick]', function () {
    if (this.checked) { delete bulkOff[$(this).data('pick')]; } else { bulkOff[$(this).data('pick')] = true; }
    paintBulk(true);
  }).on('change', '#bulkAll', function () {
    var on = this.checked;
    readBulk().rows.forEach(function (r) { if (on) { delete bulkOff[r.id]; } else { bulkOff[r.id] = true; } });
    paintBulk();
  }).on('input change', '[name]', paintBulk).on('click', '[data-percent]', function () {
    bulkForm.elements.percent.value = $(this).data('percent');
    paintBulk();
  }).on('submit', function (ev) {
    ev.preventDefault();
    var plan = readBulk();
    if (!plan.hit) { return; }
    confirmBox('Toplu ' + (plan.up ? 'zam' : 'indirim') + ' uygulansın mı?', plan.scope + ' ' + plan.label + ' uygulanacak, ' + plan.hit + ' ürün etkilenecek. Onaylıyor musunuz?', 'Uygula', function () {
      $('#bulkApply').prop('disabled', true);
      post('admin_menu_action.php', { action: 'bulk_price_update', mode: plan.mode, percent: plan.percent, category: plan.category, rounding: plan.rounding, ids: plan.ids.join(',') }).done(function (res) {
        bulkDialog.close();
        A.toast(res.message);
        loadMenu();
      }).fail(function (err) {
        $('#bulkError').text(err.message).prop('hidden', false);
        $('#bulkApply').prop('disabled', false);
      });
    });
  });
  $('#bulkUndoBtn').on('click', function () {
    confirmBox('Son toplu işlem geri alınsın mı?', $('#bulkUndoText').text() + ' Bu ürünler işlemden önceki fiyatlarına döner. Aynı ürünlerde sonradan elle yaptığınız fiyat değişiklikleri de silinir.', 'Geri al', function () {
      post('admin_menu_action.php', { action: 'bulk_price_undo' }).done(function (res) { A.toast(res.message); }).fail(fail).always(loadMenu);
    });
  });

  /* ===================== 5) MESAJLAR ========================================= */
  var threads = {}, openUser = 0, shown = 0;
  /* Tek tıkla yanıt kutusuna dolan hazır yanıtlar; göndermeden önce düzenlenebilir */
  var QUICK = [
    'Şu an pencere önü masalarımız müsait, 30 dk öncesinden ayırtabilirsiniz.',
    'Şu an tüm masalarımız dolu, yer açıldığında krokide anlık yeşil görünecektir.',
    'Yulaf ve badem sütü seçeneklerimiz mevcuttur.',
    'Prizli çalışma masalarımız pencere önü ve arka salon köşesindedir.'
  ];
  function loadThreads() {
    return post('send_message.php', { action: 'threads' }).done(function (res) {
      badge('mesaj', res.unread);
      threads = {};
      $('#threadList').html(res.threads.map(function (t) {
        threads[t.user_id] = t;
        return '<button type="button" data-user="' + t.user_id + '" aria-pressed="' + (t.user_id === openUser) + '"><span><b>' + esc(t.name) + '</b><small>' + esc(t.when) + '</small></span><span class="inbox__subject">' + esc(t.subject) + (t.unread ? ' <b class="dot">' + t.unread + '</b>' : '') + '</span><small>' + esc(t.preview) + '</small></button>';
      }).join('') || '<p class="empty">Henüz mesaj yok.</p>');
    }).fail(fail);
  }
  function bubbles(messages) {
    shown = messages.length;
    return messages.map(function (m) {
      return '<div class="bubble bubble--' + (m.from === 'admin' ? 'me' : 'them') + '"><p>' + esc(m.text) + '</p><small>' + esc(m.when) + '</small></div>';
    }).join('');
  }
  function fillLog(messages) {
    var $log = $('#threadPane .chat__log').html(bubbles(messages));
    $log.scrollTop($log[0].scrollHeight);
  }
  function openThread(id) {
    openUser = id;
    var t = threads[id];
    post('send_message.php', { action: 'thread', user_id: id }).done(function (res) {
      $('#threadPane').html('<header><h2>' + esc(t.name) + '</h2><p class="empty">' + esc(t.email) + ', ' + esc(t.phone) + '</p></header><div class="chat__log" tabindex="0" aria-label="Konuşma"></div>' +
        '<form id="replyForm"><div class="quick" role="group" aria-label="Hazır hızlı yanıtlar"><span class="quick__label">Hazır Hızlı Yanıtlar</span>' + QUICK.map(function (q) { return '<button type="button" data-quick>' + esc(q) + '</button>'; }).join('') + '</div><label class="field"><span>Yanıtınız</span><textarea rows="3" maxlength="2000" required></textarea></label><button type="submit" class="btn">Yanıtla</button></form>');
      fillLog(res.messages);
      loadThreads();
    }).fail(fail);
  }
  $('#threadList').on('click', '[data-user]', function () { openThread($(this).data('user')); });
  $('#threadPane').on('click', '[data-quick]', function () {
    $('#replyForm textarea').val($(this).text()).trigger('focus');
  }).on('submit', '#replyForm', function (ev) {
    ev.preventDefault();
    var $btn = $(this).find('[type=submit]').prop('disabled', true), $text = $(this).find('textarea');
    post('send_message.php', { action: 'send', user_id: openUser, text: $text.val() }).done(function (res) {
      $text.val('');
      fillLog(res.messages);
      A.toast(res.message);
      loadThreads();
    }).fail(fail).always(function () { $btn.prop('disabled', false); });
  });
  /* Açık konuşmaya yeni mesaj gelirse yazılmakta olan yanıtı bozmadan ekler */
  function pollThread() {
    if (!openUser) { return; }
    var id = openUser;
    post('send_message.php', { action: 'thread', user_id: id }).done(function (res) {
      if (id === openUser && res.messages.length !== shown) { fillLog(res.messages); }
    });
  }

  /* ---- Başlangıç ve canlı yoklama ---------------------------------------- */
  var start = window.location.hash.slice(1);
  start = loaders[start] ? start : 'siparis';
  if (start !== 'siparis') { loadOrders(); }
  openTab(start);
  setInterval(function () {
    if (document.hidden || $('dialog[open]').length) { return; }
    loadOrders();
    if (tab === 'salon') { loadTables(); }
    if (tab === 'rezerv') { loadReservations(); }
    if (tab === 'mesaj') { loadThreads(); pollThread(); }
  }, 8000);
});
