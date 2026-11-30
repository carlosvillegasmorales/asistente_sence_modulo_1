# Plan de implementación — Módulo 1: Núcleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras

Borrador del 30-11-2026. Fuente: `Documentos Cliente/Especificaciones Modulo 1/` (Arquitectura, Prompt maestro, Especificación TI)
y `Documentos Cliente/Conocimiento/` (documentos 1 a 5). Curso del cliente: **curso 10** del VPS del cliente; copia de
trabajo: **curso 25** del VPS propio.

## 1. Qué se construye

El nuevo Módulo 1 deja el chat de tres modos y pasa al mismo patrón de los Módulos 2 y 3: **un solo asistente, sin chat,
que publica páginas por etapa** que la persona edita, ajusta (formulario de ajustes) y acepta. Seis pestañas:

| Pestaña | Producto del asistente | Lo que calcula el código (no la IA) |
|---|---|---|
| 1. Bienvenida y perfilamiento | Página de bienvenida (≤ 300 palabras) | Control de entrada P1–P12, calendario estimado con P12 y los tiempos de referencia |
| 2. Diagnóstico autoaplicado | Síntesis de resultados (≤ 150 palabras) | Nivel declarado, demostrado y final por dimensión (D1–D8), alertas y hasta 3 prioridades |
| 3. Ruta formativa base | 4 unidades × 4 etapas: lectura, caso, propuesta de solución, quiz | Nivel de cada unidad, controles del quiz, resultado del primer intento por criterio |
| 4. Proyecto integrador | Problema contextualizado y realimentación por criterio | Puntaje 7–28, nivel de integración, contraste con la autoevaluación, brechas al PDP |
| 5. PDP y apoyos | Redacción de metas y apoyos (microcápsula, caso breve, desafío) | Síntesis de evidencia, prioridad de cada brecha, metas y brechas en espera, tipo de apoyo |
| 6. Articulación | Propuesta de actualización del PDP | Lectura de resultados de los Módulos 2 y 3 por dimensión y reglas de actualización |

Regla de siempre: **el asistente no califica ni certifica**. El puntaje del proyecto es realimentación formativa y no
toca el libro de calificaciones.

## 2. Decisiones de base (recomendadas; las marcadas con ◆ requieren visto bueno del cliente)

| N.º | Decisión | Recomendación | Motivo |
|---|---|---|---|
| D-1 ◆ | Quiz de cada unidad (Especificación TI §7.1) | **Opción A** (✅ construida en `M1-v1.44.0`): quiz interactivo dentro de la página del asistente, con registro del primer intento por criterio. El GIFT queda como descarga opcional. | Es la que recomienda el cliente y la sección 7 es «Decisiones para TI»: no espera una respuesta del cliente. Evita 4 cuestionarios por persona. |
| D-2 ◆ | Actividades nativas (Elección, Base de datos, Feedback) o páginas del plugin | **Páginas del plugin**, como `ficha_exante.php`. | El cálculo queda en código y probado, el seudónimo se aplica antes de la IA y se reutilizan [REVISAR], ajustes y registro, como pide la Especificación TI §1. |
| D-3 | Convivencia con el Módulo 1 actual | El motor nuevo se activa **por curso** (ajuste `m1curso` + interruptor `modulo1v2`). El curso 6 («Ex-Módulo 1») sigue con el motor actual mientras haya personas en él. | No rompe a las 7 personas inscritas y permite retroceder sin desplegar. |
| D-4 ◆ | Chat flotante en el nuevo curso | Oculto en el curso del Módulo 1 nuevo («no conversa como chatbot»). | Arquitectura §9.1. |
| D-5 ◆ | Tramos del nivel de integración (7–28) | Ningún documento los define; el ejemplo 4.4 fija solo 20 = «Integración parcial». Proponer al cliente: 7–13 inicial · 14–20 parcial · 21–28 lograda, en una constante fácil de cambiar. | No inventar la regla: queda como propuesta hasta su confirmación. |
| D-6 ◆ | Personas del curso viejo | Parten de cero en el nuevo: el diagnóstico de 5 dimensiones no se traduce al de 8. | Instrumentos incompatibles. |
| D-7 | Tablas | Tablas nuevas `local_chatbot_m1_*`; las del Módulo 1 actual no se tocan. | Convivencia (D-3) y migración limpia. |
| D-8 | Versión | Fases como versiones menores (`M1-v1.36.0` en adelante), cada una con su interruptor en `ux::DEFAULTS`. | Patrón del proyecto: se retrocede apagando, no bajando código. |

