/**
 * «Проверить смету ремонта»: арифметика, повторы и единицы измерения.
 * Всё считается в браузере. Содержимое сметы не попадает ни в адрес страницы,
 * ни в события аналитики (поэтому форма не использует DomCalc).
 * Чистые функции экспортируются для теста: scripts/static/test-smeta-check.js
 */
(function (root) {
  'use strict';

  var TOL = 1; // ₽: расхождение в пределах рубля считаем округлением

  /** «12 500,50 ₽» → 12500.5; пусто или не число → null. */
  function num(s) {
    var t = String(s == null ? '' : s).replace(/(руб\.?|рублей|₽|р\.)/gi, '').replace(/[\s\u00a0\u202f]/g, '');
    if (t === '') { return null; }
    var c = t.lastIndexOf(','), d = t.lastIndexOf('.');
    if (c > -1 && d > -1) { t = c > d ? t.replace(/\./g, '').replace(',', '.') : t.replace(/,/g, ''); }
    else { t = t.replace(',', '.'); }
    return /^-?\d+(\.\d+)?$/.test(t) ? parseFloat(t) : null;
  }

  var UNITS = [
    [/^(м2|м²|квм|мкв|квадрм|квметр(а|ов)?)$/, 'м²'],
    [/^(м3|м³|кубм|мкуб|куб)$/, 'м³'],
    [/^(погм|пм|мп|мпог|погонм|погонныхм(етров)?)$/, 'пог. м'],
    [/^(м|метр(а|ов)?)$/, 'м'],
    [/^(шт|штук[аи]?|ед)$/, 'шт'],
    [/^(компл|комплект|к-т|кт|набор)$/, 'компл'],
    [/^(усл|услуга)$/, 'услуга'],
    [/^(точк[аи]|точек|тчк)$/, 'точка'],
    [/^(кг)$/, 'кг'], [/^(т|тн|тонн[аы]?)$/, 'т'], [/^(л|литр(а|ов)?)$/, 'л'],
    [/^(меш|мешок|мешков)$/, 'мешок'], [/^(час|ч)$/, 'час'], [/^(смен[аы])$/, 'смена']
  ];
  function unitKey(u) {
    var t = String(u || '').toLowerCase().replace(/ё/g, 'е').replace(/[\s\u00a0.\/]/g, '');
    if (t === '') { return ''; }
    for (var i = 0; i < UNITS.length; i++) { if (UNITS[i][0].test(t)) { return UNITS[i][1]; } }
    return t;
  }

  /** Название без регистра, знаков и порядка слов — чтобы найти повторы. */
  function nameKey(s) {
    return String(s || '').toLowerCase().replace(/ё/g, 'е')
      .replace(/[^a-zа-я0-9]+/g, ' ').trim().split(' ').sort().join(' ');
  }

  function money(v) {
    var r = Math.round(v * 100) / 100, p = Math.abs(r).toFixed(r % 1 ? 2 : 0).split('.');
    return (r < 0 ? '−' : '') + p[0].replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0') + (p[1] ? ',' + p[1] : '') + '\u00a0₽';
  }

  /** Текст из таблицы (табуляция или «;») → позиции и заявленный итог. */
  function parsePaste(text) {
    var lines = String(text || '').split(/\r?\n/).filter(function (l) { return l.trim() !== ''; });
    var sep = lines.some(function (l) { return l.indexOf('\t') > -1; }) ? '\t' : ';';
    var map = null, rows = [], total = null, skipped = 0;
    lines.forEach(function (line) {
      var c = line.split(sep).map(function (x) { return x.trim().replace(/^"(.*)"$/, '$1').replace(/""/g, '"'); });
      var low = c.map(function (x) { return x.toLowerCase(); });
      var find = function (re) { for (var i = 0; i < low.length; i++) { if (re.test(low[i])) { return i; } } return -1; };
      if (!map && find(/наимен|работ|позиц|материал/) > -1 && find(/кол|объ[её]м/) > -1) {
        map = { name: find(/наимен|работ|позиц|материал/), unit: find(/^ед|изм/), qty: find(/кол|объ[её]м/),
          price: find(/цена|расцен|за ед/), sum: find(/сумм|стоим|всего|итого/) };
        return;
      }
      var first = c.filter(function (x) { return x !== ''; })[0] || '';
      if (map ? /^(итого|всего)/i.test(c[map.name] || first) : /^(итого|всего)/i.test(first)) {
        for (var k = c.length - 1; k >= 0; k--) { if (num(c[k]) !== null) { total = num(c[k]); break; } }
        skipped++;
        return;
      }
      var r;
      if (map) {
        var at = function (i) { return i > -1 && c[i] !== undefined ? c[i] : ''; };
        r = { name: at(map.name), unit: at(map.unit), qty: at(map.qty), price: at(map.price), sum: at(map.sum) };
      } else {
        var o = (c.length > 4 && num(c[0]) !== null && num(c[1]) === null) ? 1 : 0; // первый столбец — номер по порядку
        r = { name: c[o] || '', unit: c[o + 1] || '', qty: c[o + 2] || '', price: c[o + 3] || '', sum: c[o + 4] || '' };
      }
      if (num(r.qty) === null && num(r.price) === null && num(r.sum) === null) { skipped++; return; }
      rows.push(r);
    });
    return { rows: rows, total: total, skipped: skipped };
  }

  /**
   * rows: [{name, unit, qty, price, sum}] (строки как введены), stated — итог из сметы.
   * Номера строк в замечаниях — по порядку в таблице, с 1.
   */
  function analyze(rows, stated) {
    var items = [], issues = [], total = 0, calc = 0, counted = 0;
    var add = function (type, list, text) { issues.push({ type: type, rows: list, text: text }); };
    rows.forEach(function (r, i) {
      var filled = [r.name, r.unit, r.qty, r.price, r.sum].some(function (x) { return String(x || '').trim() !== ''; });
      if (!filled) { return; }
      var n = i + 1, q = num(r.qty), p = num(r.price), s = num(r.sum);
      var name = String(r.name || '').trim(), title = name ? '«' + name + '»' : 'без названия';
      var prod = q !== null && p !== null ? Math.round(q * p * 100) / 100 : null;
      items.push({ n: n, name: name, key: nameKey(name), unit: String(r.unit || '').trim(), u: unitKey(r.unit), q: q, p: p, s: s, prod: prod });
      ['qty', 'price', 'sum'].forEach(function (f) {
        if (String(r[f] || '').trim() !== '' && num(r[f]) === null) {
          add('empty', [n], 'Строка ' + n + ' ' + title + ': «' + r[f] + '» в столбце «' + { qty: 'Количество', price: 'Цена', sum: 'Сумма' }[f] + '» не читается как число.');
        }
      });
      if (!name) { add('empty', [n], 'Строка ' + n + ': не указано название работы.'); }
      if (!r.unit || !String(r.unit).trim()) { add('unit', [n], 'Строка ' + n + ' ' + title + ': не указана единица измерения.'); }
      if (q === null || p === null) {
        add('empty', [n], 'Строка ' + n + ' ' + title + ': нет ' + (q === null && p === null ? 'количества и цены' : q === null ? 'количества' : 'цены') + ', умножение проверить нельзя.');
      } else if (q <= 0 || p <= 0) {
        add('empty', [n], 'Строка ' + n + ' ' + title + ': количество или цена равны нулю или меньше нуля.');
      }
      if (prod !== null && s !== null && Math.abs(prod - s) > TOL) {
        add('math', [n], 'Строка ' + n + ' ' + title + ': ' + String(q).replace('.', ',') + ' × ' + money(p) + ' = ' + money(prod) + ', а в смете ' + money(s) + ' (разница ' + money(s - prod) + ').');
      }
      var line = s !== null ? s : prod;
      if (line !== null) { total += line; counted++; }
      calc += prod !== null ? prod : (s !== null ? s : 0);
    });
    total = Math.round(total * 100) / 100;
    calc = Math.round(calc * 100) / 100;

    if (stated !== null && counted) {
      if (Math.abs(stated - total) > TOL) {
        add('total', [], 'Итог в смете ' + money(stated) + ', а строки в сумме дают ' + money(total) + ' (разница ' + money(stated - total) + ').');
      }
      if (Math.abs(calc - total) > TOL && Math.abs(stated - calc) > TOL) {
        add('total', [], 'Если пересчитать каждую строку как количество × цена, получится ' + money(calc) + '.');
      }
    }

    var groups = {};
    items.forEach(function (it) { if (it.key) { (groups[it.key] = groups[it.key] || []).push(it); } });
    Object.keys(groups).forEach(function (k) {
      var g = groups[k];
      if (g.length < 2) { return; }
      var ns = g.map(function (x) { return x.n; }), head = '«' + g[0].name + '», строки ' + ns.join(', ');
      var units = g.map(function (x) { return x.u; }).filter(function (u, i, a) { return u && a.indexOf(u) === i; });
      if (units.length > 1) { add('unit', ns, head + ': одна работа посчитана в разных единицах (' + units.join(', ') + ').'); }
      var same = g.every(function (x) { return x.u === g[0].u && x.p === g[0].p && x.q === g[0].q; });
      add('dup', ns, head + (same ? ': строки полностью повторяются. Проверьте, не внесена ли работа дважды.'
        : ': название повторяется. Уточните, это разные помещения и объёмы или повтор.'));
    });

    var spell = {};
    items.forEach(function (it) {
      if (!it.u) { return; }
      var w = it.unit.toLowerCase().replace(/[\s.]/g, '');
      spell[it.u] = spell[it.u] || {};
      if (!spell[it.u][w]) { spell[it.u][w] = it.unit; }
    });
    Object.keys(spell).forEach(function (u) {
      var v = Object.keys(spell[u]).map(function (w) { return spell[u][w]; });
      if (v.length > 1) { add('spell', [], 'Одна и та же единица (' + u + ') записана по-разному: ' + v.join(', ') + '.'); }
    });

    return { items: items, issues: issues, count: items.length, total: total, calc: calc, stated: stated };
  }

  var api = { num: num, unitKey: unitKey, nameKey: nameKey, parsePaste: parsePaste, analyze: analyze, money: money };
  if (typeof module !== 'undefined' && module.exports) { module.exports = api; return; }

  /* ── Страница ───────────────────────────────────────────── */
  var doc = root.document, box = doc.querySelector('[data-smeta-check]');
  if (!box) { return; }
  var TOOL = 'proverka-smety', MAX = 500;
  var body = box.querySelector('tbody'), out = box.querySelector('[data-pc-result]');
  var statedEl = box.querySelector('#pc-total'), paste = box.querySelector('#pc-paste'), msg = box.querySelector('[data-pc-msg]');
  var last = null, used = false, timer = null;
  function track(name, p) { if (root.duTrack) { p = p || {}; p.tool = TOOL; p.item = TOOL; root.duTrack(name, p); } }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  var FIELDS = [['name', 'Работа', 'text'], ['unit', 'Единица', 'text'], ['qty', 'Количество', 'decimal'], ['price', 'Цена за единицу, ₽', 'decimal'], ['sum', 'Сумма в смете, ₽', 'decimal']];
  function addRow(data) {
    if (body.rows.length >= MAX) { return null; }
    var tr = doc.createElement('tr');
    tr.innerHTML = '<th scope="row"></th>' + FIELDS.map(function (f) {
      return '<td class="pc-' + f[0] + '" data-l="' + f[1] + '"><input class="ym-disable-keys" type="text" data-f="' + f[0] + '"' +
        (f[2] === 'decimal' ? ' inputmode="decimal"' : '') + (f[0] === 'unit' ? ' list="pc-units"' : '') + ' autocomplete="off"></td>';
    }).join('') + '<td class="pc-del"><button type="button" aria-label="Удалить строку">×</button></td>';
    if (data) { FIELDS.forEach(function (f) { tr.querySelector('[data-f="' + f[0] + '"]').value = data[f[0]] || ''; }); }
    body.appendChild(tr);
    number();
    return tr;
  }
  function number() {
    Array.prototype.forEach.call(body.rows, function (tr, i) {
      tr.cells[0].textContent = i + 1;
      FIELDS.forEach(function (f) { tr.querySelector('[data-f="' + f[0] + '"]').setAttribute('aria-label', f[1] + ', строка ' + (i + 1)); });
    });
  }
  function read() {
    return Array.prototype.map.call(body.rows, function (tr) {
      var r = {};
      FIELDS.forEach(function (f) { r[f[0]] = tr.querySelector('[data-f="' + f[0] + '"]').value; });
      return r;
    });
  }

  var HEAD = { math: 'Умножение в строках', total: 'Итог', dup: 'Повторы', unit: 'Единицы измерения', spell: 'Написание единиц', empty: 'Пустые и нечитаемые поля' };
  function render() {
    var a = analyze(read(), num(statedEl.value));
    last = a;
    Array.prototype.forEach.call(body.rows, function (tr) { tr.classList.remove('pc-flag'); });
    if (!a.count) { out.hidden = true; out.innerHTML = ''; return; }
    a.issues.forEach(function (x) { if (x.type === 'math' || x.type === 'dup') { x.rows.forEach(function (n) { if (body.rows[n - 1]) { body.rows[n - 1].classList.add('pc-flag'); } }); } });
    var h = '<div class="calc-total"><span class="calc-total-label">' + (a.issues.length ? 'Замечаний: ' + a.issues.length : 'Расхождений не найдено') + '</span>' +
      '<span class="calc-total-value">' + money(a.total) + '</span><span class="calc-total-note">сумма строк, проверено позиций: ' + a.count +
      (a.stated !== null ? '; итог в смете ' + money(a.stated) : '; итог из сметы не введён') + '</span></div>';
    Object.keys(HEAD).forEach(function (t) {
      var list = a.issues.filter(function (x) { return x.type === t; });
      if (!list.length) { return; }
      h += '<h3>' + HEAD[t] + '</h3><ul class="pc-list">' + list.map(function (x) { return '<li>' + esc(x.text) + '</li>'; }).join('') + '</ul>';
    });
    h += '<div class="pc-actions"><button type="button" class="btn btn-primary" data-pc="copy">Скопировать замечания</button> ' +
      '<button type="button" class="btn btn-outline" data-pc="csv">Скачать CSV</button> <button type="button" class="btn btn-outline" data-pc="print">PDF / печать</button></div>' +
      '<p class="calc-note">Проверены только расчёты и оформление. Нужна ли работа, верен ли объём и какая у неё цена на рынке, инструмент не оценивает.</p>';
    out.innerHTML = h;
    out.hidden = false;
  }
  function changed(action) {
    clearTimeout(timer);
    timer = setTimeout(function () {
      render();
      if (!used && last && last.count) { used = true; track('tool_used', { action: action || 'check' }); }
    }, 350);
  }

  function reportText() {
    var list = last.issues.length ? last.issues.map(function (x, i) { return (i + 1) + '. ' + x.text; }).join('\n') : 'Расхождений не найдено.';
    return 'Проверка сметы: позиций ' + last.count + ', сумма строк ' + money(last.total) + '\n\n' + list;
  }
  function csv() {
    var q = function (x) {
      x = String(x == null ? '' : x);
      if (/^[=+\-@]/.test(x) && num(x) === null) { x = "'" + x; }
      return /[;"\n]/.test(x) ? '"' + x.replace(/"/g, '""') + '"' : x;
    };
    var d = function (v) { return v === null ? '' : String(v).replace('.', ','); };
    var rows = [['№', 'Работа', 'Единица', 'Количество', 'Цена', 'Сумма в смете', 'Количество × цена', 'Замечания']];
    last.items.forEach(function (it) {
      rows.push([it.n, it.name, it.unit, d(it.q), d(it.p), d(it.s), d(it.prod),
        last.issues.filter(function (x) { return x.rows.indexOf(it.n) > -1; }).map(function (x) { return x.text; }).join(' ')]);
    });
    last.issues.filter(function (x) { return !x.rows.length; }).forEach(function (x) { rows.push(['', '', '', '', '', '', '', x.text]); });
    return '\ufeff' + rows.map(function (r) { return r.map(q).join(';'); }).join('\r\n');
  }
  function print() {
    var fr = doc.createElement('iframe');
    fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    doc.body.appendChild(fr);
    var d = fr.contentWindow.document;
    d.open();
    d.write('<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>Проверка сметы</title><style>body{font:14px/1.5 Arial,sans-serif;margin:24px;white-space:pre-wrap}</style></head><body>' + esc(reportText() + '\n\nprodom-expert.com/calc/proverka-smety/') + '</body></html>');
    d.close();
    setTimeout(function () { fr.contentWindow.focus(); fr.contentWindow.print(); }, 100);
    setTimeout(function () { fr.remove(); }, 60000);
  }

  function load(rows, total) {
    body.innerHTML = '';
    rows.slice(0, MAX).forEach(addRow);
    if (!rows.length) { addRow(); addRow(); addRow(); }
    statedEl.value = total === null || total === undefined ? '' : String(total).replace('.', ',');
    render();
  }
  /* Условный пример с намеренными ошибками: цены не рыночные. */
  var SAMPLE = [
    { name: 'Демонтаж напольного покрытия', unit: 'м2', qty: '20', price: '100', sum: '2000' },
    { name: 'Стяжка пола', unit: 'м2', qty: '20', price: '500', sum: '12000' },
    { name: 'Шпаклёвка стен', unit: 'кв.м', qty: '50', price: '200', sum: '10000' },
    { name: 'Монтаж плинтуса', unit: 'пог. м', qty: '18', price: '150', sum: '2700' },
    { name: 'Стяжка пола', unit: 'м2', qty: '20', price: '500', sum: '12000' }
  ];

  box.addEventListener('input', function (e) { if (e.target !== paste) { changed('check'); } });
  box.addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) { return; }
    if (b.parentNode.className === 'pc-del') { b.closest('tr').remove(); if (!body.rows.length) { addRow(); } number(); changed('check'); return; }
    var act = b.getAttribute('data-pc');
    if (act === 'add') { var tr = addRow(); if (tr) { tr.querySelector('input').focus(); } }
    else if (act === 'paste') {
      var p = parsePaste(paste.value);
      if (!p.rows.length) { msg.textContent = 'Не нашли позиций. Скопируйте из таблицы столбцы: работа, единица, количество, цена, сумма.'; return; }
      load(p.rows, p.total);
      msg.textContent = 'Перенесено позиций: ' + Math.min(p.rows.length, MAX) + (p.skipped ? ', пропущено заголовков и итоговых строк: ' + p.skipped : '') +
        (p.rows.length > MAX ? '. Показаны первые ' + MAX : '') + '. Проверьте, что столбцы встали на свои места.';
      used = true; track('tool_used', { action: 'paste' });
    } else if (act === 'example') { load(SAMPLE, 39000); msg.textContent = 'Загружен условный пример с ошибками; цены в нём не рыночные.'; track('tool_used', { action: 'example' }); }
    else if (act === 'clear') { paste.value = ''; msg.textContent = ''; load([], null); }
    else if (act === 'copy') {
      var done = function () { b.textContent = 'Скопировано ✓'; };
      if (navigator.clipboard) { navigator.clipboard.writeText(reportText()).then(done, function () { root.prompt('Скопируйте замечания:', reportText()); }); }
      else { root.prompt('Скопируйте замечания:', reportText()); }
      track('tool_used', { action: 'copy' });
    } else if (act === 'csv') {
      var a = doc.createElement('a');
      a.href = URL.createObjectURL(new Blob([csv()], { type: 'text/csv;charset=utf-8' }));
      a.download = 'proverka-smety.csv';
      doc.body.appendChild(a); a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
      track('download', { format: 'csv' });
    } else if (act === 'print') { print(); track('print'); }
  });

  addRow(); addRow(); addRow();
  if (root.location.hash === '#primer') { load(SAMPLE, 39000); }
  track('tool_opened');
})(typeof window !== 'undefined' ? window : this);
