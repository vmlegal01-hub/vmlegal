#!/usr/bin/env python3
"""Textos fijos de las páginas, editables desde el panel.

Las páginas HTML llevan marcas:
  <section data-seg="clave">          una sección = una entrada en el panel
  data-t="campo"                      texto de la sección
  data-t="@archivo.campo"             texto común a todo el sitio (data/paginas/general/)
  data-img="campo"                    foto
  data-lista="campo" + data-i="sub"   lista (servicios, preguntas…): el primer elemento es la plantilla
  data-tel / data-mail                enlaces de teléfono y correo (data/paginas/general/contacto.json)

Formato de los textos en el panel: Enter = salto de línea, *cursiva*, **negrita**,
línea en blanco = párrafo nuevo (en los campos de varios párrafos).

  python3 scripts/textos.py hornear   escribe en el HTML lo que hay en data/paginas (lo corre GitHub al publicar)
  python3 scripts/textos.py semilla   crea los JSON que falten desde el HTML y regenera el panel (admin/config.yml)
"""
import html, json, os, re, sys

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DATOS = os.path.join(RAIZ, 'data', 'paginas')
S = re.S

# Página → nombre en el panel, en el orden del menú.
PAGINAS = {
    'index': 'Inicio · Textos',
    'valor-agregado': 'Sobre VM Legal · Textos',
    'derecho-tributario': 'Áreas · Derecho tributario',
    'derecho-corporativo': 'Áreas · Corporativo y societario',
    'derecho-comercial': 'Áreas · Derecho comercial',
    'derecho-cambiario': 'Áreas · Derecho cambiario',
    'fusiones-y-adquisiciones': 'Áreas · Fusiones y adquisiciones',
    'equipo': 'Equipo · Textos',
    'novedades': 'Publicaciones · Textos',
    'contacto': 'Contacto',
    'trabaje-con-nosotros': 'Trabaje con nosotros',
}
GENERAL = {
    'contacto': ('Teléfono, correo y dirección', [
        ('telefono', 'Teléfono', 'string', 'Se actualiza en todo el sitio. Ej.: +57 604 444 2346'),
        ('correo', 'Correo', 'string', 'Se actualiza en todo el sitio y en los formularios.'),
        ('direccion', 'Dirección (página de contacto)', 'text', None),
        ('horario', 'Horario', 'text', None)]),
    'pie': ('Pie de página', [
        ('direccion_1', 'Dirección, línea 1', 'string', None),
        ('direccion_2', 'Dirección, línea 2', 'string', None),
        ('copyright', 'Derechos reservados', 'string', None)]),
}
CAMPOS = {  # campo → (etiqueta, widget, ayuda)
    'antetitulo': ('Antetítulo (línea pequeña de arriba)', 'string', None),
    'titulo': ('Título', 'text', 'Enter = salto de línea. *Entre asteriscos* = cursiva.'),
    'texto': ('Texto', 'text', None),
    'foto': ('Foto', 'image', 'Horizontal, mínimo 1600 px de ancho.'),
    'titulo_formulario': ('Título del formulario', 'string', None),
}
LISTAS = {  # lista → (etiqueta, etiqueta de cada elemento)
    'servicios': ('Servicios', 'Servicio'),
    'valores': ('Valores', 'Valor'),
    'puntos': ('Puntos', 'Punto'),
    'preguntas': ('Preguntas frecuentes', 'Pregunta'),
}


def ruta(*p):
    return os.path.join(RAIZ, *p)


def leer(p, defecto=None):
    try:
        with open(p, encoding='utf-8') as f:
            return json.load(f)
    except FileNotFoundError:
        return defecto


# ---- texto ⇄ HTML -------------------------------------------------------
def a_html(v):
    s = html.escape(str(v).strip(), quote=False)
    s = re.sub(r'\*\*(.+?)\*\*', r'<b>\1</b>', s)
    s = re.sub(r'\*(.+?)\*', r'<em>\1</em>', s)
    return s.replace('\r', '').replace('\n', '<br>')


def a_texto(h):
    h = re.sub(r'\s*<br\s*/?>\s*', '\n', h)
    h = re.sub(r'</?(b|strong)>', '**', h)
    h = re.sub(r'</?em>', '*', h)
    h = html.unescape(re.sub(r'<[^>]+>', '', h))
    return '\n'.join(re.sub(r'\s+', ' ', l).strip() for l in h.split('\n')).strip()