## 3. Qué se reutiliza de los Módulos 2 y 3

| Pieza existente | Uso en el Módulo 1 |
|---|---|
| Fila por etapa con `estado` y `generacion`, `request()` / `run()` con candado, `espera.js` (`calidad`, `diseno`) | Motor de todas las páginas del asistente |
| Formulario tipado de `exante` (`sections()`, `clean()`, `missing_inputs()`, `T_UNA`, `T_VARIAS`…) | Ficha de perfil, diagnóstico, formulario del proyecto, preferencia de apoyo |
| `centro_recursos` + `material_ui` (lista de productos por persona, estructura, [REVISAR] con botones, versiones, aprobación) | Las 16 páginas de la ruta base y los apoyos del PDP |
| Cuestionario desde una fuente JSON (`recurso_export`: GIFT, Apps Script) | Fuente del quiz interactivo |
| Etapa 8 del Módulo 2 (`build_eval_prompt()`, `parse_eval()`, `supported_score()`, `band()`) | Realimentación del proyecto con la rúbrica de 7 criterios |
| `implementacion::list_designs()` / `get_design()`, rúbrica de 9 criterios de la Etapa 8, `documento_reflexion` | Lectura de resultados de los Módulos 2 y 3 en la pestaña 6 |
| `kb_router` + `cargar_libreria.php --ambito` | Librería del ámbito `m1`, repartida por tarea |
| `pseudonymizer`, `provider_factory`, `exante::generate_steady()` | Llamadas a la IA |
| `tablero_m2` / `tablero_m3` (`facts()` → `program()`, `agent()`, `notices()`) | Tablero del Módulo 1 (3 vistas) |
| `ruta_m3`, `modulo3_setup` + `configurar_modulo3.php` | Barra de las 6 pestañas y botones en el curso, ubicados por nombre de sección |

## 4. Fases

Cada fase se entrega desplegable y apagable, con su verificador `cli/verificar_*.php`, cadenas en `lang/en` y `lang/es`,
entrada en `CHANGES.md` y revisión visual con Playwright. Se prueba primero en el curso 25 del VPS propio.

### Fase 0 — Preparación (sin IA)

- Respuestas del cliente a las decisiones ◆ y a las preguntas de la sección 6.
- ✅ **Librería del Núcleo** (hecho el 30-11-2026, rama `modulo1-nucleo`, sin commitear):
  - `tools/libreria/generar_libreria_nucleo.py` convierte los Word del cliente (Arquitectura y documentos 1 a 5) en
    `deploy/libreria_nucleo/00…16_*.md`, con las marcas `{ruta: …}`. Es determinista y avisa si el reparto nombra un
    apartado que el documento ya no tiene. **Si el cliente cambia un Word, se vuelve a correr.**
  - Ámbito propio **`nucleo`** (`kb_store::AMBITO_NUCLEO`), no `m1`: el `m1` es la base del Tutor del Módulo 1 anterior,
    que sigue en uso en el curso 6, y cargar ahí mezclaría las dos librerías.
  - 25 tareas (`kb_router::TAREAS_NUCLEO`): `n1` bienvenida, `n2` diagnóstico, `n3u{1-4}e{1-4}` ruta base (unidad, etapa),
    `n4` proyecto, `n5` PDP, `n5u{1-4}` apoyo de una meta de la unidad, `n6` articulación. Cada una recibe entre 17 y 72 mil
    caracteres, bajo el presupuesto de 220 mil.
  - La clave de la parte E, la correspondencia de ítems y las reglas de las situaciones van con `{ruta: ninguna}`: los
    niveles los calcula el código y el modelo no puede mostrarlos. La etapa del caso no ve la propuesta de solución de
    referencia y cada unidad ve solo sus documentos.
  - **Regla para el código del Núcleo: pedir la librería con `kb_router::select_known()`**, nunca con `select()`: ante una
    tarea mal escrita, `select()` entrega la librería completa (clave incluida) y `select_known()` no entrega nada.
  - Verificador `cli/verificar_libreria_nucleo.php` (74 casos). Se carga con
    `cli/cargar_libreria.php --dir=… --ambito=nucleo` (no hace falta migrar la base: el campo `ambito` ya existe).
