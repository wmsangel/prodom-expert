/**
 * ДомЭксперт — main.js
 * Бургер-меню и мобильная адаптация
 */

document.addEventListener('DOMContentLoaded', function () {

  // === Переключатель темы ===
  // Саму тему на <html> ставит инлайн-скрипт в шапке — до отрисовки страницы.
  // Здесь только переключение и запоминание выбора.
  const themeToggle = document.getElementById('themeToggle');
  if (themeToggle) {
    const root = document.documentElement;

    const syncButton = function () {
      const isDark = root.getAttribute('data-theme') === 'dark';
      themeToggle.setAttribute('aria-pressed', String(isDark));
      themeToggle.setAttribute('aria-label', isDark ? 'Включить светлую тему' : 'Включить тёмную тему');
    };
    syncButton();

    themeToggle.addEventListener('click', function () {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      syncButton();
      try {
        localStorage.setItem('domexpert-theme', next);
      } catch (e) { /* приватный режим — тема продержится до конца сессии */ }
    });

    // Пока выбор не сделан вручную, следуем за системной настройкой:
    // переключение тёмного режима в ОС меняет и сайт, без перезагрузки.
    if (window.matchMedia) {
      const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
      const onSystemChange = function (e) {
        try {
          if (localStorage.getItem('domexpert-theme')) return;
        } catch (err) { /* localStorage недоступен — следуем за системой */ }
        root.setAttribute('data-theme', e.matches ? 'dark' : 'light');
        syncButton();
      };
      if (systemDark.addEventListener) systemDark.addEventListener('change', onSystemChange);
      else if (systemDark.addListener) systemDark.addListener(onSystemChange);
    }
  }

  // === Burger Menu ===
  const burgerBtn = document.getElementById('burgerBtn');
  const mainNav   = document.getElementById('mainNav');

  if (burgerBtn && mainNav) {
    burgerBtn.addEventListener('click', function () {
      const isOpen = mainNav.classList.toggle('open');
      burgerBtn.classList.toggle('open', isOpen);
      burgerBtn.setAttribute('aria-expanded', isOpen);
      document.body.style.overflow = isOpen ? 'hidden' : '';
    });

    // Закрыть при клике вне меню
    document.addEventListener('click', function (e) {
      if (!mainNav.contains(e.target) && !burgerBtn.contains(e.target)) {
        mainNav.classList.remove('open');
        burgerBtn.classList.remove('open');
        burgerBtn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
      }
    });

    // Закрыть при клике на ссылку в меню
    mainNav.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        mainNav.classList.remove('open');
        burgerBtn.classList.remove('open');
        document.body.style.overflow = '';
      });
    });

    // Закрыть при ESC
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && mainNav.classList.contains('open')) {
        mainNav.classList.remove('open');
        burgerBtn.classList.remove('open');
        burgerBtn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        burgerBtn.focus();
      }
    });
  }

  // === Sticky header shadow ===
  const header = document.querySelector('.site-header');
  if (header) {
    window.addEventListener('scroll', function () {
      header.style.boxShadow = window.scrollY > 20
        ? '0 4px 20px rgba(0,0,0,0.35)'
        : '0 2px 12px rgba(0,0,0,0.3)';
    }, { passive: true });
  }

  // === Подсветка текущего раздела в оглавлении ===
  const tocLinks = document.querySelectorAll('.article-toc-list a');
  if (tocLinks.length) {
    const sections = [];
    tocLinks.forEach(function (link) {
      const heading = document.getElementById(decodeURIComponent(link.getAttribute('href').slice(1)));
      if (heading) sections.push({ heading: heading, link: link });
    });

    let current = null;
    const updateCurrent = function () {
      // Активен последний заголовок, ушедший выше линии чтения: пока читают текст
      // раздела, сам заголовок уже уехал за верх экрана.
      let active = null;
      for (let i = 0; i < sections.length; i++) {
        if (sections[i].heading.getBoundingClientRect().top <= 120) active = sections[i];
        else break;
      }
      // У самого низа страницы подсвечиваем последний раздел: до его заголовка
      // линия чтения может не дойти, если раздел короткий.
      if (sections.length &&
          window.innerHeight + window.scrollY >= document.body.scrollHeight - 40) {
        active = sections[sections.length - 1];
      }
      if (active === current) return;
      if (current) current.link.classList.remove('is-current');
      current = active;
      if (current) current.link.classList.add('is-current');
    };

    let ticking = false;
    const onScroll = function () {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () {
        updateCurrent();
        ticking = false;
      });
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    updateCurrent();
  }

  // === Smooth reveal on scroll ===
  if ('IntersectionObserver' in window) {
    const cards = document.querySelectorAll('.article-card, .article-list-item, .sidebar-widget');
    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });

    cards.forEach(function (card) {
      card.style.opacity    = '0';
      card.style.transform  = 'translateY(16px)';
      card.style.transition = 'opacity 0.45s ease, transform 0.45s ease';
      observer.observe(card);
    });
  }

});

