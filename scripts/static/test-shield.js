// Тест схемы щитка: node scripts/static/test-shield.js
const assert = require('assert');
const { lines, svg, spec } = require('../../assets/js/shield.js');

const v = { varochnaya: true, duhovka: true, posudomoyka: true, stiralka: true };
const list = lines(v, { light: 2, sockets: 3, bath: 1 });
assert.strictEqual(list.length, 10);
assert.deepStrictEqual(list[0], { name: 'Свет, группа 1', amp: 10, mm: '1,5', rcd: false });
assert.ok(list.filter((l) => !/^Свет/.test(l.name)).every((l) => l.rcd), 'УЗО на всех линиях, кроме света');
const hob = list.find((l) => l.name === 'Варочная панель');
assert.deepStrictEqual([hob.amp, hob.mm], [32, '6']);
// номинал не превышает допустимый ток трёхжильного кабеля в трубе, ПУЭ табл. 1.3.4
const LIMIT = { '1,5': 15, '2,5': 21, '6': 34 };
assert.ok(list.every((l) => l.amp <= LIMIT[l.mm]));
const out = svg(list, 50);
assert.ok(out.includes('Вводной автомат 50 А') && out.includes('QF10') && !out.includes('QF11') && !out.includes('NaN') && !out.includes('undefined'));
assert.ok(lines({ kondicioner: true }, { light: 2, sockets: 2, bath: 2 }).some((l) => l.name.includes('кондиционер')));
const sp = spec(list, 50);
assert.strictEqual(sp[0].rows.length, list.length + 3);
assert.strictEqual(sp[1].rows.slice(2).reduce((a, r) => a + r[1], 0), list.length);
const bytes = require('../../assets/js/xlsx-lite.js').build(sp);
assert.ok(bytes.length > 1000);
require('fs').writeFileSync(require('os').tmpdir() + '/shield-test.xlsx', bytes);
console.log('shield: ок');
