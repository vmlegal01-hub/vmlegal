/* VM Legal · Sitio — interacciones sin dependencias. */
(function () {
  'use strict';

  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* i18n se resuelve en cada llamada, no al cargar: así no importa el orden en
     que se ejecuten los dos scripts ni cuándo quede publicado window.VMi18n. */
  function t(es) {
    return window.VMi18n ? window.VMi18n.t(es) : es;
  }
  function onLang(fn) {
    if (window.VMi18n) { window.VMi18n.onChange(fn); return; }
    document.addEventListener('DOMContentLoaded', function () {
      if (window.VMi18n) { window.VMi18n.onChange(fn); fn(); }
    });
  }

  /* ===================  Aviso de cookies  ============================= */
  function cookieChoice() {
    try { return localStorage.getItem('vm-cookies'); } catch (e) { return null; }
  }
  function cookieBanner() {
    if (cookieChoice()) return;
    var b = document.createElement('section');
    b.className = 'cookies';
    b.setAttribute('aria-label', t('Aviso de cookies'));
    b.innerHTML = '<p>' + t('Usamos almacenamiento del navegador para recordar su idioma y, si lo acepta, medir de dónde llegan las visitas.') +
      ' <a href="/politica-de-datos.html#cookies">' + t('Política de datos') + '</a></p>' +
      '<div><button type="button" class="btn btn--ghost" data-c="no">' + t('Solo necesarias') + '</button>' +
      '<button type="button" class="btn btn--primary" data-c="si">' + t('Aceptar') + '</button></div>';
    b.addEventListener('click', function (e) {
      var c = e.target.dataset && e.target.dataset.c;
      if (!c) return;
      try { localStorage.setItem('vm-cookies', c); } catch (err) { /* modo privado */ }
      b.remove();
    });
    document.body.appendChild(b);
  }

  /* ===================  Origen de la visita (UTM)  ==================== */
  // Se guarda la primera llegada de la sesión; así la campaña se conserva
  // aunque el visitante navegue a otra página antes de escribir.
  function origin() {
    var saved = null;
    try { saved = JSON.parse(sessionStorage.getItem('vm-origen')); } catch (e) { /* modo privado */ }
    var q = new URLSearchParams(location.search), utm = {};
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(function (k) {
      if (q.get(k)) utm[k] = q.get(k).slice(0, 120);
    });
    if (Object.keys(utm).length || !saved) {
      saved = Object.assign(utm, { entrada: location.pathname.slice(0, 120), referente: document.referrer.slice(0, 200) });
      try { sessionStorage.setItem('vm-origen', JSON.stringify(saved)); } catch (e) { /* modo privado */ }
    }
    return saved;
  }
  var visitOrigin = origin();

  // Equipo y Documentos se pintan desde JSON (datos.js): todo lo demás espera.
  (window.VMdatos || Promise.resolve()).then(init);
  function init() {
  cookieBanner();
  // Lo pintado desde JSON llegó después de la primera traducción.
  if (window.VMi18n && window.VMi18n.lang === 'en') window.VMi18n.apply('en');
  // Las secciones pintadas desde JSON no existían al cargar: se vuelve al ancla del menú.
  if (location.hash) { var dest = document.getElementById(location.hash.slice(1)); if (dest) dest.scrollIntoView({ behavior: 'instant' }); }

  /* ===================  Menú móvil  =================================== */
  var burger = document.getElementById('burger');
  var nav    = document.getElementById('nav');
  var scrim  = document.getElementById('navScrim');

  function setMenu(open) {
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', t(open ? 'Cerrar menú' : 'Abrir menú'));
    nav.classList.toggle('is-open', open);
    document.body.classList.toggle('nav-locked', open);
    if (open) {
      scrim.hidden = false;
      requestAnimationFrame(function () { scrim.classList.add('is-on'); });
    } else {
      scrim.classList.remove('is-on');
      setTimeout(function () { scrim.hidden = true; }, 350);
    }
  }

  if (burger && nav && scrim) {
    burger.addEventListener('click', function () {
      setMenu(burger.getAttribute('aria-expanded') !== 'true');
    });
    scrim.addEventListener('click', function () { setMenu(false); });

    // Al elegir una sección el cajón se cierra solo.
    nav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { setMenu(false); });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        setMenu(false);
        burger.focus();
      }
    });
  }

  /* ===================  Sombra de la cabecera  ======================== */
  var header = document.getElementById('siteHeader');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('is-stuck', window.scrollY > 8);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ===================  Página actual en el menú  ==================== */
  // Compara rutas sin ".html", "index" ni barra final: sirve en el sitio estático y en WordPress.
  function ruta(p) { return p.replace(/index\.html$/, '').replace(/\.html$/, '').replace(/\/$/, ''); }
  var here = ruta(location.pathname);
  document.querySelectorAll('.nav__link').forEach(function (a) {
    var on = ruta(a.pathname) === here;
    a.classList.toggle('is-current', on);
    if (on) a.setAttribute('aria-current', 'page');
  });

  /* ===================  Revelado al hacer scroll  ===================== */
  var reveals = document.querySelectorAll('.reveal');
  if (reduced || !('IntersectionObserver' in window)) {
    reveals.forEach(function (el) { el.classList.add('is-visible'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.1 });
    reveals.forEach(function (el, i) {
      el.style.transitionDelay = (Math.min(i % 5, 4) * 55) + 'ms';
      io.observe(el);
    });
  }

  /* ===================  Textos resumidos con "+"  ================== */
  /* Todo [data-clamp="N"] muestra N líneas; si el texto es más largo aparece
     un botón "+ Ver más". Se revisa de nuevo al cambiar de idioma o de ancho,
     porque el contenido pintado desde JSON se vuelve a crear. */
  function resumir() {
    document.querySelectorAll('[data-clamp]').forEach(function (el) {
      el.style.setProperty('--clamp', el.dataset.clamp);
      var btn = el.nextElementSibling && el.nextElementSibling.classList.contains('mas') ? el.nextElementSibling : null;
      if (el.classList.contains('is-open')) return;
      var largo = el.scrollHeight > el.clientHeight + 4;
      el.classList.toggle('is-clamped', largo);
      if (largo && !btn) {
        btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'mas'; btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML = '<span aria-hidden="true">+</span> <b>' + t('Ver más') + '</b>';
        el.insertAdjacentElement('afterend', btn);
      } else if (!largo && btn) btn.remove();
    });
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('.mas');
    if (!btn) return;
    var el = btn.previousElementSibling, open = !el.classList.contains('is-open');
    el.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', String(open));
    btn.innerHTML = '<span aria-hidden="true">' + (open ? '−' : '+') + '</span> <b>' + t(open ? 'Ver menos' : 'Ver más') + '</b>';
  });
  resumir();
  onLang(function () { setTimeout(resumir, 0); });
  var anchoPrevio = innerWidth;
  window.addEventListener('resize', function () {
    if (innerWidth === anchoPrevio) return;   // en móvil la barra del navegador cambia el alto
    anchoPrevio = innerWidth; clearTimeout(resumir.t); resumir.t = setTimeout(resumir, 200);
  });

  /* ===================  Navegación "En esta página"  ================ */
  /* Oculta los enlaces a secciones vacías y marca la sección visible. */
  document.querySelectorAll('.subnav a').forEach(function (a) {
    var sec = document.getElementById(a.hash.slice(1));
    if (!sec || sec.hidden) a.parentNode.remove();
  });
  var subLinks = Array.prototype.slice.call(document.querySelectorAll('.subnav a'));
  if (subLinks.length && 'IntersectionObserver' in window) {
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        subLinks.forEach(function (a) {
          var on = a.hash === '#' + en.target.id;
          a.classList.toggle('is-on', on);
          if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
        });
      });
    }, { rootMargin: '-35% 0px -60% 0px' });
    subLinks.forEach(function (a) { spy.observe(document.getElementById(a.hash.slice(1))); });
  }

  /* ===================  Volver arriba  =============================== */
  var arriba = document.createElement('a');
  arriba.href = '#contenido'; arriba.className = 'arriba'; arriba.setAttribute('aria-label', t('Volver arriba'));
  arriba.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg>';
  document.body.appendChild(arriba);
  window.addEventListener('scroll', function () { arriba.classList.toggle('is-on', window.scrollY > 900); }, { passive: true });

  /* ===================  Desplegables  ================================= */
  document.querySelectorAll('.disclose__trigger').forEach(function (btn) {
    var label = btn.querySelector('span');
    if (!label) return;
    var abrir = label.textContent.trim();            // "Ver detalle" / "Ver perfil"
    var cerrar = abrir.replace(/^Ver/, 'Ocultar');

    // Se redibuja a partir del estado actual: así sobrevive a un cambio de idioma
    // con el panel abierto.
    function render() {
      var open = btn.getAttribute('aria-expanded') === 'true';
      label.textContent = t(open ? cerrar : abrir);
    }

    var panel = document.getElementById(btn.getAttribute('aria-controls'));
    var inner = panel ? panel.firstElementChild : null;

    function setOpen(open) {
      btn.setAttribute('aria-expanded', String(open));
      render();
      if (!panel || !inner) return;

      if (reduced) {                       // sin animación si así lo pidió el sistema
        panel.style.height = open ? 'auto' : '0px';
        return;
      }

      if (open) {
        panel.style.height = inner.offsetHeight + 'px';
        var done = function (e) {
          if (e.target !== panel || e.propertyName !== 'height') return;
          panel.style.height = 'auto';     // así crece solo si cambia el contenido
          panel.removeEventListener('transitionend', done);
        };
        panel.addEventListener('transitionend', done);
      } else {
        panel.style.height = inner.offsetHeight + 'px';
        void panel.offsetHeight;           // reflujo: sin esto no hay transición desde auto
        panel.style.height = '0px';
      }
    }

    btn.addEventListener('click', function () {
      setOpen(btn.getAttribute('aria-expanded') !== 'true');
    });

    onLang(render);
    render();
  });

  /* ===================  Filtro de documentos  ========================= */
  /* En su propia página la lista arranca completa ("Todas"). Si se deselecciona
     el área y no hay búsqueda, se muestra la invitación, si la página la tiene. */
  var list  = document.getElementById('circulars');
  var input = document.getElementById('q');
  var empty = document.getElementById('circularsEmpty');
  var start = document.getElementById('circularsStart');
  var verTodas = document.getElementById('verTodas');
  var chips = document.querySelectorAll('.chip');
  var yearSel = document.getElementById('year');

  if (list) {
    var items  = Array.prototype.slice.call(list.querySelectorAll('.circular'));
    var area   = null;   // null = ningún área elegida
    var needle = '';

    function normalize(s) {
      return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function setChip(value) {
      area = value;
      chips.forEach(function (c) {
        var on = c.dataset.filter === value;
        c.classList.toggle('is-active', on);
        c.setAttribute('aria-pressed', String(on));
      });
    }

    function apply() {
      // Sin área ni búsqueda: no se lista nada, solo la invitación.
      if (!area && !needle && start) {
        items.forEach(function (li) { li.hidden = true; });
        list.hidden = true;
        if (start) start.hidden = false;
        if (empty) empty.hidden = true;
        return;
      }

      if (start) start.hidden = true;
      list.hidden = false;

      var shown = 0;
      items.forEach(function (li) {
        var matchArea = !area || area === 'todas' || li.dataset.area === area;
        var matchText = !needle || normalize(li.textContent + ' ' + (li.dataset.k || '')).indexOf(needle) !== -1;
        var matchYear = !yearSel || !yearSel.value || li.dataset.year === yearSel.value;
        var show = matchArea && matchText && matchYear;
        li.hidden = !show;
        if (show) shown++;
      });

      if (empty) empty.hidden = shown !== 0;
      list.hidden = shown === 0;
    }

    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        // Volver a tocar el área activa la deselecciona.
        setChip(chip.classList.contains('is-active') ? null : chip.dataset.filter);
        apply();
      });
    });

    if (verTodas) {
      verTodas.addEventListener('click', function () {
        setChip('todas');
        if (input) { input.value = ''; needle = ''; }
        apply();
        list.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
      });
    }

    if (input) {
      var typing;   // no llamarlo t: taparía la función de traducción
      input.addEventListener('input', function () {
        clearTimeout(typing);
        typing = setTimeout(function () {
          needle = normalize(input.value.trim());
          apply();
        }, 140);
      });
    }

    if (yearSel) yearSel.addEventListener('change', apply);

    setChip('todas');
    apply();
  }

  /* ===================  Validación y envío de formularios  ============ */
  // Contacto y hojas de vida se reenvían por FormSubmit a info@vmlegal.com.co:
  // sin cuenta ni backend propio; el sitio no guarda los mensajes.
  var FORM_ENDPOINT = 'https://formsubmit.co/ajax/info@vmlegal.com.co';
  var MAX_FILE = 5 * 1024 * 1024;   // 5 MB: suficiente para una hoja de vida en PDF
  var FILE_OK = /\.(pdf|docx?)$/i;

  var messages = {
    'f-nombre': 'Por favor indíquenos su nombre.',
    'f-email':  'Necesitamos un correo válido para responderle.',
    'f-msg':    'Cuéntenos brevemente en qué podemos ayudarle.',
    'f-hab':    'Necesitamos su autorización para tratar los datos.',
    'f-cv':     'Adjunte su hoja de vida en PDF o Word, de máximo 5 MB.',
    'f-uni':    'Indíquenos su universidad.'
  };

  document.querySelectorAll('form[data-form]').forEach(function (form) {
    var ok = form.querySelector('[data-ok]');
    var fail = form.querySelector('[data-fail]');
    var send = form.querySelector('button[type="submit"]');
    var idle = send.textContent.trim();

    function showError(field, msg) {
      var box = form.querySelector('[data-error-for="' + field.id + '"]');
      if (box) box.textContent = msg ? t(msg) : '';
      field.classList.toggle('is-invalid', Boolean(msg));
      if (msg) field.setAttribute('aria-invalid', 'true');
      else field.removeAttribute('aria-invalid');
    }

    function validate(field) {
      var value = field.type === 'checkbox' ? field.checked
                : field.type === 'file' ? field.files.length : field.value.trim();
      var msg = '';
      if (field.required && !value) {
        msg = messages[field.id] || 'Este campo es obligatorio.';
      } else if (field.type === 'email' && value && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
        msg = messages['f-email'];
      } else if (field.type === 'file' && value) {
        var f = field.files[0];
        if (!FILE_OK.test(f.name) || f.size > MAX_FILE) msg = messages[field.id];
      }
      showError(field, msg);
      return !msg;
    }

    var fields = Array.prototype.slice.call(form.querySelectorAll('[required], input[type="file"]'));
    fields.forEach(function (field) {
      field.addEventListener('blur', function () { validate(field); });
      field.addEventListener(field.type === 'file' ? 'change' : 'input', function () {
        if (field.type === 'file' || field.classList.contains('is-invalid')) validate(field);
      });
    });

    function label(txt) {
      send.textContent = t(txt);
      onLang(function () { send.textContent = t(txt); });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var first = null;
      fields.forEach(function (field) { if (!validate(field) && !first) first = field; });
      if (first) { first.focus(); return; }

      // Todos los campos con name viajan tal cual, más el archivo y el origen.
      var cv = form.dataset.form === 'hoja_vida';
      var data = new FormData();
      Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || el.type === 'file') return;
        if (el.name === 'sitio_web') data.append('_honey', el.value);
        else if (el.name === 'habeas') data.append('Autoriza tratamiento de datos', el.checked ? 'Sí' : 'No');
        else if (el.value.trim()) data.append(el.name, el.value.trim());
      });
      var nombre = form.elements.nombre.value.trim();
      data.append('_subject', (cv ? 'Hoja de vida · ' : 'Solicitud de asesoría · ') + nombre);
      data.append('_replyto', form.elements.email.value.trim());
      data.append('_template', 'table');
      data.append('_captcha', 'false');
      if (cookieChoice() === 'si') Object.keys(visitOrigin).forEach(function (k) { if (visitOrigin[k]) data.append(k, visitOrigin[k]); });
      var fileInput = form.querySelector('input[type="file"]');
      if (fileInput && fileInput.files[0]) data.append('attachment', fileInput.files[0]);

      send.disabled = true;
      if (fail) fail.hidden = true;
      label('Enviando…');

      fetch(FORM_ENDPOINT, { method: 'POST', headers: { Accept: 'application/json' }, body: data }).then(function (r) {
        return r.json().then(function (j) {
          if (!r.ok || String(j.success) !== 'true') throw new Error(j.message || 'HTTP ' + r.status);
        });
      }).then(function () {
        if (ok) ok.hidden = false;
        label('Solicitud enviada');
        Array.prototype.forEach.call(form.elements, function (f) { f.disabled = true; });
      }).catch(function (err) {
        console.error('Formulario:', err);
        if (fail) {
          // Plan B sin servidor: el enlace abre el correo del visitante con el mensaje escrito.
          var lines = [];
          data.forEach(function (v, k) { if (typeof v === 'string' && k.charAt(0) !== '_') lines.push(k + ': ' + v); });
          var link = fail.querySelector('a');
          link.href = 'mailto:info@vmlegal.com.co?subject=' + encodeURIComponent(data.get('_subject')) +
            '&body=' + encodeURIComponent(lines.join('\n'));
          link.textContent = t('Enviar por correo');
          fail.hidden = false;
        }
        send.disabled = false;
        label(idle);
      });
    });
  });

  } // init
})();
