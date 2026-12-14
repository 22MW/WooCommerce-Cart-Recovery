/*
 * 22MW Admin Kit 2.1.0 — comportamiento. Sin jQuery ni otras dependencias.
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
 * El resto funciona solo, por atributos en el HTML (ver «Comportamientos» en la guía).
 */
(function () {
  'use strict';

  var labels = { close: 'Close', ok: 'OK', cancel: 'Cancel', copied: 'Copied.', show: 'Show', hide: 'Hide', error: 'Something went wrong. Please try again.', loading: 'Loading…' };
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
  var theme = (function () {
    var KEY = 'vfKitTheme';
    function stored() { try { return window.localStorage.getItem(KEY); } catch (e) { return null; } }
    function get() {
      if (window.vfKitEmbedded) { return 'light'; } // piezas dentro de otra pantalla (un pedido): siempre de día
      var t = stored();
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
      try { window.localStorage.setItem(KEY, t); } catch (e) { /* sin memoria: vale solo para esta página */ }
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
    root.querySelectorAll('.vf-table').forEach(fitTable); // 2.1.0 (cr)
    root.querySelectorAll('.vf-stats').forEach(fitStats); // 2.1.0 (M5)
    root.querySelectorAll('form[data-vf-autosubmit]').forEach(function (f) { f.classList.add('is-autosubmit'); }); // 2.1.0 (C9)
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

  function init() {
    theme.refresh();
    applyConditions();
    openFoldFromHash();
    document.querySelectorAll('.vf-app').forEach(initShell);
    document.querySelectorAll('form[data-vf-savebar]').forEach(initSavebar);
    document.querySelectorAll('.vf-kit .vf-table').forEach(fitTable);
    document.querySelectorAll('.vf-kit .vf-stats').forEach(fitStats);
    document.querySelectorAll('form[data-vf-autosubmit]').forEach(function (f) { f.classList.add('is-autosubmit'); }); // 2.1.0 (C9)
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