/* Плавающий виджет: отзыв/ошибка + поддержать (footer.php). Независимый модуль. */
(function () {
  var fab = document.getElementById('fab');
  var toggle = document.getElementById('fabToggle');
  if (!fab || !toggle) return;

  function setOpen(open) {
    fab.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Закрыть меню обратной связи' : 'Обратная связь и поддержка');
  }

  // Чтобы кнопку не перекрывал cookie-баннер (fixed, во всю ширину снизу),
  // пока он виден — поднимаем FAB над ним; исчез — возвращаем в угол.
  function avoidBanner() {
    var banner = document.querySelector('.cookie-consent');
    var visible = banner && banner.offsetParent !== null && banner.offsetHeight > 0;
    fab.style.bottom = visible ? (banner.offsetHeight + 16) + 'px' : '';
  }
  avoidBanner();
  try {
    new MutationObserver(avoidBanner).observe(document.body, { childList: true, subtree: true, attributes: true });
  } catch (e) {}
  window.addEventListener('resize', avoidBanner);
  toggle.addEventListener('click', function (e) {
    e.stopPropagation();
    var willOpen = !fab.classList.contains('open');
    setOpen(willOpen);
    if (willOpen && window.duTrack) window.duTrack('fab_open', { item: 'fab' });
  });
  document.addEventListener('click', function (e) { if (!fab.contains(e.target)) setOpen(false); });
  var donateLink = fab.querySelector('.fab-action[href="/podderzhat.php"]');
  if (donateLink) donateLink.addEventListener('click', function () { if (window.duTrack) window.duTrack('donate_click', { item: 'donate', from: 'fab' }); });

  // Модалка
  var modal = document.getElementById('fbModal');
  var openBtn = document.getElementById('fabFeedback');
  var closeBtn = document.getElementById('fbClose');
  var form = document.getElementById('fbForm');
  var status = document.getElementById('fbStatus');
  var submit = document.getElementById('fbSubmit');
  var msg = document.getElementById('fbMessage');
  var pageField = document.getElementById('fbPage');
  var lastFocus = null;

  function openModal() {
    if (!modal) return;
    lastFocus = document.activeElement;
    if (pageField) pageField.value = location.href;
    modal.hidden = false; modal.classList.add('open');
    setOpen(false);
    if (window.duTrack) window.duTrack('feedback_open', { page: location.pathname });
    setTimeout(function () { if (msg) msg.focus(); }, 40);
  }
  function closeModal() {
    if (!modal) return;
    modal.classList.remove('open'); modal.hidden = true;
    if (status) { status.textContent = ''; status.className = 'fb-status'; }
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  if (openBtn) openBtn.addEventListener('click', openModal);
  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { if (modal && modal.classList.contains('open')) closeModal(); else setOpen(false); }
  });

  if (form) form.addEventListener('submit', function (e) {
    e.preventDefault();
    status.textContent = ''; status.className = 'fb-status';
    submit.disabled = true; submit.textContent = 'Отправляем…';
    var data = new URLSearchParams(new FormData(form));
    fetch('/feedback.php', { method: 'POST', body: data, headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (res) {
        if (res && res.ok) {
          status.textContent = 'Спасибо! Сообщение отправлено.'; status.className = 'fb-status ok';
          if (window.duTrack) window.duTrack('feedback_sent', { page: location.pathname });
          form.reset();
          setTimeout(closeModal, 1800);
        } else {
          status.textContent = 'Не удалось отправить. Напишите на info@prodom-expert.com';
          status.className = 'fb-status err';
        }
      })
      .catch(function () {
        status.textContent = 'Ошибка сети. Напишите на info@prodom-expert.com';
        status.className = 'fb-status err';
      })
      .finally(function () { submit.disabled = false; submit.textContent = 'Отправить'; });
  });
})();

