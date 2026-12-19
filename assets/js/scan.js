/* =====================================================================
 * QR ile masaya oturma: "QR Okut" penceresi, kamera okuyucu, elle kod girişi
 * ve qr_checkin.php sayfasının otomatik check-in'i.
 * =================================================================== */
jQuery(function ($) {
  'use strict';

  var A = window.ATELIER, dialog = document.getElementById('qrDialog');
  if (!dialog) { return; }

  var LIB = 'https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js';
  var SRI = 'sha512-r6rDA7W6ZeQhvl8S7yRVQUKVHdexq+GAlNkNNqVC7YyIV+NwqCTJe2hDWCiffTyRNOeGEzRRJ9ifvRm/HCzGYg==';
  var scanner = null, loading = null, busy = false;

  /* Karekod metni: "P1", "…qr_checkin.php?table=P1" ya da eski "…checkin.php?table_id=7" */
  function parse(text) {
    var s = $.trim(String(text)), m;
    if ((m = /checkin\.php\?(?:[^#]*&)?table=([A-Za-z0-9]{1,10})/.exec(s))) { return { table: m[1] }; }
    if ((m = /checkin\.php\?(?:[^#]*&)?table_id=(\d+)/.exec(s))) { return { table_id: m[1] }; }
    return /^[A-Za-z]\d{1,3}$/.test(s) ? { table: s } : null;
  }

  function button(label, ghost) {
    return $('<button type="button" class="btn btn--small"></button>').toggleClass('btn--ghost', !!ghost).text(label);
  }

  /* Sonucu verilen kutuya yazar; onay isteyen durumlarda düğme ekler */
  function checkIn(data, $out) {
    if (busy) { return; }
    busy = true;
    $out.removeClass('is-error').html($('<p></p>').text('Masanız kontrol ediliyor…'));
    A.api('POST', 'check_in.php', data).done(function (res) {
      $out.html($('<p></p>').text(res.message));
      A.flash(res.message);
      window.location.replace(A.base + res.redirect);
    }).fail(function (err) {
      busy = false;
      var body = err.body || {};
      $out.addClass('is-error').html($('<p></p>').text(err.message));
      if (body.confirm) {
        var label = body.confirm === 'join' ? 'Arkadaşlarıma katılıyorum' : 'Bu masaya geçiyorum';
        button(label).on('click', function () {
          var next = $.extend({}, data);
          next[body.confirm] = 1;
          checkIn(next, $out);
        }).appendTo($out);
      }
      if (body.reserved && !A.role) {
        var back = 'qr_checkin.php?' + $.param(data.table ? { table: data.table } : { table_id: data.table_id });
        $('<a class="btn btn--small"></a>').text('Ben ayırttım, giriş yapayım').attr('href', A.base + 'login.php?redirect=' + encodeURIComponent(back)).appendTo($out);
      }
    });
  }

  function cameraNote(text) { $('#qrCamNote').text(text).prop('hidden', !text); }

  function loadLibrary() {
    if (window.Html5Qrcode) { return $.Deferred().resolve().promise(); }
    if (loading) { return loading; }
    var d = $.Deferred(), tag = document.createElement('script');
    tag.src = LIB;
    tag.integrity = SRI;
    tag.crossOrigin = 'anonymous';
    tag.onload = function () { d.resolve(); };
    tag.onerror = function () { loading = null; tag.remove(); d.reject(); };
    document.head.appendChild(tag);
    loading = d.promise();
    return loading;
  }

  function startCamera() {
    if (!window.isSecureContext || !navigator.mediaDevices) {
      cameraNote('Kamera bu bağlantıda açılamıyor. Aşağıdan masa kodunu seçin ya da yazın.');
      return;
    }
    cameraNote('Kamera açılıyor…');
    loadLibrary().done(function () {
      if (!dialog.open || scanner) { return; }
      var reader = new window.Html5Qrcode('qrReader');
      scanner = reader;
      reader.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 200, height: 200 } }, function (text) {
        var data = parse(text);
        if (!data) { cameraNote('Bu karekod bir masaya ait değil.'); return; }
        stopCamera();
        checkIn(data, $('#qrMsg'));
      }).then(function () {
        cameraNote('');
        if (!dialog.open || scanner !== reader) { reader.stop().catch(function () {}); }
      }).catch(function () {
        if (scanner === reader) { scanner = null; }
        cameraNote('Kamera açılamadı. Aşağıdan masa kodunu seçin ya da yazın.');
      });
    }).fail(function () {
      cameraNote('Kamera okuyucu yüklenemedi. Aşağıdan masa kodunu seçin ya da yazın.');
    });
  }

  function stopCamera() {
    var reader = scanner;
    scanner = null;
    if (reader && reader.isScanning) { reader.stop().then(function () { reader.clear(); }).catch(function () {}); }
  }

  function open() {
    if (dialog.open) { return; }
    $('#qrMsg').empty().removeClass('is-error');
    dialog.showModal();
    startCamera();
  }

  $(document).on('click', '[data-qr-open]', function (ev) {
    ev.preventDefault();
    $('#siteNav').removeClass('is-open');
    open();
  });
  $('#qrClose').on('click', function () { dialog.close(); });
  dialog.addEventListener('close', stopCamera);
  $('#qrForm').on('submit', function (ev) {
    ev.preventDefault();
    var data = parse($('#qrCode').val());
    if (!data) { $('#qrMsg').addClass('is-error').html($('<p></p>').text('Masa kodunu P1 gibi yazın.')); return; }
    stopCamera();
    checkIn(data, $('#qrMsg'));
  });

  var $page = $('#qrPage');
  if ($page.length) {
    if ($page.attr('data-code')) { checkIn({ table: $page.attr('data-code') }, $page.find('.qr-result')); } else { open(); }
  }
});
