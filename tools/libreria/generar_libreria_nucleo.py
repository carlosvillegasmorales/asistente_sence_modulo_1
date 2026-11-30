#!/usr/bin/env python3
"""Genera la librería del asistente del Módulo 1 «Núcleo del Ecosistema de Aprendizaje Adaptativo para Personas
Facilitadoras» (ámbito «nucleo» de la base de conocimiento) a partir de los documentos Word del cliente.

Entrada: «Documentos Cliente/Especificaciones Modulo 1/Arquitectura…» y «Documentos Cliente/Conocimiento/*.docx» (la lista
de archivos de conocimiento de la Especificación TI, §8.1). El prompt maestro (documento 6) no va: son las instrucciones
del asistente y viven en el código. La Especificación TI tampoco: es para el equipo TI.

Salida: «deploy/libreria_nucleo/NN_nombre.md», un Markdown por documento, con la primera línea «# <nombre del archivo
Word>» (el nombre con que aparece en la base de conocimiento) y las marcas «{ruta: …}» en los títulos, que lee
«classes/kb_router.php» para entregar a cada tarea solo lo que necesita.

Tareas (kb_router::TAREAS_NUCLEO): n1 bienvenida · n2 diagnóstico · n3u{1-4}e{1-4} ruta base (unidad, etapa: 1 lectura,
2 caso, 3 propuesta de solución, 4 quiz) · n4 proyecto integrador · n5 PDP · n5u{1-4} apoyo de una meta de la unidad ·
n6 articulación con los Módulos 2 y 3.

Decisión de diseño: la correspondencia de ítems y dimensiones, la clave de la parte E del diagnóstico y las reglas de
construcción de sus situaciones (documento 3, §4.1, §4.3 y §4.4; matriz, §4) van con «{ruta: ninguna}». Los niveles los
calcula el código (Especificación TI, §1 y §5) y el asistente recibe el resultado: así no puede mostrarlos.

Uso, desde la raíz del repositorio:
    python tools/libreria/generar_libreria_nucleo.py [--entrada "Documentos Cliente"] [--salida deploy/libreria_nucleo]

Es determinista: con los mismos Word produce los mismos archivos.
"""
import argparse
import os
import re
import sys
import zipfile
import xml.etree.ElementTree as ET

W = '{http://schemas.openxmlformats.org/wordprocessingml/2006/main}'

# ---------------------------------------------------------------------------------------------------------------------
# Tareas
# ---------------------------------------------------------------------------------------------------------------------


def unidad(x):
    """Las cuatro etapas de la unidad x de la ruta base."""
    return ['n3u%de%d' % (x, e) for e in range(1, 5)]


def etapa(y):
    """La etapa y en las cuatro unidades."""
    return ['n3u%de%d' % (u, y) for u in range(1, 5)]


N3 = [t for x in range(1, 5) for t in unidad(x)]
N5U = ['n5u%d' % x for x in range(1, 5)]
TAREAS = ['n1', 'n2'] + N3 + ['n4', 'n5'] + N5U + ['n6']
TODAS = ['todas']
NINGUNA = ['ninguna']


def r(*grupos):
    """Une listas o tareas sueltas en una lista sin repetidos, en el orden de TAREAS."""
    juntas = set()
    for g in grupos:
        juntas.update([g] if isinstance(g, str) else g)
    if 'todas' in juntas:
        return TODAS
    if 'ninguna' in juntas:
        return NINGUNA
    return [t for t in TAREAS if t in juntas]


# ---------------------------------------------------------------------------------------------------------------------
# Documentos y reparto por tarea. La clave «titulo» marca el documento entero; las demás, el apartado cuyo rótulo es esa
# clave («SECCIÓN 4», «4.3», «1», «Referencias»…). Un apartado sin clave hereda la marca del título que lo contiene.
# ---------------------------------------------------------------------------------------------------------------------

ESP = 'Especificaciones Modulo 1'
CON = 'Conocimiento'


def lectura(x):
    return {'titulo': r(unidad(x), 'n5u%d' % x)}


def caso(x):
    e2, e3, e4, ap = 'n3u%de2' % x, 'n3u%de3' % x, 'n3u%de4' % x, 'n5u%d' % x
    return {
        'titulo': r(e2, e3, e4, ap),
        '1': r(e2, e3, ap),          # Caso de estudio
        '2': r(e3, ap),              # Propuesta de solución (no la ve la etapa del caso)
        '3': r(e4, ap),              # Quiz formativo
        'Referencias': r(e2, e3, e4, ap),
    }


