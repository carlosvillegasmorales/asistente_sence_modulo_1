#!/usr/bin/env python3
"""Genera classes/nucleo_proyecto_doc.php con los textos del proyecto integrador del Módulo 1 «Núcleo del Ecosistema»,
textuales, desde los Word del cliente:

- «4.1. Proyecto Integrador - Problema Propuesto»: contexto (con sus seis espacios entre corchetes), objetivo, actividades A a F
  y condiciones de entrega. La plataforma completa los espacios con la ficha de perfil (sección 6 del documento) y no cambia
  lo demás.
- «4.2. Proyecto Integrador - Formulario»: introducción y, por componente (A a G), título, instrucción, apoyo, tablas (con lo
  que va entre corchetes como ayuda de cada espacio) y párrafos.
- «4.3. Proyecto Integrador - Rúbrica y Pauta de Aplicación»: la rúbrica de siete criterios y cuatro niveles (sección 1) y los
  indicadores y la dimensión del diagnóstico de cada criterio (sección 2).

Controles: seis espacios en el contexto, actividades A a F, cuatro condiciones de entrega, componentes A a G con sus tablas,
siete criterios con cuatro niveles, la rúbrica del 4.1 (sección 5) igual a la del 4.3 (sección 1) y dimensiones D1 a D8.

Uso, desde la raíz del repositorio:
    python tools/libreria/generar_proyecto_nucleo.py
"""
import hashlib
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import generar_instrumento_nucleo as ins  # noqa: E402
import generar_libreria_nucleo as lib  # noqa: E402

RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
CON = os.path.join(RAIZ, 'Documentos Cliente', 'Conocimiento')
DOCS = {
    'problema': '4.1. Proyecto Integrador - Problema Propuesto - Módulo 1 - Interfases.docx',
    'formulario': '4.2. Proyecto Integrador - Formulario - Módulo 1 - Interfases.docx',
    'rubrica': '4.3. Proyecto Integrador - Rúbrica y Pauta de Aplicación - Módulo 1 - Interfases.docx',
}
SALIDA = os.path.join(RAIZ, 'moodle', 'public', 'local', 'chatbot', 'classes', 'nucleo_proyecto_doc.php')
ESPACIOS = ['nombre del curso de aplicación', 'modalidad', 'descripción del grupo participante', 'tipo de institución',
            'sector y especialidad', 'institución o empresa']


def unir_filas(md):
    """Une las filas de tabla partidas por un salto de línea dentro de una celda («1. Contexto y referente\\n(...)»)."""
    salida = []
    for linea in md.splitlines():
        if salida and salida[-1].startswith('|') and not salida[-1].rstrip().endswith('|'):
            salida[-1] += '\n' + linea
        else:
            salida.append(linea)
    return '\n'.join(salida)


def secciones2(md):
    """Texto de cada apartado ## por su título."""
    return {m.group(1).strip(): m.group(2).strip()
            for m in re.finditer(r'^## ([^\n]*)\n(.*?)(?=^## |\Z)', md, re.S | re.M)}


def parrafos(texto):
    return [p.strip() for p in re.split(r'\n\s*\n', texto) if p.strip() and not p.strip().startswith('|')]


def tablas(texto):
    """Tablas de un texto: lista de listas de filas (celdas limpias, con saltos de línea internos)."""
    salida, actual = [], []
    for bloque in re.split(r'\n\s*\n', texto):
        if bloque.strip().startswith('|'):
            filas = []
            for l in unir_filas(bloque).split('\n|'):
                l = l if l.startswith('|') else '|' + l
                if re.match(r'^\|\s*-', l):
                    continue
                celdas = [c.strip() for c in re.split(r'(?<!\\)\|', l.strip())[1:-1]]
                filas.append([ins.limpio(c) for c in celdas])
            salida.append(filas)
    return salida


def sin_corchetes(t):
    t = t.strip()
    return t[1:-1].strip() if t.startswith('[') and t.endswith(']') else t


def negrita_fuera(t):
    return re.sub(r'\*\*', '', t).strip()