/* ── Партнёрские ссылки, вариант B' (сетевой стандарт 27.11.2026): в статическом HTML
   нет ни /go-URL, ни партнёрских URL — только <a data-go="id" data-gop="слаг">. Адрес
   /go/<id>?p=<слаг> подставляется в момент нажатия (до перехода по ссылке): боты, которые
   читают статический HTML, адреса не видят. Слушатели в capture-фазе, зарегистрированы
   раньше аналитики ниже, чтобы href был готов к её чтению. ── */
(function () {
  // Подписанный адрес (id + слаг + время, TTL 15 мин на сервере): голый, старый или чужой
  // /go-URL получает 204. Подпись ставится только при доверенном действии пользователя.
  function fnv(str, seed) { var h = seed >>> 0; for (var i = 0; i < str.length; i++) { h ^= str.charCodeAt(i); h = Math.imul(h, 0x01000193) >>> 0; } return h >>> 0; }
  function goSig(id, slug, t) { var s = "prodom-expert/go/v1/7c3f1d9a52e8|" + id + "|" + slug + "|" + t; var r = s.split("").reverse().join(""); return fnv(s, 0x811c9dc5).toString(36) + fnv(r, 0x9747b28c).toString(36); }
  function arm(e) {
    if (!e.isTrusted) return;
    var a = e.target && e.target.closest ? e.target.closest('a[data-go]') : null;
    if (!a) return;
    var id = a.getAttribute('data-go') || '';
    if (!/^[A-Za-z0-9_-]+$/.test(id)) return;
    var p = a.getAttribute('data-gop') || '';
    var t = Math.floor(Date.now() / 1000).toString(36);
    var href = '/go/' + id + '?' + (p ? 'p=' + encodeURIComponent(p) + '&' : '') + 't=' + t + '&k=' + goSig(id, p, t);
    a.setAttribute('href', href);
  }
  ['pointerdown', 'mousedown', 'touchstart', 'focusin', 'keydown', 'contextmenu', 'click', 'auxclick']
    .forEach(function (t) { document.addEventListener(t, arm, true); });
})();

/* ── Аналитика: единый хелпер событий в Метрику (reachGoal) и GA4 (event) ──
   Уважает cookie-согласие (как метрика в footer.php). Ничего не шлёт при 'necessary'. */