DOCUMENTOS = [
    ('00_arquitectura.md', ESP, 'Arquitectura del Módulo 1 - Interfases.docx', {
        'titulo': TODAS,
        'SECCIÓN 1': TODAS,
        'SECCIÓN 2': r('n1', 'n6'),
        'SECCIÓN 3': r('n1'),
        'SECCIÓN 4': r('n2'),
        'SECCIÓN 5': r(N3),
        'SECCIÓN 6': r('n4'),
        'SECCIÓN 7': r('n5', N5U),
        'SECCIÓN 8': r('n6'),
        'SECCIÓN 9': TODAS,
        'SECCIÓN 10': NINGUNA,      # Dashboard: no se usa para generar productos
    }),
    ('01_matriz_consistencia.md', CON, '1. Matriz de Consistencia de las Cuatro Unidades - Módulo 1 - Interfases.docx', {
        'titulo': r(N3, 'n4', 'n5', N5U, 'n6'),
        'SECCIÓN 1': r(N3, 'n4'),
        'SECCIÓN 2': r(N3, 'n4', 'n5', N5U, 'n6'),
        'SECCIÓN 3': r('n4', 'n5', 'n6'),
        '3.1': r(unidad(1), 'n4', 'n5', 'n5u1', 'n6'),
        '3.2': r(unidad(2), 'n4', 'n5', 'n5u2', 'n6'),
        '3.3': r(unidad(3), 'n4', 'n5', 'n5u3', 'n6'),
        '3.4': r(unidad(4), 'n4', 'n5', 'n5u4', 'n6'),
        'SECCIÓN 4': NINGUNA,       # Correspondencia de ítems: la calcula el código
        'SECCIÓN 5': r(N3),
        'SECCIÓN 6': r(N3),
    }),
    ('02_u1_lectura.md', CON, '2.1. Unidad 1 - Lectura - Módulo 1 - Interfases.docx', lectura(1)),
    ('03_u1_caso_propuesta_quiz.md', CON, '2.2. Unidad 1 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases.docx',
     caso(1)),
    ('04_u2_lectura.md', CON, '2.3. Unidad 2 - Lectura - Módulo 1 - Interfases.docx', lectura(2)),
    ('05_u2_caso_propuesta_quiz.md', CON, '2.4. Unidad 2 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases.docx',
     caso(2)),
    ('06_u3_lectura.md', CON, '2.5. Unidad 3 - Lectura - Módulo 1 - Interfases.docx', lectura(3)),
    ('07_u3_caso_propuesta_quiz.md', CON, '2.6. Unidad 3 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases.docx',
     caso(3)),
    ('08_u4_lectura.md', CON, '2.7. Unidad 4 - Lectura - Módulo 1 - Interfases.docx', lectura(4)),
    ('09_u4_caso_propuesta_quiz.md', CON, '2.8. Unidad 4 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases.docx',
     caso(4)),
    ('10_formatos_ruta_base.md', CON, '2.9. Formatos de los Productos de la Ruta Base - Módulo 1 - Interfases.docx', {
        'titulo': r(N3, N5U),
        'SECCIÓN 1': r(N3, N5U),
        'SECCIÓN 2': r(etapa(1)),
        'SECCIÓN 3': r(etapa(2), etapa(3)),
        'SECCIÓN 4': r(etapa(3)),
        'SECCIÓN 5': r(etapa(4), N5U),
        'SECCIÓN 6': r(etapa(2), etapa(3)),
        'SECCIÓN 7': r(N3),
    }),
    ('11_ficha_perfil_diagnostico.md', CON, '3. Ficha de Perfil e Instrumento Diagnóstico - Módulo 1 - Interfases.docx', {
        'titulo': r('n1', 'n2', N3, 'n4', 'n5'),
        'SECCIÓN 1': r('n1', 'n2', N3, 'n5'),
        'SECCIÓN 2': r('n1', N3, 'n4', 'n5', N5U),
        'SECCIÓN 3': r('n2'),
        'SECCIÓN 4': r('n2'),
        '4.1': NINGUNA,             # Correspondencia de ítems y dimensiones
        '4.2': r('n2'),
        '4.3': NINGUNA,             # Clave de la parte E
        '4.4': NINGUNA,             # Reglas de construcción de las situaciones
        '4.5': r('n2', 'n5'),
        '4.6': r('n2'),
        'SECCIÓN 5': r('n2', N3, 'n4', 'n5', 'n6'),
    }),
    ('12_proyecto_problema.md', CON, '4.1. Proyecto Integrador - Problema Propuesto - Módulo 1 - Interfases.docx',
     {'titulo': r('n4')}),
    ('13_proyecto_formulario.md', CON, '4.2. Proyecto Integrador - Formulario - Módulo 1 - Interfases.docx',
     {'titulo': r('n4')}),
    ('14_proyecto_rubrica.md', CON, '4.3. Proyecto Integrador - Rúbrica y Pauta de Aplicación - Módulo 1 - Interfases.docx', {
        'titulo': r('n4', 'n5', N5U),
        'SECCIÓN 1': r('n4', 'n5', N5U),   # La rúbrica: el desafío toma sus criterios de logro del nivel «logrado»
        'SECCIÓN 2': r('n4', 'n5'),
        'SECCIÓN 3': r('n4'),
        'SECCIÓN 4': r('n4'),
        '4.3': r('n4', 'n5'),
    }),
    ('15_proyecto_ejemplo.md', CON, '4.4. Proyecto Integrador - Ejemplo y Realimentación - Módulo 1 - Interfases.docx',
     {'titulo': r('n4')}),
    ('16_pdp_articulacion.md', CON, '5. PDP, Apoyos Adaptativos y Articulación - Módulo 1 - Interfases.docx', {
        'titulo': r('n5', N5U, 'n6'),
        'SECCIÓN 1': r('n5', N5U, 'n6'),
        'SECCIÓN 2': r('n5', 'n6'),
        'SECCIÓN 3': r('n5', 'n6'),
        'SECCIÓN 4': r(N5U),
        '4.1': r('n5', N5U),
        'SECCIÓN 5': r('n5'),
        'SECCIÓN 6': r('n6'),
        'SECCIÓN 7': r('n5', N5U),
        '7.1': r('n5'),
        '7.2': r('n5'),
        '7.3': r(N5U),
        '7.4': r(N5U),
        '7.5': r(N5U),
    }),
]

