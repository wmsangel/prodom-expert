/**
 * Новогоднее поздравление 2027: пост 1080×1350 и рилс 1080×1920.
 * Сюжет: «2027» выкладывается плиткой на стене, вместо ёлки — стремянка с гирляндой.
 * Кадры рисуются SVG → sharp и подаются в ffmpeg; фон неподвижен, двигаются предметы
 * (IG-RULES.md). Без музыки, дорожка тишины.
 *
 *   node scripts/social/gen-newyear.mjs post
 *   lockf -k /tmp/izn-render.lock node scripts/social/gen-newyear.mjs reel
 */
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const sharp = createRequire(import.meta.url)('sharp');
const OUT = join(dirname(fileURLToPath(import.meta.url)), '../../social/newyear2027');
mkdirSync(OUT, { recursive: true });

const W = 1080, FPS = 30, DUR = 11;
const FONT = 'IBM Plex Sans';

const clamp = (v) => Math.max(0, Math.min(1, v));
const prog = (t, start, len) => clamp((t - start) / len);
const out = (p) => 1 - (1 - p) ** 3;
const back = (p) => 1 + 2.4 * (p - 1) ** 3 + 1.4 * (p - 1) ** 2;
const rnd = (i) => { const x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); };

const LAYOUT = {
  post: { H: 1350, title: 232, wish: 312, tiles: 438, ladderTop: 884, floor: 1180, pill: 1225 },
  reel: { H: 1920, title: 350, wish: 438, tiles: 590, ladderTop: 1050, floor: 1520, pill: 1575 },
};

const DIGITS = {
  2: ['111', '001', '111', '100', '111'],
  0: ['111', '101', '101', '101', '111'],
  7: ['111', '001', '001', '010', '010'],
};
const TILE = 64;
const TILE_COLORS = ['#F2B94B', '#E9A53A', '#F6C865', '#E35D43', '#F2B94B'];
const BULBS = ['#FFD166', '#FF6B57', '#7FE0B5', '#8FC7FF'];

function tiles(t, top) {
  const left = (W - 15 * TILE) / 2;
  let s = '', n = 0;
  [...'2027'].forEach((d, di) => {
    DIGITS[d].forEach((row, r) => [...row].forEach((c, col) => {
      if (c !== '1') return;
      const i = n++;
      const x = left + (di * 4 + col) * TILE;
      const y = top + r * TILE;
      // плитки кладут снизу вверх, цифра за цифрой
      const p = prog(t, 1.2 + di * 0.62 + (4 - r) * 0.09 + col * 0.04, 0.55);
      if (p <= 0) { s += `<rect x="${x + 3}" y="${y + 3}" width="${TILE - 6}" height="${TILE - 6}" rx="7" fill="none" stroke="#ffffff" stroke-opacity=".16" stroke-width="2" stroke-dasharray="7 7"/>`; return; }
      const e = out(p);
      const dy = (1 - e) * 620, rot = (1 - e) * (rnd(i) * 90 - 45);
      const color = TILE_COLORS[(i * 3 + di) % TILE_COLORS.length];
      s += `<g transform="translate(${x} ${y + dy}) rotate(${rot} ${TILE / 2} ${TILE / 2})">
        <rect x="3" y="7" width="${TILE - 6}" height="${TILE - 6}" rx="7" fill="#000" opacity=".28"/>
        <rect x="3" y="3" width="${TILE - 6}" height="${TILE - 6}" rx="7" fill="${color}"/>
        <path d="M10 ${TILE - 18} V14 Q10 10 14 10 H${TILE - 18}" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="3" stroke-linecap="round"/>
      </g>`;
    }));
  });
  return s;
}

