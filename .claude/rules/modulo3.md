---
paths:
  - "**/*implementacion*"
  - "**/calidad*"
  - "**/*expost*"
  - "**/produccion_m3*"
  - "**/documento_continuidad*"
  - "**/documento_reflexion*"
  - "**/modulo3_setup*"
  - "**/configurar_modulo3*"
  - "**/verificar_modulo3*"
  - "**/tablero_m3*"
  - "**/ruta_m3*"
  - "**/verificar_libreria_m3*"
  - "deploy/libreria_m3/**"
  - "docs/GUIA_INSTALAR_MODULO3.md"
  - "moodle/public/local/chatbot/classes/material_ui.php"
  - "moodle/public/local/chatbot/classes/informe_ficha_pdf.php"
  - "moodle/public/local/chatbot/classes/kb_router.php"
  - "moodle/public/local/chatbot/cli/cargar_libreria.php"
---

# Módulo 3 (aseguramiento de la calidad)

Se carga sola cuando se toca un archivo de este módulo. Texto movido desde el `CLAUDE.md` raíz (sin cambios); las reglas generales del proyecto siguen allá.

## Arquitectura

- `classes/informe_ficha_pdf.php` — **informe de validación de la ficha descargable en PDF con logo institucional**
  (v1.31.0, interruptor `pdfvalidacion`, sin cambios de tablas): exporta mediante TCPDF el informe de validación de
  `ficha_exante.php` (Módulo 2, Fase 1), `ficha_implementacion.php` (Módulo 3, Fase 1) y `ficha_expost.php` (Módulo 3,
  Fase 4) con `pix/logo_interfases.png` en la cabecera hero (página 1) y en el encabezado corrido (páginas 2+), tira de
  conteos, checklist por sección con paginación limpia sin filas partidas, condición final, sugerencias y pie `Página X de Y`.
- `classes/implementacion.php` + `ficha_implementacion.php?courseid=ID` — **Módulo 3, Fase 1** (v1.22.0): ficha de registro de la
  implementación, textual de los documentos de Interfases (`Documentacion modulo 3/`), validada por la IA con el checklist de 34
  ítems en 8 secciones (8 CRÍTICO: `implementacion::CRITICOS`). Mismo patrón que `exante`, con dos diferencias. (1) La persona **elige
  uno de sus diseños terminados del Módulo 2** (`list_designs()` / `get_design()`: seis etapas aceptadas y plan formativo adjunto):
  de ahí salen el diseño, el plan y el perfil, y no se cargan de nuevo. Desde v1.24.9 el diseño elegido **autocompleta la ficha**
  (`AUTOCOMPLETADOS`: plan, módulo, experiencia, facilitador, tiempos y aprendizaje, de solo lectura; `apply_design()` los impone al
  guardar) y los criterios de 2.1 **se marcan, no se escriben**: casillas `criterioN` con N = posición en el diseño (tope 20). (2) Los ítems aritméticos los resuelve el código, no el
  modelo (`POR_CALCULO`: c1_3, c1_4, c4_1, c4_3, c4_4; `system_checks()` y `apply_system_checks()`: presentes por criterio, tiempos
  contra el diseño, suma por nivel, logro %). `decide()` aplica la regla de los CRÍTICO; tiempo restante = total − utilizado. La huella
  de la validación incluye ficha y diseño (`fingerprint()`): cambiar cualquiera la deja «desactualizada» y cierra la Fase 2. **Para
  saber si una validación sigue vigente se usa `validation_current()`, nunca `huella === ficha_fingerprint()`**: `clean()` devuelve
  todas las claves del formulario, así que sumar campos (la v1.24.9 llevó los criterios de 15 a 20) cambia la huella de toda ficha ya
  validada; `validation_current()` compara también con el juego de claves del snapshot si las claves nuevas están vacías. No
  renumerar ids de ítems (los informes guardados los usan). Interruptores `fichaimpl`, `bienvenidam3` y `avisosimpl`.
