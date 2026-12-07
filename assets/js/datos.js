/* VM Legal · Contenido editable desde el panel (admin/).
   El panel guarda un archivo por elemento en data/<colección>/; al publicar,
   scripts/unir_datos.py los une en data/<colección>.json, que es lo que se lee aquí.
   Toda sección sin contenido queda oculta. window.VMdatos es la promesa que
   sitio.js espera antes de armar desplegables y el buscador. */
(function () {
  'use strict';

  var ARROW = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
  var OUT  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>';
  var PLAY = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>';
  var AREAS = { tributario: 'Tributario', societario: 'Societario', comercial: 'Comercial', cambiario: 'Cambiario', aduanero: 'Aduanero' };

  function $(id) { return document.getElementById(id); }

  // En WordPress (window.VM_HOME) las páginas no terminan en .html y los datos
  // salen de /data/; en el sitio estático todo es relativo, como siempre.
  function u(h) {
    if (!window.VM_HOME || /^(https?:|mailto:|tel:|#)/.test(h)) return h;
    return window.VM_HOME + h.replace(/^\/+/, '').replace(/^index\.html/, '').replace(/\.html(?=$|[?#])/, '/');
  }
  var DATA = window.VM_DATA || 'data/';

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  // El panel guarda rutas como "/uploads/x.pdf"; se vuelven relativas para que
  // sirvan igual en GitHub Pages (subcarpeta) y en el dominio definitivo.
  function src(p) {
    p = String(p || '');
    if (/^https?:\/\//.test(p)) return p;
    if (/\.html(?=$|[?#])/.test(p)) return u(p);
    // Nombres con espacios o tildes subidos antes de la regla del panel.
    try { p = decodeURI(p); } catch (e) { /* ya venía codificado a medias */ }
    return encodeURI(p.replace(/^\/+/, ''));
  }

  function initials(name) {
    return String(name || '').split(/\s+/).filter(function (w) { return /^[A-ZÁÉÍÓÚÑ]/.test(w); })
      .slice(0, 2).map(function (w) { return w[0]; }).join('');
  }

  function fecha(iso) {
    var d = new Date(iso + 'T12:00:00');
    return isNaN(d) ? esc(iso) : d.toLocaleDateString('es-CO', { day: 'numeric', month: 'long', year: 'numeric' });
  }

  function byOrder(a, b) { return (a.orden || 999) - (b.orden || 999); }

  // Una sección se muestra solo si su lista recibió elementos.
  function fill(listId, items, render, sectionId) {
    var el = $(listId);
    if (!el) return;
    el.innerHTML = items.map(render).join('');
    var sec = $(sectionId || listId);
    if (sec) sec.hidden = !items.length;
  }

  var cache = {};
  function load(name) {
    // GitHub Pages guarda en caché 10 min; el parámetro fuerza la versión
    // recién publicada desde el panel.
    if (!cache[name]) {
      cache[name] = fetch(DATA + name + '.json?v=' + Date.now(), { cache: 'no-store' }).then(function (r) {
        if (!r.ok) throw new Error(name + ' → ' + r.status);
        return r.json();
      }).then(function (d) { return d.items || []; });
    }
    return cache[name];
  }

  /* ---------------------------------------------------------- Equipo */
  // El equipo tiene sus textos en español y, opcionalmente, en inglés (m.en);
  // con ENG activo se usa el inglés y, si falta un campo, el español.
  function isEn() { return window.VMi18n && window.VMi18n.lang === 'en'; }
  function T(es) { return window.VMi18n ? window.VMi18n.t(es) : es; }
  function L(m, k) { return (isEn() && m.en && m.en[k]) || m[k] || ''; }

  function edu(m) {
    var li = '';
    if (L(m, 'pregrado')) li += '<li><b>' + T('Pregrado') + '</b>' + esc(L(m, 'pregrado')) + '</li>';
    if (L(m, 'posgrado')) li += '<li><b>' + T('Posgrado') + '</b>' + esc(L(m, 'posgrado')) + '</li>';
    return li ? '<ul class="member__edu">' + li + '</ul>' : '';
  }

  // Prácticas del panel: enlazan a la página de cada área (litigio va al equipo).
  var PRACTICAS = {
    tributario: ['Derecho tributario', 'derecho-tributario.html'],
    corporativo: ['Corporativo y societario', 'derecho-corporativo.html'],
    comercial: ['Derecho comercial', 'derecho-comercial.html'],
    cambiario: ['Derecho cambiario', 'derecho-cambiario.html'],
    fusiones: ['Fusiones y adquisiciones', 'fusiones-y-adquisiciones.html'],
    litigio: ['Litigio', 'equipo.html#litigio']
  };
  var EQUIPOS = ['consultoria', 'litigio', 'corporativo', 'cambiario', 'administrativo'];

  function perfilUrl(m) { return u('perfil.html') + '?m=' + encodeURIComponent(m.slug || ''); }
  function tags(m) {
    var t = (m.practicas || []).filter(function (k) { return PRACTICAS[k]; });
    return t.length ? '<ul class="tags">' + t.map(function (k) {
      return '<li><a href="' + u(PRACTICAS[k][1]) + '">' + T(PRACTICAS[k][0]) + '</a></li>';
    }).join('') + '</ul>' : '';
  }
  function photo(m, url, w, h) {
    return url ? '<img src="' + esc(src(url)) + '" alt="' + T('Retrato de') + ' ' + esc(m.nombre) + '" width="' + w + '" height="' + h + '" loading="lazy">'
               : '<span class="partner__initials" aria-hidden="true">' + esc(initials(m.nombre)) + '</span>';
  }

  function personCard(m, compact) {
    return '<li class="partner"><figure class="partner__photo">' + photo(m, m.foto, 560, 700) + '</figure>' +
      '<div class="partner__body"><h3><a href="' + perfilUrl(m) + '">' + esc(m.nombre) + '</a></h3>' +
      (L(m, 'cargo') ? '<p class="member__role">' + esc(L(m, 'cargo')) + '</p>' : '') +
      (compact ? (L(m, 'posgrado') ? '<p class="partner__sum">' + esc(L(m, 'posgrado')) + '</p>' : '')
               : edu(m) + (L(m, 'perfil') ? '<p class="partner__bio" data-clamp="4">' + esc(L(m, 'perfil')) + '</p>' : '') + tags(m)) +
      '<a class="link-arrow" href="' + perfilUrl(m) + '">' + T('Ver perfil') + ' ' + ARROW + '</a>' +
      '</div></li>';
  }

  // Tarjeta corta: foto, nombre y cargo; toda la tarjeta lleva al perfil.
  function personMini(m) {
    return '<li><a class="person" href="' + perfilUrl(m) + '"><figure class="person__photo">' + photo(m, m.foto, 480, 600) + '</figure>' +
      '<span class="person__name">' + esc(m.nombre) + '</span>' +
      (L(m, 'cargo') ? '<span class="person__role">' + esc(L(m, 'cargo')) + '</span>' : '') + '</a></li>';
  }

  function list(title, items) {
    items = (items || []).filter(Boolean);
    return items.length ? '<div class="profile__block"><h2>' + T(title) + '</h2><ul>' +
      items.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div>' : '';
  }

  function perfil(all) {
    var box = $('perfil');
    var q = new URLSearchParams(location.search), slug = q.get('m') || q.get('p');
    var m = all.filter(function (x) { return x.slug === slug; })[0];
    if (!m) { box.innerHTML = '<p class="profile__msg">' + T('No encontramos este perfil.') + ' <a href="' + u('equipo.html') + '">' + T('Ver todo el equipo') + '</a></p>'; return; }
    document.title = m.nombre + ' | VM Legal';
    $('perfilCrumb').textContent = m.nombre;
    var estudios = [L(m, 'pregrado'), L(m, 'posgrado')].join(' · ').split(' · ').filter(Boolean);
    box.innerHTML = '<figure class="profile__photo">' + photo(m, m.foto_perfil || m.foto, 960, 1200) + '</figure>' +
      '<div class="profile__body">' +
      '<p class="eyebrow">' + esc(L(m, 'cargo') || T('Equipo')) + '</p><h1 class="profile__name">' + esc(m.nombre) + '</h1>' + tags(m) +
      '<ul class="profile__contact">' +
        '<li><a class="btn btn--primary" href="' + u('contacto.html') + '">' + T('Agendar una asesoría') + '</a></li>' +
        '<li><a class="link-arrow" href="mailto:info@vmlegal.com.co">info@vmlegal.com.co</a></li>' +
        (m.linkedin ? '<li><a class="link-arrow" href="' + esc(m.linkedin) + '" target="_blank" rel="noopener">LinkedIn ' + OUT + '</a></li>' : '') +
      '</ul>' +
      (L(m, 'perfil') ? '<div class="profile__block"><h2>' + T('Perfil') + '</h2><p data-clamp="6">' + esc(L(m, 'perfil')) + '</p></div>' : '') +
      (L(m, 'experiencia') ? '<div class="profile__block"><h2>' + T('Experiencia profesional') + '</h2><p>' + esc(L(m, 'experiencia')) + '</p></div>' : '') +
      list('Educación', estudios) + list('Idiomas', m.idiomas) + list('Experiencia docente', m.docencia) +
      list('Publicaciones', m.publicaciones) + list('Membresías', m.membresias) + list('Reconocimientos y rankings', m.reconocimientos) +
      '</div>';
  }

  function team() {
    if (!$('partnersGrid') && !$('partnersTeaser') && !$('areaTeam') && !$('perfil')) return null;
    return load('equipo').then(function (all) {
      all.sort(byOrder);
      var socios = all.filter(function (m) { return m.socio; });
      var area = $('areaTeam') && $('areaTeam').dataset.practica;
      function render() {
        fill('partnersGrid', socios, function (m) { return personCard(m, false); });
        EQUIPOS.forEach(function (g) {
          fill('team-' + g, all.filter(function (m) { return (m.equipos || []).indexOf(g) !== -1; }), personMini, g);
        });
        fill('partnersTeaser', socios, function (m) { return personCard(m, true); });
        if (area) fill('areaTeam', all.filter(function (m) { return (m.practicas || []).indexOf(area) !== -1; }), personMini, 'areaTeamSection');
        if ($('perfil')) perfil(all);
      }
      render();
      // Al cambiar de idioma se vuelve a pintar con los textos del otro idioma.
      if (window.VMi18n) window.VMi18n.onChange(render);
    });
  }

  /* ---------------------------------------------------------- Demandas de nulidad */
  function casos() {
    var el = $('casosList');
    if (!el) return null;
    return load('casos').then(function (items) {
      items.sort(byOrder);
      if (el.dataset.area) items = items.filter(function (c) { return c.area === el.dataset.area; });
      el.innerHTML = items.map(function (c) {
        return '<details class="case"><summary><span><b>' + esc(c.titulo) + '</b>' + (c.subtitulo ? '<small>' + esc(c.subtitulo) + '</small>' : '') + '</span>' +
          '<svg class="chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>' +
          '<div class="case__body">' + String(c.resumen || '').split(/\n+/).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('') +
          ((c.impacto || []).length ? '<h4>' + T('Importancia e impacto') + '</h4><ul>' + c.impacto.map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>' : '') +
          '</div></details>';
      }).join('');
      $('casos').hidden = !items.length;
    });
  }

  /* ---------------------------------------------------------- Novedades */
  function docCard(c, extra) {
    var area = AREAS[c.area] ? c.area : 'tributario';
    // Las palabras clave no se muestran: solo alimentan el buscador.
    var keys = (c.palabras_clave || []).filter(Boolean).join(' ');
    return '<li class="circular reveal' + (extra || '') + '" data-area="' + area + '" data-year="' + esc(String(c.fecha).slice(0, 4)) + '" data-k="' + esc(keys) + '">' +
      '<div class="circular__meta"><span class="tag tag--' + area + '">' + AREAS[area] + '</span>' +
      '<time datetime="' + esc(c.fecha) + '">' + fecha(c.fecha) + '</time></div>' +
      '<h3>' + esc(c.titulo) + '</h3>' +
      (c.descripcion ? '<p>' + esc(c.descripcion) + '</p>' : '') +
      (c.archivo ? '<a class="circular__link" href="' + esc(src(c.archivo)) + '" target="_blank" rel="noopener" type="application/pdf">Ver documento (PDF)' + OUT + '</a>' : '') +
      '</li>';
  }

  function docs() {
    var list = $('circulars'), feat = $('docFeatured'), latest = $('latestDocs'), byArea = $('areaDocs');
    if (!list && !feat && !latest && !byArea) return null;
    return load('documentos').then(function (items) {
      items.sort(function (a, b) { return String(b.fecha).localeCompare(String(a.fecha)); });
      if (list) list.innerHTML = items.map(function (c) { return docCard(c); }).join('');
      var yearSel = $('year');
      if (yearSel) yearSel.innerHTML += items.map(function (c) { return String(c.fecha).slice(0, 4); })
        .filter(function (y, i, a) { return a.indexOf(y) === i; })
        .map(function (y) { return '<option value="' + esc(y) + '">' + esc(y) + '</option>'; }).join('');
      // Páginas de área: sus 3 circulares más recientes; sin ninguna, la sección no se muestra.
      if (byArea) fill('areaDocs', items.filter(function (c) { return c.area === byArea.dataset.area; }).slice(0, 3),
                       function (c) { return docCard(c); }, 'docsArea');
      if (latest) latest.innerHTML = items.slice(0, 3).map(function (c) { return docCard(c); }).join('');
      if (feat && items.length) {
        var f = items.filter(function (c) { return c.destacado; })[0] || items[0];
        feat.innerHTML = '<p class="eyebrow">Más reciente</p><ul class="circulars circulars--featured">' + docCard(f, ' is-featured') + '</ul>';
      }
    });
  }

  /* ---------------------------------------------------------- Valor agregado e inicio */
  function ytId(url) {
    var m = String(url || '').match(/(?:youtu\.be\/|v=|embed\/|shorts\/)([\w-]{11})/);
    return m ? m[1] : '';
  }

  function deals() {
    var el = $('dealsList');
    if (!el) return null;
    var limit = +el.dataset.limit || 0;   // en el inicio solo unas pocas por columna
    return load('operaciones').then(function (items) {
      items.sort(byOrder);
      var groups = [['venta', 'Acompañamiento en ventas'], ['adquisicion', 'Acompañamiento en adquisiciones'], ['litigio', 'Demandas promovidas']];
      el.innerHTML = groups.map(function (g) {
        var mine = items.filter(function (o) { return o.tipo === g[0]; });
        if (limit) mine = mine.slice(0, limit);
        return mine.length ? '<div class="deals__col"><h3>' + g[1] + '</h3><ul>' +
          mine.map(function (o) { return '<li>' + esc(o.descripcion) + (o.anio ? ' <span>' + esc(o.anio) + '</span>' : '') + '</li>'; }).join('') +
          '</ul></div>' : '';
      }).join('');
      $('dealsSection').hidden = !items.length;
    });
  }

  function talkCard(c) {
    var id = ytId(c.video);
    var thumb = id ? '<img src="https://i.ytimg.com/vi/' + id + '/hqdefault.jpg" alt="" loading="lazy" width="480" height="360">' : '';
    return '<li><a class="talk" href="' + esc(c.video || '#') + '" target="_blank" rel="noopener">' +
      '<span class="talk__thumb">' + thumb + '<span class="talk__play">' + PLAY + '</span></span>' +
      '<span class="talk__body"><time datetime="' + esc(c.fecha) + '">' + fecha(c.fecha) + '</time>' +
      '<b>' + esc(c.titulo) + '</b>' + (c.descripcion ? '<span>' + esc(c.descripcion) + '</span>' : '') + '</span></a></li>';
  }

  // Videocolumna: el video más reciente se ve grande y se reproduce aquí mismo
  // (el reproductor de YouTube se carga solo al hacer clic, para no pesar).
  function talks() {
    if (!$('talksList')) return null;
    return load('conferencias').then(function (items) {
      items.sort(function (a, b) { return String(b.fecha).localeCompare(String(a.fecha)); });
      var feat = $('talksFeature'), rest = items;
      if (feat && items.length) {
        var c = items[0], id = ytId(c.video);
        rest = items.slice(1, 4);
        feat.innerHTML = '<div class="vcol__player">' + (id
          ? '<button type="button" class="vcol__lite" data-yt="' + id + '" aria-label="Reproducir: ' + esc(c.titulo) + '">' +
            '<img src="https://i.ytimg.com/vi/' + id + '/hqdefault.jpg" alt="" loading="lazy"><span class="talk__play">' + PLAY + '</span></button>'
          : '<a href="' + esc(c.video) + '" target="_blank" rel="noopener">' + esc(c.titulo) + '</a>') + '</div>' +
          '<div class="vcol__text"><time datetime="' + esc(c.fecha) + '">' + fecha(c.fecha) + '</time><h3>' + esc(c.titulo) + '</h3>' +
          (c.descripcion ? '<p>' + esc(c.descripcion) + '</p>' : '') + '</div>';
        var lite = feat.querySelector('.vcol__lite');
        if (lite) lite.addEventListener('click', function () {
          lite.outerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + lite.dataset.yt +
            '?autoplay=1&rel=0" title="Videocolumna" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>';
        });
      }
      fill('talksList', rest, talkCard);
      $('talksSection').hidden = !items.length;
    });
  }

  function awards() {
    if (!$('awardsList') && !$('recogList')) return null;
    return load('reconocimientos').then(function (items) {
      items.sort(byOrder);
      fill('awardsList', items, function (r) {
        var logo = r.logo ? '<img src="' + esc(src(r.logo)) + '" alt="" loading="lazy">' : '<span>' + esc(initials(r.nombre)) + '</span>';
        var inner = '<span class="award__logo">' + logo + '</span><b>' + esc(r.nombre) + '</b>' +
          (r.anio ? '<span class="award__year">' + esc(r.anio) + '</span>' : '') +
          (r.distincion ? '<span class="award__text">' + esc(r.distincion) + '</span>' : '');
        return '<li>' + (r.enlace ? '<a href="' + esc(r.enlace) + '" target="_blank" rel="noopener">' + inner + '</a>' : inner) + '</li>';
      }, 'awardsSection');
      fill('recogList', items, function (r) {
        var inner = r.logo ? '<img src="' + esc(src(r.logo)) + '" alt="' + esc(r.nombre) + '" loading="lazy">' : esc(r.nombre);
        return '<li>' + (r.enlace ? '<a href="' + esc(r.enlace) + '" target="_blank" rel="noopener">' + inner + '</a>' : inner) + '</li>';
      }, 'recogStrip');
    });
  }

  function valor() {
    if (!$('clientsSection') && !$('reviewsList') && !$('csrList')) return null;
    return Promise.all([
      $('clientsSection') && load('clientes').then(function (items) {
        items.sort(byOrder);
        // Carrusel de una línea: la lista va dos veces para que el giro no tenga salto;
        // la copia queda oculta para lectores de pantalla.
        // Solo los clientes marcados como destacados en el panel (los más grandes del país).
        var top = items.filter(function (c) { return c.destacado; });
        if (top.length) items = top;
        var one = items.map(function (c) {
          return '<li>' + (c.logo ? '<img src="' + esc(src(c.logo)) + '" alt="' + esc(c.nombre) + '" width="480" height="192" decoding="async">' : '<span>' + esc(c.nombre) + '</span>') + '</li>';
        }).join('');
        var track = $('clientsList');
        track.innerHTML = one + one.replace(/<li>/g, '<li aria-hidden="true">').replace(/ alt="[^"]*"/g, ' alt=""');
        track.style.setProperty('--vueltas', Math.max(20, items.length * 2.6) + 's');
        $('clientsSection').hidden = !items.length;
      }),
      $('reviewsList') && load('resenas').then(function (items) {
        fill('reviewsList', items.sort(byOrder), function (r) {
          return '<li><blockquote><p data-clamp="4">' + esc(r.texto) + '</p></blockquote><p class="review__by"><b>' + esc(r.autor) + '</b>' +
            (r.empresa ? '<span>' + esc(r.empresa) + '</span>' : '') + '</p></li>';
        }, 'reviewsSection');
      }),
      $('csrList') && load('sostenibilidad').then(function (items) {
        items.sort(function (a, b) { return (b.anio || 0) - (a.anio || 0); });
        fill('csrList', items, function (s) {
          return '<li>' + (s.foto ? '<img src="' + esc(src(s.foto)) + '" alt="" loading="lazy">' : '') +
            '<div><span class="csr__year">' + esc(s.anio) + '</span><h3>' + esc(s.titulo) + '</h3>' +
            (s.descripcion ? '<p data-clamp="3">' + esc(s.descripcion) + '</p>' : '') + '</div></li>';
        }, 'csrSection');
      })
    ].filter(Boolean).map(function (j) { return j.catch(function (e) { console.error(e); }); }));
  }

  /* ---------------------------------------------------------- Portada */
  // La primera entrada del panel es el hero; las demás, tarjetas fijas debajo.
  // Sin ninguna, queda el hero que viene escrito en el HTML.
  function slides() {
    var box = $('heroBox');
    if (!box) return null;
    return load('portada').then(function (items) {
      items = items.filter(function (s) { return s.activo !== false && s.titulo; }).sort(byOrder);
      if (!items.length) return;
      var h = items.shift();
      box.innerHTML = (h.antetitulo ? '<p class="hero__kicker">' + esc(h.antetitulo) + '</p>' : '') +
        '<h1 class="hero__title">' + esc(h.titulo) + '</h1>' +
        (h.texto ? '<p class="hero__text">' + esc(h.texto) + '</p>' : '') +
        (h.enlace ? '<a class="hero__cta" href="' + esc(src(h.enlace)) + '">' + esc(h.boton || 'Ver más') + ' ' + ARROW + '</a>' : '');
      if (h.imagen) box.closest('.hero').style.background =
        'linear-gradient(90deg, rgba(18,70,111,.92), rgba(18,70,111,.4)), url("' + esc(src(h.imagen)) + '") center / cover';
      fill('heroCards', items, function (s) {
        return '<li class="quick__card">' + (s.antetitulo ? '<p class="quick__kicker">' + esc(s.antetitulo) + '</p>' : '') +
          '<h2>' + esc(s.titulo) + '</h2>' + (s.texto ? '<p>' + esc(s.texto) + '</p>' : '') +
          (s.enlace ? '<a class="link-arrow" href="' + esc(src(s.enlace)) + '">' + esc(s.boton || 'Ver más') + ' ' + ARROW + '</a>' : '') + '</li>';
      }, 'quickSection');
    });
  }

  /* ---------------------------------------------------------- Configuración: cifra y aviso */
  function site() {
    return fetch(DATA + 'sitio.json?v=' + Date.now(), { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : {}; })
      .then(function (s) {
        var mark = $('markClients');
        if (mark && s.clientes) { mark.querySelector('b').textContent = s.clientes; mark.hidden = false; }
        var all = $('talksAll');
        if (all && s.videocolumna) { all.href = s.videocolumna; all.target = '_blank'; all.rel = 'noopener'; }
        notice(s.aviso || {});
      });
  }

  // Aviso emergente para novedades urgentes. Se muestra una vez por sesión
  // (por título) y deja de salir solo cuando pasa la fecha "hasta".
  function notice(a) {
    if (!a.activo || !a.titulo) return;
    if (a.hasta && new Date(a.hasta + 'T23:59:59') < new Date()) return;
    var key = 'vm-aviso:' + a.titulo;
    try { if (sessionStorage.getItem(key)) return; } catch (e) { /* modo privado */ }
    var d = document.createElement('dialog');
    d.className = 'notice';
    d.setAttribute('aria-labelledby', 'noticeTitle');
    d.innerHTML = '<form method="dialog"><button class="notice__close" aria-label="Cerrar aviso">×</button></form>' +
      '<p class="eyebrow">Aviso importante</p><h2 id="noticeTitle">' + esc(a.titulo) + '</h2>' +
      (a.texto ? '<p>' + esc(a.texto) + '</p>' : '') +
      (a.enlace ? '<a class="btn btn--primary" href="' + esc(src(a.enlace)) + '" target="_blank" rel="noopener">' + esc(a.boton || 'Leer más') + '</a>' : '');
    document.body.appendChild(d);
    d.addEventListener('close', function () { try { sessionStorage.setItem(key, '1'); } catch (e) { /* nada */ } });
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });   // clic en el fondo
    if (d.showModal) d.showModal();
  }

  var jobs = [slides(), team(), casos(), docs(), deals(), talks(), awards(), valor(), site()].filter(Boolean)
    .map(function (j) { return j.catch(function (e) { console.error(e); }); });

  window.VMdatos = Promise.all(jobs);
})();