function garland(t) {
  let s = '';
  const y = (x) => 62 + 46 * Math.abs(Math.sin((x / W) * Math.PI * 3));
  let d = `M0 ${y(0)}`;
  for (let x = 20; x <= W; x += 20) d += ` L${x} ${y(x).toFixed(1)}`;
  s += `<path d="${d}" fill="none" stroke="#0d1322" stroke-width="5"/>`;
  for (let i = 0; i < 17; i++) {
    const x = 32 + i * 63.5, yy = y(x) + 4;
    const lit = t >= 0.2 + i * 0.13;
    const tw = 0.75 + 0.25 * Math.sin(t * 4 + i * 2.1);
    const c = BULBS[i % BULBS.length];
    if (lit) s += `<circle cx="${x}" cy="${yy + 26}" r="44" fill="url(#g${i % 4})" opacity="${tw}"/>`;
    s += `<rect x="${x - 7}" y="${yy}" width="14" height="12" rx="3" fill="#4a5066"/>
      <ellipse cx="${x}" cy="${yy + 28}" rx="13" ry="18" fill="${lit ? c : '#3a415a'}"/>`;
  }
  return s;
}

function windowSnow(t, floor) {
  // два окна по бокам стремянки; снег идёт за стеклом
  const win = (x, k) => {
    const y = floor - 330, w = 200, h = 235;
    let s = `<g><clipPath id="w${k}"><rect x="${x}" y="${y}" width="${w}" height="${h}"/></clipPath>
      <rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#0b1430"/><g clip-path="url(#w${k})">`;
    for (let i = 0; i < 34; i++) {
      const sx = x + rnd(i + k * 50) * w + 9 * Math.sin(t * 1.3 + i);
      const sy = y + ((rnd(i + 99 + k) * h + t * (28 + rnd(i + 7) * 34)) % h);
      s += `<circle cx="${sx.toFixed(1)}" cy="${sy.toFixed(1)}" r="${(1.8 + rnd(i + 3) * 2.6).toFixed(1)}" fill="#fff" opacity=".85"/>`;
    }
    s += `</g><path d="M${x} ${y} h${w} v${h} h${-w} Z M${x + w / 2} ${y} v${h} M${x} ${y + h * 0.45} h${w}" fill="none" stroke="#F5F0E8" stroke-width="11"/>
      <rect x="${x - 14}" y="${y + h + 2}" width="${w + 28}" height="18" rx="5" fill="#F5F0E8"/></g>`;
    return s;
  };
  return win(62, 0) + win(W - 262, 1);
}

function ladder(t, top, floor) {
  const h = floor - top, cx = W / 2;
  const up = back(prog(t, 3.6, 0.8));
  if (t < 3.6) return '';
  const halfAt = (f) => 34 + 150 * f;
  let s = `<g transform="translate(0 ${(1 - up) * 520})">`;
  for (const k of [-1, 1]) s += `<path d="M${cx + k * halfAt(0)} ${top} L${cx + k * halfAt(1)} ${floor}" stroke="#C9CFDA" stroke-width="22" stroke-linecap="round"/>`;
  const steps = 5;
  for (let i = 1; i <= steps; i++) {
    const f = i / (steps + 0.6);
    const y = top + f * h, hw = halfAt(f);
    s += `<rect x="${cx - hw}" y="${y - 9}" width="${hw * 2}" height="18" rx="6" fill="#E7EBF2"/>`;
  }
  s += `<rect x="${cx - 60}" y="${top - 12}" width="120" height="26" rx="9" fill="#C0392B"/>`;
  // гирлянда обвивает стремянку
  const pts = [];
  for (let i = 0; i <= 5; i++) { const f = 0.08 + i * 0.165; pts.push([cx + (i % 2 ? 1 : -1) * (halfAt(f) + 14), top + f * h]); }
  const total = pts.length - 1;
  const g = prog(t, 4.4, 1.5) * total;
  let d = `M${pts[0][0]} ${pts[0][1]}`;
  const bulbs = [];
  for (let i = 0; i < total; i++) {
    const [x1, y1] = pts[i], [x2, y2] = pts[i + 1];
    const q = clamp(g - i);
    if (q <= 0) break;
    const mx = (x1 + x2) / 2, my = (y1 + y2) / 2 + 34;
    const at = (u) => [(1 - u) ** 2 * x1 + 2 * (1 - u) * u * mx + u * u * x2, (1 - u) ** 2 * y1 + 2 * (1 - u) * u * my + u * u * y2];
    for (let u = 0.1; u <= q + 1e-6; u += 0.1) { const [px, py] = at(u); d += ` L${px.toFixed(1)} ${py.toFixed(1)}`; }
    for (const u of [0.2, 0.5, 0.8]) if (u <= q) bulbs.push(at(u));
  }
  if (g > 0) s += `<path d="${d}" fill="none" stroke="#2E8B65" stroke-width="12" stroke-linecap="round"/>`;
  bulbs.forEach(([x, y], i) => {
    const tw = 0.7 + 0.3 * Math.sin(t * 5 + i * 1.7);
    s += `<circle cx="${x}" cy="${y + 12}" r="30" fill="url(#g${i % 4})" opacity="${tw}"/><circle cx="${x}" cy="${y + 12}" r="11" fill="${BULBS[i % 4]}"/>`;
  });
  // звезда на верхушке
  const p = prog(t, 6.0, 0.7);
  if (p > 0) {
    const sy = top - 62 - (1 - back(p)) * 320;
    let star = '';
    for (let i = 0; i < 10; i++) { const r = i % 2 ? 22 : 52, a = -Math.PI / 2 + i * Math.PI / 5; star += `${i ? 'L' : 'M'}${(cx + r * Math.cos(a)).toFixed(1)} ${(sy + r * Math.sin(a)).toFixed(1)}`; }
    s += `<circle cx="${cx}" cy="${sy}" r="${96 + 8 * Math.sin(t * 3)}" fill="url(#g0)"/><path d="${star}Z" fill="#FFD166" stroke="#fff" stroke-width="3" stroke-linejoin="round"/>`;
  }
  return s + '</g>';
}