- `classes/calidad.php` + `calidad.php?courseid=ID&etapa=N` — **Módulo 3, Fases 2 y 3**: el Prompt Maestro del Módulo 3 como hojas
  de trabajo (propuesta de la IA, edición, ajustes, aceptación, Word): etapas 1 a 3 en la Fase 2 y 4 a 8 en la Fase 3. Requiere la
  ficha validada y vigente (`implementacion::fase1_ok()`) y no se salta una etapa sin aceptar la anterior. Interruptor `calidadfase2`.
  `calidad::analysis()` **calcula** lo medible y se lo entrega al modelo sin que lo recalcule: logro por criterio ((Adecuado +
  Avanzado) / presentes), promedio, cobertura evaluativa, criticidad (<30 alta, 30–<60 media, 60–<90 baja, ≥90 sin brecha), personas
  a nivelar y a profundizar y la **decisión mínima** (acciones remediales / rediseño parcial / rediseño total; prevalece la más
  exigente). El modelo declara su decisión con la marca `[[AJUSTE: ...]]` y **no puede ser menos exigente** que ese mínimo
  (`decision_warning()`, `decision_valid()`, `allowed_adjustments()`; `decided_adjustment()` da null si es menor): la etapa 3 no se
  acepta sin un ajuste válido, que la persona puede elegir o agravar con `set_adjustment()` pero no bajar. La etapa 4 depende del
  ajuste (`stage_def()`) y la suma de su tabla «Distribución del tiempo restante» se revisa contra el tiempo restante
  (`time_check()`). La etapa 8 consolida la Etapa 0 y las etapas 1 a 7 en Word (`consolidate()`, `final_cover()`; interruptor
  `consolidacionm3`; sin librería).
- `classes/documento_continuidad.php` — **Módulo 3, salida de la Etapa 8: documento operativo de la experiencia de continuidad**
  (v1.33.0, propuesta de Interfases del 26-11, interruptor `docoperativom3`, prompt `M3-OP-v1`, sin cambios de tablas). Se genera al
  confirmar la consolidación (`after_confirm()` desde `calidad.php`; versión nueva solo si cambió lo que extrae, `source_fingerprint()`)
  y se guarda como fila interna `etapa = calidad::OPERATIVO (16)` de `local_chatbot_calidad` (fuera de 1–8 y 9–15; `accepted()` la
  ignora). Mismo patrón híbrido que `documento_operativo` (Módulo 2): el asistente extrae las secciones 1 a 7 de la Etapa 6 con los
  datos exactos de la plataforma, y el código fija después lo que no es juicio (`assemble_html()`: datos generales de la ficha,
  aprendizaje esperado y criterios textuales, tablas en blanco, filas fijas de 7.2 y nota de la Fase 4, tiempo restante y marcas
  [REVISAR] de tiempo, estado del repertorio, orientación de la plantilla con `data-orientacion`) y agrega un anexo por instrumento
  (Etapa 6 y, los recuperativos, Etapa 6 del diseño del Módulo 2). `cli/verificar_documento_continuidad.php` (45).
- `classes/documento_reflexion.php` — **Módulo 3, Fase 4, salida de la Etapa 15: documento operativo de reflexión sobre la
  práctica** (v1.35.0, propuesta de Interfases, interruptor `docreflexionm3`, prompt `M3-RX-v1`, sin cambios de tablas). Se pide al
  confirmar la Etapa 15 (`after_confirm()` desde `expost.php`; versión nueva solo si cambian la ficha ex post, las Etapas 11 a 14 o
  el ajuste) y se guarda como fila interna `etapa = calidad::REFLEXION (17)` (`accepted()` la ignora; `calidad::generate()` la
  despacha a `generate_row()`). Sección 1 por código con `cycle_data()` (ficha ex post + `expost::results()`); Secciones 2 a 8 del
  asistente; `assemble_html()` deja en blanco las columnas de la persona (`COLUMNAS_BLANCAS`, con `data-peso` para que el Word
  les dé ancho), agrega los textos fijos, recuadros de respuesta y la Sección 9. `cli/verificar_documento_reflexion.php` (20).
