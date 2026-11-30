#!/usr/bin/env python3
"""Genera classes/nucleo_prompt.php con el prompt maestro del asistente del Módulo 1 «Núcleo del Ecosistema de Aprendizaje
Adaptativo para Personas Facilitadoras», textual, desde el Word del cliente:
«Documentos Cliente/Especificaciones Modulo 1/6. Prompt Maestro - Asistente de Desarrollo Profesional - Módulo 1 - Interfases.docx».

El prompt queda dividido en bloques por sus títulos (REGLAS DE GOBERNANZA, PESTAÑA 1…, FORMULARIO DE AJUSTES…), para que cada
pedido lleve las reglas comunes y solo la sección de su pestaña (classes/nucleo_asistente.php). El texto no se toca: si el
cliente cambia el Word, se vuelve a correr este script y cli/verificar_nucleo_fase1.php revisa que los bloques sigan ahí.

Uso, desde la raíz del repositorio:
    python tools/libreria/generar_prompt_nucleo.py
"""
import hashlib
import html
import os
import re
import sys
import zipfile

RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
DOCX = os.path.join(RAIZ, 'Documentos Cliente', 'Especificaciones Modulo 1',
                    '6. Prompt Maestro - Asistente de Desarrollo Profesional - Módulo 1 - Interfases.docx')
SALIDA = os.path.join(RAIZ, 'moodle', 'public', 'local', 'chatbot', 'classes', 'nucleo_prompt.php')

# Titulo del Word (en mayusculas, al comienzo de la linea) => clave del bloque.
TITULOS = [
    ('DOCUMENTOS DE CONOCIMIENTO', 'documentos'),
    ('ESTRUCTURA DEL PROCESO', 'estructura'),
    ('MODO DE INTERACCIÓN', 'interaccion'),
    ('REGLAS DE GOBERNANZA', 'gobernanza'),
    ('REGLAS DE ECONOMÍA', 'economia'),
    ('FORMATO COMÚN DE LAS PÁGINAS', 'formato'),
    ('PESTAÑA 1.', 'p1'),
    ('PESTAÑA 2.', 'p2'),
    ('PESTAÑA 3.', 'p3'),
    ('PESTAÑA 4.', 'p4'),
    ('PESTAÑA 5.', 'p5'),
    ('PESTAÑA 6.', 'p6'),
    ('FORMULARIO DE AJUSTES', 'ajustes'),
    ('CONTROL DE CALIDAD INTERNO', 'calidad'),
    ('REGISTRO PARA EL DASHBOARD', 'registro'),
    ('INICIO OPERATIVO', 'inicio'),
]


def parrafos(ruta):
    x = zipfile.ZipFile(ruta).read('word/document.xml').decode('utf-8')
    salida = []
    for p in re.findall(r'<w:p[ >].*?</w:p>', x, re.S):
        t = ''.join(m.group(1) if m.group(1) is not None else '\t'
                    for m in re.finditer(r'<w:t[^>]*>([^<]*)</w:t>|<w:tab/>', p))
        t = html.unescape(t).replace('\t', ' ')
        t = re.sub(r'^\s*[•·]\s*', '- ', t)
        t = re.sub(r'[ ]{2,}', ' ', t).strip()
        if t:
            salida.append(t)
    return salida


def bloques(lineas):
    # Las tres primeras lineas son el encabezado del documento (paso, titulo e indicacion de uso), no el prompt.
    inicio = next(i for i, l in enumerate(lineas) if l.startswith('Eres el Asistente'))
    actual = 'rol'
    salida = {'rol': []}
    for linea in lineas[inicio:]:
        clave = next((k for t, k in TITULOS if linea.startswith(t)), None)
        if clave:
            actual = clave
            salida[actual] = [linea]
        else:
            salida[actual].append(linea)
    return {k: '\n'.join(v) for k, v in salida.items()}


def main():
    if not os.path.isfile(DOCX):
        print('FALTA el prompt maestro del cliente: ' + DOCX)
        sys.exit(1)
    b = bloques(parrafos(DOCX))
    faltan = [k for _, k in TITULOS if k not in b]
    if faltan:
        print('El Word no tiene estos bloques: ' + ', '.join(faltan))
        sys.exit(1)
    huella = hashlib.sha1('\n\n'.join(b[k] for k in ['rol'] + [k for _, k in TITULOS]).encode('utf-8')).hexdigest()[:12]
    php = ['<?php', 'namespace local_chatbot;', '', "defined('MOODLE_INTERNAL') || die();", '', '/**',
           ' * Prompt maestro del Asistente de desarrollo profesional del Modulo 1 «Nucleo del Ecosistema», textual, dividido en',
           ' * bloques. ARCHIVO GENERADO por tools/libreria/generar_prompt_nucleo.py desde el Word del cliente (documento 6):',
           ' * no editarlo a mano; si el cliente cambia el prompt, se vuelve a generar.',
           ' */', 'class nucleo_prompt {', '',
           '    /** @var string Huella del texto del prompt maestro (cambia si cambia el Word). */',
           "    const HUELLA = '%s';" % huella, '',
           '    /** @var string[] Bloques del prompt maestro: rol, documentos, estructura, interaccion, gobernanza, economia,',
           '     * formato, p1 a p6 (una por pestana), ajustes, calidad, registro e inicio. */',
           '    const BLOQUES = [']
    for k in ['rol'] + [k for _, k in TITULOS]:
        texto = b[k].replace('\\', '\\\\').replace("'", "\\'")
        php.append("        '%s' => '%s'," % (k, texto.replace('\n', "'\n            . \"\\n\" . '")))
    php += ['    ];', '}', '']
    with open(SALIDA, 'w', encoding='utf-8', newline='\n') as f:
        f.write('\n'.join(php))
    for k in ['rol'] + [k for _, k in TITULOS]:
        print('%-12s %6d caracteres' % (k, len(b[k])))
    print('huella', huella, '->', os.path.relpath(SALIDA, RAIZ))


if __name__ == '__main__':
    main()
