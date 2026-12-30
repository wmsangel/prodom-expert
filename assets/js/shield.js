/**
 * «Схема щитка» для /calc/moshchnost-i-gruppy/: список групповых линий и
 * однолинейная схема в SVG. Всё считается и рисуется в браузере.
 * Сечения и номиналы — в пределах допустимых токов ПУЭ, табл. 1.3.4; УЗО — ПУЭ 7.1.79.
 */
(function (root) {
  'use strict';

  var APPLIANCES = [
    ['varochnaya', 'Варочная панель', 32, '6'],
    ['duhovka', 'Духовой шкаф', 16, '2,5'],
    ['posudomoyka', 'Посудомоечная машина', 16, '2,5'],
    ['stiralka', 'Стиральная машина', 16, '2,5'],
    ['suhilka', 'Сушильная машина', 16, '2,5'],
    ['boyler', 'Водонагреватель', 16, '2,5'],
    ['teplyypol', 'Тёплый пол', 16, '2,5']
  ];

  /** v — значения формы, g — число групп света, розеток и санузлов из расчёта. */
  function lines(v, g) {
    var out = [], i;
    for (i = 1; i <= g.light; i++) { out.push({ name: 'Свет, группа ' + i, amp: 10, mm: '1,5', rcd: false }); }
    out.push({ name: 'Розетки кухни', amp: 16, mm: '2,5', rcd: true });
    for (i = 1; i < g.sockets; i++) {
      out.push({ name: 'Розетки, комната ' + i + (v.kondicioner && i === 1 ? ' + кондиционер' : ''), amp: 16, mm: '2,5', rcd: true });
    }
    for (i = 1; i <= g.bath; i++) { out.push({ name: g.bath > 1 ? 'Санузел ' + i : 'Санузел', amp: 16, mm: '2,5', rcd: true }); }
    APPLIANCES.forEach(function (a) {
      if (v[a[0]]) { out.push({ name: a[1], amp: a[2], mm: a[3], rcd: true }); }
    });
    return out;
  }

  var INK = '#1f2430', MUTED = '#5b6270', RED = '#a93226', X = 30, ROW = 46, TOP = 150;

  function line(x1, y1, x2, y2, extra) {
    return '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="' + INK + '" stroke-width="1.8"' + (extra || '') + '/>';
  }
  function text(x, y, size, str, fill, bold) {
    return '<text x="' + x + '" y="' + y + '" font-size="' + size + '" fill="' + (fill || INK) + '"' + (bold ? ' font-weight="700"' : '') + '>' + str + '</text>';
  }
  /** Обозначение автомата: разомкнутый контакт с крестиком на неподвижном выводе. */
  function breakerH(x, y) {
    return line(x + 8, y, x + 28, y - 11) + line(x + 25, y - 4, x + 33, y + 4) + line(x + 25, y + 4, x + 33, y - 4) + line(x, y, x + 8, y);
  }

  /** input — номинал вводного автомата, А; list — из lines(). Ширина 360, чтобы читалось на телефоне. */
  function svg(list, input) {
    var all = list.length + 2, H = TOP + all * ROW + 22;
    var s = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 360 ' + H + '" width="360" height="' + H + '" font-family="Arial, sans-serif" role="img" aria-label="Однолинейная схема квартирного щитка: ' + list.length + ' групп">' +
      '<rect width="360" height="' + H + '" fill="#ffffff"/>';
    // ввод: автомат на вертикали, затем счётчик и шина
    s += text(X + 16, 18, 12, 'Ввод ~230 В', MUTED);
    s += line(X, 8, X, 32) + line(X, 58, X - 11, 36) + line(X - 4, 28, X + 4, 36) + line(X - 4, 36, X + 4, 28) + line(X, 58, X, 70);
    s += text(X + 16, 44, 13, 'Вводной автомат ' + input + ' А', INK, true);
    s += '<rect x="' + (X - 14) + '" y="70" width="28" height="28" fill="none" stroke="' + INK + '" stroke-width="1.8"/>' + text(X - 9, 89, 12, 'Wh');
    s += text(X + 26, 89, 12, 'Счётчик (если стоит в щите)', MUTED);
    s += line(X, 98, X, TOP + (all - 1) * ROW);
    s += text(X + 16, 122, 12, 'Групповые линии', MUTED);
    for (var i = 0; i < all; i++) {
      var y = TOP + i * ROW, l = list[i];
      s += '<circle cx="' + X + '" cy="' + y + '" r="3.2" fill="' + INK + '"/>';
      if (!l) {
        s += line(X, y, X + 62, y, ' stroke-dasharray="4 4"') + text(X + 74, y + 4, 12, 'Резерв в боксе', MUTED);
        continue;
      }
      s += breakerH(X, y);
      s += line(X + 29, y, X + 62, y);
      s += text(X + 2, y - 15, 10, 'QF' + (i + 1), MUTED);
      s += text(X + 74, y - 3, 13, l.name, INK, true);
      s += text(X + 74, y + 14, 11.5, l.amp + ' А · 3×' + l.mm + ' мм²' + (l.rcd ? ' · <tspan fill="' + RED + '">УЗО ≤30 мА</tspan>' : ''), INK);
    }
    s += text(12, H - 8, 10, 'prodom-expert.com · ориентировочная схема, не проект', MUTED);
    return s + '</svg>';
  }

  var api = { lines: lines, svg: svg };
  if (typeof module !== 'undefined' && module.exports) { module.exports = api; return; }
  root.DomShield = api;

  var TOOL = 'moshchnost-i-gruppy';
  function track(name, params) { if (root.duTrack) { root.duTrack(name, params); } }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-shield]');
    if (!btn) { return; }
    var box = btn.closest('.shield'), el = box && box.querySelector('svg');
    if (!el) { return; }
    if (btn.getAttribute('data-shield') === 'svg') {
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(el)], { type: 'image/svg+xml' }));
      a.download = 'shema-shchitka.svg';
      document.body.appendChild(a); a.click(); a.remove();
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 2000);
      track('download', { tool: TOOL, format: 'svg' });
    } else {
      var sheet = document.createElement('div');
      sheet.className = 'shield-sheet';
      sheet.appendChild(el.cloneNode(true));
      document.body.appendChild(sheet);
      document.body.classList.add('print-shield');
      var clean = function () { document.body.classList.remove('print-shield'); sheet.remove(); root.removeEventListener('afterprint', clean); };
      root.addEventListener('afterprint', clean);
      track('print', { tool: TOOL });
      root.print();
    }
  });

  // «увидел схему» — один раз за визит; блок результата перерисовывается, поэтому проверяем по прокрутке
  var seen = false;
  root.addEventListener('scroll', function check() {
    if (seen) { return; }
    var box = document.querySelector('.shield');
    if (box && box.getBoundingClientRect().top < root.innerHeight * 0.6) {
      seen = true;
      root.removeEventListener('scroll', check);
      track('tool_result_seen', { tool: TOOL, part: 'scheme' });
    }
  }, { passive: true });
})(typeof window !== 'undefined' ? window : this);
