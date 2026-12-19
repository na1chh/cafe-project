/* Sipariş takibi: "Masa Değiştir" ve "Siparişi Değiştir" pencereleri. */
jQuery(function ($) {
  'use strict';
  var A = window.ATELIER, $track = $('#track'), id = $track.data('order');
  var moveDlg = document.getElementById('moveDialog'), editDlg = document.getElementById('editDialog');
  if (!moveDlg || !editDlg) { return; }
  var data = null, qty = {};

  function fail(err) { A.toast(err.message, 'error'); }

  $(moveDlg).add(editDlg).on('click', '[data-close]', function () { $(this).closest('dialog')[0].close(); });

  /* ---- Masa değiştir ---- */
  function loadTables() {
    A.api('GET', 'change_order.php', { what: 'tables' }).done(function (res) {
      var zone = '', html = '';
      $.each(res.tables, function (i, t) {
        if (t.zone !== zone) { zone = t.zone; html += '<h3>' + A.esc(zone) + '</h3>'; }
        html += '<label class="pick"><input type="radio" name="newTable" value="' + Number(t.id) + '"><span><b>' + A.esc(t.table_code) + '</b> ' +
          A.esc(t.table_name) + '<small>' + Number(t.capacity) + ' kişilik</small></span></label>';
      });
      $('#moveList').html(html || '<p>Şu an müsait masa yok. Biraz sonra yeniden bakabilirsiniz.</p>');
      $('#moveGo').prop('disabled', true);
    }).fail(fail);
  }
  $('#moveOpen').on('click', function () {
    $('#moveList').html('<p>Masalar getiriliyor…</p>');
    $('#moveGo').prop('disabled', true);
    moveDlg.showModal();
    loadTables();
  });
  $('#moveList').on('change', 'input', function () { $('#moveGo').prop('disabled', false); });
  $('#moveGo').on('click', function () {
    var $btn = $(this).prop('disabled', true);
    A.api('POST', 'change_order.php', { action: 'move', order_id: id, table_id: $('#moveList input:checked').val() })
      .done(function (res) { window.location.href = res.redirect; })
      .fail(function (err) { fail(err); $btn.prop('disabled', false); loadTables(); });
  });

  /* ---- Siparişi değiştir ---- */
  function draw() {
    var total = 0, count = 0, html = '';
    var names = {};
    $.each(data.menu, function (i, m) { names[m.key] = m; });
    $.each(data.lines, function (i, l) {
      if (l.gift) { count += l.qty; html += '<li class="edit-line"><span>' + A.esc(l.name) + '<small>Hediye içecek</small></span><b>' + l.qty + ' adet</b></li>'; }
    });
    $.each(qty, function (key, q) {
      var line = data.lines.filter(function (l) { return !l.gift && l.key === key; })[0];
      var name = line ? line.name : names[key].name, price = line ? line.price : names[key].price;
      total += price * q.n; count += q.n;
      html += '<li class="edit-line" data-key="' + A.esc(key) + '"><span>' + A.esc(name) + '<small>' + A.money(price) + '</small></span>' +
        '<span class="edit-qty"><button type="button" data-step="-1" aria-label="Azalt">−</button><b>' + q.n + '</b>' +
        '<button type="button" data-step="1" aria-label="Artır"' + (q.n >= data.max ? ' disabled' : '') + '>+</button></span>' +
        '<button type="button" class="link-btn" data-remove>Çıkar</button></li>';
    });
    $('#editLines').html(html || '<li>Siparişte ürün kalmadı. Ürün ekleyin ya da siparişi iptal edin.</li>');
    $('#editTotal').text(A.money(total));
    $('#editSave').prop('disabled', count === 0);
  }

  function change(key, step) {
    var n = (qty[key] ? qty[key].n : 0) + step;
    if (n > data.max) { return; }
    if (n <= 0) { delete qty[key]; } else { qty[key] = { n: n }; }
    draw();
  }

  function load() {
    A.api('GET', 'change_order.php', { what: 'items', order_id: id }).done(function (res) {
      data = res; qty = {};
      $('#editBody').prop('hidden', !res.editable);
      $('#editLocked').prop('hidden', res.editable).find('p').text(res.message);
      $('#editLocked a').attr('href', 'menu.php?mode=dine_in&table_id=' + res.table_id);
      $('#editSave, #editCancel').prop('hidden', !res.editable);
      $('#editCancel').text('Siparişi iptal et').removeData('sure');
      if (!res.editable) { return; }
      $.each(res.lines, function (i, l) { if (!l.gift) { qty[l.key] = { n: (qty[l.key] ? qty[l.key].n : 0) + l.qty }; } });
      var cat = '', options = '<option value="">Ürün seçin</option>';
      $.each(res.menu, function (i, m) {
        if (m.category !== cat) { options += (cat ? '</optgroup>' : '') + '<optgroup label="' + A.esc(m.category) + '">'; cat = m.category; }
        options += '<option value="' + A.esc(m.key) + '">' + A.esc(m.name) + ' (' + A.money(m.price) + ')</option>';
      });
      $('#editAdd').html(options + (cat ? '</optgroup>' : ''));
      draw();
    }).fail(fail);
  }

  $('#editOpen').on('click', function () {
    $('#editBody, #editLocked, #editSave, #editCancel').prop('hidden', true);
    editDlg.showModal();
    load();
  });
  $('#editLines').on('click', '[data-step]', function () { change($(this).closest('li').attr('data-key'), Number($(this).attr('data-step'))); });
  $('#editLines').on('click', '[data-remove]', function () { delete qty[$(this).closest('li').attr('data-key')]; draw(); });
  $('#editAdd').on('change', function () { if (this.value) { change(this.value, 1); this.value = ''; } });

  function send(payload, $btn) {
    $btn.prop('disabled', true);
    A.api('POST', 'change_order.php', payload).done(function (res) {
      if (res.redirect) { window.location.href = res.redirect; return; }
      editDlg.close();
      A.toast(res.message);
      $track.trigger('refresh');
      $btn.prop('disabled', false);
    }).fail(function (err) { fail(err); $btn.prop('disabled', false); load(); });
  }
  $('#editSave').on('click', function () {
    var items = {};
    $.each(qty, function (key, q) { items[key] = q.n; });
    send({ action: 'update', order_id: id, items: JSON.stringify(items) }, $(this));
  });
  $('#editCancel').on('click', function () {
    var $btn = $(this);
    if (!$btn.data('sure')) { $btn.data('sure', 1).text('Evet, siparişi iptal et'); return; }
    send({ action: 'cancel', order_id: id }, $btn);
  });
});
