---
paths:
  - "**/*exante*"
  - "**/diseno*"
  - "**/centro_recursos*"
  - "**/recurso_export*"
  - "**/diagrama*"
  - "**/documento_operativo*"
  - "**/documento_final*"
  - "**/tablero_m2*"
  - "**/perfiles_m2*"
  - "**/modulo2_setup*"
  - "**/configurar_modulo2*"
  - "**/ruta_m2*"
  - "moodle/public/local/chatbot/cli/verificar_tablero.php"
  - "moodle/public/local/chatbot/cli/verificar_libreria_ruta.php"
  - "deploy/libreria_m2/**"
  - "moodle/public/local/chatbot/classes/material_ui.php"
  - "moodle/public/local/chatbot/classes/informe_ficha_pdf.php"
  - "moodle/public/local/chatbot/classes/kb_router.php"
  - "moodle/public/local/chatbot/cli/cargar_libreria.php"
---

# Módulo 2 (diseño instruccional)

Se carga sola cuando se toca un archivo de este módulo. Texto movido desde el `CLAUDE.md` raíz (sin cambios); las reglas generales del proyecto siguen allá.

## Arquitectura

- `classes/exante.php` + `ficha_exante.php?courseid=ID` — **Módulo 2, Fase 1**: ficha de diagnóstico ex-ante
  (textual del documento del cliente) validada por la IA con el checklist de 33 ítems (versión del 30-10, 5 CRÍTICO:
  `exante::CRITICOS`). La condición final la fija `decide()` con la regla del cliente sobre los ítems, no la que
  propone el modelo: ❌ o ⚠ en un CRÍTICO → No aprobado (salvo diferencia de forma, `"forma": true`); ⚠/❌ en otros →
  con observaciones; todo ✔ → Aprobado (interruptor `reglacriticos`; apagado, la regla de motivos graves de v1.20.12).
  El ítem nuevo de la sección 1 es `c1_3` y va segundo: no renumerar ids, los informes guardados los usan. Con
  Aprobado / Aprobado con observaciones aparece el botón a la sección «Fase 2…» del curso. No es calificación.
  Interruptor `fichaexante`. La **librería del Asistente de Diseño Instruccional** (ámbito `m2` de la base de
  conocimiento) son los siete documentos de `deploy/libreria_m2/*.md` (checklist, ficha, guía, ejemplo de llenado, MCTP
  2017, Manual EDECOMP 2021 y Guía de Planes Formativos, transcritos), cargados con `cli/cargar_libreria.php --dir=...`
  (idempotente, `--simular`): no por el panel, cuya extracción con IA puede fallar por `RECITATION`. La carpeta no viaja
  con el plugin: se sube aparte. `classes/kb_router.php` enruta sus secciones según las marcas `{ruta: ...}` y
  `{nivel: 1..5}` de los títulos y coloca la librería al inicio del pedido (`exante::request_parts()`, interruptor
  `libreriaruta`; la etapa 7 no usa librería).
  `cli/configurar_modulo2.php --curso=ID` deja la pestaña Fase 1 del curso como la pidió el cliente (enlaces a
  los materiales y al checklist, recursos ocultos, condición centrada, botón a la ficha), pone el botón de la
  Fase 2 al final de esa pestaña y quita el recuadro del tablero que antes iba bajo el botón de la Fase 3 (el cliente pidió sacarlo el 02-11); idempotente. **Correrlo de nuevo después de restaurar el curso** (una
  restauración del 21-10 borró los ajustes).
