/* =====================================================================
 * QR ile masaya oturma: "QR Okut" penceresi, kamera okuyucu, elle kod girişi
 * ve qr_checkin.php sayfasının otomatik check-in'i.
 * =================================================================== */
jQuery(function ($) {
  'use strict';

  var A = window.ATELIER, dialog = document.getElementById('qrDialog');
  if (!dialog) { return; }

  /* Okuyucu kütüphanesi: önce unpkg, olmazsa cdnjs ve jsdelivr denenir (sürüm sabit) */
  var LIBS = [
    { src: 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js' },
    { src: 'https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js',
      sri: 'sha512-r6rDA7W6ZeQhvl8S7yRVQUKVHdexq+GAlNkNNqVC7YyIV+NwqCTJe2hDWCiffTyRNOeGEzRRJ9ifvRm/HCzGYg==' },
    { src: 'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js' }
  ];
  var NO_LIVE = 'Canlı kamera yalnızca HTTPS veya localhost üzerinde çalışır. Aşağıdan QR görseli yükleyebilir veya masa kodunu seçebilirsiniz.';
  var NO_CAM = 'Kamera açılamadı (izin verilmemiş ya da kamera bulunamadı). Aşağıdan QR görseli yükleyebilir veya masa kodunu seçebilirsiniz.';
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

  /* Kütüphane gerçekten yüklenene (window.Html5Qrcode) kadar kamera başlatılmaz; bir kaynak olmazsa sıradaki denenir */
  function loadLibrary() {
    if (window.Html5Qrcode) { return $.Deferred().resolve().promise(); }
    if (loading) { return loading; }
    var d = $.Deferred();
    (function next(i) {
      if (i >= LIBS.length) { loading = null; d.reject(); return; }
      var tag = document.createElement('script'), timer, done = false;
      function fail() {
        if (done) { return; }
        done = true;
        clearTimeout(timer);
        tag.remove();
        next(i + 1);
      }
      tag.src = LIBS[i].src;
      if (LIBS[i].sri) { tag.integrity = LIBS[i].sri; }
      tag.crossOrigin = 'anonymous';
      tag.onload = function () {
        if (done) { return; }
        if (!window.Html5Qrcode) { fail(); return; }
        done = true;
        clearTimeout(timer);
        d.resolve();
      };
      tag.onerror = fail;
      timer = setTimeout(fail, 8000);
      document.head.appendChild(tag);
    }(0));
    loading = d.promise();
    return loading;
  }

  /* Arka kamera varsa o, yoksa ilk kamera; liste alınamazsa ön kamera */
  function pickCamera() {
    var d = $.Deferred();
    window.Html5Qrcode.getCameras().then(function (cams) {
      var back = null;
      (cams || []).forEach(function (c) { if (!back && /back|rear|environment|arka/i.test(c.label || '')) { back = c; } });
      var chosen = back || (cams && cams[0]);
      d.resolve(chosen ? chosen.id : { facingMode: 'user' });
    }, function () { d.resolve({ facingMode: 'user' }); });
    return d.promise();
  }

  function startCamera() {
    var $box = $('#qrReader');
    $box.prop('hidden', false);
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      $box.prop('hidden', true);
      cameraNote(NO_LIVE);
      return;
    }
    cameraNote('Kamera açılıyor…');
    loadLibrary().done(function () {
      /* Pencere ekranda tam yerleştikten sonra başlat */
      requestAnimationFrame(function () { requestAnimationFrame(function () {
        if (!dialog.open || scanner) { return; }
        var reader = new window.Html5Qrcode('qrReader');
        scanner = reader;
        var onText = function (text) {
          var data = parse(text);
          if (!data) { cameraNote('Bu karekod bir masaya ait değil.'); return; }
          stopCamera();
          checkIn(data, $('#qrMsg'));
        };
        var begin = function (source) {
          return reader.start(source, { fps: 10, qrbox: { width: 200, height: 200 } }, onText);
        };
        pickCamera().done(function (source) {
          begin(source).catch(function () {
            return typeof source === 'object' ? $.Deferred().reject().promise() : begin({ facingMode: 'user' });
          }).then(function () {
            cameraNote('');
            if (!dialog.open || scanner !== reader) { safeStop(reader); }
          }, function () {
            if (scanner === reader) { scanner = null; }
            $box.prop('hidden', true);
            cameraNote(NO_CAM);
          });
        });
      }); });
    }).fail(function () {
      $box.prop('hidden', true);
      cameraNote('Kamera okuyucu yüklenemedi. Aşağıdan QR görseli yükleyebilir veya masa kodunu seçebilirsiniz.');
    });
  }

  /* Durdur ve temizle; hata olsa da ikinci açılış kilitlenmez */
  function safeStop(reader) {
    var clear = function () { try { reader.clear(); } catch (err) { /* zaten temiz */ } $('#qrReader').empty(); };
    try {
      var p = reader.isScanning ? reader.stop() : null;
      if (p && p.then) { p.then(clear, clear); } else { clear(); }
    } catch (err) { clear(); }
  }

  function stopCamera() {
    var reader = scanner;
    scanner = null;
    if (reader) { safeStop(reader); }
  }

  /* Görselden okuma: HTTP üzerinde de çalışır */
  $('#qrFile').on('change', function () {
    var file = this.files && this.files[0];
    this.value = '';
    if (!file) { return; }
    cameraNote('Görsel okunuyor…');
    loadLibrary().done(function () {
      var host = new window.Html5Qrcode('qrFileHost');
      host.scanFile(file, true).then(function (text) {
        try { host.clear(); } catch (err) { /* önemsiz */ }
        var data = parse(text);
        if (!data) { cameraNote('Bu karekod bir masaya ait değil.'); return; }
        cameraNote('');
        stopCamera();
        checkIn(data, $('#qrMsg'));
      }).catch(function () {
        cameraNote('Görselde okunabilir bir QR bulunamadı. Karekodu daha yakından, net bir fotoğrafla deneyin.');
      });
    }).fail(function () {
      cameraNote('Okuyucu yüklenemedi. Aşağıdan masa kodunu seçin ya da yazın.');
    });
  });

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
