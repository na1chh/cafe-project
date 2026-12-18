/* Müşteri paneli: işletmeyle mesajlaşma, hızlı sorular, ayırtılan masanın geri sayımı ve iptali */
jQuery(function ($) {
  'use strict';

  var A = window.ATELIER, esc = A.esc, C = window.ATELIER_CHAT;
  var $log = $('#chatLog'), shown = -1, seen = !C.unread;

  /* ---- Mesajlar ------------------------------------------------------ */
  function paint(messages) {
    if (messages.length === shown) { return; }
    shown = messages.length;
    $log.html(messages.map(function (m, i) {
      var newSubject = i === 0 || messages[i - 1].subject !== m.subject;
      return (newSubject ? '<p class="chat__subject">' + esc(m.subject) + '</p>' : '') +
        '<div class="bubble bubble--' + (m.from === 'customer' ? 'me' : 'them') + '"><p>' + esc(m.text) + '</p><small>' + (m.from === 'customer' ? 'Siz' : 'Fare\'nin Evi') + ', ' + esc(m.when) + '</small></div>';
    }).join('') || '<p class="empty">Grup masası, çekirdek siparişi, alerji… Ne sormak isterseniz yazın; genellikle aynı gün yanıtlıyoruz.</p>');
    $log.scrollTop($log[0].scrollHeight);
  }

  function load() {
    return A.api('POST', 'send_message.php', { action: 'thread' }).done(function (res) { paint(res.messages); });
  }

  /* Hızlı soru metni kutuya yazılır; misafir isterse düzenleyip gönderir */
  var ownSubject = false;
  $('#chatSubject').on('input', function () { ownSubject = this.value !== ''; });
  $('#chatForm').on('click', '[data-quick]', function () {
    if (!ownSubject) { $('#chatSubject').val($(this).data('quick')); }
    $('#chatText').val($(this).text()).trigger('focus');
  }).on('submit', function (ev) {
    ev.preventDefault();
    var $btn = $(this).find('[type=submit]').prop('disabled', true);
    A.api('POST', 'send_message.php', { action: 'send', subject: $('#chatSubject').val(), text: $('#chatText').val() })
      .done(function (res) {
        $('#chatText').val('');
        paint(res.messages);
        A.toast(res.message);
      })
      .fail(function (err) { A.toast(err.message, 'error'); })
      .always(function () { $btn.prop('disabled', false); });
  });

  paint(C.messages);

  /* Yanıtlar ancak mesaj bölümü ekrana gelince okundu sayılır; sonra canlı izlenir */
  var chat = document.getElementById('mesajlar');
  function visible() {
    var r = chat.getBoundingClientRect();
    return r.top < window.innerHeight * 0.8 && r.bottom > 80;
  }
  function markSeen() {
    if (!seen && visible()) { seen = true; load(); }
  }
  $(window).on('scroll load', markSeen);
  markSeen();
  setInterval(function () { if (!document.hidden && visible()) { load(); } }, 15000);

  /* ---- Ayırtılan masa: geri sayım ve iptal ----------------------------- */
  var $hold = $('#holdCard');
  if ($hold.length) {
    var until = Date.now() + Number($hold.data('seconds')) * 1000, lateAt = Date.now() + C.lateIn * 1000;
    var tick = setInterval(function () {
      var left = Math.ceil((until - Date.now()) / 1000);
      $('#lateNote').prop('hidden', Date.now() < lateAt);
      if (left <= 0) {
        clearInterval(tick);
        /* Yazılmakta olan mesaj kaybolmasın diye sayfa kendiliğinden yenilenmez */
        $hold.find('h3').text('Süre doldu, masa yeniden açıldı');
        $hold.find('.status, .hold-actions').remove();
        return;
      }
      $('#holdLeft').text(left >= 60 ? Math.floor(left / 60) + ' dk ' + left % 60 + ' sn' : left + ' saniye');
    }, 1000);
  }
  var dialog = document.getElementById('cancelDialog'), cancelId = 0;
  $('[data-cancel]').on('click', function () {
    cancelId = $(this).data('cancel');
    dialog.showModal();
  });
  $(dialog).on('click', '[data-dismiss]', function () { dialog.close(); });
  $('#cancelGo').on('click', function () {
    var $btn = $(this).prop('disabled', true);
    A.api('POST', 'cancel_reservation.php', { reservation_id: cancelId }).done(function (res) {
      A.flash(res.message);
      window.location.reload();
    }).fail(function (err) {
      dialog.close();
      $btn.prop('disabled', false);
      A.toast(err.message, 'error');
    });
  });
});
