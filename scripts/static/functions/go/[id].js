/**
 * Cloudflare Pages Function: /go/<id> — партнёрский редиректор с жест-гейтом
 * «человек vs бот» (сетевой стандарт 20.11.2026). Карта id→deeplink лежит в
 * offers.js, которую билд (scripts/static/build.sh) выгружает из includes/affiliate.php.
 *
 * 302 на партнёра — только на реальный клик человека с нашей страницы, иначе 204
 * без Location (сеть клик не засчитывает). Не клоакинг: href, анкор и пометка
 * «Реклама» одинаковы для всех.
 *
 * Правила (по порядку):
 *  1. бот-UA, предзагрузка (Sec-Purpose/Purpose: prefetch), Sec-Fetch-Mode ≠ navigate → 204;
 *  2. браузер, который умеет Sec-Fetch-User (Chrome/Edge/Opera 76+, Firefox 90+,
 *     Safari 16.4+, все iOS-браузеры на WebKit 16.4+): нет ни одного Sec-Fetch-* при
 *     UA с Chrome/ → 204 (ua-mismatch); нет Sec-Fetch-User: ?1 → 204 (no-user-gesture);
 *  3. мягкий путь по Referer на наш хост — только для версий старше перечисленных
 *     (разбор версии в UA), считается отдельно как click-legacy.
 * Каждый исход шлётся в сетевой маячок событием go_hit{reason, net} — без IP и UA.
 */
import { OFFERS, DEEPLINKS } from "./offers.js";

const NOINDEX = { "Cache-Control": "no-store", "X-Robots-Tag": "noindex, nofollow" };
const OUR_HOSTS = [
  "prodom-expert.com", "www.prodom-expert.com", "prodom-expert.pages.dev",
];
const BEACON = "https://b.izntools.com/e";
const GO_TTL_S = 900;
function fnv(str, seed) { let h = seed >>> 0; for (let i = 0; i < str.length; i++) { h ^= str.charCodeAt(i); h = Math.imul(h, 0x01000193) >>> 0; } return h >>> 0; }
function goSig(id, slug, t) { let s = "prodom-expert/go/v1/7c3f1d9a52e8|" + id + "|" + slug + "|" + t; let r = s.split("").reverse().join(""); return fnv(s, 0x811c9dc5).toString(36) + fnv(r, 0x9747b28c).toString(36); }

/** Сеть по хосту deeplink — для счёта переходов по сетям. */
function netOf(url) {
  try {
    const u = new URL(url); const host = u.host.toLowerCase();
    if (/\/[gc]\//.test(u.pathname)) return "admitad";
    if (host.includes("zaim-srochno24")) return "leadssu";
    if (host.includes("planner5d")) return "planner5d";
    if (/^ru\.|\.xyz$|trackerpro|gettracker|io0\d|io10|z0\d|i0\d/.test(host)) return "indoleads";
  } catch { /* мусор */ }
  return "other";
}

/** Умеет ли браузер слать Sec-Fetch-User — по семейству и версии в UA. */
function supportsUserGesture(ua) {
  const ios = ua.match(/(?:iPhone|iPad|iPod)[^)]*OS (\d+)_(\d+)/);
  if (ios) return +ios[1] > 16 || (+ios[1] === 16 && +ios[2] >= 4);
  const chrome = ua.match(/(?:Chrome|Chromium)\/(\d+)/);
  if (chrome) return +chrome[1] >= 76;
  const ff = ua.match(/Firefox\/(\d+)/);
  if (ff) return +ff[1] >= 90;
  const safari = /Safari\//.test(ua) && ua.match(/Version\/(\d+)\.(\d+)/);
  if (safari) return +safari[1] > 16 || (+safari[1] === 16 && +safari[2] >= 4);
  return false; // неизвестный/старый движок — мягкий путь по Referer
}

