---
name: revision-visual
description: >-
  Usar al cambiar algo visible del plugin local_chatbot (páginas, barra de ruta, widget, botones del curso, tableros,
  Word o PDF descargables) o al pedir revisarlo en el navegador: capturas reales de escritorio y celular con Playwright
  y Edge, paridad con las páginas validadas de los Módulos 2 y 3, y revisión de los documentos abriéndolos.
---

# Revisión visual

- **Revisión visual**: con Playwright y el Edge instalado (`channel="msedge"`, sin
  descargar navegadores) se pueden tomar capturas reales de escritorio y celular
  iniciando sesión con las cuentas de prueba. Verificar el HTML no alcanza: así se
  encontraron la barra de ruta que ocupaba media pantalla en celular y el choque
  del recorrido guiado con el recorrido propio de Moodle en la portada del curso.
  Ojo con los botones dentro de una alerta: el tema tiñe todo enlace de `.alert-*`
  (incluido un `.btn-primary`) y deja el texto café o gris sobre azul. Para un botón
  dentro de un aviso, usar una clase propia con colores explícitos (`.chatbot-gatebtn`).

## Además

- **Cuenta de estudiante.** Quien ignora restricciones (admin, profesorado con edición) ve todo abierto: fechas de
  apertura, pestañas y condiciones solo se revisan con una cuenta de estudiante.
- **Paridad.** Las páginas de etapas de `calidad.php` y `diseno.php` están validadas por el cliente: lo nuevo se compara
  con ellas. En el Núcleo, mantener `cli/verificar_nucleo_paridad.php` al día.
- **Documentos.** Un Word se revisa abriéndolo: exportarlo a PDF con Word por COM y mirar las páginas. Así aparecieron
  filas altas que dejaban media página en blanco y títulos solos al pie, que el XML no muestra.
- **Antes de cerrar.** Toda mejora visible nueva lleva su interruptor en `ux::DEFAULTS` (`classes/ux.php`), y toda cadena
  nueva va en `lang/en` y `lang/es` (`cli/verificar_idiomas.php`).
- Las capturas y los guiones de Playwright van al scratchpad de la sesión, no al repositorio.