- `classes/diseno.php` + `diseno.php?courseid=ID&etapa=N` — **Módulo 2, Fase 2**: las 6 etapas del Prompt
  Maestro como hojas de trabajo (propuesta de la IA, edición, ajustes, aceptación, Word). Requiere la ficha
  validada y vigente (`exante::fase1_ok()`); no se salta una etapa sin aceptar la anterior. Interruptor `disenofase2`.
  **Fase 3** en la misma página (`diseno_fase3.php`): etapa 7 consolida las 6 etapas sin editar (se ajusta en la
  Fase 2) y etapa 8 evalúa con la rúbrica del cliente (`diseno::rubrica()`, textual, versión del 30-10 con sus pautas de aplicación; también en la librería como `08_rubrica_validacion_diseno.md`); total y banda los calcula el
  código, aprobado desde 25/36; con aprobación se descarga el documento final. Cambiar una etapa invalida 7 y 8. Toda etapa cierra con «Registro de vacíos…», «Verificación de calidad de la etapa» y «Referencias consultadas» (prompt v11). Desde la v12 (ajuste de Interfases del 10-11, interruptor `controlcambios`) el prompt lleva textuales los tres bloques del «Control de Cambios entre Etapas» (`diseno::BLOQUE_*`): un ajuste que afecta etapas aceptadas se anota en la sección «Registro de ajustes» del producto (la página avisa las filas «Pendiente de actualizar» en la etapa de origen y en cada etapa afectada hasta que esta se reacepta, `pending_changes()`), el asistente ve también las etapas siguientes aceptadas, la consolidación cierra con el anexo «Verificación de consistencia entre etapas y registro de ajustes» (la página avisa las filas «Inconsistente», `inconsistencies()`) y la etapa 8 considera las inconsistencias aceptadas; desde la v13 (ajuste de Interfases del 19-11, interruptor `reglasconsistencia`) se suman los bloques 4 a 6 (`BLOQUE_REGLAS_CONSISTENCIA`, `BLOQUE_CONSISTENCIA_EXTRA`, `BLOQUE_CALIDAD_CONSISTENCIA`: 10 reglas de consistencia del diseño, 5 filas adicionales en la verificación de la etapa 7 y el cierre del control de calidad); desde la v14 (ajuste de Interfases del 21-11, interruptor `reglasproduccion`) se suman en la Etapa 4 y en la verificación de consistencia de la Etapa 7 los bloques 7 a 9 (`BLOQUE_CATALOGO_PRODUCCION`, `BLOQUE_REGLAS_PRODUCCION`, `BLOQUE_CALIDAD_PRODUCCION`, `BLOQUE_CONSISTENCIA_PRODUCCION`: catálogo de capacidades A/B/C, reglas 11 a 13, dos listas en 4.2, factibilidad IA en 4.3 y verificaciones, sin tocar las demás etapas ni la rúbrica); desde la v15 (mejora de consistencia del 23-11, interruptor `auditoriam2`) se agregan las Reglas 14 a 17, ampliación de Regla 1 a materiales/instrumentos y formatos cerrados, se desfragmenta el prompt entregando a cada etapa solo sus reglas (`rules_for_stage()`), se ejecutan controles determinísticos en código PHP por etapa (`stage_issues()`, `design_audit_facts()` y `production_issues()` ampliada) y en la Etapa 7 la auditoría corre en una llamada independiente y obligatoria (`build_audit_prompt()`, `can_confirm_consolidation()`) alimentada por los hallazgos de PHP antes de habilitar la Etapa 8; `diseno::missing_items()` revisa que el producto traiga todo lo que pide su etapa (interruptor `revisioncontenido`) y `complete_consolidation()` repone en la consolidación del asistente los vacíos y la verificación que omitió, copiándolos de cada etapa.
  En la etapa 8, los criterios vinculados a secciones del checklist con ⚠/❌ en la validación vigente tienen tope 3:
  el vínculo sección → criterio es `diseno::rubric_links()` y el tope lo aplica el código (`rubric_limits()`), no el modelo.