- ✅ **Tablas** (hecho el 30-11-2026, `M1-v1.36.0`, versión `2026113000`): diez tablas `local_chatbot_nucleo_*` —perfil,
  diag, pagina (toda página del asistente, con el patrón de los Módulos 2 y 3), intento (quiz), proyecto, pdp, meta, pdp_ver,
  ajuste y resultado—. Se definen una sola vez en `db/upgradelib.php`; `upgrade.php` las crea y `install.xml` trae las mismas
  (`verificar_esquema_nucleo.php` lo comprueba campo por campo). El diseño sirve para la opción A del quiz (ítems en
  `pagina.estructurado`, intentos en `intento`) y también para la B (los intentos llegarían desde el cuestionario de Moodle).
  **No probadas aún contra una base real**: no hay Moodle local; la prueba es correr `upgrade.php` en el VPS propio.
- ✅ **Ruta, página de entrada y preparación del curso** (hecho el 30-11-2026, `M1-v1.36.1`):
  - `classes/ruta_nucleo.php`: barra de las 6 pestañas con las reglas de la Arquitectura (§2.1). `nucleo.php`: página de
    entrada con la barra y un aviso de «en construcción» en cada pestaña.
  - Interruptor `nucleo` (apagado por defecto) y ajuste `nucleocursos` (D-3). El chat se oculta con el ajuste existente
    `nochatcourses` (D-4).
  - `cli/configurar_nucleo.php --curso=ID [--encender] [--simular]`: lista de cursos, sin chat y un botón al final de cada
    pestaña, ubicada por su nombre. **Los textos de los botones son provisionales** (pregunta 6). En el curso del cliente no
    se corre hasta que lo autorice.
  - Las restricciones de acceso que trae el curso 10 están vacías (`{"op":"&","c":[]}`): no apuntan a nada y no estorban.
  - Pendiente de confirmar: el nombre de la pestaña 6. La Arquitectura dice «Articulación con el ecosistema» y el curso 10,
    «Articulación con otros Módulos del Ecosistema».

### Fase 1 — Pestañas 1 y 2: perfil, bienvenida y diagnóstico

✅ Construida el 30-11-2026 (`M1-v1.37.0`): ver `CHANGES.md`. Decisiones tomadas al implementar:
- El calendario usa el punto medio de cada tramo de P12 (menos de 1 hora: 0,75 h; 1 a 2: 1,5; 2 a 4: 3; más de 4: 4,5). Con
  1 a 2 horas la ruta toma 9 semanas. Confirmar con el cliente si prefiere otro criterio.
- Nivel declarado: menos de 3,0 inicial; de 3,0 a menos de 4,0 intermedio; 4,0 o más avanzado (un promedio de 3,95 es
  intermedio).
- La bienvenida y la síntesis del diagnóstico las escribe el asistente; el calendario y la matriz los arma el código y no se le
  piden al modelo.
- La pregunta final del diagnóstico es obligatoria; la parte F admite de cero a tres ámbitos.
- Los textos de las condiciones de uso salen de la Arquitectura (§3.1 y §9); la casilla usa el texto de la Especificación TI.
  El cliente puede querer su propio texto (el curso 10 ya trae «Trabajo con el asistente y uso responsable de la IA»).

- Ficha de perfil P1–P13 (documento 3, §2) con aceptación de condiciones; P1–P12 obligatorios.
- Bienvenida: el código calcula el calendario (diagnóstico 20 min, unidad 2 h, proyecto 4 h, PDP 1 h, con P12) y la IA
  redacta el texto. Sector o curso impreciso → escenario general con [REVISAR].
- Diagnóstico: partes A–F y pregunta final. **Cálculo puro** (`classes/m1_diagnostico.php`): promedio por dimensión
  (< 3,0 / 3,0–3,9 / ≥ 4,0), situación con clave 2/1/0, nivel final = el menor, alertas y prioridades en el orden de §4.5.
  La página de resultados muestra la matriz desde el código; la IA solo escribe la síntesis.
- Verificador con los casos del documento 3 y del ejemplo del PDP (documento 5, §7).

### Fase 2 — Pestaña 3: ruta formativa base (la más grande)