(function () {
  var YM_ID = 108673434;
  // Сетевое соглашение: у КАЖДОГО события есть параметр item (главный, строка — что именно
  // произошло). Если явно не задан — выводим из осмысленного поля (calc/slug/dest/q/net/from).
  window.duTrack = function (name, params) {
    params = params || {};
    if (params.item == null || params.item === '') {
      params.item = params.calc || params.slug || params.dest || params.kind || params.net || params.from || params.page || '';
    }
    // Сетевой маячок без куки (b.izntools.com): шлём ВСЕГДА — согласия не требует,
    // сам отбирает стандартные ключи. Очередь — если b.js ещё не загрузился.
    try {
      if (window.iznTrack) window.iznTrack(name, params);
      else (window.iznTrackQ = window.iznTrackQ || []).push([name, params]);
    } catch (e) {}
    // GA4 + Яндекс.Метрика (ставят куки) — уважают согласие.
    try { if (localStorage.getItem('cookie_consent') === 'necessary') return; } catch (e) {}
    try { if (typeof window.ym === 'function') window.ym(YM_ID, 'reachGoal', name, params); } catch (e) {}
    try { if (typeof window.gtag === 'function') window.gtag('event', name, params); } catch (e) {}
  };

  // Трекер → сеть по домену партнёрской ссылки (для параметра platform).
  function affPlatform(host) {
    if (/^ru\.|xyz$|trackerpro|gettracker|io10|z0\d|i0\d/.test(host)) return 'indoleads';
    if (/ytebb\.com/.test(host)) return 'sbermarketing';
    return 'admitad';
  }

  var SITE_HOST = location.hostname.replace(/^www\./, '');

  // Денежный путь: партнёрский блок попал на экран (по одному событию на место за загрузку).
  // Без этого шага не понять, не видят блок или видят и не нажимают.
  (function () {
    if (!('IntersectionObserver' in window)) return;
    var seen = {};
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        io.unobserve(en.target);
        var place = en.target.getAttribute('data-placement') || 'in_article';
        if (seen[place]) return;
        seen[place] = true;
        window.duTrack('affiliate_view', { item: place, placement: place, network: en.target.getAttribute('data-net') || '', page: location.pathname });
      });
    }, { threshold: 0.6 });
    function watch() {
      Array.prototype.forEach.call(document.querySelectorAll('a[rel~="sponsored"][data-go]'), function (a) { io.observe(a); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watch); else watch();
  })();

  // Делегированный трекинг кликов.
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '';
    // Явная метка трекинга (наше промо, share, подписка и т.п.): data-track="событие"
    var dt = a.getAttribute('data-track');
    if (dt) {
      window.duTrack(dt, { item: a.getAttribute('data-item') || a.getAttribute('data-net') || '', net: a.getAttribute('data-net') || '', page: location.pathname });
    }
    // Партнёрская ссылка (rel="sponsored …"): «Где купить» и финансовые блоки.
    var rel = (a.getAttribute('rel') || '');
    if (rel.indexOf('sponsored') !== -1) {
      var host = ''; try { host = new URL(a.href).hostname; } catch (_) {}
      // Сеть берём из data-net (ссылка ведёт на /go/, хост — наш, не партнёрский),
      // иначе определяем по хосту. placement — из data-placement (финблоки) или 'in_article'.
      var net = a.getAttribute('data-net') || affPlatform(host);
      var placement = a.getAttribute('data-placement') || 'in_article';
      var offer = a.getAttribute('data-ad') || '';
      // offer — конкретный оффер/карта (для сравнения EPC по картам в ротации).
      window.duTrack('affiliate_click', { item: offer || host, offer: offer, placement: placement, network: net, platform: net, page: location.pathname, dest: host });
      return;
    }
    // Слайд на главной
    var slide = a.closest ? a.closest('.hero-slide') : null;
    if (slide) {
      var m = href.match(/\/article\/([a-z0-9-]+)/);
      window.duTrack('slider_click', { item: m ? m[1] : '', slug: m ? m[1] : '' });
      return;
    }
    // Внешний переход (не партнёрский, не наш домен) → outbound_click
    if (/^https?:\/\//i.test(href) && !dt) {
      var oh = ''; try { oh = new URL(a.href).hostname.replace(/^www\./, ''); } catch (_) {}
      if (oh && oh !== SITE_HOST) { window.duTrack('outbound_click', { item: oh, host: oh }); }
    }
  }, true);
})();

/* ── Гео-гейт блоков data-geo="RU": финансовые офферы (карты/ипотека) российские,
   показываем только читателям из РФ. Один запрос к Cloudflare /cdn-cgi/trace
   (loc=XX). RU → показываем (hidden→false); иначе удаляем блок из DOM. Сбой запроса
   (не прод / не Cloudflare) → не-RU → блок убираем (на сайте не показывается). */