- `classes/produccion_m3.php` + `produccion_m3.php?courseid=ID` — **Módulo 3: materiales y producción de la experiencia de
  continuidad** (v1.34.0, «Ajuste Prompt Maestro M3 - Producción de Materiales…» de Interfases del 26-11 + pedido del 27-11).
  Bloques 1, 2, 3 y 5 (constantes textuales `CATALOGO`, `RECUPERACION`, `REGLAS`, `VERIFICACIONES_*`) entran al prompt de la Etapa 6
  (`calidad::build_prompt()` con `materiales`, interruptor `materialesm3`) junto con `inventory_text()` (plan y repertorio del Centro
  del diseño, una línea por material, sin contenido); las Etapas 4 y 5 reciben las reglas 8 y 9. Bloque 4: Etapas P1 a P4
  (`produccionm3`), opcionales, con la Etapa 8 consolidada (`activation()`). **Usa las tablas y el motor del Centro del Módulo 2**:
  el plan va en `local_chatbot_recurso_plan` con `fichaid = plan_key(implid)` = **−id de la ficha de implementación** (no
  cruzarlo con los diseños, que son positivos); cada material lleva `categoria` y `origen` (JSON). `centro_recursos::run_resource()`
  pide el contexto a `produccion_m3::resource_context()` cuando `fichaid < 0`. P1: `plan_rows()` cruza la lista del asistente con
  el repertorio (`origin_row()`, `delivered_version()`, regla 8 con `code_issue()`, enlaces de Modo C). P2.3 de un ajustado con
  origen en texto: el asistente da solo las secciones que cambian y `merge_adjusted()` conserva textuales las demás. Principio 3
  modificado (`PRINCIPIO_EXACTITUD`, `REGLA_NORMATIVA_CHILE`): búsqueda web conforme a la normativa chilena vigente, siempre
  activa en la continuidad. P4: `repertory_html()` y `status_map()` (manda sobre el del Módulo 2 en el documento operativo).
  `cli/verificar_produccion_m3.php` (47).
- `classes/material_ui.php` — **vista y acciones de un material**, compartidas por `centro_recursos.php` y `produccion_m3.php`
  (referencias, propuesta, contenido y descargas, marcas [REVISAR] y fragmentos web con «Aceptar»/«Editar», curaduría, ajustes,
  edición y aprobación). Los rótulos propios de cada página van en `txt`. Un cambio aquí afecta a los dos módulos.
- `classes/modulo3_setup.php` + `cli/configurar_modulo3.php --curso=ID [--simular]` — **botones del curso del Módulo 3** (pedido del
  cliente del 06-11): al final de cada una de sus cuatro hojas, ubicadas por el nombre de la sección y no por id, una etiqueta con
  el botón y el texto exacto del cliente. «Ir a la Fase 1: Registro y Validación» → pestaña Fase 1 del curso; «Completar y validar
  la ficha de implementación» → `ficha_implementacion.php`; «Acceder al asistente IA» → `calidad.php`; «Ir al ajuste de la
  experiencia de aprendizaje - Fase 3» → `calidad.php?etapa=4`; «Ir a evaluación ex-post» (hoja «Fase 4: …», desde v1.23.0) → `ficha_expost.php`. Idempotente: reconoce su etiqueta por el comentario
  `<!-- BOTON M3 ... -->` y, si la hoja ya trae un botón del cliente con ese texto, enlaza ese en vez de agregar otro. El contenido de
  las hojas es del cliente y el guion no lo toca. **Correrlo de nuevo después de restaurar el curso.** `classes/ruta_m3.php` es la
  barra de las cuatro fases. La **librería del Asistente de Aseguramiento de la Calidad** (ámbito `m3` de la base de conocimiento)
  son los siete documentos de `deploy/libreria_m3/*.md`: el checklist y la ficha salen de las clases (si se cambia el código o el
  archivo, `verificar_libreria_m3.php` avisa del desfase), la guía y el ejemplo de llenado están transcritos de los PDF del cliente y
  los tres de referencia son los del Módulo 2 con las marcas de ruta reasignadas. Se enruta por tarea (`kb_router::TAREAS_M3`: `m3f1`
  y `m3e1`…`m3e7`) dentro del presupuesto de 220 mil caracteres por pedido y se carga con
  `cli/cargar_libreria.php --dir=... --ambito=m3` (idempotente, `--simular`); interruptor `libreriam3`. Guía de instalación y de
  prueba: `docs/GUIA_INSTALAR_MODULO3.md`. Lo que **no** hay, porque no se pidió: autorrevisión del checklist en pantalla.
