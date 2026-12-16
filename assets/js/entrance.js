/**
 * Ana sayfa giriş sahnesi: bekleme videosu, kapı açılışı ve hedef sayfaya geçiş.
 * body.motion-off ya da "hareketi azalt" tercihinde ilk kare sabit gösterilir, geçiş anında yapılır.
 */
(function () {
  'use strict';

  var DOOR_VIDEO_DURATION_MS = 20032; // kapiaciliyor.mp4 dosyasının toplam süresi
  var DOOR_START_MS = 11000;          // kapıya yaklaşma başlar
  var DOOR_END_MS = Math.min(15000, DOOR_VIDEO_DURATION_MS); // içeri girildi; video sonra dışarı döner
  var VEIL_MS = 400;                  // sondaki krem ışık

  var gate = document.getElementById('gate');
  if (!gate) { return; }

  var bg = gate.querySelector('.gate__bg');
  var canvas = gate.querySelector('.gate__still');
  var door = gate.querySelector('.gate__door');
  var skip = gate.querySelector('.gate__skip');
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  var target = '';
  var watch = 0;
  var guard = 0;
  var drawn = false;

  function still() { return document.body.classList.contains('motion-off') || reduced.matches; }

  function toStart() {
    if (door.readyState > 0) { door.currentTime = DOOR_START_MS / 1000; }
  }

  function preloadDoor() {
    if (!door || door.getAttribute('src')) { return; }
    door.addEventListener('loadedmetadata', toStart);
    door.preload = 'auto';
    door.src = door.getAttribute('data-src');
  }

  /* Sabit görüntü: bekleme videosunun ilk karesi bir kez çizilir */
  function drawStill() {
    if (drawn || !bg || bg.readyState < 2) { return; }
    var probe = document.createElement('video');
    probe.muted = true;
    probe.preload = 'auto';
    probe.addEventListener('loadeddata', function () {
      canvas.getContext('2d').drawImage(probe, 0, 0, canvas.width, canvas.height);
      gate.classList.add('has-still');
    });
    probe.src = bg.currentSrc;
    drawn = true;
  }

  function apply() {
    var off = still();
    gate.classList.toggle('is-still', off);
    if (bg) {
      if (off) {
        bg.pause();
        drawStill();
      } else {
        var played = bg.play();
        if (played) { played.catch(function () { /* otomatik oynatma engellenirse ilk kare kalır */ }); }
      }
    }
    if (!off) { preloadDoor(); }
  }

  function go() {
    var url = target;
    if (!url) { return; }
    target = '';
    clearInterval(watch);
    clearTimeout(guard);
    window.location.assign(url);
  }

  function reset() {
    target = '';
    clearInterval(watch);
    clearTimeout(guard);
    gate.classList.remove('is-leaving', 'is-veiled');
    document.body.classList.remove('gate-leaving');
    skip.hidden = true;
    if (door) { door.pause(); toStart(); }
    apply();
  }

  function enter(ev) {
    if (ev.button !== 0 || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) { return; }
    if (still() || !door || !door.getAttribute('src') || door.error) { return; } // bağlantı doğrudan açılır
    ev.preventDefault();
    if (target) { return; }
    target = ev.currentTarget.href;
    gate.classList.add('is-leaving');
    document.body.classList.add('gate-leaving');
    skip.hidden = false;
    skip.focus({ preventScroll: true });
    if (Math.abs(door.currentTime * 1000 - DOOR_START_MS) > 50) { toStart(); }
    var played = door.play();
    if (played) { played.catch(go); }
    watch = setInterval(function () {
      var now = door.currentTime * 1000;
      if (now >= DOOR_END_MS - VEIL_MS) { gate.classList.add('is-veiled'); }
      if (now >= DOOR_END_MS || door.ended) { go(); }
    }, 40);
    guard = setTimeout(go, DOOR_END_MS - DOOR_START_MS + 4000); // video takılırsa da içeri girilir
  }

  Array.prototype.forEach.call(gate.querySelectorAll('[data-enter]'), function (link) {
    link.addEventListener('click', enter);
  });
  if (door) { door.addEventListener('error', go); }
  skip.addEventListener('click', go);
  if (bg) { bg.addEventListener('loadeddata', function () { if (still()) { bg.pause(); drawStill(); } }); }
  new MutationObserver(function () { if (!target) { apply(); } })
    .observe(document.body, { attributes: true, attributeFilter: ['class'] });
  if (reduced.addEventListener) { reduced.addEventListener('change', apply); }
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) { reset(); } });
  apply();
})();