- `classes/centro_recursos.php` + `classes/recurso_export.php` + `centro_recursos.php?courseid=ID` — **Módulo 2, Centro de
  producción de recursos de aprendizaje (Etapas 9 a 12)** (v1.25.0, interruptor `centrorecursos`, prompt `M2-CR-v2`):
  pestaña independiente y opcional para producir los materiales instruccionales de cualquier diseño validado (`>= 25` pts y
  Etapa 7 confirmada) sin modificar el diseño ni bloquear el Módulo 3. Tablas `local_chatbot_recurso_plan`,
  `local_chatbot_recurso` y `local_chatbot_recurso_ref` (archivos de referencia PDF/Word/Excel/imagen en File API
  `centro_ref`, máx. 10 MB). Resuelve el **Modo B en PHP puro sin Azure**: Word (`.docx`), Excel (`.xlsx`), Presentación
  (`.pptx` con notas), PDF multi-formato (`Carta`/`A4`/`A3`/`A2`/tarjetas `9×6 cm` vía TCPDF `freesans` + pictogramas SVG),
  HTML compatible con Moodle, Cuestionarios desde una sola fuente (GIFT validado + Google Apps Script `.gs` + Word impreso
  con pauta) y repertorio completo en `.zip` (Etapa 12). Modo C filtra enlaces por HTTP (`verify_url()`, protección SSRF).
  Enlazado desde Fase 3 cuando está aprobado y desde `modulo2_setup::add_center_button()` / `configurar_modulo2.php`.
  Desde v1.32.0 (interruptor `webcentro`), los datos que faltan se buscan en internet: el fragmento va entre
  `[[WEB:n|enlace]]` y `[[/WEB:n]]` en `contenido` (Markdown: `prepare_web_markdown()`/`web_restore()`) o dentro de
  los textos de `estructurado` (cuestionario, planilla, presentación: `web_json_prepare()`; en el JSON guardado el
  cierre va como `[[\/WEB:n]]`), la plataforma arma las referencias (chilena/extranjera) y la persona acepta o edita
  cada fragmento (`resolve_web_block()`, `resolve_web_block_json()`); mientras haya pendientes, la edición completa
  queda bloqueada. En el Modo C, «Aceptar»/«Quitar» y «Editar» por opción (`edit_curated_option()`). Toda salida usa
  `strip_web_marks()`. Desde v1.34.0 las marcas [REVISAR] también se aceptan o corrigen en materiales estructurados
  (`json_review_marks()`, `resolve_mark_json()`) y, por el bloque 6, al aprobar se guarda la versión entregada en `entregado`
  (`delivered_snapshot()`; el Módulo 3 lee `delivered_version()`, nunca `contenido` directo). Toda norma citada debe ser chilena o de uso en Chile
  (`exante::REGLA_FUENTES_CHILE`, también en las fuentes de conocimiento de los Módulos 2 y 3).
- `classes/diagrama.php` — diagramas de cajas y flechas de los productos de las etapas: el modelo entrega un bloque
  «diagrama» (una línea por caja, `modo: ciclo` opcional) y se convierte en tabla con colores (editable y válida en Word);
  los dibujos de caracteres (│ ─ ▼) se vuelven lista. Se aplica en `diseno::product_html()` y en `html_to_docx()`.
  Para el documento final, `art_table_html()` rehace como tabla una tabla dibujada con cajas y `tree_items()` lee un árbol
  (├── └──) con sus niveles.
- `classes/informe_ficha_pdf.php` — **informe de validación de la ficha descargable en PDF con logo institucional**
  (v1.31.0, interruptor `pdfvalidacion`, sin cambios de tablas): exporta mediante TCPDF el informe de validación de
  `ficha_exante.php` (Módulo 2, Fase 1), `ficha_implementacion.php` (Módulo 3, Fase 1) y `ficha_expost.php` (Módulo 3,
  Fase 4) con `pix/logo_interfases.png` en la cabecera hero (página 1) y en el encabezado corrido (páginas 2+), tira de
  conteos, checklist por sección con paginación limpia sin filas partidas, condición final, sugerencias y pie `Página X de Y`.
- `classes/documento_operativo.php` — **Módulo 2, salida operativa al cierre de la Etapa 8** (v1.31.0, interruptor
  `docoperativo`, prompt `M2-OP-v2`, sin cambios de tablas): cuando la Etapa 8 aprueba con `>= 25` puntos,
  `diseno::evaluate()` encola la fila interna `etapa = diseno::OPERATIVO (9)` en `local_chatbot_diseno` (ignorada por
  `diseno::accepted()` y los tableros, versionada en `rondas`). Extrae con IA las Secciones 1 a 5 (8–12 páginas
  sintéticas, AE y criterios textuales, campos de implementación en blanco, sin Etapa 1 ni cierres y con marcas
  `[REVISAR: diferencia entre etapas]`), adjunta determinísticamente en PHP los instrumentos completos de la Etapa 6
  como `ANEXOS · Instrumentos de evaluación` (`extract_stage6_instruments()`), sincroniza en vivo el estado de los
  materiales de la tabla 4.1 desde `local_chatbot_recurso` al descargar (`sync_repertoire_status()`) y arma el `.docx`
  editable con `documento_final::build(..., ['estilo' => 'operativo', ...])` desde `diseno.php` (`action=operativo` /
  `generaroperativo`) y `diseno_fase3.php`.
