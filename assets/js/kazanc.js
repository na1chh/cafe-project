/**
 * Kazanç Defteri: dönem sekmeleri, tarih seçici, grafikler ve listeler.
 * Veri admin/kazanc.php?ajax=1 adresinden gelir; ilk paket sayfaya gömülüdür.
 */
jQuery(function ($) {
  'use strict';

  var esc = window.ATELIER.esc;
  var SAGE = '#3D5A4C', GOLD = '#C48A24', INK = '#1F1C18';
  var COLORS = [SAGE, GOLD, '#B84A39', '#8C7355'];
  var report = window.ATELIER_LEDGER, period = report.period, day = report.date;
  var chart = null, ring = null, request = null;

  function money(v) {
    return '₺' + Number(v).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function paintCards(s) {
    ['today', 'week', 'month', 'year'].forEach(function (key) {
      var $c = $('[data-card="' + key + '"]');
      $c.find('[data-f="total"]').text(money(s[key].total));
      $c.find('[data-f="count"]').text(s[key].count);
      $c.find('[data-f="average"]').text(money(s[key].average));
    });
    var ch = s.today.change;
    $('[data-f="change"]')
      .text(ch === null ? 'Dün satış yok' : (ch < 0 ? '-%' + Math.abs(ch) : '+%' + ch) + ' düne göre')
      .toggleClass('is-up', ch !== null && ch >= 0)
      .toggleClass('is-down', ch !== null && ch < 0);
    $('#openTotal').text(money(s.open.total));
    $('#openInfo').text(s.open.tables ? s.open.tables + ' açık masa, ' + s.open.count + ' fiş' : 'açık masa yok');
  }

  function paintCharts() {
    if (!window.Chart) {
      $('#ledgerError').text('Grafik kütüphanesi yüklenemedi (internet bağlantısını kontrol edin). Rakamlar aşağıda güncel.').prop('hidden', false);
      return;
    }
    window.Chart.defaults.font.family = "'Lora', serif";
    window.Chart.defaults.color = INK;

    var values = report.series.map(function (x) { return x.total; });
    var best = Math.max.apply(null, values);
    var data = {
      labels: report.series.map(function (x) { return x.label; }),
      datasets: [{
        data: values,
        backgroundColor: values.map(function (v) { return v > 0 && v === best ? GOLD : SAGE; }), // en iyi dilim altın
        borderRadius: 6,
        maxBarThickness: 46
      }]
    };
    if (chart) {
      chart.data = data;
      chart.update();
    } else {
      chart = new window.Chart(document.getElementById('ledgerChart'), {
        type: 'bar',
        data: data,
        options: {
          animation: false, // yönetim panelinde hareket yok
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: INK,
              displayColors: false,
              callbacks: {
                label: function (c) { return money(c.parsed.y); },
                afterLabel: function (c) { return report.series[c.dataIndex].count + ' adisyon'; }
              }
            }
          },
          scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: 'rgba(140, 115, 85, .22)' }, ticks: { callback: function (v) { return '₺' + Number(v).toLocaleString('tr-TR'); } } }
          }
        }
      });
    }

    if (ring) { ring.destroy(); ring = null; }
    if (report.categories.length) {
      ring = new window.Chart(document.getElementById('catChart'), {
        type: 'doughnut',
        data: {
          labels: report.categories.map(function (c) { return c.name; }),
          datasets: [{ data: report.categories.map(function (c) { return c.total; }), backgroundColor: COLORS, borderColor: '#FBF8F2', borderWidth: 2 }]
        },
        options: {
          animation: false,
          maintainAspectRatio: false,
          cutout: '62%',
          plugins: { legend: { display: false }, tooltip: { displayColors: false, callbacks: { label: function (c) { return money(c.parsed); } } } }
        }
      });
    }
  }

  function paintLists() {
    var empty = 'Bu dönemde kapanmış adisyon yok.';
    var top = report.top.length ? report.top[0].total : 0;
    $('#topList').html(report.top.length ? report.top.map(function (i) {
      return '<li><div><b>' + esc(i.name) + '</b><span>' + i.quantity + ' adet</span><strong>' + money(i.total) + '</strong></div>' +
        '<i style="width:' + (top ? Math.round(i.total / top * 100) : 0) + '%"></i></li>';
    }).join('') : '<li class="empty">' + empty + '</li>');

    var sum = report.categories.reduce(function (n, c) { return n + c.total; }, 0);
    $('.ledger__ring').prop('hidden', !report.categories.length);
    $('#catList').html(report.categories.length ? report.categories.map(function (c, n) {
      return '<li><i style="background:' + COLORS[n % COLORS.length] + '"></i><span>' + esc(c.name) + '</span><b>%' + Math.round(c.total / sum * 100) + '</b><small>' + money(c.total) + '</small></li>';
    }).join('') : '<li class="empty">' + empty + '</li>');

    $('#recentRows').html(report.recent.length ? report.recent.map(function (o) {
      return '<tr><td>' + esc(o.date) + ' <br>' + esc(o.time) + '</td><td>' + esc(o.table) + '</td><td>' + esc(o.items) + '</td><td>' + money(o.total) + '</td></tr>';
    }).join('') : '<tr><td colspan="4" class="empty">' + empty + '</td></tr>');
  }

  function paintControls() {
    $('[data-period]').attr('aria-pressed', function () { return String($(this).data('period') === period); });
    $('#pickDay').val(day).prop('hidden', period === 'monthly' || period === 'yearly');
    $('#pickMonth').val(day.slice(0, 7)).prop('hidden', period !== 'monthly');
    $('#pickYear').val(day.slice(0, 4)).prop('hidden', period !== 'yearly');
    $('#pickLabel').text({ daily: 'Gün', weekly: 'Son gün', monthly: 'Ay', yearly: 'Yıl' }[period]);
    $('#csvLink').attr('href', 'kazanc.php?export=csv&period=' + period + '&date=' + day);
  }

  function paint() {
    paintCards(report.summary);
    $('#rangeTitle').text(report.title + ': ' + money(report.selected.total) + ', ' + report.selected.count + ' adisyon');
    paintLists();
    paintCharts();
  }

  function load() {
    if (request) { request.abort(); }
    paintControls();
    request = $.getJSON('kazanc.php', { ajax: 1, period: period, date: day })
      .done(function (res) {
        report = res;
        $('#ledgerError').prop('hidden', true);
        paint();
      })
      .fail(function (xhr, status) {
        if (status === 'abort') { return; }
        $('#ledgerError').text((xhr.responseJSON && xhr.responseJSON.message) || 'Kazanç verisi alınamadı. Bağlantınızı kontrol edip yeniden deneyin.').prop('hidden', false);
      });
  }

  $('[data-period]').on('click', function () { period = $(this).data('period'); load(); });
  $('#pickDay').on('change', function () { if (this.value) { day = this.value; load(); } });
  $('#pickMonth').on('change', function () { if (this.value) { day = this.value + '-01'; load(); } });
  $('#pickYear').on('change', function () { day = this.value + '-01-01'; load(); });

  paintControls();
  paint();
  /* Dar ekranda sekme çubuğu kayar; açık olan sekme görünür olsun */
  var tabs = document.querySelector('.admin-tabs');
  tabs.scrollLeft = tabs.scrollWidth;
  /* Açık tutar ve bugünün cirosu güncel kalsın */
  setInterval(function () { if (!document.hidden) { load(); } }, 30000);
});
