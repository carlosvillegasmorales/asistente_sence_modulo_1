#!/usr/bin/env python3
"""Genera deploy/libreria_nucleo/17_perfil_chilevalora.md con el perfil ocupacional ChileValora «Instructor(a) / Facilitador(a)
de capacitación» (P-8549-2320-001-V02), referente ocupacional del Módulo 1 «Núcleo del Ecosistema» (Arquitectura, sección 1:
«perfil ChileValora de la persona facilitadora, con tres unidades de competencia»), textual, desde el PDF del cliente
«17.Perfil_Facilitador(a)_Aprendizajes.pdf».

Reparto (Arquitectura, sección 5: cada unidad de la ruta base se ancla en una unidad de competencia):
- ficha del perfil → las etapas de las cuatro unidades y los apoyos del PDP;
- UCL «Planificar la acción formativa» → unidad 1 (n3u1e1 a n3u1e4) y sus apoyos (n5u1);
- UCL «Facilitar el proceso de enseñanza-aprendizaje» → unidad 2 (n3u2e*) y n5u2;
- UCL «Evaluar competencias adquiridas» → unidad 3 (n3u3e*) y n5u3;
- competencias transversales (mejora continua) → unidad 4 (n3u4e*) y n5u4.

Controles: tres unidades de competencia con sus códigos, actividades clave numeradas con sus criterios de desempeño y las seis
competencias transversales.

Uso, desde la raíz del repositorio (requiere pypdf):
    python tools/libreria/generar_perfil_nucleo.py [--pdf RUTA]
"""
import argparse
import os
import re
import sys

from pypdf import PdfReader

RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
PDF = os.path.join(RAIZ, 'docs', 'Dashboar y otros', '17.Perfil_Facilitador(a)_Aprendizajes.pdf')
SALIDA = os.path.join(RAIZ, 'deploy', 'libreria_nucleo', '17_perfil_chilevalora.md')
TITULO = '17. Perfil Facilitador(a) Aprendizajes - ChileValora'


def etapas(u):
    return ' '.join('n3u%de%d' % (u, e) for e in range(1, 5))


RUTA_FICHA = ' '.join(etapas(u) for u in range(1, 5)) + ' n5 n5u1 n5u2 n5u3 n5u4'
RUTA_UCL = {1: etapas(1) + ' n5u1', 2: etapas(2) + ' n5u2', 3: etapas(3) + ' n5u3'}
RUTA_TRANSVERSALES = etapas(4) + ' n5u4'


def limpio(t):
    return re.sub(r'\s+', ' ', t).strip()


def frase(t):
    """MAYÚSCULAS del PDF a frase con mayúscula inicial (solo para títulos y nombres, no para los criterios)."""
    t = limpio(t).lower()
    return t[:1].upper() + t[1:]