- `classes/tablero_m3.php` + `tablero_m3.php?courseid=ID` — **tablero del Módulo 3** (v1.30.0, «Propuesta Dashboard Módulo 3» de Interfases;
  mismo patrón que `tablero_m2`): vistas «Mi avance» (`use`), «Acumulado» (`viewanalytics`; filtros de cohorte —grupo—, organismo, plan,
  módulo y período) y «Calidad del agente» (`managekb`; encuesta y alertas). Cálculo puro (`facts()` → `program()`, `agent()`,
  `notices()`, `alerts()`; `cli/verificar_tablero_m3.php`, 72 casos); avisos por la tarea `send_m3_notices` (proveedor `avisom3`, plazos
  `m3plazoregistro|correccion|cierre|detenido`). Datos propios: `local_chatbot_m3_envio` (envíos de las fichas al control de entrada,
  registrados en `ficha_implementacion.php` y `ficha_expost.php`) y `local_chatbot_m3_encuesta` (una por evaluación y fase, 3 o 4; se invita
  desde `calidad.php` y `expost.php`). Interruptores `tablerom3`, `avisosm3` y `fabm3`. Sin campo estructurado en el asistente, no se estima:
  cambios por tipo y causa y «pendiente del desempeño central».
- `classes/expost.php` + `ficha_expost.php?courseid=ID` + `expost.php?courseid=ID&etapa=N` — **Módulo 3, Fase 4: evaluación ex post** (v1.23.0, prompt
  complementario y documentos de Interfases del 07-11): cierra el ciclo con las etapas 9 a 15. **Activación** (`activation()`): Fases 1 a 3
  completas y consolidadas (`load()['fases']`: etapa 8 vigente) y experiencia de continuidad confirmada por la persona; si cambia una etapa
  anterior la Fase 4 se cierra. **Etapa 9:** `preload()` (puro) arma identificación, tabla 2.1 (todos los criterios del diseño con logro inicial;
  pendientes en blanco, cruzando 2.1 de la ficha con el diseño por `match_criteria()`) y pendientes; las etiquetas de 3.1, 3.2 y 6.4 las prepara
  la IA (`build_labels_prompt()`, `parse_labels()` impone máx. 10 palabras y 4 por tabla). `refresh_preload()` rehace la precarga si cambia su
  huella. **Etapa 10:** ficha de 7 secciones (`sections()`, `field_keys()`; las tablas 2.1, 2.2, 3.1, 3.2 y 6.4 se arman con la precarga) y
  checklist de 25 ítems en 8 secciones (3 CRÍTICO: `c2_1` suma por nivel, `c2_2` no regresión, `c8_1` coherencia global). Mismo patrón que
  `implementacion`: `missing_inputs()` es el control de entrada; `system_checks()` resuelve por cálculo (`POR_CALCULO`: c1_2, c2_1 a c2_4, c5_2) y
  manda sobre el modelo; `decide()` aplica la regla del cliente (un resultado desfavorable no rechaza la ficha). La validación guarda un
  `snapshot` con ficha, precarga y etiquetas: las etapas 11 a 15 usan esa versión. **Etapas 11 a 14** como hojas de trabajo sobre
  `local_chatbot_calidad` (etapas 11 a 15; `calidad::run()` despacha a `expost::generate()` con `is_phase4()`): `results()` calcula logro
  inicial y final, variación (pp), promedios, cobertura evaluativa y movimientos de nivel y se entrega al modelo (`results_text()`); nivelación
  = aumento de personas en Adecuado o Avanzado sobre las que estaban en Insuficiente o Básico y profundización = aumento en Avanzado: son
  **estimaciones con los totales por nivel** (la ficha no tiene a cada persona). **Etapa 15:** consolidación (partes 10 a 14, huella
  `stages_fingerprint()`). Pendientes «Parcialmente» o «No» quedan sin niveles (`normalize_pending()`). Tablas `local_chatbot_expost`
  (una por ficha de implementación; `delete_ficha()` la borra) y `local_chatbot_expost_val`. Interruptor `fichaexpost`. La librería de la Fase 4
  son `deploy/libreria_m3/08` a `11` (`08` y `09` salen del código: `verificar_libreria_m3.php` avisa del desfase), tareas `m3x9` a `m3x14`.
  `verificar_expost.php` prueba con el caso del ejemplo del cliente. El quinto botón de `modulo3_setup` es «Ir a evaluación ex-post»
  (`ficha_expost.php`), en la hoja «Fase 4: …».