# ---------------------------------------------------------------------------------------------------------------------
# Conversión de Word a Markdown
# ---------------------------------------------------------------------------------------------------------------------

ROTULO = re.compile(r'^(SECCIÓN\s+\d+|PARTE\s+\d+|\d+(?:\.\d+)*|[A-G])(?:\t|\s{2,})(.*)$')


def es_negrita(rpr):
    if rpr is None:
        return False
    b = rpr.find(W + 'b')
    if b is None:
        return False
    return b.get(W + 'val') not in ('0', 'false')


def texto_parrafo(p, con_negrita):
    """Texto de un párrafo; con_negrita envuelve en ** los tramos en negrita."""
    tramos = []
    for run in p.iter(W + 'r'):
        neg = con_negrita and es_negrita(run.find(W + 'rPr'))
        for hijo in run:
            if hijo.tag == W + 't':
                tramos.append([hijo.text or '', neg])
            elif hijo.tag == W + 'tab':
                tramos.append(['\t', neg])
            elif hijo.tag in (W + 'br', W + 'cr'):
                tramos.append(['\n', False])
    unidos = []
    for t, neg in tramos:
        if unidos and unidos[-1][1] == neg:
            unidos[-1][0] += t
        else:
            unidos.append([t, neg])
    salida = ''
    for t, neg in unidos:
        if neg and t.strip():
            izq = t[:len(t) - len(t.lstrip())]
            der = t[len(t.rstrip()):]
            salida += izq + '**' + t.strip() + '**' + der
        else:
            salida += t
    return salida


def estilo(p):
    ppr = p.find(W + 'pPr')
    if ppr is None:
        return ''
    ps = ppr.find(W + 'pStyle')
    return ps.get(W + 'val') if ps is not None else ''


def rotulo_y_titulo(texto):
    """Separa «SECCIÓN 4\tDimensiones» en ('SECCIÓN 4', 'SECCIÓN 4. Dimensiones'); sin rótulo, (texto, texto)."""
    limpio = texto.strip()
    if limpio.startswith('\t'):
        limpio = limpio.lstrip('\t ')
    m = ROTULO.match(texto.strip())
    if m:
        rot = re.sub(r'\s+', ' ', m.group(1))
        resto = re.sub(r'\s+', ' ', m.group(2)).strip()
        sep = ' ' if '.' in rot else '. '
        return rot, (rot + sep + resto) if resto else rot
    limpio = re.sub(r'\s+', ' ', texto).strip()
    return limpio, limpio


def celda_texto(tc):
    partes = []
    for p in tc.findall(W + 'p'):
        t = re.sub(r'[ \t]+', ' ', texto_parrafo(p, False)).strip()
        if t:
            t = re.sub(r'^[•·]\s*', '• ', t)
            partes.append(t)
    return '<br>'.join(partes).replace('|', '\\|')