(function () {
  var geoEls = document.querySelectorAll('[data-geo]');
  if (!geoEls.length) { return; }
  function apply(cc) {
    for (var i = 0; i < geoEls.length; i++) {
      var want = geoEls[i].getAttribute('data-geo');           // RU — российские офферы; NONRU — зарубежные
      var show = want === 'NONRU' ? (!!cc && cc !== 'RU') : cc === 'RU';
      if (show) { geoEls[i].hidden = false; }
      else if (geoEls[i].parentNode) { geoEls[i].parentNode.removeChild(geoEls[i]); }
    }
  }
  try {
    fetch('/cdn-cgi/trace', { cache: 'no-store' })
      .then(function (r) { return r.text(); })
      .then(function (t) { var m = /(?:^|\n)loc=([A-Z]{2})/.exec(t); apply(m ? m[1] : null); })
      .catch(function () { apply(null); });
  } catch (e) { apply(null); }
})();


/* Новогоднее оформление: класс ny на <html> с 10.12 по 14.01 (по дате посетителя, без ручного снятия в январе). */
(function () {
  try {
    var d = new Date(), m = d.getMonth() + 1, day = d.getDate();
    if ((m === 12 && day >= 10) || (m === 1 && day <= 14)) { document.documentElement.classList.add('ny'); }
    else if (/[?&]ny=1(&|$)/.test(location.search)) { document.documentElement.classList.add('ny'); } // предпросмотр
  } catch (e) {}
})();


/* Проба 18.12–25.12.2026: выезжающая плашка «Подпишитесь на Telegram-канал».
   Автоотключение по дате (конец 25.12 включительно). Показ: через 20 с или на 50 % прокрутки,
   только после выбора в cookie-баннере; после закрытия не показываем 7 дней. */
(function () {
  try {
    if (Date.now() >= Date.UTC(2026, 11, 26)) return;
    var KEY = 'tg_slidein_closed';
    var closed = parseInt(localStorage.getItem(KEY) || '0', 10);
    if (closed && Date.now() - closed < 7 * 864e5) return;
    if (!localStorage.getItem('cookie_consent')) { /* баннер ещё на экране — не перекрываем */
      var t0 = setInterval(function () { if (localStorage.getItem('cookie_consent')) { clearInterval(t0); arm(); } }, 2000);
      setTimeout(function () { clearInterval(t0); }, 120000);
      return;
    }
    arm();
  } catch (e) {}
  function arm() {
    var shown = false;
    function show() {
      if (shown) return; shown = true;
      window.removeEventListener('scroll', onScroll);
      var el = document.createElement('aside');
      el.className = 'tg-slidein'; el.setAttribute('role', 'complementary'); el.setAttribute('aria-label', 'Telegram-канал');
      el.innerHTML = '<p>Новые статьи о ремонте и расчёты — в Telegram-канале «ДомЭксперт».</p>' +
        '<a class="tg-slidein-btn" href="https://t.me/prodom_expert" target="_blank" rel="noopener">Подписаться</a>' +
        '<button type="button" class="tg-slidein-close" aria-label="Закрыть">×</button>';
      document.body.appendChild(el);
      requestAnimationFrame(function () { el.classList.add('is-on'); });
      if (window.duTrack) window.duTrack('tg_promo_shown', { placement: 'slidein' });
      el.querySelector('.tg-slidein-btn').addEventListener('click', function () {
        if (window.duTrack) window.duTrack('cta_click', { placement: 'tg_slidein' });
      });
      el.querySelector('.tg-slidein-close').addEventListener('click', function () {
        try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {}
        if (window.duTrack) window.duTrack('tg_promo_closed', { placement: 'slidein' });
        el.classList.remove('is-on'); setTimeout(function () { el.remove(); }, 300);
      });
    }
    function onScroll() {
      var h = document.documentElement.scrollHeight - window.innerHeight;
      if (h > 0 && window.scrollY / h >= 0.5) show();
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    setTimeout(show, 20000);
  }
})();
