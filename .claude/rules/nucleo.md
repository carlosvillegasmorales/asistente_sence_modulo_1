---
paths:
  - "**/*nucleo*"
  - "deploy/libreria_nucleo/**"
  - "docs/PLAN_MODULO1_NUEVO.md"
  - "moodle/public/local/chatbot/classes/kb_router.php"
---

# Módulo 1 «Núcleo del Ecosistema de Aprendizaje Adaptativo»

Se carga sola cuando se toca un archivo de este módulo. Texto movido desde el `CLAUDE.md` raíz (sin cambios); las reglas generales del proyecto siguen allá.

## Arquitectura

- **Módulo 1 «Núcleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras»** (nuevo Módulo 1, en
  construcción en la rama `modulo1-nucleo`; plan en `docs/PLAN_MODULO1_NUEVO.md`; curso 10 del cliente, copia en el curso 25
  del VPS propio). Su librería es `deploy/libreria_nucleo/`, generada con `tools/libreria/generar_libreria_nucleo.py` desde
  `Documentos Cliente/Conocimiento/` y la Arquitectura, en el ámbito **`nucleo`** (no `m1`, que es la base del Tutor del Módulo 1
  anterior) y repartida en las 25 tareas de `kb_router::TAREAS_NUCLEO`. La clave de la parte E y la correspondencia de ítems del
  diagnóstico van con `{ruta: ninguna}`: los calcula el código. Pedir la librería con **`kb_router::select_known()`**, que ante
  una tarea desconocida no entrega nada (`select()` entregaría todo). Verificador `verificar_libreria_nucleo.php`.
  Sus diez tablas `local_chatbot_nucleo_*` (v1.36.0) se definen **una sola vez** en `db/upgradelib.php`
  (`local_chatbot_nucleo_tablas()`): `upgrade.php` las crea e `install.xml` trae las mismas. Si se cambia una tabla, el cambio va
  en los dos (y en su propio paso de `upgrade.php`); `verificar_esquema_nucleo.php` compara ambos campo por campo con las clases
  XMLDB de Moodle, sin base de datos.
  Desde v1.36.1: `classes/nucleo.php` (reglas comunes: activación, condiciones de uso con la regla de RU-CONS-002, ficha
  completa), `classes/ruta_nucleo.php` (barra de las 6 pestañas; `model()` puro), página `nucleo.php?courseid=ID&pestana=N` y
  `cli/configurar_nucleo.php --curso=ID [--encender] [--simular]` (`classes/nucleo_setup.php`). **Solo funciona con el
  interruptor `nucleo` encendido (apagado por defecto) y el curso en el ajuste `nucleocursos`**; el chat se oculta con
  `nochatcourses`. Trato de «usted» en todo texto del Núcleo (prompt maestro). Verificador `verificar_nucleo.php`.
  Desde v1.37.0 (Fase 1, pestañas 1 y 2): `nucleo_perfil` (ficha P1–P13 y calendario), `nucleo_instrumento` (instrumento y clave,
  **generado** por `tools/libreria/generar_instrumento_nucleo.py`), `nucleo_diagnostico` (niveles, alertas y prioridades por
  código), `nucleo_prompt` (prompt maestro textual por bloques, **generado** por `tools/libreria/generar_prompt_nucleo.py`: no
  editar a mano) y `nucleo_asistente` (pedidos y páginas, mismo motor de los Módulos 2 y 3). El calendario y la matriz de brechas
  los arma el código; el modelo escribe solo la bienvenida y la síntesis. Verificador `verificar_nucleo_fase1.php`.
  Desde v1.38.0 (Fase 2, ruta base, etapas 1 a 3): `nucleo_unidades` (aprendizaje esperado y criterios fijos de las cuatro
  unidades, **generado** por `tools/libreria/generar_unidades_nucleo.py`); páginas `uXeY` (`nucleo::stage_type()`) con
  `nucleo_asistente::task_of()`, `unit_text()`, `stage_open()` y `stage_warnings()`. Verificador `verificar_nucleo_fase2.php`.
  Desde v1.44.0, **el quiz de cada unidad (etapa 4)**: opción A de la Especificación TI §7.1 (la sección 7 es «Decisiones para
  TI», no espera al cliente). `classes/nucleo_quiz.php`: el asistente entrega diez ítems en JSON y el código los ordena en sus
  posiciones (`layout()`: cada posición conserva criterio y tipo, desde `nucleo_unidades` 'quiz'), reparte la clave
  (`balance_key()`, solo si la realimentación no nombra letras), revisa el formato (`issues()`) y pide una versión corregida una
  vez (`corrections_text()`, `better()`). La página es interactiva (`nucleo_form::quiz_form()`/`quiz_result()`); cada intento va a
  `local_chatbot_nucleo_intento` y **el primero completa la unidad** y alimenta el PDP (`grade()`: brecha con la mitad o más
  incorrectos). GIFT opcional armado por el código (`gift()`, `nucleo.php?action=gift`). El tablero calcula «errores recurrentes
  por ítem» **por posición** (la letra no se puede comparar entre quizzes distintos). Verificador `verificar_nucleo_quiz.php`.
  Desde v1.45.0, **a la par de los Módulos 2 y 3** (lo piden los documentos): `tablero_nucleo.php` usa el mismo panel de
  `tablero_m3.php` (clases `m1-dash`/`m2d-*`, tarjetas, barras, «Descargar PDF» con `pdfm2` y `js/pdf_tablero.js`; desde v1.46.4 se entra con el botón flotante, interruptor `fabnucleo`, como `fabm2`/`fabm3`); las secciones
  editables y el producto de las páginas usan el editor de Moodle (`nucleo_asistente::editable()`, `edit()`, `plain_text()`;
  `&editarpag=ID`, porque `&editar` ya abre la ficha de la pestaña 1). Una sección editable se guarda en HTML: para saber si está
  vacía o mandarla al asistente usar `plain_text()` / `response_for_prompt()`, nunca `trim()`. Verificador
  `verificar_nucleo_paridad.php`.
  **Desde v1.47.0 las páginas de `nucleo.php` siguen el esquema de las etapas de los Módulos 2 y 3** (el cliente, 30-11: la
  experiencia debe ser igual, porque esos están validados): marco de 980 px, chips de unidades y etapas, «Esta etapa incluye:»
  (`nucleo_asistente::INCLUYE`), producto directamente en el editor con «Aceptar esta etapa» / «Guardar cambios», revisión
  automática con «Pedir lo que falta», ajustes siempre a la vista, Word y pie «Regresar al curso» / «Avanzar a …»
  (`ruta_nucleo::next_screen()`). Al cambiar algo visible del Núcleo, compararlo con `calidad.php`/`diseno.php` y mantener
  `verificar_nucleo_paridad.php` al día.
  **Desde v1.46.5 las pestañas del curso van ABIERTAS, como en los Módulos 2 y 3** (el cliente, 30-11: «No deben estar
  bloqueadas, iguales lógica que los otros módulos»; prevalece sobre la Especificación TI §2): `configurar_nucleo.php` ya no
  pone restricciones salvo con `--condiciones`, y `--sin-condiciones` las quita. Lo de la v1.46.0 queda disponible, apagado:
  Desde v1.46.0, **condiciones de habilitación del curso** (Especificación TI §2): `classes/nucleo_bridge.php`, mismo patrón que
  `course_bridge` del Módulo 1 anterior. Cinco actividades URL **ocultas en la portada** (`visibleoncoursepage = 0`, necesita
  `allowstealth`) con finalización manual: `NC-PASO-PERFIL`, `-DIAG`, `-RUTA`, `-PROY`, `-PDP`; cada una abre la pestaña siguiente
  (restricción de la sección, `availability_with()` conserva las condiciones del cliente) y la finalización del curso exige las
  cinco. `nucleo.php` llama a `sync()` al cargar. Las crea `configurar_nucleo.php` (que además pone al día a las personas
  inscritas; `--sin-condiciones` retrocede). Quien ignora restricciones (admin, profesorado con edición) ve todas las pestañas:
  revisar con una cuenta de estudiante. Verificador `verificar_nucleo_condiciones.php`.
  Desde v1.43.0 (Fase 6b): **el tablero sigue la «Propuesta de dashboard del Módulo 1» del cliente** (documento 9 en
  `docs/Dashboar y otros/`): `tablero_nucleo` (+ `tablero_nucleo.php?courseid=ID&vista=mio|programa|agente`) con el patrón
  `facts()` → `program()` (grupos A–F, `filter()` y `visible()`: con un filtro de menos de cinco personas no se muestra nada),
  `agent()` (grupo G), `alerts()` (sección 5) y `notices()` (los diez avisos de la sección 4, plazos `nucleoplazo*`); tarea
  `send_nucleo_notices` (proveedor `avisonucleo`). Encuesta de ocho preguntas al validar el PDP (tabla
  `local_chatbot_nucleo_encuesta`) y revisión experta de proyectos para la calibración (`local_chatbot_nucleo_revision`).
  Datos que alimentan el tablero: respuesta de la microcápsula (`[[RESPUESTA: x]]`), ajuste explicado por una regla
  (`[[REGLA: …]]`), `editadas` y `completadas_por` en la síntesis del PDP (`nucleo_pdp::mark()`). «Organismo ejecutor» = campo
  institución del perfil de Moodle. Interruptores `tableronucleo` y `avisosnucleo`. El perfil ChileValora del facilitador está en
  la librería (`17_perfil_chilevalora.md`, generado por `tools/libreria/generar_perfil_nucleo.py`). Guía:
  `docs/GUIA_INSTALAR_NUCLEO.md`. Verificador `verificar_nucleo_fase6.php`.
  Desde v1.41.0 (Fase 5, pestaña 6): `nucleo_articulacion` lee los resultados de la persona en los Módulos 2 y 3 (`collect()`,
  en cualquier curso), los asocia a las dimensiones y aplica las reglas del documento 5, §6.2 en funciones puras (`dims_*`,
  `effects()`); `scan()` corre al abrir la pestaña 6 y cada hora en la tarea `send_nucleo_notices` (desde v1.46.2, Especificación TI §6: el resultado se procesa al validarse en el otro módulo; la tarea también hace redactar la propuesta) y registra cada resultado en `nucleo_resultado` con su huella. Página
  `articulacion` (`ref` = id del resultado; los efectos van en `estructurado`), una por resultado con efecto; `accept()` y
  `discard()` registran la versión del PDP. Cursos de los Módulos 2 y 3: ajustes `nucleom2curso` y `nucleom3curso`
  (`configurar_nucleo.php --modulo2 --modulo3`). Verificador `verificar_nucleo_fase5.php`.
  Desde v1.40.0 (Fase 3, pestaña 4): `nucleo_proyecto_doc` (problema, formulario A–G y rúbrica, **generado** por
  `tools/libreria/generar_proyecto_nucleo.py`) y `nucleo_proyecto` (puro: problema contextualizado con la ficha, formulario,
  regla 2, puntaje, nivel de integración —tramos `BANDAS`, propuesta D-5 por confirmar—, contraste, brechas, página de
  realimentación). Página `proyecto` (`ref` = id de la versión); el asistente devuelve JSON con niveles y textos. Una sola versión
  revisada. Archivo complementario en el área `nucleo_proyecto` (lib.php la sirve solo a su dueño). Verificador
  `verificar_nucleo_fase3.php` (ejemplo 4.4).
  Desde v1.39.0 (Fase 4, pestaña 5): `nucleo_pdp` calcula en funciones puras la evidencia por dimensión (diagnóstico, quiz,
  proyecto), la prioridad, hasta tres metas, las brechas en espera, el apoyo de cada meta y el plazo; el asistente solo redacta
  (JSON de metas en la página `pdp`, `ref` = id del PDP; apoyos `microcapsula|casobreve|desafio|desafiofb`, `ref` = id de la
  meta, `nucleo.php?pestana=5&meta=ID`). La aceptación de cada meta va en la síntesis del PDP (`aceptadas`). La pestaña se abre
  con el proyecto realimentado (Fase 3, aún no construida): para probarla en el VPS hay que crear intentos y proyecto de prueba.
  Verificador `verificar_nucleo_fase4.php` (PDP de Marcela Rojas, documento 5, §7).