function gifts(t, floor) {
  // подарки по-ремонтному: банка краски, ящик с инструментом, рулетка
  const slide = (start, from, body) => (t < start ? '' : `<g transform="translate(${(1 - out(prog(t, start, 0.8))) * from} 0)">${body}</g>`);
  const can = `<g transform="translate(160 ${floor - 108})">
    <path d="M8 26 Q62 -34 116 26" fill="none" stroke="#C9CFDA" stroke-width="7"/>
    <rect x="0" y="22" width="124" height="104" rx="12" fill="#C0392B"/><rect x="0" y="22" width="124" height="18" rx="6" fill="#E7EBF2"/>
    <rect x="0" y="66" width="124" height="34" fill="#F5F0E8"/><path d="M28 40 v18 a9 9 0 0 0 18 0 v-6 a8 8 0 0 0 16 0 v-12 Z" fill="#E7EBF2"/></g>`;
  const box = `<g transform="translate(${W - 310} ${floor - 82})">
    <path d="M52 6 V-18 H118 V6" fill="none" stroke="#C9CFDA" stroke-width="10" stroke-linejoin="round"/>
    <rect x="0" y="2" width="170" height="98" rx="12" fill="#2E8B65"/><rect x="0" y="34" width="170" height="12" fill="#1f6448"/>
    <rect x="73" y="28" width="24" height="26" rx="5" fill="#FFD166"/></g>`;
  const tapeLen = out(prog(t, 7.0, 1.0)) * 190;
  let tape = `<g transform="translate(316 ${floor + 2})"><rect x="0" y="-4" width="${tapeLen}" height="20" fill="#FFD166"/>`;
  for (let x = 14; x < tapeLen; x += 16) tape += `<rect x="${x}" y="-4" width="2" height="${x % 3 ? 7 : 11}" fill="#2C2C2C"/>`;
  tape += `<rect x="-38" y="-26" width="52" height="46" rx="14" fill="#F2B94B"/><circle cx="-12" cy="-3" r="9" fill="#2C2C2C"/></g>`;
  return slide(5.2, -520, can) + slide(5.6, 520, box) + (t < 6.8 ? '' : slide(6.8, -700, tape));
}

function confetti(t, H) {
  if (t < 3.9) return '';
  let s = '';
  for (let i = 0; i < 46; i++) {
    const born = 3.9 + rnd(i + 11) * 4;
    if (t < born) continue;
    // по краям кадра, чтобы не лезть на цифры и текст
    const x = (i % 2 ? rnd(i) * 70 : W - rnd(i) * 70) + 14 * Math.sin((t + i) * 2);
    const y = -30 + (t - born) * (150 + rnd(i + 5) * 120);
    if (y > H) continue;
    s += `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="12" height="20" rx="3" fill="${BULBS[i % 4]}" transform="rotate(${(t * 140 + i * 37) % 360} ${x} ${y})"/>`;
  }
  return s;
}

