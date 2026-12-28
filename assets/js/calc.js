/**
 * Каркас калькуляторов ДомЭксперт.
 *
 * Разметка калькулятора лежит в calculators/<slug>.html и выглядит так:
 *
 *   <form class="calc" data-calc="oboi"> …поля с атрибутом name… </form>
 *   <div class="calc-result" data-calc-result="oboi"></div>
 *   <script>DomCalc.register('oboi', function (v, f) { return '<html-результат>'; });</script>
 *
 * Каркас сам собирает значения полей, вызывает функцию расчёта при любом вводе
 * и подставляет результат. Ничего никуда не отправляется: расчёт идёт в браузере.
 */
(function (window, document) {
  'use strict';

  var NBSP = ' ';

  /** Форматирование чисел и денег в привычном виде: 12 500 ₽, 3,5 м². */
  var format = {
    num: function (value, digits) {
      if (!isFinite(value)) { return '—'; }
      var d = typeof digits === 'number' ? digits : 0;
      var fixed = Math.abs(value).toFixed(d);
      var parts = fixed.split('.');
      parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, NBSP);
      return (value < 0 ? '−' : '') + parts.join(',');
    },
    money: function (value) {
      return format.num(Math.round(value), 0) + NBSP + '₽';
    },
    range: function (from, to) {
      return format.money(from) + ' — ' + format.money(to);
    },
    /** Строка таблицы результата. */
    row: function (label, value, hint) {
      return '<tr><th scope="row">' + label + '</th><td>' + value + '</td>' +
             (hint ? '<td class="calc-hint">' + hint + '</td>' : '<td></td>') + '</tr>';
    },
    /** Таблица результата целиком. */
    table: function (rows, caption) {
      return '<div class="calc-table-wrap"><table class="calc-table">' +
             (caption ? '<caption>' + caption + '</caption>' : '') +
             '<tbody>' + rows.join('') + '</tbody></table></div>';
    },
    /** Крупная итоговая цифра. */
    total: function (label, value, note) {
      return '<div class="calc-total"><span class="calc-total-label">' + label + '</span>' +
             '<span class="calc-total-value">' + value + '</span>' +
             (note ? '<span class="calc-total-note">' + note + '</span>' : '') + '</div>';
    },
    /** Предупреждение или пояснение под результатом. */
    note: function (text) {
      return '<p class="calc-note">' + text + '</p>';
    }
  };

  /** F2: состояние формы ↔ адрес. Хэш #c=имя:значение;… — не индексируется, не уходит на сервер. */
  function packState(form) {
    var parts = [], fields = form.querySelectorAll('input, select, textarea');
    for (var i = 0; i < fields.length; i++) {
      var el = fields[i];
      if (!el.name || el.type === 'file' || el.type === 'password') { continue; }
      if (el.type === 'radio' && !el.checked) { continue; }
      var val = el.type === 'checkbox' ? (el.checked ? '1' : '0') : String(el.value);
      if (val.length > 80) { continue; }
      parts.push(encodeURIComponent(el.name) + '~' + encodeURIComponent(val));
    }
    return parts.join(',');
  }
  function applyState(form, str) {
    var pairs = str.split(','), map = {};
    for (var i = 0; i < pairs.length; i++) {
      var kv = pairs[i].split('~');
      if (kv.length === 2) { try { map[decodeURIComponent(kv[0])] = decodeURIComponent(kv[1]); } catch (e) {} }
    }
    var fields = form.querySelectorAll('input, select, textarea');
    for (var j = 0; j < fields.length; j++) {
      var el = fields[j];
      if (!el.name || !(el.name in map)) { continue; }
      if (el.type === 'checkbox') { el.checked = map[el.name] === '1'; }
      else if (el.type === 'radio') { el.checked = (el.value === map[el.name]); }
      else if (el.tagName === 'SELECT') { for (var k = 0; k < el.options.length; k++) { if (el.options[k].value === map[el.name]) { el.value = map[el.name]; break; } } }
      else { el.value = map[el.name]; }
    }
  }

  var DomCalc = {
    _fns: {},

    /** Форматирование доступно снаружи: используется в тестах расчётов. */
    format: format,

    /** Регистрирует функцию расчёта: (values, format) => html. */
    register: function (name, fn) {
      this._fns[name] = fn;
      if (this._ready) { this.run(name); }
    },

    /** Считывает значения всех полей формы. */
    values: function (form) {
      var v = {};
      var fields = form.querySelectorAll('input, select, textarea');
      for (var i = 0; i < fields.length; i++) {
        var el = fields[i];
        if (!el.name) { continue; }
        if (el.type === 'checkbox') {
          v[el.name] = el.checked;
        } else if (el.type === 'radio') {
          if (el.checked) { v[el.name] = el.value; }
        } else if (el.type === 'number' || el.dataset.numeric === 'true') {
          var n = parseFloat(String(el.value).replace(',', '.'));
          v[el.name] = isFinite(n) ? n : 0;
        } else {
          v[el.name] = el.value;
        }
      }
      return v;
    },

    /** Пересчитывает один калькулятор по имени. */
    run: function (name) {
      var form = document.querySelector('form[data-calc="' + name + '"]');
      var out = document.querySelector('[data-calc-result="' + name + '"]');
      var fn = this._fns[name];
      if (!form || !out || !fn) { return; }
      try {
        var html = fn(this.values(form), format);
        out.innerHTML = html || '';
        out.hidden = !html;
      } catch (err) {
        out.innerHTML = '<p class="calc-note">Проверьте введённые значения — расчёт не получился.</p>';
        out.hidden = false;
        if (window.duTrack) { window.duTrack('tool_error', { tool: name, reason: 'calc_exception' }); }
        if (window.console && console.warn) { console.warn('[calc:' + name + ']', err); }
      }
    },

    /** Навешивает пересчёт на все формы страницы. */
    init: function () {
      var self = this;
      var forms = document.querySelectorAll('form[data-calc]');
      for (var i = 0; i < forms.length; i++) {
        (function (form) {
          var name = form.getAttribute('data-calc');
          // F2: восстановить расчёт из адреса (#c=…), если пришли по чьей-то ссылке.
          var mh = /(?:^#|&)c=([^&]*)/.exec(location.hash || '');
          var restored = false;
          if (mh && mh[1]) { applyState(form, mh[1]); restored = true; }
          // Аналитика (стандарт событий сети): инструмент открыт — одно событие на форму.
          // Калькулятор внутри статьи открыт не тогда, когда загрузилась статья, а когда до него долистали.
          var opened = function () {
            if (window.duTrack) window.duTrack('tool_opened', form.dataset.placement ? { tool: name, placement: form.dataset.placement } : { tool: name });
          };
          if (form.dataset.placement && 'IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (es) { if (es[0] && es[0].isIntersecting) { io.disconnect(); opened(); } });
            io.observe(form);
          } else { opened(); }
          form.addEventListener('input', function () {
            self.run(name);
            // Аналитика: инструмент сделал работу — одно событие на форму за загрузку.
            if (!form._duTracked) { form._duTracked = true; if (window.duTrack) window.duTrack('tool_used', { tool: name, action: 'calc' }); }
            // Воронка: вовлечённость — три и больше изменений полей за визит (один раз на форму).
            form._duInputs = (form._duInputs || 0) + 1;
            if (form._duInputs === 3 && window.duTrack) { window.duTrack('tool_used', { tool: name, action: 'engaged' }); }
          });
          form.addEventListener('change', function () { self.run(name); });
          form.addEventListener('submit', function (e) { e.preventDefault(); self.run(name); });
          // Кнопка «сбросить» возвращает значения по умолчанию и пересчитывает
          form.addEventListener('reset', function () {
            window.setTimeout(function () { self.run(name); }, 0);
          });
          // F2: адрес обновляется при вводе; кнопка копирует ссылку на текущий расчёт.
          var writeT = null;
          function writeHash() {
            try { history.replaceState(null, '', location.pathname + location.search + '#c=' + packState(form)); } catch (e) {}
          }
          form.addEventListener('input', function () { clearTimeout(writeT); writeT = setTimeout(writeHash, 400); });
          form.addEventListener('change', function () { clearTimeout(writeT); writeT = setTimeout(writeHash, 400); });
          var resBox = document.querySelector('[data-calc-result="' + name + '"]');
          if (resBox && !form.querySelector('.calc-share')) {
            var btn = document.createElement('button');
            btn.type = 'button'; btn.className = 'calc-share btn btn-outline';
            btn.textContent = '🔗 Скопировать ссылку на расчёт';
            btn.addEventListener('click', function () {
              writeHash();
              var url = location.href, done = function () { btn.textContent = '✓ Ссылка скопирована'; setTimeout(function () { btn.textContent = '🔗 Скопировать ссылку на расчёт'; }, 2500); };
              if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(url).then(done, function () { window.prompt('Скопируйте ссылку:', url); }); }
              else { window.prompt('Скопируйте ссылку:', url); }
              if (window.duTrack) { window.duTrack('tool_used', { tool: name, action: 'share_link' }); }
            });
            resBox.parentNode.insertBefore(btn, resBox.nextSibling);
          }
          // Воронка: «увидел результат» — блок результата вошёл в экран (один раз на форму).
          if (resBox && 'IntersectionObserver' in window) {
            var seen = new IntersectionObserver(function (es) {
              if (es[0] && es[0].isIntersecting) { seen.disconnect(); if (window.duTrack) { window.duTrack('tool_result_seen', { tool: name }); } }
            }, { threshold: 0.5 });
            seen.observe(resBox);
          }
          self.run(name);
          if (restored && window.duTrack) { window.duTrack('tool_used', { tool: name, action: 'open_shared' }); }
        })(forms[i]);
      }
      this._ready = true;
    }
  };

  window.DomCalc = DomCalc;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { DomCalc.init(); });
  } else {
    DomCalc.init();
  }
})(window, document);