- `classes/documento_final.php` — **documento final de la Fase 3** con el diseño del ejemplo del cliente («Diseño Final
  Validado - Ejemplo - Interfases»): portada con logo (`pix/logo_interfases.png`, distinto del ícono
  `interfases_logo.png`) y datos de `diseno::final_cover()`, índice con PAGEREF, encabezado y pie, una etapa por página,
  tablas anchas en secciones horizontales. Arma el OOXML a mano desde el HTML de la etapa 7 + el anexo de la etapa 8; lo
  llama la acción `final` de `diseno.php` (interruptor `docfinal`; apagado, `diseno::html_to_docx()`). El Word de cada etapa usa el mismo generador sin portada ni índice (`portada => false`, acción `word`, interruptor `docetapa`), y todo producto pasa antes por `diseno::normalize_product()` (fórmulas LaTeX a texto, bloques preformateados a HTML, tablas ASCII guardadas como viñetas reparadas). Adapta la
  estructura real del consolidado («PARTE N» → «ETAPA N», títulos en mayúsculas, «1.» → «N.1») y los bloques
  preformateados (tablas y árboles dibujados, encabezados de instrumentos como ficha). Revisarlo **abriendo el Word**
  (exportar a PDF con Word por COM y mirar las páginas): así se encontraron filas altas que dejaban media página en
  blanco y títulos solos al pie de página, que el XML no muestra.
- `classes/tablero_m2.php` + `tablero_m2.php?courseid=ID` — **tablero del Módulo 2** (propuesta de Interfases v3): vistas
  «Mi avance» (la persona, solo sus fichas, con los 6 avisos y la encuesta de cierre), «Programa» (`viewanalytics`,
  agregados A–F y H, sin nombres) y «Calidad del agente» (`managekb`, revisión experta de una muestra, indicador G). El
  cálculo es puro (`facts()` por ficha → `program()`, `agent()`, `notices()`); los avisos salen por la tarea
  `send_m2_notices` (proveedor `avisom2`). Datos propios: envíos al control de entrada (`m2_envio`, se registran en
  `ficha_exante.php`), revisión experta, encuesta y `diseno.rondas`. Interruptores `tablerom2` y `avisosm2`; plazos «X»
  en los ajustes `m2plazocorreccion` y `m2plazodetenido`.
- `classes/perfiles_m2.php` + `perfiles_m2.php` — **«Panorama integral»** (v1.21.8 en adelante): cruza el perfil del Módulo 1 con
  el uso del Módulo 2 (dimensiones, sectores, ruta por módulos, diferencias entre grupos). Es de solo lectura: **no escribe en
  ninguna tabla** y se calcula en cada carga, así que sigue los datos si cambian. Lo estadístico es puro (`aggregate()`, `cross()`,
  `compare()`, `solid()`: una diferencia es «sólida» solo con prueba de dos proporciones o Welch al 95 %); mínimo `MINIMO = 3`
  personas por grupo y `MINIMO_CONCLUSION = 5` para llamarla conclusión; «otro», «nr» y «sin perfil» no entran en las
  comparaciones. `demo(90)` genera una cohorte ficticia para el modo demostración: **la cohorte de prueba solo existe en el VPS
  propio, nunca en el del cliente**. Botón flotante sobre el de informes (`local_chatbot_get_profiles_button_html()`), en los cursos de los tres módulos aunque tengan el chat oculto (`fab_visible()`, pedido del cliente del 30-11). Interruptor
  `perfilesm2`. Verificador `verificar_perfiles_m2.php` (169 casos).
- `classes/material_ui.php` — **vista y acciones de un material**, compartidas por `centro_recursos.php` y `produccion_m3.php`
  (referencias, propuesta, contenido y descargas, marcas [REVISAR] y fragmentos web con «Aceptar»/«Editar», curaduría, ajustes,
  edición y aprobación). Los rótulos propios de cada página van en `txt`. Un cambio aquí afecta a los dos módulos.
