// Тест расчётов «Проверить смету ремонта»: node scripts/static/test-smeta-check.js
const assert = require('assert');
const S = require('../../assets/js/smeta-check.js');

assert.strictEqual(S.num('12 500,50 ₽'), 12500.5);
assert.strictEqual(S.num('1.250,00'), 1250);
assert.strictEqual(S.num('1,250.00'), 1250);
assert.strictEqual(S.num('12а'), null);
assert.strictEqual(S.num(''), null);
['м2', 'м²', 'кв.м', 'кв. м', 'м.кв.'].forEach(u => assert.strictEqual(S.unitKey(u), 'м²', u));
['п.м', 'пог.м', 'м.п.', 'пог. м'].forEach(u => assert.strictEqual(S.unitKey(u), 'пог. м', u));
assert.strictEqual(S.nameKey('Стяжка пола'), S.nameKey('пола, стяжка'));

const row = (name, unit, qty, price, sum) => ({ name, unit, qty, price, sum });
let a = S.analyze([row('Стяжка пола', 'м2', '20', '500', '10000')], 10000);
assert.deepStrictEqual(a.issues, []);
assert.strictEqual(a.total, 10000);

a = S.analyze([row('Стяжка пола', 'м2', '20', '500', '12000'), row('стяжка пола', 'м2', '20', '500', '10000')], 20000);
assert.deepStrictEqual(a.issues.map(i => i.type), ['math', 'total', 'dup']);
assert.strictEqual(a.total, 22000);
assert.strictEqual(a.calc, 20000);

a = S.analyze([row('Плинтус', 'м', '10', '100', ''), row('Плинтус', 'шт', '4', '100', '')], null);
assert.deepStrictEqual(a.issues.map(i => i.type), ['unit', 'dup']);
a = S.analyze([row('А', 'м2', '1', '1', ''), row('Б', 'кв.м', '1', '1', '')], null);
assert.deepStrictEqual(a.issues.map(i => i.type), ['spell']);
a = S.analyze([row('Накладные расходы', '', '', '', '5000'), row('', '', '', '', '')], null);
assert.strictEqual(a.count, 1);
assert.strictEqual(a.total, 5000);

let p = S.parsePaste('№\tНаименование работ\tЕд. изм.\tКол-во\tЦена\tСумма\nРаздел 1\n1\tСтяжка пола\tм2\t20\t500\t10 000\nИтого\t\t\t\t\t10 000');
assert.deepStrictEqual(p.rows, [row('Стяжка пола', 'м2', '20', '500', '10 000')]);
assert.strictEqual(p.total, 10000);
p = S.parsePaste('Стяжка пола;м2;20;500\nПлинтус;м;10;100;1000');
assert.strictEqual(p.rows.length, 2);
assert.strictEqual(p.rows[0].sum, '');
p = S.parsePaste('1\tСтяжка\tм2\t2\t5\t10');
assert.strictEqual(p.rows[0].name, 'Стяжка');
console.log('smeta-check: тесты пройдены');