✅ Etapas 1 a 3 construidas el 30-11-2026 (`M1-v1.38.0`) y ✅ **quiz (etapa 4) el 30-11-2026 (`M1-v1.44.0`)**, opción A de la
Especificación TI §7.1: ver `CHANGES.md`. Con el quiz, cada unidad se completa al responder su primer intento y las pestañas 4 a
6 se abren para las cuentas reales. Falta probarlo con la IA real en el VPS propio.

- 16 productos por persona (4 unidades × 4 etapas), generados **a pedido**, uno por vez, con confirmación entre etapas.
- Nivel de la unidad por código: el menor entre sus dimensiones; una alerta de brecha no percibida fuerza el nivel inicial.
- Formatos del documento 2.9 en el prompt; nota de contexto y encabezado armados por el código.
- Caso con la sección editable «Mi análisis»; la propuesta de solución la muestra al lado, sin calificarla.
- **Quiz interactivo** (D-1): la IA entrega JSON; el código revisa 10 ítems, cobertura 3-4-3, cada letra correcta 2 o 3 veces,
  la correcta no es la más larga y realimentación por alternativa. Si falla, regenera una vez y si no, avisa. Guarda el
  primer intento por criterio y calcula la brecha (la mitad o más de los ítems incorrectos). GIFT como descarga opcional.
  Construido así en `classes/nucleo_quiz.php`; además, el código **ordena** los ítems en sus posiciones (cada posición conserva
  su criterio y su tipo) y **reparte la clave** él mismo cuando la realimentación no nombra letras.
- Interruptor `rutabasem1`.

### Fase 3 — Pestaña 4: proyecto integrador

- Problema propuesto (documento 4.1): el código completa los espacios entre corchetes con el perfil; si falta P11, lo pide.
- Formulario A–G (documento 4.2) con autoevaluación y archivo opcional.
- Evaluación con el patrón de la Etapa 8: la IA asigna nivel y justificación por criterio; el código suma, fija el nivel
  de integración (D-5), arma el contraste con la autoevaluación y las brechas al PDP (documento 4.3, §4.3).
- Versión revisada con la rúbrica completa y los criterios que cambiaron de nivel. Calibración con el ejemplo 4.4.

✅ Construida el 30-11-2026 (`M1-v1.40.0`): ver `CHANGES.md`. Decisiones tomadas al implementar:

- El problema lo contextualiza el **código** (tabla de la sección 6 del documento 4.1), no el asistente: es una regla fija y así
  no puede cambiar las actividades ni la rúbrica. El prompt maestro dice que lo hace el asistente; el resultado es el mismo.
  La descripción del grupo sale de P11 y P7 («20 personas participantes (personas desocupadas y escolaridad heterogénea)»):
  no alcanza la redacción del ejemplo 4.4, que usa datos que la ficha no pide (edad, programa).
- La página de realimentación la **arma el código** con los textos del asistente (patrón de la Etapa 8 del Módulo 2): síntesis,
  realimentación por criterio, contraste, brechas, siguiente paso y, en la revisada, los cambios de nivel.
- Una sola versión revisada; no se abre con el PDP validado. El PDP avisa si el proyecto se reevaluó después de crearlo.
- **Por confirmar con el cliente**:
  - los tramos del nivel de integración (D-5): 7–13 inicial, 14–20 parcial, 21–28 lograda;
  - una diferencia en el ejemplo 4.4: el criterio 7 queda en desarrollo y la página dice «D7 y D8, prioridad media», pero el
    PDP del mismo ejemplo (documento 5, §7) marca D8 como prioridad del diagnóstico, y la regla del 4.3 (§4.3) la haría alta.
    El código aplica la regla (alta), que de todos modos es preliminar: el PDP recalcula;
  - el enlace «Ver el ejemplo» lleva a la sección 3 del curso, donde el cliente publica el ejemplo incrustado.

### Fase 4 — Pestaña 5: PDP y apoyos adaptativos

- Preferencia de apoyo (una pregunta).
- **Cálculo puro** (documento 5, §2): síntesis de evidencia por dimensión (diagnóstico, quiz, proyecto), prioridad alta,
  media o de profundización, hasta 3 metas y brechas en espera, tipo de apoyo según dónde aparece la brecha y el tope de
  un desafío si P12 es menor a una hora.
