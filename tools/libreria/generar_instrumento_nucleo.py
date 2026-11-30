#!/usr/bin/env python3
"""Genera classes/nucleo_instrumento.php con el instrumento diagnóstico del Módulo 1 «Núcleo del Ecosistema», textual, desde el
Word del cliente «3. Ficha de Perfil e Instrumento Diagnóstico - Módulo 1 - Interfases.docx» (sección 3 y sección 4).

Lleva: la presentación (3.1), los 35 ítems de las partes A a D con su dimensión, las tres preguntas opcionales, las ocho
situaciones de la parte E con sus alternativas, la clave de la parte E (4.3), la parte F, la pregunta final y los nombres de
las dimensiones (4.1). La clave vive en el código: el asistente recibe los niveles ya calculados y no la ve.

Controles: la dimensión de cada ítem en las tablas de la sección 3 debe coincidir con la correspondencia de la sección 4.1, y
la situación de cada dimensión, con la clave. Si no coinciden, no genera nada.

Uso, desde la raíz del repositorio:
    python tools/libreria/generar_instrumento_nucleo.py
"""
import hashlib
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import generar_libreria_nucleo as lib  # noqa: E402

RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
DOCX = os.path.join(RAIZ, 'Documentos Cliente', 'Conocimiento',
                    '3. Ficha de Perfil e Instrumento Diagnóstico - Módulo 1 - Interfases.docx')
SALIDA = os.path.join(RAIZ, 'moodle', 'public', 'local', 'chatbot', 'classes', 'nucleo_instrumento.php')


def secciones(md):
    """Texto de cada apartado ### N.N, por su número."""
    salida = {}
    for m in re.finditer(r'^### (\d+\.\d+) ([^\n]*)\n(.*?)(?=^#{2,3} |\Z)', md, re.S | re.M):
        salida[m.group(1)] = (m.group(2).strip(), m.group(3).strip())
    return salida


def filas(texto):
    return [[c.strip() for c in l.strip().strip('|').split('|')] for l in texto.splitlines()
            if l.startswith('|') and not re.match(r'^\|\s*-', l)]


def php(v, sangria=8):
    if isinstance(v, dict):
        pad = ' ' * sangria
        partes = [pad + php(k) + ' => ' + php(x, sangria + 4) + ',' for k, x in v.items()]
        return '[\n' + '\n'.join(partes) + '\n' + ' ' * (sangria - 4) + ']'
    if isinstance(v, list):
        return '[' + ', '.join(php(x, sangria) for x in v) + ']'
    if isinstance(v, int):
        return str(v)
    return "'" + str(v).replace('\\', '\\\\').replace("'", "\\'") + "'"


def limpio(t):
    return re.sub(r'\*\*', '', t).replace('<br>', ' ').replace('\\|', '|').strip()


