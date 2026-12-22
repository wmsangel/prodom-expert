/**
 * Рилсы 1080×1920 из готовых слайдов карусели: медленный наезд на слайд поверх
 * размытого фона и перелистывание. Без музыки (правило IG-RULES.md), со
 * звуковой дорожкой-тишиной, чтобы Instagram принял файл как видео.
 *
 * Запуск: node gen-reels.mjs            # все карусели из posts.js
 *         node gen-reels.mjs p1 p3      # выбранные
 * Нужен ffmpeg. Результат: out/<id>-reel.mp4
 */
import { execFileSync } from 'node:child_process';
import { readdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = dirname(fileURLToPath(import.meta.url));
const OUT = join(ROOT, 'out');
const { POSTS } = createRequire(import.meta.url)('./posts.js');

const DUR = +process.env.DUR || 3.6;   // секунд на слайд
const FADE = 0.4;  // перелистывание
const FPS = 30;

const slidesFor = (id) => readdirSync(OUT)
  .map((f) => ({ f, m: f.match(new RegExp(`^${id}-(\\d+)\\.png$`)) }))
  .filter((x) => x.m)
  .sort((a, b) => a.m[1] - b.m[1])
  .map((x) => join(OUT, x.f));

const ids = process.argv.slice(2);
const posts = POSTS.filter((p) => (ids.length ? ids.includes(p.id) : p.format === 'carousel'));

for (const post of posts) {
  const slides = slidesFor(post.id);
  if (!slides.length) { console.log(`${post.id}: нет слайдов, сначала node gen-slides.js`); continue; }
  const args = ['-y', '-loglevel', 'error'];
  for (const s of slides) args.push('-i', s);
  args.push('-f', 'lavfi', '-i', 'anullsrc=r=44100:cl=stereo');

  const frames = Math.round(DUR * FPS);
  const Z = `(540*(1-1/(1+0.06*in/${frames})))`;
  const f = slides.map((_, i) =>
    `[${i}:v]split[a${i}][b${i}];` +
    `[a${i}]scale=1920:1920,crop=1080:1920,boxblur=30:2,eq=brightness=-0.25,loop=loop=${frames - 1}:size=1,fps=${FPS},setpts=N/${FPS}/TB[bg${i}];` +
    `[b${i}]scale=1080:1080,loop=loop=${frames - 1}:size=1,fps=${FPS},setpts=N/${FPS}/TB,` +
    `perspective=x0='${Z}':y0='${Z}':x1='1080-${Z}':y1='${Z}':x2='${Z}':y2='1080-${Z}':x3='1080-${Z}':y3='1080-${Z}':eval=frame:interpolation=linear[fg${i}];` +
    `[bg${i}][fg${i}]overlay=0:420:shortest=1,setsar=1,format=yuv420p[v${i}]`);
  let last = '[v0]';
  for (let i = 1; i < slides.length; i++) {
    f.push(`${last}[v${i}]xfade=transition=slideleft:duration=${FADE}:offset=${(i * (DUR - FADE)).toFixed(2)}[x${i}]`);
    last = `[x${i}]`;
  }
  const total = slides.length * DUR - (slides.length - 1) * FADE;
  const out = join(OUT, `${post.id}-reel.mp4`);
  args.push('-filter_complex', f.join(';'), '-map', last, '-map', `${slides.length}:a`,
    '-t', total.toFixed(2), '-r', String(FPS), '-c:v', 'libx264', '-crf', '20', '-preset', 'medium',
    '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '96k', '-movflags', '+faststart', out);
  execFileSync('ffmpeg', args, { stdio: 'inherit' });
  console.log(`${post.id}: ${out} (${total.toFixed(1)} с)`);
}