def problema(md):
    s = secciones2(md)
    titulo = next(p for p in parrafos(md.split('## 1.')[0]) if p.startswith('Rediseño'))
    ctx = parrafos(s['1. Contexto'])
    vinetas = [negrita_fuera(p).lstrip('•').strip() for p in ctx if p.startswith('**•**')]
    otros = [p for p in ctx if not p.startswith('**•**')]
    act_txt = s['3. Actividades por desarrollar']
    actividades = {}
    for m in re.finditer(r'^### ([A-F])\. ([^\n]*)\n(.*?)(?=^### |\Z)', act_txt, re.S | re.M):
        items = {}
        for p in parrafos(m.group(3)):
            mm = re.match(r'\*\*([a-z])\)\*\*\s*(.+)', p, re.S)
            if mm:
                items[mm.group(1)] = mm.group(2).strip()
        actividades[m.group(1)] = {'titulo': m.group(2).strip(), 'items': items}
    entrega = {}
    for p in parrafos(s['4. Entrega y desarrollo']):
        mm = re.match(r'\*\*(\d)\.\*\*\s*(.+)', p, re.S)
        if mm:
            entrega[int(mm.group(1))] = mm.group(2).strip()
    return {
        'titulo': titulo,
        'contexto': otros[0], 'encargo': otros[1], 'intro': otros[2], 'vinetas': vinetas,
        'objetivo': parrafos(s['2. Objetivo'])[0],
        'actividades_intro': parrafos(act_txt.split('###')[0])[0],
        'actividades': actividades,
        'entrega': entrega,
    }, tablas(s['5. Rúbrica de evaluación'])[0]


def rubrica(md):
    s = secciones2(md)
    t1 = tablas(next(v for k, v in s.items() if k.startswith('SECCIÓN 1')))[0]
    t2 = tablas(next(v for k, v in s.items() if k.startswith('SECCIÓN 2')))[0]
    salida = {}
    for f in t1[1:]:
        m = re.match(r'(\d)\. ([^\n(]+?)\s*\n?\((.*?)\)$', f[0], re.S)
        n = int(m.group(1))
        salida[n] = {'nombre': m.group(2).strip(), 'ubicacion': m.group(3).strip(),
                     'componente': re.search(r'componente ([A-G])', m.group(3)).group(1),
                     'niveles': {4: f[1], 3: f[2], 2: f[3], 1: f[4]}}
    for f in t2[1:]:
        n = int(f[0].split('.')[0])
        salida[n]['indicadores'] = [x.strip(' •') for x in re.split(r'\n?•', f[1]) if x.strip(' •')]
        salida[n]['dimensiones'] = [d.strip() for d in f[2].split(',')]
    return salida, t1


def formulario(md):
    s = secciones2(md)
    intro = next(p for p in parrafos(md.split('\n## ')[0]) if p.startswith('Complete'))
    comps = {}
    for titulo, cuerpo in s.items():
        m = re.match(r'([A-G])\. (.+)', titulo)
        if not m:
            continue
        ps = parrafos(cuerpo)
        instruccion = next((p.split(':', 1)[1].strip() for p in ps if p.startswith('Instrucción:')), '')
        apoyo = next((negrita_fuera(p).split(':', 1)[1].strip() for p in ps if p.startswith('**Apoyo:**')), '')
        resto = [sin_corchetes(p) for p in ps if not p.startswith('Instrucción:') and not p.startswith('**Apoyo:**')]
        tbs = [[[sin_corchetes(c) for c in f] for f in t] for t in tablas(cuerpo)]
        comps[m.group(1)] = {'titulo': m.group(2).strip(), 'instruccion': instruccion, 'apoyo': apoyo, 'tablas': tbs,
                             'parrafos': resto}
    return {'intro': intro, 'componentes': comps}