export const onRequest = async ({ params, request, waitUntil }) => {
  const id = Array.isArray(params.id) ? params.id[0] : params.id;
  let url = OFFERS[id];
  if (!url) return new Response("Not found", { status: 404, headers: NOINDEX });

  const h = request.headers;
  const site = h.get("sec-fetch-site");
  const mode = h.get("sec-fetch-mode");
  const secUser = h.get("sec-fetch-user");
  const ua = h.get("user-agent") ?? "";
  const ref = h.get("referer") ?? "";
  const secPurpose = (h.get("sec-purpose") || "").toLowerCase();
  const legacyPurpose = (h.get("purpose") || h.get("x-moz") || h.get("x-purpose") || "").toLowerCase();
  const anySecFetch = site !== null || mode !== null || secUser !== null || h.get("sec-fetch-dest") !== null;

  let sameHost = false;
  try { sameHost = OUR_HOSTS.includes(new URL(ref).host.toLowerCase()); } catch { /* нет/мусор */ }

  let reason;
  if (!/Mozilla/i.test(ua)
      || /\b(bot|crawler|spider|scrape|preview|headless|monitor|fetch|curl|wget|python|axios|java|go-http|okhttp|libwww)\b/i.test(ua)) {
    reason = "bot-ua";
  } else if (/prefetch|prerender/.test(secPurpose) || /prefetch|prerender|preview/.test(legacyPurpose)) {
    reason = "prefetch";
  } else if (mode !== null && mode !== "navigate") {
    reason = "not-navigation";
  } else if (supportsUserGesture(ua)) {
    if (!anySecFetch) reason = /Chrome\//.test(ua) ? "ua-mismatch" : "no-sec-fetch";
    else if (secUser !== "?1") reason = "no-user-gesture";
    else if (!(site === "same-origin" || site === "same-site" || sameHost)) reason = "not-from-us";
    else reason = "click";
  } else {
    reason = sameHost ? "click-legacy" : "not-from-us";
  }

  // Подписанный токен клика (id + слаг + время): вписывает main.js при доверенном нажатии.
  if (reason === "click" || reason === "click-legacy") {
    const sp = new URL(request.url).searchParams;
    const t = sp.get("t"), k = sp.get("k"), slug = (sp.get("p") || "").replace(/[^A-Za-z0-9_-]/g, "");
    const secs = t && /^[0-9a-z]{1,12}$/.test(t) ? parseInt(t, 36) : NaN;
    if (!k || !Number.isFinite(secs)) reason = "no-token";
    else if (Math.abs(Date.now() / 1000 - secs) > GO_TTL_S) reason = "stale-token";
    else if (k !== goSig(id, slug, t)) reason = "bad-token";
  }

  const net = netOf(url);
  // Счёт исходов в сетевой маячок (без IP и UA): go_hit{reason, net}.
  try {
    waitUntil(fetch(BEACON, {
      method: "POST",
      headers: { "Origin": "https://prodom-expert.com", "Content-Type": "text/plain", "User-Agent": "prodom-expert-go/1.0" },
      body: JSON.stringify({ e: "go_hit", p: "/go/" + id, d: { reason, net, offer: id } }),
    }).catch(() => {}));
  } catch { /* счёт не должен ломать переход */ }

  if (reason !== "click" && reason !== "click-legacy") {
    return new Response(null, { status: 204, headers: NOINDEX });
  }

  // sub-id — помечаем страницу-источник. Формат метки зависит от сети:
  //  • Admitad-deeplink (путь /g/ или /c/) → subid=<p>
  //  • Leads.su (трекер order.zaim-srochno24.ru) → aff_sub1=<p>
  //  • Indoleads → p1=<p>
  const p = (new URL(request.url)).searchParams.get("p") || "";
  const psafe = p.replace(/[^A-Za-z0-9_-]/g, "");
  // Категорийный диплинк: на странице-источнике ведём в профильную категорию магазина.
  // Admitad — параметр ulp, Indoleads — параметр url. Нет записи — главная, как раньше.
  const target = psafe && DEEPLINKS[id] ? DEEPLINKS[id][psafe] : "";
  if (target && (net === "admitad" || net === "indoleads")) {
    url += (url.includes("?") ? "&" : "?") + (net === "admitad" ? "ulp" : "url") + "=" + encodeURIComponent(target);
  }
  if (psafe) {
    const param = net === "admitad" ? "subid" : net === "leadssu" ? "aff_sub1" : net === "indoleads" ? "p1" : net === "planner5d" ? "sub1" : "";
    const val = net === "planner5d" ? "prodom-" + psafe : psafe;   // Affise: sub1 = prodom-<страница>
    if (param) url += (url.includes("?") ? "&" : "?") + param + "=" + encodeURIComponent(val);
  }

  return new Response(null, { status: 302, headers: { Location: url, ...NOINDEX } });
};
