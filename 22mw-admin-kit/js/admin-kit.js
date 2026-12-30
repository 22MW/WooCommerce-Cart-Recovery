/*
 * 22MW Admin Kit 2.7.0 — comportamiento. Sin jQuery ni otras dependencias.
 * Guía: ../README.md
 *
 * Deja un objeto global `vfKit` con:
 *   vfKit.modal.open({ title, content, buttons, onClose, wide, side })   la única ventana (2.0.0, K-14: side = panel lateral derecho)
 *   vfKit.modal.close()
 *   vfKit.confirm({ title, text, ok, cancel, danger })             devuelve una promesa: true o false
 *   vfKit.toast(message, 'success' | 'error' | 'warning', { sticky })
 *   vfKit.copy(text)                                               copia y avisa con un mensaje rápido
 *   vfKit.escape(text)                                             texto seguro para meter en HTML
 *   vfKit.ajax(action, data, { nonce, button, success, error, quiet })   la única forma de llamar al servidor; devuelve una promesa
 *   vfKit.theme.get() / .set('light' | 'dark') / .toggle()         modo día y modo noche; se recuerda en este navegador
 *
 * 2.0.0:
 *   vfKit.ajax(action, data, { raw: true, message, button, quiet }) respuesta tal cual: { status, ok, body, text }
 *   vfKit.ajax(…, { button: [b1, b2] })                            varios botones en espera a la vez
 *   vfKit.loading(elemento, true | false)                          zona que carga (o botón en espera)
 *   vfKit.chartColors(elemento?)                                   colores --vf-* resueltos, para un gráfico
 *   aviso 'vf:theme' en document al cambiar día o noche            detail: { theme }
 *
 * 2.3.0:
 *   una línea que se desliza (.vf-scroll: pestañas y botones de la cabecera): flechas de «hay más», rueda y la
 *   elegida a la vista. El marcado de antes (.vf-tabs sin .vf-tabs__list) se pasa solo al nuevo.
 *   menú desplegable de páginas (.vf-pages): abre y cierra; se cierra al elegir, al pulsar fuera o con Escape.
 *
 * 2.4.0:
 *   menú lateral plegable (.vf-app--collapsible): el botón .vf-app__nav-toggle pone y quita is-nav-collapsed en .vf-app.
 *   segundo nivel del menú (.vf-app__nav-parent + .vf-app__nav-sub): abre y cierra con aria-expanded; se abre solo si
 *   contiene la página activa (.is-active); plegado, pulsar una entrada con hijos abre el menú y esa entrada.
 *
 * 2.4.2:
 *   menú que recuerda su estado (data-vf-nav-remember="clave" en .vf-app): si está plegado y qué entradas con hijos están
 *   abiertas, en localStorage (vfKitNav:clave); lo repone al cargar la página siguiente. Los grupos se reconocen por su nombre.
 *
 * 2.4.3:
 *   menú plegable que se abre al pasar el ratón (.vf-app--nav-hover, con .vf-app--collapsible): plegado, el ratón dentro
 *   (unos 200 ms) o el teclado (foco visible) le pone is-nav-peek y lo dibuja encima de la página; al salir se pliega. El
 *   botón del menú lo deja fijo abierto. Lo abierto así no se guarda con data-vf-nav-remember.
 *
 * El resto funciona solo, por atributos en el HTML (ver «Comportamientos» en la guía).
 */