def parrafos_a_html(v, sangria):
    ps = [p for p in re.split(r'\n\s*\n', str(v).strip()) if p.strip()]
    return ''.join(sangria + '<p>' + a_html(p) + '</p>' for p in ps)


def parrafos_a_texto(h):
    return '\n\n'.join(a_texto(p) for p in re.findall(r'<p\b[^>]*>(.*?)</p>', h, S))


class _M:
    """Coincidencia con grupos como los de un regex: 1 apertura, 2 etiqueta, 3 contenido, 4 cierre."""
    def __init__(self, doc, a, b, c, d, tag):
        self.g, self._s, self._e = (doc[a:b], tag, doc[b:c], doc[c:d]), a, d

    def group(self, i=0):
        return self.g[0] + self.g[2] + self.g[3] if i == 0 else self.g[i - 1]

    def start(self):
        return self._s

    def end(self):
        return self._e


class elemento:
    """Busca elementos con el atributo dado y su cierre real (cuenta anidados de la misma etiqueta)."""
    def __init__(self, attr):
        self.re = re.compile(r'<(?P<tag>\w+)\b[^>]*\s' + attr + r'[^>]*>', S)

    def finditer(self, doc):
        pos = 0
        while True:
            m = self.re.search(doc, pos)
            if not m:
                return
            tag, prof, i = m.group('tag'), 1, m.end()
            t = re.compile(r'<(/?)' + tag + r'\b[^>]*>', S)
            while prof:
                n = t.search(doc, i)
                if not n:
                    return
                prof += -1 if n.group(1) else 1
                i = n.end()
            yield _M(doc, m.start(), m.end(), n.start(), n.end(), tag)
            pos = n.end()

    def search(self, doc):
        return next(self.finditer(doc), None)

    def sub(self, fn, doc):
        out, pos = [], 0
        for m in self.finditer(doc):
            out += [doc[pos:m.start()], fn(m)]
            pos = m.end()
        return ''.join(out) + doc[pos:]


def poner(bloque, attr, valor, parrafos=False):
    def rep(m):
        if parrafos or 'data-modo="parrafos"' in m.group(1):
            sang = re.match(r'\s*', m.group(3)).group(0)
            fin = re.search(r'\s*$', m.group(3)).group(0)
            return m.group(1) + parrafos_a_html(valor, sang) + fin + m.group(4)
        return m.group(1) + a_html(valor) + m.group(4)
    return elemento(attr).sub(rep, bloque)


def items(contenido):
    m = re.search(r'<(\w+)', contenido)
    if not m:
        return [], '', ''
    its, t, pos = [], m.group(1), 0
    tr = re.compile(r'<(/?)' + t + r'\b[^>]*>', S)
    while True:
        a = tr.search(contenido, pos)
        if not a or a.group(1):
            break
        prof, i = 1, a.end()
        while prof:
            n = tr.search(contenido, i)
            prof += -1 if n.group(1) else 1
            i = n.end()
        its.append((a.start(), i))
        pos = i
    sep = contenido[:its[0][0]]
    return [contenido[a:b] for a, b in its], sep, contenido[its[-1][1]:]


def subcampos(plantilla):
    return re.findall(r'\sdata-i="([^"]+)"', plantilla)


# ---- hornear ------------------------------------------------------------
def hornear_seccion(bloque, datos):
    for campo, valor in datos.items():
        if valor is None:
            continue
        if campo in LISTAS or isinstance(valor, list):
            def rep(m):
                its, sep, fin = items(m.group(3))
                if not its:
                    return m.group(0)
                plantilla, subs = its[0], subcampos(its[0])
                nuevos = []
                for v in valor:
                    it = plantilla
                    for s in subs:
                        val = v.get(s, '') if isinstance(v, dict) else v
                        it = poner(it, 'data-i="%s"' % s, val or '')
                    nuevos.append(sep + it)
                return m.group(1) + ''.join(nuevos) + fin + m.group(4)
            bloque = elemento('data-lista="%s"' % campo).sub(rep, bloque)
        elif re.search(r'\sdata-img="%s"' % campo, bloque):
            if valor:
                bloque = re.sub(r'(<img\b[^>]*\sdata-img="%s"[^>]*>)' % campo,
                                lambda m: re.sub(r'\ssrc="[^"]*"', ' src="%s"' % html.escape(valor), m.group(1)), bloque)
        else:
            bloque = poner(bloque, 'data-t="%s"' % campo, valor)
    return bloque