def main():
    ap = argparse.ArgumentParser(description=__doc__.split('\n\n')[0])
    ap.add_argument('--pdf', default=PDF)
    ap.add_argument('--salida', default=SALIDA)
    args = ap.parse_args()
    texto = '\n'.join((p.extract_text() or '') for p in PdfReader(args.pdf).pages)
    texto = re.sub(r'www\.chilevalora\.cl página \d+\s*\nFECHA DE EMISIÓN:[^\n]*\n', '', texto)

    nombre = limpio(re.search(r'Nombre Perfil:\s*(.+)', texto).group(1))
    codigo = limpio(re.search(r'Código:\s*(P-[\w-]+)', texto).group(1))
    nivel = limpio(re.search(r'Nivel cualificación:\s*(\d+)', texto).group(1))
    otros = limpio(re.search(r'Otros nombres de la ocupación\s*(.+?)\nPropósito', texto, re.S).group(1))
    proposito = limpio(re.search(r'Propósito principal de la ocupación\s*(.+?)\nÁmbito ocupacional', texto, re.S).group(1))
    ambito = limpio(re.search(r'Ámbito ocupacional\s*(.+?)\nSECTORES', texto, re.S).group(1))

    ucls = []
    for bloque in re.split(r'\nNombre UCL:', texto)[1:]:
        nombre_ucl = limpio(re.match(r'(.+?)\nCódigo:', bloque, re.S).group(1))
        cod = limpio(re.search(r'Código:\s*(U-[\w-]+)', bloque).group(1))
        actividades = []
        for m in re.finditer(r'(\d)\.-\s+(.+?)\nCriterios de desempeño\n(.+?)\nN/A', bloque, re.S):
            criterios = [limpio(c) for c, _ in re.findall(r'(.+?\.)\s*(\d)\.(?=\s|$)', limpio(m.group(3)))]
            actividades.append((int(m.group(1)), limpio(m.group(2)), criterios))
        conoc = re.search(r'CONOCIMIENTOS\s*\nBásicos Técnicos\s*\n(.+?)\nHERRAMIENTAS', bloque, re.S)
        items = [limpio(x).rstrip('-').strip() for x in re.split(r'\n-\s*\n|-\n', conoc.group(1))] if conoc else []
        items = [x for x in items if x and x != '-']
        ucls.append({'nombre': nombre_ucl, 'codigo': cod, 'actividades': actividades, 'conocimientos': items})

    transversales = {}
    # El nombre puede venir partido en dos lineas («INICIATIVA Y APRENDIZAJE / PERMANENTE-»).
    for m in re.finditer(r'\n([A-ZÁÉÍÓÚÑ ]{4,}(?:\n[A-ZÁÉÍÓÚÑ ]{4,})?)-\n(.+?\.)', texto, re.S):
        clave = limpio(m.group(1))
        if clave not in transversales:
            transversales[clave] = limpio(m.group(2))

    errores = []
    if [u['codigo'] for u in ucls] != ['U-8549-2359-007-V02', 'U-8549-2359-008-V02', 'U-8549-2359-020-V01']:
        errores.append('unidades de competencia distintas de las esperadas: %s' % [u['codigo'] for u in ucls])
    for u in ucls:
        if not u['actividades'] or any(not c for _, _, c in u['actividades']):
            errores.append('%s: actividades clave sin criterios de desempeño' % u['codigo'])
        if [n for n, _, _ in u['actividades']] != list(range(1, len(u['actividades']) + 1)):
            errores.append('%s: actividades clave no numeradas de 1 en adelante' % u['codigo'])
    esperadas = {'EFECTIVIDAD PERSONAL', 'INICIATIVA Y APRENDIZAJE PERMANENTE', 'RESOLUCIÓN DE PROBLEMAS', 'TRABAJO EN EQUIPO',
                 'COMUNICACIÓN', 'CONDUCTA SEGURA Y AUTOCUIDADO'}
    if set(transversales) != esperadas:
        errores.append('competencias transversales distintas de las esperadas: %s' % sorted(transversales))
    if errores:
        sys.exit('El perfil no es coherente:\n' + '\n'.join(errores))

    l = ['# ' + TITULO, '',
         '## Ficha del perfil ocupacional {ruta: %s}' % RUTA_FICHA, '',
         '| Campo | Contenido |', '| --- | --- |',
         '| Nombre del perfil | %s |' % nombre, '| Código | %s |' % codigo, '| Nivel de cualificación | %s |' % nivel,
         '| Otros nombres de la ocupación | %s |' % otros, '| Propósito principal | %s |' % proposito,
         '| Ámbito ocupacional | %s |' % ambito, '',
         'Unidades de competencia (UCL): ' + '; '.join('%s (%s)' % (frase(u['nombre']), u['codigo']) for u in ucls) + '.', '']
    for i, u in enumerate(ucls, 1):
        l += ['## UCL %d. %s {ruta: %s}' % (i, frase(u['nombre']), RUTA_UCL[i]), '', 'Código: %s.' % u['codigo'], '']
        for n, act, crit in u['actividades']:
            l += ['### Actividad clave %d. %s' % (n, frase(act)), '', 'Criterios de desempeño:', '']
            l += ['%d. %s' % (k, c) for k, c in enumerate(crit, 1)] + ['']
        if u['conocimientos']:
            l += ['Conocimientos: ' + '; '.join(frase(c).rstrip('.') for c in u['conocimientos']) + '.', '']
    l += ['## Competencias transversales para la empleabilidad {ruta: %s}' % RUTA_TRANSVERSALES, '']
    l += ['- **%s:** %s' % (frase(k), frase(v)) for k, v in transversales.items()] + ['']
    md = '\n'.join(l)
    with open(args.salida, 'w', encoding='utf-8', newline='\n') as f:
        f.write(md)
    print('%d UCL, %d actividades clave, %d competencias transversales; controles conformes. %d caracteres'
          % (len(ucls), sum(len(u['actividades']) for u in ucls), len(transversales), len(md)))
    print('->', os.path.relpath(args.salida, RAIZ))


if __name__ == '__main__':
    main()