def main():
    md, _ = lib.convertir(DOCX, 'instrumento', {})
    s = secciones(md)
    # Presentacion e instrucciones (3.1).
    presentacion = [limpio(l) for l in s['3.1'][1].split('\n\n') if l.strip()]
    # Partes A a D (3.2 a 3.5): items con su dimension y la pregunta opcional.
    partes, items = {}, {}
    for num, letra in [('3.2', 'A'), ('3.3', 'B'), ('3.4', 'C'), ('3.5', 'D')]:
        titulo, cuerpo = s[num]
        opcional = re.search(r'\*\*Pregunta opcional:\*\*\s*(.+)', cuerpo)
        partes[letra] = {'titulo': limpio(titulo.split('·', 1)[1]), 'pregunta': limpio(opcional.group(1)) if opcional else ''}
        for f in filas(cuerpo)[1:]:
            items[int(f[0])] = {'texto': limpio(f[1]), 'dimension': f[2], 'parte': letra}
    if sorted(items) != list(range(1, 36)):
        sys.exit('Los ítems no son 1 a 35: %s' % sorted(items))
    # Parte E (3.6): situaciones y alternativas.
    situaciones = {}
    cuerpo = s['3.6'][1]
    instr_e = limpio(cuerpo.split('\n\n')[0])
    for m in re.finditer(r'\*\*(S\d)\*\*\s*(.*?)\n\n\*\*a\)\*\*\s*(.*?)\n\n\*\*b\)\*\*\s*(.*?)\n\n\*\*c\)\*\*\s*(.*?)\n\n'
                         r'\*\*d\)\*\*\s*(.*?)(?=\n\n\*\*S\d\*\*|\Z)', cuerpo, re.S):
        situaciones[m.group(1)] = {'enunciado': limpio(m.group(2)), 'alternativas': {
            'a': limpio(m.group(3)), 'b': limpio(m.group(4)), 'c': limpio(m.group(5)), 'd': limpio(m.group(6))}}
    if sorted(situaciones) != ['S%d' % i for i in range(1, 9)]:
        sys.exit('Las situaciones no son S1 a S8: %s' % sorted(situaciones))
    # Parte F (3.7) y pregunta final (3.8).
    instr_f = limpio(s['3.7'][1].split('\n\n')[0])
    final = limpio(s['3.8'][1])
    # Correspondencia (4.1): dimension => items, situacion y unidad.
    dimensiones, correspondencia = {}, {}
    for f in filas(s['4.1'][1])[1:]:
        m = re.match(r'(D\d)\.\s*(.+)', limpio(f[0]))
        dimensiones[m.group(1)] = m.group(2)
        correspondencia[m.group(1)] = {'items': [int(x) for x in re.findall(r'\d+', f[1])], 'situacion': f[2], 'unidad': int(f[3])}
    # Clave (4.3).
    clave = {}
    for f in filas(s['4.3'][1])[1:]:
        if re.match(r'S\d$', f[0]) and len(f) >= 5 and re.match(r'D\d$', f[1]):
            pts = {}
            for puntos, col in [(2, f[2]), (1, f[3]), (0, f[4])]:
                for letra in re.findall(r'[a-d]', col):
                    pts[letra] = puntos
            if sorted(pts) != ['a', 'b', 'c', 'd'] or sorted(pts.values()) != [0, 0, 1, 2]:
                sys.exit('Clave mal formada en %s: %s' % (f[0], f))
            clave[f[0]] = {'dimension': f[1], 'puntos': pts}

    # Controles cruzados.
    errores = []
    for d, c in correspondencia.items():
        de_tablas = sorted(n for n, it in items.items() if it['dimension'] == d)
        if de_tablas != sorted(c['items']):
            errores.append('%s: ítems en las tablas %s y en la correspondencia %s' % (d, de_tablas, c['items']))
        if clave.get(c['situacion'], {}).get('dimension') != d:
            errores.append('%s: la situación %s no está en la clave con esa dimensión' % (d, c['situacion']))
    if errores or len(dimensiones) != 8 or len(clave) != 8:
        sys.exit('El documento no es coherente:\n' + '\n'.join(errores))

    datos = {'PRESENTACION': presentacion, 'PARTES': partes, 'ITEMS': items, 'INSTRUCCION_E': instr_e,
             'SITUACIONES': situaciones, 'INSTRUCCION_F': instr_f, 'PREGUNTA_FINAL': final, 'DIMENSIONES': dimensiones,
             'CORRESPONDENCIA': correspondencia, 'CLAVE': clave}
    huella = hashlib.sha1(repr(datos).encode('utf-8')).hexdigest()[:12]
    salida = ['<?php', 'namespace local_chatbot;', '', "defined('MOODLE_INTERNAL') || die();", '', '/**',
              ' * Instrumento diagnostico del Modulo 1 «Nucleo del Ecosistema» (documento 3, secciones 3 y 4), textual. ARCHIVO GENERADO',
              ' * por tools/libreria/generar_instrumento_nucleo.py desde el Word del cliente: no editarlo a mano. La clave de la parte E',
              ' * vive aqui (los niveles los calcula nucleo_diagnostico); el asistente no la recibe.',
              ' */', 'class nucleo_instrumento {', '',
              '    /** @var string Huella del instrumento (cambia si cambia el Word): se guarda con cada diagnostico. */',
              "    const HUELLA = '%s';" % huella, '']
    for nombre, valor in datos.items():
        salida.append('    const %s = %s;' % (nombre, php(valor)))
        salida.append('')
    salida += ['}', '']
    with open(SALIDA, 'w', encoding='utf-8', newline='\n') as f:
        f.write('\n'.join(salida))
    print('35 ítems, 8 situaciones, clave de 8, 8 dimensiones; controles cruzados conformes. Huella', huella)
    print('->', os.path.relpath(SALIDA, RAIZ))


if __name__ == '__main__':
    main()
