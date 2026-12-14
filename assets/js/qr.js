/* =====================================================================
 * Bağımlılıksız QR kod üretici (ISO/IEC 18004, bayt kipi, M düzeyi hata düzeltme).
 * Kullanım: AtelierQR.svg('https://…')  ->  <svg> metni
 * Sürüm 1-10 desteklenir; en fazla 213 baytlık bağlantı için yeterlidir.
 * =================================================================== */
window.AtelierQR = (function () {
  'use strict';

  /* Sürüm 1..10 için M düzeyi tabloları */
  var TOTAL = [26, 44, 70, 100, 134, 172, 196, 242, 292, 346];
  var ECC = [10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
  var BLOCKS = [1, 1, 1, 2, 2, 4, 4, 4, 5, 5];
  var ALIGN = [[], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

  /* ---- Reed-Solomon, GF(256) ---- */
  function mul(x, y) {
    var z = 0;
    for (var i = 7; i >= 0; i--) {
      z = (z << 1) ^ ((z >>> 7) * 0x11D);
      z ^= ((y >>> i) & 1) * x;
    }
    return z;
  }
  function divisor(degree) {
    var res = [], root = 1;
    for (var i = 0; i < degree; i++) { res.push(i === degree - 1 ? 1 : 0); }
    for (i = 0; i < degree; i++) {
      for (var j = 0; j < degree; j++) {
        res[j] = mul(res[j], root);
        if (j + 1 < degree) { res[j] ^= res[j + 1]; }
      }
      root = mul(root, 2);
    }
    return res;
  }
  function remainder(data, div) {
    var res = div.map(function () { return 0; });
    data.forEach(function (b) {
      var f = b ^ res.shift();
      res.push(0);
      div.forEach(function (c, i) { res[i] ^= mul(c, f); });
    });
    return res;
  }

  /* ---- Metin -> kod sözcükleri ---- */
  function codewords(bytes) {
    var v = 0;
    while (v < 10 && bytes.length * 8 + 4 + (v === 9 ? 16 : 8) > (TOTAL[v] - ECC[v] * BLOCKS[v]) * 8) { v++; }
    if (v === 10) { throw new Error('QR için bağlantı çok uzun'); }
    var capacity = TOTAL[v] - ECC[v] * BLOCKS[v], bits = [];
    var put = function (value, n) { for (var i = n - 1; i >= 0; i--) { bits.push((value >>> i) & 1); } };
    put(4, 4);
    put(bytes.length, v === 9 ? 16 : 8);
    bytes.forEach(function (b) { put(b, 8); });
    put(0, Math.min(4, capacity * 8 - bits.length));
    put(0, (8 - bits.length % 8) % 8);
    for (var pad = 0xEC; bits.length < capacity * 8; pad ^= 0xFD) { put(pad, 8); }
    var data = [];
    for (var i = 0; i < bits.length; i += 8) { data.push(parseInt(bits.slice(i, i + 8).join(''), 2)); }

    /* Bloklara böl, hata düzeltme ekle, sırayla harmanla */
    var n = BLOCKS[v], shortLen = Math.floor(capacity / n), longs = capacity % n, div = divisor(ECC[v]), blocks = [], at = 0;
    for (var b = 0; b < n; b++) {
      var part = data.slice(at, at += shortLen + (b >= n - longs ? 1 : 0));
      blocks.push({ data: part, ecc: remainder(part, div) });
    }
    var out = [];
    for (i = 0; i <= shortLen; i++) { blocks.forEach(function (k) { if (i < k.data.length) { out.push(k.data[i]); } }); }
    for (i = 0; i < ECC[v]; i++) { blocks.forEach(function (k) { out.push(k.ecc[i]); }); }
    return { version: v + 1, words: out };
  }

  var MASKS = [
    function (x, y) { return (x + y) % 2 === 0; },
    function (x, y) { return y % 2 === 0; },
    function (x) { return x % 3 === 0; },
    function (x, y) { return (x + y) % 3 === 0; },
    function (x, y) { return (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0; },
    function (x, y) { return x * y % 2 + x * y % 3 === 0; },
    function (x, y) { return (x * y % 2 + x * y % 3) % 2 === 0; },
    function (x, y) { return ((x + y) % 2 + x * y % 3) % 2 === 0; }
  ];

  function matrix(text) {
    var bytes = unescape(encodeURIComponent(text)).split('').map(function (c) { return c.charCodeAt(0); });
    var cw = codewords(bytes), size = cw.version * 4 + 17, m = [], fixed = [], x, y, i;
    for (y = 0; y < size; y++) { m.push(new Array(size).fill(false)); fixed.push(new Array(size).fill(false)); }
    var set = function (px, py, dark) { m[py][px] = !!dark; fixed[py][px] = true; };

    /* Sabit desenler */
    for (i = 0; i < size; i++) { set(6, i, i % 2 === 0); set(i, 6, i % 2 === 0); }
    [[3, 3], [size - 4, 3], [3, size - 4]].forEach(function (c) {
      for (var dy = -4; dy <= 4; dy++) {
        for (var dx = -4; dx <= 4; dx++) {
          var d = Math.max(Math.abs(dx), Math.abs(dy)), px = c[0] + dx, py = c[1] + dy;
          if (px >= 0 && px < size && py >= 0 && py < size) { set(px, py, d !== 2 && d !== 4); }
        }
      }
    });
    var al = ALIGN[cw.version - 1], last = al.length - 1;
    al.forEach(function (ax, a) {
      al.forEach(function (ay, b) {
        if ((a === 0 && b === 0) || (a === 0 && b === last) || (a === last && b === 0)) { return; }
        for (var dy = -2; dy <= 2; dy++) { for (var dx = -2; dx <= 2; dx++) { set(ax + dx, ay + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1); } }
      });
    });
    var format = function (mask) {
      var rem = mask;                       /* M düzeyinin biçim bitleri 00 */
      for (var k = 0; k < 10; k++) { rem = (rem << 1) ^ ((rem >>> 9) * 0x537); }
      var bits = (mask << 10 | rem) ^ 0x5412, bit = function (n) { return (bits >>> n) & 1; };
      for (k = 0; k <= 5; k++) { set(8, k, bit(k)); }
      set(8, 7, bit(6)); set(8, 8, bit(7)); set(7, 8, bit(8));
      for (k = 9; k < 15; k++) { set(14 - k, 8, bit(k)); }
      for (k = 0; k < 8; k++) { set(size - 1 - k, 8, bit(k)); }
      for (k = 8; k < 15; k++) { set(8, size - 15 + k, bit(k)); }
      set(8, size - 8, true);
    };
    format(0);
    if (cw.version >= 7) {
      var r = cw.version;
      for (i = 0; i < 12; i++) { r = (r << 1) ^ ((r >>> 11) * 0x1F25); }
      var info = cw.version << 12 | r;
      for (i = 0; i < 18; i++) {
        var p = size - 11 + i % 3, q = Math.floor(i / 3), on = (info >>> i) & 1;
        set(p, q, on);
        set(q, p, on);
      }
    }

    /* Veri: sağdan sola ikişer sütun, zikzak */
    var n = 0;
    for (var right = size - 1; right >= 1; right -= 2) {
      if (right === 6) { right = 5; }
      for (var vert = 0; vert < size; vert++) {
        for (var j = 0; j < 2; j++) {
          x = right - j;
          y = ((right + 1) & 2) === 0 ? size - 1 - vert : vert;
          if (!fixed[y][x] && n < cw.words.length * 8) {
            m[y][x] = ((cw.words[n >>> 3] >>> (7 - (n & 7))) & 1) === 1;
            n++;
          }
        }
      }
    }

    /* En düşük cezalı maskeyi seç */
    var flip = function (mask) { for (var b = 0; b < size; b++) { for (var a = 0; a < size; a++) { if (!fixed[b][a] && MASKS[mask](a, b)) { m[b][a] = !m[b][a]; } } } };
    var best = 0, low = Infinity;
    for (i = 0; i < 8; i++) {
      flip(i); format(i);
      var score = penalty(m, size);
      if (score < low) { low = score; best = i; }
      flip(i);
    }
    flip(best); format(best);
    return m;
  }

  function penalty(m, size) {
    var score = 0, dark = 0, x, y;
    var line = function (get) {
      var run = 1, s = '';
      for (var i = 0; i < size; i++) {
        s += get(i) ? '1' : '0';
        if (i && get(i) === get(i - 1)) { run++; if (run === 5) { score += 3; } else if (run > 5) { score++; } } else { run = 1; }
      }
      for (i = 0; i + 11 <= size; i++) { var t = s.substr(i, 11); if (t === '10111010000' || t === '00001011101') { score += 40; } }
    };
    for (y = 0; y < size; y++) { (function (r) { line(function (i) { return m[r][i]; }); line(function (i) { return m[i][r]; }); })(y); }
    for (y = 0; y < size; y++) {
      for (x = 0; x < size; x++) {
        if (m[y][x]) { dark++; }
        if (x && y && m[y][x] === m[y][x - 1] && m[y][x] === m[y - 1][x] && m[y][x] === m[y - 1][x - 1]) { score += 3; }
      }
    }
    return score + Math.floor(Math.abs(dark * 20 - size * size * 10) / (size * size)) * 10;
  }

  return {
    matrix: matrix,
    svg: function (text) {
      var m = matrix(text), size = m.length, d = '';
      m.forEach(function (row, y) { row.forEach(function (on, x) { if (on) { d += 'M' + (x + 4) + ' ' + (y + 4) + 'h1v1h-1z'; } }); });
      return '<svg viewBox="0 0 ' + (size + 8) + ' ' + (size + 8) + '" shape-rendering="crispEdges" role="img" aria-label="QR kod"><path fill="#fff" d="M0 0h' + (size + 8) + 'v' + (size + 8) + 'H0z"/><path fill="#000" d="' + d + '"/></svg>';
    }
  };
})();
