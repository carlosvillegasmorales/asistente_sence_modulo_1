#!/usr/bin/env python3
"""Genera classes/nucleo_unidades.php con las cuatro unidades de la ruta formativa base del Módulo 1 «Núcleo del Ecosistema»,
textuales, desde el Word del cliente «1. Matriz de Consistencia de las Cuatro Unidades - Módulo 1 - Interfases.docx»:
nombre, aprendizaje esperado y criterios de cada unidad (sección 3) y la correspondencia de las tareas del caso y los ítems
del quiz con cada criterio (sección 6.1).

El aprendizaje esperado y los criterios son fijos (prompt maestro, REGLA 2): la plataforma los muestra en el encabezado de
cada página de la ruta y se los entrega al asistente tal cual.

Controles: cuatro unidades, tres criterios por unidad, tareas 1 a 4 y quiz 1 a 10 repartidos 3-4-3 entre los criterios.

Uso, desde la raíz del repositorio:
    python tools/libreria/generar_unidades_nucleo.py
"""
import hashlib
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import generar_instrumento_nucleo as ins  # noqa: E402
import generar_libreria_nucleo as lib  # noqa: E402

RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
DOCX = os.path.join(RAIZ, 'Documentos Cliente', 'Conocimiento',
                    '1. Matriz de Consistencia de las Cuatro Unidades - Módulo 1 - Interfases.docx')
SALIDA = os.path.join(RAIZ, 'moodle', 'public', 'local', 'chatbot', 'classes', 'nucleo_unidades.php')


def numeros(texto):
    return [int(x) for x in re.findall(r'\d+', texto)]


def reparto(celda):
    """«1.1: 1 · 1.2: 2 y 3 · 1.3: 4» => {'1.1': [1], '1.2': [2, 3], '1.3': [4]}."""
    salida = {}
    for parte in celda.split('·'):
        m = re.match(r'\s*(\d\.\d):\s*(.+)', parte)
        if m:
            salida[m.group(1)] = numeros(m.group(2))
    return salida


def main():
    md, _ = lib.convertir(DOCX, 'matriz', {})
    s = ins.secciones(md)
    unidades = {}
    for u in range(1, 5):
        titulo, cuerpo = s['3.%d' % u]
        nombre = ins.limpio(titulo.split('·', 1)[1])
        criterios, ae = {}, ''
        for f in ins.filas(cuerpo)[1:]:
            if f[0] == 'AE %d' % u:
                ae = ins.limpio(f[1])
            elif re.match(r'%d\.\d$' % u, f[0]):
                criterios[f[0]] = ins.limpio(f[1])
        unidades[u] = {'nombre': nombre, 'ae': ae, 'criterios': criterios}
    for f in ins.filas(s['6.1'][1])[1:]:
        u = int(f[0].split('.')[0])
        unidades[u]['documentos'] = ins.limpio(f[1])
        unidades[u]['tareas'] = reparto(f[2])
        unidades[u]['quiz'] = reparto(f[3])

    errores = []
    for u, x in unidades.items():
        claves = ['%d.%d' % (u, k) for k in (1, 2, 3)]
        if not x['ae'] or list(x['criterios']) != claves:
            errores.append('unidad %d: aprendizaje esperado o criterios incompletos' % u)
        if sorted(n for v in x.get('tareas', {}).values() for n in v) != [1, 2, 3, 4] or list(x.get('tareas', {})) != claves:
            errores.append('unidad %d: las tareas del caso no son 1 a 4 por criterio' % u)
        quiz = x.get('quiz', {})
        if sorted(n for v in quiz.values() for n in v) != list(range(1, 11)) or [len(quiz.get(k, [])) for k in claves] != [3, 4, 3]:
            errores.append('unidad %d: el quiz no reparte 1 a 10 en 3-4-3' % u)
    if errores:
        sys.exit('La matriz no es coherente:\n' + '\n'.join(errores))

    huella = hashlib.sha1(repr(unidades).encode('utf-8')).hexdigest()[:12]
    salida = ['<?php', 'namespace local_chatbot;', '', "defined('MOODLE_INTERNAL') || die();", '', '/**',
              ' * Las cuatro unidades de la ruta formativa base del Modulo 1 «Nucleo del Ecosistema» (matriz de consistencia,',
              ' * secciones 3 y 6.1), textuales. ARCHIVO GENERADO por tools/libreria/generar_unidades_nucleo.py desde el Word del',
              ' * cliente: no editarlo a mano. El aprendizaje esperado y los criterios son fijos (prompt maestro, REGLA 2).',
              ' */', 'class nucleo_unidades {', '',
              '    /** @var string Huella de las unidades (cambia si cambia el Word). */', "    const HUELLA = '%s';" % huella, '',
              '    /** @var array unidad => nombre, ae, criterios (codigo => texto), documentos, tareas y quiz (codigo => numeros). */',
              '    const UNIDADES = %s;' % ins.php(unidades), '}', '']
    with open(SALIDA, 'w', encoding='utf-8', newline='\n') as f:
        f.write('\n'.join(salida))
    print('4 unidades, 3 criterios cada una, tareas 1-4 y quiz 1-10 (3-4-3); controles conformes. Huella', huella)
    print('->', os.path.relpath(SALIDA, RAIZ))


if __name__ == '__main__':
    main()