def tel_href(t):
    return 'tel:' + re.sub(r'[^\d+]', '', t)


def hornear_general(doc, gen):
    c = gen.get('contacto') or {}
    if c.get('telefono'):
        doc = re.sub(r'(<a\b[^>]*\sdata-tel[^>]*>)([^<]*)', lambda m: re.sub(
            r'href="[^"]*"', 'href="%s"' % tel_href(c['telefono']), m.group(1)) + (
            html.escape(c['telefono']) + (' ' if m.group(2).endswith(' ') else '')), doc)
    if c.get('correo'):
        doc = re.sub(r'(<a\b[^>]*\sdata-mail[^>]*>)([^<]*)', lambda m: re.sub(
            r'href="[^"]*"', 'href="mailto:%s"' % c['correo'], m.group(1)) + (
            html.escape(c['correo']) + (' ' if m.group(2).endswith(' ') else '')), doc)
    for arch, campos in gen.items():
        for campo, valor in (campos or {}).items():
            if valor:
                doc = poner(doc, r'data-t="@%s\.%s"' % (arch, campo), valor)
    return doc


def hornear():
    gen = {k: leer(os.path.join(DATOS, 'general', k + '.json'), {}) for k in GENERAL}
    for nombre in sorted(os.listdir(RAIZ)):
        if not nombre.endswith('.html'):
            continue
        p, pagina = ruta(nombre), nombre[:-5]
        doc = open(p, encoding='utf-8').read()
        nuevo = hornear_general(doc, gen)

        def rep(m):
            datos = leer(os.path.join(DATOS, pagina, m.group(1) + '.json'))
            return hornear_seccion(m.group(0), datos) if datos else m.group(0)
        nuevo = re.sub(r'<section\b[^>]*\sdata-seg="([^"]+)".*?</section>', rep, nuevo, flags=S)
        if nuevo != doc:
            open(p, 'w', encoding='utf-8').write(nuevo)
    correo = (gen.get('contacto') or {}).get('correo')
    if correo:  # destino de los formularios y enlaces armados por JS
        for js in ('assets/js/sitio.js', 'assets/js/datos.js'):
            t = open(ruta(js), encoding='utf-8').read()
            open(ruta(js), 'w', encoding='utf-8').write(t.replace('info@vmlegal.com.co', correo))


# ---- semilla y panel ----------------------------------------------------
def secciones(pagina):
    doc = open(ruta(pagina + '.html'), encoding='utf-8').read()
    for m in re.finditer(r'<section\b([^>]*)\sdata-seg="([^"]+)"([^>]*)>.*?</section>', doc, S):
        etiqueta = re.search(r'data-etiqueta="([^"]+)"', m.group(0)).group(1)
        yield m.group(2), html.unescape(etiqueta), m.group(0)


def extraer(bloque):
    datos, tipos = {}, {}
    for m in elemento(r'data-t="[^"@]+"').finditer(bloque):
        k = re.search(r'data-t="([^"]+)"', m.group(1)).group(1)
        par = 'data-modo="parrafos"' in m.group(1)
        datos[k] = parrafos_a_texto(m.group(3)) if par else a_texto(m.group(3))
        tipos[k] = 'parrafos' if par else 'texto'
    for m in re.finditer(r'<img\b[^>]*\sdata-img="([^"]+)"[^>]*>', bloque):
        datos[m.group(1)] = re.search(r'\ssrc="([^"]*)"', m.group(0)).group(1)
        tipos[m.group(1)] = 'imagen'
    for m in elemento(r'data-lista="([^"]+)"').finditer(bloque):
        campo = re.search(r'data-lista="([^"]+)"', m.group(1)).group(1)
        its, _, _ = items(m.group(3))
        subs = subcampos(its[0]) if its else []
        vals = []
        for it in its:
            v = {s: a_texto(elemento('data-i="%s"' % s).search(it).group(3)) for s in subs}
            vals.append(v if len(subs) > 1 else v[subs[0]])
        datos[campo], tipos[campo] = vals, ('lista', subs)
    # orden de aparición en la página
    pos = {k: bloque.find('"%s"' % k) for k in datos}
    orden = sorted(datos, key=lambda k: pos[k])
    return {k: datos[k] for k in orden}, tipos