- La IA redacta las metas y un apoyo por meta, como materiales del Centro (microcápsula, caso breve, desafío).
- Editar, aceptar o descartar cada meta (la primera en espera ocupa el lugar); entrega y realimentación del desafío;
  registro de versiones. Validar el PDP cierra el módulo y abre la pestaña 6.

✅ Construida el 30-11-2026 (`M1-v1.39.0`): ver `CHANGES.md`. Decisiones tomadas al implementar:

- Los apoyos son páginas del asistente (`nucleo_pagina`, `ref` = id de la meta), no materiales del Centro: no necesitan el
  plan, la curaduría ni las descargas del Centro, y así comparten el motor de las demás páginas del Núcleo.
- La aceptación de cada meta se guarda en la síntesis del PDP (`aceptadas`), sin columna nueva. Si el asistente vuelve a
  redactar una meta, hay que aceptarla de nuevo.
- Entregar el desafío deja la meta en «evidencia presentada»; la realimentación (una sola) la completa si declara los criterios
  de logro cumplidos (§3.3: «el desafío realimentado como logrado»), y entonces entra la primera brecha en espera (§2.3).
  Si no los declara cumplidos, la meta vuelve a «en curso».
- Confirmar una microcápsula o un caso breve deja la meta «en curso».
- En la síntesis, cuando una dimensión tiene dos criterios de la rúbrica con niveles distintos, se muestran los dos (el ejemplo
  §7.1 muestra uno). Las fortalezas se eligen por puntaje (avanzado en el diagnóstico, destacado o logrado en el proyecto): con
  el ejemplo de Marcela salen D1, D2 y D6; el documento nombra D2 y D6.
- **Por confirmar con el cliente**: la redacción de la pregunta de preferencia («¿Qué tipo de apoyo le resulta más útil para
  avanzar en sus metas?»), que el documento no trae textual.

### Fase 5 — Pestaña 6: articulación con los Módulos 2 y 3

- Lector de resultados por dimensión (documento 5, §6.1): ítems críticos de la ficha ex ante (D1), los 9 criterios de la
  Etapa 8 (el 9 no cuenta), logro y observaciones del Módulo 3 (Fases 1 y 2) y documento de reflexión (Fase 4).
- Reglas de actualización (§6.2) en código; se calcula al abrir la página, con huella para no proponer dos veces lo mismo.
- La IA redacta la propuesta solo cuando una regla crea, cambia de prioridad o cierra una meta.

✅ Construida el 30-11-2026 (`M1-v1.41.0`): ver `CHANGES.md`. Decisiones tomadas al implementar:

- Los resultados se revisan **al abrir la pestaña 6** (no hay tarea programada): se leen en cualquier curso de la persona en el
  momento que fija la Especificación TI (ficha ex ante validada, Etapa 8 vigente, ficha de registro validada, etapa 15
  consolidada). Un resultado repetido (misma huella) no se vuelve a proponer.
- Las propuestas se muestran **de a una**, la más antigua primero. Al aceptar se vuelve a comprobar el PDP: una nueva meta que ya
  no cabe queda en espera.
- La prioridad «sube» un paso (profundización → media → alta). Una nueva meta de articulación entra con prioridad media y sin
  apoyo adaptativo (el documento 5 no le asigna uno).
- **Por confirmar con el cliente**:
  - la correspondencia del Módulo 3, Fases 1 y 2 («D3 a D6, según el elemento observado»): valoración 3.3 → D3, valoración 3.4
    → D4, logro por criterio bajo el 60 % → D5 e ítems de evidencias del checklist (4.2, 4.5 y 6.1) → D6;
  - el «plan de desarrollo» del documento de reflexión (sección 9) es un cuadro en blanco que la persona llena fuera de la
    plataforma: el contraste de D7 y D8 se hace con las lecciones aprendidas (etapa 12);
  - los cursos de los Módulos 2 y 3 a los que enlaza la pestaña (`--modulo2`, `--modulo3`).

### Fase 6 — Tablero, avisos y cierre

- Tablero del Módulo 1 (Arquitectura §10): vistas individual, agregada y de calidad del agente, con el patrón `facts()`.
- Avisos de pendientes por tarea programada, como `send_m3_notices`.
- Prueba completa con la IA real en el curso 25 y después en el curso 10 del cliente. Actualización del SPEC
  (`tools/matriz/datos_v5.py`), del manual de facilitadores, de `CLAUDE.md` y de `docs/ESTADO_TRABAJO.md`.