def tabla_md(tbl):
    filas = []
    for tr in tbl.findall(W + 'tr'):
        fila = []
        for tc in tr.findall(W + 'tc'):
            tcpr = tc.find(W + 'tcPr')
            span = 1
            continua = False
            if tcpr is not None:
                gs = tcpr.find(W + 'gridSpan')
                if gs is not None:
                    span = int(gs.get(W + 'val', '1'))
                vm = tcpr.find(W + 'vMerge')
                if vm is not None and vm.get(W + 'val') in (None, 'continue'):
                    continua = True
            fila.append('' if continua else celda_texto(tc))
            fila.extend([''] * (span - 1))
        filas.append(fila)
    filas = [f for f in filas if any(c.strip() for c in f)]
    if not filas:
        return []
    # Recuadros (una sola celda con texto por fila): van como párrafos.
    if all(sum(1 for c in f if c.strip()) == 1 for f in filas):
        lineas = []
        for f in filas:
            c = next(c for c in f if c.strip())
            lineas.append(c.replace('<br>', '\n').replace('\\|', '|'))
            lineas.append('')
        return lineas
    ancho = max(len(f) for f in filas)
    lineas = []
    for i, f in enumerate(filas):
        f = f + [''] * (ancho - len(f))
        lineas.append('| ' + ' | '.join(f) + ' |')
        if i == 0:
            lineas.append('|' + '|'.join([' --- '] * ancho) + '|')
    lineas.append('')
    return lineas


def convertir(ruta_docx, nombre, rutas):
    cuerpo = ET.fromstring(zipfile.ZipFile(ruta_docx).read('word/document.xml')).find(W + 'body')
    usadas = set()

    def marca(clave):
        if clave in rutas:
            usadas.add(clave)
            return ' {ruta: ' + ' '.join(rutas[clave]) + '}'
        return ''

    lineas = ['# ' + nombre + marca('titulo'), '']
    for el in cuerpo:
        if el.tag == W + 'tbl':
            lineas.extend(tabla_md(el))
            continue
        if el.tag != W + 'p':
            continue
        est = estilo(el)
        crudo = texto_parrafo(el, est not in ('Heading1', 'Heading3'))
        if not crudo.strip():
            continue
        llano = texto_parrafo(el, False)
        # Algunos títulos de sección vienen sin estilo, con tabulación o con tres o más espacios tras el rótulo
        # («SECCIÓN 1   Rúbrica» en 4.3, «5   Rúbrica de evaluación» en 4.1). Un párrafo numerado («5.  No penaliza…»)
        # no entra: su rótulo lleva punto.
        sin_estilo_titulo = not est and re.match(r'^(SECCIÓN\s+\d+|PARTE\s+\d+|\d+)(\t|\s{3,})\S.{0,70}$', llano.strip())
        if est == 'Heading1' or sin_estilo_titulo:
            rot, tit = rotulo_y_titulo(llano)
            lineas.extend(['## ' + tit + marca(rot), ''])
        elif est == 'Heading3':
            rot, tit = rotulo_y_titulo(llano)
            lineas.extend(['### ' + tit + marca(rot), ''])
        else:
            t = crudo.replace('\t', ' ')
            t = re.sub(r'^\s*[•·]\s*', '- ', t)
            t = re.sub(r'^(\d+)\.\s{2,}', r'\1. ', t)
            t = re.sub(r'[ ]{2,}', ' ', t).rstrip()
            lineas.extend([t, ''])
    texto = '\n'.join(lineas)
    texto = re.sub(r'\n{3,}', '\n\n', texto).strip() + '\n'
    faltan = sorted(set(rutas) - usadas)
    return texto, faltan


def main():
    raiz = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
    ap = argparse.ArgumentParser(description=__doc__.split('\n\n')[0])
    ap.add_argument('--entrada', default=os.path.join(raiz, 'Documentos Cliente'))
    ap.add_argument('--salida', default=os.path.join(raiz, 'deploy', 'libreria_nucleo'))
    args = ap.parse_args()
    os.makedirs(args.salida, exist_ok=True)
    errores = 0
    for archivo, carpeta, docx, rutas in DOCUMENTOS:
        ruta = os.path.join(args.entrada, carpeta, docx)
        if not os.path.isfile(ruta):
            print('FALTA el documento del cliente: ' + ruta)
            errores += 1
            continue
        nombre = docx[:-5]
        texto, faltan = convertir(ruta, nombre, rutas)
        if faltan:
            print('AVISO %s: el reparto nombra apartados que no están en el documento: %s' % (archivo, ', '.join(faltan)))
            errores += 1
        with open(os.path.join(args.salida, archivo), 'w', encoding='utf-8', newline='\n') as f:
            f.write(texto)
        print('%-32s %7d caracteres  %s' % (archivo, len(texto), nombre))
    if errores:
        sys.exit(1)


if __name__ == '__main__':
    main()
