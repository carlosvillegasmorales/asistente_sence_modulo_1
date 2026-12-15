"""Convierte los documentos de conocimiento del Modulo 0 (K1 a K8, envio de Interfases) a Markdown para el plugin.

Nota de envio, seccion 2, y Especificacion TI (0.8) §13: el asistente trabaja con el prompt maestro (0.7) y sus documentos
de conocimiento. K1 a K6 van en todas las tareas; K7 y K8, solo en la tarea 7. El plugin los lleva en
moodle/public/local/chatbot/m0/conocimiento/ y m0_cola los agrega al prompt en cada llamada.

El texto no se edita: titulos, parrafos y tablas salen tal cual del Word (las celdas con varios parrafos los separan con
«<br>»). cli/verificar_modulo0.php comprueba que cada parrafo del Word este en el Markdown y que la huella del conjunto
coincida con m0_cola::HUELLA_CONOCIMIENTO: si el cliente envia una version nueva, se vuelve a correr este script, se sube
VERSION_CONOCIMIENTO y se actualiza la huella que imprime.

Uso:  python tools/modulo0/conocimiento_m0.py ["docs/Envío TI - Módulo 0/Envío TI - Módulo 0"]
"""
import hashlib
import os
import re
import sys
import zipfile
from xml.etree import ElementTree as ET

W = '{http://schemas.openxmlformats.org/wordprocessingml/2006/main}'
RAIZ = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
ENVIO = os.path.join(RAIZ, 'docs', 'Envío TI - Módulo 0', 'Envío TI - Módulo 0')
DESTINO = os.path.join(RAIZ, 'moodle', 'public', 'local', 'chatbot', 'm0', 'conocimiento')
TODAS = os.path.join('2 Configuración del asistente', 'Conocimiento - todas las tareas')
T7 = os.path.join('2 Configuración del asistente', 'Conocimiento - solo tarea 7')
ARCHIVOS = {
    'K1': os.path.join(TODAS, 'K1 Escala, Reglas de Conversión y Rúbrica de Producto (0.2).docx'),
    'K2': os.path.join(TODAS, 'K2 Matriz de Articulación (0.3).docx'),
    'K3': os.path.join(TODAS, 'K3 Escenario del Caso Simulado (0.5).docx'),
    'K4': os.path.join(TODAS, 'K4 Ficha Ex Ante Práctica de Diseño (Parte 1, Anexo 1).docx'),
    'K5': os.path.join(TODAS, 'K5 Ficha Durante Registro de la Implementación (Parte 1, Anexo 2).docx'),
    'K6': os.path.join(TODAS, 'K6 Ficha Ex Post Evaluación del Ciclo Formativo (Parte 1, Anexo 3).docx'),
    'K7': os.path.join(T7, 'K7 Metodología del Estudio Comparado (Parte 1).docx'),
    'K8': os.path.join(T7, 'K8 Vista 4 del Dashboard (Parte 2).docx'),
}


def texto(el):
    """Texto de un parrafo o celda: tabulaciones y saltos se conservan como espacio o salto."""
    out = []
    for n in el.iter():
        if n.tag == W + 't' and n.text:
            out.append(n.text)
        elif n.tag == W + 'tab':
            out.append('\t')
        elif n.tag in (W + 'br', W + 'cr'):
            out.append('\n')
    return ''.join(out)


def celda(tc):
    partes = [texto(p).strip() for p in tc.iter(W + 'p')]
    return '<br>'.join(p.replace('\n', '<br>').replace('|', '\\|') for p in partes if p)


def recorrer(cuerpo, lineas):
    for ch in cuerpo:
        if ch.tag == W + 'p':
            t = texto(ch).strip()
            if not t:
                continue
            st = ch.find(f'{W}pPr/{W}pStyle')
            estilo = st.get(W + 'val') if st is not None else ''
            m = re.search(r'(?:Heading|T.?tulo)(\d)', estilo)
            if m:
                lineas.append('')
                lineas.append('#' * min(int(m.group(1)) + 1, 6) + ' ' + t)
            elif ch.find(f'{W}pPr/{W}numPr') is not None:
                lineas.append('- ' + t)
            else:
                lineas.append(t)
        elif ch.tag == W + 'tbl':
            lineas.append('')
            primera = True
            for tr in ch.findall(W + 'tr'):
                celdas = [celda(tc) for tc in tr.findall(W + 'tc')]
                lineas.append('| ' + ' | '.join(celdas) + ' |')
                if primera:
                    lineas.append('|' + '---|' * len(celdas))
                    primera = False
            lineas.append('')
        elif ch.tag == W + 'sdt':
            c = ch.find(W + 'sdtContent')
            if c is not None:
                recorrer(c, lineas)


def convertir(ruta):
    raiz = ET.fromstring(zipfile.ZipFile(ruta).read('word/document.xml'))
    lineas = []
    recorrer(raiz.find(W + 'body'), lineas)
    md = re.sub(r'\n{3,}', '\n\n', '\n'.join(lineas)).strip() + '\n'
    return md


def main():
    envio = sys.argv[1] if len(sys.argv) > 1 else ENVIO
    os.makedirs(DESTINO, exist_ok=True)
    huella = hashlib.sha1()
    for clave, rel in ARCHIVOS.items():
        md = convertir(os.path.join(envio, rel))
        with open(os.path.join(DESTINO, clave + '.md'), 'w', encoding='utf-8', newline='\n') as f:
            f.write(md)
        huella.update(md.encode('utf-8'))
        print(f'{clave}.md  {len(md):>6} caracteres  <- {os.path.basename(rel)}')
    print('HUELLA_CONOCIMIENTO =', huella.hexdigest())


if __name__ == '__main__':
    main()