def main():
    md = {k: unir_filas(lib.convertir(os.path.join(CON, v), k, {})[0]) for k, v in DOCS.items()}
    prob, rub41 = problema(md['problema'])
    rub, rub43 = rubrica(md['rubrica'])
    form = formulario(md['formulario'])

    errores = []
    plantilla = prob['contexto'] + ' ' + prob['encargo']
    if re.findall(r'\[([^\]]+)\]', plantilla) != ESPACIOS:
        errores.append('el contexto no trae los seis espacios esperados: %s' % re.findall(r'\[([^\]]+)\]', plantilla))
    if list(prob['actividades']) != list('ABCDEF') or [len(x['items']) for x in prob['actividades'].values()] != [2, 2, 2, 2, 3, 2]:
        errores.append('actividades A a F incompletas')
    if sorted(prob['entrega']) != [1, 2, 3, 4] or len(prob['vinetas']) != 5:
        errores.append('entrega o viñetas del encargo incompletas')
    if sorted(rub) != list(range(1, 8)) or any(len(x['niveles']) != 4 or not all(x['niveles'].values()) for x in rub.values()):
        errores.append('la rúbrica no tiene siete criterios con cuatro niveles')
    if [x['componente'] for x in rub.values()] != list('ABCDEEF'):
        errores.append('componentes de la rúbrica distintos de A, B, C, D, E, E, F')
    for a, b in zip(rub41[1:], rub43[1:]):
        if a[1:] != b[1:]:
            errores.append('la rúbrica del 4.1 (sección 5) no es igual a la del 4.3 (sección 1) en el criterio %s' % a[0][:2])
    dims = sorted({d for x in rub.values() for d in x.get('dimensiones', [])})
    if dims != ['D%d' % i for i in range(1, 9)]:
        errores.append('las dimensiones de la rúbrica no cubren D1 a D8: %s' % dims)
    tb = {k: [len(t) for t in v['tablas']] for k, v in form['componentes'].items()}
    esperado = {'A': [8], 'B': [6, 5], 'C': [5], 'D': [3, 2], 'E': [4, 4], 'F': [4], 'G': [8, 1]}
    if tb != esperado:
        errores.append('tablas del formulario distintas de lo esperado: %s' % tb)
    if errores:
        sys.exit('Los documentos del proyecto no son coherentes:\n' + '\n'.join(errores))

    datos = {'problema': prob, 'rubrica': rub, 'formulario': form}
    huella = hashlib.sha1(repr(datos).encode('utf-8')).hexdigest()[:12]

    def const(nombre, doc, valor):
        return ['    /** @var array %s */' % doc, '    const %s = %s;' % (nombre, ins.php(valor)), '']

    salida = ['<?php', 'namespace local_chatbot;', '', "defined('MOODLE_INTERNAL') || die();", '', '/**',
              ' * Textos del proyecto integrador del Modulo 1 «Nucleo del Ecosistema» (pestana 4), textuales: problema propuesto',
              ' * (documento 4.1), formulario (4.2) y rubrica con sus indicadores y dimensiones (4.3, secciones 1 y 2). ARCHIVO',
              ' * GENERADO por tools/libreria/generar_proyecto_nucleo.py desde los Word del cliente: no editarlo a mano.',
              ' */', 'class nucleo_proyecto_doc {', '',
              '    /** @var string Huella de los textos (cambia si cambian los Word). */', "    const HUELLA = '%s';" % huella, '']
    salida += const('PROBLEMA', 'Problema propuesto: titulo, contexto y encargo (con los espacios entre corchetes), intro y viñetas del encargo,'
                    ' objetivo, actividades A a F y entrega 1 a 4.', prob)
    salida += const('RUBRICA', 'Criterio 1 a 7 => nombre, ubicacion, componente, niveles (4 a 1), indicadores y dimensiones.', rub)
    salida += const('FORMULARIO', 'Formulario: intro y, por componente A a G, titulo, instruccion, apoyo, tablas y parrafos.', form)
    salida += ['}', '']
    with open(SALIDA, 'w', encoding='utf-8', newline='\n') as f:
        f.write('\n'.join(salida))
    print('Problema (6 espacios, actividades A-F, entrega 1-4), formulario A-G y rúbrica 7x4 con D1-D8; controles conformes.'
          ' Huella', huella)
    print('->', os.path.relpath(SALIDA, RAIZ))


if __name__ == '__main__':
    main()
