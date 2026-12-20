/**
 * Ana sayfa giriş sahnesi: bekleme görüntüsü, hızlı kapı açılışı ve hedef sayfaya geçiş.
 * Video (mp4/webm) ya da gif olabilir; uzantıyı index.php algılar.
 * body.motion-off ya da "hareketi azalt" tercihinde ilk kare sabit gösterilir, geçiş anında yapılır.
 */
(function () {
  'use strict';

  var DOOR_EXIT_VIDEO_MS = 750;  // video kapı: tıklamadan yönlendirmeye en fazla bu kadar
  var DOOR_EXIT_MS = 1250;       // gif kapı: gifin süresine göre ayarlayın
  var VEIL_MS = 200;             // sondaki krem-altın ışık (style.css .gate__veil ile aynı)
  var DOOR_RATE = 2.7;           // video oynatma hızı
  var DOOR_START_MS = 0;         // kapı videosu kapıya yaklaşma anından başlayacak biçimde kırpıldı
  var gate = document.getElementById('gate');
  if (!gate) { return; }

  var bg = gate.querySelector('.gate__bg');
  var canvas = gate.querySelector('.gate__still');
  var door = gate.querySelector('.gate__door');
  var skip = gate.querySelector('.gate__skip');
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  var bgIsVideo = bg && bg.tagName === 'VIDEO';
  var doorIsVideo = door && door.tagName === 'VIDEO';
  var target = '';
  var veilTimer = 0;
  var goTimer = 0;
  var drawn = false;

  function still() { return document.body.classList.contains('motion-off') || reduced.matches; }

  function toStart() {
    if (doorIsVideo && door.readyState > 0) { door.currentTime = DOOR_START_MS / 1000; }
  }

  function preloadDoor() {
    if (!door || door.getAttribute('src')) { return; }
    if (doorIsVideo) {
      door.addEventListener('loadedmetadata', toStart);
      door.preload = 'auto';
      door.src = door.getAttribute('data-src');
    } else {
      new Image().src = door.getAttribute('data-src'); // gif, tıklanana kadar yalnızca önbelleğe alınır
    }
  }

  function paintStill(source) {
    canvas.getContext('2d').drawImage(source, 0, 0, canvas.width, canvas.height);
    gate.classList.add('has-still');
  }

  /* Sabit görüntü: bekleme videosunun ya da gifin ilk karesi bir kez çizilir */
  function drawStill() {
    if (drawn || !bg) { return; }
    if (!bgIsVideo) {
      if (bg.complete && bg.naturalWidth) { drawn = true; paintStill(bg); }
      return;
    }
    if (bg.readyState < 2) { return; }
    var probe = document.createElement('video');
    probe.muted = true;
    probe.preload = 'auto';
    probe.addEventListener('loadeddata', function () { paintStill(probe); });
    probe.src = bg.currentSrc;
    drawn = true;
  }

  function apply() {
    var off = still();
    gate.classList.toggle('is-still', off);
    if (off) {
      if (bgIsVideo) { bg.pause(); }
      drawStill();
      return;
    }
    if (bgIsVideo) {
      var played = bg.play();
      if (played) { played.catch(function () { /* otomatik oynatma engellenirse ilk kare kalır */ }); }
    }
    preloadDoor();
  }

  function clearTimers() {
    clearTimeout(veilTimer);
    clearTimeout(goTimer);
  }

  function go() {
    var url = target;
    if (!url) { return; }
    target = '';
    clearTimers();
    /* Hedef sayfa krem ışığın içinden açılır */
    if (!still()) {
      try { sessionStorage.setItem('fareDoorTransition', '1'); } catch (err) { /* özel mod */ }
    }
    window.location.assign(url);
  }

  function reset() {
    target = '';
    clearTimers();
    gate.classList.remove('is-leaving', 'is-veiled');
    document.body.classList.remove('gate-leaving');
    skip.hidden = true;
    if (doorIsVideo) { door.pause(); toStart(); } else if (door) { door.removeAttribute('src'); }
    apply();
  }

  function enter(ev) {
    if (ev.button !== 0 || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) { return; }
    if (still() || !door || (doorIsVideo && (!door.getAttribute('src') || door.error))) { return; } // bağlantı doğrudan açılır
    ev.preventDefault();
    if (target) { return; }
    target = ev.currentTarget.href;
    var total = doorIsVideo ? DOOR_EXIT_VIDEO_MS : DOOR_EXIT_MS;
    gate.classList.add('is-leaving');
    document.body.classList.add('gate-leaving');
    skip.hidden = false;
    skip.focus({ preventScroll: true });
    if (doorIsVideo) {
      if (Math.abs(door.currentTime * 1000 - DOOR_START_MS) > 50) { toStart(); }
      door.playbackRate = DOOR_RATE;
      var played = door.play();
      if (played) { played.catch(go); }
    } else {
      door.src = door.getAttribute('data-src');
    }
    /* Süre zamanlayıcıyla sınırlıdır: görüntü takılsa da içeri girilir */
    veilTimer = setTimeout(function () { gate.classList.add('is-veiled'); }, total - VEIL_MS);
    goTimer = setTimeout(go, total);
  }

  Array.prototype.forEach.call(gate.querySelectorAll('[data-enter]'), function (link) {
    link.addEventListener('click', enter);
  });
  if (door) { door.addEventListener('error', go); }
  skip.addEventListener('click', go);
  if (bg) {
    bg.addEventListener(bgIsVideo ? 'loadeddata' : 'load', function () {
      if (!still()) { return; }
      if (bgIsVideo) { bg.pause(); }
      drawStill();
    });
  }
  new MutationObserver(function () { if (!target) { apply(); } })
    .observe(document.body, { attributes: true, attributeFilter: ['class'] });
  if (reduced.addEventListener) { reduced.addEventListener('change', apply); }
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) { reset(); } });
  apply();
})();