(function () {
  'use strict';

  var labels = { close: 'Close', ok: 'OK', cancel: 'Cancel', copied: 'Copied.', show: 'Show', hide: 'Hide', error: 'Something went wrong. Please try again.', loading: 'Loading…', previous: 'Previous', next: 'Next' };
  if (window.vfKitLabels) { Object.keys(window.vfKitLabels).forEach(function (k) { labels[k] = window.vfKitLabels[k]; }); }

  function escapeHtml(text) {
    return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }

  /* ---------- Ventana emergente ---------- */
  var modal = (function () {
    var root = null, lastFocus = null, onClose = null;

    function focusables() {
      return root ? root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])') : [];
    }
    function onKey(e) {
      if (e.key === 'Escape') { close(); return; }
      if (e.key !== 'Tab') { return; }
      // El foco no sale de la ventana mientras está abierta.
      var f = focusables();
      if (!f.length) { return; }
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    }
    function close() {
      if (!root) { return; }
      document.removeEventListener('keydown', onKey);
      root.parentNode.removeChild(root);
      root = null;
      document.body.classList.remove('vf-modal-open');
      if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
      var cb = onClose;
      onClose = null;
      if (typeof cb === 'function') { cb(); }
    }
    function open(opts) {
      opts = opts || {};
      close();
      lastFocus = document.activeElement;
      onClose = opts.onClose || null;

      root = el('div', 'vf-kit vf-modal' + (opts.wide ? ' vf-modal--wide' : '') + (opts.side ? ' vf-modal--side' : ''));
      var box = el('div', 'vf-modal__box');
      box.setAttribute('role', 'dialog');
      box.setAttribute('aria-modal', 'true');

      var head = el('div', 'vf-modal__head');
      var title = el('h2', 'vf-modal__title', opts.title || '');
      title.id = 'vf-modal-title';
      box.setAttribute('aria-labelledby', title.id);
      var x = el('button', 'vf-modal__x', '×');
      x.type = 'button';
      x.setAttribute('aria-label', labels.close);
      x.addEventListener('click', close);
      head.appendChild(title);
      head.appendChild(x);

      var body = el('div', 'vf-modal__body');
      if (opts.content && opts.content.nodeType) { body.appendChild(opts.content); }
      else { body.innerHTML = opts.content || ''; } // HTML ya preparado por quien llama: los datos van con vfKit.escape().

      box.appendChild(head);
      box.appendChild(body);

      var buttons = opts.buttons === false ? [] : (opts.buttons || [{ label: labels.close, primary: true }]);
      if (buttons.length) {
        var foot = el('div', 'vf-modal__foot');
        buttons.forEach(function (b) {
          var btn = el('button', 'vf-button' + (b.primary ? ' vf-button--primary' : '') + (b.danger ? ' vf-button--danger' : ''), b.label);
          btn.type = 'button';
          btn.addEventListener('click', function () {
            var keep = typeof b.onClick === 'function' ? b.onClick(body, btn) === false : false;
            if (!keep && !b.keepOpen) { close(); }
          });
          foot.appendChild(btn);
        });
        box.appendChild(foot);
      }

      root.appendChild(box);
      root.addEventListener('mousedown', function (e) { if (e.target === root) { close(); } });
      if (opts.side) {
        // K40 (aikb): el panel lateral empieza bajo la barra de WordPress si se ve (por debajo de 600 px no es fija).
        // La página no se desplaza mientras está abierto (vf-modal-open), así que basta con medirla una vez.
        var bar = document.getElementById('wpadminbar');
        if (bar) { root.style.setProperty('--vf-side-top', Math.max(0, Math.round(bar.getBoundingClientRect().bottom)) + 'px'); }
      }
      document.body.appendChild(root);
      document.body.classList.add('vf-modal-open');
      document.addEventListener('keydown', onKey);
      var f = focusables();
      (f[f.length - 1] || x).focus();
      return body;
    }
    return { open: open, close: close };
  })();

  function confirmBox(opts) {
    opts = opts || {};
    return new Promise(function (resolve) {
      var answered = false;
      var p = el('p', '', opts.text || '');
      modal.open({
        title: opts.title || '',
        content: p,
        onClose: function () { if (!answered) { resolve(false); } },
        buttons: [
          { label: opts.cancel || labels.cancel },
          { label: opts.ok || labels.ok, primary: !opts.danger, danger: !!opts.danger, onClick: function () { answered = true; resolve(true); } }
        ]
      });
    });
  }

  /* ---------- Mensaje rápido ---------- */
  var toastTimer = null;
  function toast(message, type, opts) {
    opts = opts || {};
    var old = document.querySelector('.vf-toast');
    if (old) { old.parentNode.removeChild(old); }
    clearTimeout(toastTimer);
    var t = el('div', 'vf-kit vf-toast' + (type === 'error' || type === 'warning' ? ' vf-toast--' + type : ''));
    t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    t.appendChild(el('span', 'vf-toast__text', message));
    var x = el('button', 'vf-toast__x', '×');
    x.type = 'button';
    x.setAttribute('aria-label', labels.close);
    function hide() { t.classList.remove('is-visible'); setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 300); }
    x.addEventListener('click', hide);
    t.appendChild(x);
    // 2.0.0 (K-5): debajo de la cabecera del kit, si la hay, para no taparla.
    var header = document.querySelector('.vf-app__header');
    if (header) {
      var bottom = header.getBoundingClientRect().bottom;
      if (bottom > 0) { t.style.setProperty('--vf-toast-top', Math.round(bottom + 10) + 'px'); }
    }
    document.body.appendChild(t);
    requestAnimationFrame(function () { t.classList.add('is-visible'); });
    if (!opts.sticky && type !== 'error') { toastTimer = setTimeout(hide, opts.duration || 4000); }
  }

  function copy(text) {
    function done() { toast(labels.copied, 'success'); }
    // Sin el portapapeles moderno, o sin permiso para usarlo (página sin HTTPS, marco…): la forma antigua.
    function oldWay() {
      var ta = el('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); done(); } catch (e) { /* sin portapapeles */ }
      document.body.removeChild(ta);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(done, oldWay); return; }
    oldWay();
  }

  /* ---------- Llamadas al servidor (AJAX) ---------- */
  // Una sola forma de llamar a admin-ajax.php. El servidor contesta con wp_send_json_success() o wp_send_json_error().
  // Hace siempre lo mismo: pone el botón en espera, enseña el mensaje de «hecho» o el de error y devuelve los datos.
  // 2.0.0: button puede ser un botón, una lista (array o NodeList) o nada. Se bloquean todos y vuelven siempre.
  function busy(button, on) {
    if (!button) { return; }
    if (!button.nodeType && typeof button.length === 'number') {
      Array.prototype.forEach.call(button, function (b) { busy(b, on); });
      return;
    }
    if (!button.classList) { return; }
    button.classList.toggle('is-busy', on);
    button.disabled = on;
    if (on) { button.setAttribute('aria-busy', 'true'); } else { button.removeAttribute('aria-busy'); }
  }
  function messageOf(data) {
    if (typeof data === 'string') { return data; }
    if (data && typeof data.message === 'string') { return data.message; }
    if (Array.isArray(data) && data[0] && typeof data[0].message === 'string') { return data[0].message; }
    return '';
  }
  // Un dato puede ser un valor suelto, una lista o un objeto con más datos dentro: viaja como en un formulario
  // (lista[] = valor, objeto[clave] = valor, lista[0][clave] = valor), que es como lo lee PHP.
  function addField(body, key, value) {
    if (Array.isArray(value)) {
      value.forEach(function (v, i) { addField(body, key + '[' + (v !== null && typeof v === 'object' ? i : '') + ']', v); });
      return;
    }
    if (value !== null && typeof value === 'object' && !(window.Blob && value instanceof window.Blob)) {
      Object.keys(value).forEach(function (k) { addField(body, key + '[' + k + ']', value[k]); });
      return;
    }
    body.append(key, value === undefined || value === null ? '' : value);
  }
  function ajax(action, data, opts) {
    opts = opts || {};
    var cfg = window.vfKitAjax || {};
    var url = opts.url || cfg.url || window.ajaxurl;
    var body = data instanceof FormData ? data : new FormData();
    if (data && !(data instanceof FormData)) {
      Object.keys(data).forEach(function (k) {
        if (data[k] !== undefined && data[k] !== null) { addField(body, k, data[k]); }
      });
    }
    body.set('action', action);
    if (opts.nonce) { body.set(opts.nonceField || '_ajax_nonce', opts.nonce); }

    function fail(message, payload) {
      var err = new Error(message || opts.error || labels.error);
      err.data = payload;
      if (!opts.quiet) { toast(err.message, 'error'); }
      throw err;
    }

    // 2.0.0 · Modo «tal cual» (raw): no mira success. Devuelve { status, ok, body, text }: el código HTTP, si es 2xx,
    // el JSON leído (o null) y el texto. Solo falla si no hay respuesta (red). Sin mensaje rápido, salvo que se pida
    // con message: 'clave' (p. ej. 'mensaje'): se enseña body[clave] tal cual, en rojo si el HTTP falla o body.ok === false.
    if (opts.raw) {
      busy(opts.button, true);
      return fetch(url, { method: 'POST', credentials: 'same-origin', body: body })
        .then(function (r) { return r.text().then(function (text) { return { status: r.status, ok: r.ok, text: text }; }); }, function () { return null; })
        .then(function (res) {
          busy(opts.button, false);
          if (!res) { fail('', null); }
          var parsed = null;
          try { parsed = JSON.parse(res.text); } catch (e) { parsed = null; }
          res.body = parsed;
          var key = typeof opts.message === 'string' ? opts.message : '';
          if (key && !opts.quiet && parsed && typeof parsed[key] === 'string' && parsed[key] !== '') {
            toast(parsed[key], (!res.ok || parsed.ok === false || parsed.success === false) ? 'error' : 'success');
          }
          return res;
        });
    }

    busy(opts.button, true);
    return fetch(url, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) { return r.text(); }, function () { return ''; })
      .then(function (text) {
        var json = null;
        try { json = JSON.parse(text); } catch (e) { json = null; }
        busy(opts.button, false);
        if (!json || typeof json !== 'object' || typeof json.success === 'undefined') { fail('', null); }
        if (!json.success) { fail(messageOf(json.data), json.data); }
        var done = opts.success || messageOf(json.data);
        if (done && !opts.quiet) { toast(done, 'success'); }
        return json.data;
      });
  }
  // Lo mismo, lanzado desde el HTML (data-vf-ajax). Avisa a la pantalla con los eventos vf:ajax:done y vf:ajax:fail.
  function ajaxFrom(node, action, data, opts) {
    function tell(name, detail) { node.dispatchEvent(new CustomEvent(name, { bubbles: true, detail: detail })); }
    return ajax(action, data, opts).then(
      function (result) {
        // En modo raw, data es el JSON tal cual y raw lleva además status, ok y text.
        tell('vf:ajax:done', opts.raw ? { action: action, data: result.body, raw: result } : { action: action, data: result });
        return true;
      },
      function (err) { tell('vf:ajax:fail', { action: action, message: err.message, data: err.data }); return false; }
    );
  }

  /* ---------- Día y noche ---------- */
  // El modo elegido se guarda en el navegador. Sin elección: el que diga el plugin (light, dark o auto = el del sistema).
  // 2.6.0 · En front (la cuenta del cliente, una página pública) manda window.vfKitFront = { theme, switch, key }, que
  // pone VF_Front_Kit::enqueue() o la propia página: el modo es theme ('light' o 'dark'); solo con switch se recuerda
  // lo que elija el cliente, y en una clave distinta de la del admin (vfKitFrontTheme). Sin vfKitFront, todo como antes.
  var theme = (function () {
    var front = window.vfKitFront && typeof window.vfKitFront === 'object' ? window.vfKitFront : null;
    var KEY = front ? String(front.key || 'vfKitFrontTheme') : 'vfKitTheme';
    function stored() { try { return window.localStorage.getItem(KEY); } catch (e) { return null; } }
    function get() {
      var t;
      if (front) {
        t = front.switch ? stored() : null;
        if (t === 'light' || t === 'dark') { return t; }
        return front.theme === 'dark' ? 'dark' : 'light';
      }
      if (window.vfKitEmbedded) { return 'light'; } // piezas dentro de otra pantalla (un pedido): siempre de día
      t = stored();
      if (t === 'light' || t === 'dark') { return t; }
      var def = window.vfKitTheme || 'light';
      if (def === 'auto') { return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
      return def === 'dark' ? 'dark' : 'light';
    }
    function apply(t) {
      document.documentElement.setAttribute('data-vf-theme', t);
      document.querySelectorAll('.vf-app__theme').forEach(function (b) { b.setAttribute('aria-pressed', t === 'dark' ? 'true' : 'false'); });
    }
    function set(t) {
      t = t === 'dark' ? 'dark' : 'light';
      if (front && !front.switch) { t = get(); } // 2.6.0: en front, con el modo fijo, no se cambia ni se guarda
      else { try { window.localStorage.setItem(KEY, t); } catch (e) { /* sin memoria: vale solo para esta página */ } }
      apply(t);
      // 2.0.0: aviso para lo que pinta el plugin con colores leídos (gráficos): que los vuelva a pedir.
      document.dispatchEvent(new CustomEvent('vf:theme', { detail: { theme: t } }));
    }
    apply(get()); // cuanto antes, para que la pantalla no parpadee
    return { get: get, set: set, toggle: function () { set(get() === 'dark' ? 'light' : 'dark'); }, refresh: function () { apply(get()); } };
  })();

  /* ---------- 2.0.0 · Zona que carga y colores para gráficos ---------- */
  // Un botón se pone en espera como en vfKit.ajax; cualquier otro elemento recibe el velo con el indicador.
  function loading(node, on) {
    if (!node) { return; }
    if (node.matches && node.matches('button, .vf-button')) { busy(node, !!on); return; }
    node.classList.toggle('vf-loading', !!on);
    if (on) { node.setAttribute('aria-busy', 'true'); } else { node.removeAttribute('aria-busy'); }
  }
  // Los colores del kit ya resueltos (día o noche), para Chart.js u otro. Se vuelven a pedir con el aviso vf:theme.
  function chartColors(node) {
    node = node || document.querySelector('.vf-app') || document.querySelector('.vf-kit') || document.body;
    var cs = window.getComputedStyle(node);
    function v(name) { return cs.getPropertyValue('--vf-' + name).trim(); }
    var c = {
      text: v('text'), muted: v('text-muted'), grid: v('accent-soft'), bg: v('bg'), surface: v('surface'),
      primary: v('primary'), accent: v('accent'), accentSoft: v('accent-soft'),
      success: v('success'), warning: v('warning'), danger: v('danger'), font: v('font-body')
    };
    c.series = [c.accent, c.primary, c.success, c.warning, c.danger];
    return c;
  }

  window.vfKit = { modal: modal, confirm: confirmBox, toast: toast, copy: copy, escape: escapeHtml, ajax: ajax, theme: theme, labels: labels, loading: loading, chartColors: chartColors, mount: mount };
  // vfKit.media se añade más abajo, con la pieza de la imagen.

  /* ---------- Estructura: cabecera y menú ---------- */
  function initShell(app) {
    var header = app.querySelector('.vf-app__header');
    var btn = app.querySelector('.vf-app__menu-btn');
    if (!header) { return; }
    // El alto real de la cabecera va a una variable: el menú y las anclas se colocan solos.
    function measure() { app.style.setProperty('--vf-shell-header-h', header.offsetHeight + 'px'); }
    measure();
    if (window.ResizeObserver) { new ResizeObserver(measure).observe(header); }
    else { window.addEventListener('resize', measure); }

    // 2.1.0 (cr): con los botones en la cabecera, si no cabe todo en una línea, bajan las secciones a la segunda
    // (clase is-stacked); el logo, el día y noche y lo de header_extra siguen juntos a la derecha en la primera.
    // Se mide sin la clase: así vale para cualquier nombre, número de secciones o traducción.
    if (app.classList.contains('vf-app--header')) {
      var lastWidth = -1;
      var stack = function () {
        var first = header.firstElementChild;
        if (!first) { return; }
        header.classList.remove('is-stacked');
        var bottom = first.getBoundingClientRect().bottom;
        var wrapped = Array.prototype.some.call(header.children, function (c) {
          var r = c.getBoundingClientRect();
          return r.height > 0 && r.top >= bottom - 1;
        });
        // 2.3.0: las secciones se deslizan en su línea; solo bajan a la segunda si les queda muy poco sitio.
        var track = header.querySelector('.vf-app__pills .vf-scroll__track');
        if (!wrapped && track && window.matchMedia('(min-width: 783px)').matches) {
          wrapped = track.clientWidth < Math.min(track.scrollWidth, 260);
        }
        header.classList.toggle('is-stacked', wrapped);
      };
      stack();
      if (document.fonts && document.fonts.ready) { document.fonts.ready.then(stack); }
      if (window.ResizeObserver) {
        new ResizeObserver(function () {
          var w = app.clientWidth;
          if (w !== lastWidth) { lastWidth = w; stack(); }
        }).observe(app);
      } else { window.addEventListener('resize', stack); }
    }

    // 2.0.0 (K-2): en el móvil el menú se abre justo debajo del borde real de la cabecera. Por debajo de 600 px la
    // barra de WordPress no es fija y la cabecera baja con ella al principio de la página.
    function placeNav() { app.style.setProperty('--vf-shell-nav-top', Math.max(0, Math.round(header.getBoundingClientRect().bottom + 6)) + 'px'); }
    window.addEventListener('scroll', function () { if (app.classList.contains('is-nav-open')) { placeNav(); } }, { passive: true });
    window.addEventListener('resize', function () { if (app.classList.contains('is-nav-open')) { placeNav(); } });
    function setOpen(open) {
      if (open) { placeNav(); }
      app.classList.toggle('is-nav-open', open);
      if (btn) { btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }
    if (btn) { btn.addEventListener('click', function () { setOpen(!app.classList.contains('is-nav-open')); }); }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setOpen(false); } });
    document.addEventListener('click', function (e) { if (!e.target.closest('.vf-app__nav, .vf-app__menu-btn')) { setOpen(false); } });
  }

  /* ---------- 2.4.0: menú lateral plegable y segundo nivel ---------- */
  function initNavTree(app) {
    var toggle = app.querySelector('.vf-app__nav-toggle');
    var parents = app.querySelectorAll('.vf-app__nav-parent');
    var wide = window.matchMedia ? window.matchMedia('(min-width: 783px)') : { matches: true };
    // Plegado solo cuenta por encima de 782 px: por debajo manda el botón «Menu» de la cabecera, como siempre.
    function isCollapsed() { return app.classList.contains('is-nav-collapsed') && wide.matches; }
    // 2.4.2: el menú recuerda su estado entre páginas (opcional: data-vf-nav-remember en .vf-app).
    var remember = app.getAttribute('data-vf-nav-remember');
    var storeKey = remember ? 'vfKitNav:' + remember : '';
    var ready = false;
    // 2.4.3: nav_hover. peeking = el menú está plegado y abierto de paso (is-nav-peek). Para el resto, sigue «plegado».
    var navEl = app.querySelector('.vf-app__nav');
    var hoverOpt = app.classList.contains('vf-app--nav-hover') && app.classList.contains('vf-app--collapsible') && !!navEl;
    var peeking = false;
    var tIn = null;
    var tOut = null;
    function isFolded() { return peeking || app.classList.contains('is-nav-collapsed'); }
    function startPeek() {
      if (peeking || !wide.matches || !app.classList.contains('is-nav-collapsed')) { return; }
      peeking = true;
      app.classList.remove('is-nav-collapsed');
      app.classList.add('is-nav-peek');
    }
    function endPeek() {
      clearTimeout(tIn);
      if (!peeking) { return; }
      peeking = false;
      app.classList.remove('is-nav-peek');
      app.classList.add('is-nav-collapsed');
    }
    function groupName(group) {
      var b = group.querySelector('.vf-app__nav-parent');
      return b ? b.textContent.replace(/\s+/g, ' ').trim() : '';
    }
    function save() {
      if (!storeKey || !ready) { return; }
      var open = [];
      app.querySelectorAll('.vf-app__nav-group').forEach(function (g) { if (g.classList.contains('is-open')) { open.push(groupName(g)); } });
      try { localStorage.setItem(storeKey, JSON.stringify({ collapsed: isFolded(), open: open })); } catch (e) { /* sin almacenamiento: no se recuerda */ }
    }
    function setCollapsed(on) {
      if (peeking) { peeking = false; app.classList.remove('is-nav-peek'); } // el botón lo deja fijo
      app.classList.toggle('is-nav-collapsed', on);
      if (toggle) { toggle.setAttribute('aria-expanded', on ? 'false' : 'true'); }
      save();
    }
    function setGroup(group, open) {
      var btn = group.querySelector('.vf-app__nav-parent');
      var sub = group.querySelector('.vf-app__nav-sub');
      if (!btn || !sub) { return; }
      sub.hidden = !open;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      group.classList.toggle('is-open', open);
      save();
    }
    // Lo recordado se repone antes de abrir la entrada de la página activa (esa se abre siempre).
    var saved = null;
    if (storeKey) { try { saved = JSON.parse(localStorage.getItem(storeKey)); } catch (e) { saved = null; } }
    if (saved && typeof saved === 'object') {
      if (typeof saved.collapsed === 'boolean' && app.classList.contains('vf-app--collapsible')) { setCollapsed(saved.collapsed); }
      var names = Array.isArray(saved.open) ? saved.open : [];
      app.querySelectorAll('.vf-app__nav-group').forEach(function (g) { setGroup(g, names.indexOf(groupName(g)) !== -1); });
    }
    if (toggle) {
      toggle.setAttribute('aria-expanded', app.classList.contains('is-nav-collapsed') ? 'false' : 'true');
      toggle.addEventListener('click', function () { setCollapsed(!isFolded()); });
    }
    parents.forEach(function (btn) {
      var group = btn.closest('.vf-app__nav-group');
      if (!group) { return; }
      // Se abre sola si contiene la página activa (también en el HTML sin PHP).
      var hasActive = !!group.querySelector('.vf-app__nav-subitem.is-active, .vf-app__nav-subitem[aria-current="page"]');
      group.classList.toggle('has-active', hasActive);
      if (hasActive) { setGroup(group, true); }
      btn.addEventListener('click', function () {
        if (isCollapsed()) { setCollapsed(false); setGroup(group, true); return; }
        setGroup(group, btn.getAttribute('aria-expanded') !== 'true');
      });
    });
    if (hoverOpt) {
      var canHover = window.matchMedia ? window.matchMedia('(hover: hover)') : { matches: false };
      var keyboardIn = function () { var a = document.activeElement; return !!a && navEl.contains(a) && a.matches && a.matches(':focus-visible'); };
      navEl.addEventListener('mouseenter', function () {
        if (!canHover.matches) { return; }
        clearTimeout(tOut); clearTimeout(tIn);
        tIn = setTimeout(startPeek, 200);
      });
      navEl.addEventListener('mouseleave', function () {
        clearTimeout(tIn); clearTimeout(tOut);
        tOut = setTimeout(function () { if (!keyboardIn()) { endPeek(); } }, 120);
      });
      navEl.addEventListener('focusin', function (e) {
        if (e.target.matches && e.target.matches(':focus-visible')) { clearTimeout(tOut); startPeek(); }
      });
      navEl.addEventListener('focusout', function (e) {
        if (e.relatedTarget && navEl.contains(e.relatedTarget)) { return; }
        if (!navEl.matches(':hover')) { endPeek(); }
      });
      navEl.addEventListener('keydown', function (e) { if (e.key === 'Escape') { endPeek(); } });
      if (wide.addEventListener) { wide.addEventListener('change', function () { if (!wide.matches) { endPeek(); } }); }
    }
    ready = true;
    save();
  }

  /* ---------- Comportamientos por atributos ---------- */
  function closeHelps(except) {
    document.querySelectorAll('.vf-help__pop:not([hidden])').forEach(function (p) {
      if (p === except) { return; }
      p.hidden = true;
      var b = p.parentNode.querySelector('.vf-help__btn');
      if (b) { b.setAttribute('aria-expanded', 'false'); }
    });
  }

  document.addEventListener('click', function (e) {
    var t;

    // Día y noche
    t = e.target.closest('.vf-app__theme');
    if (t) { theme.toggle(); return; }

    // Ayuda «?»
    t = e.target.closest('.vf-help__btn');
    if (t) {
      e.preventDefault();
      var pop = t.parentNode.querySelector('.vf-help__pop');
      if (!pop) { return; }
      var show = pop.hidden;
      closeHelps(pop);
      pop.hidden = !show;
      t.setAttribute('aria-expanded', show ? 'true' : 'false');
      if (show) {
        pop.classList.remove('vf-help__pop--right');
        if (pop.getBoundingClientRect().right > window.innerWidth - 8) { pop.classList.add('vf-help__pop--right'); }
      }
      return;
    }
    if (!e.target.closest('.vf-help__pop')) { closeHelps(null); }

    // Bloque plegable
    t = e.target.closest('.vf-fold__head');
    if (t) {
      var body = t.parentNode.querySelector('.vf-fold__body');
      var open = t.getAttribute('aria-expanded') !== 'true';
      t.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (body) { body.hidden = !open; }
      return;
    }

    // Contraseña: ver / ocultar
    t = e.target.closest('.vf-pass__eye');
    if (t) {
      var input = t.parentNode.querySelector('input');
      if (input) {
        var visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        t.setAttribute('aria-label', visible ? labels.show : labels.hide);
        t.setAttribute('aria-pressed', visible ? 'false' : 'true');
      }
      return;
    }

    // Pestañas que cambian de panel sin recargar: <div class="vf-tabs" data-vf-tabs> + botones data-vf-tab="id"
    t = e.target.closest('[data-vf-tabs] [data-vf-tab]');
    if (t) {
      var group = t.closest('[data-vf-tabs]');
      group.querySelectorAll('[data-vf-tab]').forEach(function (b) {
        var on = b === t;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
        var panel = document.getElementById(b.getAttribute('data-vf-tab'));
        if (panel) { panel.hidden = !on; }
      });
      scrollIntoTrack(t); // 2.3.0: la elegida, a la vista en su línea
      // 2.0.1: con pestañas fijas (.vf-tabs--sticky), la pantalla va a la parte elegida, bajo la cabecera y las pestañas.
      if (group.classList.contains('vf-tabs--sticky')) { // 2.3.0: el grupo sigue siendo la caja .vf-tabs
        var shown = document.getElementById(t.getAttribute('data-vf-tab'));
        if (shown) {
          group.parentNode.style.setProperty('--vf-tabs-h', group.offsetHeight + 'px');
          var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
          shown.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
        }
      }
      return;
    }

    // Enseñar y esconder un detalle: <button data-vf-toggle="id">; sin id, la fila de detalle que sigue a la suya en la tabla
    t = e.target.closest('[data-vf-toggle]');
    if (t) {
      var targetId = t.getAttribute('data-vf-toggle');
      var target = targetId ? document.getElementById(targetId) : null;
      if (!target) {
        var row = t.closest('tr');
        var next = row ? row.nextElementSibling : null;
        target = next && next.classList.contains('vf-table__detail') ? next : null;
      }
      if (target) {
        e.preventDefault();
        target.hidden = !target.hidden;
        t.setAttribute('aria-expanded', target.hidden ? 'false' : 'true');
      }
      return;
    }

    // Copiar: <button data-vf-copy="texto">
    t = e.target.closest('[data-vf-copy]');
    if (t) { e.preventDefault(); copy(t.getAttribute('data-vf-copy')); return; }

    // Confirmar antes de seguir un enlace o enviar un formulario: data-vf-confirm="¿Seguro?"
    t = e.target.closest('[data-vf-confirm]');
    // Un interruptor o una casilla solo pregunta al encenderse (al hacer clic ya tiene el estado nuevo).
    if (t && t.type === 'checkbox' && !t.checked) { t = null; }
    if (t && !t.vfConfirmed) {
      e.preventDefault();
      // 2.0.0 (K-4): data-vf-confirm-ok nombra el botón de aceptar; data-vf-confirm-danger lo pone en rojo.
      confirmBox({ title: t.getAttribute('data-vf-confirm-title') || '', text: t.getAttribute('data-vf-confirm'), ok: t.getAttribute('data-vf-confirm-ok') || undefined, danger: t.classList.contains('vf-button--danger') || t.hasAttribute('data-vf-confirm-danger') }).then(function (yes) {
        if (!yes) { return; }
        // 2.0.0: un botón dentro de vfKit.modal ya no está en la página (la pregunta cerró la ventana).
        // Si es un envío normal (data-vf-post), se hace igual.
        if (!t.isConnected && t.hasAttribute('data-vf-post')) { postFrom(t); return; }
        t.vfConfirmed = true;
        t.click();
        t.vfConfirmed = false;
      });
      return;
    }

    // Acción sin recargar: <button data-vf-ajax="mi_accion" data-vf-nonce="…" data-vf-data='{"id":5}'>
    t = e.target.closest('button[data-vf-ajax], a[data-vf-ajax]');
    if (t) {
      e.preventDefault();
      var extra = {};
      try { extra = JSON.parse(t.getAttribute('data-vf-data') || '{}'); } catch (err) { extra = {}; }
      ajaxFrom(t, t.getAttribute('data-vf-ajax'), extra, { nonce: t.getAttribute('data-vf-nonce'), button: t, quiet: t.hasAttribute('data-vf-quiet'), raw: t.hasAttribute('data-vf-raw') });
      return;
    }

    // 2.0.0 · Envío normal desde un botón suelto (celda de tabla, dentro de otro formulario…):
    // <button data-vf-post="https://…/admin-post.php" data-vf-fields='{"action":"x","_wpnonce":"…"}'>
    t = e.target.closest('[data-vf-post]');
    if (t) {
      e.preventDefault();
      if (t.disabled) { return; }
      postFrom(t);
    }
  });
  function postFrom(t) {
    var form = document.createElement('form');
    form.method = 'post';
    form.action = t.getAttribute('data-vf-post');
    form.hidden = true;
    var fields = {};
    try { fields = JSON.parse(t.getAttribute('data-vf-fields') || '{}'); } catch (err) { fields = {}; }
    Object.keys(fields).forEach(function (k) {
      var input = document.createElement('input');
      input.type = 'hidden';
      input.name = k;
      input.value = fields[k];
      form.appendChild(input);
    });
    document.body.appendChild(form);
    busy(t, true);
    form.submit();
  }

  // 2.0.0 · Selección en lote: casilla de cada fila (data-vf-select) y casilla «todas» (data-vf-select-all).
  // La «todas» de la cabecera manda en su tabla; la de la barra de acciones en lote, en su formulario.
  // 2.1.0 (C9): la casilla «todas» de bulk_actions( form ) va con su formulario aunque esté fuera de él.
  function selectScope(node) { return node.closest('table') || node.form || node.closest('form') || node.closest('.vf-panel') || document; }
  function syncSelectAll() {
    document.querySelectorAll('[data-vf-select-all]').forEach(function (all) {
      var boxes = selectScope(all).querySelectorAll('[data-vf-select]');
      var on = 0;
      boxes.forEach(function (b) { if (b.checked) { on++; } });
      all.checked = boxes.length > 0 && on === boxes.length;
      all.indeterminate = on > 0 && on < boxes.length;
    });
  }
  // 2.1.0 (C9): un formulario con data-vf-autosubmit se envía solo al cambiar un desplegable o una casilla.
  document.addEventListener('change', function (e) {
    var t = e.target;
    var form = t && t.form;
    if (!form || !form.hasAttribute('data-vf-autosubmit') || !t.matches('select, input[type="checkbox"], input[type="radio"]')) { return; }
    if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
  });

  document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t.matches) { return; }
    if (t.matches('[data-vf-select-all]')) {
      selectScope(t).querySelectorAll('[data-vf-select]').forEach(function (b) { b.checked = t.checked; });
      syncSelectAll();
    } else if (t.matches('[data-vf-select]')) {
      syncSelectAll();
    }
  });

  // Formulario que se guarda sin recargar: <form data-vf-ajax="mi_accion"> con su campo de seguridad dentro.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-vf-ajax]')) { return; }
    e.preventDefault();
    var bar = form.querySelector('.vf-savebar');
    var button = e.submitter || form.querySelector('[type="submit"]');
    var data = new FormData(form);
    if (bar) { bar.hidden = true; }
    ajaxFrom(form, form.getAttribute('data-vf-ajax'), data, { button: button, success: form.getAttribute('data-vf-success') || '', quiet: form.hasAttribute('data-vf-quiet'), raw: form.hasAttribute('data-vf-raw') }).then(function (ok) {
      if (!ok && bar) { bar.hidden = false; }
    });
  });

  // Deslizador: enseña su valor. <input type="range" data-vf-unit="px"> + <output class="vf-slider__value">
  document.addEventListener('input', function (e) {
    var t = e.target;
    if (t.matches && t.matches('.vf-slider input[type="range"]')) {
      var out = t.parentNode.querySelector('.vf-slider__value');
      if (out) { out.textContent = t.value + (t.getAttribute('data-vf-unit') || ''); }
    }
  });

  // Color: enseña su código. <span class="vf-color"><input type="color"> + <output class="vf-color__value">
  document.addEventListener('input', function (e) {
    var t = e.target;
    if (t.matches && t.matches('.vf-color input[type="color"]')) {
      var out = t.parentNode.querySelector('.vf-color__value');
      if (out) { out.textContent = t.value; }
    }
  });

  /* ---------- Imagen de la biblioteca de medios ---------- */
  // <div data-vf-media> con la vista previa, el campo oculto del id y los botones [data-vf-media-select] y
  // [data-vf-media-clear]. Necesita wp.media (wp_enqueue_media() en la pantalla).
  var media = {
    // Pone una imagen (id y dirección) o la quita (sin dirección), y avisa al formulario de que ha cambiado.
    set: function (box, id, url) {
      var input = box.querySelector('input[type="hidden"]');
      var preview = box.querySelector('.vf-media__preview');
      if (input) { input.value = id ? String(id) : ''; }
      if (preview) {
        preview.textContent = '';
        if (url) { var img = document.createElement('img'); img.src = url; img.alt = ''; preview.appendChild(img); }
        preview.hidden = !url;
      }
      if (input) { input.dispatchEvent(new Event('change', { bubbles: true })); }
    }
  };
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-vf-media-select], [data-vf-media-clear]') : null;
    var box = t ? t.closest('[data-vf-media]') : null;
    if (!box) { return; }
    e.preventDefault();
    if (t.hasAttribute('data-vf-media-clear')) { media.set(box, '', ''); return; }
    if (!window.wp || !window.wp.media) { return; }
    var options = { multiple: false, library: { type: 'image' } };
    if (box.getAttribute('data-vf-media-title')) { options.title = box.getAttribute('data-vf-media-title'); }
    if (box.getAttribute('data-vf-media-use')) { options.button = { text: box.getAttribute('data-vf-media-use') }; }
    var frame = window.wp.media(options);
    frame.on('select', function () {
      var chosen = frame.state().get('selection').first().toJSON();
      media.set(box, chosen.id, chosen.url);
    });
    frame.open();
  });
  window.vfKit.media = media;

  // Texto con formato (rich_text): la caja que se escribe y el texto escondido que se guarda, con el formato de
  // siempre: strong, em, ul/li y a, y saltos de línea. Lo pegado se limpia y solo se queda ese formato.
  var rich = (function () {
    var INLINE = { STRONG: 'strong', B: 'strong', EM: 'em', I: 'em' };
    var SKIP = { SCRIPT: 1, STYLE: 1, TEMPLATE: 1, HEAD: 1, TITLE: 1, META: 1, LINK: 1, XML: 1 };
    var CMD = { bold: 'bold', italic: 'italic', list: 'insertUnorderedList' };
    function text(t) { return String(t).replace(/ /g, ' ').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function safeUrl(url) { url = String(url || '').trim(); return /^(https?:|mailto:|tel:|\/|#)/i.test(url) ? url : ''; }
    function attrUrl(url) { return url.replace(/&/g, '&amp;').replace(/"/g, '&quot;'); }

    // De lo que hay en la caja (o de lo pegado) al texto que se guarda.
    function serialize(root) {
      var out = '';
      function nl() { if (out !== '' && !/(\n|<\/ul>)$/.test(out)) { out += '\n'; } }
      function inner(n) { var start = out.length; walkChildren(n); var s = out.slice(start); out = out.slice(0, start); return s; }
      function walkChildren(n) { Array.prototype.forEach.call(n.childNodes, walk); }
      function walk(n) {
        if (n.nodeType === 3) { out += text(n.nodeValue); return; }
        if (n.nodeType !== 1 || SKIP[n.nodeName]) { return; }
        var tag = n.nodeName, s;
        if (tag === 'BR') { out += '\n'; return; }
        if (INLINE[tag]) {
          s = inner(n);
          out += s.replace(/\s/g, '') === '' ? s : '<' + INLINE[tag] + '>' + s + '</' + INLINE[tag] + '>';
          return;
        }
        if (tag === 'A') {
          var href = safeUrl(n.getAttribute('href'));
          s = inner(n);
          out += href && s !== '' ? '<a href="' + attrUrl(href) + '">' + s + '</a>' : s;
          return;
        }
        if (tag === 'UL' || tag === 'OL') {
          var items = [];
          Array.prototype.forEach.call(n.childNodes, function (c) {
            var item = c.nodeName === 'LI' ? inner(c) : (c.nodeType === 3 ? text(c.nodeValue) : '');
            item = item.replace(/^\n+|\n+$/g, '');
            if (item.replace(/\s/g, '') !== '') { items.push('<li>' + item + '</li>'); }
          });
          if (items.length) { nl(); out += '<ul>' + items.join('') + '</ul>'; }
          return;
        }
        if (tag === 'LI' || /^(DIV|P|H[1-6]|BLOCKQUOTE|PRE|TR|TABLE|SECTION|ARTICLE|HEADER|FOOTER)$/.test(tag)) {
          nl(); walkChildren(n); nl();
          return;
        }
        walkChildren(n);
      }
      walkChildren(root);
      return out.replace(/\n+$/, '');
    }

    // Del texto guardado a lo que enseña la caja: solo pasa ese formato.
    function toHtml(stored) {
      var tpl = document.createElement('template');
      tpl.innerHTML = String(stored || '').replace(/\r\n?/g, '\n').replace(/\n/g, '<br>');
      function clean(n) {
        if (n.nodeType === 3) { return document.createTextNode(n.nodeValue); }
        if (n.nodeType !== 1 || SKIP[n.nodeName]) { return null; }
        var tag = n.nodeName, node;
        if (tag === 'BR') { return document.createElement('br'); }
        if (INLINE[tag]) { node = document.createElement(INLINE[tag]); }
        else if (tag === 'A' && safeUrl(n.getAttribute('href'))) { node = document.createElement('a'); node.setAttribute('href', safeUrl(n.getAttribute('href'))); }
        else if (tag === 'UL' || tag === 'OL') {
          node = document.createElement('ul');
          Array.prototype.forEach.call(n.childNodes, function (c) { if (c.nodeName === 'LI') { node.appendChild(clean(c)); } });
          return node;
        }
        else if (tag === 'LI') { node = document.createElement('li'); }
        else { node = document.createDocumentFragment(); }
        Array.prototype.forEach.call(n.childNodes, function (c) { var k = clean(c); if (k) { node.appendChild(k); } });
        if (tag === 'LI' && node.lastChild && node.lastChild.nodeName === 'BR') { node.removeChild(node.lastChild); }
        return node;
      }
      var frag = document.createDocumentFragment();
      Array.prototype.forEach.call(tpl.content.childNodes, function (c) { var k = clean(c); if (k) { frag.appendChild(k); } });
      return frag;
    }
    function htmlString(stored) { var d = document.createElement('div'); d.appendChild(toHtml(stored)); return d.innerHTML; }

    function parts(wrap) { return { box: wrap.querySelector('[data-vf-rich-box]'), source: wrap.querySelector('[data-vf-rich-source]') }; }
    function render(wrap) {
      var p = parts(wrap);
      if (!p.box || !p.source) { return; }
      p.box.innerHTML = '';
      p.box.appendChild(toHtml(p.source.value));
    }
    function setup(wrap) {
      var p = parts(wrap);
      if (!p.box || wrap.hasAttribute('data-vf-rich-ready')) { return; }
      wrap.setAttribute('data-vf-rich-ready', '');
      p.box.setAttribute('contenteditable', 'true');
      p.box.setAttribute('aria-multiline', 'true');
      render(wrap);
    }
    function sync(wrap) {
      var p = parts(wrap);
      p.source.value = serialize(p.box);
      if (p.box.textContent === '' && !p.box.querySelector('li')) { p.box.innerHTML = ''; } // vacía: se ve el texto de ayuda
      p.source.dispatchEvent(new Event('input', { bubbles: true }));
    }
    function state(wrap) {
      wrap.querySelectorAll('[data-vf-rich-cmd][aria-pressed]').forEach(function (b) {
        var on = false;
        try { on = document.queryCommandState(CMD[b.getAttribute('data-vf-rich-cmd')]); } catch (e) { on = false; }
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
    }
    // El cursor dentro de la caja: si no lo está, al final.
    function caret(box) {
      var sel = window.getSelection();
      if (sel.rangeCount && box.contains(sel.getRangeAt(0).commonAncestorContainer)) { return sel.getRangeAt(0).cloneRange(); }
      box.focus();
      var r = document.createRange();
      r.selectNodeContents(box);
      r.collapse(false);
      sel.removeAllRanges();
      sel.addRange(r);
      return r.cloneRange();
    }
    function restore(box, range) {
      box.focus();
      var sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(range);
    }
    function link(wrap) {
      var box = parts(wrap).box;
      var range = caret(box);
      var chosen = range.toString();
      var title = wrap.getAttribute('data-vf-rich-link-title') || 'Link';
      var input = el('input', 'vf-input vf-w-full');
      input.type = 'url';
      input.value = 'https://';
      input.setAttribute('aria-label', title);
      modal.open({
        title: title,
        content: input,
        buttons: [
          { label: labels.cancel },
          { label: labels.ok, primary: true, onClick: function () {
            var url = safeUrl(input.value);
            if (!url || url === 'https://') { input.focus(); return false; }
            // Al cerrarse la ventana el foco vuelve; el enlace se escribe después.
            setTimeout(function () {
              restore(box, range);
              if (chosen !== '') { document.execCommand('createLink', false, url); }
              else { document.execCommand('insertHTML', false, '<a href="' + attrUrl(url) + '">' + text(url) + '</a>'); }
              sync(wrap);
            }, 0);
          } }
        ]
      });
      setTimeout(function () { input.focus(); input.select(); }, 0);
    }

    document.addEventListener('mousedown', function (e) {
      if (e.target.closest && e.target.closest('[data-vf-rich-cmd]')) { e.preventDefault(); } // la selección no se pierde
    });
    document.addEventListener('click', function (e) {
      var btn = e.target.closest && e.target.closest('[data-vf-rich-cmd]');
      var wrap = btn && btn.closest('[data-vf-rich]');
      if (!wrap) { return; }
      e.preventDefault();
      setup(wrap);
      var cmd = btn.getAttribute('data-vf-rich-cmd');
      if (cmd === 'link') { link(wrap); return; }
      caret(parts(wrap).box);
      document.execCommand(CMD[cmd], false, null);
      sync(wrap);
      state(wrap);
    });
    document.addEventListener('input', function (e) {
      var wrap = e.target.closest && e.target.matches('[data-vf-rich-box]') ? e.target.closest('[data-vf-rich]') : null;
      if (wrap) { sync(wrap); }
    });
    document.addEventListener('paste', function (e) {
      var box = e.target.closest && e.target.closest('[data-vf-rich-box]');
      if (!box || !e.clipboardData) { return; }
      e.preventDefault();
      var html = e.clipboardData.getData('text/html');
      var stored;
      if (html) {
        var tpl = document.createElement('template');
        tpl.innerHTML = html;
        stored = serialize(tpl.content);
      } else {
        stored = text(e.clipboardData.getData('text/plain'));
      }
      document.execCommand('insertHTML', false, htmlString(stored));
      sync(box.closest('[data-vf-rich]'));
    });
    // Otro script cambia el texto escondido: lanza «change» (o llama a vfKit.rich.set) y la caja se vuelve a pintar.
    document.addEventListener('change', function (e) {
      var wrap = e.target.matches && e.target.matches('[data-vf-rich-source]') ? e.target.closest('[data-vf-rich]') : null;
      if (wrap) { render(wrap); }
    });
    document.addEventListener('selectionchange', function () {
      var sel = window.getSelection();
      var node = sel.rangeCount ? sel.getRangeAt(0).commonAncestorContainer : null;
      var box = node && (node.nodeType === 1 ? node : node.parentElement);
      var wrap = box && box.closest('[data-vf-rich]');
      if (wrap) { state(wrap); }
    });

    return {
      setup: setup,
      serialize: serialize,
      set: function (source, value) { source.value = value; render(source.closest('[data-vf-rich]')); source.dispatchEvent(new Event('input', { bubbles: true })); }
    };
  })();
  window.vfKit.rich = rich;

  // Barra de guardar: aparece cuando el formulario cambia. <form data-vf-savebar> … <div class="vf-savebar" hidden>
  function initSavebar(form) {
    var bar = form.querySelector('.vf-savebar');
    if (!bar) { return; }
    function dirty() { bar.hidden = false; }
    form.addEventListener('input', dirty);
    form.addEventListener('change', dirty);
    form.addEventListener('submit', function () { bar.hidden = true; });
  }

  // Piezas que dependen de otro campo: data-vf-show-if="id" (interruptor marcado o campo con valor) o "id=valor|otro"
  // (desplegable); data-vf-hide-if, al revés. Si el campo no está en la pantalla, la pieza se queda como vino.
  function conditionMet(expr) {
    var parts = String(expr).split('=');
    var field = document.getElementById(parts[0]);
    if (!field) { return null; }
    if (parts.length > 1) { return parts.slice(1).join('=').split('|').indexOf(String(field.value)) !== -1; }
    return (field.type === 'checkbox' || field.type === 'radio') ? field.checked : field.value !== '';
  }
  function applyConditions() {
    document.querySelectorAll('[data-vf-show-if], [data-vf-hide-if]').forEach(function (node) {
      var visible = true, known = false, r;
      if (node.hasAttribute('data-vf-show-if')) { r = conditionMet(node.getAttribute('data-vf-show-if')); if (r !== null) { known = true; visible = visible && r; } }
      if (node.hasAttribute('data-vf-hide-if')) { r = conditionMet(node.getAttribute('data-vf-hide-if')); if (r !== null) { known = true; visible = visible && !r; } }
      if (known) { node.hidden = !visible; }
    });
  }
  document.addEventListener('change', applyConditions);

  // Un bloque plegable con id llega abierto si la dirección termina en «#id» (por ejemplo, al volver de guardarlo).
  function openFoldFromHash() {
    var id = (window.location.hash || '').slice(1);
    var fold = id ? document.getElementById(id) : null;
    if (!fold || !fold.classList.contains('vf-fold')) { return; }
    var head = fold.querySelector('.vf-fold__head');
    var body = fold.querySelector('.vf-fold__body');
    if (head) { head.setAttribute('aria-expanded', 'true'); }
    if (body) { body.hidden = false; }
    fold.scrollIntoView({ block: 'start' });
  }

  // 2.0.0: un trozo de pantalla pintado después de cargar (por AJAX) prepara lo que el kit prepara al
  // cargar: las barras de guardar de sus formularios. El resto de comportamientos ya escucha en document.
  function mount(root) {
    if (!root || !root.querySelectorAll) { return; }
    root.querySelectorAll('form[data-vf-savebar]').forEach(initSavebar);
    root.querySelectorAll('[data-vf-rich]').forEach(rich.setup);
    root.querySelectorAll('.vf-table').forEach(fitTable); // 2.1.0 (cr)
    root.querySelectorAll('.vf-stats').forEach(fitStats); // 2.1.0 (M5)
    root.querySelectorAll('form[data-vf-autosubmit]').forEach(function (f) { f.classList.add('is-autosubmit'); }); // 2.1.0 (C9)
    root.querySelectorAll('.vf-tabs, .vf-app__pills, .vf-scroll').forEach(initScroll); // 2.3.0
  }

  // 2.1.0 (cr): una tabla que no cabe a lo ancho pasa a fichas (clase is-cards), como por debajo de 782 px.
  // Se mide sin la clase cada vez que cambia el ancho de su caja: vale para cualquier número de columnas.
  function fitTable(table) {
    if (!table || table.getAttribute('data-vf-fit') === '1') { return; }
    table.setAttribute('data-vf-fit', '1');
    var box = table.parentElement;
    var lastWidth = -1;
    function fit() {
      table.classList.remove('is-cards');
      if (!box || box.clientWidth === 0) { return; }
      table.classList.toggle('is-cards', table.offsetWidth > box.clientWidth + 1);
    }
    fit();
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); }
    if (window.ResizeObserver && box) {
      new ResizeObserver(function () {
        if (box.clientWidth !== lastWidth) { lastWidth = box.clientWidth; fit(); }
      }).observe(box);
    } else { window.addEventListener('resize', fit); }
  }

  // 2.1.0 (M5): las cifras se reparten en filas iguales. Caben C por fila (ancho mínimo --vf-stat-min); con N cifras
  // salen F = N / C filas (redondeado arriba) y N / F por fila (redondeado arriba): 6 cifras van 6 o 3 + 3, nunca 5 + 1.
  function fitStats(box) {
    if (!box || box.getAttribute('data-vf-fit') === '1') { return; }
    box.setAttribute('data-vf-fit', '1');
    var lastWidth = -1;
    function fit() {
      var items = Array.prototype.filter.call(box.children, function (c) { return !c.hidden; }).length;
      var width = box.clientWidth;
      if (!items || width === 0) { return; }
      var cs = getComputedStyle(box);
      var gap = parseFloat(cs.columnGap) || 0;
      var min = parseFloat(cs.getPropertyValue('--vf-stat-min')) || 180;
      var fits = Math.max(1, Math.floor((width + gap) / (min + gap)));
      var rows = Math.ceil(items / fits);
      box.style.setProperty('--vf-stats-cols', String(Math.ceil(items / rows)));
      box.classList.add('is-fit');
    }
    fit();
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); }
    if (window.ResizeObserver) {
      new ResizeObserver(function () {
        if (box.clientWidth !== lastWidth) { lastWidth = box.clientWidth; fit(); }
      }).observe(box);
    } else { window.addEventListener('resize', fit); }
  }

  /* ---------- 2.3.0 (A161): una línea que se desliza ---------- */
  var CHEVRON = {
    previous: '<path d="m15 18-6-6 6-6"/>',
    next: '<path d="m9 18 6-6-6-6"/>'
  };
  function calm() { return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches); }
  // La pieza abierta (o la que se elige), a la vista dentro de su línea, sin mover la página.
  function scrollIntoTrack(item) {
    var track = item && item.closest ? item.closest('.vf-scroll__track') : null;
    if (!track || track.scrollWidth <= track.clientWidth) { return; }
    var left = item.offsetLeft, right = left + item.offsetWidth;
    var arrow = (track.parentNode.querySelector('.vf-scroll__arrow') || { offsetWidth: 0 }).offsetWidth;
    if (left < track.scrollLeft + arrow || right > track.scrollLeft + track.clientWidth - arrow) {
      track.scrollTo({ left: Math.max(0, left - (track.clientWidth - item.offsetWidth) / 2), behavior: calm() ? 'auto' : 'smooth' });
    }
  }
  // El marcado de antes (pestañas sin .vf-tabs__list, botones de la cabecera sin .vf-scroll__track) pasa al nuevo.
  function upgradeScroll(box) {
    if (box.querySelector(':scope > .vf-scroll__track')) { box.classList.add('vf-scroll'); return; }
    var track = document.createElement('div');
    track.className = (box.classList.contains('vf-tabs') ? 'vf-tabs__list ' : '') + 'vf-scroll__track';
    if (box.getAttribute('role') === 'tablist') { track.setAttribute('role', 'tablist'); box.removeAttribute('role'); }
    while (box.firstChild) { track.appendChild(box.firstChild); }
    box.appendChild(track);
    box.classList.add('vf-scroll');
  }
  function initScroll(box) {
    if (!box || box.getAttribute('data-vf-scroll') === '1') { return; }
    box.setAttribute('data-vf-scroll', '1');
    upgradeScroll(box);
    var track = box.querySelector(':scope > .vf-scroll__track');
    var arrows = {};
    ['previous', 'next'].forEach(function (dir) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'vf-scroll__arrow vf-scroll__arrow--' + (dir === 'previous' ? 'prev' : 'next');
      b.setAttribute('aria-label', labels[dir]);
      b.title = labels[dir];
      b.hidden = true;
      b.innerHTML = '<svg class="vf-glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + CHEVRON[dir] + '</svg>';
      b.addEventListener('click', function () {
        track.scrollBy({ left: (dir === 'previous' ? -1 : 1) * Math.max(80, track.clientWidth * 0.7), behavior: calm() ? 'auto' : 'smooth' });
      });
      box.appendChild(b);
      arrows[dir] = b;
    });
    function edges() {
      var max = track.scrollWidth - track.clientWidth;
      var start = max > 2 && track.scrollLeft > 2;
      var end = max > 2 && track.scrollLeft < max - 2;
      box.classList.toggle('is-more-start', start);
      box.classList.toggle('is-more-end', end);
      arrows.previous.hidden = !start;
      arrows.next.hidden = !end;
    }
    track.addEventListener('scroll', edges, { passive: true });
    // La rueda del ratón (arriba y abajo) desliza la línea mientras quede por ver; después, baja la página.
    track.addEventListener('wheel', function (e) {
      if (Math.abs(e.deltaY) <= Math.abs(e.deltaX)) { return; }
      var max = track.scrollWidth - track.clientWidth;
      if (max <= 2) { return; }
      if ((e.deltaY < 0 && track.scrollLeft <= 0) || (e.deltaY > 0 && track.scrollLeft >= max - 1)) { return; }
      e.preventDefault();
      track.scrollLeft += e.deltaY;
    }, { passive: false });
    function fit() {
      edges();
      scrollIntoTrack(track.querySelector('.is-active, [aria-current="page"]'));
    }
    fit();
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); }
    if (window.ResizeObserver) { new ResizeObserver(edges).observe(track); } else { window.addEventListener('resize', edges); }
  }

  /* ---------- 2.3.0 (A165): menú desplegable de páginas ---------- */
  function pagesOpen(box, open) {
    var btn = box.querySelector('.vf-pages__btn');
    var menu = box.querySelector('.vf-pages__menu');
    if (!btn || !menu) { return; }
    menu.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { var cur = menu.querySelector('.is-active') || menu.querySelector('a, button'); if (cur) { cur.focus(); } }
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.vf-pages__btn');
    document.querySelectorAll('.vf-pages').forEach(function (box) {
      if (btn && box.contains(btn)) { pagesOpen(box, box.querySelector('.vf-pages__menu').hidden); return; }
      if (!box.querySelector('.vf-pages__menu').hidden && (!box.contains(e.target) || e.target.closest('.vf-pages__item'))) { pagesOpen(box, false); }
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    document.querySelectorAll('.vf-pages').forEach(function (box) {
      var menu = box.querySelector('.vf-pages__menu');
      if (menu && !menu.hidden) { pagesOpen(box, false); box.querySelector('.vf-pages__btn').focus(); }
    });
  });

  function init() {
    theme.refresh();
    applyConditions();
    openFoldFromHash();
    document.querySelectorAll('.vf-kit .vf-tabs, .vf-kit .vf-app__pills, .vf-kit .vf-scroll').forEach(initScroll); // 2.3.0: antes que la cabecera, que mide las secciones
    document.querySelectorAll('.vf-app').forEach(initShell);
    document.querySelectorAll('.vf-app').forEach(initNavTree); // 2.4.0
    document.querySelectorAll('form[data-vf-savebar]').forEach(initSavebar);
    document.querySelectorAll('[data-vf-rich]').forEach(rich.setup);
    document.querySelectorAll('.vf-kit .vf-table').forEach(fitTable);
    document.querySelectorAll('.vf-kit .vf-stats').forEach(fitStats);
    document.querySelectorAll('form[data-vf-autosubmit]').forEach(function (f) { f.classList.add('is-autosubmit'); }); // 2.1.0 (C9)
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
