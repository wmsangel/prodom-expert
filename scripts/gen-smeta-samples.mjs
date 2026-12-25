// Образцы сметы (xlsx и pdf) для /calc/smeta-po-komnatam/: объёмы по типовым размерам шаблонов калькулятора,
// графы цен пустые — их заполняет читатель. Запуск: node scripts/gen-smeta-samples.mjs
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';

const require = createRequire(import.meta.url);
const X = require('../assets/js/xlsx-lite.js');
const html = fs.readFileSync('calc-forms/smeta-po-komnatam.html', 'utf8');
// Комнаты и работы берём из самого калькулятора, чтобы образцы не расходились с шаблонами.
const pick = (re) => Function('return ' + html.match(re)[1])();
const T = pick(/var T = (\{[\s\S]*?\n  \});/);
const A = pick(/var A = (\{.*?\});/);
const W = pick(/var W = (\[[\s\S]*?\n  \]);/);

const OUT = 'assets/samples';
fs.mkdirSync(OUT, { recursive: true });
const r2 = (n) => Math.round(n * 100) / 100;
const ru = (n) => String(r2(n)).replace('.', ',');
const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

for (const [key, label] of [['1k', '1-комнатной'], ['2k', '2-комнатной'], ['3k', '3-комнатной']]) {
  const rooms = A[key].map((id) => {
    const [nm, L, Wd, H, op, ro, sv, skip] = T[id];
    return { nm, L, Wd, H, op, ro, sv, skip, pol: L * Wd, per: 2 * (L + Wd), sten: 2 * (L + Wd) * H - op };
  });
  const lines = [];
  W.forEach(([name, unit, field], k) => rooms.forEach((m) => {
    if (!m.skip.includes(k + 1)) lines.push([m.nm, name, unit, r2(m[field])]);
  }));
  const title = `Образец сметы на ремонт ${label} квартиры`;
  const note = 'Размеры комнат типовые, для примера: замените объёмы своими замерами. Цены впишите из прайса бригады или нескольких предложений.';

  const rows = [['Помещение', 'Работа', 'Ед.', 'Объём', 'Работа, ₽ за ед.', 'Материалы, ₽ за ед.', 'Сумма, ₽'].map((v) => ({ v, s: 'h' }))];
  lines.forEach((l, i) => {
    const n = i + 2;
    rows.push([l[0], l[1], l[2], { v: l[3], s: 'd' }, '', '', { f: `D${n}*(E${n}+F${n})`, v: 0, s: 'n' }]);
  });
  rows.push([{ v: 'Итого', s: 'b' }, '', '', '', '', '', { f: `SUM(G2:G${lines.length + 1})`, v: 0, s: 'bn' }]);
  rows.push([]);
  rows.push([note + ' prodom-expert.com/calc/smeta-po-komnatam/']);
  const rr = [['Помещение', 'Длина, м', 'Ширина, м', 'Высота, м', 'Окна и двери, м²', 'Пол, м²', 'Стены, м²', 'Плинтус, м', 'Розетки, шт.', 'Светильники, шт.'].map((v) => ({ v, s: 'h' }))]
    .concat(rooms.map((m) => [m.nm, m.L, m.Wd, m.H, m.op, r2(m.pol), r2(m.sten), r2(m.per), m.ro, m.sv]));
  fs.writeFileSync(`${OUT}/smeta-obrazec-${key}.xlsx`, Buffer.from(X.build([
    { name: 'Смета', widths: [20, 38, 12, 10, 16, 20, 14], rows },
    { name: 'Комнаты', widths: [20, 10, 10, 10, 16, 10, 10, 11, 12, 15], rows: rr },
  ])));

  const table = (head, body) => `<table><thead><tr>${head.map((h) => `<th>${h}</th>`).join('')}</tr></thead><tbody>${body.map((b) => `<tr>${b.map((c) => `<td>${c}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
  const page = `<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>${title}</title><style>
@page{size:A4;margin:14mm}body{font:11px/1.35 Arial,sans-serif;color:#111;margin:0}h1{font-size:18px;margin:0 0 6px}h2{font-size:13px;margin:14px 0 4px}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:3px 5px;text-align:left}th{background:#eef1ee}tr{break-inside:avoid}</style></head><body>
<h1>${title}</h1><p>${note}</p><h2>Помещения</h2>
${table(['Помещение', 'Д × Ш × В, м', 'Пол, м²', 'Стены, м²', 'Плинтус, м'], rooms.map((m) => [m.nm, `${ru(m.L)} × ${ru(m.Wd)} × ${ru(m.H)}`, ru(m.pol), ru(m.sten), ru(m.per)]))}
<h2>Работы и материалы</h2>
${table(['Помещение', 'Работа', 'Ед.', 'Объём', 'Работа, ₽/ед.', 'Материалы, ₽/ед.', 'Сумма, ₽'], lines.map((l) => [l[0], l[1], l[2], ru(l[3]), '', '', '']).concat([['<b>Итого</b>', '', '', '', '', '', '']]))}
<p>Своя смета с расчётом: prodom-expert.com/calc/smeta-po-komnatam/</p></body></html>`;
  const tmp = path.join(os.tmpdir(), `smeta-${key}.html`);
  fs.writeFileSync(tmp, page);
  execFileSync(CHROME, ['--headless', '--disable-gpu', '--no-pdf-header-footer', `--print-to-pdf=${path.resolve(OUT, `smeta-obrazec-${key}.pdf`)}`, 'file://' + tmp], { stdio: 'ignore' });
  console.log(key, rooms.length, 'помещ.', lines.length, 'строк');
}
// Превью первой страницы образца для посадочной.
execFileSync('pdftoppm', ['-png', '-r', '80', '-f', '1', '-singlefile', `${OUT}/smeta-obrazec-2k.pdf`, `${OUT}/smeta-obrazec-preview`]);
