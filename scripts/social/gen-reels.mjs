/**
 * Рилсы 1080×1920 из готовых слайдов карусели: слайд поверх неподвижного
 * размытого фона; заголовок и строки выезжают снизу с плавным замедлением
 * по очереди (без зума, IG-RULES.md), между слайдами — перелистывание. Без музыки (правило IG-RULES.md), со
 * звуковой дорожкой-тишиной, чтобы Instagram принял файл как видео.
 *
 * Запуск: node gen-reels.mjs            # все карусели из posts.js
 *         node gen-reels.mjs p1 p3      # выбранные
 * Нужен ffmpeg. Результат: out/<id>-reel.mp4
 */
import { execFileSync } from 'node:child_process';
import { readdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = dirname(fileURLToPath(import.meta.url));
const OUT = join(ROOT, 'out');
const { POSTS } = createRequire(import.meta.url)('./posts.js');

const DUR = +process.env.DUR || 4.6;   // секунд на слайд
const FADE = 0.4;  // перелистывание
const FPS = 30;

const sharp = createRequire(import.meta.url)('sharp');
const slidesFor = (id) => readdirSync(OUT)
  .map((f) => ({ f, m: f.match(new RegExp(`^${id}-(\\d+)\\.png$`)) }))
  .filter((x) => x.m)
  .sort((a, b) => a.m[1] - b.m[1])
  .map((x) => join(OUT, x.f));

const HEADER = 175;   // шапка (бренд, счётчик) стоит неподвижно
const RISE = 70;      // px, с которых элемент выезжает
const APPEAR = 0.7;   // с на выезд одного элемента

// Слои слайда: {base, layers:[{file, y}]}. Фото-слайды рендерит gen-slides.js (.layers.json),
// у плоских слайдов элементы — горизонтальные полосы поверх однотонного фона.
async function layersFor(file) {
  const meta = file.replace(/\.png$/, '.layers.json');
  if (existsSync(meta)) return JSON.parse(readFileSync(meta, 'utf8'));
  const { data, info } = await sharp(file).removeAlpha().raw().toBuffer({ resolveWithObject: true });
  const { width: W, height: H } = info;
  const bg = [data[(300 * W + 4) * 3], data[(300 * W + 4) * 3 + 1], data[(300 * W + 4) * 3 + 2]];
  const rowHas = (y) => {
    for (let x = 0; x < W; x++) {
      const i = (y * W + x) * 3;
      if (Math.abs(data[i] - bg[0]) + Math.abs(data[i + 1] - bg[1]) + Math.abs(data[i + 2] - bg[2]) > 24) return true;
    }
    return false;
  };
  const bands = [];
  let start = -1, gap = 0;
  for (let y = HEADER; y < H; y++) {
    if (rowHas(y)) { if (start < 0) start = y; gap = 0; }
    else if (start >= 0 && ++gap > 10) { bands.push([start, y - gap]); start = -1; gap = 0; }
  }
  if (start >= 0) bands.push([start, H - 1]);
  const lay = file.replace(/\.png$/, '');
  const pad = 6;
  const layers = [];
  const cover = [];
  for (let i = 0; i < bands.length; i++) {
    const top = Math.max(HEADER, bands[i][0] - pad), h = Math.min(H, bands[i][1] + pad) - top;
    const f = `${lay}.band${i}.png`;
    await sharp(file).extract({ left: 0, top, width: W, height: h }).png().toFile(f);
    layers.push({ file: f, y: top });
    cover.push({ input: { create: { width: W, height: h, channels: 3, background: { r: bg[0], g: bg[1], b: bg[2] } } }, left: 0, top });
  }
  const baseF = `${lay}.base.png`;
  await sharp(file).composite(await Promise.all(cover.map(async (c) => ({ input: await sharp(c.input).png().toBuffer(), left: c.left, top: c.top })))).png().toFile(baseF);
  return { base: baseF, layers };
}

const ids = process.argv.slice(2);
const posts = POSTS.filter((p) => (ids.length ? ids.includes(p.id) : p.format === 'carousel'));

for (const post of posts) {
  const slides = slidesFor(post.id);
  if (!slides.length) { console.log(`${post.id}: нет слайдов, сначала node gen-slides.js`); continue; }
  const args = ['-y', '-loglevel', 'error'];
  const frames = Math.round(DUR * FPS);
  const f = [];
  let n = 0;                       // номер входа ffmpeg
  const slideLabels = [];
  for (let i = 0; i < slides.length; i++) {
    const { base, layers } = await layersFor(slides[i]);
    args.push('-loop', '1', '-framerate', String(FPS), '-t', String(DUR), '-i', base);
    const bi = n++;
    const t0 = i === 0 ? 0.25 : FADE + 0.15;
    const step = Math.max(0.12, Math.min(0.42, (DUR - t0 - APPEAR - 0.9) / Math.max(1, layers.length - 1)));
    f.push(
      `[${bi}:v]split[a${i}][b${i}]`,
      `[a${i}]scale=1920:1920,crop=1080:1920,boxblur=30:2,eq=brightness=-0.25,fps=${FPS},setpts=N/${FPS}/TB[bg${i}]`,
      `[b${i}]scale=1080:1080,fps=${FPS},setpts=N/${FPS}/TB[fg${i}0]`);
    let cur = `fg${i}0`;
    layers.forEach((L, k) => {
      args.push('-loop', '1', '-framerate', String(FPS), '-t', String(DUR), '-i', L.file);
      const li = n++;
      const ts = (t0 + k * step).toFixed(3);
      f.push(`[${li}:v]format=rgba,fade=t=in:st=${ts}:d=0.45:alpha=1,setpts=N/${FPS}/TB[l${i}_${k}]`);
      f.push(`[${cur}][l${i}_${k}]overlay=x=0:y='${L.y}+${RISE}*pow(1-min(1,max(0,(t-${ts})/${APPEAR})),3)':eval=frame:format=auto[fg${i}${k + 1}]`);
      cur = `fg${i}${k + 1}`;
    });
    f.push(`[bg${i}][${cur}]overlay=0:420:shortest=1,setsar=1,format=yuv420p[v${i}]`);
  }
  args.push('-f', 'lavfi', '-i', 'anullsrc=r=44100:cl=stereo');
  const audio = n++;
  let last = '[v0]';
  for (let i = 1; i < slides.length; i++) {
    f.push(`${last}[v${i}]xfade=transition=slideleft:duration=${FADE}:offset=${(i * (DUR - FADE)).toFixed(2)}[x${i}]`);
    last = `[x${i}]`;
  }
  const total = slides.length * DUR - (slides.length - 1) * FADE;
  const out = join(OUT, `${post.id}-reel.mp4`);
  args.push('-filter_complex', f.join(';'), '-map', last, '-map', `${audio}:a`,
    '-t', total.toFixed(2), '-r', String(FPS), '-c:v', 'libx264', '-crf', '20', '-preset', 'medium',
    '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '96k', '-movflags', '+faststart', out);
  execFileSync('ffmpeg', args, { stdio: 'inherit' });
  console.log(`${post.id}: ${out} (${total.toFixed(1)} с)`);
}