✅ Tablero, avisos y encuesta construidos el 30-11-2026 (`M1-v1.42.0`): ver `CHANGES.md` y `docs/GUIA_INSTALAR_NUCLEO.md`.
Decisiones tomadas al implementar:

- La «percepción de utilidad» de la vista de calidad del agente necesitaba una fuente: una encuesta de una pregunta (1 a 5) y
  un comentario, en la pestaña 6 con el módulo cerrado (tabla nueva `local_chatbot_nucleo_encuesta`).
- Los avisos son seis (datos por confirmar, versión revisada recomendada, PDP sin validar, propuestas de articulación, encuesta y
  proceso detenido); los plazos de los dos que se repiten son ajustes del plugin (7 días por defecto).
- Sin filtros de cohorte en la vista «Programa» (los Módulos 2 y 3 los tienen): se agregan cuando haya grupos reales.

✅ **Fase 6b** (30-11-2026, `M1-v1.43.0`): el cliente entregó la «Propuesta de dashboard del Módulo 1» (documento 9, en
`docs/Dashboar y otros/`) y el tablero se rehízo según ella: vistas individual, acumulada (con filtros y mínimo de cinco
personas) y de calidad del agente; indicadores A a G; diez avisos; siete alertas; encuesta de ocho preguntas al validar el PDP;
revisión experta de una muestra de proyectos. Con el mismo envío llegó el perfil ChileValora del facilitador (documento 17), que
ahora está en la librería. Decisiones tomadas al implementar:

- «Organismo ejecutor» es el campo **institución** del perfil de Moodle (la ficha no lo pide); «cohorte», los grupos del curso.
- La pregunta de la microcápsula pasó a ser **interactiva** (el indicador «respuestas correctas» lo necesitaba).
- «Errores recurrentes por ítem» se calcula desde la v1.44.0, **por posición**: como cada persona recibe su propio quiz, la letra
  elegida no se puede comparar entre personas; la posición sí, porque conserva su criterio y su tipo.
- «Por motivo» en las solicitudes de ajuste se muestra como la lista de motivos recientes: el formulario de ajustes es texto
  libre, sin categorías.
- **Por confirmar con el cliente**: los plazos «X» de los avisos (hoy 7 días cada uno) y que «organismo ejecutor» sea la
  institución del perfil de Moodle.

**Pendiente**: la prueba en el curso 10 del cliente (requiere su autorización; la rama ya se unió a `main` el 30-11); el SPEC y el manual de facilitadores siguen describiendo el Módulo 1 anterior (decidir si el Núcleo entra
en la misma matriz o en una propia); el proveedor de privacidad del plugin (falta para todos los módulos).

## 5. Riesgos

| Riesgo | Mitigación |
|---|---|
| Costo y espera: hasta 16 páginas de ruta más proyecto y PDP por persona | Generación a pedido, una etapa por vez; ajustes que regeneran solo lo pedido (reglas de economía del prompt) |
| La librería no cabe en un pedido | Reparto por tarea con `kb_router`; la clave y los cálculos quedan fuera de la IA |
| Quiz mal construido por el modelo | Controles en código y una regeneración automática |
| Juicio de la rúbrica variable | Calibración con el ejemplo 4.4; el código suma y decide el tramo |
| Convivencia con el Módulo 1 actual | Motor por curso (D-3) y tablas propias (D-7) |

## 6. Preguntas para el cliente

1. ¿Aprueban el quiz interactivo dentro de la página (opción A) en vez de cuestionarios de Moodle?
2. ¿Aprueban implementar perfil, diagnóstico y formularios como páginas del asistente en vez de actividades nativas?
3. ¿Cuáles son los tramos del nivel de integración del proyecto (7 a 28)?
4. ¿Se retira el chat flotante del Módulo 1? ¿Y en los Módulos 2 y 3?
5. ¿Qué pasa con las 7 personas del «Ex-Módulo 1»: terminan allí o pasan al nuevo desde cero?
6. ¿El curso 10 es el definitivo? ¿Su equipo seguirá editando las presentaciones o podemos poner los botones con un guion?
7. ¿Los resultados del Módulo 1 nuevo deben pasar al Módulo 2 (por ejemplo, matricular al terminar el perfil, como hoy
   hace `perfilm2`)?