def campo_yaml(nombre, tipo, sang):
    p = ' ' * sang
    if tipo == 'imagen':
        base = CAMPOS['foto'] if nombre == 'foto' else (
            'Foto · ' + nombre[:-5].replace('-', ' ').capitalize(), 'image', None)
        return (p + "- { name: %s, label: '%s', widget: image, required: false, "
                "media_folder: /uploads/paginas, public_folder: /uploads/paginas }" % (nombre, base[0]))
    if isinstance(tipo, tuple):
        etq, item = LISTAS.get(nombre, (nombre.capitalize(), 'Elemento'))
        subs = tipo[1]
        s = p + "- name: %s\n%s  label: '%s'\n%s  label_singular: '%s'\n%s  widget: list\n%s  required: false\n" % (
            nombre, p, etq, p, item, p, p)
        if len(subs) == 1:
            ayuda = " hint: '**Entre dobles asteriscos** = negrita.'," if nombre == 'puntos' else ''
            return s + p + "  field: { name: %s, label: '%s', widget: text,%s }" % (subs[0], item, ayuda)
        return s + p + "  summary: '{{fields.%s}}'\n%s  fields:\n" % (subs[0], p) + '\n'.join(
            p + "    - { name: %s, label: '%s', widget: %s }" % (
                sb, sb.capitalize(), 'text' if sb == 'respuesta' else 'string') for sb in subs)
    if nombre.endswith('_titulo'):
        etq, w, ayuda = 'Título · ' + nombre[:-7].capitalize(), 'string', None
    else:
        etq, w, ayuda = CAMPOS.get(nombre, (nombre.replace('_', ' ').capitalize(), 'text', None))
    if tipo == 'parrafos':
        w, ayuda = 'text', 'Deje una línea en blanco entre párrafos.'
    return p + "- { name: %s, label: '%s', widget: %s, required: false%s }" % (
        nombre, etq, w, ", hint: '%s'" % ayuda if ayuda else '')


def bloque_config(pagina):
    out = ["  - name: textos-%s" % pagina, "    label: '%s'" % PAGINAS[pagina],
           "    label_singular: Sección", "    editor: { preview: false }", "    files:"]
    for clave, etiqueta, bloque in secciones(pagina):
        datos, tipos = extraer(bloque)
        if not datos:
            continue
        p = os.path.join(DATOS, pagina, clave + '.json')
        if not os.path.exists(p):
            os.makedirs(os.path.dirname(p), exist_ok=True)
            with open(p, 'w', encoding='utf-8') as f:
                json.dump(datos, f, ensure_ascii=False, indent=2)
                f.write('\n')
        out += ["      - name: %s" % clave, "        label: '%s'" % etiqueta.replace("'", "''"),
                "        file: data/paginas/%s/%s.json" % (pagina, clave), "        fields:"]
        out += [campo_yaml(k, tipos[k], 10) for k in datos]
    return '\n'.join(out)


def bloque_general():
    out = ["  - name: textos-general", "    label: 'Datos de contacto y pie de página'",
           "    editor: { preview: false }", "    files:"]
    for arch, (etq, campos) in GENERAL.items():
        out += ["      - name: %s" % arch, "        label: '%s'" % etq,
                "        file: data/paginas/general/%s.json" % arch, "        fields:"]
        out += ["          - { name: %s, label: '%s', widget: %s, required: false%s }" % (
            n, l, w, ", hint: '%s'" % h if h else '') for n, l, w, h in campos]
    return '\n'.join(out)


def semilla():
    cfg = open(ruta('admin', 'config.yml'), encoding='utf-8').read()
    for pagina in list(PAGINAS) + ['general']:
        b = bloque_general() if pagina == 'general' else bloque_config(pagina)
        cfg, n = re.subn(r'(  # >>> textos:%s\n).*?(  # <<< textos:%s\n)' % (pagina, pagina),
                         lambda m: m.group(1) + b + '\n' + m.group(2), cfg, flags=S)
        if not n:
            sys.exit('Falta el marcador «# >>> textos:%s» en admin/config.yml' % pagina)
    open(ruta('admin', 'config.yml'), 'w', encoding='utf-8').write(cfg)


if __name__ == '__main__':
    {'hornear': hornear, 'semilla': semilla}[sys.argv[1] if len(sys.argv) > 1 else 'hornear']()