const text = (x, y, size, weight, fill, str, extra = '') => `<text x="${x}" y="${y}" font-family="${FONT}" font-size="${size}" font-weight="${weight}" fill="${fill}" text-anchor="middle" ${extra}>${str}</text>`;

function scene(kind, t) {
  const L = LAYOUT[kind], { H } = L;
  const move = (start, dx, dy, body) => { if (t < start) return ''; const k = 1 - out(prog(t, start, 0.7)); return `<g transform="translate(${k * dx} ${k * dy})">${body}</g>`; };
  let grid = '';
  for (let y = 0; y < L.floor; y += 90) grid += `M0 ${y}H${W}`;
  for (let x = 0; x <= W; x += 90) grid += `M${x} 0V${L.floor}`;
  let planks = '';
  for (let r = 0, y = L.floor + 16; y < H; r++, y += 62) {
    for (let x = -(r % 3) * 130; x < W; x += 390) planks += `<rect x="${x + 2}" y="${y + 2}" width="386" height="58" rx="3" fill="${['#8a5a37', '#7d5031', '#94623d'][(r + Math.floor((x + 500) / 390)) % 3]}"/>`;
  }
  const grad = BULBS.map((c, i) => `<radialGradient id="g${i}"><stop offset="0" stop-color="${c}" stop-opacity=".55"/><stop offset="1" stop-color="${c}" stop-opacity="0"/></radialGradient>`).join('');
  return `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">
  <defs>${grad}<linearGradient id="wall" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#17213d"/><stop offset=".65" stop-color="#263056"/><stop offset="1" stop-color="#4a3350"/></linearGradient></defs>
  <rect width="${W}" height="${H}" fill="url(#wall)"/>
  <path d="${grid}" stroke="#fff" stroke-opacity=".035" stroke-width="3" fill="none"/>
  <rect y="${L.floor}" width="${W}" height="${H - L.floor}" fill="#4a2f1e"/>${planks}
  <rect y="${L.floor}" width="${W}" height="16" fill="#F5F0E8"/>
  ${windowSnow(t, L.floor)}
  ${garland(t)}
  ${move(0.3, -1100, 0, text(W / 2, L.title, 96, 700, '#FFF8E9', 'С Новым годом!'))}
  ${tiles(t, L.tiles)}
  ${ladder(t, L.ladderTop, L.floor)}
  ${gifts(t, L.floor)}
  ${move(1.0, 1100, 0, text(W / 2, L.wish, 40, 500, '#FFD9A0', 'Пусть стены будут ровными,'))}
  ${move(1.25, 1100, 0, text(W / 2, L.wish + 54, 40, 500, '#FFD9A0', 'а в доме — тепло и светло'))}
  ${move(7.6, 0, 300, `<rect x="${W / 2 - 300}" y="${L.pill}" width="600" height="92" rx="46" fill="#F5F0E8"/>${text(W / 2, L.pill + 41, 36, 700, '#962d22', 'ДомЭксперт')}${text(W / 2, L.pill + 75, 28, 500, '#2C2C2C', 'prodom-expert.com')}`)}
  ${confetti(t, H)}
  </svg>`;
}

const mode = process.argv[2] || 'post';
if (mode === 'post') {
  await sharp(Buffer.from(scene('post', 10.2))).png().toFile(join(OUT, 'post.png'));
  console.log(join(OUT, 'post.png'));
} else {
  const file = join(OUT, 'reel.mp4');
  const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(FPS), '-i', '-',
    '-f', 'lavfi', '-i', 'anullsrc=r=44100:cl=stereo', '-shortest', '-c:v', 'libx264', '-crf', '19', '-preset', 'medium',
    '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '96k', '-movflags', '+faststart', file], { stdio: ['pipe', 'inherit', 'inherit'] });
  const closed = once(ff, 'close');
  for (let i = 0; i < DUR * FPS; i++) {
    const png = await sharp(Buffer.from(scene('reel', i / FPS))).png({ compressionLevel: 1 }).toBuffer();
    if (!ff.stdin.write(png)) await once(ff.stdin, 'drain');
  }
  ff.stdin.end();
  const [code] = await closed;
  if (code) process.exit(code);
  console.log(file);
}
