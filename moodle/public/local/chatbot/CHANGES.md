# Changelog

## M1-v1.51.0 (2026-12-16)

**Se quita el Módulo 0 «Calidad de la plataforma»**: el cliente desistió el 16-12-2026. El código completo (v1.48.0 a v1.50.0)
queda en la etiqueta git `modulo0-archivado`, por si se retoma.

- Se borran las páginas, clases, CLI, verificadores, textos, documentos de conocimiento y cadenas del Módulo 0, su interruptor,
  sus ajustes, su tarea programada, el nodo «Mis consentimientos» y la condición de inicio que había agregado en la ficha
  ex-ante del Módulo 2. `gemini_client` vuelve a su versión anterior (sin el nivel de pensamiento).
- Paso de migración `2026121600`: borra las siete tablas `local_chatbot_m0_*` con sus datos, los campos de perfil del piloto
  (`m0lineabase`, `m0durante`, `m0expost`, `m0cuentaprueba`) con su categoría, y los ajustes `ux_modulo0`, `m0cursos` y los
  datos institucionales. En un sitio que nunca tuvo el Módulo 0 no borra nada.
- Los documentos del envío de Interfases salen del repositorio (siguen en el historial de git).

## M1-v1.50.0 (2026-12-15)

**Módulo 0: tarea 2, valorar el autorreporte, y registro de valoración** (prompt maestro 0.7, tarea 2; K1 §3; K2).

- Al aceptarse una ficha ex ante, durante o ex post, la cola valora las diez tendencias (antes la llamada quedaba pendiente).
  Reparto de trabajo (0.8 §1): el código convierte las opciones cerradas en el nivel declarado del sistema (K1 §3.2) y junta, por
  tendencia, los ítems de declaración y de práctica de la matriz (K2 §2 a §4) en `datos_calculados`; el asistente verifica las
  descripciones, baja un 3 sin ejemplo verificable y determina el nivel demostrado; el código combina declarado y demostrado
  con la tabla fija (K2 §1.1) y asigna la marca. Si el asistente informa otro nivel final u otra marca, se registra el de la
  tabla y queda una alerta (`classes/m0_valoracion.php`).
- La conversión va por el sentido de cada opción, no por su posición: la C4 del anexo empieza por «Sí» (K1 dice «primera
  opción (ausencia) → 1»). D2 «informe o presentación» sin instrumento estructurado se convierte en 1 (interpretación de TI,
  D-12); el asistente verifica igual.
- Tabla nueva `local_chatbot_m0_valor` (registro de valoración, 0.8 §12): una fila por llamada y tendencia, con nivel del
  sistema, declarado, demostrado, final, marca, incoherencia, caso límite, ítems y fragmentos citados y versiones. Sin `userid`,
  fuera del libro de calificaciones y sin vista para la persona ni el equipo (0.1 §3.3). Paso de migración `2026121505`.
- Salidas rechazadas (cuentan como falla y se reintentan): tendencias que faltan o se repiten, niveles fuera de 1 a 3, un
  declarado mayor que el del sistema, una incoherencia descartada con demostrado 3, otro momento u otra ficha.
- `m0_borrar_prueba.php` borra también las valoraciones de las cuentas de prueba.

Verificadores: `verificar_modulo0.php` 99 casos, `verificar_esquema_m0.php` 16. Versión `2026121505`.

## M1-v1.49.0 (2026-12-15)

**Módulo 0, Fase B (primera parte): pestaña 3, inicio del Módulo 2, traspaso al Núcleo y seguimiento del piloto.**

- **Pestaña 3 del grupo de control** (0.1 §6): ficha durante (Anexo 2) y ficha ex post (Anexo 3), una sección por página, con
  la misma verificación del asistente (tarea 1) y devolución por campo que la línea base. La durante se abre con la línea base
  enviada y la ex post con la durante; con cursos en ejecución, además, «Ficha durante/ex post habilitada» (`m0::form_open()`).
  Precarga desde la ficha anterior con su origen (`m0_fichas::preload()`): el plan de la ex ante y, en la ex post, el plan, la
  primera y la última fecha y los participantes de la durante. Al aceptarse la ex post se muestra el cierre.
- **Condición de inicio del Módulo 2 en el piloto** (0.8 §9): en la ficha ex-ante, el asistente no inicia sin la aceptación
  vigente, el perfil **aceptado** y «Línea base enviada» (`m0::m2_gate()`); la página dice qué falta y lleva al Módulo 0. Fuera
  de un piloto activo no cambia nada. Se exige el perfil aceptado porque en la prueba del 15-12 una cuenta con el perfil devuelto
  envió la línea base.
- **Traspaso al Núcleo** (0.8 §9; pauta 8.2): al aceptar la declaración de la plataforma y al aceptarse el perfil, el grupo de
  prueba pasa perfil y aceptación a los cursos de `nucleocursos` (`m0::transfer_to_nucleo()`). Llena un perfil vacío o
  incompleto; nunca pisa uno completo.
- **Seguimiento del piloto** (`m0_seguimiento.php`, 0.1 §8 y 0.9 §3), para el equipo: avance y matrícula por código (etapa
  completada, estado de cada ficha, módulo en que corresponde matricular y días sin actividad), filtros, exportación a planilla,
  composición y balance del perfil (10 puntos porcentuales) y alertas (consentimientos pendientes, grupo bajo el tamaño de
  referencia, desbalance). Sin valoraciones ni nombres: el botón «Matricular en…» inscribe la cuenta vinculada al código sin
  mostrarla (solo para quien puede matricular en el curso de destino). Cursos de destino: `nucleom2curso`, `nucleom3curso` y el
  primero de `nucleocursos`.

  Las cuentas de prueba aparecen con su marca (el protocolo las recorre con matrícula secuencial), pero no cuentan en la
  composición, el balance, las alertas ni la exportación. En el grupo de control, una ficha devuelta se muestra como lo
  pendiente aunque la ex post ya esté aceptada.

Probado en el VPS propio con el modelo real (cuentas de prueba de ambos grupos y del equipo). Verificador del Módulo 0: 91 casos. Sin cambios en la base: versión `2026121504`.

## M1-v1.48.3 (2026-12-15)

**Módulo 0: más tiempo por intento y registro de los intentos fallidos.** En la prueba con el modelo real, la ficha ex ante del
grupo de prueba tardó 195 s: el primer intento se cortó a los 150 s y no quedó registrado por qué, porque el segundo resultó.

- Cada intento al modelo tiene ahora 240 s (`m0_cola::MAX_SEGUNDOS`): un intento lento termina en vez de empezar de nuevo.
  La recuperación de llamadas detenidas sigue en 600 s desde el último intento (`RECUPERAR_SEGUNDOS`); el verificador exige
  que un intento quepa con margen, para que una llamada viva no se ejecute dos veces.
- Cada intento fallido queda en `errordet` con su número, duración y motivo, también cuando un intento posterior resulta.
  `cli/m0_cola.php --estado` lista además las llamadas que resultaron después de reintentar.
- `gemini_client` agrega al error `transport_error` el detalle de cURL (por ejemplo, el corte por tiempo), sin la clave.

## M1-v1.48.2 (2026-12-15)

**Módulo 0: la verificación de las fichas deja de agotar el tiempo.** En la prueba con el modelo real (VPS propio, ficha ex ante
del grupo de control) los dos primeros intentos se cortaron a los 150 s y la persona habría esperado unos 7 minutos. La demora era
el pensamiento interno del modelo, que variaba entre 4.000 y 19.000 tokens (27 a 123 s) con la misma ficha. La tarea 1 fija ahora
el nivel de pensamiento «medium» (`m0_cola::PENSAMIENTO`): 24 a 31 s, con la misma devolución. `gemini_client` y
`gemini_provider` aceptan el nivel como parámetro opcional; si el modelo no lo admite, la llamada se repite sin él. Los demás
módulos no cambian.

## M1-v1.48.1 (2026-12-15)

**Módulo 0: el asistente recibe sus documentos de conocimiento, y se pueden borrar las cuentas de prueba.**

- La verificación de las fichas (tarea 1) iba solo con el prompt maestro y el paquete: faltaban los documentos de conocimiento
  que el prompt declara obligatorios (nota de envío §2; Especificación TI 0.8 §13). Ahora cada llamada lleva K1 a K6 (escala y
  rúbrica 0.2, matriz 0.3, escenario 0.5 y Anexos 1 a 3), y K7 y K8 se reservan para la tarea 7. Van en `m0/conocimiento/`,
  generados sin editar desde el Word del cliente con `tools/modulo0/conocimiento_m0.py`. El orden del prompt (maestro,
  conocimiento, paquete) deja fijo el comienzo para que el proveedor lo reutilice en caché. Sin un documento, la llamada queda
  como error `sin_conocimiento` con aviso a la administración.
- `cli/m0_borrar_prueba.php --curso=ID [--ejecutar]` (Protocolo 0.6 §2.3: «los registros de las cuentas de prueba se eliminan
  antes de abrir»). Sin `--ejecutar` solo cuenta. Borra llamadas, envíos, aceptaciones del curso, vínculo y participante de las
  cuentas marcadas hoy como «Cuenta de prueba», y les desmarca «Línea base enviada». No toca cuentas, matrículas ni grupos.
- La marca «Cuenta de prueba» del participante sigue a la del perfil también después del primer ingreso.

Verificador: 14 casos nuevos (76): documentos por tarea, huella del conjunto (un documento cambiado exige subir
`VERSION_CONOCIMIENTO`), orden del prompt, cada párrafo del Word presente sin cambios y el plan de borrado. Sin cambios en la
base: versión `2026121501`.

## M1-v1.48.0 (2026-12-15)

**Módulo 0 «Calidad de la plataforma», Fase A** (envío de Interfases del 15-12, productos 0.1 a 0.9; plan
`docs/PLAN_MODULO0.md`). Lo que el piloto necesita para la matrícula de la semana del 21-12:

- Pestaña 1 «Ingreso al estudio»: presentación del estudio, consentimiento informado del estudio, «Uso de IA en el estudio»
  (control) o «Declaración de la plataforma» (prueba), textuales del documento 3.3, con versión y huella; «Sus datos: cómo
  gestionarlos» por grupo; ficha de perfil (la del Núcleo, P12 y P13 solo en prueba, P11 según grupo y modalidad).
- Pestaña 2 «Línea base»: ficha ex ante (Anexo 1, textual), una sección por página, borrador, precarga desde P11 con su origen,
  confirmación y envío definitivo.
- Verificación de cada ficha por el asistente (tarea 1 del prompt maestro M0-PM 1.0, textual): aceptada o devuelta solo en los
  campos señalados, con el motivo del catálogo. Cola con idempotencia, validación del esquema, dos reintentos y aviso a la
  administración; no se llama al asistente sin aceptación vigente.
- «Mis consentimientos» en «Privacidad y políticas» del perfil, con retiro por autoservicio.
- Código seudónimo aleatorio y neutro; el vínculo con la cuenta en una tabla aparte. Fichas durante y ex post (Anexos 2 y 3)
  ya definidas para la Fase B.
- `cli/configurar_modulo0.php` (grupos, campos de perfil, piloto, pestañas) y `cli/m0_cola.php`.

Interruptor `modulo0` (apagado por defecto). Seis tablas nuevas, versión `2026121500`. Verificadores `verificar_modulo0.php` y
`verificar_esquema_m0.php`. Los textos de la pestaña 1 (producto 0.10) son un borrador de TI pendiente de aprobación.

## M1-v1.47.0 (2026-11-30)

**Núcleo: la experiencia de las páginas, igual que las etapas de los Módulos 2 y 3** (pedido del cliente del 30-11: «la
experiencia de usuario debe ser igual a los Módulos 2 y 3, porque están validados»). `nucleo.php` usa ahora el mismo esquema que
`calidad.php` y `diseno.php`:

- Marco de 980 px con título y subtítulo de la pestaña y la barra de la ruta; sin el botón «Regresar» de arriba.
- Pestaña 3: las unidades y las etapas como los chips de etapas de los Módulos 2 y 3 (`chatbot-diseno-etapas`: ✔ hecha, actual,
  abierta, cerrada) y abre en la unidad y la etapa en curso; tarjeta «Etapa N: …» con «Esta etapa incluye:»
  (`nucleo_asistente::INCLUYE`, documento 2.9) y el aprendizaje esperado y los criterios; etapa o unidad cerrada con el aviso y
  el botón «Ir a la etapa en curso».
- «Producto de la etapa» con su estado («Aceptada el …» / «Por revisar y aceptar»), la revisión automática del formato con
  «Pedir lo que falta al asistente» (`missing_request()`), el producto **directamente en el editor** (ya no hay modo «Editar»
  aparte), «Aceptar esta etapa» y «Guardar cambios», la tarjeta «¿Quiere realizar ajustes antes de avanzar?» siempre a la vista
  (también la del PDP) y «Descargar en Word (.docx)» con el mismo generador (`action=word`, interruptor `docetapa`).
- Al aceptar, la persona queda en la página; el pie trae «Regresar al curso» (a la pestaña del curso de esa pantalla) y «Avanzar a
  la etapa siguiente / unidad siguiente / pestaña siguiente», deshabilitado con su motivo mientras no corresponde
  (`ruta_nucleo::next_screen()`).
- Las páginas que arma la plataforma (quiz, realimentaciones, PDP, articulación) o que esconden la respuesta (microcápsula, caso
  breve) siguen sin editor.
- El editor reenvía el producto con cada acción: solo un cambio del texto cuenta como edición en el tablero
  (`nucleo_asistente::changed()`), y la propuesta reconoce el caso al que responde por su texto (`content_print()`,
  `same_print()`, que acepta también la huella anterior).

Textos de «usted». Dentro del interruptor `nucleo`. `verificar_nucleo_paridad.php` (26). Versión `2026113023`, sin cambios en la
base.

## M1-v1.46.6 (2026-11-30)

**El botón «Panorama integral» en los cursos de los tres módulos** (pedido del cliente del 30-11: «queden iguales lógica que el
Módulo 2 y 3; ese debe verse en los 3 módulos»). El botón flotante verde solo aparecía en cursos con el asistente visible o del
Módulo 2; en el curso del Núcleo (y del Módulo 3 en el VPS propio), que tienen el chat oculto, no salía. Ahora aparece en los
cursos del Núcleo, del Módulo 2 y del Módulo 3 (`perfiles_m2::fab_visible()`), para quien tiene `viewanalytics`, como antes.
Versión `2026113022`, sin cambios en la base.

## M1-v1.46.5 (2026-11-30)

**Núcleo: las pestañas del curso abiertas, como en los Módulos 2 y 3** (pedido del cliente del 30-11: «No deben estar
bloqueadas, iguales lógica que los otros módulos»; prevalece sobre la Especificación TI, §2). Se quitaron las restricciones de
acceso y la finalización del curso que puso la v1.46.0 en los cursos 25 (VPS propio) y 10 (cliente), con
`configurar_nucleo.php --sin-condiciones`. El guion ya no las aplica por defecto: solo con `--condiciones`. El orden sigue
dentro del asistente, como en los otros módulos: sus páginas no dejan saltarse etapas. Versión `2026113021`, sin cambios en la
base.

## M1-v1.46.4 (2026-11-30)

**Núcleo: al tablero se entra igual que en los Módulos 2 y 3.** Botón flotante «Tablero del Módulo 1» en el curso y en las
páginas del Núcleo, con el mismo diseño y la misma lógica que `fabm2` y `fabm3` (`tablero_nucleo::fab_view()`): la coordinación
va a la vista acumulada y quien tiene su ficha a «Mi avance»; sin datos no aparece. Interruptor nuevo `fabnucleo`. Se quita el
botón «Ver mi avance» del pie de las páginas, que no existe en los otros módulos. Versión `2026113020`, sin cambios en la base.

## M1-v1.46.3 (2026-11-30)

**Núcleo: el pie de las páginas, parejo.** El enlace al tablero se veía como un botón gris chico al lado de «Regresar al curso».
Ahora es la versión secundaria del mismo botón (mismo tamaño y forma, fondo blanco y borde morado, con ícono), alineado con él
(`.chatbot-pie-botones`, `.chatbot-backbtn-sec`), y dice «Ver mi avance». Versión `2026113019`, solo presentación.

## M1-v1.46.2 (2026-11-30)

**Núcleo: los resultados de los Módulos 2 y 3 llegan al PDP sin esperar a que la persona vuelva** (Especificación TI, §4 flujo 9
y §6: el resultado se procesa «al validarse la ficha», «al validarse el diseño», «al consolidarse el documento de reflexión»).
Antes se revisaban solo al abrir la pestaña 6. Ahora la tarea de cada hora (`send_nucleo_notices`) revisa los resultados nuevos
de quienes tienen el PDP validado y el asistente redacta la propuesta de actualización de cada uno que crea, cambia de prioridad o
cierra una meta (hasta 10 por pasada). Depende solo del interruptor `nucleo`; los avisos siguen con `avisosnucleo`. Al abrir la
pestaña 6 se revisa igual que antes. Versión `2026113018`, sin cambios en la base.

## M1-v1.46.1 (2026-11-30)

**Núcleo: los criterios de priorización del PDP, completos y visibles** (Arquitectura §9.2: «los criterios de priorización del
PDP son visibles»; documento 5, §2.3). La nota bajo la síntesis de evidencia explicaba solo las prioridades alta y media; ahora
trae también la de profundización (sin brecha, marcada por la persona en el diagnóstico o en sus expectativas, P13), que lo
demostrado pesa más que lo declarado y el orden (prioridad y número de fuentes; tres metas y las demás en espera). El cálculo ya
las aplicaba. Versión `2026113017`, solo textos.

## M1-v1.46.0 (2026-11-30)

**Núcleo: condiciones de habilitación de las pestañas del curso** (Especificación TI, §2: «La habilitación se configura con las
condiciones de finalización y las restricciones de acceso de Moodle»). Hasta ahora el orden se respetaba solo dentro de la página
del asistente; en el curso, todas las pestañas se veían desde el primer día. Versión `2026113016`, sin cambios en la base.

- Mismo mecanismo que el puente del Módulo 1 anterior (`classes/nucleo_bridge.php`): cinco actividades ocultas en la portada,
  con finalización manual que marca el plugin (`NC-PASO-PERFIL`, `-DIAG`, `-RUTA`, `-PROY`, `-PDP`). Cada pestaña se abre con el
  hito anterior: la 2 con la ficha completa y las condiciones aceptadas, la 3 con el diagnóstico, la 4 con el quiz de la unidad 4
  (los cuatro quizzes), la 5 con la realimentación del proyecto y la 6 con el PDP validado. La finalización del curso exige los
  cinco hitos. La pestaña 1 queda siempre abierta y el orden de las unidades dentro de la 3 lo sigue llevando el asistente (§7.2).
- `nucleo.php` deja el curso al día al cargar (`nucleo_bridge::sync()`): marca lo cumplido y desmarca lo que dejó de estarlo.
- `configurar_nucleo.php` crea las actividades, pone la restricción de cada pestaña (conservando las condiciones que el cliente
  hubiera puesto), la finalización del curso y pone al día a las personas ya inscritas; `--sin-condiciones` lo retrocede.
- No se agregan el cierre por fecha ni la matrícula automática en el Módulo 2 del Módulo 1 anterior: los documentos del Núcleo
  no los piden. El diagnóstico sigue con un solo envío (§3).
- Verificador nuevo `cli/verificar_nucleo_condiciones.php`.

## M1-v1.45.0 (2026-11-30)

**Núcleo a la par de los Módulos 2 y 3, como piden los documentos del cliente.** Versión `2026113015`, sin cambios en la base.

- **Tablero con el mismo panel de los Módulos 2 y 3** (documento 9: «usa el mismo panel y las mismas tres vistas»): encabezado con
  el curso y la fecha, «Descargar PDF» (interruptor `pdfm2`), pestañas de vistas, tarjetas de indicadores (avance, ruta base,
  proyecto y PDP en «Mi avance»; personas, tasas de inicio y cierre y puntaje en la acumulada; índice de calidad, ajustes,
  marcas corregidas y calibración en la del agente), barras con el valor escrito junto a su tabla, avisos y alertas con ícono y
  estados vacíos. Los cálculos no cambian. El avance de la ruta base contaba el quiz confirmado como cuarta etapa («4/3»).
- **Secciones editables con el mismo mecanismo de los Módulos 2 y 3** (Especificación TI, §7.2): «Mi análisis», «Mi respuesta»,
  la entrega del desafío y el comentario del diagnóstico se escriben con el editor de Moodle; lo guardado antes, sin formato,
  conserva sus saltos de línea.
- **Productos editables** (Arquitectura: la persona los «revise, edite o pida ajustes»): botón «Editar» en la bienvenida, la
  síntesis del diagnóstico, la lectura, el caso, la propuesta de solución y los apoyos del PDP, con el editor de Moodle. No se
  editan las páginas que arma la plataforma (quiz, realimentación del proyecto, PDP, articulación) ni la realimentación del
  desafío. Editar el caso avisa en la propuesta, como antes.
- **«Mi análisis» llega al pedido de la propuesta de solución** (Especificación TI, flujo 3), con la instrucción de no calificarlo.
- Verificador nuevo `cli/verificar_nucleo_paridad.php`.

## M1-v1.44.0 (2026-11-30)

**Núcleo: quiz formativo de cada unidad (pestaña 3, etapa 4).** Opción A de la Especificación TI, §7.1 (la que recomienda el
cliente): quiz interactivo dentro de la página del asistente, con realimentación inmediata por alternativa y registro del primer
intento por criterio. Con él, cada unidad se completa y las pestañas 4 a 6 se abren para las cuentas reales. Versión `2026113014`,
sin cambios en la base (la tabla `local_chatbot_nucleo_intento` existe desde la v1.36.0).

- **El asistente genera diez ítems por persona** (documento 2.9, §5), en JSON: cinco conceptuales y cinco minicasos distintos del
  caso de la persona, ambientados en su sector y modalidad, con la exigencia de los minicasos según el nivel de la unidad.
- **El código hace lo que es regla fija** (`classes/nucleo_quiz.php`): ordena los ítems en sus posiciones (cada posición conserva su
  criterio y su tipo, 3-4-3 como en los documentos de referencia), reparte la clave (cada letra correcta dos o tres veces,
  moviendo la alternativa con su realimentación) y revisa el formato (diez ítems completos, cobertura, correcta claramente más
  larga, minicaso con diversidad del grupo, términos absolutos). Si no cumple, pide una versión corregida una vez; lo que queda
  se muestra como aviso.
- **La persona responde y ve de inmediato** la respuesta correcta y la realimentación de cada alternativa; puede responder de
  nuevo cuantas veces quiera. **El primer intento completa la unidad** y su resultado por criterio (brecha con la mitad o más de
  los ítems incorrectos, documento 5, §2.1) es el que lee el PDP.
- **GIFT como descarga opcional** (documento 2.9, §5.3), armado por el código desde el mismo JSON: una categoría por unidad y
  cada pregunta con su código, su unidad y su criterio como etiquetas.
- **Tablero**: «errores recurrentes por ítem» (personas que eligen una alternativa incorrecta en el primer intento ÷ personas que
  responden, por posición), en la vista acumulada.
- Ajustes del quiz por el formulario de siempre (se regenera solo lo pedido; una regla que lo impide se explica). Verificador
  nuevo `cli/verificar_nucleo_quiz.php` (52 casos).

## M1-v1.43.1 (2026-11-30)

**Núcleo: ajustes tras probar el tablero nuevo con la IA real y una sesión real.** Las alternativas a) a d) de la pregunta de la
microcápsula se veían en un solo párrafo: `list_spacing()` deja cada una en el suyo. Los avisos «Brecha en el quiz» y «Criterio
en nivel inicial» se leen bien con varios criterios. Versión `2026113013`, sin cambios en la base.

## M1-v1.43.0 (2026-11-30)

**Núcleo: tablero según la «Propuesta de dashboard del Módulo 1» del cliente (documento 9)**, que reemplaza el tablero de la
v1.42.0 (hecho sobre la sección 10 de la Arquitectura). Versión `2026113012`: la encuesta pasa a ocho preguntas (la tabla de la
v1.42.0 solo existía en el VPS propio) y hay una tabla nueva, `local_chatbot_nucleo_revision` (revisión experta).

- **Vista individual**: avisos, próximo paso, avance y tiempo por pestaña frente al calendario de la bienvenida, niveles
  declarado, demostrado y final con sus alertas, quizzes por criterio y «Mi análisis», proyecto (puntaje, criterios con la
  autoevaluación al lado y efecto de la versión revisada), metas con su plazo (las atrasadas, marcadas) y apoyos sin abrir.
- **Vista acumulada** (coordinación): indicadores A a F —tasas de inicio y de cierre, avance y mediana de días por pestaña,
  perfil (P1, P3, P5, P8, P9), niveles, alertas y prioridades declaradas por dimensión, revisión del diagnóstico, resultado y
  brecha por criterio del quiz, «Mi análisis», coherencia del diagnóstico, puntaje, criterios de la rúbrica, autoevaluación
  (sobre y subestimación), versión revisada, metas por dimensión y prioridad, estado de las metas, cumplimiento de plazos, uso
  de los apoyos, preferencia, paso al Módulo 2, actualizaciones por fuente, metas confirmadas en la práctica y calidad del
  diseño según el diagnóstico—, con filtros de organismo ejecutor (institución del perfil de Moodle), cohorte (grupos), sector,
  modalidad y período. Con un filtro que deja menos de cinco personas no se muestra nada.
- **Calidad del agente**: solicitudes de ajuste por producto (sobre las páginas publicadas) y explicadas por una regla, motivos
  recientes, marcas REVISAR corregidas por producto, propuestas aceptadas sin cambios, **calibración del proyecto** (una persona
  del equipo revisa a ciegas una muestra de proyectos con la rúbrica; el tablero compara con el asistente) y la encuesta (tasa de
  respuesta, promedios, índice de calidad, errores por tipo y comentarios). **Siete alertas** de la sección 5.
- **Diez avisos** de la sección 4 con sus sugerencias textuales (ficha incompleta, diagnóstico pendiente, unidad detenida, brecha
  en el quiz, proyecto pendiente, criterio en nivel inicial, PDP por validar, plazo de una meta, propuesta de actualización y
  encuesta pendiente). Un plazo «X» por aviso en la administración (`nucleoplazo*`, 7 días hasta que el cliente los defina).
- **Encuesta breve de ocho preguntas**, textual (sección 6), al validar el PDP en la pestaña 5.
- **Datos nuevos que el tablero necesita**: la pregunta de la microcápsula se responde en la página (la respuesta y la
  realimentación se ven al responder; marca `[[RESPUESTA: x]]`); un ajuste que una regla impide queda «explicado por una regla»
  (marca `[[REGLA: …]]`, se muestra a la persona); se anota qué metas se editaron antes de aceptarlas y cuáles completó un
  desafío o un resultado de los Módulos 2 y 3; el plazo de una meta («Semana N» o una fecha) se lee como fecha.
- **Perfil ChileValora en la librería**: `deploy/libreria_nucleo/17_perfil_chilevalora.md`, generado por
  `tools/libreria/generar_perfil_nucleo.py` desde el PDF del cliente (tres UCL con sus actividades clave y criterios de
  desempeño y las competencias transversales), enrutado a las unidades 1 a 4 y a los apoyos del PDP. Cargar con
  `cargar_libreria.php --ambito=nucleo`.
- **Verificadores**: `verificar_nucleo_fase6.php` (48 casos), `verificar_esquema_nucleo.php` (doce tablas) y
  `verificar_libreria_nucleo.php` (18 documentos).

## M1-v1.42.1 (2026-11-30)

**Núcleo: una página pedida en segundo plano ya no se da por caída antes de abrirla.** Encontrado en la prueba de las pantallas
con una sesión real (las diez páginas del Núcleo y del tablero responden sin errores). Los apoyos de cada meta, el PDP después de
promover una brecha y las propuestas de articulación se piden en segundo plano; si la persona las abría más de 4 minutos después,
veía «La preparación tardó más de lo esperado» sin que la generación hubiera empezado. Ahora solo se da por caída la generación
que empezó (`nucleo_asistente::stale()`), y la página vuelve a pedir la ejecución si la encuentra aún pendiente. Versión
`2026113011`, sin cambios en la base.

## M1-v1.42.0 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema», Fase 6: tablero, avisos y encuesta** (Arquitectura, sección 10). Versión `2026113010`, con
una tabla nueva: `local_chatbot_nucleo_encuesta` (percepción de utilidad del asistente; `upgrade.php` crea las tablas del Núcleo
que falten, definidas una sola vez en `db/upgradelib.php`).

- **Tablero** (`tablero_nucleo.php?courseid=ID`, interruptor `tableronucleo`, `classes/tablero_nucleo.php` con el patrón
  `facts()` de los Módulos 2 y 3):
  - «Mi avance»: próximo paso, pendientes, avance por pestaña y etapa, nivel y alertas por dimensión, quizzes por criterio,
    proyecto (puntaje, nivel de integración y criterios) y metas del PDP;
  - «Programa» (`viewanalytics`, sin nombres): finalización por pestaña, niveles y alertas por dimensión, errores en quizzes por
    criterio, calidad de los proyectos por criterio y nivel de integración, metas propuestas, aceptadas, completadas,
    descartadas, en espera y por articulación;
  - «Calidad del agente» (`managekb`): ajustes pedidos por producto, marcas REVISAR confirmadas o corregidas, propuestas de
    articulación por estado y percepción de utilidad (promedio, distribución y comentarios sin nombres).
- **Encuesta de utilidad**: una pregunta (escala de 1 a 5) y un comentario opcional, en la pestaña 6 con el módulo cerrado.
- **Avisos de pendientes** (tarea `send_nucleo_notices`, cada hora; proveedor `avisonucleo`; interruptor `avisosnucleo`): datos
  con la marca REVISAR, versión revisada recomendada (criterio inicial en el proyecto), PDP sin validar, propuestas de
  articulación, encuesta y proceso detenido. Los dos de plazo (`nucleoplazodetenido`, `nucleoplazopdp`, 7 días) se repiten.
- Enlace «Ver mi avance» al pie de cada pestaña. Guía de instalación y de prueba: `docs/GUIA_INSTALAR_NUCLEO.md`.
- **Verificador** `verificar_nucleo_fase6.php` (28 casos); `verificar_esquema_nucleo.php` comprueba las once tablas.

## M1-v1.41.1 (2026-11-30)

**Núcleo: ajustes tras la prueba de la articulación con la IA real.** Versión `2026113009`, sin cambios en la base.

- Las listas que el asistente escribe pegadas al párrafo anterior se veían dentro del párrafo («… manos. * EVIDENCIA: …»,
  «… criterios: - D1 …»): `nucleo_asistente::list_spacing()` les agrega la línea en blanco en todas las páginas del Núcleo.
- Las metas que entran por la articulación guardan su origen (fuente y diseño o evaluación) y el asistente lo recibe cuando las
  redacta en el PDP.

## M1-v1.41.0 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema», Fase 5: pestaña 6, articulación con los Módulos 2 y 3** (documento 5, sección 6;
Especificación TI, sección 6). Versión `2026113008`, sin cambios en la base (usa la tabla `nucleo_resultado` de la v1.36.0).

- **Resultados que se leen** (`nucleo_articulacion::collect()`, en el momento que fija la Especificación TI): ítems críticos
  observados en la validación de la ficha ex ante (D1), niveles de la rúbrica técnica de la Etapa 8 vigente (criterios 1 a 8
  con sus dimensiones; el 9 no cuenta), ficha de registro validada del Módulo 3 (valoraciones 3.3 y 3.4, logro por criterio e
  ítems de evidencias, D3 a D6) y documento de reflexión consolidado (etapa 15, con las lecciones aprendidas de la etapa 12,
  D7 y D8). La correspondencia del Módulo 3, Fases 1 y 2, elemento por elemento, es una propuesta por confirmar.
- **Reglas de actualización en código** (sección 6.2, funciones puras): brecha en una dimensión sin meta → nueva meta (si hay
  menos de tres; si estaba en espera, pasa a meta) o espera; brecha en una dimensión con meta → sube un paso su prioridad;
  logro en todos sus criterios → se propone completarla; documento de reflexión → contraste con las metas de D7 y D8 (mantener,
  completar, reemplazar o agregar).
- **Una página de propuesta por resultado**, solo si cambia el PDP: el asistente explica los cambios calculados, redacta las
  metas nuevas y recomienda el próximo paso en la suite. La persona edita las metas, acepta o descarta; la versión queda en el
  registro del PDP. Cada resultado se registra con su huella (`nucleo_resultado`): no se propone dos veces lo mismo.
- **Pestaña 6** (`nucleo.php?pestana=6`): acceso a los Módulos 2 y 3 (cursos en los ajustes nuevos `nucleom2curso` y
  `nucleom3curso`, que fija `configurar_nucleo.php --modulo2=ID --modulo3=ID`), PDP vigente, propuestas (de a una) y
  resultados revisados.
- **Verificador** `verificar_nucleo_fase5.php` (39 casos).

## M1-v1.40.0 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema», Fase 3: pestaña 4, proyecto integrador** (documentos 4.1 a 4.4 del cliente). La pestaña
se abre con las cuatro unidades completas (quiz pendiente de la decisión D-1), así que en el curso todavía no se ve. Versión
`2026113007`, sin cambios en la base (usa la tabla `nucleo_proyecto` de la v1.36.0).

- **Textos del cliente, textuales** (`classes/nucleo_proyecto_doc.php`, generado por `tools/libreria/generar_proyecto_nucleo.py`
  desde los Word 4.1, 4.2 y 4.3): problema propuesto, formulario A a G (rótulos, instrucciones, ayudas y apoyos) y rúbrica de
  siete criterios y cuatro niveles con sus indicadores y dimensiones. Controles: seis espacios del contexto, actividades A a F,
  la rúbrica del 4.1 igual a la del 4.3 y dimensiones D1 a D8.
- **Problema contextualizado por el código** con la ficha de perfil (documento 4.1, sección 6): curso y modalidad (P11 o P5),
  grupo (P11 y P7), institución (P2), sector y especialidad (P3, con REVISAR si falta) y quién solicita (P2 o P4). Lo demás
  (actividades, rúbrica, entrega) va sin cambios.
- **Formulario A a G** (`nucleo_form::project()`): trae de la ficha los datos del curso, se guarda y se retoma, cuenta las
  palabras (orientación de 1.500 a 2.500), adjunta un archivo complementario (PDF, Word, Excel o imagen, hasta 10 MB; área
  `nucleo_proyecto`) y no se envía sin la autoevaluación de los siete criterios.
- **Evaluación**: el asistente asigna el nivel de cada criterio y redacta los cinco campos del formato estándar, la síntesis, el
  contraste y los cambios (JSON; recibe el formulario, la autoevaluación, el archivo y la librería `n4` con el ejemplo 4.4). El
  código aplica la regla 2 (un componente vacío deja su criterio en el nivel inicial), suma el puntaje (7 a 28), fija el nivel de
  integración (tramos propuestos en D-5, por confirmar), arma el contraste con la autoevaluación, los cambios de la versión
  revisada, las brechas para el PDP (inicial: alta; en desarrollo: media, o alta si es prioridad del diagnóstico) y el «vínculo
  con el PDP» de cada criterio, y compone la página (`nucleo_proyecto::feedback_html()`).
- **Versión revisada**: una sola (Especificación TI: «reabrir una vez»), parte de la primera entrega y no se abre con el PDP
  validado. Si el proyecto se reevalúa después de crear el PDP, la pestaña 5 lo avisa.
- Las tablas de las páginas del asistente ahora tienen bordes y se desplazan en pantallas angostas.
- **Verificador** `verificar_nucleo_fase3.php` (50 casos, con el ejemplo de Marcela Rojas del documento 4.4: puntaje 20,
  «Integración parcial», contraste en los criterios 6 y 7 y el vínculo con el PDP textual).

## M1-v1.39.0 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema», Fase 4: pestaña 5, PDP y apoyos adaptativos** (documento 5 del cliente, secciones 2 a 5).
La pestaña se abre con el proyecto realimentado (Fase 3, pendiente), así que en el curso todavía no se ve. Versión `2026113006`,
sin cambios en la base (usa las tablas `nucleo_pdp`, `nucleo_meta`, `nucleo_pdp_ver` y `nucleo_ajuste` de la v1.36.0).

- **Lo que calcula el código** (`classes/nucleo_pdp.php`, funciones puras): la evidencia de cada dimensión en sus tres fuentes
  (prioridades del diagnóstico, brecha del quiz por criterio —la mitad o más de sus ítems incorrectos en el primer intento— y
  criterios del proyecto en inicial o en desarrollo), la prioridad (alta con dos o más fuentes, con el nivel inicial del proyecto
  o con una brecha no percibida; media con una fuente; profundización con una prioridad no confirmada), el orden (prioridad,
  número de fuentes y lo demostrado antes que lo declarado), hasta tres metas y las brechas en espera, el apoyo de cada meta
  (microcápsula, caso breve o desafío según dónde aparece la brecha; «realimentación sobre productos» privilegia el desafío; con
  menos de una hora semanal, como máximo un desafío), el plazo total según P12 (4 a 8 semanas) y las fortalezas.
- **Lo que redacta el asistente**: las metas (JSON, solo las pedidas: las que no tienen texto o la que se ajusta), una frase por
  fortaleza y, en páginas enlazadas, el apoyo de cada meta con su formato (secciones 4.2 a 4.4). La realimentación del desafío usa
  el formato estándar de cinco campos, sin nota, y declara si se cumplen los criterios de logro.
- **Pestaña 5** (`nucleo.php?pestana=5`, y `&meta=ID` para el apoyo): formulario de una pregunta (preferencia de apoyo), PDP con
  encabezado, síntesis de evidencia, fortalezas, metas editables (meta, evidencia de avance, plazo y estado, salvo «completada»),
  aceptación o descarte de cada meta (al descartar, la primera brecha en espera ocupa su lugar), ajuste de una meta elegida (qué
  meta y por qué), brechas en espera, registro de versiones y validación (cada meta redactada, sin marcas REVISAR y aceptada).
  El caso breve pliega la «Respuesta comentada» bajo «Mi respuesta». El desafío se entrega una vez: la meta pasa a «evidencia
  presentada» y, si la realimentación la da por lograda, a «completada» (y entra la primera brecha en espera).
- **Reintento sin perder el ajuste**: «Reintentar» después de un error vuelve a pedir la página con la misma solicitud de ajuste
  (`nucleo_asistente::retry()`), en todas las páginas del Núcleo.
- **Verificador** `verificar_nucleo_fase4.php` (57 casos, con el PDP de Marcela Rojas del documento 5, sección 7).

## M1-v1.38.1 (2026-11-30)

**Núcleo: límite de extensión de la lectura.** En la prueba con la IA real, la lectura de la unidad 1 salió de 2.817 palabras
(el formato pide de 1.300 a 2.000; el aviso del código la marcó como larga). El documento de referencia 2.1 del cliente mide
2.266 palabras y el modelo lo imitaba. La regla de la lectura dice ahora que el límite es estricto y que la referencia es
modelo de estructura, no de extensión. Versión `2026113005`, sin cambios en la base.

## M1-v1.38.0 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema», Fase 2: ruta formativa base, etapas 1 a 3** (lectura, caso de estudio y propuesta de
solución de cada unidad). El quiz formativo (etapa 4) queda pendiente de la decisión del cliente sobre la opción A (quiz dentro
de la página). Versión `2026113004`, sin cambios en la base.

- **Unidades** (`classes/nucleo_unidades.php`, generado por `tools/libreria/generar_unidades_nucleo.py` desde la matriz de
  consistencia): nombre, aprendizaje esperado y criterios textuales, y la correspondencia de tareas del caso y preguntas del
  quiz por criterio. La plataforma los muestra en el encabezado de cada etapa y se los entrega al asistente como fijos (REGLA 2).
- **Pestaña 3** (`nucleo.php?pestana=3&unidad=U&etapa=E`): las cuatro unidades con su estado y, en la unidad abierta, sus cuatro
  etapas. Cada etapa la prepara el asistente después de la confirmación de la anterior. El caso trae la sección editable «Mi
  análisis» (no se califica) y la propuesta de solución se muestra al lado de ese análisis para compararlos. Si el caso cambia
  después de preparar la propuesta, la página avisa y ofrece una nueva.
- **Pedido de cada etapa** (`nucleo_asistente`): la sección de la pestaña 3 del prompt maestro, el formato del documento 2.9 de
  esa etapa, la unidad con su nivel calculado por el código y las dimensiones con brecha (para los errores frecuentes), la
  librería de la tarea `n3uXeY` y, en la propuesta, el caso vigente de la persona.
- **Revisión del formato por el código** (`stage_warnings()`): extensión de la lectura (1.300 a 2.000 palabras), «Ideas clave»,
  «Referencias», «Orientaciones para responder» y los tres criterios en las tareas; la persona ve los avisos y puede pedir un ajuste.
- **Verificador** `verificar_nucleo_fase2.php` (22 casos).

## M1-v1.37.1 (2026-11-30)

**Núcleo: ajustes del pedido al asistente tras la primera prueba con la IA real** (Gemini, VPS propio, curso 25). Versión
`2026113003`, sin cambios en la base.

- El modelo copió el ejemplo «[REVISAR: motivo breve]» al explicar las marcas y la plataforma lo contó como un dato por
  confirmar: las reglas reservan los corchetes para datos reales y piden escribir «la marca REVISAR» al explicarlas.
- Escribió «Como facilitador», suponiendo el género: las reglas piden lenguaje inclusivo (documento 2.9, sección 1.4).
- Dijo que la pestaña 2 se habilita al confirmar la bienvenida: la regla de la bienvenida aclara que ya está abierta.

## M1-v1.37.0 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema», Fase 1: pestañas 1 (bienvenida y perfilamiento) y 2 (diagnóstico autoaplicado).** Con el
interruptor `nucleo` y en los cursos de `nucleocursos`. Versión `2026113002`, sin cambios en la base (usa las tablas de la v1.36.0).

- **Pestaña 1** (`nucleo.php?pestana=1`): condiciones de uso responsable de la IA, con los cuatro antecedentes de transparencia
  y la aceptación versionada (misma regla que RU-CONS-002), y la ficha de perfil P1 a P13 textual del documento 3
  (`classes/nucleo_perfil.php`). Con la ficha completa, el asistente publica la bienvenida (no más de 300 palabras) y la
  plataforma agrega el calendario estimado, que calcula el código con P12 y los tiempos de referencia del prompt maestro.
- **Pestaña 2**: el instrumento diagnóstico textual del documento 3 (`classes/nucleo_instrumento.php`, generado desde el Word por
  `tools/libreria/generar_instrumento_nucleo.py`, que además cruza la dimensión de cada ítem con la correspondencia de la
  sección 4.1). Un solo envío. **Los niveles los calcula el código** (`classes/nucleo_diagnostico.php`): declarado por promedio,
  demostrado por la clave de la parte E, final el menor, las cuatro alertas y hasta tres prioridades en el orden de la
  sección 4.5. La plataforma muestra la matriz de brechas y las fortalezas; el asistente escribe la síntesis (no más de 150
  palabras). La persona puede comentar su contexto.
- **Asistente** (`classes/nucleo_asistente.php`): el prompt maestro del cliente, textual y por bloques
  (`classes/nucleo_prompt.php`, generado por `tools/libreria/generar_prompt_nucleo.py`), más las reglas de esta plataforma; la
  librería de la tarea con `kb_router::select_known()`; datos seudonimizados. Mismo motor de los Módulos 2 y 3 (generación en
  segundo plano con candado). En toda página: confirmar o corregir cada marca [REVISAR], pedir un ajuste (queda en
  `local_chatbot_nucleo_ajuste`) y confirmarla.
- **Verificador** `verificar_nucleo_fase1.php` (44 casos, con el Perfil A del documento 2.9 y el PDP de Marcela Rojas del
  documento 5).

## M1-v1.36.1 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema», Fase 0: ruta de seis pestañas, página de entrada y preparación del curso.** Interruptor
`nucleo` (**apagado** por defecto: en construcción) y ajuste `nucleocursos` (cursos donde funciona). Versión `2026113001`, sin
cambios en la base. Con el interruptor apagado o fuera de esos cursos no cambia nada.

- **Ruta** (`classes/ruta_nucleo.php`): barra «Su ruta del Módulo 1» con las seis pestañas de la Arquitectura, su estado, «Está
  aquí» y el próximo paso. Reglas de la sección 2.1: en orden; la pestaña 3 avanza por unidades, en orden, y una unidad se
  completa al responder su quiz; el módulo se cierra con el proyecto realimentado y el PDP validado; la pestaña 6 queda abierta.
  `model()` es puro; `state()` lee las tablas del Núcleo.
- **Página** `nucleo.php?courseid=ID[&pestana=N][&unidad=U]`: la barra y, en cada pestaña, un aviso de «en construcción» (las
  fases 1 a 5 del plan las llenan). Trato de «usted».
- **Reglas comunes** (`classes/nucleo.php`): activación por curso, vigencia de la aceptación de las condiciones de uso de la IA
  (misma regla que el Módulo 1 anterior, RU-CONS-002) y ficha de perfil completa (P1 a P12).
- **Preparación del curso** (`cli/configurar_nucleo.php --curso=ID [--encender] [--simular]`, `classes/nucleo_setup.php`): agrega
  el curso a `nucleocursos` y a `nochatcourses` (el Núcleo no tiene chat), y pone al final de cada pestaña, ubicada por su nombre,
  un botón a la pestaña del asistente. Idempotente. Los textos de los botones son provisionales.
- **Verificador** `verificar_nucleo.php` (38 casos).

## M1-v1.36.0 (2026-11-30)

**Módulo 1 «Núcleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras», Fase 0: librería y tablas** (plan:
`docs/PLAN_MODULO1_NUEVO.md`; documentos de Interfases en `Documentos Cliente/Especificaciones Modulo 1/` y
`Documentos Cliente/Conocimiento/`). Versión `2026113000`. **Sin cambios visibles**: todavía no hay páginas ni asistente del
Núcleo; el Módulo 1 anterior, el 2 y el 3 siguen igual.

- **Librería del Núcleo.** `tools/libreria/generar_libreria_nucleo.py` convierte los Word del cliente en
  `deploy/libreria_nucleo/` (17 documentos), repartida en las 25 tareas de `kb_router::TAREAS_NUCLEO`. Va en el ámbito propio
  `nucleo` de la base de conocimiento (el `m1` sigue siendo del Tutor anterior). La clave de la parte E y la correspondencia de
  ítems del diagnóstico no llegan a ninguna tarea: los niveles los calcula el código. `kb_router::select_known()` no entrega
  nada ante una tarea desconocida. Se carga con `cli/cargar_libreria.php --dir=… --ambito=nucleo`.
- **Diez tablas nuevas** `local_chatbot_nucleo_*`: perfil, diagnóstico, páginas del asistente, intentos del quiz, entregas del
  proyecto, PDP, metas, versiones del PDP, solicitudes de ajuste y resultados de los Módulos 2 y 3 ya revisados. Las define
  `db/upgradelib.php` (`local_chatbot_nucleo_tablas()`); `upgrade.php` las crea si no existen y `install.xml` trae las mismas.
  Las tablas del Módulo 1 anterior no se tocan.
- **Verificadores nuevos:** `verificar_libreria_nucleo.php` (74 casos) y `verificar_esquema_nucleo.php` (18: `install.xml`
  válido contra el XSD de Moodle, tablas idénticas en `install.xml` y en la migración, sin palabras reservadas).

## M1-v1.35.0 (2026-11-27)

**Módulo 3, Fase 4, salida de la Etapa 15: Documento operativo de reflexión sobre la práctica de facilitación** (propuesta de
Interfases «Documento Operativo de Reflexión sobre la Práctica - Evaluación Ex Post - Propuesta Genérica»). Interruptor
`docreflexionm3` (encendido). Prompt `M3-RX-v1`. Versión `2026112701`, sin cambios en la base de datos.

- **Cuándo se genera.** Al confirmar la consolidación de la evaluación ex post (Etapa 15), en segundo plano; la página ofrece
  «Descargar el documento de reflexión sobre la práctica (Word · vN)» y «Regenerar». Reconfirmar sin cambios en la ficha ex
  post, las Etapas 11 a 14 o el tipo de ajuste mantiene la versión; si cambian, se genera una nueva. Se guarda como fila interna
  `etapa = calidad::REFLEXION (17)` de `local_chatbot_calidad`, que no cuenta como etapa aceptada.
- **Sección 1 («El ciclo en una página») por código**, con la ficha ex post validada y los cálculos de la plataforma: plan y
  módulo, experiencias con fechas y presentes, tipo de ajuste, evaluados, logro inicial, final y variación por criterio y
  promedio, cobertura, nivelación (p. ej. 14 de 18), profundización, brechas que persisten, reacción y transferencia. Así los
  números son siempre los de la ficha, como pide la propuesta.
- **Secciones 2 a 8** las extrae el asistente de las Etapas 11 a 14, sin juicios nuevos ni cambios de logros o valoraciones; si
  el informe difiere de la ficha, marca `[REVISAR: diferencia con la ficha ex post]`. El código fija después lo que no es juicio:
  columnas en blanco («Mi lectura», «Mi comentario», «¿Cómo la aplicaré…?», «¿La mantendré?»), «Considerar» con ☐, los textos
  fijos de las secciones 6 a 8, un recuadro de respuesta bajo cada pregunta, la Sección 9 en blanco, sin notas «Origen» y todo
  en páginas verticales. Las columnas para escribir a mano piden un ancho mínimo (`data-peso`, nuevo en
  `documento_final::pesos()`, sin efecto en los demás documentos).
- **Pruebas.** Nuevo `cli/verificar_documento_reflexion.php` (20 casos, con el ejemplo de llenado del cliente); 35 verificadores
  en verde. En el Moodle local con IA simulada: generación al confirmar, misma versión al reconfirmar, v2 y v3 al regenerar,
  Word revisado página a página y la Etapa 15 por HTTP (descarga y regeneración). Falta probar con la IA real.

## M1-v1.34.0 (2026-11-27)

**Módulo 3: materiales y producción de la experiencia de continuidad; Módulo 2: el repertorio del Centro se lee desde el
Módulo 3** (documento de Interfases «Ajuste Prompt Maestro M3 - Producción de Materiales de la Experiencia de Continuidad», 26-11,
con el pedido del 27-11: la regla 3 de los principios de producción igual que en el Módulo 2 y el bloque 6 en el Módulo 2).
Versión `2026112700`: tres campos nuevos en `local_chatbot_recurso` (`entregado`, `categoria`, `origen`). Interruptores
`materialesm3` y `produccionm3` (encendidos). Prompts `M3-PM-v1` y `M2-CR-v3`.

- **Bloque 6 (Módulo 2, Centro de producción).** Al aprobar un material (Etapa 11) el repertorio guarda la versión final entregada
  (`entregado`: texto, HTML, JSON, selección de Modo C, fecha de verificación, marcas), así un borrador posterior no cambia lo que
  lee el Módulo 3 (`delivered_snapshot()`, `delivered_version()`; la actualización la rellena para lo ya entregado). La Etapa 12
  dice ahora que el asistente del Módulo 3 lee el repertorio y el plan, sin modificarlos (`REPERTORIO_USO`, textual).
- **Bloques 1, 2, 3 y 5 (Módulo 3, Etapa 6).** El prompt de la Etapa 6 trae, textuales, el catálogo de capacidades, la recuperación
  de los materiales del Módulo 2 con el inventario obligatorio, las reglas 1 a 9 (reutilizado / ajustado / nuevo; códigos `M1`,
  `M3-C`, `MC1`), el registro obligatorio y sus 7 verificaciones; «Materiales de apoyo» pasa a «…según las reglas para los
  materiales de la experiencia de continuidad». La plataforma le entrega el plan y el repertorio del Centro del diseño elegido en
  una línea por material, sin su contenido (lectura económica). Las Etapas 4 y 5 reciben las reglas 8 y 9.
- **Bloque 4 (Etapas P1 a P4, `produccion_m3.php`, opcional).** Se habilita con la Etapa 8 consolidada (botón en la Etapa 8). P1:
  el asistente recupera la lista de la Etapa 6 y la plataforma la cruza con el repertorio (origen, versión y fuente reales; regla 8;
  reutilizado entregado → «Disponible en el repertorio»; Modo C con enlaces caídos → ajustado; datos que no son de diseño una sola
  vez). P2: referencias propias o del diseño, propuesta (cuadro de cambios o estructura), contenido con las reglas de cada modo del
  Módulo 2 y ajustes; en un ajustado el asistente entrega solo las secciones que cambian y la plataforma conserva textualmente las
  demás desde la versión de origen (`merge_adjusted()`), con nota inicial y pie «código · categoría · origen». P3: aprobación
  versionada. P4: repertorio de la continuidad (.zip), cuyo estado alimenta la columna «Estado» del documento operativo.
- **Regla 3 modificada (pedido del 27-11).** Lo que no está en las fuentes se busca en internet, válido solo si está de acuerdo con
  la normativa técnica, los códigos y la legislación vigentes en Chile (`REGLA_NORMATIVA_CHILE`); cada fragmento web y cada marca
  [REVISAR] se acepta o edita en cada material. **También en el Módulo 2:** las marcas [REVISAR] de cuestionarios, planillas y
  presentaciones ahora se aceptan o corrigen una por una (`json_review_marks()`, `resolve_mark_json()`).
- **Motor y vista compartidos.** `centro_recursos::run_resource()` recibe el contexto de cada módulo (`resource_context()`); la
  vista y las acciones de un material pasan a `classes/material_ui.php` (la página del Centro baja de 1085 a 530 líneas, sin cambios
  visibles). El plan de la continuidad se guarda con `fichaid` = −id de la ficha de implementación; borrar la ficha lo borra.
- **Pruebas.** Nuevo `cli/verificar_produccion_m3.php` (47 casos); `verificar_centro_recursos.php` 100. En el Moodle local con IA
  simulada: actualización de la base, P1 a P4 completos (24 comprobaciones), prompt real de la Etapa 6 y páginas por HTTP. Falta
  probar con la IA real.

## M1-v1.33.0 (2026-11-26)

**Módulo 3, salida de la Etapa 8: Documento operativo de la experiencia de continuidad** (propuesta de Interfases «Documento
Operativo de la Experiencia de Continuidad - Propuesta Genérica», 26-11-2026). Interruptor `docoperativom3` (encendido). Prompt
`M3-OP-v1`. Sin cambios en la base de datos.

- **Cuándo se genera.** Siempre al confirmar la consolidación (Etapa 8), cualquiera sea el tipo de ajuste
  (`documento_continuidad::after_confirm()` desde `calidad.php`). La página de la Etapa 8 lo genera en segundo plano y ofrece
  «Descargar el documento operativo de la continuidad (Word · vN)» y «Regenerar el documento operativo». **Versiones:** si se
  vuelve a confirmar la consolidación y no cambió lo que el documento extrae (validación de la ficha, Etapas 2, 4 y 6, tipo de
  ajuste y diseño del Módulo 2), sigue valiendo la misma versión; si cambió (por ejemplo, se ajustó la continuidad), se genera
  una versión nueva (`source_fingerprint()`). Se guarda como fila interna de `local_chatbot_calidad` (`etapa = 16`,
  `calidad::OPERATIVO`), que `calidad::accepted()` no cuenta como etapa.
- **Secciones 1 a 7** (6 a 10 páginas). Las extrae el asistente del informe consolidado, principalmente de la Etapa 6, con los
  datos exactos de la plataforma: tiempo restante, tipo de ajuste, logro, criticidad y personas a nivelar o profundizar por
  criterio, estado de los materiales en el repertorio del diseño e instrumentos del diseño. **Lo que no depende del juicio lo
  fija el código** después de la extracción: las filas de datos generales que salen de la ficha (organismo ejecutor del diseño,
  plan y módulo, experiencia inicial con sus fechas y tipo de ajuste; «Fechas y horario» en blanco), el aprendizaje esperado y
  los criterios textuales del plan (con el rótulo que les da la Etapa 6), las tablas 4.2 y 5.2 en blanco, las dos filas fijas de
  la tabla 7.2 y la nota de uso en la Fase 4, el tiempo restante exacto, las marcas [REVISAR] de tiempo (la secuencia supera el
  tiempo restante, no coincide con la Etapa 6, o las Etapas 4 y 6 difieren) y el estado de los materiales (6.1) con sus casillas
  ☐, que se actualiza al descargar.
- **Anexos.** Un anexo por instrumento, sin cambios, desde la sección de instrumentos de la Etapa 6 (`instruments_section()`,
  `split_instruments()`) y, para los que la tabla 7.1 marca como recuperativos, desde la Etapa 6 del diseño del Módulo 2, con la
  nota «Instrumento del diseño validado del Módulo 2, transcrito sin cambios» (si no se encuentra, [REVISAR]).
- **Word como la plantilla del cliente.** Cabecera «DOCUMENTO OPERATIVO · EXPERIENCIA DE CONTINUIDAD» con tipo de ajuste, fecha
  del informe consolidado y versión; encabezado de página «Documento operativo · Experiencia de continuidad»; la Sección 5 en
  páginas horizontales y las demás en verticales, también las tablas de siete y ocho columnas (6.1 y 7.1). Para eso
  `documento_final` acepta `data-orientacion="v|h"` en una tabla; sin el atributo nada cambia (Módulo 2 igual).
- **Correcciones encontradas al probar con un caso real del VPS propio:**
  - **Fichas del Módulo 3 «desactualizadas» sin haber cambiado.** La v1.24.9 llevó los criterios de 15 a 20 y cambió la huella de
    toda ficha validada antes: en el VPS propio, 3 de 4 evaluaciones tenían cerradas las Fases 2 y 3 hasta revalidar.
    `implementacion::validation_current()` compara también con el juego de claves del momento de validar (el del snapshot),
    si las claves nuevas están vacías; lo usan `fase1_ok()`, la ficha, la barra de fases y la activación de la Fase 4.
  - **Tablero del Módulo 3.** Los minutos de la continuidad no se leían si la Etapa 6 rotula la columna «Duración» (y podían
    tomar el total de un bloque). `calidad::sequence_minutes()`, que ahora usan el tablero y el documento, lee columnas de
    minutos, duración o tiempo y toma el total mayor.
  - **Documento operativo del Módulo 2.** El cierre «Detección de vacíos de información y medidas…» quedaba pegado al último
    anexo: `strip_stage_closures()` lo reconoce.
- **Pendiente de otra propuesta del cliente** (no incluida aquí): el repertorio de la continuidad (producción de materiales,
  Etapas P1 a P4). Mientras no exista, el estado de 6.1 es el del repertorio del diseño del Módulo 2 para los reutilizados y
  «Pendiente» para ajustados y nuevos, que es el estado inicial que fija esa propuesta. Para los materiales ajustados se usa el
  sufijo «-C» (regla 8 de esa propuesta); la plantilla del documento muestra «M7C»: por confirmar con el cliente.
- `cli/verificar_documento_continuidad.php`: 45 comprobaciones (con armado real del Word). Casos nuevos en
  `verificar_implementacion.php` (146), `verificar_tablero_m3.php`, `verificar_documento_operativo.php` (32),
  `verificar_documento_final.php` (112) y `verificar_experiencia.php`.

## M1-v1.32.1 (2026-11-25)

- **Los datos marcados con [REVISAR] se buscan en internet en una segunda pasada.** Al probar la v1.32.0 en el cliente,
  el asistente dejó «[REVISAR: número de decreto del MINSAL…]» en vez de buscarlo. Ahora, si el material trae marcas
  [REVISAR], la plataforma hace una consulta dirigida con búsqueda web obligatoria solo por esos datos y cada uno
  encontrado queda como fragmento web con su fuente («Editar» / «Aceptar»); los no encontrados siguen con [REVISAR]
  (`review_marks_context()`, `build_web_fill_prompt()`, `apply_web_fill()`). El prompt pide además buscar antes de
  marcar.
- **Origen de la fuente bien reconocido.** En la curaduría, videos de SENAMA e INDH Chile publicados en YouTube salían
  como «Fuente extranjera» porque solo se miraba el dominio. Ahora una fuente es chilena si su dominio es .cl o si la
  institución o el título nombran una institución chilena (`INSTITUCIONES_CHILE`); en YouTube, Vimeo y plataformas
  similares sin institución reconocible se pide «confirma el origen» (`source_origin()`).
- Sin cambios en la base. `verificar_centro_recursos.php`: 95 casos.

## M1-v1.32.0 (2026-11-25)

**Centro de producción: datos que faltan buscados en internet, con referencia, «Editar» y «Aceptar», en todos los tipos
de material** (pedido de Interfases del 25-11-2026). Interruptor `webcentro` (encendido). Prompt `M2-CR-v2`. Sin cambios en la base.

- **Búsqueda con referencia.** En los materiales de texto (Modos A y B: pantalla, HTML, Word y PDF), cuando un dato
  técnico, normativo o de seguridad no está en el diseño ni en los materiales de referencia cargados, el asistente lo
  busca en internet y marca el fragmento con su fuente. La plataforma comprueba cada enlace (`verify_url()`) y arma al
  final la sección «Referencias consultadas», indicando si cada fuente es chilena (.cl), extranjera («confirma que se
  aplica en Chile») o sin enlace verificado (`centro_recursos::prepare_web_markdown()`, `web_restore()`). Si no
  encuentra el dato en una fuente confiable, sigue la marca [REVISAR].
- **«Editar» y «Aceptar» por fragmento.** La página del material lista los fragmentos obtenidos de internet con su
  fuente: «Aceptar» los deja tal cual y «Editar» abre solo ese fragmento; el resto del material no se toca
  (`web_blocks()`, `resolve_web_block()`, `save_web_block()`). En la vista previa se ve dónde empieza y termina cada
  fragmento; las descargas, el HTML para Moodle y la copia no llevan las marcas (`strip_web_marks()`). Los ajustes con
  IA conservan las marcas pendientes.
- **Biblioteca de referencias chilena.** Toda norma, ley, reglamento, norma técnica o guía que cite el asistente debe
  ser de Chile o de uso en Chile (`exante::REGLA_FUENTES_CHILE`), en el Centro (principio 3) y en las fuentes de
  conocimiento de los Módulos 2 y 3 (`exante::knowledge_rules()`, `implementacion::knowledge_rules()`).
- **También en cuestionarios, planillas y presentaciones.** Las marcas van dentro de cada texto del JSON (enunciado,
  opción, retroalimentación, celda, punto o nota) y las fuentes web se agregan a «fuentes» (`web_json_prepare()`,
  `web_blocks_json()`, `resolve_web_block_json()`); las descargas (GIFT, Google Forms, Word, Excel, PowerPoint) salen
  sin marcas. Si la respuesta con búsqueda no viene como JSON, se repite una vez sin búsqueda.
- **Curaduría (Modo C) con «Aceptar» y «Editar» por opción.** «Aceptar» agrega el recurso a los que se usarán (y
  «Quitar» lo saca), en lugar de las casillas; «Editar» ajusta el momento de uso, la justificación y las advertencias
  (`edit_curated_option()`); el título, la fuente y el enlace verificado no se editan. Cada opción indica si es fuente
  chilena o extranjera, y el prompt prioriza recursos chilenos.
- **Edición restringida.** Mientras haya fragmentos de internet por revisar, «Editar el material» completo queda
  bloqueado: solo se edita cada fragmento con su botón. Al revisarlos todos, se habilita de nuevo.
- `verificar_centro_recursos.php`: 91 casos.

## M1-v1.31.4 (2026-11-24)

Correcciones tras auditoría integral de código y prueba visual de los PDFs del Módulo 3 (sin cambios en el esquema de BD):

- **PDF de validación sin frases cortadas al quitar símbolos (`classes/informe_ficha_pdf.php`):** `pdf_text()` ahora distingue entre prefijos decorativos (`✔ Cumple` → `Cumple`) y símbolos usados como sustantivo dentro de una oración (`Ítems en ⚠ o ❌.`, `Todos los ítems en ✔ → ✔ Aprobado.`, `pero con ⚠ o ❌ en ítems…`), reemplazándolos por `«Cumple»`, `«Cumple parcialmente»` y `«No cumple»` (y sus equivalentes en inglés) en lugar de dejar textos rotos como `Ítems en o .` o `pero con o en`.
- **Título de la sección `c)` en los PDFs del Módulo 3 (`classes/informe_ficha_pdf.php`, `lang/es`, `lang/en`):** los informes de validación de implementación y ex-post usan ahora *«Observaciones y sugerencias de mejora»* (`ficha_report_pdf_suggest_m3`) en lugar de mencionar *«de la ficha de diagnóstico»*.
- **Limpieza completa al borrar fichas (`classes/implementacion.php`, `classes/tablero_m3.php`, `classes/exante.php`):** `implementacion::delete_ficha()` elimina también `local_chatbot_m3_envio` y `local_chatbot_m3_encuesta` (y `tablero_m3::load_surveys()` ignora cualquier encuesta cuyo `implid` ya no esté en las fichas activas del curso); `exante::delete_ficha()` limpia `local_chatbot_recurso_ref`, `local_chatbot_recurso`, `local_chatbot_recurso_plan` y los archivos `centro_ref` del diseño borrado.
- **Numeración compuesta en anexos del documento operativo (`classes/documento_operativo.php`):** `annex_per_instrument()` reconoce también encabezados compuestos como `### 6.2 Instrumento 1` o `### 2.1. Instrumento 1`.

## M1-v1.31.3 (2026-11-24)

- **Documento operativo sin espacios en blanco en el guion.** Con el guion ya breve (v1.31.2), cada actividad (título,
  tabla de tareas y «Aspecto | Detalle») seguía saltando entera a la página siguiente y dejaba un tercio de página en
  blanco: el Word mantiene juntas las tablas de menos del 45 % de página. En el estilo operativo el límite baja a 20 %:
  la tabla se parte entre filas (sin partir ninguna fila y repitiendo el encabezado). Con el caso del cliente: 28 → 27
  páginas y las secciones 1 a 5 en 13 (la propuesta indica 8 a 12 «según el número de actividades»; este diseño tiene
  540 minutos). No requiere regenerar: se aplica al descargar. Sin cambios en la base.

## M1-v1.31.2 (2026-11-24)

Ajustes del documento operativo tras probarlo con el caso completo en el cliente (34/36, 30 páginas). Sin cambios en la base.

- **Un anexo por instrumento.** Los anexos empezaban con la presentación y la matriz de alineación de la Etapa 6, que
  justifican el diseño y repiten el aprendizaje esperado y los criterios. Como pide la propuesta genérica del cliente,
  ahora empiezan en el primer instrumento y cada uno se titula «Anexo N · Instrumento…», sin tocar su contenido
  (`documento_operativo::annex_per_instrument()`).
- **Guion de conducción breve.** Las secciones 1 a 5 ocupaban 13 páginas (se piden 8 a 12), 6 de ellas en el guion. El
  prompt (`M2-OP-v2`) pide ahora, como la propuesta del cliente, el código de la tarea (`1.1.1`) en la columna «Tarea» y acciones
  breves (una frase, máximo 15 palabras), sin omitir tareas ni cambiar minutos. Afecta a los documentos que se generen
  o regeneren desde esta versión.

## M1-v1.31.1 (2026-11-24)

- **Informe de validación en PDF: sin cuadros vacíos.** En el cliente, «✔ Cumple», «✔ Aprobado» y «❌ No cumple»
  salían en el PDF con un cuadro vacío en lugar del símbolo: vienen de las cadenas de idioma y la fuente del PDF
  (freesans) no los trae. `informe_ficha_pdf::pdf_text()` los quita solo en el PDF (el color de la insignia ya indica
  el estado); la página web no cambia. Sin cambios en la base.

## M1-v1.31.0 (2026-11-24)

**Módulo 2, cierre de la Etapa 8: Documento operativo de la experiencia de aprendizaje** (especificación de Interfases «Documento Operativo de la Experiencia de Aprendizaje - Propuesta Genérica», 24-11-2026). Interruptor `docoperativo` (encendido). Prompt `M2-OP-v1`. Sin cambios en la base de datos.

- **Generación automática al aprobar (`>= 25` puntos) y versionado (`v1, v2, v3…`):** al cerrar la Etapa 8 con 25 puntos o más, `diseno::evaluate()` encola automáticamente la generación del documento operativo (`documento_operativo::queue_after_eval()`) en la misma tabla `local_chatbot_diseno` con `etapa = diseno::OPERATIVO (9)` (fuera de `diseno::todas()` y filtrado en `diseno::accepted()`). La pantalla de la Etapa 8 (`diseno_fase3.php`) muestra de inmediato el informe de evaluación y ejecuta la generación en segundo plano vía `#diseno-generando` + `diseno::run()`, habilitando **«Descargar documento operativo (Word · vN)»** y **«Generar / Regenerar documento operativo»** (también para diseños ya aprobados antes de esta versión).
- **Arquitectura híbrida de fidelidad estricta** (`classes/documento_operativo.php`):
  - **Secciones 1 a 5 (8–12 páginas sintéticas)** extraídas por el asistente (`build_prompt()`) desde la ficha validada y las Etapas 2 a 6 limpias de cierres (`strip_stage_closures()`): Datos generales (con `Fechas y horario` en blanco), Aprendizaje esperado y criterios textuales, Secuencia instruccional (3.1 Vista general, 3.2 Distribución por jornada en blanco para la persona facilitadora y 3.3 Guion de conducción por actividad), Materiales y recursos (4.1 con `Listo ☐` y 4.2 con `Verificado ☐`) y Plan de evaluación sintético (5.1 Instrumentos, 5.2 Regla de aprobación y 5.3 Equivalencia a 4 niveles con la nota de enlace al Módulo 3). Omite Etapa 1, justificaciones, vacíos, verificaciones, referencias, anexo de consistencia, rúbrica de evaluación y notas `Origen:`. Marca cualquier diferencia entre etapas con `[REVISAR: diferencia entre etapas]` sin inventar valores.
  - **Anexos · Instrumentos de evaluación** extraídos determinísticamente en PHP desde la Etapa 6 aceptada (`extract_stage6_instruments()`), conservando íntegros ítems, puntajes, umbrales, casillas y escalas sin sus secciones de cierre.
  - **Sincronización en vivo con el Centro de Producción** (`repertoire_status_map()` + `sync_repertoire_status()`): cada descarga actualiza automáticamente la columna `Estado` de la tabla 4.1 (`Disponible en el repertorio` / `Parcialmente disponible en el repertorio` / `Pendiente`) y asegura las casillas `☐` en 4.1 y 4.2 sin gastar nueva generación de IA.
- **Estilo Word operativo editable** (`classes/documento_final.php`, `'estilo' => 'operativo'`): cabecera institucional `DOCUMENTO OPERATIVO · EXPERIENCIA DE APRENDIZAJE` con puntaje, tramo, fecha y versión; bandas de `SECCIÓN 1..5` compactas sin páginas en blanco; salto de página garantizado en `ANEXOS · Instrumentos de evaluación` para impresión independiente; marcas `[REVISAR]` resaltadas en ámbar (`FEF3C7`); tablas anchas en orientación horizontal automática.
- **Corrección de 3 falsos positivos de la auditoría automática (Etapas 5 y 7, 24-11-2026):**
  - `diseno::english_paragraphs()` ahora conserva dígitos dentro de los tokens (`IN1`, `IN2`, `IN3` ya no se parten en la preposición inglesa `in`), ignora fórmulas matemáticas (`Porcentaje Final de Logro (%) = ...`) y exige al menos 3 palabras funcionales inglesas distintas.
  - `diseno::evaluation_plan_issues()` evalúa la presencia de la columna de aplicador a nivel de toda la Etapa 5 (si el Registro de instrumentos ya incluye `Responsable`, `Persona que aplica`, `Evaluador/a`, `A cargo`, `Agente` o `Facilitador/a`, no dispara aviso sobre tablas auxiliares o matrices criterio × instrumento), y `build_audit_prompt()` indica explícitamente al auditor aceptar rótulos equivalentes.
  - `diseno::evaluation_plan_issues()` detecta filas de cierre (`Total`, `Subtotal`, `Suma`) en cualquier columna de la fila (evitando el `200 %` cuando «Total sumativo» iba en la segunda columna), excluye filas puramente formativas/diagnósticas y no suma ponderaciones en matrices por criterio donde se repite un mismo instrumento.
  - `diseno::evaluation_plan_issues()` ya no suma dos veces la ponderación de un instrumento registrado en varias filas
    (una por aplicación, como pide la Regla 17) que repite su ponderación en cada fila: en una prueba daba 160 % en vez
    de 100 %. Ahora suma también contando una vez cada instrumento por su código (`diseno::instrument_key()`: columna
    «N.º»/«Código» o primera celda; sin código, el nombre sin «(aplicación N)») y avisa solo si ninguna de las dos sumas
    da 100 %; el aviso informa la suma por instrumento.
  - `modulo2_setup::remove_center_button()` ahora limpia también enlaces envueltos en `<p>` además de `<div>`.
- **Informe de validación de la ficha descargable en PDF con logo de Interfases** (pedido del 23-11-2026, interruptor `pdfvalidacion` encendido): nueva clase `classes/informe_ficha_pdf.php` sobre TCPDF (sin servicios externos) con botón **«Descargar informe (PDF)»** (`action=pdf`) en `ficha_exante.php` (Módulo 2, Fase 1), `ficha_implementacion.php` (Módulo 3, Fase 1) y `ficha_expost.php` (Módulo 3, Fase 4). Incluye cabecera institucional con `pix/logo_interfases.png` (en portada de página 1 y encabezado corrido en páginas 2+), tira de conteos (`Cumple`, `Parcial`, `No cumple`), datos de la ficha, checklist completo por sección sin cortes de fila (`<thead>` + `nobr`), condición final y regla aplicada, ítems críticos bloqueantes, tiempo restante (M3), debilidades, propuestas, observaciones pendientes, verificaciones aritméticas, documentos revisados y pie `Página X de Y`. Verificador `cli/verificar_informe_ficha_pdf.php` (10 comprobaciones con PDF real multipágina e imagen incrustada).
- `cli/verificar_documento_operativo.php`: 26 comprobaciones puras (incluyendo armado real de `.docx` y validación de `word/document.xml`).

## M1-v1.30.1 (2026-11-24)

- **Botón «Ir al Centro de producción de recursos» al final de la página** (pedido del 23-11-2026, tras revisar la pestaña del Centro en el curso 4). Como los textos de esa pestaña (*Presentación del Centro*, *Cómo Trabajar con el Centro*, *Repositorio de Recursos*) están en etiquetas («Texto y medios») dentro de la sección y no en su resumen, poner el botón en el resumen lo mostraba arriba de todo. Ahora `modulo2_setup::remove_center_button()`, `center_button_html()` y `center_button_plan()` + `cli/configurar_modulo2.php` quitan el botón del resumen superior cuando la sección tiene actividades visibles y lo ubican como etiqueta propia al final de la sección (debajo de todos los recursos, igual que en el Módulo 3), moviéndolo al final si quedara arriba. Idempotente; sin cambios en la base. Al desplegar, volver a correr `cli/configurar_modulo2.php --curso=ID` (primero con `--simular`).

## M1-v1.30.0 (2026-11-24)

**Módulo 3: tablero de indicadores, vistas y uso** (documento de Interfases «Propuesta Dashboard Módulo 3 - Indicadores, Vistas y
Uso»). Mismo patrón que el tablero del Módulo 2. Base: versión `2026112400` (dos tablas nuevas).

- **Tres vistas** en `tablero_m3.php?courseid=ID`: **Mi avance** (cada persona, solo con su información; etapas 0 a 15, los dos
  ciclos de validación, resultados, decisión y ajuste, cierre del ciclo y la encuesta), **Acumulado** (permiso
  `viewanalytics`; sin nombres; filtros de cohorte —grupo del curso—, organismo ejecutor, plan formativo, módulo y período) y
  **Calidad del agente** (permiso `managekb`; encuesta anónima y alertas).
- **Indicadores A a G** (`classes/tablero_m3.php`, cálculo puro: `facts()` por evaluación → `program()`, `agent()`, `notices()`,
  `alerts()`): uso y adopción (tasa de inicio, guía y ejemplo antes del primer envío, oportunidad del registro: la última fecha que
  entiende `parse_date()` del campo «Fecha(s)»); registro y validación de la ficha de registro (Etapa 0) y de la ficha ex post
  (Etapa 10) (completa al primer intento, campos faltantes, decisión, ciclos hasta aprobar, ítems CRÍTICO, logros recalculados);
  resultados de la implementación (logro por criterio y promedio, cobertura, brechas por criticidad, nivelación, fidelidad);
  decisión y ajuste (tipo, condición determinante, uso del tiempo restante, avance y duración por etapa); cierre del ciclo (logro
  final y ganancia, nivelación, profundización, brechas persistentes, reacción y transferencia, buenas prácticas confirmadas);
  relación con el Módulo 2 (puntaje del diseño y ganancia según el tipo de ajuste); calidad del agente.
- **Ocho avisos automáticos** (registro pendiente, corrección pendiente, ítem CRÍTICO observado, brecha de criticidad alta,
  tiempo restante insuficiente, cierre del ciclo pendiente, proceso detenido y encuesta pendiente) por las notificaciones de Moodle
  (tarea `send_m3_notices` cada hora; proveedor `avisom3`). Los plazos «X» son ajustes: `m3plazoregistro`, `m3plazocorreccion`,
  `m3plazocierre` y `m3plazodetenido` (7 días por defecto, los define el cliente antes de la puesta en producción). Cinco
  alertas para la administración (calidad global baja, pregunta crítica baja, desacuerdo con la decisión, errores reportados y baja
  representatividad).
- **Encuesta breve** (preguntas 1 a 8 de la propuesta; la 4 solo en la Fase 3) al consolidar la Fase 3 (Etapa 8) y la Fase 4
  (Etapa 15); `calidad.php` y `expost.php` invitan a responderla. **Registro de envíos** al control de entrada de las dos fichas
  (`local_chatbot_m3_envio`, desde `ficha_implementacion.php` y `ficha_expost.php`). Botón flotante al tablero en los cursos del
  Módulo 3 (`fabm3`). Interruptores `tablerom3`, `avisosm3` y `fabm3`.
- **Lo que la propuesta pide y todavía no se puede calcular** (el asistente no lo entrega como campo estructurado; se informa como
  «no disponible», sin estimarlo): n.º de cambios por tipo y por causa de la implementación, y el aviso por «pendiente vinculado
  al desempeño central» (la brecha alta se avisa solo por logro inferior a 30 %). El criterio de desempeño central de las brechas
  persistentes tampoco se identifica: se informan todas las situaciones bajo Adecuado y todas las personas en Insuficiente.
- Aproximaciones documentadas: el aviso «Cierre del ciclo pendiente» parte de la fecha de la experiencia de continuidad de la ficha ex
  post y, si aún no existe, de la consolidación de la Fase 3; el tiempo de la experiencia de continuidad se lee de la fila «Total» de
  la Etapa 6 (si no la trae, no se estima); los diseños validados de la tasa de inicio son los diseños terminados del Módulo 2
  (seis etapas y plan adjunto) de las personas inscritas.
- `cli/verificar_tablero_m3.php`: 72 casos.

## M1-v1.29.1 (2026-11-23)

- **Revisión aritmética: sumas entre paréntesis.** En el caso completo del cliente, la Etapa 3 escribió «(60 + 420 + 60 =
  540 min)», que está bien, y la revisión leyó «420 + 60 = 540» (saltaba el primer número tras «(») y pidió una
  corrección que no hacía falta. Ahora la suma se lee completa; un factor de multiplicación o división («2 × (30 + 15)»)
  sigue sin verificarse (`diseno::arithmetic_expression_issues()`). Sin cambios en la base.

## M1-v1.29.0 (2026-11-23)

**Módulo 2: auditoría automática determinística, Reglas 14 a 17, prompt desfragmentado por etapa y anexo obligatorio en Etapa 7** (a partir del análisis de inconsistencias de Interfases del 23-11-2026). Interruptor `auditoriam2` (encendido). Prompt `M2-F2-etapas-v15`. Sin cambios en la base.

- **Reglas 14 a 17 y dos precisiones** (`diseno::REGLA_14_CALCULO_ASCENDENTE`, `REGLA_15_QUIEN_APLICA`, `REGLA_16_VARIAS_TAREAS`, `REGLA_17_UNA_FILA_POR_APLICACION`, `REGLA_1_AMPLIACION_MATERIALES`, `REGLA_FORMATOS_CERRADOS`): cálculo ascendente desde las tablas sin fijar totales previos, columna «Persona que aplica» en el registro de Etapa 5 («acompañar» o «supervisar» no cuenta como aplicar), desglose de tiempo en actividades con varias tareas, una fila por aplicación en Etapa 5, prohibición de catálogo propio de materiales o instrumentos (`INS-*`) en Etapa 3, y formatos de salida cerrados en Etapa 4 (nunca «Markdown» ni «tabla Markdown»).
- **Prompt desfragmentado por etapa** (`diseno::rules_for_stage()`): con `auditoriam2` encendido, cada etapa (1 a 6) recibe únicamente las reglas de consistencia que le aplican en lugar de repetir las 10 reglas completas en todas las etapas, reduciendo el ruido y mejorando el cumplimiento del modelo.
- **Revisión determinística en código PHP por etapa** (`diseno::stage_issues()`, `arithmetic_expression_issues()`, `grouping_issues()`, `sequence_issues()`, `evaluation_plan_issues()`, `instruments_issues()`, `design_audit_facts()`, y ampliación de `production_issues()`): valida aritmética real (sumas explícitas tipo `30 + 150 + 150 + 30 = 330`, sumas de tablas de actividades vs subtotales/títulos/ficha 2.3, ponderaciones = 100 %, coherencia de umbrales), agrupamientos que parten duplas (subgrupos impares con duplas o producto ≠ participantes de la ficha), catálogo de materiales/instrumentos en Etapa 3, formatos fuera del catálogo (`Markdown`, herramientas externas) e instrumentos `INS-*` en Etapa 4, columna «Persona que aplica» sin aceptar solo acompañamiento y una fila por aplicación en Etapa 5, equivalencia a los 4 niveles del Módulo 3 en Etapa 6 y cruce de códigos `M1..Mn` entre etapas. En las hojas de las Etapas 2 a 6 avisa con el botón «Usar como ajuste».
- **Etapa 7 — Auditoría independiente dedicada y requisito obligatorio para avanzar a Etapa 8** (`diseno::build_audit_prompt()`, `has_consistency_annex()`, `can_confirm_consolidation()`, `replace_consistency_annex()`): separa la verificación de consistencia en una llamada dedicada y corta a Gemini alimentada con los hallazgos objetivos de PHP (impidiendo declarar «Consistente» un error demostrado por código), conserva las 6 etapas completas por código si la consolidación larga se corta por tamaño y adjunta igual el anexo verificado, y bloquea en servidor y en pantalla («Confirmar consolidación») el paso a la Etapa 8 mientras falte el anexo obligatorio de verificación de consistencia.
- **Revisión del 23-11-2026 con el diseño real del cliente:** la revisión en código ya no lee el «Registro de ajustes»
  ni el anexo de consistencia, que describen cambios (`without_change_log()`; daba un falso «4 subgrupos de 5 personas»
  en la Etapa 3), y la Etapa 2, que define las fases y su tiempo, recibe las reglas 4 y 14 y su revisión de tiempos
  (`phase_time_issues()`: títulos de fase o momento con minutos, tablas de fases y sumas escritas).
- **Etapa 8:** recibe además las filas «Inconsistente» del anexo y los hallazgos objetivos vigentes de PHP (`design_audit_facts()`) para considerarlos en debilidades, recomendaciones y puntaje, sin modificar la rúbrica.

## M1-v1.28.7 (2026-11-21)

- El estado del centro en la lista de diseños («En producción: N de M») cuenta solo el plan vigente: lo producido de una
  versión anterior del diseño («(ant.)») ya no suma. Visto al actualizar el plan en el cliente (decía 5 de 11 en vez de
  2 de 7). Sin cambios en la base.

## M1-v1.28.6 (2026-11-21)

- **Actualizar el plan del centro con una Etapa 4 nueva** (`centro_recursos::plan_merge()`, `same_material()`, puras).
  Al rehacer la Etapa 4 con las reglas de materiales producibles en el cliente, los materiales se renumeraron (el M3 pasó
  a ser otro) y el plan conservaba las filas antiguas por código. Ahora un pendiente con el mismo código se actualiza (y
  se reinicia si es otro material); uno producido se conserva si es el mismo material y, si su código ahora es otro
  material o salió del plan, queda con el código marcado «(ant.)» y su versión; un pendiente que salió se quita. Sin
  cambios en la base.

## M1-v1.28.5 (2026-11-21)

- **Revisión automática de la lista de producción de la Etapa 4** (`diseno::production_rows()`, `production_issues()`,
  puras; interruptor `reglasproduccion`). Al probar la Etapa 4 en el VPS del cliente, el asistente juntó en M2 la curaduría
  con tarjetas impresas y dejó en Modo A materiales con «PDF», y su verificación declaró cumplir la regla 11. La etapa en
  borrador avisa ahora de cada material que combina modos o que está en Modo A con un archivo descargable (Modo B en el
  catálogo), con el botón «Usar como ajuste», que copia el pedido de corrección. Sin cambios en la base.

## M1-v1.28.4 (2026-11-21)

**Módulo 2: materiales producibles y economía de recursos de IA en la Etapa 4** (documento de Interfases «Ajuste Prompt Maestro M2 - Materiales Producibles y Economía de Recursos IA», 21-11-2026). Interruptor `reglasproduccion` (encendido). Prompt `M2-F2-etapas-v14`. Sin cambios en la base.

- **Bloque 7, textual, en el prompt de la Etapa 4** (`diseno::BLOQUE_CATALOGO_PRODUCCION`), como nueva sección a continuación de «REGLAS DE CONSISTENCIA DEL DISEÑO»: catálogo de capacidades de producción (Modos A, B y C, formatos de salida, costos relativos de los tipos de material y recursos físicos del entorno formativo fuera del catálogo).
- **Bloque 8, textual, al inicio de la Etapa 4** (`diseno::BLOQUE_REGLAS_PRODUCCION`): Regla 11 (materiales producibles con IA en un solo modo, separación de recursos físicos, sin herramientas externas ni instrumentos de Etapa 6, orden de alternativas y especificación de búsqueda en Modo C), Regla 12 (economía de recursos de IA sin sacrificar criterios ni seguridad), Regla 13 (especificación lista para producir con código `M1, M2…` y campos completos) y registro obligatorio en 4.1, 4.2 (dos listas: lista de producción para el centro y lista de recursos físicos del entorno formativo) y 4.3 (factibilidad de producción con IA).
- **Adaptación a la plataforma** (revisión del 21-11-2026; el Prompt Maestro es un solo texto y aquí cada etapa tiene su
  pedido): el catálogo del bloque 7 va también en la Etapa 3, que propone los recursos de cada actividad antes de la
  Etapa 4; y con la Etapa 4 aceptada, las Etapas 3, 5 y 6 citan los materiales por su código y nombre
  (`diseno::CODIGOS_MATERIALES_PLATAFORMA`, regla 13: «se mantiene en todas las etapas»), porque la fila «Producción de
  materiales» de la Etapa 7 compara esos códigos en las Etapas 3 y 5.
- **Bloque 9, textual, en Etapa 4 y Etapa 7:** 6 verificaciones adicionales al final del control de calidad interno de la Etapa 4 (`diseno::BLOQUE_CALIDAD_PRODUCCION`) y la fila «Producción de materiales» (`diseno::BLOQUE_CONSISTENCIA_PRODUCCION`) más el catálogo como referencia en la verificación de consistencia de la Etapa 7. No modifica las Etapas 1, 2, 3, 5 ni 6, ni la rúbrica de la Etapa 8, ni el Centro de Producción retrocompatible.

## M1-v1.28.3 (2026-11-19)

- **Paginación inteligente en PDF y Word del centro (sin bloques ni tarjetas cortadas)** (pedido del 19-11-2026, a partir del PDF real de M1 descargado en producción). Sin cambios en la base; aplica también a materiales ya guardados.
  - `diagrama::extract_cards()` recupera todas las tarjetas de `m2-diagrama` en orden (incluyendo zigzag con `←`) aun cuando `clean_text()` de Moodle eliminó los atributos `data-n` al guardar el material en BD (causa por la que los pasos de `M1` se partían por la mitad entre páginas 1 y 2).
  - En **PDF** (`recurso_export::build_pdf()` + `format_pdf_blocks()`), cada unidad didáctica (sección + apoyo visual + intro + diagrama, `<h3>` + lista corta, recuadros, tarjetas y tablas compactas) se evalúa con transacciones nativas de TCPDF (`startTransaction()` / `rollbackTransaction()`): si se partiría al pie de página, retrocede y salta completa a la página siguiente.
  - En **Word** (`documento_final.php`), se añade `<w:widowControl/>`, `<w:cantSplit/>` en recuadros/diagramas, borde superior de acento en las tarjetas de pasos y `<w:keepNext/>` encadenado entre cabecera de sección → apoyo visual → introducción breve → primer bloque, además de listas cortas y tablas compactas unidas.
  - **Metadatos y listas en línea** (`prepare_material_parts()` + `expand_inline_bullets()`): separa metadatos con `<br>` o pegados en línea, omite ruido técnico (`Formato de salida`) en la cabecera del participante y convierte párrafos con `* ... * ...` (como «Rol de las personas pares de apoyo») en listas `<ul>` limpias.

## M1-v1.28.2 (2026-11-19)

- **Marcas [REVISAR] con botones** (pedido del 19-11-2026): el aviso del material lista cada marca con «Dato verificado:
  quitar la marca» y «Corregir» (un campo para el dato correcto que reemplaza la marca), sin abrir la edición a mano
  (`resolve_mark()`, pura; `save_resolved_mark()`). Al resolver una marca, el contador se actualiza y un material entregado
  vuelve a borrador para aprobar la versión siguiente. En cuestionarios, planillas y presentaciones (contenido
  estructurado) el aviso indica corregir con «Pedir ajuste». Sin cambios en la base.

## M1-v1.28.1 (2026-11-19)

- **Etapa 11, aprobar el material** (aviso del 19-11-2026: «apreto eso y no hace nada»). El botón sí registraba la
  versión, pero la página no cambiaba, el aviso quedaba arriba fuera de la vista y el botón seguía ahí con la versión
  siguiente (cada clic sumaba una versión idéntica). Ahora, al aprobar, se vuelve al plan de producción con el aviso de
  cierre de la Etapa 11 y el material «Entregado vN»; un material entregado y sin cambios muestra «Entregado (vN)» en vez
  del botón (`can_approve()`), y editarlo a mano o cambiar la selección de la curaduría lo devuelve a borrador para la
  versión siguiente (`state_after_change()`). Sin cambios en la base.

## M1-v1.28.0 (2026-11-19)

**Rediseño visual moderno, didáctico y amigable de los materiales del Centro de Producción de Recursos** (pedido del 19-11-2026, a partir del PDF real de M1). Sin cambios en la base; aplica automáticamente tanto a materiales nuevos como a los ya guardados al previsualizar o descargar.

- **PDF (`recurso_export::build_pdf()`, `format_pdf_html()`):** cabecera editorial moderna en índigo y cian Interfases (`#1B2B5E` / `#1EA7E1`) con logo en panel blanco, tira limpia de metadatos (`Organismo`, `Curso`, `Persona facilitadora`), deduplicación del título principal, tarjeta «Propósito del recurso» en lugar de «Encabezado e identificación», cintas numeradas de sección (`01`, `02`, `03`…) emparejadas con su bloque inicial en `nobr="true"` para evitar títulos huérfanos, pictogramas SVG vectoriales reales incrustados (`svg_tcpdf_src()`, distinguiendo higiene, ergonomía, convivencia, seguridad, alerta, nota, ejemplo, tiempo, video y fuentes), recuadros didácticos por tipo (`Nota de profundización`, `Ejemplo práctico`, `Importante`, `Recuerda`), tiras horizontales de 2–4 pasos con flechas vectoriales y filas numeradas compactas para 5+ pasos, tarjetas comparativas con barra superior de color, tablas con filas alternadas, tarjeta «Fuentes utilizadas» (reparando listas en línea con `* `), encabezado corrido desde la página 2, pie institucional con `Página X de Y` y eliminación definitiva de la marca de agua `Powered by TCPDF`.
- **Word (`.docx`, `recurso_export::build_docx()` + `documento_final.php`):** estilo editorial `'recurso'` con cabecera moderna índigo/cian, tira de metadatos, secciones con banda celeste y acento lateral, recuadros didácticos con borde lateral de color y `<w:cantSplit/>`, tarjeta de apoyo visual, tarjeta de fuentes y resaltado ámbar para marcas `[REVISAR]`. El diseño de los documentos de Fases 2 y 3 queda intacto (`verificar_documento_final` 111/111).
- **PowerPoint (`.pptx`), Excel (`.xlsx`), HTML Moodle y vista previa (`centro_recursos.php`):** diapositivas luminosas con acento cian, insignia numérica y grilla automática de tarjetas redondeadas para puntos «Título: detalle»; planillas Excel con cabecera inmovilizada, filas alternadas, bordes suaves y anchos equilibrados (conservando fórmulas en fila 2); HTML compatible con Moodle y vista previa en pantalla con el mismo diseño moderno en tarjetas; repertorio `.zip` suma `00_Repertorio_de_recursos.pdf`.

## M1-v1.27.3 (2026-11-19)

- **Acceso directo al centro de producción en el curso** (pedido del 19-11-2026): `configurar_modulo2.php` pone en la
  pestaña «Centro de Producción de Recursos de Aprendizaje» solo el botón «Ir al Centro de producción de recursos»; ya no
  agrega el texto de presentación, porque la pestaña del cliente trae sus propios recursos (Presentación del Centro, Cómo
  trabajar con el Centro, Repositorio). Idempotente. Sin cambios en la base.

## M1-v1.27.2 (2026-11-19)

- **Word del centro:** las tarjetas lado a lado (dibujos ASCII convertidos, `m2-tarjetas`) conservan su color de fondo,
  su borde y sus viñetas, con el texto a la izquierda y sin partirse entre páginas; antes tomaban las franjas de una tabla
  común (`documento_final`). Revisado con el PDF y el Word del M1 y del M3 descargados del cliente con la v1.27.1: flujo en
  vertical con «▼», tarjetas, niveles en secuencia, casillas ❏ y pictogramas como «Ilustración sugerida». Sin cambios en
  la base.

## M1-v1.27.1 (2026-11-19)

Revisión de los PDF del M1 y del M3 descargados del VPS del cliente con la v1.27.0. Sin cambios en la base.

- **PDF:** el diagrama de tarjetas va en vertical (una tarjeta por fila, en orden, con «▼» entre ellas y sin partirse
  entre páginas): en el zigzag, TCPDF no dibujaba las flechas y dejaba las cajas altas y vacías (`diagrama::pdf_flows()`).
- **Dibujos ASCII:** al mostrar y descargar, `list_flows()` tomaba antes el dibujo del M3 como un flujo (trae «|» y «v»)
  y lo mostraba como pasos con «/»; ahora el dibujo se convierte primero como tarjetas.

## M1-v1.27.0 (2026-11-19)

**Materiales formales, estables y legibles** (pedido del 19-11-2026, con los PDF del M1 y el M3 del cliente). Sin
cambios en la base. Afecta al centro de producción y también a los productos del Módulo 2 (mismos diagramas).

- **Diagramas de pasos:** las líneas que solo dibujan la unión entre cajas (`│`, `▼`, `|`) ya no cuentan como cajas
  (con ellas el M1 pasaba de 12 «cajas» y salía como viñetas); «[Momento 1: texto]» se lee como rótulo y texto. Las cajas
  son tarjetas con rótulo pequeño en mayúsculas («MOMENTO 1», o «PASO n» en una secuencia sin números), texto
  destacado y esquinas redondeadas (`diagrama::parse()`, `render_html()`, `is_connector()`).
- **Lo ya guardado se corrige al mostrar y descargar:** una lista de pasos con conectores pasa a diagrama
  (`list_flows()`) y un dibujo ASCII guardado línea por línea (`+----+`, `| … |`, `v`) pasa a tarjetas lado a lado o a
  pasos, con los títulos en tipo oración (`ascii_lists()`, `ascii_html()`, `ascii_groups()`, `sentence()`). El PDF del M3
  lo mostraba como una tabla rota.
- **PDF y HTML para Moodle:** el diagrama y las tarjetas no llevan la cuadrícula de las tablas; la casilla «☐» se dibuja
  con ZapfDingbats (freesans no la tiene y salía «?»).
- **Pictogramas:** se muestran como «Ilustración sugerida: …» (con su icono en pantalla y en Moodle), también los ya
  guardados (`pictogram_captions()`, `legacy_pictograms()`); antes salían como texto entre corchetes o como un icono
  sin explicación.
- **Prompt del centro:** redacción formal y clara, títulos en tipo oración, datos de identificación una sola vez, tablas
  para comparar, nunca dibujos con caracteres y como máximo un pictograma por sección. El prompt del Módulo 2 pide los
  diagramas sin líneas de conectores.

## M1-v1.26.1 (2026-11-19)

**Centro de producción, Modo C: videos verificados de verdad.** Al probar en el VPS del cliente, el asistente entregó
cuatro enlaces de YouTube inventados (`watch?v=VocesMayoresINDH`) y la verificación los aceptó, porque YouTube responde
200 aunque el video no exista. Sin cambios en la base.

- `video_ref()` (pura) reconoce YouTube y Vimeo y rechaza ids con formato imposible; `verify_url()` confirma cada video
  con oEmbed (existe y es público) y la ficha muestra su título y canal reales.
- Si ningún enlace existe, la búsqueda se repite una vez indicando cuáles fallaron.
- El prompt del Modo C prohíbe construir o adivinar enlaces y recuerda «experiencia de aprendizaje», nunca «sesión».

## M1-v1.26.0 (2026-11-19)

**Centro de producción: materiales mixtos (B/C, A/B, A/C).** Hasta ahora un material que combina partes en distintos
modos (por ejemplo, la cápsula audiovisual con tarjetas de debate) se producía solo en su parte B. Sin cambios en la base.

- **Etapa 9:** el plan divide cada material mixto en una fila por parte (`M2-B`, `M2-C`), con el modo y el formato de
  cada una (los declara el asistente en «partes» o se deducen del formato: `split_mixed()`, `part_format()`, puras).
  Un plan anterior con la fila mixta sin producir se reemplaza por sus partes al actualizarlo.
- **Etapa 10:** cada parte se produce en su modo (la C como ficha de curaduría con búsqueda y enlaces verificados) y los
  prompts indican qué parte es (`part_note()`).
- **Etapa 11:** el material queda «Entregado parcialmente» mientras falte una parte y «Entregado» con todas
  (`material_groups()`); el plan muestra el estado del material bajo cada parte y el estado del centro cuenta materiales.
  Sale el botón manual «Registrar como entrega parcial».
- **Etapa 12:** el repertorio muestra el material mixto en una fila, con el modo, los formatos y la versión de cada parte.

## M1-v1.25.1 (2026-11-19)

Correcciones encontradas al probar el centro de producción en el VPS del cliente con una cuenta de estudiante (lista de
diseños, plan de 12 materiales, estructura, material en Modo B, ajuste por sección, descargas PDF y Word, entrega, cierre
con repertorio .zip y reapertura). Sin cambios en la base.

- El botón de volver al curso mostraba `[[backtocourse]]`: usa la cadena existente `back_to_course_clear`.
- `verificar_idiomas.php` revisa además que toda clave pedida con `get_string('…', 'local_chatbot')` exista en
  `lang/es`, para que una cadena faltante no llegue a producción.
- El ajuste por sección recibía las negritas en MAYÚSCULAS (`html_to_text()` de Moodle) y el asistente las copiaba así:
  `headings_as_markdown()` deja negritas y cursivas en Markdown.

## M1-v1.25.0 (2026-11-19)

**Módulo 2: Centro de producción de recursos de aprendizaje (Etapas 9 a 12)** (documentos de Interfases: Especificación
funcional v2, Guía de uso, Prompt complementario y Ejemplo de uso). Interruptor `centrorecursos` (encendido). Prompt
`M2-CR-v1`. **Migración de BD `2026111902`** (tres tablas nuevas: `local_chatbot_recurso_plan`, `local_chatbot_recurso`,
`local_chatbot_recurso_ref`).

- **Pestaña y página independiente** (`centro_recursos.php`, `classes/centro_recursos.php`, enlace opcional desde Fase 3
  cuando el diseño alcanza 25+ puntos y soporte en `modulo2_setup` / `cli/configurar_modulo2.php`): despliega todos los
  diseños validados (`>= 25` puntos y consolidación vigente) de la persona facilitadora, conserva plan y repositorio por
  separado para cada diseño y no modifica el diseño validado ni bloquea el Módulo 3.
- **Flujo completo de Etapas 9 a 12:** Plan de producción desde la Etapa 4 (retrocompatible con diseños previos sin modos
  declarados; excluye recursos físicos e instrumentos de la Etapa 6), carga y reutilización de materiales técnicos propios
  de referencia (PDF, Word, Excel e imagen, máx. 10 MB, en Moodle File API), aprobación previa de estructura (10.2),
  producción según Modo A/B/C (10.3), ajustes focalizados por sección y edición manual con conteo/resalte de marcas
  `[REVISAR: motivo]` (10.4), registro versionado `v1, v2…` (Etapa 11) y cierre con repertorio consolidado descargable
  en `.zip` (Etapa 12).
- **Modo B en PHP puro, sin servicios externos de Azure** (`classes/recurso_export.php`): Word editable (`.docx`), Excel
  editable (`.xlsx` con PhpSpreadsheet / OOXML), Presentaciones editables (`.pptx` con plantilla Interfases y notas del
  facilitador), PDF imprimible (`Carta`, `A4`, `A4 horizontal`, `A3`, `A2` y tarjetas `9 × 6 cm` con TCPDF `freesans` y
  pictogramas vectoriales SVG), HTML limpio compatible con Moodle y Cuestionarios desde una sola fuente JSON (Moodle GIFT
  `.txt` UTF-8 validado, script Google Apps Script `.gs` y versión impresa con pauta separada).
- **Modo C con verificación real de enlaces:** búsqueda web con Gemini + verificación HTTP en PHP con protección SSRF
  (`is_safe_public_url()`, `verify_url()`, `filter_verified_links()`), descartando enlaces rotos o privados.
- **Revisión contra los documentos del cliente:** preguntas textuales de la selección del diseño, la 10.1 y la 10.4
  (`PREGUNTA_DISENO`, `PREGUNTA_REFERENCIAS`, `PREGUNTA_REVISION`); principio 5 y control de calidad interno completos y
  textuales (el control también en los ajustes); Modo C con «No descargues ni reproduzcas los recursos: solo se
  enlazan»; «persona facilitadora» en lugar de «facilitador/a»; textos de la página en `lang/es` y `lang/en`.
- **Ajuste por sección (10.4):** el asistente entrega solo las secciones modificadas y el código las reemplaza en el
  material por su título (`merge_sections()`, `html_sections()`, `heading_key()`, `headings_as_markdown()`, puras); si
  la sección no existe, se avisa en vez de adivinar. Si la persona pide el material completo, se toma completo.
- **Corrección:** ajustar una ficha del Modo C borraba sus opciones (se guardaba como texto); ahora se ajusta sobre su
  JSON y los enlaces se vuelven a verificar.
- **Verificación:** nuevo script `cli/verificar_centro_recursos.php` (36 casos, incluyendo generación y validación real
  en disco de `.docx`, `.xlsx`, `.pptx`, `.pdf`, `.gift`, `.gs`, `.html` y `.zip`).

## M1-v1.24.9 (2026-11-19)

**Módulo 3, Fase 1: ajustes del formulario en línea de la ficha de implementación** (documento de Interfases «Ajustes
Formulario on-line», 19-11-2026). Sin cambios en la base ni en los prompts.

- **Autocompletado desde el diseño elegido** (`implementacion::auto_values()`, `AUTOCOMPLETADOS`): al elegir el diseño se
  cargan solos plan formativo, módulo, nombre de la experiencia, nombre de la persona facilitadora (de la ficha de
  diagnóstico del Módulo 2, que ahora entra en `design_reference()`), tiempo total disponible, tiempo asignado a la
  experiencia y aprendizaje esperado. Van de solo lectura cuando el diseño los declara; si no, los escribe la persona.
  Fechas, horario, participantes inscritos y presentes y tiempo efectivamente utilizado siguen siendo manuales, como del
  apartado 3 en adelante. Al cambiar de diseño sin recargar la página, la ficha se rellena con su JS.
- **Criterios de evaluación por selección** (`criterion_selected()`): se cargan todos los del diseño validado como casillas
  y la persona marca con un clic los que efectivamente trabajó. Cada criterio queda en la misma posición que tiene en el
  diseño (`criterioN`), con su texto; la tabla 4.1 lleva esa posición y admite posiciones no consecutivas. Desaparece el
  botón «Agregar criterio de evaluación». El tope de criterios pasa de 15 a 20 (`CRITERIOS_MAX`, como en la Fase 4).
- **El guardado aplica el diseño** (`apply_design()`): los campos automáticos quedan con el valor del diseño y un criterio
  que no es del diseño se descarta, de modo que la ficha no se aparta del diseño por una transcripción. `prefill()` carga
  los vacíos al mostrar sin pisar lo escrito. Se quita el recuadro «Datos del diseño seleccionado», que ya no hace falta.
- **Notas del apartado 2** según el documento: se elimina la nota bajo el subtítulo 2.1; «Aprendizaje esperado» lleva
  «Transcripción del aprendizaje esperado tal como está formulado en el diseño instruccional validado.»; la nota sobre los
  criterios pasa a «Seleccione solo los criterios de evaluación que efectivamente se abordaron, tal como figuran en el
  diseño instruccional validado para este aprendizaje esperado». El 2.2 queda igual y manual.
- Librería del Módulo 3: `02_ficha_registro.md` y `03_guia_llenado.md` describen el nuevo llenado (hay que recargarla con
  `cargar_libreria.php --ambito=m3` al desplegar). `verificar_implementacion.php`: 143 casos (14 nuevos).
- Límite conocido: una ficha guardada antes de este cambio con criterios transcritos a mano que no coinciden (≥ 90 %) con
  el criterio de su misma posición en el diseño pierde esos criterios al guardar; hay que marcarlos de nuevo.

## M1-v1.24.8 (2026-11-19)

**Módulo 2: reglas de consistencia del diseño** (documento de Interfases «Ajuste Prompt Maestro M2 - Reglas de
Consistencia del Diseño», versión genérica del 19-11-2026). Interruptor `reglasconsistencia` (encendido). Prompt
`M2-F2-etapas-v13`. Sin cambios en la base.

- **Bloque 4, textual, en el prompt de las etapas 1 a 6** (`diseno::BLOQUE_REGLAS_CONSISTENCIA`), a continuación de
  «CONTROL DE CAMBIOS ENTRE ETAPAS»: diez reglas de consistencia aplicables a cualquier diseño (fuente única de cada
  elemento, registro de instrumentos en Etapa 5, umbral único, verificación aritmética en Etapas 3, 5 y 6, evaluación
  individual del desempeño, coherencia de agrupamientos, factibilidad de la observación, vacíos y soluciones sin
  contradicción, numeración y equivalencia a los cuatro niveles del Módulo 3).
- **Bloque 5, textual, en la Etapa 7** (`diseno::BLOQUE_CONSISTENCIA_EXTRA`): cinco filas nuevas en la tabla de
  verificación de consistencia del Bloque 3, después de «Evidencias e instrumentos» (registro de instrumentos,
  verificación aritmética, agrupamientos y observación, vacíos de información y equivalencia de niveles).
- **Bloque 6, textual, al final del control de calidad interno de cada etapa** (`diseno::BLOQUE_CALIDAD_CONSISTENCIA`):
  verificar el cumplimiento de las reglas de consistencia aplicables y no declarar coincidencias exactas o alineación
  absoluta sin haber hecho la comparación o el cálculo correspondiente. No modifica etapas, rúbrica ni reglas vigentes.

## M1-v1.24.7 (2026-11-10)

- Word: en las tablas, la columna de textos largos queda más ancha que una de textos medianos (peso de columna hasta
  150 y por celda hasta 300, antes 60 y 120). Visto al probar en el VPS del cliente el Word final con la inconsistencia
  aceptada: el «Registro de ajustes» del anexo partía su última fila y dejaba tres líneas solas en una página
  horizontal; ahora cabe en una página, y en ese diseño el documento pasa de 60 a 58 páginas, sin empeorar las demás
  tablas anchas.

Prueba completa del control de cambios en el VPS del cliente (cuenta de prueba): ajuste en la Etapa 5 que afecta la
Etapa 6, registrada como inconsistencia aceptada; la consolidación marca «Inconsistente (inconsistencia aceptada)» en
estaciones y en evidencias e instrumentos; la página muestra la inconsistencia aceptada; la Etapa 8 baja el criterio 7 a
3/4 y la incluye en debilidades y recomendaciones (35/36); el Word final trae el anexo con su entrada en el índice y los
números del índice coinciden con las páginas.

## M1-v1.24.6 (2026-11-10)

- Etapa 7: el botón «Consolidar con el asistente» aparece también cuando la consolidación está al día con las etapas
  pero no trae la verificación de consistencia (es anterior al control de cambios) o no marca las inconsistencias
  aceptadas que registraron las etapas (`diseno::needs_reconsolidation()`, pura). Visto al probar la v1.24.5 en el VPS
  del cliente: la consolidación hecha antes de la corrección no se podía rehacer.

## M1-v1.24.5 (2026-11-10)

- **Inconsistencias aceptadas detectadas por el código** (`diseno::accepted_inconsistencies()`, pura): las filas
  «Inconsistencia aceptada» de los registros de ajustes de las etapas se entregan explícitamente al prompt de
  consolidación (van al anexo y su elemento se marca «Inconsistente»), se muestran en la página de la etapa 7 y llegan
  al prompt de la etapa 8. La consolidación compara además, criterio por criterio, el instrumento de la Etapa 5 con el
  de la Etapa 6. Visto al probar en el VPS del cliente: con una escala de apreciación para el criterio 1.9 en la Etapa 5,
  la lista de cotejo en la Etapa 6 y la diferencia registrada como inconsistencia aceptada, el asistente consolidó todo
  «Consistente» y dejó la fila fuera del anexo.

## M1-v1.24.4 (2026-11-10)

- Control de cambios: una corrección se da por resuelta si la etapa afectada se aceptó después del ajuste de origen,
  aunque hoy esté en borrador por otro ajuste. Visto al probar en el VPS del cliente: al ajustar la Etapa 5, mientras
  estaba en borrador volvía a mostrar «Desde la Etapa 2» la corrección que ya se le había aplicado.

## M1-v1.24.3 (2026-11-10)

- Control de cambios: la etapa de origen de cada corrección pendiente se lee de la columna «Etapa de origen», y una fila
  repetida en los registros de varias etapas se avisa una vez. Visto al probar la v1.24.2 en el VPS del cliente: al
  ajustar la Etapa 3 con la corrección que le dejó la Etapa 2, el asistente copió en su registro las filas de la Etapa
  2 y la Etapa 4 mostraba la misma corrección «Desde la Etapa 2» y «Desde la Etapa 3». El resto de la prueba resultó
  como se esperaba: la Etapa 3 recibió el aviso, «Usar como ajuste» copió la corrección y, al aceptarla, el aviso se
  fue de la Etapa 3 y la Etapa 2 quedó con las Etapas 4 a 6 pendientes.

## M1-v1.24.2 (2026-11-10)

- **Control de cambios: aviso también en las etapas afectadas.** La hoja de cada etapa muestra las correcciones que
  un ajuste de otra etapa le dejó pendientes («Desde la Etapa 2: …»), con el botón «Usar como ajuste», que la copia en
  «Pedir ajustes». La corrección se da por resuelta cuando la etapa afectada se vuelve a aceptar después del ajuste de
  origen; entonces desaparece aquí y en la etapa de origen (`diseno::pending_changes()`, `stage_numbers()`, puras).
  Una fila marcada «Inconsistencia aceptada» no se avisa.

## M1-v1.24.1 (2026-11-10)

- Aviso de inconsistencias de la etapa 7: cada fila se muestra con el nombre corto del elemento («Fases, actividades o
  estaciones: …»), sin repetir la descripción que el asistente copia de la lista («…en cada etapa.:»). Visto al probar la
  v1.24.0 en el VPS del cliente con la cuenta de prueba: el ajuste de la Etapa 2 dejó pendientes las Etapas 3 a 6 y la
  consolidación encontró las dos inconsistencias esperadas.

## M1-v1.24.0 (2026-11-10)

**Módulo 2: control de cambios entre etapas** (documento de Interfases «Ajuste Prompt Maestro M2 - Control de Cambios
entre Etapas», 10-11-2026). Interruptor `controlcambios` (encendido). Prompt `M2-F2-etapas-v12`. Sin cambios en la base.

- **Bloque 1, textual, en el prompt de las etapas 1 a 6** (a continuación de las reglas de interacción y gobernanza):
  elementos de dependencia, los seis pasos del procedimiento, la inconsistencia aceptada y la regla de no declarar un
  ajuste «integrado» sin verificarlo. Cómo se cumple en la plataforma, donde cada respuesta trae solo el producto de la
  etapa en curso: si un ajuste afecta etapas ya aceptadas, el producto lleva la sección «Registro de ajustes» (etapa de
  origen, cambio, etapas afectadas, corrección que corresponde, estado y fecha). El asistente recibe también las etapas
  siguientes ya aceptadas, para poder ver qué afecta el ajuste.
- **Bloque 2, textual, en el control de calidad de cada etapa**: los elementos de dependencia coinciden con las etapas
  aprobadas y ningún ajuste quedó sin propagar.
- **Bloque 3, textual, al inicio de la etapa 7**: verificación de consistencia entre las etapas 2 a 6 en una tabla
  (fases, organización del grupo, tiempos, criterios, evidencias e instrumentos; «Consistente» o «Inconsistente»). La
  consolidación cierra con el anexo «Verificación de consistencia entre etapas y registro de ajustes», previo a la
  evaluación técnica, también en el Word final. La etapa 8 señala las inconsistencias aceptadas en debilidades y
  recomendaciones y las considera en el puntaje, sin modificar la rúbrica.
- **Avisos en la página**: en la hoja de cada etapa, las correcciones «Pendiente de actualizar» del registro de ajustes
  (`diseno::pending_adjustments()`); en la etapa 7, las filas «Inconsistente» de la verificación
  (`diseno::inconsistencies()`), con las dos salidas del bloque 3: corregir esas etapas y volver a consolidar, o confirmar
  la consolidación y dejarlas como inconsistencias aceptadas.
- Verificadores: `verificar_diseno.php` (+16 casos, con los textos del cliente), `verificar_experiencia.php` y
  `verificar_libreria_ruta.php` (prompt v12).

## M1-v1.23.0 (2026-11-09)

**Módulo 3, Fase 4: evaluación ex post** (pedido de Interfases del 09-11-2026; insumos: «Prompt Complementario Fase 4 -
Evaluación Ex Post», ficha de evaluación ex post, guía de llenado, ejemplo «Comunicación efectiva» y checklist). Cierra el ciclo
formativo con el mismo patrón de las otras fases. Base: dos tablas nuevas (`local_chatbot_expost`, `local_chatbot_expost_val`;
versión `2026110900`); las etapas 11 a 15 usan `local_chatbot_calidad`.

- **Botón «Ir a evaluación ex-post»** al final de la hoja «Fase 4: Evaluación Ex-post» del curso (`modulo3_setup`, quinto botón de
  `cli/configurar_modulo3.php --curso=ID`), que lleva a `ficha_expost.php`. Mismo comportamiento que los otros cuatro: etiqueta propia
  con `<!-- BOTON M3 EXPOST -->`, enlaza el botón del cliente si ya lo puso con ese texto, idempotente. La Fase 3 consolidada ofrece
  además «Ir a la evaluación ex post».
- **Condición de activación** (textual del prompt): la Fase 4 solo se abre con las Fases 1 a 3 completas y consolidadas y con la
  experiencia de continuidad implementada (la persona lo confirma al empezar). Si una etapa de las fases anteriores cambia, la Fase 4 se
  cierra hasta consolidar de nuevo.
- **Etapa 9, precarga** (`expost::preload()`): identificación, tabla 2.1 con todos los criterios del diseño y su logro inicial (en blanco
  los pendientes), pendientes de 2.2 y las etiquetas de estrategias didácticas, instrumentos evaluativos y buenas prácticas (máximo 10
  palabras y 4 por tabla, que prepara la IA con las reglas del prompt). Pasan directo al formulario, sin revisión previa. Se rehace si
  cambian las fases anteriores.
- **Etapa 10, ficha y validación** (`ficha_expost.php`): ficha de 7 secciones con la bienvenida textual, control de entrada del prompt y
  checklist de 25 ítems (3 CRÍTICO: suma por nivel, no regresión y coherencia global). Lo aritmético lo resuelve el código y no el
  modelo (`system_checks()`: evaluados contra presentes, suma por nivel, principio de no regresión, logro final recalculado, pendientes
  contra la tabla 2.1 y números del seguimiento). La condición la fija la regla del cliente; los resultados desfavorables no rechazan la
  ficha.
- **Etapas 11 a 15** (`expost.php`, `classes/expost.php`): resultados del ciclo, análisis metacognitivo, prácticas exitosas,
  recomendaciones para una nueva ejecución y consolidación en Word. La plataforma calcula logro inicial y final, variación en puntos
  porcentuales, promedios, cobertura evaluativa inicial y final y movimientos de nivel (nivelación y profundización, estimados con los
  totales por nivel), y se los entrega al modelo (`results()`). Misma mecánica de las demás etapas: editar, pedir ajustes, aceptar, sin
  avanzar sin aceptar la anterior, revisión automática y Word por etapa.
- **Librería** (`deploy/libreria_m3/08` a `11`): checklist, ficha, guía y ejemplo de llenado de la Fase 4, enrutados por tarea
  (`m3x9` a `m3x14`). La guía de la Fase 1 pasó de `{ruta: todas}` a sus tareas, para no viajar en los pedidos de la Fase 4.
- La barra «Tu ruta del Módulo 3» tiene una cuarta fase. Interruptor nuevo: `fichaexpost`.

## M1-v1.22.0 (2026-11-06)

**Módulo 3: Asistente de Aseguramiento de la Calidad de los Aprendizajes** (pedido de Interfases del 06-11-2026; insumos: ficha
de registro de la implementación, guía de llenado, ejemplo de llenado «Comunicación efectiva», checklist y Prompt Maestro).
Mismo patrón que el Módulo 2: ficha en línea validada con el checklist, etapas como hojas de trabajo y Word consolidado. Base:
tres tablas nuevas (`local_chatbot_impl`, `local_chatbot_impl_val`, `local_chatbot_calidad`; versión `2026110600`).

- **Botones al final de las cuatro hojas del curso** (`modulo3_setup`, `cli/configurar_modulo3.php --curso=ID`), con los textos
  del cliente: «Ir a la Fase 1: Registro y Validación» (bienvenida), «Completar y validar la ficha de implementación» (Fase 1),
  «Acceder al asistente IA» (Fase 2) e «Ir al ajuste de la experiencia de aprendizaje - Fase 3» (Fase 3). Como el contenido
  del curso del Módulo 3 está en etiquetas dentro de cada sección, el botón va en una etiqueta propia al final de la sección
  (marcada con `<!-- BOTON M3 ... -->`); si el cliente ya puso su botón con ese texto (con «#»), se enlaza ese. Idempotente.
- **Fase 1: ficha de implementación** (`ficha_implementacion.php`, `classes/implementacion.php`). La persona elige el diseño
  que implementó entre sus diseños del Módulo 2 (con sus seis etapas aceptadas y su plan formativo; de ahí se recuperan el
  diseño, el plan y el perfil ocupacional, sin volver a cargarlos) y completa la ficha de 6 secciones, con la tabla 4.1 (una
  fila por criterio, con suma por nivel y logro) y la 4.2 opcional. Control de entrada del Prompt Maestro y validación con
  el checklist de 34 ítems y 8 CRÍTICO. La condición final la fija el código con la regla del cliente; los ítems aritméticos
  (presentes, tiempos contra el diseño, fila por criterio, suma por nivel y logro %) los decide el código y no el modelo
  (`system_checks()`), y el informe trae el tiempo restante (total − utilizado). Varias evaluaciones por persona.
- **Fases 2 y 3: etapas 1 a 8** (`calidad.php`, `classes/calidad.php`). Análisis de la implementación, brechas y pendientes,
  decisión del tipo de ajuste, acciones remediales o plan de rediseño, mejora del diseño y buenas prácticas, experiencia de
  continuidad (nivelación y profundización), síntesis y consolidación en Word. La plataforma calcula y entrega al modelo el
  logro por criterio, el promedio, la cobertura evaluativa, la criticidad de las brechas, los participantes a nivelar y a
  profundizar y la decisión que indican los datos medibles (`analysis()`); el ajuste del modelo no puede ser menos exigente
  que ese mínimo (`decision_warning()`, y la persona solo puede agravarlo: `allowed_adjustments()`); la suma de los tiempos de
  la etapa 4 se revisa contra el tiempo restante (`time_check()`).
- **Librería del Módulo 3** (`deploy/libreria_m3/`, ámbito `m3`): checklist, ficha, guía y ejemplo de llenado del cliente y,
  como referencia, el Marco de Cualificaciones, el Manual EDECOMP y la Guía de Planes Formativos con sus marcas de ruta
  reasignadas a las tareas del Módulo 3 (`kb_router::TAREAS_M3`: `m3f1`, `m3e1` a `m3e7`). Se carga con
  `cli/cargar_libreria.php --dir=... --ambito=m3`.
- Seis interruptores nuevos (`fichaimpl`, `calidadfase2`, `libreriam3`, `bienvenidam3`, `consolidacionm3`, `avisosimpl`).
- `diseno::complete_consolidation()` recibe la última parte a completar (6 por defecto; el Módulo 3 usa 7).
- Verificadores: `verificar_implementacion.php` (129 casos), `verificar_calidad.php` (108), `verificar_modulo3.php` (24) y
  `verificar_libreria_m3.php` (78, incluye la comprobación de que el checklist y la ficha de la librería coinciden con el código).

## M1-v1.21.13 (2026-11-03)

«Perfiles en el Módulo 2» con sector productivo, calidad del diseño por perfil y recorrido por los módulos, para mostrar a
Interfases (pedido del usuario: «saber si un TENS diseña mejor que un constructor»). Sin cambios en la base.

- **Sector productivo como pregunta del informe.** La respuesta abierta «¿En qué sector o especialidad facilitas?» se
  agrupa al modo del Catálogo de ChileValora, base del MCTP de la librería del Módulo 2 (`perfiles_m2::sector_of()`, 12
  sectores por palabras clave al comienzo de palabra: «tens» no se lee en «intensiva»). Se muestra cómo se agrupó cada
  texto escrito (`sector_audit()`).
- **Calidad del diseño por perfil:** puntaje promedio de los 9 criterios de la rúbrica de la Etapa 8 por respuesta, con
  la fila «Todo el curso», y frases como «Quienes respondieron «Salud…» diseñan mejor en «Instrumentos evaluativos» que
  quienes respondieron «Construcción»», con su sugerencia (`rubric_cross()`, `rubric_highlights()`, `pm2_rdo_*`).
- **Recorrido por los módulos:** del perfil del Módulo 1 (diagnóstico, Ruta Formativa Base, proyecto, cierre) al diseño
  aprobado del Módulo 2, para el curso y para la respuesta elegida, con la mayor pérdida en palabras (`path()`,
  `biggest_drop()`). El Módulo 3 queda indicado para cuando exista.
- **Solidez de cada conclusión:** «Diferencia sólida» o «A confirmar con más casos», con prueba de dos proporciones o de
  Welch al 95 % (`solid()`).
- La demostración trae sector, rúbrica y Módulo 1, con tendencias inventadas por sector y rotuladas como tales.
- **Nombre:** el informe pasa a llamarse **«Panorama integral»**, con la etiqueta «Módulos 1 · 2 · 3». El botón flotante
  usa un ícono de torta segmentada.
- Verificador: `verificar_perfiles_m2.php` (sectores, solidez, rúbrica, recorrido).

## M1-v1.21.12 (2026-11-03)

«Perfiles en el Módulo 2» más claro para quien sabe del área pero no de datos (pedido del usuario). Sin cambios en la
base.

- **«Cómo leer este informe»:** tres líneas al comienzo.
- **Conclusiones como frase, con qué hacer.** Por ejemplo: «Quienes respondieron «Menos de 1 hora» se detienen más: 9 de
  cada 10 (91 %), frente a 1 de cada 10…» y una sugerencia fija por comportamiento (`pm2_s_*`, `pm2_do_*`).
- **Comparación con todo el curso:** fila «Todo el curso» arriba de la tabla. Cada celda es mejor (verde ▲), parecida
  (gris) o peor (ámbar ▼) que el promedio, con tolerancia por comportamiento (`perfiles_m2::compare()`). Antes los colores
  solo comparaban dentro de la columna.
- **Seis comportamientos clave a la vista** (entregó, aprobada en el primer intento, llegó al diseño, detenido, terminó y
  puntaje final), con «Ver los 15 comportamientos» para el resto. Los nombres van completos y sin flechas.
- **Resumen en palabras de un perfil:** al hacer clic en una respuesta aparece en qué le va mejor y peor que al curso
  (`perfiles_m2::differences()`).
- «Pocos datos» en vez de «·». El glosario queda plegado al final.
- Verificador: `verificar_perfiles_m2.php` (+ casos de comparación, resumen y frases).

## M1-v1.21.11 (2026-11-03)

Pedido del cliente del 03-11: saber **cómo se comportan los perfiles del Módulo 1 en el uso del Módulo 2**. Sin cambios en
la base.

- **Informe «Perfiles en el Módulo 2»** (`perfiles_m2.php`, cálculo puro en `classes/perfiles_m2.php`). Cruza las 7
  preguntas cerradas del perfilamiento (experiencia, familiaridad, rol, programa, modalidad, tiempo y aspecto a
  fortalecer) con 15 comportamientos en el Módulo 2, calculados con los mismos hechos del tablero
  (`tablero_m2::facts()`):
  - **Inicio:** entregó, días hasta entregar, vio la guía antes.
  - **Ficha y Etapa 0:** completa al primer envío, aprobada al primer ciclo, ciclos, CRÍTICO observado, días para corregir.
  - **Diseño:** llegó al diseño, rondas de ajuste, detenido.
  - **Resultado:** terminó, días del proceso, puntaje de la Etapa 8, percepción.
- **Qué muestra la página:** cifras de cabecera, «Lo que más diferencia a los perfiles» (las diferencias más grandes en
  todas las preguntas, con reglas fijas y umbrales; una por comportamiento) y un mapa de calor pregunta × comportamiento
  (verde el mejor de la columna, ámbar el peor).
- **Privacidad:** solo coordinación (`viewanalytics`) y solo agregados. Un grupo con menos de 3 personas con el dato no se
  muestra. El perfil cuenta solo con el consentimiento vigente.
- **Herramientas:** exportación CSV (Excel), PDF con el mismo generador del tablero y filtro por período.
- **Modo demostración** (`demo=1`): cohorte ficticia de 60 personas, determinista y rotulada, para mostrar el informe
  antes de tener datos.
- **Botón flotante** verde, encima del de indicadores (abajo a la izquierda). Interruptor `perfilesm2`, encendido por
  defecto.
- Verificador nuevo: `cli/verificar_perfiles_m2.php`.

## M1-v1.21.10 (2026-11-03)

Pedido del cliente del 03-11: mientras el Módulo 1 espera su fecha de apertura, quien termina el perfilamiento pasa al
**Módulo 2**. Sin cambios en la base.

- **Interruptor `perfilm2`** (apagado por defecto) y ajuste **«Curso del Módulo 2 desde el perfil»** (`aperturam2`).
  Con la ruta cerrada (`aperturaruta`) y las condiciones aceptadas:
  - La persona queda matriculada como estudiante en ese curso (`closure::enrol_student()`, la misma matrícula manual
    que abre los módulos siguientes al cierre, ahora compartida).
  - La tarjeta «Tu perfil quedó listo» agrega «Mientras tanto, ya puedes comenzar el Módulo 2.» y el botón «Ir al
    Módulo 2», que lleva a la portada del curso. Desde la ventana emergente del perfil, el botón abre el curso en la
    ventana principal y cierra la emergente.
  - Desde la fecha de apertura el botón desaparece. Las matrículas ya hechas se mantienen.
  - La regla vive en `journey::offers_module2()`, que es pura.
- `cli/configurar_modulo1.php --modulo2=ID|no`: ajuste e interruptor, y deja visible el curso del Módulo 2. Un curso
  oculto no deja entrar a una persona matriculada como estudiante.
- Verificador: `verificar_ruta.php` (+6 casos).

## M1-v1.21.9 (2026-11-03)

Pedido del cliente del 03-11: por esta etapa, solo la **Bienvenida y Perfilamiento**; el resto del Módulo 1 se habilita
desde enero. Sin cambios en la base.

- **Interruptor `aperturaruta`** (apagado por defecto) y ajuste **«Fecha de apertura de la ruta del Módulo 1»**
  (`aperturafecha`, AAAA-MM-DD, por defecto 2027-01-01, a las 00:00 de la zona del servidor). Hasta esa fecha, en los
  cursos con actividades del recorrido:
  - Las pestañas posteriores a la Bienvenida (las secciones con `M1-PASO-DIAG/PROY/PDP/CIERRE` o recursos `U1-*`) llevan
    la restricción de Moodle «desde la fecha», en gris. Las condiciones que ya tenían se conservan
    (`site_setup::opening_sections()`, `site_setup::with_opening()`).
  - Diagnóstico, PDP, Proyecto y Cierre muestran «Esta etapa todavía no está disponible… se habilitan el 1 de enero de
    2027» antes de procesar cualquier formulario (`course_bridge::require_open()`).
  - La tarjeta «Tu perfil quedó listo» dice la fecha en vez de «Ir a la siguiente etapa». El próximo paso es `apertura`
    y la ruta queda bloqueada desde la etapa 2 (`journey::lock_until_opening()`).
  - El asistente (widget) no aparece en el curso.
  - Quien puede saltarse las restricciones del curso (`moodle/course:ignoreavailabilityrestrictions`) lo ve abierto,
    como en Moodle. Ese día todo se abre solo.
- Al cambiar el interruptor o la fecha en los ajustes se actualizan las pestañas de todos los cursos del Módulo 1
  (`course_bridge::sync_opening_all()`). `cli/configurar_modulo1.php --apertura=AAAA-MM-DD|no` hace lo mismo para un
  curso y, sin la opción, pone las pestañas de acuerdo con los ajustes (también después de restaurar el curso).
- Verificadores: `verificar_ruta.php` (+18 casos) y `verificar_configuracion.php` (+11).

## M1-v1.21.8 (2026-11-03)

Pedido del cliente del 03-11 sobre el documento final de la Fase 3. Sin cambios en la base.

- **El índice cabe en una página:** si las entradas (etapas y secciones) no caben con el tamaño normal, el índice reduce
  letra y espacio entre líneas en hasta tres niveles (`documento_final::toc_level()`); el de 52 entradas de un diseño real
  se pasaba unas líneas y dejaba una página casi vacía. Un índice corto no cambia.
- **Numeración sin repetidos:** una sección sin número («Verificación de calidad de la etapa») sigue a la última sección
  de la etapa aunque esta venga ya numerada («3.4» → «3.5»); antes salía «3.1» por segunda vez, en el texto y en el índice.
- **Sin páginas verticales casi vacías antes de una tabla ancha:** el título de la tabla, el título de la etapa y el texto
  corto que la presenta (hasta cuatro párrafos o 1100 caracteres) pasan a la página horizontal junto con ella
  (`documento_final::sacar_cola()`); con un texto más largo, solo se lleva el título como antes.
- **Índice con todos los números en «1»:** las entradas eran campos PAGEREF sueltos y Word, al actualizarlos justo al
  abrir, los calcula antes de paginar el documento (probado con Word 16: todos «1», y «3,3,3…» en una segunda pasada). Ahora
  las entradas van dentro de un campo `TOC` de Word (con sus estilos TOC 1 y TOC 2): Word pagina antes de calcular y los
  57 números del diseño de prueba coinciden con la paginación real. Si el archivo se abre en Vista protegida, o se responde
  «No» al aviso de actualizar campos, el índice sale sin números hasta habilitar la edición y actualizarlo (clic derecho →
  Actualizar campo).

## M1-v1.21.7 (2026-11-03)

Pedido del cliente del 03-11. Sin cambios en la base.

- **Tablero del Módulo 2 descargable en PDF, sin diálogo:** el botón «Descargar PDF» (interruptor `pdfm2`) baja el
  archivo solo, con la vista y el período que se ven en pantalla (persona, programa o calidad del agente) y el nombre
  `Tablero_Modulo2_<vista>_<fecha>.pdf`. Lo arma el navegador (`js/pdf_tablero.js`, con html2canvas 1.4.1 y jsPDF 2.5.1
  guardadas en `js/vendor/` y declaradas en `thirdpartylibs.xml`: sin depender de internet): A4 vertical, sin botones,
  pestañas ni formulario de la encuesta, y las páginas se cortan entre tarjetas, no por la mitad de una. Moodle trae
  RequireJS, así que el cargador suspende `define` mientras carga las librerías, o se registrarían como módulo AMD y no
  quedarían en `window`. Si algo falla, abre la impresión del navegador con el estilo `@media print` de `styles.css`.
  El informe PDF del Módulo 1 (`indicadores_informe.php`) no cambia.

## M1-v1.21.6 (2026-11-02)

Pedidos del cliente del 02-11. Sin cambios en la base.

- **Sin el recuadro del tablero en la pestaña Fase 3:** `cli/configurar_modulo2.php` ya no pone la explicación del tablero
  con su botón «Ver mi tablero del Módulo 2» y la quita si está (`modulo2_setup::remove_dashboard_block()`). Al tablero se
  llega por el botón flotante de indicadores y por «Mi tablero» en la barra de fases. Hay que correr el guion en cada
  curso del Módulo 2.
- **Sin el botón «?» de ayuda del pie de página** de Moodle (documentación, recorrido de la página, soporte): se oculta
  en todas las páginas con un estilo que agrega el plugin (`ux::footer_help_css()`); el pie y sus scripts siguen.
  Interruptor `sinayuda`.

## M1-v1.21.5 (2026-11-02)

**Fórmulas en texto, no en LaTeX** (revisión del cliente del 02-11: la Etapa 6 mostraba
`$$\text{Porcentaje Final de Logro} = (\% \text{Inst. 1} \times 0.20) + …$$` sin dibujar). `diseno::plain_math()` pasa a
texto legible lo que va entre `$$…$$`, `\[…\]`, `\(…\)` o `$…$` con comandos (`\text`, `\times` → ×, `\div` → ÷,
`\frac{a}{b}` → (a ÷ b), `\%` → %, `\leq` → ≤…) y los comandos sueltos; los precios con `$` no cambian. Se aplica a los
productos nuevos (`clean_markdown()`) y a los ya guardados al mostrarlos en el editor, en la consolidación, en el Word de
cada etapa y en el documento final. Los prompts de las etapas y de la consolidación piden las fórmulas en texto con × ÷ =
y % (`diseno::REGLA_FORMULAS`). Prompt `M2-F2-etapas-v10`. Sin cambios en la base.

**Formularios sin bloque preformateado; la página y el Word iguales** (misma revisión: la hoja de registro de la Etapa 6
llegaba como bloque de código con líneas de puntos y casillas alineadas, y el Word la mostraba con otro formato).
`diseno::structure_pre()` cambia cada `<pre>` por HTML común con `documento_final::pre_html()`: título entre corchetes en
negrita, ítems de cotejo («Aseo bucal ...... [ ] Realizado [ ] No requerido») en una tabla con una columna por opción y ☐,
campos con el rótulo en negrita, casillas ☐, líneas para escribir, tablas y árboles dibujados. Se aplica a los productos
nuevos (`product_html()`) y a los guardados al mostrarlos, editarlos y descargarlos (`diseno::normalize_product()`), así el
editor, el Word de cada etapa y el documento final muestran lo mismo. El prompt pide instrumentos y formularios como tablas
Markdown, sin bloques de código, líneas de puntos ni separadores.

**Tablas dibujadas en ASCII** (misma revisión: la síntesis diagnóstica de la Etapa 1 se veía como viñetas «| Plan
Formativo / Código», «| Servicios … |»). Un bloque de código con una tabla dibujada (con cajas ┌─┬─┐ o con `+---+` y `|`)
se convierte en tabla al generar el producto, con una fila por rótulo y las líneas de continuación unidas; un árbol, en
lista con niveles; una tabla Markdown dentro de un bloque de código queda como tabla. Lo que ya quedó guardado como
viñetas «| …» vuelve a ser tabla de rótulo y valor al mostrarlo y descargarlo (`diseno::repair_art_lists()`).

**El Word de cada etapa con el diseño del documento final** (pedido del cliente del 02-11: «que todo lo que entrega el
asistente se descargue en Word legible y ordenado»). Interruptor nuevo `docetapa` (encendido; apagado, el Word sencillo
de antes). La descarga de las etapas 1 a 6 usa `documento_final::build()` sin portada ni índice (`portada => false`):
encabezado con el logo y la etapa, pie «Página X de Y», títulos numerados («2.1», «2.7.1»; el título de la etapa viene
como h2 y los niveles se corren), tablas con encabezado azul que no dejan páginas a medias, listas de cotejo con casillas,
fichas de instrumentos y tablas anchas en páginas horizontales. Probado abriendo en Word las seis etapas del diseño real
del usuario de prueba y los casos de las capturas del cliente.

**Filtro por período en la vista «Programa» del tablero del Módulo 2** (pedido del cliente del 02-11): Todo, Última
semana, Último mes, Último semestre y Último año. Quedan las fichas con actividad en el período (envío al control de
entrada, validación o trabajo en una etapa); los inscritos se cuentan igual, y una nota dice cuántas fichas entraron.
Se combina con el filtro de cohorte (`tablero_m2::period_start()`, `in_period()`).

**Botón flotante de indicadores en el curso del Módulo 2**, como en el Módulo 1 (pedido del cliente del 02-11). En un curso
con fichas del Módulo 2 el botón lleva al tablero de ese curso: la coordinación (`viewanalytics`) a «Programa» y quien
tiene una ficha a «Mi avance» (`tablero_m2::fab_view()`); se muestra aunque el asistente esté oculto en ese curso. Fuera
del Módulo 2 sigue llevando a los indicadores. Interruptor `fabm2`.

**Que cada etapa entregue todo lo que corresponde** (pedido del cliente del 02-11). Prompt `M2-F2-etapas-v11`.
- **Estructura obligatoria en el prompt:** cada elemento de «Esta etapa incluye» aparece con su nombre (sección, columna de
  tabla o rótulo en negrita) y toda etapa termina, como en el ejemplo del cliente, con «Registro de vacíos de información y
  propuestas de solución», «Verificación de calidad de la etapa» y «Referencias consultadas». La consolidación conserva
  esas secciones en cada parte.
- **Revisión automática** (interruptor `revisioncontenido`): bajo el producto de cada etapa se lista lo que la etapa pide y
  no aparece (`diseno::missing_items()`: busca en títulos, encabezados de tabla y rótulos en negrita; en las etapas 3 y 5
  revisa columnas y datos por fase), con el botón «Pedir lo que falta al asistente», que pide un ajuste con esa lista. Las
  secciones de cierre nuevas solo se exigen a los productos hechos con este prompt; la verificación, siempre. En la Fase 3
  se avisa si a la consolidación le falta una etapa o una verificación, y se puede volver a consolidar.
- **La consolidación del asistente se completa por código** (`diseno::complete_consolidation()`): el diseño real del
  usuario de prueba había perdido la «Verificación de calidad» de las seis etapas. Si una parte no trae el registro de
  vacíos o la verificación que sí tiene el producto aceptado de su etapa, se copian textuales al final de la parte (al
  mostrarla, confirmarla y en el documento final).
- **Word:** las secciones sin número dentro de una etapa siguen la numeración («2.10 Verificación de calidad de la
  etapa», como en el ejemplo) y «Referencias consultadas» queda dentro de la etapa en su Word, sin página nueva.

**Revisado con el diseño real de Roberto** (sus dos diseños del curso 4, leídos del servidor con su autorización; 14
etapas). Ninguna etapa omitía secciones. Ajustes que salieron de esa revisión:
- Tablas ASCII guardadas como viñetas: la primera fila de rótulos cortos pasa a encabezado («Criterio | Estado») y una línea
  que empieza con «(» continúa el valor anterior si este no terminó en punto.
- Íconos perdidos al guardar: la base no guarda emojis y quedaban «[?]» o «[??]». En un ítem de cotejo se quitan; como
  opción («Estado anímico: [?] Tranquilo/a») pasan a ☐. El prompt pide no usar emojis.
- En lo ya guardado se quitan las marcas de cita «[1]» (cientos en el diseño anterior) y las casillas «[ ]» se ven ☐
  también en la página.
- Un párrafo de la Etapa 5 estaba en inglés: los prompts piden todo en español y la revisión automática avisa los párrafos
  en inglés (`diseno::english_paragraphs()`), para pedir la corrección con el botón.
- Word: un texto corto entre dos tablas anchas (el título de la fase siguiente, su alcance, un subtotal) se queda en la
  página horizontal, en vez de dejar una página vertical casi vacía por fase.
- La consolidación por código trae la verificación de una etapa al mismo nivel que su título: completarla ya no la
  duplica (la parte llega hasta la parte siguiente y lo que falte va antes de sus referencias).

## M1-v1.21.4 (2026-11-02)

**Documento final validado con el diseño del ejemplo del cliente** («Diseño Final Validado - Ejemplo - Interfases», pedido
del 02-11). Interruptor `docfinal` (encendido; apagado, sale el Word sencillo de antes). Sin cambios en la base.

- **`classes/documento_final.php`** arma el Word de la Fase 3: portada con el logo de Interfases (`pix/logo_interfases.png`),
  la experiencia, plan formativo, módulo, aprendizaje esperado, duración y resultado de la validación técnica
  (`diseno::final_cover()`); tabla de contenidos con enlaces y números de página (Word los calcula al abrir); encabezado
  con el logo y pie «Página X de Y»; cada etapa en página nueva con su rótulo («ETAPA 1  Análisis diagnóstico»); títulos
  numerados en azul («1.1», «2.3.1»); viñetas azules; bandas «SESIÓN N»; fórmulas en recuadro; tablas con encabezado azul
  oscuro repetido en cada página, primera columna sombreada y filas alternadas; la tabla «Vacío / Solución» con su flecha;
  y en páginas horizontales las tablas de siete columnas o más, o de seis con mucho texto.
- **La estructura real del consolidado:** el título general («DOCUMENTO CONSOLIDADO…») no se repite; «PARTE N» sale como
  «ETAPA N»; los títulos escritos en mayúsculas pasan a minúscula normal (respetando siglas y números romanos) y pierden
  los dos puntos finales; las secciones «1.» de cada parte se numeran «N.1» como en el ejemplo.
- **Lo que el Word no armaba bien:** una tabla dibujada con caracteres (┌─┬─┐) vuelve a ser tabla; un árbol (├── └──), lista
  con sus niveles; el encabezado de un instrumento o una pauta en texto preformateado (===== , «Rótulo: ____», «[  ]»)
  sale como ficha con rótulos en negrita, casillas ☐ y líneas para escribir; una lista escrita dentro de un párrafo («1. …»,
  «* …» pegados) se arma como lista; una fila «DIMENSIÓN 1: …» con el resto vacío va como banda a todo el ancho.
- **Paginación:** una tabla baja no se parte; en una tabla de filas altas las filas sí pueden partirse (antes saltaban
  enteras y dejaban media página en blanco); el título de una tabla o de un diagrama no queda solo al pie de la página;
  dos tablas anchas seguidas comparten las páginas horizontales.
- Probado con el diseño real del usuario de prueba: 50 páginas, abre en Word, índice con los números correctos.
  Verificador nuevo `cli/verificar_documento_final.php` (90 casos).

## M1-v1.21.3 (2026-11-02)

**Referencias al final del producto, sin números entre corchetes en el texto** (pedido del cliente del 02-11): el prompt de las etapas 1 a 6 pide una sección «Referencias consultadas» con los documentos usados (librería, Plan Formativo, Perfil Ocupacional) al final, después de la verificación de calidad; la Etapa 7 reúne las referencias en una sola; y `diseno::strip_citations()` quita por código las marcas [1], [2, 3], [1][2] y [4-6] que el modelo deje dentro del texto (etapas 1 a 7 y justificaciones de la Etapa 8), sin tocar enlaces ni corchetes con letras. Las fuentes web siguen agregándose al final. Los productos ya generados no se modifican.

**Diagramas de cajas y flechas editables** (pedido del cliente del 02-11): el modelo dibujaba diagramas con caracteres (│ ─ ┌ ▼) que se desarmaban en el Word. Ahora los entrega en un bloque «diagrama» (una línea por caja, «Título / detalle», `modo: ciclo` opcional) y `classes/diagrama.php` lo convierte en una tabla de cajas con color y flechas entre celdas: se edita en el editor y sale como tabla en el Word (fondo, borde y texto centrado por celda en `diseno::w_celda()`, flechas grandes, sin bordes de tabla). Un dibujo de caracteres que se cuele se vuelve lista, tanto al generar como al descargar el Word de un producto ya guardado. Los prompts de las etapas 1 a 6 y de la Etapa 7 piden este formato.

Etapa 3: la lista «Esta etapa incluye» muestra «Alcance de cada fase» sin el paréntesis. La indicación del Prompt Maestro («descripción de lo que se espera lograr en la fase, sin formularlo como objetivo específico») sigue yendo a la IA, en una línea aparte (`indicaciones` en `diseno::etapas()`). Prompt `M2-F2-etapas-v9`. Sin cambios en la base.

## M1-v1.21.2 (2026-11-02)

Título «Documentos complementarios» de la ficha sin «(opcionales)»: el Plan Formativo es obligatorio y solo el Perfil Ocupacional es opcional (ya lo dicen los rótulos de cada archivo). Sin cambios en la base.

## M1-v1.21.1 (2026-11-01)

**Botón al tablero del Módulo 2 en la pestaña Fase 3 del curso.** Sin cambios en la base.

- `cli/configurar_modulo2.php` agrega, debajo de «Ir a la consolidación y evaluación del diseño · Fase 3», un recuadro con
  la explicación del tablero y el botón «Ver mi tablero del Módulo 2» (`modulo2_setup::add_dashboard_block()`,
  idempotente: si ya está, se reemplaza). Con el interruptor `tablerom2` apagado, el guion lo quita.
## M1-v1.21.0 (2026-10-30)

**Tablero del Módulo 2 según la «Propuesta de dashboard - Indicadores, vistas y uso» de Interfases (v3).** Versión
`2026103009`: tres tablas nuevas y un campo. Interruptores `tablerom2` y `avisosm2`.

- **Página `tablero_m2.php?courseid=ID`** con tres vistas: **Mi avance** (cada persona facilitadora, solo sus fichas:
  avisos, decisión de cada ciclo de la Etapa 0, ítems por mejorar, criterios que quedarán limitados a 3, adjuntos, guía y
  ejemplo consultados, campos que faltaron, etapas con rondas de ajuste y días, puntaje total, techo, brecha y puntaje
  por criterio, encuesta de cierre); **Programa** (`local/chatbot:viewanalytics`, indicadores A a F y H agregados, sin
  nombres, con filtro por grupo como cohorte y decisión final por OTEC); **Calidad del agente**
  (`local/chatbot:managekb`, indicador G: concordancia con la revisión experta en la Etapa 0 y en la Etapa 8,
  incidencias por tipo, y la muestra para revisar con el formulario de revisión, sin datos personales).
- **Cálculo puro** en `classes/tablero_m2.php` (`facts()`, `program()`, `agent()`, `notices()`, `due()`); verificador
  nuevo `cli/verificar_tablero.php` (96 casos).
- **Seis avisos automáticos** con el texto de la propuesta (corrección pendiente, ítem CRÍTICO observado, observaciones
  no resueltas, techo bajo, criterio 2 en nivel 1, proceso detenido): se ven en «Mi avance» y se envían por las
  notificaciones de Moodle (proveedor `avisom2`, tarea `send_m2_notices` cada hora), una vez cada uno; los de plazo se
  repiten cada plazo. Los plazos «X» son ajustes (`m2plazocorreccion`, `m2plazodetenido`, 7 días por defecto) hasta que
  el cliente los defina.
- **Datos nuevos:** `local_chatbot_m2_envio` (cada envío al control de entrada, pase o no: campos que faltaron y
  adjuntos), `local_chatbot_m2_revision` (revisión experta), `local_chatbot_m2_encuesta` (encuesta de cierre, 4 preguntas
  de 1 a 5) y `local_chatbot_diseno.rondas` (rondas de ajuste por etapa). Lo anterior a esta versión no tiene envíos ni
  rondas registrados.
- **Enlaces:** «Mi tablero» en la barra de fases del Módulo 2; «Tablero del programa» y «Calidad del agente» en la
  pestaña Módulo 2 de los indicadores.
- **A confirmar con el cliente:** plazos «X», preguntas de la encuesta de cierre y tipos de incidencia de la revisión
  experta (la propuesta no los fija).
## M1-v1.20.16 (2026-10-30)

**Rúbrica de validación técnica del diseño actualizada por el cliente (Fase 3, Etapa 8).** Prompt `M2-F2-etapas-v8`. Sin
cambios en la base.

- **Rúbrica textual nueva** en `diseno::rubrica()`: descriptores más precisos en los cuatro niveles de los 9 criterios; el
  nivel 3 de los criterios 1 a 8 incluye el caso «O bien: cumple el nivel 4, pero el criterio está limitado…» con las
  secciones del checklist que lo originan (coinciden con `rubric_links()`). Bandas y límite sin cambios.
- **Pautas de aplicación** textuales en el prompt de la Etapa 8: nivel asignado solo si su descriptor se cumple
  íntegramente; qué es un ajuste «menor» y uno «importante»; un criterio limitado se informa como «3 (limitado)».
- **Informe y documento final:** un criterio limitado con 3 se muestra «3 (limitado)» (uno con menos, «2 / 4 (máx. 3)»),
  y el caso «O bien» del nivel 3 solo aparece en los criterios limitados.
- **Librería del Módulo 2:** documento nuevo `deploy/libreria_m2/08_rubrica_validacion_diseno.md` («Rúbrica Validación
  Técnica Diseño - Interfases»), transcrito del PDF del cliente, con ruta `{ruta: e8}`.

## M1-v1.20.15 (2026-10-30)

**Enrutador por tarea de la librería del Módulo 2 y tres documentos técnicos nuevos en `deploy/libreria_m2/`.** Prompts
`M2-F1-checklist-v6` y `M2-F2-etapas-v7`. Sin cambios en la base.

- **Enrutador puro por tarea y nivel** (`classes/kb_router.php`, interruptor `libreriaruta`): cada sección (`#`, `##`,
  `###`) de la librería `m2` puede marcar `{ruta: fase1 e1 …}` y `{nivel: 1..5}` con herencia desde títulos superiores
  (los documentos sin marcas van en todas las tareas; la etapa 7 sigue sin usar librería). Las marcas se limpian antes
  de enviar el texto al modelo en todos los caminos y al leer el nombre `H1` en `kb_store::library_file()`.
- **Caché implícita y posición en el pedido** (`exante::role_library()`, `exante::request_parts()`,
  `kb_store::documents()`): con `libreriaruta` encendido, la librería filtrada viaja primero en el pedido (antes del
  prompt y de los adjuntos) y las secciones con `{nivel}` van al final para preservar el prefijo común entre fichas;
  presupuesto `PRESUPUESTO = 220000` caracteres (0 secciones omitidas en las tareas reales).
- **Librería ampliada a siete documentos** (`deploy/libreria_m2/01…07`): se agregan las transcripciones textuales del
  Marco de Cualificaciones Técnico-Profesional MINEDUC 2017 (`05`), Manual EDECOMP 2021 (`06`) y Guía de Elaboración de
  Planes Formativos SENCE / ChileValora (`07`), con rutas por sección; verificador nuevo `cli/verificar_libreria_ruta.php`.

## M1-v1.20.14 (2026-10-30)

**Etapa 8 del Prompt Maestro reemplazada por el cliente: límite por observaciones no resueltas.** Prompt
`M2-F2-etapas-v6`. Sin cambios en la base.

- **Vínculo sección del checklist → criterios de la rúbrica, fijo en el código** (`diseno::rubric_links()`): sección 1 →
  1; sección 2 → 2 y 6, y el ítem de tiempo (c2_4) → 4 y 8; sección 3 → 3; sección 4 → 1 y 4; sección 5 → 3 y 8;
  sección 6 → 5 y 8; sección 7 por ítem (modalidad o estrategia → 3, evidencia → 6, instrumento → 7); sección 8 → 8;
  sección 9 → 1. El criterio 9 no se limita.
- **El límite lo calcula el código** (`rubric_limits()`) desde los ítems ⚠ o ❌ de la validación vigente (la que
  habilitó la Fase 2), y no lo que diga el modelo: cada criterio se limita una vez, con tope 3 (un puntaje menor se
  respeta). El prompt recibe la lista ya calculada con su origen y el máximo alcanzable (36 − criterios limitados).
- **Informe:** cada criterio limitado muestra «(máx. 3)» y la sección y el ítem que lo originan (`limit_origins()`);
  fila «Puntaje máximo alcanzable» y aviso bajo el total. Las denominaciones de la interpretación ya eran las exactas.

## M1-v1.20.13 (2026-10-30)

**Checklist, ficha, guía, ejemplo y Prompt Maestro del Módulo 2 ajustados por el cliente (30-10, 15:00), «para
consistencia de reglas de decisiones».** Prompts `M2-F1-checklist-v5` y `M2-F2-etapas-v5`. Sin cambios en la base.

- **Checklist de 33 ítems con 5 CRÍTICO** (`exante::checklist()`, `CRITICOS`): ítem nuevo en la sección 1, «La
  competencia del módulo y el nivel de cualificación corresponden a lo declarado en el plan formativo» (id `c1_3`, va
  segundo para que los informes anteriores conserven `c1_2`); c2_1 y c2_2 agregan «y corresponde(n) al declarado en el
  plan formativo»; c3_1 agrega «(si no existe perfil, se justifica en las observaciones)»; la sección 9 es «Validación
  global» y c9_2 detalla la coherencia secciones 1-3 frente a 5-7. Críticos: c1_3, c2_1, c2_2, c2_3, c9_2 (c2_5 ya no).
- **Regla de decisión del cliente** (`decide()` con la regla `criticos`, interruptor `reglacriticos`): ❌ en un ítem
  CRÍTICO → No aprobado; ⚠ en un CRÍTICO → No aprobado hasta corregir, salvo diferencias de forma (el modelo marca
  `"forma": true`, p. ej. errores de tipeo en la transcripción) → Aprobado con observaciones; ⚠ o ❌ en ítems no
  críticos → Aprobado con observaciones; todo ✔ → Aprobado. Deciden los ítems, no la condición que propone el modelo.
  Ya no se piden ni comprueban «motivos graves»; con el interruptor apagado vuelve la regla de v1.20.12 (`motivos`).
- **Informe de la Etapa 0 con la salida del Prompt Maestro:** marca CRÍTICO en cada ítem, «Regla aplicada»
  (`decision_rule()`), «Para avanzar debes corregir» con los críticos que detienen la ficha (`critical_failures()`) y
  «d) Registro de observaciones no resueltas» (`unresolved_items()`). Un informe anterior muestra el ítem nuevo como «Sin
  evaluar». La autorrevisión del checklist aplica la misma regla.
- **Control de entrada:** basta un criterio de evaluación (si el plan declara menos de 3, se usan todos y se informa como
  vacío de información; aviso sin bloquear con 1 o 2). El mensaje de faltantes remite a la Guía de llenado; el de la
  regla crítica es el textual nuevo («…La validación de la ficha se realizará en la Etapa 0 mediante el checklist de
  validación…»).
- **Prompt:** función del asistente y bienvenida textuales nuevas («para trabajo de campo; puedes apoyarte en la guía de
  llenado… debes cargarla junto con el plan formativo…»); «formación de personas adultas»; sin perfil ocupacional, la
  sección 3 vale si está justificada en sus observaciones; observación con el campo de la ficha o del plan que la
  origina; se quita el ejemplo «usar 4 de los 9 criterios» (los criterios del plan van completos).
- **Ficha:** nota de la sección 3 y ayuda de sus observaciones con el texto nuevo; «N.º de participantes»; el texto sobre
  el criterio 1 ya no dice «Se necesitan al menos 3».
- **Etapas:** etapa 1 con el resultado de la Etapa 0 y las observaciones no resueltas (como restricciones o prioridades)
  y la síntesis de 2.4 y de las observaciones finales; etapa 3 con tiempos en minutos por actividad y por fase, sin
  superar 2.3; etapa 4 «Alcance»; control de calidad con los tiempos 2.2 y 2.3; «al menos 3 de los criterios declarados»
  (con menos, todos y vacío de información).
- **Etapa 8:** máximo 3 en los criterios vinculados a observaciones no resueltas de la Etapa 0; el modelo los lista en
  `limitados`, el código aplica el tope y el informe los nombra.
- **Librería del Asistente de Diseño Instruccional:** los cuatro documentos del cliente (checklist, ficha, guía de
  llenado, ejemplo de llenado) transcritos en `deploy/libreria_m2/` y cargados con `cli/cargar_libreria.php` (sin la
  extracción con IA del panel; idempotente, con `--simular`). El prompt aclara que el ejemplo es ilustrativo.

## M1-v1.20.12 (2026-10-30)

**Prompt Maestro del Módulo 2, versión del cliente del 30-10** (amarillo: cambios; rojo: se elimina). Prompts
`M2-F1-checklist-v4` y `M2-F2-etapas-v4`.

- **Plan Formativo obligatorio y Perfil Ocupacional opcional** (`exante::documents_rule()`): la ficha y el Plan
  Formativo son la fuente principal; sin Perfil se continúa normalmente y se señala cuándo una decisión se beneficiaría
  de él. El asistente apoya a «personas facilitadoras».
- **Regla crítica de operación:** «Este asistente NO trabaja sin ficha y Plan Formativo». La Fase 2 exige el Plan
  Formativo adjunto (`exante::fase1_ok()`), y el mensaje textual («Para utilizar este asistente de diseño, primero debes
  completar y validar la ficha de diagnóstico y haber proporcionado el Plan Formativo…») sale al validar con faltantes y
  al entrar a la Fase 2 sin la Fase 1 cumplida.
- **Bienvenida textual nueva** («Después de completar la ficha, debes cargar también el Plan de Formación…»).
- **Regla de decisión nueva:** «No aprobado» solo si el aprendizaje esperado, los criterios de evaluación o la
  competencia del módulo y el nivel de cualificación de la ficha no corresponden al Plan Formativo, o si hay
  inconsistencias profundas entre las secciones 1-3 y 5-7 (`serious_reasons()`: aprendizaje, criterios, competencia,
  coherencia; los tres primeros exigen el plan adjunto). Los informes anteriores conservan sus motivos.
- **Gobernanza:** se elimina la regla de juicios de valor («adecuadamente»); se agrega «nunca utilizar conceptos
  relativos a pedagógico o pedagogía», en la validación, las etapas y la evaluación.
- **Etapas:** etapa 1 con «Nota de uso de documentos complementarios (Plan Formativo y Perfil Ocupacional)»; etapa 3 con
  «Alcance de cada fase» en lugar de «Objetivos específicos»; etapa 4 con «Alcance» y «Uso didáctico».
- **Sección 1 con los rótulos del Word del cliente:** «Plan formativo», «Módulo» y «Competencia del módulo» (en lugar de
  «Nombre del Plan Formativo», «Nombre del Módulo» y «Competencia del Módulo»). Los datos guardados no cambian.
- **Etapa 7 con el asistente:** «Consolidar con el asistente» reúne las seis etapas «en extenso» en un documento único,
  sin repetir los campos comunes, en el orden Análisis, Diseño, Secuencia, Materiales, Evaluación, Instrumentos
  (`diseno::build_consolidation_prompt()`, `consolidate_ai()`). Queda como borrador para revisarla y confirmarla; si la
  respuesta llega cortada o con menos de la mitad del texto de las etapas (`consolidation_complete()`), no se usa y queda
  el documento con las etapas tal cual, que también se puede confirmar. Hasta 15 minutos (`CONSOLIDACION_MAX`).
  Probado con la IA real sobre un diseño real: 138 s, 86 % del texto, «Aprendizaje esperado» de 7 a 2 apariciones, 14
  tablas. Interruptor `consolidacionia`.
- **Etapa 8:** consistente con el diagnóstico validado: recibe los ítems de la ficha con observaciones de la validación
  (`diseno::pending_observations()`) y la regla de que en los criterios de la rúbrica vinculados a ellos el puntaje
  máximo debiera ser 3.

## M1-v1.20.11 (2026-10-30)

**Formulario de diagnóstico según el Word del cliente (cambios en amarillo) y regla de validación**

- **Regla de validación** (`exante::missing_inputs()`): para validar hay que completar todas las secciones, salvo los
  campos marcados como opcionales (las observaciones breves de las secciones 3 a 7), con al menos 3 criterios, «Otro»
  especificado si se marcó, y el **Plan Formativo adjunto (obligatorio)**. El Perfil Ocupacional es opcional. El mensaje
  dice qué falta, en el orden de la ficha.
- **2.4** pasa a ser obligatoria («… para el aprendizaje esperado (obligatorio)»).
- **Sección 3:** la nota del cliente al comienzo («si no existe Perfil Ocupacional, en el Catálogo Nacional ChileValora…»)
  y la instrucción de sus observaciones breves («señale esto en las observaciones y justifique las respuestas…»).
- **Observaciones finales (obligatorio)**, con el texto del cliente («Use este espacio para fundamentar brevemente las
  decisiones…»).
- «Nombre del Módulo» y «Competencia del Módulo» vuelven a ser obligatorias (en v1.20.9 se trataban como opcionales).
- Textos de la ficha: Plan Formativo «(obligatorio)» y Perfil Ocupacional «(opcional)» en los adjuntos y en la
  introducción. Se quita la nota de requisitos que iba bajo el título de la sección 2 (pedido del cliente); quedan las
  ayudas del aprendizaje esperado y de los criterios. Las validaciones ya hechas no cambian: las etiquetas y lo obligatorio no alteran la huella.

## M1-v1.20.10 (2026-10-30)

**Rol «Asistente de Diseño Instruccional» en el Módulo 2, con librería propia y búsqueda web** (pedido del cliente):

- El asistente del Módulo 2 se presenta como «Asistente de Diseño Instruccional» (`exante::ROL`), distinto del Tutor,
  el Coach y el Evaluador del Módulo 1: en la validación de la ficha, las etapas del diseño, la evaluación y la
  bienvenida de la ficha.
- **Librería de conocimientos del rol:** la base de conocimiento tiene ahora un ámbito por documento (campo `ambito`:
  `m1` Tutor, `m2` Asistente de Diseño Instruccional; los documentos existentes quedan en `m1`). En «Gestionar base de
  conocimiento» se elige el ámbito al subir y cada documento muestra el suyo. La librería `m2` va en cada pedido del
  Módulo 2 y no le llega al Tutor; la del Tutor tampoco le llega al Asistente de Diseño Instruccional.
- **Regla de fuentes** (`exante::knowledge_rules()`): para todo lo relacionado con el enfoque de competencias, usar
  preferentemente la librería del rol; para la especialidad técnica de la persona (oficio, procedimientos, equipos,
  normativa del sector), buscar en la web, sin inventar datos técnicos.
- **Búsqueda web** con Gemini (`google_search`) en la validación, las etapas y la evaluación. Las fuentes consultadas
  quedan en el informe de validación y al final de cada etapa. Si la respuesta con búsqueda no se puede leer, el segundo
  intento va sin búsqueda. `gemini_client::extract_text()` junta todas las partes de texto de la respuesta.
- Interruptores `libreriam2` y `busquedaweb`.

## M1-v1.20.9 (2026-10-30)

Revisión del Módulo 2 del 30-10 (puntos 1 a 3):

- **Módulo y Competencia vacíos ya no impiden «Aprobado».** La IA los marcaba como faltantes en el ítem c1_1 aunque no
  son obligatorios. Ahora llegan al modelo como «(opcional, sin información)», entran en la lista de campos opcionales
  (`exante::optional_fields()`) y el prompt dice que c1_1 no deja de cumplirse por ellos.
- **El motivo grave «plan» exige el Plan Formativo adjunto** (`valid_reason(..., $conplan)`): sin plan no hay contra qué
  comparar, y una ficha sin adjuntos no se detiene por ese motivo.
- **Bienvenida del Prompt Maestro, textual,** al comienzo de la ficha de diagnóstico (`exante::welcome()`), como pide el
  Prompt Maestro («Al iniciar, debes mostrar exactamente el siguiente mensaje»). Interruptor `bienvenidam2`.

## M1-v1.20.8 (2026-10-29)

Cierre de los puntos 12 y 14 de la propuesta «la IA como apoyo» (decididos por el equipo):

- **Punto 14 — documento final descargable siempre.** En la Fase 3 el documento final se descarga con cualquier
  puntaje; lleva impresos el total y su interpretación (subtítulo y anexo de evaluación). Bajo 25 puntos la pantalla
  sigue diciendo que el diseño aún no queda aprobado y cómo mejorarlo, y ofrece igual la descarga. Los 25 puntos quedan
  como información (`diseno::can_download()`). Interruptor `descargafinal` (apagado: solo con 25 o más, como antes).
- **Punto 12 — aviso y validación en el mismo clic.** «Guardar y validar» ya no se detiene con los avisos: valida y
  muestra los avisos (3.3 con 8.2, tiempos, «Otro» sin especificar) mientras se valida. Se quita «Validar de todos modos».

## M1-v1.20.7 (2026-10-29)

**Criterios de evaluación sin máximo** (ajuste del cliente sobre la ficha ex-ante)

- El texto explicativo va arriba de «Criterio de evaluación 1», con la redacción del cliente: «Registre los criterios
  de evaluación tal como están definidos en el plan formativo. Se necesitan al menos 3 y no existe un número máximo…
  Agregue todos los que sean necesarios para completar los que se establecen en el Plan Formativo».
- La ficha muestra 3 criterios de partida y el botón «Agregar criterio de evaluación» agrega uno más cada vez, con el
  mismo formato (tope técnico `exante::CRITERIOS_MAX` = 30). Una ficha con más criterios guardados los muestra todos.
- Se quita el «máximo 5» de la validación (Fase 1) y de las etapas (Fase 2): se trabaja con todos los criterios del plan.
- Huellas intactas: las casillas 1 a 5 se guardan siempre, como antes, y del 6 en adelante solo si traen texto; las
  fichas ya validadas siguen vigentes. Los criterios agregados vacíos no viajan al modelo.

**Sección 1 de la ficha** (ajustes del cliente al formulario de diagnóstico, 1 a 3): «Plan formativo» pasa a
«Nombre del Plan Formativo» y a continuación van dos preguntas nuevas, «Nombre del Módulo» y «Competencia del Módulo»
(párrafo). Viajan al modelo con el resto de la ficha. No son obligatorias para validar. Se guardan solo si traen texto
(marca `reciente` en `exante::sections()`), así las fichas ya validadas conservan su huella y siguen vigentes.

**«Revisa los criterios antes de enviar tu ficha» con mejor presentación** (pestaña Fase 1, «Completa y valida el
formulario»): las 8 tarjetas toman el formato de las de «¿Qué información debes considerar?» — fondo y borde de color
por tarjeta, la marca ✓ en un círculo de color y título y texto del mismo tamaño que allá
(`modulo2_setup::style_review_cards()`, aplicado por `cli/configurar_modulo2.php`). Solo cambia el estilo: títulos y
textos quedan como los dejó el cliente (distintos en cada curso). Idempotente.

`modulo2_setup::add_catalog_cards()` ya no rehace las tarjetas 4 y 5 si enlazan a las URL correctas: el editor de Moodle
las reformatea al guardar la sección (lo que hacía que el guion las reescribiera) y el cliente puede ajustar su texto.

## M1-v1.20.6 (2026-10-29)

**La IA como apoyo real en el Módulo 2** (propuesta del 29-10: la validación castigaba donde no debía y era complaciente
donde debía ayudar). En los dos VPS desde el 29-10; el punto 14 (descarga final siempre disponible) queda
pendiente de la confirmación de Interfases.

Fase 1, validación de la ficha (`classes/exante.php`, prompt `M2-F1-checklist-v2`):
- **Solo se detiene por un motivo grave** (`exante::serious_reasons()`): el aprendizaje esperado no es un aprendizaje,
  los criterios no lo evalúan, no corresponden al plan formativo adjunto, o una contradicción de fondo. Para dejar
  «No aprobado» el modelo nombra el motivo y cita la ficha; el código lo comprueba (`valid_reason()`: código válido y
  cita presente en la ficha) y, si no se sostiene, queda «Aprobado con observaciones». Ni los ítems críticos ni el
  modelo lo dejan en «No aprobado» por sí solos (`decide()`).
- «Aprobado» se acepta aunque haya ítems «parcial»; con algún «no cumple» (sin motivo grave), «con observaciones».
- El prompt ya no castiga lo que no corresponde: la sección 9 no baja dos veces lo ya señalado; las observaciones
  vacías, las decisiones razonables sin explicar, el texto oficial del plan («clara», «respetuosa»), la sinceridad
  (3.3 «parcial» no baja c3_4) y no adjuntar plan o perfil no bajan ítems. Las casillas 4 y 5 de criterios vacías con 3
  o más registrados llegan como «no se usa».
- Cada ítem que no cumple trae una **propuesta** concreta («Cómo mejorarlo»). El resultado separa «Para avanzar debes
  corregir» (solo con motivo grave) de las sugerencias para enriquecer el diseño. Tono nuevo: «Puedes avanzar. Estas
  sugerencias te ayudarán en el diseño».
- **Avisos antes de validar**, sin IA y con reglas fijas (`form_warnings()`): 3.3 «parcial» con 8.2 «No», tiempo 2.3 mayor
  o igual que 2.2, «Otro» sin especificar. Con avisos, «Guardar y validar» guarda y los muestra antes de gastar la
  validación; «Validar de todos modos» valida igual.
- **Temperatura baja** (0,1) en la validación y en la evaluación: `ai_provider_interface::generate_content()` recibe
  `$temperature` (Gemini, OpenAI/Azure, Anthropic). Si el modelo no admite el parámetro, se repite sin él.

- Un motivo grave solo cuenta si el modelo propuso «No aprobado» y su cita está en la ficha tal como la vio el modelo
  (seudonimizada).
- **Interruptores** (`ux::DEFAULTS`, encendidos): `iaapoyo` (regla de motivos graves y, en la Fase 3, el 4 sin
  evidencia; apagado vuelve la regla anterior en el código, las instrucciones al modelo no cambian) y `avisosficha`
  (avisos antes de validar).

Fase 3, evaluación (`classes/diseno.php`, prompt `M2-F2-etapas-v2`): se evalúa con ojo crítico (diseño hecho con apoyo
de IA); un puntaje 4 sin evidencia citada en la justificación baja a 3 (`supported_score()`); se piden al menos 2
recomendaciones aunque el total sea 36 (se reintenta una vez); antes de dar un 4 se comprueban uno por uno los
elementos del descriptor del nivel 4. La rúbrica y los 32 ítems siguen textuales.

Probado con la IA real en el VPS propio (3 corridas por caso): ejemplo del cliente con y sin la observación 2.4 →
Aprobado las 6 veces; aprendizaje que es un tema, criterios sin relación y plan adjunto de otra materia → No aprobado
con su motivo las 9 veces; evaluación de un diseño real de la Fase 3 → 33 a 34 de 36 (antes 36 siempre).

## M1-v1.20.5 (2026-10-29)

**Fase 1: enlaces 4 y 5 en los materiales de apoyo** (Interfases, ajuste 1)

- Después de las tres tarjetas de materiales, dos tarjetas más con el mismo formato: «4 · Plan Formativo»
  (Catálogo Nacional de Planes Formativos, SENCE) y «5 · Perfil Ocupacional» (Catálogo de Perfiles Laborales,
  ChileValora), cada una con su botón «Buscar y descargar» al catálogo, que se abre en otra pestaña.
- `cli/configurar_modulo2.php` toma la URL de las actividades URL del curso («Busca y descarga aquí tu Plan
  Formativo» / «… el Perfil Ocupacional», ya configuradas) y arma las tarjetas con `modulo2_setup::add_catalog_cards()`;
  idempotente: si cambia la URL, rehace la tarjeta sin duplicarla. Sin la actividad URL, no agrega esa tarjeta.

## M1-v1.20.4 (2026-10-27)

**Borrar diseños** (Interfases: que se pueda borrar del registro un diseño que ya no se necesita o no quedó
satisfactorio, para que no se apilen; uno por uno, para quedarse con los que sirven)

- En «Tus diseños» de la ficha, cada diseño tiene su botón «Borrar», con confirmación. Borra solo ese diseño: su ficha,
  sus validaciones, sus etapas, sus adjuntos y su autorrevisión del checklist. Los demás no se tocan; no hay «borrar
  todos». Si era el que estaba en uso, pasa a usarse el más reciente de los que quedan (`exante::next_in_use()`), y
  si era el único, la ficha queda en blanco. No se borra mientras se está validando.
- Los indicadores del Módulo 2 dejan de contar el diseño borrado.

## M1-v1.20.3 (2026-10-27)

- `configurar_modulo2.php`: al final de la pestaña de bienvenida (debajo de «Prepárate para comenzar», en la última
  subsección, «Trabajo con el Asistente IA…») va el botón «Ir a la Fase 1: Diagnóstico y Validación», que abre la
  pestaña de la Fase 1 en su primera parte. La sección y el destino se buscan por el nombre «Fase 1», no por número;
  idempotente.

## M1-v1.20.2 (2026-10-26)

- En los cursos, quien cursa ya no ve la franja Curso / Participantes / Calificaciones / Actividades / Más. La
  conserva quien tiene `moodle/grade:viewall` en el curso: docentes con o sin edición (también el rol consultor),
  gestores y administración. Es solo visual (las páginas siguen abriéndose por su dirección) y va en el código del
  plugin, no en el HTML adicional del sitio, así que vale en cualquier servidor y curso. Interruptor `navestudiante`.

## M1-v1.20.1 (2026-10-26)

**Ficha ex-ante: sin la sección 9 y con observaciones opcionales**

- La ficha en línea queda con 8 secciones: se quitó la tabla «Validación» (fechas y responsables de la revisión, de la
  validación con el equipo y de la aprobación final). El checklist sigue con sus 9 secciones y 32 ítems; el asistente
  sabe que esa tabla no está en la ficha y no la reporta como faltante.
- Todas las observaciones son opcionales (2.4, las «Observaciones breves» de las secciones 3 a 7 y las observaciones
  finales): si traen información el asistente la considera; si vienen vacías llegan como «opcional, sin información» y
  no generan observaciones, debilidades ni sugerencias. En el formulario, 2.4 y las observaciones finales muestran
  «(opcional)».
- Migración: sin las celdas de la sección 9 cambia la huella de toda ficha; las validaciones hechas sobre la ficha tal
  como está se ponen al día para que no queden desactualizadas ni cierren la Fase 2. Los datos guardados no se tocan.
- `configurar_modulo2.php`: el botón «Consultar y descargar el checklist» de la pestaña Fase 1 vuelve a llevar al
  recurso del checklist (oculto en la página del curso), como los materiales. El checklist para marcar en Moodle
  (`checklist_exante.php`) sigue enlazado desde la ficha.

## M1-v1.20.0 (2026-10-26)

**Módulo 2 reutilizable** (Interfases, 26-10-2026: «este módulo debe poder ser utilizado repetidamente en distintos
diseños de experiencias»)

- Varios diseños por persona y curso: cada diseño es una ficha con su validación y sus ocho etapas. En la ficha, «Tus
  diseños» lista los diseños con su estado (fase, etapas aceptadas o «Completado y aprobado (35/36)»), marca el que
  está «En uso» y permite abrir otro, empezar uno en blanco o uno nuevo a partir de la ficha actual (copia datos y
  adjuntos, no la validación ni las etapas). Al aprobar el diseño, la página ofrece empezar otro.
- Ya no se queda atrapado en la etapa 8: sin etapa pedida, la página abre la primera sin aceptar de la Fase 2, o la
  etapa 1 si las seis están aceptadas; el punto «Fase 2» de la ruta lleva ahí, y con el diseño aprobado hay enlaces a
  cada etapa para revisarlo.
- Base: `activa` en `local_chatbot_exante` (sin índice único por persona y curso) y `fichaid` en
  `local_chatbot_diseno` (único por ficha y etapa); la migración asigna las etapas existentes a la ficha de cada
  persona. La autorrevisión del checklist y los indicadores del Módulo 2 pasan a contar por ficha.

## M1-v1.19.18 (2026-10-24)

- Recursos PDF incrustados: el visor del navegador se abre sin el panel de miniaturas y ajustado al ancho
  (`#navpanes=0&view=FitH`); con el visor alineado al encabezado, el panel se comía el espacio y la hoja quedaba
  cortada. Interruptor `pdfvisor`.

## M1-v1.19.17 (2026-10-24)

- Recursos PDF incrustados: el visor queda alineado con el encabezado de la página (830 px, centrado), con borde y
  alto cómodo; antes Moodle lo estiraba a todo el ancho y quedaba descuadrado. Aplica a todo PDF incrustado del sitio.
- `configurar_modulo2.php`: apaga «mostrar tipo» en los recursos del Módulo 2 (el recuadro que solo decía «PDF») y
  renombra sus archivos sin tildes, porque Moodle manda el nombre en bruto y el visor lo mostraba como «DiagnÃ³stico».

## M1-v1.19.16 (2026-10-24)

- `configurar_modulo2.php` sobre los textos rediseñados por el cliente: si la pestaña ya trae su propio botón con
  «#» («Acceder al asistente IA» en la Fase 2, «Revisar y descargar la rúbrica» en la Fase 3), se enlaza ese en vez de
  agregar otro; se quitan todos sus comentarios «… REEMPLAZA # …». Probado sobre el HTML real del curso 4 del cliente.

## M1-v1.19.15 (2026-10-23)

- Módulo 2, ficha ex-ante: no se valida con menos de 3 criterios de evaluación (Prompt Maestro: «No utilizar menos
  de 3 o más de 5 criterios»); antes bastaba uno. El aviso dice cuántos tiene la ficha, la ayuda lo anticipa y una
  validación anterior con menos de 3 tampoco abre la Fase 2. El máximo de 5 lo pone la ficha (cinco casillas).

## M1-v1.19.14 (2026-10-22)

- Indicadores: las pestañas pasan de texto gris a cuatro botones grandes, con el activo relleno de azul y una línea que dice
  para quién es cada una («Para quien gestiona», «Uso y calidad del asistente»…). Dos por fila en celular.

## M1-v1.19.13 (2026-10-22)

**«Lo más importante hoy»: dos conclusiones menos exageradas**

- La dimensión «más débil» solo se señala si está al menos 0,25 puntos (de 5) por debajo del promedio de las demás
  (`analytics::DIM_MIN_GAP`). Con promedios de 2,67 a 2,72 ya no se dice que una dimensión haya que reforzar.
- La acción de «personas sin actividad» deja de decir que son «el grupo con más riesgo de abandonar»: ahora dice
  «escribirles un recordatorio antes de que abandonen».
- Si nadie llegó a la etapa siguiente, la conclusión dice «ninguna ha llegado todavía» y no «solo 0 llegaron (100 % menos)».
- 4 casos nuevos en `verificar_experiencia.php`.

## M1-v1.19.12 (2026-10-22)

- Indicadores: el promedio de la conclusión «dimensión más débil» usa la coma decimal; el encabezado de la tabla de avance
  del informe PDF dice «Etapa».

## M1-v1.19.11 (2026-10-22)

**Indicadores que se entienden y dicen qué hacer**

- «Lo más importante hoy»: hasta 5 conclusiones con reglas fijas (sin IA) y la acción sugerida: personas sin actividad,
  etapa donde más se detienen, mayor caída, metas sin decidir, dimensión más débil y logros. `analytics::insights()`.
- Lenguaje simple: «¿Qué significa?» plegado en cada tarjeta, el Anexo G con su explicación en palabras simples, los
  eventos con su nombre («Consulta al tutor (Unidad 1)»; el código queda como detalle), los modos por para qué sirven y el
  promedio de brechas con el nombre del nivel.
- Cambio de la última semana en las cifras grandes («+2 esta semana»), «Mayor caída» marcada en el avance y gráficos
  semanales desde la primera semana con actividad.
- Informe PDF (`indicadores_informe.php`, `classes/dashboard_report.php`): conclusiones, cifras, avance, dónde se detienen,
  brechas y Módulo 2, solo datos agregados.
- Lista de personas detenidas con enlace para escribirles, detrás del ajuste `dashpeople` (apagado por defecto; la
  insignia de privacidad lo avisa). Nunca va al Excel ni al PDF.
- 24 casos nuevos en `verificar_experiencia.php`.

## M1-v1.19.10 (2026-10-22)

- Indicadores: se quita el aviso «Pocos datos», a pedido del usuario.

## M1-v1.19.9 (2026-10-22)

- Indicadores: la pestaña Módulo 2 queda vacía (sin error) en un servidor que aún no tiene el código o las tablas del
  Módulo 2. Permite llevar los indicadores al VPS del cliente antes del despliegue completo.

## M1-v1.19.8 (2026-10-22)

**Indicadores: pestañas por público, dónde se detienen, período, exportar y Módulo 2**

- Pestañas «Resumen» (gestión: avance, dónde se detienen, metas, brechas), «Asistente» (uso, interacciones, Anexo G,
  quiz), «Técnico» (eventos y salud del servicio) y «Módulo 2». Sin JavaScript se ve todo; la dirección recuerda la pestaña.
- Aviso de pocos datos cuando iniciaron menos de 10 personas.
- «Dónde se detienen las personas»: la primera etapa obligatoria que le falta a cada quien y cuántas llevan más de 7 días
  sin actividad (`analytics::route_stuck()`, `stuck_counts()` pura).
- Período de los gráficos semanales (4, 12, 26 o 52 semanas) y «Exportar a Excel» (CSV con «;» y tildes).
- Módulo 2: fichas ex-ante guardadas y validadas, condición final, ítems del checklist que más fallan (marcando los
  críticos), personas por etapa de diseño aceptada y evaluaciones con la rúbrica (`analytics::module2_overview()`,
  `top_failing()` pura).
- 6 casos nuevos en `verificar_experiencia.php`.

## M1-v1.19.7 (2026-10-22)

**Calidad del asistente (errores vistos en conversaciones reales del cliente, 15 y 16-10)**

- Diagnóstico (RU-DIAG-002): se distinguen los ítems declarativos de los situacionales. En un situacional el asistente
  ya no recuerda «responder según la práctica habitual» ni explica qué enfoque es más adecuado (eso era la respuesta);
  solo define los términos. El botón de ayuda de cada ítem avisa al asistente de qué tipo de pregunta se trata.
- Tutor con un apoyo adaptativo: ante «¿cómo sé que mi evidencia está lista?» responde primero con la evidencia y los
  criterios de revisión de esa actividad, no con una lista de la lectura.
- Precisión conceptual y de citas (`assistant::concepts_clause()`, Tutor, Coach y propuesta de apoyos): desempeño
  esperado frente a aprendizaje esperado con las definiciones de U1-LF-01 §3.7, y sin atribuir a un apartado listas o
  cantidades que no contiene. La consigna de un apoyo pide todo lo que evalúan sus criterios.
- 5 casos nuevos en `verificar_integridad_quiz.php`.

## M1-v1.19.6 (2026-10-22)

**Indicadores corregidos (cifras falsas o engañosas)**

- «Avance por componente» y «Personas en cada etapa» siguen la ruta vigente (6 etapas, con la Ruta Formativa Base y el PDP
  marcado opcional) y cuentan con el mismo criterio que la barra «Tu ruta» de cada persona (`course_bridge::step_states()`).
  Antes usaban cinco consultas propias con la ruta de 5 y podían pasar de 100 % (Diagnóstico 4 de 3 = 133 %).
- «Personas que iniciaron» = quienes tienen al menos una etapa hecha; ninguna etapa supera el 100 %.
- Metas del asistente: la tarjeta muestra primero cuántas se decidieron («2 de 9 · 7 sin decidir») y luego cuántas se
  mantienen de las decididas; antes un «100 %» sobre 2 de 9 escondía que 7 seguían sin decidir.
- `analytics::route_funnel()`, `route_steps_timeline()`, `funnel_counts()` y `cumulative_weeks()` (las dos últimas puras,
  con 5 casos en `verificar_experiencia.php`). `completion_funnel()` no cambia: la usa la exportación a la Suite.

## M1-v1.19.5 (2026-10-22)

- Indicadores: la lista de cursos sale de `closure::parse_course_ids()`, que ya existía; se quita el duplicado
  `ux::list_ids()` de la v1.19.3. Sin cambios de comportamiento. Permite llevar la página a servidores que aún no
  tienen la v1.19.x.

## M1-v1.19.4 (2026-10-22)

- Indicadores: cuando solo hay un curso en la lista («Asistente solo en estos cursos»), se quita el selector y el nombre
  completo del curso se muestra grande en el encabezado, con su propia tarjeta (24 px en celular: 20). Con varios cursos,
  el selector sigue igual.

## M1-v1.19.3 (2026-10-22)

- Indicadores (`indicadores.php`): con «Asistente solo en estos cursos» escrito, el selector «Ver datos de» lista solo
  esos cursos (sin «Recorrido general» ni cursos de prueba) y la página abre en el primero. Sin la lista, igual que
  antes. `ux::list_ids()` (función pura) con 3 casos nuevos en `verificar_experiencia.php`.

## M1-v1.19.2 (2026-10-21)

- Checklist de la Fase 1 aplicable en Moodle (`checklist_exante.php`): los 32 ítems con ✔ / ⚠ / ❌ para marcar y
  guardar (preferencia de la persona, por curso; no se envía a la IA), los críticos señalados, un resumen con la misma
  regla de decisión del asistente y, si la ficha ya se validó, lo que dijo el asistente en cada ítem. El PDF queda
  como descarga opcional. «Consultar y descargar el checklist» del curso y un enlace en la ficha llevan ahí.

## M1-v1.19.1 (2026-10-21)

- Barra «Tu ruta del Módulo 2» arriba de la ficha y de las páginas de etapas, con el estilo de la ruta del Módulo 1:
  las tres fases (✓ completa, «Estás aquí», 🔒 bloqueada, avance de etapas), un resumen y el próximo paso sugerido
  con su botón «Ir». `classes/ruta_m2.php` (modelo puro probado en `verificar_diseno.php`, 105 casos).

## M1-v1.19.0 (2026-10-21)

**Módulo 2, Fase 3: consolidación y evaluación del diseño** (pedido de Interfases del 21-10-2026; cierra el módulo)

- Etapa 7, consolidación: las seis etapas aceptadas de la Fase 2, tal cual y en orden, en un documento único. **No es
  editable**: para ajustar se vuelve a la etapa de la Fase 2 (hay enlaces a cada una), y entonces hay que confirmar de
  nuevo. Si una etapa cambia después de confirmar, la consolidación y su evaluación dejan de valer.
- Etapa 8, evaluación: la IA aplica la rúbrica de validación técnica del cliente (9 criterios, niveles 1 a 4,
  descriptores textuales): puntaje y justificación por criterio, fortalezas, debilidades y recomendaciones. El total
  y la interpretación los calcula el código con la escala de la rúbrica; se aprueba desde 25 puntos. Una respuesta
  sin los nueve criterios o con un puntaje fuera de 1 a 4 no se usa. Con el diseño aprobado se descarga el documento
  final en Word (diseño consolidado + anexo con la evaluación), titulado con el nombre de la experiencia.
- `configurar_modulo2.php`: la rúbrica queda como recurso oculto, enlazado desde la pestaña Fase 3, y al final de la
  pestaña el botón «Ir a la consolidación y evaluación del diseño · Fase 3».
- Campos `informe` y `huella` en `local_chatbot_diseno`; `cli/verificar_diseno.php` (94 casos).
- `configurar_modulo2.php` pasa a «incrustado» los recursos enlazados que estaban en ventana emergente: abiertos por
  enlace directo mostraban una página intermedia «Haga clic en … para ver el archivo».

## M1-v1.18.0 (2026-10-21)

**Módulo 2, Fase 2: hojas de trabajo del diseño en seis etapas** (pedido de Interfases del 21-10-2026; solo la parte
del asistente, no el formato de la pestaña)

- Página nueva `diseno.php?courseid=ID[&etapa=N]` para las etapas 1 a 6 del Prompt Maestro (análisis diagnóstico,
  diseño de la experiencia, secuencia instruccional, materiales, plan de evaluación, instrumentos). En cada una el
  asistente propone el producto a partir de la ficha validada, sus observaciones, los adjuntos y las etapas ya
  aceptadas; la persona lo edita (editor de Moodle), pide ajustes (el asistente rehace la etapa completa), lo acepta
  y lo descarga en Word (.docx real, con títulos, listas y tablas). Al final: «Regresar al curso» y «Avanzar a la
  etapa siguiente» (solo con la etapa aceptada; en la 6, a la Fase 3).
- Reglas del Prompt Maestro: no se entra sin la ficha validada y vigente (con el texto del prompt), no se salta una
  etapa sin aceptar la anterior, cada etapa pide exactamente lo que el prompt lista y cierra con una verificación de
  calidad; gobernanza (no inventar aprendizajes ni criterios, 3 a 5 criterios, juicios de valor, alineación
  constructiva, lenguaje inclusivo).
- `configurar_modulo2.php` agrega el botón «Ir al Asistente de Diseño · Fase 2» al final de la pestaña Fase 2 (en su
  última subsección).
- Tabla `local_chatbot_diseno`; interruptor `disenofase2`; `classes/diseno.php` y `cli/verificar_diseno.php` (57 casos).

## M1-v1.17.0 (2026-10-21)

**Módulo 2, Fase 1: ficha de diagnóstico ex-ante con validación** (pedido de Interfases del 21-10-2026, punto 4)

- Página nueva `ficha_exante.php?courseid=ID`: la ficha de diagnóstico del cliente (9 secciones, 24 preguntas
  cerradas, textos del documento), con la ayuda de la guía de llenado en cada pregunta, «Guardar borrador» y
  «Guardar y validar», y dos adjuntos opcionales (Plan Formativo y Perfil Ocupacional, PDF o .docx de hasta 10 MB).
- Al validar, el asistente aplica el checklist completo (32 ítems, Etapa 0 del Prompt Maestro) y el informe aparece en
  la misma página: a) resultado por ítem (✔ / ⚠ / ❌ con observación), b) condición y c) debilidades y propuestas de
  mejora. Con Aprobado o Aprobado con observaciones aparece «Continuar a la Fase 2: Diseño de la Experiencia de
  Aprendizaje» (la sección del curso que se llama «Fase 2…»); si se cambia la ficha después, hay que validar de nuevo.
- Control de entrada: sin aprendizaje esperado, un criterio y las secciones 4 y 5 no se llama al modelo y se dice qué
  falta. La condición final es la más estricta entre la del modelo y la regla del checklist: un ítem crítico
  (aprendizaje, criterios, coherencia general) que no se cumple no se aprueba. Un informe al que le falte un ítem no se
  usa. El nombre de la persona facilitadora no viaja al modelo.
- En celular, el resultado del checklist se apila (ítem, evaluación, observación) en vez de una tabla de tres
  columnas con desplazamiento lateral.
- La validación corre en una segunda llamada que la página dispara y consulta sola, para que un corte del servidor web
  con adjuntos grandes no pierda el informe. No es una calificación ni toca el libro de calificaciones.
- Tablas `local_chatbot_exante` y `local_chatbot_exante_val`; interruptor `fichaexante`; `classes/exante.php` y
  `cli/verificar_exante.php` (104 casos).
- Guion `cli/configurar_modulo2.php --curso=ID [--simular]` (puntos 1 a 3 del mismo pedido, más el botón del punto 4):
  los materiales de apoyo de la Fase 1 (Guía, Ficha de campo, Ejemplo) y «Consultar y descargar el checklist» enlazan
  a sus recursos, que quedan disponibles pero sin mostrarse en la página del curso; la condición enmarcada de los
  recuadros de resultado queda centrada; se quitan las notas provisionales del texto («reemplaza #…») y se agrega al
  final de «Completa y valida el formulario» el botón «Completar y validar la ficha de diagnóstico». Busca recursos y
  secciones por nombre y marcas del texto, no por id; idempotente. Parte pura en `classes/modulo2_setup.php`.

## M1-v1.16.16 (2026-10-20)

- `cli/configurar_modulo1.php` oculta la franja de navegación del curso (Curso, Participantes, Calificaciones,
  Actividades…) en el Módulo 1 para quien no puede editar el curso; quien administra conserva la franja. Es solo
  visual: no cambia permisos.

## M1-v1.16.15 (2026-10-20)

**Configuración del Módulo 1 reproducible**

- Guion `cli/configurar_modulo1.php --curso=ID [--siguientes=A,B] [--sin-sitio] [--simular]`: aplica en otro Moodle la
  configuración que el plugin no trae en su código: ajustes (asistente solo en el curso, PDP automático, sin
  barras de ruta, módulos siguientes), `allowstealth`, el HTML adicional del sitio (texto justificado, manito en las
  pestañas, subsecciones abiertas, salto directo de las URL del recorrido, sin botón manual de consentimiento y sin
  las tarjetas que el cliente pidió ocultar), curso sin «Avisos» y enlaces del asistente reescritos al sitio y curso
  de destino. Idempotente; reemplaza los bloques que se habían puesto a mano sin tocar los ajenos.
- Activa la finalización de las actividades del recorrido (`M1-PASO-*`) y del consentimiento, sin la cual el puente no
  registra ningún avance, y sincroniza a quien ya avanzó.
- `cli/exportar_curso.php`: copia del curso (.mbz) sin datos de personas, para regenerar la copia base.
- `classes/site_setup.php` con la parte pura y `cli/verificar_configuracion.php` con sus casos.

## M1-v1.16.14 (2026-10-20)

- «Asistente solo en estos cursos» ahora también oculta el asistente fuera de los cursos (Área personal,
  portada y páginas generales): con la lista escrita, solo se ve dentro de los cursos listados y en las
  páginas del asistente abiertas desde ellos, para todos los roles. Sin la lista, nada cambia.

## M1-v1.16.13 (2026-10-20)

- Ajuste nuevo «Asistente solo en estos cursos» (`chatonlycourses`): con ids escritos, el asistente y el
  botón de indicadores aparecen únicamente en esos cursos (el Módulo 1) y se ocultan en todos los demás,
  incluidos los que se creen después. Se combina con «Cursos sin asistente». Vacío: sin restricción.

## M1-v1.16.12 (2026-10-20)

**Cursos sin asistente**

- Ajuste nuevo «Cursos sin asistente» (`nochatcourses`): ids de curso, separados por coma, donde no
  aparecen ni el asistente ni el botón flotante de indicadores (por ejemplo, los Módulos 2 y 3). El
  servidor tampoco atiende las consultas que declaran ese curso. Vacío por defecto: nada cambia hasta
  que se complete. Fuera de los cursos (Área personal) el asistente se sigue viendo.

## M1-v1.16.11 (2026-10-17)

- La actividad del curso con la declaración de consentimiento (código `M1-CONSENTIMIENTO` en «Número de
  identificación») se marca completada sola cuando la persona acepta las condiciones en su ficha, junto
  con el paso del perfil. Una marca manual se revierte, como en las etapas.

## M1-v1.16.10 (2026-10-17)

**Ficha de perfil en ventana emergente** (revisión final de Bienvenida y Perfilamiento, 17-10-2026)

- Si la ficha se abre como ventana emergente desde el curso, se ocultan los botones «Regresar al curso»
  y «Tu perfil quedó listo» ofrece «Cerrar» junto a «Ir a la siguiente etapa». «Cerrar» cierra la
  ventana y recarga el curso, que ya muestra la ficha completada. Interruptor `perfilpopup`.

## M1-v1.16.9 (2026-10-16)

**Autodiagnóstico según el acta del 13-10-2026 (primera parte)**

- Escala de respuesta del acta: Nunca o casi nunca · Rara vez · A veces · Con frecuencia · Siempre o casi siempre.
- Texto instructivo en el encabezado: cómo navegar la página y modificar respuestas, con acceso directo al
  cuestionario cuando ya se respondió (interruptor `diagacta`).
- «Tus prioridades» en lugar de «Tus prioridades iniciales», también en las matrices ya guardadas.

## M1-v1.16.8 (2026-10-16)

**Perfilamiento según el acta de la reunión con Interfases del 13-10-2026**

- Las nueve preguntas del acta, con sus alternativas: rol (con «Otro» a especificar), tipo de programa,
  sector, modalidad, experiencia, familiaridad con el enfoque de competencias, curso donde aplicará lo
  aprendido, hasta dos aspectos a fortalecer y tiempo semanal. Las respuestas anteriores pasan a la
  alternativa vigente más próxima (por ejemplo, «Entre 3 y 10 años» a «Entre 4 y 7 años»).
- El Tutor, el Coach y los apoyos reciben el perfil en palabras, con los campos nuevos.
- Página de perfil (interruptor `perfilacta`): título «Tu perfil de persona facilitadora de aprendizajes»,
  sin «Comienza aquí» ni «Estado de tu recorrido», botón «Aceptar las condiciones de uso y guardar» y, al
  terminar, «Tu perfil quedó listo» con «Ir a la siguiente etapa».

## M1-v1.16.7 (2026-10-14)

- Con el PDP automático (`autopdp`), la matriz de desarrollo termina con dos botones: «Ir a la Ruta
  Formativa Base» e «Ir a mi PDP» (antes «Ver mi plan»).

## M1-v1.16.6 (2026-10-14)

**El diagnóstico arma el PDP solo, con versiones del plan** (interruptor `autopdp`, apagado por defecto)

- Al preparar o rehacer la matriz de desarrollo, sus prioridades pasan solas al PDP como propuestas,
  ajustadas al perfilamiento (tiempo disponible, sector, modalidad, tipo de programa y prioridades
  declaradas). El botón de la matriz pasa a ser «Ver mi plan».
- Cada cambio del diagnóstico rehace las metas del asistente, en cualquier estado, en una versión nueva
  del plan. Las anteriores no se borran: quedan guardadas con sus apoyos y evidencias, y el PDP muestra
  «← Versión anterior» y «Versión siguiente →». Las metas propias se ven en todas las versiones.
- Pedir propuestas con el interruptor encendido también crea una versión nueva, en vez de sumar metas
  repetidas. Los indicadores cuentan solo la versión vigente de cada plan.
- Apagado por defecto porque reemplaza metas ya aceptadas, algo que el documento del cliente reserva a
  la decisión de la persona. Encendido solo en el VPS propio.

## M1-v1.16.5 (2026-10-13)

**La matriz de desarrollo sigue al diagnóstico**

- Si la persona cambiaba sus respuestas del diagnóstico, la tabla de brechas se recalculaba, pero la
  matriz de desarrollo (el texto del asistente con síntesis, lectura por ámbito y prioridades) seguía
  hablando del resultado anterior. Las metas que se proponían desde ella también salían del resultado
  anterior.
- Ahora, al guardar respuestas que cambian el resultado, se rehacen la matriz de desarrollo y las
  propuestas de metas que la persona todavía no decidió. Las metas aceptadas, modificadas o postergadas
  no se tocan, y las propuestas reemplazadas quedan en el historial del plan. Guardar sin cambios no
  gasta nada.
- Si la regeneración falla, la página avisa que la matriz corresponde al resultado anterior y ofrece
  «Actualizar mi matriz de desarrollo». Pedir metas con una matriz desactualizada también la rehace
  primero.
- Se apaga con el interruptor `diagrefresh`.

## M1-v1.16.4 (2026-10-09)

**La ruta del curso con la misma estructura que la de las pantallas**

- En la portada del curso y sus actividades, «Tu ruta del Módulo 1» salía en una línea compacta y en las
  pantallas del recorrido con círculos grandes y los nombres debajo: se veían como dos barras distintas.
  Ahora la del curso usa la misma estructura (incluida la vista de celular en dos filas de tres) y agrega
  la línea «Vas en la etapa N de 6: …». Se apaga con el interruptor `coursebarfull` y vuelve la compacta.

## M1-v1.16.3 (2026-10-09)

**El Tutor sabe qué se abre al cerrar el Módulo 1**

- Probado con el modelo real: el Tutor nombraba bien las 6 etapas del documento, pero al preguntarle qué
  pasa al cerrar inventaba una continuación («Unidad 2», «Unidad 3»). Su contexto ahora dice qué
  módulos se abren al completar el Seguimiento y Cierre (los cursos de «Módulos que se abren al
  cerrar»), si la persona ya tiene acceso, y que no mencione otra continuación
  (`journey::next_modules_line()`).

## M1-v1.16.2 (2026-10-08)

**Etapa bloqueada: barra ordenada y botón del aviso legible**

- La etapa abierta que todavía está bloqueada (por ejemplo, el Proyecto Integrador sin el diagnóstico)
  se descuadraba en la barra: el nombre quedaba al lado del círculo y el «Estás aquí» partido. El paso
  sin enlace ahora se dispone en columna como los demás.
- El botón del aviso de etapa bloqueada («Ir a Diagnóstico Autoaplicado») salía con texto café sobre
  azul: el tema tiñe los enlaces de las alertas. Tiene colores propios, los mismos de «Regresar al curso».
- En esa misma etapa, la barra decía «Esta etapa está en curso»; ahora dice que todavía no se abre y que
  primero hay que completar la que falta, igual que el aviso.

## M1-v1.16.1 (2026-10-08)

**La ruta con los nombres del documento del cliente y un «Regresar al curso» que se ve**

- **Nombres de las 6 etapas iguales al documento** («esta estructura debe ser la misma que aparece en
  la viñeta Tu ruta del módulo 1»): Bienvenida y Perfilamiento, Diagnóstico Autoaplicado, Ruta
  Formativa Base, Proyecto Integrador, PDP y Apoyos Adaptativos, Seguimiento y Cierre. En la barra de
  ruta, la barra del curso, la lista de la página de Perfil, el aviso de etapa bloqueada, el widget y
  el contexto del Tutor (`journey::NAMES6`, cadenas `stage6_*`). La barra habla de «etapas». En el
  celular, la barra pasa a dos filas de tres para que quepan los nombres completos. Solo con `route6`:
  apagado, la ruta de 5 conserva sus nombres.
- **«Regresar al curso» destacado** (interruptor `clearback`), arriba y abajo de cada pantalla: botón
  sólido índigo con texto blanco en negrita y el texto del documento del cliente. Antes era un botón
  con borde que con los colores del tema se veía deslavado.
- **Sin «evaluador» a la vista**: con el chat solo Tutor, la retroalimentación del proyecto se titula
  «Retroalimentación formativa de tu proyecto».

## M1-v1.16.0 (2026-10-08)

**Ajustes del cliente, parte 2: ruta de 6 etapas**

Segunda parte del documento «Ajustes al Entorno de Aprendizaje del Módulo 1». Respaldo previo:
etiqueta `respaldo/pre-ruta6-2026-10-08` y `respaldos_plugin/*-pre-ruta6-2026-10-08`. Todo con el
interruptor `route6`: apagado, vuelve la ruta de 5 pasos de la v1.15.0.

- **Seis etapas** (`journey::ROUTE6`): Bienvenida y Perfilamiento, Diagnóstico Autoaplicado,
  **Ruta Formativa Base**, Proyecto Integrador, **PDP y Apoyos Adaptativos (opcional)**, Seguimiento
  y Cierre. La barra de ruta, la barra del curso, el widget, el próximo paso sugerido y el contexto
  del Tutor salen del mismo modelo (`course_bridge::route_model()`).
- **Ruta Formativa Base** hecha cuando la persona abrió la lectura, el caso y el ejemplo de la
  unidad y terminó un intento del quiz (códigos `U[n]-LF|CA|ER|QF` del Anexo G en el «Número de
  identificación»). Abrir uno de esos recursos marca la etapa como pantalla actual. El próximo paso
  dice qué recurso falta («te falta el caso y el quiz») y lleva a la sección del curso.
- **Etapas obligatorias en orden la primera vez**: una etapa con otra obligatoria pendiente antes
  se muestra con candado, sin enlace, y su pantalla avisa qué completar primero
  (`course_bridge::gate_html()`). Lo ya hecho nunca se bloquea: después se puede volver a cualquiera.
  El PDP solo pide el diagnóstico.
- **El PDP ya no condiciona el proyecto ni el cierre** (`proyecto.php`, `closure::get_conditions()`), y
  `cli/preparar_curso.php --criterios` lo deja fuera de los criterios de finalización del curso. En la
  barra se llama «PDP y Apoyos», como en el documento del cliente.
- **La lista de la página de Perfil** sale del mismo modelo de la ruta: tenía sus propios 5 pasos.
- **Módulos 2 y 3 al cerrar** (interruptor `unlockmodules`, ajuste «Módulos que se abren al
  cerrar»): al completar el cierre, la persona queda matriculada como estudiante en esos cursos y la
  pantalla de cierre los enlaza. Un curso oculto se informa como «visible cuando el equipo lo publique».
- Recorrido guiado y textos de la guía del PDP con la numeración de la ruta vigente.

## M1-v1.15.0 (2026-10-08)

**Ajustes del cliente: el chat conversa solo como Tutor y no navega**

A partir del documento «Ajustes al Entorno de Aprendizaje del Módulo 1» que entregó el cliente
tras usar la app (parte 1: lo que no depende de decisiones pendientes). Respaldo previo:
etiqueta `respaldo/pre-ajustes-cliente-2026-10-08` y `respaldos_plugin/*-pre-ajustes-2026-10-08`.

- **Chat solo Tutor** (interruptor `tutoronly`): sin selector de modo, sin la barra «Mi Ruta» ni la
  píldora «Siguiente paso» dentro del chat, y sin el próximo paso en la bienvenida. El Tutor
  responde dudas de contenido y de navegación en la conversación, cita la fuente como respaldo y
  no manda a la persona a otra página, etapa o modo. El Coach y el Evaluador siguen trabajando
  dentro de las páginas (propuestas de metas, apoyos, revisión de evidencias y del proyecto), pero
  la persona no conversa con ellos: se ocultan «Conversar con el Coach sobre mis resultados» y la
  apertura automática del chat al enviar el diagnóstico, «Conversar esta meta con el Coach»,
  «Pregúntale al Coach sobre este paso», la píldora «¿Cómo se conecta con mi meta?» y las
  conversaciones por meta. El aviso de diagnóstico cambiado ofrece pedir nuevas propuestas de
  metas en la misma página.
- **Textos sin «Coach» ni «Evaluador»** donde los ve la persona («el asistente»), incluida la
  descripción de la actividad del PDP en el curso (migración 2026100900) y el recorrido guiado.
- **«Próximo paso sugerido»** en lugar de «Tu próximo paso».
- **«Volver al curso» también arriba** de cada pantalla del recorrido (interruptor `backtocourse`);
  lleva a la sección de la etapa, con las pestañas del curso.
- **Proyecto antes que el PDP** en el próximo paso sugerido (interruptor `projectfirst`).

## M1-v1.14.0 (2026-10-07)

**Mi avance, recordatorios, conversación por meta, borrador guardado y recorrido guiado**

Respaldo previo: etiqueta `respaldo/pre-ux2-2026-10-07` y volcado de la base + copia del plugin
en `respaldos_plugin/*-pre-ux2-2026-10-07` de cada servidor. Cada mejora tiene su interruptor.

- **Mi avance por meta** (`pdp::goal_progress()`): línea de tiempo de la meta (creación,
  apoyo propuesto e iniciado, cada evidencia con su resultado, cierre) y, de la última revisión,
  lo ya logrado y lo que conviene profundizar. Responde «¿se logró mejorar algo?» con lo que la
  persona hizo, sin notas.
- **Recordatorios** (`classes/reminders.php`, tarea diaria a las 9:00): una notificación al día
  por persona con lo pendiente —plazo de una meta en 3 días, un apoyo que lleva 3 días esperando
  evidencia, propuestas sin revisar hace 2 días—, sin repetir un asunto antes de 3 días. Llega por
  la campana de Moodle; el correo queda permitido y apagado por defecto.
- **Conversación por meta** (`classes/thread.php`, campo `goalid` en `local_chatbot_messages`):
  «Conversar esta meta» abre o retoma el hilo de esa meta con el Coach, con una franja para
  volver al chat general. Los mensajes anteriores quedan en el chat general.
- **Borrador de evidencia guardado** en el navegador mientras se escribe; se recupera al recargar
  y se borra al entregar.
- **Recorrido guiado** la primera vez: la ruta, los tres modos y dónde está la ayuda.
- **Brecha sin cambio en una línea** («Funcional · sin cambio»).
- **Tildes** en los nombres del instrumento y la rúbrica por defecto (migración 2026100800).
- **Historial**: al reabrir el widget se muestran los 50 mensajes más recientes; antes, con más
  de 50, se mostraban los 50 primeros y la conversación reciente no aparecía.
- Una sola definición de `window.chatbotAsk` (había dos), y los envíos esperan a que termine de
  cargar el historial para que la carga no borre el mensaje recién enviado.

## M1-v1.13.1 (2026-10-07)

**Una contraseña autocompletada ya no entra al plan ni viaja al proveedor de IA**

En el VPS propio, el navegador autocompletó la contraseña guardada de una cuenta de prueba en
los campos de una meta propia (objetivo, acciones y evidencia). De ahí pasó al apoyo adaptativo
generado para esa meta, que la mostró como «meta vinculada» y como criterio, y viajó al
proveedor de IA. Ahora:

- Los campos de texto libre del recorrido (plan, proyecto, perfil y cierre) llevan
  `autocomplete="off"` y las marcas que respetan los gestores de contraseñas.
- `guardrails::looks_like_password()` reconoce un texto con forma de contraseña (una sola
  palabra de 8 a 64 caracteres con minúscula, mayúscula, dígito y símbolo). Una meta, una
  edición de meta, una evidencia o un mensaje del chat con esa forma no se guardan ni se envían:
  se avisa a la persona.

## M1-v1.13.0 (2026-10-07)

**Moodle y el asistente como una sola cosa, respuestas más rápidas, y cada mejora con su interruptor**

Respaldo previo: etiquetas `respaldo/pre-ux-propio-2026-10-06` y
`respaldo/pre-ux-cliente-2026-10-06`, más volcado de la base y copia del plugin en
`respaldos_plugin/` de cada servidor (`*-pre-ux-2026-10-06`).

- **Interruptores** (`classes/ux.php`, Administración → Plugins locales → Asistente): cada
  mejora de v1.11.0 en adelante se puede apagar sin desplegar nada. Es la forma de retroceder:
  bajar de versión el código no es posible con la base ya migrada.
- **Tu próximo paso** (`journey::next_action()`): una sola acción concreta —revisar
  propuestas, validar el plan, entregar la evidencia del apoyo de la Meta 2, un plazo que
  vence— con un botón al lugar exacto. La misma en la barra de ruta, el widget, el botón
  «Siguiente paso» y el curso.
- **Ruta dentro del curso**: la portada del curso del Módulo 1 y sus actividades muestran la
  ruta, el recurso abierto y el próximo paso.
- **Modo según la pantalla**: el widget abre en Coach en el plan y en Evaluador en el
  proyecto, y lo avisa.
- **Corrección de cumplimiento (RU-DIAG-002)**: por un `isset($PAGE->url)` que siempre daba
  falso, el widget no detectaba que estaba sobre el diagnóstico; las reglas de la fase de
  diagnóstico solo se aplicaban en modo Coach. Ahora se aplican en cualquier modo. No tiene
  interruptor.
- **Píldoras según el recurso**: en lecturas, casos y ejemplos, preguntas sobre ese recurso;
  durante el quiz, aviso de que no da respuestas.
- **Valoración 👍/👎** con motivo de una lista cerrada (tabla `local_chatbot_feedback`, sin
  texto de la persona) e indicador «Respuestas valoradas como útiles» en calidad (§11.4).
- **Reintento**: ante una falla pasajera del servicio el widget ofrece «Reintentar» con la
  misma pregunta, y el mensaje fallido se retira del historial.
- **Base de conocimiento al inicio del contexto**: igual para todas las personas, para que el
  proveedor la reutilice entre mensajes.
- **Respuestas en vivo** (solo Gemini): el texto aparece por frases; cada frase pasa por los
  guardrails de salida antes de mostrarse y, si una regla bloquea, se reemplaza por la
  respuesta segura. Al terminar, la respuesta revisada completa reemplaza a la mostrada.
- La sesión de Moodle se libera antes de llamar al modelo, para que la espera no bloquee otras
  páginas de la misma persona.

## M1-v1.12.3 (2026-10-06)

**El nombre del paso actual en «Mi Ruta» se lee**

La píldora del paso donde está la persona salía con el texto verde de «hecho» sobre fondo
morado y casi no se leía. Ahora el texto es blanco.

## M1-v1.12.2 (2026-10-06)

**Barra de ruta arriba de cada pantalla: «Estás aquí» a la vista**

Un cliente seguía perdiéndose entre las pantallas del recorrido porque saber dónde estaba
dependía de abrir el asistente. Ahora cada pantalla (perfil, diagnóstico, PDP, proyecto y
cierre) abre con una barra de ruta con los cinco pasos: hecho en verde, pendiente en gris, y
el paso abierto más grande, en morado y con la etiqueta «Estás aquí». Debajo, una línea dice
en qué paso estás, si ya está completo y lo que sigue. Cada paso enlaza a su pantalla. En el
widget, el paso actual también se marca con más fuerza (círculo morado ampliado y nombre en
píldora).

## M1-v1.12.1 (2026-10-06)

**«Mi Ruta» marca dónde estás aunque el paso esté hecho, y las píldoras ya no se cortan**

Desde v1.11.0 el widget habla de la pantalla abierta, pero la barra «Mi Ruta» solo
distinguía «hecho» de «pendiente»: un paso ya completo donde la persona estaba trabajando se
veía igual que los demás. Ahora lleva un halo y su nombre subrayado. Las píldoras de acción
rápida («¿Dónde voy?», «¿Qué hace este modo?», «Siguiente paso») bajan de línea en vez de
cortarse al borde de la ventana.

## M1-v1.12.0 (2026-10-06)

**Revisar el borrador de la evidencia con el Tutor antes de entregar**

Bajo el cuadro de evidencia del apoyo adaptativo hay un botón «Revisar mi borrador antes de
entregar». Manda lo escrito al chat con el Tutor, que ya tiene la consigna y sus criterios, y
le pide retroalimentación criterio por criterio con preguntas, sin reescribirlo. Es una
revisión informal: no entrega la evidencia, no cambia el estado del apoyo y no se registra
como revisión. La regla de autoría no cambia: el asistente guía, la evidencia la produce la
persona.

## M1-v1.11.6 (2026-10-06)

**El apoyo adaptativo dice dónde escribir la evidencia**

La consigna que genera la IA pedía redactar la respuesta «en este chat», pero la evidencia
solo se entrega en el cuadro que está bajo la actividad en el PDP: la persona no sabía dónde
escribir. Ahora el prompt de la propuesta indica que la respuesta va en ese cuadro y prohíbe
decir «en este chat», y sobre el cuadro hay una instrucción fija que lo dice (también para
los apoyos ya creados, cuya consigna conserva el texto anterior).

## M1-v1.11.5 (2026-10-06)

**La ayuda dentro del apoyo adaptativo abre al Tutor**

Los tres botones de ayuda del apoyo («¿Cómo la hago?», «Dame un ejemplo», «¿Qué evidencia
presento?») abrían al Coach. Ahora abren al Tutor, que ya recibe la consigna del apoyo en
curso y ayuda a comprenderla y a pensar cómo abordarla, sin producir la evidencia.

## M1-v1.11.4 (2026-10-06)

**El apoyo adaptativo ya no se pierde al pedirlo, y trae ayuda a mano**

El apoyo adaptativo se mostraba al pie de su meta, y al pedirlo la página recargaba arriba:
con varias metas, la persona no lo encontraba. Ahora, tras pedirlo, iniciarlo, entregar
evidencia o confirmar una propuesta, la página se desplaza hasta ese apoyo y lo resalta; la
meta lleva una etiqueta «Apoyo en curso ↓» que enlaza a él, y la guía del PDP lista los
apoyos en curso con un enlace a cada uno. Dentro del apoyo hay tres botones («¿Cómo la
hago?», «Dame un ejemplo», «¿Qué evidencia presento?») que abren al Coach con la consulta
ya escrita sobre esa actividad.

## M1-v1.11.3 (2026-10-06)

**El plan muestra cómo cambió cada brecha desde que se creó la meta**

Cada meta guardaba su brecha como texto fijo, así que al cambiar el diagnóstico el plan no
lo reflejaba. Ahora cada meta muestra «Brecha: En desarrollo → ahora: Funcional ▲ subió de
nivel» (se compara con la matriz más reciente, la de salida si existe), y la guía del PDP
avisa cuando el diagnóstico cambió en alguna meta, con un botón para pedirle al Coach que
revise el plan. Es información de apoyo, no una calificación. El nivel previo se lee del
texto de la meta (`pdp::gap_change()`); las metas escritas a mano sin nivel muestran solo
el nivel actual. Sin cambios de esquema.

## M1-v1.11.2 (2026-10-06)

**El número de cada meta se ve**

Cada meta del plan lleva su número en un círculo, cada grupo (en curso, postergadas,
completadas) muestra cuántas metas tiene, y las propuestas por revisar también van
numeradas («Meta 1», «Meta 2») con su contador.

## M1-v1.11.1 (2026-10-06)

**Las metas del plan se muestran en un orden que se puede seguir**

Las metas salían por orden de creación mezclando estados, así que cada meta nueva o
reactivada caía en cualquier lugar. Ahora van agrupadas: en curso, postergadas y
completadas; dentro de cada grupo, la de plazo más cercano primero (sin plazo, al final),
luego por dimensión y, a igualdad, por antigüedad. Cada meta lleva su número. Las
propuestas por revisar van agrupadas por dimensión. El orden es solo de presentación:
no cambia datos ni lo que recibe el Coach (`pdp::order_goals()`).

## M1-v1.11.0 (2026-10-06)

**El asistente sabe en qué pantalla estás y no se pierde entre el PDP y el resto de la ruta**

Un cliente reportó que, estando en su Plan Personal de Desarrollo, el asistente decía
"estás en el Proyecto Integrador". Pasaba porque «dónde estás» se calculaba como el
primer paso sin completar, y el PDP cuenta como completo apenas hay un plan validado,
aunque la persona siga trabajando ahí.

Ahora manda la pantalla abierta (`classes/journey.php`): el mensaje de bienvenida, la
barra «Mi Ruta» y el botón «Siguiente paso» dicen dónde estás y, aparte, lo que sigue;
un paso ya completo se marca «hecho» sin dejar de ser el lugar actual. El Tutor, el
Coach y el Evaluador reciben la pantalla abierta en su contexto, para no ubicar a la
persona en otro paso. Dentro del PDP hay una guía del paso (pedir propuestas, revisarlas,
validar el plan) con el primer pendiente marcado y un botón para preguntarle al Coach.

## M1-v1.10.1 (2026-09-29)

**Se registra el cierre del Tutor (`EVT-IA-T-U1-CLOSE`, `RU-TRZ-003`)**

Cerrar el widget no llegaba al servidor, así que el Anexo G §7.2 quedaba con un
evento sin registrar. Ahora el widget avisa con `navigator.sendBeacon` al cerrarse
(o al salir de la página) a `ajax_close.php`, que registra el cierre solo si hubo
consultas al Tutor después del último cierre: avisar de más no duplica.
Lleva los datos mínimos del anexo, sin texto de la persona: síntesis (intención y
etiquetas de concepto de la última consulta) y recurso recomendado. El siguiente
paso va vacío: el Tutor no lo guarda de forma estructurada.

## M1-v1.10.0 (2026-09-29)

**El Coach recibe la meta como el objeto del Anexo F §4, no como texto suelto**

El Anexo F define, para cada intervención sobre una meta, un objeto de datos con
la identificación técnica, el origen de la meta, su estado, el contexto
autorizado, los recursos fijos, el progreso y las reglas de privacidad, y
recomienda usarlo como schema de integración (`RU-COA-DATA-002`, `RU-COA-001`).
Hasta ahora el Coach sabía lo mismo, pero repartido en cuatro bloques de texto
armados por separado.

Ahora, con metas vigentes, todo eso llega en un solo objeto por meta
(`classes/coach_goal.php`), con las claves literales del documento. Reemplaza los
bloques de PDP, de apoyo en curso y de patrones del quiz; la matriz, el resultado
agregado del quiz y el estado del proyecto siguen llegando como antes. La
propuesta de apoyo adaptativo, que armaba su propio texto con los mismos datos,
también recibe el objeto.

El objeto se valida antes de viajar: si le falta una clave del documento, trae un
campo de identidad, o un texto lleva un correo o un RUT, se descarta y el Coach no
lo recibe. Los textos libres de la meta pasan siempre por el barrido de datos
personales, porque la persona puede haberlos editado.

Lo que el ejemplo del documento no muestra pero su tabla de campos mínimos sí
(actividad previa, feedback anterior, siguiente acción y decisiones) va bajo
`estado_meta`; lo que el plugin guarda de la meta y el documento no nombra, bajo
`detalle_plugin`. La prioridad de origen del Anexo G no se guarda y viaja en
`null`, en vez de inventarla.

Lo ejercita `cli/verificar_coach_meta.php` (67 casos).

## M1-v1.9.4 (2026-09-29)

**Un crédito agotado se le explicaba a la persona como "revisa tu conexión"**

Cuando el proveedor de IA respondía con un error que no fuera 503 o 429, el
asistente decía "No se pudo conectar con el asistente. Revisa tu conexión e
intenta de nuevo". Con un 402 (crédito agotado) o un 401/403 (credencial
inválida) eso manda a la persona a revisar un internet que funciona, cuando el
problema es del servicio y no lo puede resolver ella.

Ahora esos tres códigos se explican como lo que son —un problema del servicio,
no de la conexión— y llevan la ruta a soporte que pide RU-PRIV-005. Los demás
códigos conservan su mensaje, y 503 y 429 siguen sin mandar a soporte porque
pasan solos con esperar.

La decisión salió de `ajax.php` a `classes/service_error.php`, una función pura
que ejercita `cli/verificar_errores_servicio.php`.

## M1-v1.9.3 (2026-09-29)

**El panel de indicadores usaba media pantalla y dibujaba tendencias inexistentes**

La página declaraba el layout `standard` de Moodle, que encajona el contenido en
una columna angosta pensada para texto. Un panel de indicadores es una rejilla
de datos: con el layout `report` aprovecha el ancho completo.

Los gráficos semanales, además, se dibujaban con cualquier cantidad de dato
mayor que cero. Con actividad en una sola semana eso producía una línea plana a
lo largo de tres meses con un salto al final, que sugiere que se midió algo y
dio cero durante once semanas, cuando en realidad no había nada que medir.

Ahora, cuando la actividad ocurre en una sola semana, se muestra la tabla con
los números y se explica por qué todavía no hay tendencia. El gráfico aparece
cuando hay dos semanas con registros. El estado de "sin datos" previo no cambia.

## M1-v1.9.2 (2026-09-28)

**El panel mostraba `[[managekb_jobs_title]]` en vez de los textos**

Las diez cadenas agregadas en las versiones anteriores se escribieron solo en
`lang/es`. Moodle arma el conjunto de claves de un componente a partir del
archivo en inglés y encima aplica la traducción, así que una cadena que solo
existe en español no existe para Moodle: la interfaz la muestra en crudo,
entre dobles corchetes.

Las diez ya están en `lang/en`, y `cli/verificar_idiomas.php` compara ambos
archivos para que no vuelva a pasar. El fallo era silencioso —no aparece en el
log ni lo detecta `php -l`—, y por eso llegó a producción.

## M1-v1.9.1 (2026-09-28)

**Cuando el proveedor se niega a reproducir un documento, ahora se dice**

Al cargar el Manual EDECOMP, la extracción terminaba sin texto y el panel lo
reportaba como un PDF ilegible. No lo era: el proveedor respondió
`finishReason: RECITATION`, que es su negativa a reproducir textualmente
material publicado. Le ocurre a los manuales y guías oficiales, y no depende
del tamaño ni del tiempo de espera, así que volver a subirlos no sirve de nada.

Ese caso ahora se identifica y se explica por lo que es, para que nadie pierda
el tiempo intentando reparar un documento que está bien.

## M1-v1.9.0 (2026-09-28)

**Los documentos largos ya se pueden cargar**

Subir un anexo de más de cien páginas fallaba siempre. Esperar la respuesta de
la IA dentro del request web nunca podía funcionar: el modelo no envía nada
hasta terminar de procesar el documento entero, y el servidor web corta la
conexión mucho antes (60 segundos con la configuración por defecto de nginx).
Subir el tiempo de espera del plugin no alcanzaba, porque el que cortaba era el
servidor, no el plugin.

Ahora la carga y la extracción son dos cosas distintas. Al subir el PDF se
guarda y se responde de inmediato; la extracción del texto queda encolada como
tarea y la ejecuta el cron, donde no hay servidor web que corte. Ya no hay que
esperar con la ventana abierta.

El panel muestra los documentos en proceso aparte de los vigentes, con su
estado: en cola, o no se pudo procesar y por qué. Un documento en cola no
alimenta al asistente, y la versión anterior del recurso sigue vigente hasta
que la nueva termina bien — antes, una extracción fallida podía dejar al
recurso sin ninguna versión activa.

El control de `RU-KB-001` se mantiene en el nuevo camino: un documento con
claves de evaluación se rechaza y se explica cuál marca se encontró. Lo cubre
`cli/verificar_kb_carga.php`.

## M1-v1.8.2 (2026-09-28)

**Un documento largo se rechazaba como si estuviera dañado**

Al subir un PDF de muchas páginas, el panel respondía siempre "La IA no
devolvió texto. Es posible que el PDF no sea legible o tenga errores de
formato", con el detalle `transport_error`. El PDF no tenía nada malo: la
llamada al proveedor se cortaba a los 120 segundos exactos sin haber recibido
un solo byte, porque el modelo no envía nada hasta terminar de procesar el
documento completo, y cien páginas tardan más que eso.

El tiempo de espera de la extracción sube a 300 segundos y el límite de PHP a
600, y el aviso previo ya no promete "entre 10 y 60 segundos".

Además, ese caso ahora se explica por lo que es: se distingue el corte por
tiempo de espera de un PDF ilegible, para que nadie pierda la tarde intentando
reparar un documento que está perfecto.

## M1-v1.8.1 (2026-09-28)

**El panel de la base de conocimiento no dejaba ver el PDF original**

Al subir un documento, solo se guardaba el texto que la IA extraía para el
contexto del Tutor — el PDF original se descartaba después de procesarlo, así
que no había nada que abrir desde el listado de "Recursos cargados".

Ahora el PDF se guarda también (Moodle file storage, `kb_document`), y su
nombre en el listado es un enlace que lo abre en una pestaña nueva. Solo lo
puede recuperar quien tiene la capacidad de gestionar el KB, igual que la
página que lo lista. Los documentos migrados desde el flat-file legado, que
nunca tuvieron un PDF de origen, siguen mostrándose como texto simple.

## M1-v1.8.0 (2026-09-26)

**Cada paso empuja al siguiente**

Terminar un paso y no saber qué sigue es donde la gente se detiene. Validabas
el plan y la página no te llevaba a ninguna parte.

Ahora, al completar un paso, aparece una tarjeta que nombra lo hecho, explica
en qué consiste lo que viene y lleva ahí con un botón: "Tu plan está validado →
Ir al proyecto integrador". La tarjeta apunta siempre al primer paso pendiente,
así que quien se saltó algo vuelve a él en vez de avanzar con un hueco.

Cuando los cinco están hechos, la tarjeta cambia por el aviso de recorrido
completo, en vez de dejar la página muda.

## M1-v1.7.5 (2026-09-26)

**El widget mostraba un avance distinto del real en las páginas del sitio**

`SITEID` llega como la cadena `'1'`, así que la comparación estricta
`$courseid === SITEID` nunca se cumplía. Fuera de un curso, el widget tomaba el
curso 1 (el sitio) en vez del recorrido general, con dos consecuencias:

- El mapa "Mi Ruta" mostraba un avance que no correspondía: 20% mientras la
  página del plan decía "validado · versión 2".
- Lo que la persona hacía desde esas páginas quedaba guardado con `courseid=1`,
  separado de su recorrido general.

Corregido, y migradas las filas afectadas: 2 perfiles, 49 respuestas de
diagnóstico, 2 planes, 1 proyecto, 1 cierre, 28 mensajes, 30 interacciones, 67
trazas, 3 matrices del Coach y 1 apoyo adaptativo pasan del curso 1 al recorrido
general. Nadie tenía datos en ambos lugares, así que no hubo que mezclar nada.

## M1-v1.7.4 (2026-09-26)

**Las acciones que llaman al modelo avisan que están trabajando**

Preparar la matriz de desarrollo, pedir metas al Coach, proponer un apoyo,
revisar una evidencia y entregar el proyecto tardan varios segundos. La página
quedaba igual, parecía colgada, y quien pulsaba de nuevo disparaba la acción dos
veces.

Ahora el botón se deshabilita, muestra un indicador y dice qué está pasando
("El Coach está leyendo tu diagnóstico..."). Si pasan 8 segundos, aparece debajo
una línea que explica en qué sigue trabajando y cuánto puede tardar.

## M1-v1.7.3 (2026-09-26)

**Los botones que abren el asistente con una consulta no hacían nada**

- `window.chatbotAsk` se invocaba en cinco lugares pero **nunca estuvo
  definida**. Afectaba a "Consultar concepto" de cada ítem del diagnóstico, a
  "Consultar al Asistente" y a los tres atajos del mapa de ruta. Ahora existe:
  cambia de modo si hace falta, abre la ventana, escribe la consulta y la envía.
- El botón "Consultar concepto" además tenía el HTML roto: el enunciado se
  interpolaba con comillas dobles dentro de un atributo con comillas dobles, así
  que el atributo se cerraba antes de tiempo y el navegador descartaba el
  manejador. El enunciado viaja ahora en `data-enunciado`, escapado.

Se agregan casos que impiden la reaparición: que `chatbotAsk` exista y que
ninguna página del plugin interpole contenido variable dentro de un `onclick`.

## M1-v1.7.2 (2026-09-26)

**Las cuentas de administración también consienten**

`has_consent` daba por consentida cualquier cuenta de administración. Eso
contradice `RU-CONS-002`: sus consultas viajan al mismo proveedor de IA que las
de cualquier persona, así que también deben aceptar las condiciones. De paso,
su recorrido nunca partía de cero, lo que confundía las pruebas: el mapa "Mi
Ruta" mostraba el paso del perfil hecho sin haberlo hecho.

Quien administre el sitio y quiera usar el asistente acepta las condiciones una
vez, como todo el mundo.

**Preparar cursos**: `cli/preparar_curso.php` acepta `--criterios`, que registra
los cinco pasos como criterios de finalización del curso. Sin ellos Moodle no
calcula progreso y la barra del curso queda vacía aunque los pasos estén
completos.

## M1-v1.7.1 (2026-09-26)

**Tres requisitos parciales, cerrados**

- **El consentimiento vale para lo que se declaró** (`RU-CONS-002`). Cada
  aceptación queda sellada con la versión de lo que se le mostró a la persona.
  Si la institución cambia el proveedor, la región, la conservación o el canal
  de derechos, ese sello deja de coincidir y se vuelve a pedir, explicando por
  qué. Los consentimientos anteriores al versionado no llevan sello y se
  respetan como vigentes: invalidarlos en masa, sin que nadie hubiera cambiado
  la declaración, sería un perjuicio sin fundamento.
- **Con qué material se respondió** (`RU-PRIV-006`). Cada interacción guarda la
  versión del recurso citado y una huella del conjunto de la base de
  conocimiento, para poder reconstruir sobre qué texto se construyó la
  respuesta.
- **Registro estructurado de la intervención del Coach** (`RU-ADAPT-007`). Cada
  revisión de evidencia deja el registro del Anexo F §10 en su propia columna,
  con versiones de plan, prompt, base de conocimiento, consentimiento y
  retención, los cinco campos del feedback, la propuesta y la decisión de la
  persona. Lleva la síntesis de la evidencia, nunca la transcripción.

`build_record` no consulta la base: recibe el contexto ya recogido, así que se
verifica sin arrancar Moodle, como el resto de las funciones puras del plugin.

Verificador nuevo: `cli/verificar_versionado.php`. El total sube a 394 casos.

## M1-v1.7.0 (2026-09-26)

**El asistente y el curso dejan de ser dos mundos**

El Módulo 1 se vivía en dos lugares que no se hablaban: el curso, con su
narrativa y su ruta formativa, y el asistente, donde la persona hace su perfil,
su diagnóstico, su plan, su proyecto y su cierre. El curso no sabía nada de eso:
su barra de progreso no avanzaba, las restricciones de acceso no se desbloqueaban
y los informes de finalización mostraban un recorrido vacío.

- **Las páginas del recorrido se abren dentro del curso.** Con su menú, su índice
  lateral y su barra de progreso. Antes se abrían fuera, y el widget del asistente
  calculaba el avance del sitio mientras la página usaba el del curso: dos cifras
  distintas en la misma pantalla.
- **Un paso del curso por cada paso del recorrido.** Una actividad reconocida por
  su código (`M1-PASO-PERFIL` y siguientes) que enlaza a la página del asistente y
  **se marca sola** cuando el paso está hecho de verdad.
- **La verdad vive en el asistente.** Si alguien marca un paso a mano sin haberlo
  hecho, el puente lo revierte. Si completó pasos antes de que existiera el
  puente, al entrar al curso quedan al día.
- **Vuelta al curso** desde cada página del recorrido.
- **Herramienta de preparación** (`cli/preparar_curso.php`): crea los cinco pasos
  en las secciones que se le indiquen, opcionalmente encadenados, y con `--simular`
  muestra lo que haría sin escribir nada. Es idempotente.

Sin actividades `M1-PASO-*` en el curso, el puente no hace nada y el asistente
funciona igual que siempre: un curso que no las tenga no cambia en absoluto.

Verificador nuevo: `cli/verificar_puente.php`.

## M1-v1.6.3 (2026-09-26)

**Los 25 códigos de evento del Anexo G, homologados**

El plugin registraba 15 de los 25 códigos que define el Anexo G §4. Faltaban los
nueve del recorrido por los recursos fijos, más el cierre del Tutor. Ahora se
emiten escuchando los eventos que Moodle ya dispara:

| Código del Anexo G | Se emite cuando |
|---|---|
| `EVT-U[n]-LF-VIEW` · `CA-VIEW` · `ER-VIEW` | La persona abre el recurso |
| `EVT-U[n]-LF-COMPLETE` · `CA-COMPLETE` · `ER-COMPLETE` | La actividad pasa a completada |
| `EVT-U[n]-QF-START` | Inicia un intento del quiz |
| `EVT-U[n]-QF-REVIEW` | Consulta la retroalimentación del intento |
| `EVT-U[n]-QF-COMPLETE` | El quiz queda completado |

La actividad se reconoce por su **idnumber** (`U1-LF-01` y similares), no por su
nombre: una actividad sin código no genera registros, que es justo lo que evita
ensuciar los indicadores con actividades ajenas al módulo.

Sigue sin emitirse `EVT-IA-T-U1-CLOSE`: cerrar la ventana del asistente no llega
al servidor. Es el único desvío declarado del catálogo.

## M1-v1.6.2 (2026-09-25)

**El panel muestra el registro, no solo sus indicadores**

- **Catálogo de eventos.** Cada código del Anexo G con su total, agrupado por
  familia (Tutor, Coach, PDP, sistema). El §11 ya daba indicadores derivados;
  faltaba la capa de abajo, que es la que sirve para auditar: qué se registró y
  cuántas veces.
- **Respuestas del quiz por subdimensión.** `local_chatbot_quiz_pattern` se
  llenaba desde la v1.6.0 y ninguna pantalla la leía.
- **Salud del servicio.** Llamadas correctas, con error y bloqueadas, tiempo de
  respuesta por modo y texto procesado. Sin esto, una degradación del proveedor
  solo se notaba porque alguien reclamaba.

**Correcciones de textos que prometían algo distinto de lo que ocurre**

- El consentimiento afirmaba que el historial "viaja cifrado". El plugin no
  cifra y el sitio aún no tiene HTTPS: ahora dice que solo la propia persona
  puede leerlo desde su cuenta. **Pendiente real: habilitar HTTPS.**
- El aviso del proyecto integrador pedía "al menos una meta vigente"; la
  condición que evalúa el código es el plan validado.
- En la barra de decisión del chat, el botón decía "Guardar con mis cambios",
  pero ahí no hay formulario que editar: ahora dice "Modificar".
- El título del botón de borrar la conversación estaba sin tilde y sin traducir.

**Entrada al recorrido**

- El enlace "Mi Módulo 1" ya existía como texto, pero ningún menú lo usaba: la
  única puerta era el widget. Se agrega a la navegación para quien tenga la
  capacidad `local/chatbot:use`.

## M1-v1.6.0 (2026-09-21)

**Trazabilidad del Anexo G**

- **Registro del Tutor (Anexo E §11).** Cada interacción guarda su código
  (`IA-T-U1-000001`), el recurso desde el que se abrió el asistente (el widget
  envía la actividad actual), las etiquetas de concepto de la consulta, las
  fuentes que citó la respuesta y si se aplicó la regla del quiz. Nunca el texto
  de la persona.
- **Catálogo de eventos (§7).** Se registra en `local_chatbot_trace` y en el log
  de Moodle (`\local_chatbot\event\trace_recorded`):
  - Tutor: OPEN, CONSULT, QUIZ-GUARD, TRANSFER, COACH-REF.
  - Coach: OPEN, PROPOSE, DECISION, EVIDENCE, VERIFY, UPDATE-PROPOSE,
    UPDATE-DECISION, GOAL-CLOSE-PROPOSE y GOAL-CLOSE-CONFIRM.
  - Además: decisiones y consulta del historial del PDP, incidencias técnicas y
    los eventos de calidad IA.
  - CLOSE del Tutor no se registra: cerrar el widget no llega al servidor.
- **Códigos (§2.1).** `EV-U1-…`, `VI-U1-…`, `PDP-UPD-…` y `U1-D1-AA-…`.
- **Patrones del quiz (§5.1, §8.3).** Un observador de `attempt_graded` guarda el
  resultado por pregunta, identificada por su idnumber (`U1-QF-01-P04`). Las
  reglas de activación llegan al Coach como evidencia complementaria, solo
  después de un intento enviado. Se escucha `attempt_graded` porque en Moodle 5
  el envío y la calificación van separados.
- **Indicadores (§11).** Tutoría, desarrollo adaptativo y PDP, y coherencia y
  calidad IA en el tablero de indicadores. Incluyen recursos inventados por la
  IA y cambios sin confirmación (que debe ser 0).

Nuevo verificador: `cli/verificar_trazabilidad.php`.

## M1-v1.5.0 (2026-09-21)

**Prompts operativos de los Anexos E y F**

- **Tutor: Anexo E §10.** Se agregan las fuentes y su jerarquía (§3), las
  definiciones operativas (§4), la transferencia sectorial pidiendo
  antecedentes (§5.3), la secuencia de respuesta (§6.1) y los patrones de error
  (§8).
- **Coach: Anexo F §9.** Se agregan las metas tipo (§2), la plantilla de
  propuesta (§5.3), los apoyos por nivel de orientación (§6) y los estados de
  meta (§8). Se mantienen las reglas de la matriz de Doc 3.
- **Carga segura.** Viven en `classes/operative_prompts.php` y se cargan como
  versión nueva solo donde nadie editó el prompt desde la interfaz.
- **Plantilla de propuesta (RU-COA-010).** La propuesta de apoyo adaptativo se
  arma en código con los nueve elementos del Anexo F §5.3. Los criterios de
  revisión quedan entre 2 y 4, tomados de los configurados, y el recurso previo
  se resuelve contra el catálogo.

## M1-v1.4.0 (2026-09-21)

Tres requisitos del SPEC v5 que la prueba automática dejó abiertos.

**Feedback de cinco campos (RU-GEN-003, RU-ADAPT-007)**

La revisión de una evidencia tiene ahora el formato de Doc 5 §9.3 y Anexo F §7.1:
fortaleza observada, aspecto a profundizar, por qué importa, siguiente acción
sugerida y propuesta de actualización de la meta. Siempre cierra pidiendo una
decisión a la persona. El tipo de propuesta (`profundizar`, `registrar_avance`,
`actualizar_meta` o `proponer_cierre`) se deriva del estado de la revisión y no
lo decide el modelo. Los cinco campos se guardan en columnas propias de
`local_chatbot_adapt_review` y salen en el registro estructurado. Las claves
anteriores del modelo siguen aceptándose.

**Los 12 estados de meta (RU-ADAPT-006)**

`pdp::goal_state_v5()` traduce lo que ya se guarda (la decisión de la persona,
el plan validado, el último apoyo adaptativo y las propuestas pendientes) al
vocabulario del SPEC v5: propuesta, activa, en desarrollo, evidencia
presentada, evidencia revisada por IA, requiere profundización, avance
registrado, en revisión, postergada, propuesta de cierre, cerrada y rechazada.
Es una capa derivada, no una columna nueva: los planes existentes se muestran
con los 12 estados sin migrar datos y sin cambiar la lógica de decisión. El PDP
y el contexto del Coach usan este vocabulario.

**Datos de terceros detectados sin modelo (RU-PRIV-008)**

RUT, teléfonos y correos en una evidencia se detectan antes de llamar al
modelo, así que no viajan al proveedor. La evidencia no se registra y se pide
una versión anonimizada. Antes el rechazo dependía del juicio del modelo, y en
la re-prueba una evidencia con nombre, RUT y teléfono pasó sin aviso.

Verificadores: `verificar_apoyos.php` suma los casos del formato v5, de los
datos de terceros y de los 12 estados.

## M1-v1.3.1 (2026-09-21)

Correcciones que salieron de la prueba automática del flujo completo contra el
SPEC v5 (`docs/RESULTADOS_PRUEBAS_AUTOMATICAS.md` del repositorio del proyecto).

**Integridad del cuestionario (RU-TUT-007, RU-KB-001)**

El Tutor nunca decía la letra, pero dejaba la alternativa correcta deducible:
citaba las alternativas y guiaba el descarte. Y con el primer intento enviado,
`quiz_guard_clause` le avisaba al modelo que podía "explicar los contenidos
evaluados con mayor detalle", aunque quedara un segundo intento. Ahora
`assistant::quiz_key_state()` distingue cuatro estados por cuestionario: sin
intentos, intento en curso, entre intentos y clave liberada. Se considera
liberada solo cuando la configuración de revisión de Moodle muestra la
respuesta correcta o no quedan intentos. Mientras no lo esté, el prompt prohíbe
indicar, descartar, calificar o comparar alternativas, reescribir la pregunta y
resolver su razonamiento.

`kb_store::add_document()` rechaza documentos con marcas de clave
("Alternativa correcta: C", "Clave: B", "SOLO CONFIGURACIÓN"), y la pantalla de
la base de conocimiento explica por qué no lo incorporó. El Tutor recibe la base
completa en su contexto, así que una clave que entra ahí puede salir.

Nuevo verificador: `cli/verificar_integridad_quiz.php`.

**Lo que el asistente dice sobre los datos (RU-PRIV-009, RU-PRIV-010)**

Sin instrucciones, el asistente afirmaba que solo se guardaban resúmenes y que
no se almacenaban nombres. Ahora recibe una cláusula con lo que realmente se
registra: el historial completo por el plazo de retención configurado, el
registro estructurado sin texto, la síntesis de evidencias y el seudónimo hacia
el proveedor. También indica el canal de derechos si está configurado, y si no,
que aún no está publicado.

**Coach**

- Ante "cierra mi meta" sin evidencia revisada, ya no ofrece el cierre: explica
  que se requiere evidencia y ofrece una actividad breve, postergar o rechazar
  (RU-COA-016).
- Las metas se leían sin preposición ("…manuales de procedimientos talleres
  presenciales"): `compose_goal()` antepone "en" cuando el contexto no trae
  conector. También corrige "disenar" → "diseñar", que el modelo copiaba del
  propio prompt.
- No se piden ni se guardan microcápsulas (RU-COA-003 v5).
- El catálogo de apoyos ya no incluye etiquetas ni el banco de preguntas.
- El mensaje ante evidencia con datos de terceros pide una versión anonimizada,
  en vez del aviso genérico de rechazo (RU-PRIV-008).

**Tutor**

Cuando la persona quiere trabajar una meta del PDP, el Tutor da una orientación
breve y la dirige explícitamente al Coach (RU-GEN-006).

**Historial del chat**

El asistente a veces volvía a responder la pregunta anterior. El historial se
filtraba por segundo (`timecreated <`): si la persona escribía en el mismo
segundo en que llegó la respuesta, esa respuesta quedaba fuera. Ahora se filtra
por `id`.

## M1-v1.3.0 (2026-09-15)

**Los indicadores dejan de estar escondidos**

El panel de indicadores solo se alcanzaba desde Administración del sitio >
Plugins > Plugins locales, o abriendo el asistente y su cajón de perfiles. Las
dos rutas exigían ser administrador del sitio, pese a que la capability
`local/chatbot:viewanalytics` está pensada para managers. Ahora hay un botón
flotante permanente, abajo a la izquierda, que lo ve cualquiera con esa
capability y en cualquier página. No amplía quién puede ver los datos: solo
acorta el camino.

**El panel pasa a ser un tablero**

`indicadores.php` usaba el layout de administración, así que se leía como una
pantalla de configuración de Moodle, con las pestañas General / Usuarios /
Cursos encima. Ahora tiene encabezado propio, cuatro indicadores clave arriba y
tarjetas en grilla. Cada tarjeta dice qué mide y, cuando no hay datos, cuándo
van a aparecer, en vez de un "no hay datos suficientes" sin salida.

Los gráficos se dibujan en HTML y SVG, sin librerías: cada uno lleva su valor
escrito junto a la marca o en una tabla desplegable, y el tooltip solo
complementa. La paleta se validó para daltonismo y contraste sobre fondo
blanco. Los niveles de brecha van en una rampa azul y no en rojo/verde: la
gobernanza del módulo pide evitar clasificaciones estigmatizantes, y "prioridad
alta" en rojo lo sería.

**Dos indicadores nuevos, semana a semana**

Todas las tablas del plugin guardan `timecreated` y nadie lo estaba usando. Se
agregan `analytics::usage_timeline()` y `analytics::route_timeline()`: las
interacciones por modo funcional y las personas acumuladas en cada hito del
recorrido, en las últimas doce semanas. Responden si el módulo se está usando
*ahora*, que es lo que ningún indicador contestaba. El último valor de cada
línea del recorrido coincide con el embudo.

**Correcciones de indicadores que perdían datos**

- Las metas **postergadas** no se contaban en `pdp_goal_outcomes()`:
  desaparecían del indicador y los totales no cuadraban con los PDP.
- `interactions_by_mode()` solo devolvía aceptadas y descartadas. Ahora también
  modificadas, postergadas y sin respuesta, así la suma da el total.
- El filtro "Todo el sitio" nunca sumó todos los cursos: filtra `courseid = 0`,
  o sea el recorrido hecho fuera de un curso. Ahora se llama "Recorrido general
  (sin curso)".

Las claves que ya consumía `suite_export` no cambian; las nuevas se agregan al
final.

**Verificación**

```bash
php cli/verificar_matriz_acceso.php
php cli/verificar_guardrails.php
php cli/verificar_calculo.php
php cli/verificar_coach.php
php cli/verificar_apoyos.php
```

Además, el tablero se generó con datos reales y con datos de prueba, revisando
que no queden avisos de PHP ni cadenas sin traducir, en escritorio y en
teléfono.

**Antes de instalar**

Esta versión agrega cadenas de idioma y CSS: hay que **purgar las cachés**
después de actualizar, o los textos nuevos aparecen como `[[nombre_cadena]]`.
No hay cambios en la base de datos.

**Pendiente conocido**

`lib.php` usa `isset($PAGE->url)` en dos puntos del widget del asistente
(detección del modo según la página y etapa del diagnóstico). `url` es una
propiedad mágica de `moodle_page`, que define `__get` pero no `__isset`, así que
esa condición siempre es falsa: el asistente nunca cambia solo a Coach o
Evaluador según la página. Se corrigió en el botón nuevo, no en el widget,
porque cambia el comportamiento del asistente para las personas participantes y
corresponde probarlo aparte.

## M1-v1.2.0 (2026-09-11)

**El plugin se alinea a la matriz RU/RS/EARS v4 (Doc 3 y Doc 5)**

La matriz pasó de 42 a 68 requisitos. Incorporó dos documentos del cliente
que antes no estaban —la Matriz Individual de Brechas (Doc 3) y la Matriz de
Diseño del Itinerario Base (Doc 5)— y una sección de requisitos no funcionales
que el propio spec marca como recomendaciones pendientes de validar con el
cliente. El cruce completo está en `docs/TRAZABILIDAD_RU.md`: 61 cumplidos, 6
parciales con el límite dicho y 1 bloqueado por contenido que no se entregó.

**Tres decisiones de M1-v1.1.0 se reemplazaron, no se complementaron**

Eran fieles a la matriz v2 y la v4 las contradice:

- **La derivación a soporte humano.** El prompt mandaba derivar "una
  incertidumbre metodológica relevante". Doc 5 §13.3 prohíbe exactamente eso:
  las dudas conceptuales y metodológicas las resuelve el asistente, y el
  soporte humano queda para incidencias técnicas. Derivarlas convierte al
  soporte técnico en tutoría por otro canal. La cláusula ahora distingue tres
  caminos —resolver, redirigir lo ajeno al módulo, derivar lo técnico— y la
  inyecta el código en todos los modos. De paso, ante una falla técnica del
  proveedor la persona recibe la ruta de soporte, no solo "intenta de nuevo".
- **Los niveles de orientación.** Eran tres, con cortes en tercios de la
  escala, porque v2 no fijaba cortes y había que elegir alguno. Doc 3 fija
  cuatro —Prioridad alta, En desarrollo, Funcional, Consolidado— con cortes en
  2,25, 3,25 y 4,25. Se transcribieron tal cual. **La clasificación de las
  personas cambia con esta versión**: una dimensión con compuesto 2,30 pasa de
  "brecha prioritaria" a "en desarrollo".
- **La primera salida del Coach.** Imponía los cinco campos genéricos. Doc 3
  §9.1 define una plantilla propia —encabezado, síntesis, tabla por ámbito,
  hasta tres prioridades y una pregunta de cierre— y ahora la plantilla es
  código: el modelo redacta celdas en JSON y el servidor arma la estructura.

**El Coach recibe un objeto de datos, no bloques de texto (RU-COA-DATA-001)**

`coach_context` arma el contrato de Doc 3 §10.1 con sus claves literales:
completitud, estado de la matriz, discrepancias, omisiones, catálogo de apoyos
activos. Es más estrecho que antes —la experiencia declarada ya no llega al
Coach, porque RU-COA-001 no la autoriza— y la matriz de acceso lo expresa como
alcance `'contract'`, no como un condicional aparte.

Con el catálogo se cierra, además, un límite que `CUMPLIMIENTO.md` venía
declarando: el Coach nombraba actividades desde su propio conocimiento y podía
nombrar una que no existiera. Ahora solo puede nombrar lo que está en el curso,
y un nombre fuera del catálogo se descarta en código antes de guardarse.

**Reglas de Doc 3 aplicadas en código, no pedidas en el prompt**

- *Completitud* (RU-COA-COMPLET-001): una dimensión con menos del 80% de ítems
  declarativos o con algún situacional sin responder es preliminar. Se marca en
  pantalla, no genera metas, y si hay dos o más el tope baja a una prioridad.
- *Priorización* (RU-COA-PRIOR-002): menor compuesto y discrepancia relevante
  se calculan; los criterios que requieren leer texto libre quedan al Coach,
  que recibe la lista ya ordenada.
- *Forma de la meta* (RU-COA-PDP-FLOW-001): verbo + capacidad + contexto, con
  evidencia y **plazo**, un campo nuevo. El plan ya no se activa con metas
  incompletas: `pdp::validate()` dice qué le falta a cada una, y
  `has_active_plan()` exige plan validado.

**Motor de apoyos adaptativos (RU-ADAPT-001 a 007)**

Subsistema nuevo. A partir de una meta aceptada, el asistente propone una
microactividad individual, recibe la evidencia en texto o PDF, la revisa
contra criterios formativos configurados por dimensión y propone continuar,
profundizar, actualizar o cerrar la meta. Tres garantías de diseño:

- Ningún apoyo crea una actividad de Moodle. Es una propiedad estructural: el
  código capaz de hacerlo no existe, y un verificador lo comprueba.
- El estado es vocabulario controlado y las transiciones son una tabla. El
  modelo propone un estado; el código decide si lo acepta. Ante una respuesta
  ambigua elige *requiere profundización*, porque registrar un avance que no
  ocurrió es peor que pedir una evidencia más.
- Nada toca el PDP sin la persona. Actualizar o cerrar una meta queda pendiente
  hasta que ella confirma, y pasa por el historial del plan.

Se guarda una síntesis de cada evidencia, nunca el texto ni el archivo. Una
evidencia ofensiva, con datos de terceros o que intenta explotar el sistema se
rechaza sin entrar al registro (`GR-12`).

**Seguridad (sección 10 del spec, pendiente de validar con el cliente)**

Los PDF adjuntos ahora llegan al modelo precedidos de una marca que los declara
material a evaluar, igual que el texto de la persona. Las solicitudes ajenas al
módulo se redirigen. Nuevas reglas de guardrail para calificación global,
etiquetas de aptitud ("eres apta") y juicios absolutos ("no sabes").

**Otros cambios**

- Tiempo disponible en el perfil: RU-COA-001 lo lista como dato autorizado del
  Coach y el perfil nunca lo preguntaba.
- Los prompts que ninguna persona editó se actualizan a la versión vigente
  (`seeder::refresh_system_prompts()`), con versión nueva y la anterior
  conservada. **Consecuencia que conviene saber:** las mejoras de prompt de
  M1-v1.1.0 nunca habían llegado a las instalaciones existentes, porque la
  carga inicial solo agrega lo que falta. Llegan con esta versión.
- Corrige que el promedio de grupo en `indicadores.php` se mostraba "/ 4"
  desde que la escala pasó a 1-5.

**Verificación**

```bash
php cli/verificar_matriz_acceso.php   # 44 celdas
php cli/verificar_guardrails.php      # 26 casos
php cli/verificar_calculo.php         # 42 casos
php cli/verificar_coach.php           # 23 casos (nuevo)
php cli/verificar_apoyos.php          # 39 casos (nuevo)
```

Además, 62 comprobaciones de los flujos contra la base de datos de la
instalación local, con un usuario de prueba y sin llamar al proveedor de IA.

**Antes de instalar**

- Doc 3 trae subdimensiones que el instrumento cargado no tiene. Hasta cargarlas,
  `RU-COA-SUBDIM-001` no se puede cumplir.
- Los criterios formativos por dimensión son contenido base genérico: hay que
  revisarlos en `instrumento.php` antes del pilotaje, porque contra ellos se
  revisan las evidencias.
- Un plan que ya estaba validado sigue activo aunque sus metas no tengan plazo.
  Los planes nuevos no se activan sin plazos.


## M1-v1.1.0 (2026-09-10)

**El plugin se cruza contra la matriz RU/RS/EARS, no solo contra la ERTF**

Llegó `Spec_Asistente_IA_para_IDE.md`, derivado de la matriz de requisitos
`RU/RS/EARS` v2. Es la primera vez que el asistente tiene requisitos con
identificador estable y caso de prueba en Gherkin, así que se pudo cruzar
requisito por requisito en vez de sección por sección. El resultado del cruce
está en `docs/TRAZABILIDAD_RU.md`: 42 requisitos, 40 cubiertos y 2 parciales
con el límite declarado.

Aparecieron siete desvíos reales. Todos están cerrados en esta versión.

**1. No existía la fase de diagnóstico (RU-DIAG-001 a 004)**

Mientras la persona respondía el instrumento, el asistente operaba con las
reglas del modo que tuviera elegido. Podía interpretarle respuestas, insinuar
alternativas o adelantarle cómo iba quedando el perfil. La especificación es
clara en que esa fase "no es un modo con interfaz propia, pero tiene reglas de
conducta propias y muy estrictas", y la razón importa: si el asistente orienta
la autoevaluación, el perfil deja de medir la práctica de la persona y pasa a
medir la sugerencia del asistente. Todo lo que viene después —el PDP, el
proyecto, el contraste de salida— se apoya en esa línea base.

Ahora existe `assistant::PHASE_DIAGNOSTICO`, con las tres capas:

- **Contexto:** su propia fila en `ACCESS_MATRIX`, la única enteramente en
  `false`. No ve ni siquiera los recursos internos del módulo, porque un
  ejemplo tomado de la lectura de una unidad puede orientar la respuesta de un
  ítem.
- **Prompt:** versionado como los demás, más una cláusula que inyecta el código
  y que no se puede editar desde la interfaz.
- **Guardrail:** `GR-11`, que bloquea la respuesta.

La fase la resuelve el servidor (`resolve_phase()`). La página declara desde
dónde se conversa, pero eso solo puede endurecer las reglas: el servidor
comprueba contra la base de datos antes de hacerle caso.

**2. El puntaje compuesto de orientación no existía (RU-CALC-001)**

El diagnóstico era solo autodeclaración promediada. El requisito pide ponderar
70% la práctica declarada y 30% la resolución de ítems situacionales, porque la
autodeclaración sola es frágil: se responde lo deseable, no lo habitual.

Consecuencias, que no son menores:

- **La escala pasó de 1–4 a 1–5.** El componente situacional se define en 1 a 5,
  y ponderar dos números en escalas distintas da un resultado sin significado.
  Las respuestas anteriores se reescalan linealmente en el upgrade. **El
  redondeo a entero pierde los valores intermedios exactos:** 3 en la escala
  vieja queda en 4, y ningún registro migrado queda en 3. Por eso, de aquí en
  adelante, cada respuesta deja registrado con qué tope de escala se dio.
- **Los cortes de nivel ahora son tercios del recorrido de la escala**, no
  números sueltos. Valían 2,0 y 3,0; ahora valen 2,33 y 3,67. La clasificación
  de una persona no cambia por la migración, que era el punto.
- **Aparecieron los ítems situacionales:** `kind`, `options` y `correctoption`.
  La respuesta correcta nunca viaja al navegador ni al modelo; el acierto se
  resuelve en el servidor.

`composite_score()` es función pura, como pide el requisito, y se verifica en
`cli/verificar_calculo.php` sin base de datos ni modelo.

**3. El Coach proponía hasta cuatro prioridades (RU-COA-003)**

El requisito fija el máximo en tres. El prompt pedía "entre 2 y 4". Ahora el
tope es `pdp::MAX_PRIORIDADES` y se aplica **recortando la respuesta del
modelo**, no solo pidiéndoselo: más de tres frentes abiertos a la vez es
justamente lo que el módulo quiere evitarle a una persona que además trabaja.

Cada prioridad además debía asociarse a una unidad, un recurso, una
microcápsula, una actividad y una evidencia. Faltaban los cuatro primeros: son
columnas nuevas de `local_chatbot_pdp_goal`.

**4. No se podía postergar una recomendación (RU-COA-004)**

Las decisiones eran aceptar, modificar y rechazar. El requisito enumera cuatro,
y postergar no es rechazar a medias: la meta sigue viva y el Coach la ve como
candidata a retomar cuando cambie el tiempo disponible o la evidencia. Existe
como `GOAL_POSTERGADO`, como botón en el PDP y en la barra de decisión del
widget, y entra al contexto del Coach marcada como vigente.

**5. El consentimiento no era informado del todo (RU-CONS-004)**

Decía "un proveedor externo de IA", sin nombrarlo, sin región de procesamiento,
sin plazo de conservación y sin canal para ejercer derechos. Los cuatro se
configuran ahora por sitio y se muestran literalmente antes de aceptar. Lo que
el sitio todavía no declaró aparece en rojo como pendiente en vez de omitirse
en silencio, y `profile::disclosure_is_complete()` permite comprobarlo antes de
la puesta en producción.

De paso, `message_retention_months` pasó a ser un ajuste real: la tarea de
purga ya lo leía, pero no había dónde configurarlo.

**6. El "tipo de consulta" eran los primeros 100 caracteres del mensaje (RU-PRIV-004)**

Eso no es un tipo: es una copia parcial del texto de la persona dentro de la
tabla de auditoría, que es la que más gente puede leer para calcular
indicadores. Ahora `interaction::classify_intent()` devuelve una etiqueta
cerrada. Es un clasificador por palabras clave, no comprensión semántica:
acierta en la formulación frecuente y cae en `otro` cuando no reconoce el caso.
Se resolvió así a propósito, porque una segunda llamada al modelo para
etiquetar la primera volvería a enviar el texto que este cambio existe para no
guardar.

**7. El formato de cinco campos solo regía para el Evaluador (RU-GEN-003)**

El requisito lo exige para Coach y Evaluador. Ahora está en ambos prompts v1.

**El producto pasa a llamarse Asistente IA**

Por decisión de la contraparte, que pidió un nombre más simple. Reemplaza a
*Brújula Formativa*, adoptado en M1-v1.0.0.

El argumento de aquel nombre —una brújula orienta y quien camina decide, que es
lo que GR-05 y el flujo del PDP obligan— sigue siendo cierto sobre el
comportamiento del asistente. Lo que cambia es que el nombre ya no lo anuncia:
la garantía vive en el código y se verifica en `cli/verificar_guardrails.php`,
no en la marca. Queda escrito en `docs/DECISIONES.md`, DEC-03, para que dentro
de un año se entienda por qué el producto no se llama de un modo que comunique
esa restricción.

**El componente interno sigue siendo `local_chatbot`.** El cambio fueron dos
cadenas de idioma por idioma más las menciones en documentación: ninguna línea
de lógica, ninguna tabla, ninguna URL. Es exactamente la propiedad que DEC-03
buscaba conservar, y la razón por la que renombrar el producto es barato y
renombrar el componente no lo es.

**Verificación**

Tres scripts, ninguno requiere base de datos ni bootstrap de Moodle:

```bash
php cli/verificar_matriz_acceso.php   # 36 celdas, 0 desvíos
php cli/verificar_guardrails.php      # 20 casos,  0 fallidos
php cli/verificar_calculo.php         # 18 casos,  0 fallidos
```

**Antes de instalar esta versión**

El upgrade reescala respuestas de diagnóstico existentes. Si hay datos de
pilotaje que no se puedan perder, respaldar `local_chatbot_diag_response`
primero. Y los cinco ítems situacionales que se cargan son contenido base
genérico: hay que reemplazarlos por los del pilotaje real antes de producción.


## M1-v1.0.0 (2026-09-09)

**Nombre de producto y esquema de versiones**

El plugin pasa a llamarse **Brújula Formativa**. El nombre no es cosmético: una
brújula orienta y quien camina decide, que es la restricción que la ERTF §8.4
le impone al asistente en GR-05 —ninguna recomendación puede presentarse como
obligatoria ni como calificación— y el flujo del Coach ya obliga a que cada
meta se pueda aceptar, ajustar o descartar.

El componente interno **sigue siendo `local_chatbot`**. Renombrarlo alcanza a
794 ocurrencias en 55 archivos, incluidas las 15 tablas y las 4 capacidades.
Hoy sería barato porque nada está en producción; después de la primera
instalación en la contraparte deja de ser un renombrado y pasa a ser una
migración con ventana de mantenimiento. Queda declarado como deuda en
`docs/DECISIONES.md`, DEC-03, con esa consecuencia dicha completa.

**El release ahora lleva el módulo adelante: `M1-v1.0.0`.**

DEC-01 puso los tres módulos de la suite en un solo componente, así que el
número de versión es el único lugar donde se distingue una instalación de
otra. `v2.4.0` no dice si trae el Módulo 2; `M1-v1.0.0` sí. Quien da soporte
lo lee en *Administración del sitio → Plugins* sin abrir el repositorio.

**Sobre el salto de v2.3.0 a M1-v1.0.0:** no es un retroceso. Las versiones
`v1.x` y `v2.x` de abajo son anteriores a la ERTF —exploración para dimensionar
el alcance, no entregas al cliente— y se conservan en este changelog como tales.
La numeración de entregas parte acá. `$plugin->version` (2026090904) sigue
subiendo de forma monótona, que es lo único que Moodle compara.

Sin cambios funcionales: el código del asistente, la matriz de acceso y los
guardrails son los mismos que se verificaron en v2.3.0.


## v2.3.0 (2026-09-09)

**Los perfiles ahora separan datos, no solo comportamiento (ERTF §7.3 y §8.4)**

Llegó la ERTF v2.0, que integra la arquitectura del Módulo 1 con el documento
del Componente 0. Dos hallazgos al cruzarla contra el código:

- **Los tres perfiles recibían el mismo contexto.** Se comportaban distinto
  solo porque el prompt se los pedía. La ERTF §7.3 lo prohíbe explícitamente:
  esa tabla "es una regla de seguridad, no una sugerencia". Ahora la matriz
  vive como constante declarativa `assistant::ACCESS_MATRIX` y lo que no
  autoriza queda denegado por defecto. El Tutor ya no ve las brechas ni el
  plan; el Evaluador ya no ve la necesidad declarada; los recursos internos
  del módulo son solo del Tutor.
- **Los guardrails eran instrucciones de prompt, no código.** Se agregó
  `classes/guardrails.php` con las reglas de §8.4: bloqueo para GR-01
  (revelar respuesta de quiz pendiente), GR-02 (diagnóstico clínico) y GR-04
  (pedir datos sensibles); anotación correctiva para GR-05, GR-06 y GR-10; y
  aislamiento del contenido de la persona en bloque no ejecutable para GR-07.
  GR-08 y GR-09 se cumplen por construcción y quedan verificados por ausencia
  de código, no por afirmación.

Cada activación se registra con el identificador de la regla en la nueva
columna `local_chatbot_interaction.guardrail` (RF-GRD-02).

**Dos verificadores ejecutables, sin base de datos:**

- `cli/verificar_matriz_acceso.php` — contrasta la implementación contra la
  tabla §7.3 transcrita del documento: 27 celdas.
- `cli/verificar_guardrails.php` — un caso por regla (RF-GRD-01) más casos de
  falso positivo, porque un filtro que bloquea todo también incumple.

Ambos salen con código 1 ante cualquier desvío, para encadenarlos a CI. El
segundo detectó un fallo real durante el desarrollo: el patrón de GR-10 no
cubría la contracción "por debajo **del** promedio".

**Decisión registrada:** `docs/DECISIONES.md` documenta DEC-01 (un solo plugin
en vez de la suite de once de RD-01) con sus dos consecuencias duras, y DEC-02
(consentimiento y perfilamiento aún no separados), aparcado por ahora.

## v2.2.0 (2026-09-09)

**Sistema interactivo de Perfiles / Roles de Acompañamiento (Página 6 de la Arquitectura)**

Se transformó el selector de modos del asistente en un sistema visual de perfiles y roles pedagógicos conmutables, alineado exactamente con la tabla de modos del documento de arquitectura:

- **Catálogo de perfiles enriquecido:** `assistant::get_profiles_catalog()` expone letra (A, B, C), nombre sugerido oficial, momento de uso y propósito pedagógico.
  - **Modo A:** *Tutor de aprendizaje* (Durante las cuatro unidades - Explicar, preguntar, modelar razonamiento y apoyar comprensión sin resolver evaluaciones por la persona).
  - **Modo B:** *Coach de desarrollo* (Después del diagnóstico y durante el PDP - Interpretar brechas, priorizar metas, proponer actividades y retroalimentar avances iterativamente).
  - **Modo C:** *Evaluador formativo del proyecto* (En la entrega y revisión del proyecto integrador - Analizar el proyecto contra la rúbrica, explicar hallazgos y proponer ajustes al producto y al PDP).
- **Selector y Drawer interactivo en el widget:** Se reemplazó el `<select>` plano por un botón de cabecera con distintivo (`Modo A/B/C`) y un panel/drawer desplegable con tarjetas informativas de cada rol.
- **Conmutación contextual inteligente:** El widget detecta la página actual y preselecciona o sugiere el rol adecuado (Coach en diagnóstico y PDP, Evaluador en proyecto integrador, Tutor en las unidades), manteniendo la libertad del facilitador para cambiar en cualquier momento.
- **Separación estricta de hilos y banner informativo:** Cambiar de perfil actualiza instantáneamente el banner, carga el historial aislado de ese rol y enfoca el área de consulta.

## v2.1.0 (2026-09-09)

**Cierre de las brechas detectadas al cruzar la v2.0.0 contra el documento**

Se revisó el documento de arquitectura sección por sección contra el código y
aparecieron cinco cosas que el documento exige y la v2.0.0 no cubría. El
cruce completo quedó documentado en `docs/CUMPLIMIENTO.md`.

- **Componente 5 (Seguimiento y cierre)** estaba a medias: existía el
  diagnóstico de salida pero no el plan de continuidad, la reflexión ni las
  acciones priorizadas. Se agregó `cierre.php` y `classes/closure.php`, que
  además comprueba las cuatro condiciones de cierre que fija el documento
  —proyecto entregado, retroalimentación recibida, reflexión escrita y PDP
  con metas vigentes— en vez de dejarlo a criterio de quien mira la pantalla.
- **Ruta de derivación a soporte humano**: la gobernanza la exige y no
  existía. Ahora es configurable en Site administration y se inyecta en los
  tres prompts, para que el asistente derive cuando el caso excede su alcance.
- **Eventos en el log de Moodle**: el documento pide registrar "hitos del PDP
  e interacción con IA" y el plugin solo escribía en sus propias tablas. Se
  agregaron cuatro eventos en `classes/event/`. Al log va el hecho y sus
  metadatos, nunca el texto de la conversación.
- **Versionado de rúbrica y de bases documentales**: la gobernanza pide
  versionar "prompts, rúbricas, reglas de recomendación y bases
  documentales". Solo los prompts versionaban. Ahora reusar el código de un
  criterio o resubir un documento con el mismo nombre crea la versión
  siguiente y retira la anterior sin borrarla.
- **Archivo de respaldo del proyecto**: el objeto de datos del documento
  lista "archivo" y la columna existía sin uso. Se implementó la subida, con
  validación por contenido real y servido solo al dueño.

**Nuevo:** `classes/suite_export.php` define los contratos de datos hacia los
seis destinos de la sección "Integración con la suite". Están los contratos,
no el transporte: cuando exista la interfaz real de los otros módulos se
conecta sin rediseñar qué se envía.

**Documentación técnica nueva:** `docs/CUMPLIMIENTO.md` (cruce documento vs.
implementación, con lo que falta y por qué) y `docs/ARQUITECTURA.md`
(recorrido de un mensaje, mapa de clases, modelo de datos, eventos, puntos de
extensión y controles de seguridad).

## v2.0.0 (2026-09-09)

**Reenfoque completo hacia el Módulo 1 (Producto 4)**

El plugin deja de ser un chatbot tutor de propósito general con funciones
administrativas anexas y pasa a implementar exactamente lo que especifica el
documento *Arquitectura del Módulo 1* de Interfases Consultores: la capa de
asistente IA y los instrumentos de la puerta de entrada formativa de las
personas facilitadoras.

Es una versión mayor porque cambia el propósito del plugin, no solo su
alcance. Se retiró todo lo que el documento no contempla y se construyó lo
que exige.

### Retirado

- **Checklist de cumplimiento documental** (`checklist.php`,
  `checklist_admin.php`, `checklist_manager`, sus dos tablas). Era un proceso
  administrativo distinto —Inscripción, Asistencia, Certificación— que el
  Módulo 1 no contempla en ninguno de sus componentes.
- **Alertas de sentimiento** (`local_chatbot_alerts` y la instrucción de
  prompt que las generaba). Etiquetaban a una persona como
  `"Frustración/Deserción detectada"` y se lo mostraban al facilitador: es
  justo la clasificación estigmatizante y el diagnóstico personal que las
  reglas de gobernanza del módulo prohíben de forma explícita.
- **Dashboards de reportes** (`dashboard.php`, `dashboard_facilitador.php`,
  `ajax_summary.php`, `grade_converter`). Exponían nombres, correos y notas
  individuales. El documento destina a gestión institucional "datos agregados
  y anonimizados", que es lo que ahora entrega `indicadores.php`.
- **Modos OpenMAIC** (debate multi-agente, mapa mental, presentación,
  quiz interactivo) y **búsqueda web con grounding**. Ninguno aparece en el
  documento, y la búsqueda web además contradice la instrucción de remitir a
  los recursos internos del módulo antes que a conocimiento general.
- **Volcado de datos de terceros al prompt**: el modo facilitador enviaba
  nombres, correos y notas de alumnos al proveedor de IA.

### Construido

- **Asistente con tres modos funcionales explícitos** (`classes/assistant.php`):
  Tutor de aprendizaje, Coach de desarrollo y Evaluador formativo. Un solo
  asistente con contexto compartido, como pide el documento, no tres bots.
  Cada modo abre su propio hilo y muestra un banner permanente con el modo
  activo.
- **Regla de evaluación activa**: el Tutor consulta los intentos de quiz del
  curso y, si la persona no ha respondido un cuestionario, recibe la
  instrucción de guiar con preguntas y referencias en vez de entregar la
  alternativa correcta.
- **Pseudonimización** (`classes/pseudonymizer.php`): al proveedor de IA no
  sale el nombre real, el correo ni el nombre del curso. La persona viaja
  como identificador derivado por hash, y el texto se limpia de correos y RUT.
- **Diagnóstico y matriz de brechas** (`classes/diagnostic.php`,
  `diagnostico.php`): 5 dimensiones, 20 ítems, escala de dominio, aplicación
  de entrada y de salida con contraste de variación.
- **Plan Personal de Desarrollo** (`classes/pdp.php`, `pdp.php`): las metas
  que propone el Coach nacen en estado `propuesto` y no forman parte del plan
  hasta que la persona acepta, edita o descarta. Cada cambio deja fila en
  `local_chatbot_pdp_history` con qué cambió, por qué y con qué evidencia.
- **Proyecto integrador y rúbrica** (`classes/project.php`, `proyecto.php`):
  campos estructurados según la cadena de alineamiento del documento, rúbrica
  visible antes de entregar, y retroalimentación en el formato estándar de
  salida —fortaleza, aspecto a mejorar, por qué importa, acción sugerida,
  vínculo con el PDP— con declaración explícita de cuándo hace falta revisión
  humana.
- **Objeto Interacción IA** (`classes/interaction.php`): modo, intención,
  recursos referidos, recomendación y aceptación del usuario, más la versión
  de prompt con que se generó. Es lo que permite medir cuántas
  recomendaciones se aceptan, se modifican y se descartan.
- **Prompts versionados** (`classes/prompt_store.php`): editar no
  sobrescribe, crea la versión siguiente.
- **Indicadores del módulo** (`classes/analytics.php`, `indicadores.php`):
  embudo de avance, distribución de brechas, variación entrada/salida,
  destino de las metas propuestas, interacciones por modo y criterios de
  rúbrica donde se concentran las observaciones. Todo agregado.
- **Perfilamiento y consentimiento informado** (`classes/profile.php`,
  `index.php`): sin aceptación de las condiciones de uso el asistente no
  opera.
- **Configuración del instrumento** (`instrumento.php`): prompts, rúbrica,
  dimensiones e ítems, bajo la capability `manageinstrument`.

### Migración

Las 14 tablas se crean en la actualización; se eliminan las de checklist y
alertas. Se conservan el historial de conversación (ahora etiquetado por
modo) y los documentos de la base de conocimiento, que pasan a llamarse
recursos internos del módulo.

Las capabilities cambian: `view`, `viewreports` y `managechecklist` se
reemplazan por `use`, `viewanalytics` y `manageinstrument`.

## v1.3.5 (2026-09-06)

**Seguridad: 3 fallas de control de acceso entre cursos (IDOR)**

Revisión previa a una prueba de seguridad externa sobre el plugin. Encontró
tres puntos donde un id recibido por parámetro nunca se cruzaba contra el
curso que el usuario realmente tiene permiso para tocar — el patrón clásico
de IDOR (insecure direct object reference).

- **`dashboard_facilitador.php` (alta):** la vista de alumnos/notas/alertas
  de sentimiento leía `courseid` de la URL sin verificar que perteneciera a
  `$teacher_courses` (la lista de cursos donde el usuario realmente dicta) —
  solo la acción de resolver alertas hacía ese chequeo. Cualquier usuario con
  rol de profesor en un solo curso podía ver el listado completo de alumnos,
  notas y alertas de frustración de **cualquier otro curso** cambiando el
  parámetro en la URL. Se agregó la verificación en la vista principal.
- **`checklist_manager::delete_stage()` / `override_status()` (alta):**
  ninguna de las dos validaba que la etapa o la entrega perteneciera al curso
  del facilitador que hacía la llamada. Un facilitador con permiso de
  checklist en su propio curso podía borrar etapas (y las entregas de
  alumnos) o forzar el veredicto de cumplimiento de **cualquier otro curso**,
  adivinando el id. Ambos métodos ahora exigen `courseid` y lo cruzan contra
  el registro antes de tocarlo.
- **`ajax.php` (baja):** el nombre de un curso se exponía en el contexto del
  prompt sin comprobar que el usuario estuviera matriculado — filtraba el
  nombre de cursos ocultos a quien adivinara el id. Ahora se exige
  `is_enrolled()`.
- **`checklist.php` (baja, integridad de datos):** un alumno podía subir un
  documento contra el id de una etapa de un curso donde no está matriculado.
  Ahora se verifica que la etapa pertenezca al curso actual antes de aceptar
  la subida.

## v1.3.4 (2026-09-06)

**Nuevo: botón para borrar el historial de la conversación**

El widget no tenía forma de que un alumno empezara de cero: el historial
(`local_chatbot_messages`) crecía indefinidamente y siempre se recargaba
entero al reabrir el chat. Se agregó un botón (ícono de papelera) en el
encabezado del widget, junto a pantalla completa y cerrar.

- Nuevo endpoint `ajax_clear_history.php`: borra únicamente los mensajes
  del **usuario y curso actuales** (nunca los de otro usuario) y los
  archivos adjuntos que tuvieran guardados vía Moodle File API, con la
  misma protección `require_login()` + `require_sesskey()` que el resto
  de los endpoints AJAX del plugin.
- El frontend pide confirmación (`confirm()`, mismo patrón ya usado en
  `manage_kb.php` para eliminar documentos) antes de borrar — no hay
  deshacer.
- No toca la base de conocimiento, el checklist de cumplimiento ni las
  alertas de sentimiento: son tablas y flujos completamente separados.

## v1.3.3 (2026-09-01)

**Cost: el checklist ya no hereda el modelo del tutor**

`checklist_manager::validate_with_ai()` llamaba a `generate_content()` pasando
`provider_factory::get_configured_model()` — el mismo modelo elegido para las
conversaciones del tutor. Si un sitio configura un modelo premium para mejorar
la calidad de esas conversaciones, el veredicto de cumplimiento (un JSON corto
tipo `{"cumple": true/false, "motivo": "..."}` que de todas formas siempre pasa
por revisión humana del facilitador vía `override_status()`) pagaba ese mismo
precio sin necesitarlo.

Ahora la llamada no pasa ningún modelo, así que cada proveedor cae en su
propio nivel económico por defecto (`gemini-3.5-flash-lite` /
`claude-haiku-4-5` / `gpt-4o-mini`), sin tocar el modelo configurado para el
resto del plugin. No tiene efecto en Azure AI Foundry, donde el modelo lo fija
el *deployment* configurado, no el campo `model` de la petición.

## v1.3.2 (2026-08-24)

**Cost: prompt caching for the knowledge base**

The system prompt + full knowledge base (the block `ajax.php` builds as the
first turn of every conversation) is identical on every message a student
sends, and — now that v1.3.1 makes an attached document persist across a
conversation too — that first turn isn't the only large repeated block
anymore either.

- **Gemini and OpenAI needed no code changes**: both cache matching prefixes
  automatically (Gemini's implicit caching on 2.5+ models, OpenAI's
  automatic caching above 1,024 tokens), and this plugin's requests already
  put the stable content first and the variable content last — exactly
  what both providers need to get a cache hit.
- **Claude required an explicit marker**: `anthropic_provider.php` now sets
  `cache_control: {type: "ephemeral"}` on the first turn's content block.
  Anthropic bills a one-time ~1.25x write the first time that block is
  sent, then ~10% of the normal input price every time it repeats within
  the cache's TTL — instead of full price on every single message.
- Azure AI Foundry deployments generally mirror OpenAI's automatic caching
  when the underlying model/API version supports it, but this wasn't
  independently verified per-deployment — worth checking your own
  deployment's behavior if cost matters there specifically.

## v1.3.1 (2026-08-24)

**Fix: an attached document only survived one message**

A PDF attached to a chat message (the 📎 clip, outside the knowledge base
and outside the checklist) was sent to the AI once and then discarded —
`local_chatbot_messages` only ever stored the text of a turn, never the
file. A follow-up question about that same document in the next message
("¿y la sección 3?", "compará este PDF con el que subiste antes") got
answered blind, from the AI's own earlier reply about it, not from the
document itself.

Attached files are now stored (Moodle File API, keyed by the message id)
and re-attached whenever they fall inside the last-10-messages history
window `ajax.php` already sends on every request — the same mechanism now
just carries attachments along with the text, so multiple documents
uploaded across a conversation stay available for genuine comparison
between them. New nullable columns `attachment_filename` /
`attachment_mimetype` on `local_chatbot_messages`.

## v1.3.0 (2026-08-23)

Security hardening + provider independence, ahead of external release.

**Security**
- Fixed a stored XSS reachable through prompt injection: course names (set
  by any teacher/manager) flowed unescaped into the "Auditoría IA" prompt,
  which explicitly asks the model for raw HTML, and the reply was inserted
  via `innerHTML` with no sanitization — a crafted course name could
  execute JS in a manager's browser. `ajax_summary.php` now runs the AI's
  reply through Moodle's own `clean_text($summary, FORMAT_HTML)`
  (HTMLPurifier) before returning it.
- The chat widget now sanitizes every AI-generated reply with DOMPurify
  before inserting it via `innerHTML` (`marked.parse()` does not strip raw
  HTML embedded in markdown on its own). Inline `onclick` handlers on the
  slide-carousel and quiz-submit buttons — which DOMPurify strips by
  design, since it's the same vector being closed — were replaced with
  `data-*` attributes wired up via `addEventListener`. Mermaid's
  `securityLevel` set to `strict` for the same reason (diagram text is
  also AI-generated).
- Pinned every previously-unversioned CDN script (`marked`, `mermaid`,
  `apexcharts`×2) to an exact version — no more silently picking up
  upstream's latest release on every page load.

**New: works with any AI provider, not just Gemini**
- Added a `classes/ai/` adapter layer (`ai_provider_interface` +
  `gemini_provider`, `anthropic_provider`, `openai_provider`,
  `azure_foundry_provider`) behind a `provider_factory`. Every call site
  (`ajax.php`, `ajax_summary.php`, `manage_kb.php`, `checklist_manager`)
  now goes through the factory instead of calling `gemini_client` directly.
- New admin setting "Proveedor de IA": Gemini, Claude (Anthropic), OpenAI,
  or an Azure AI Foundry deployment, each with its own API key (and, for
  Azure, endpoint/deployment/api-version) and an optional model override.
  Switching providers needs no code changes and no site upgrade.
- PDF/image documents (knowledge base uploads, checklist submissions) are
  sent natively to whichever provider is active — Claude via `document`/
  `image` content blocks, OpenAI/Azure via `file`/`image_url` content
  parts — with no separate text-extraction step, matching how Gemini
  already worked.
- Web-search grounding stays Gemini-only (its own built-in tool); other
  providers silently ignore the setting rather than erroring.

## v1.2.0 (2026-08-23)

**Branding**
- Chat widget avatar and the plugin's admin-list icon (`pix/icon.png`, replacing
  `pix/icon.svg`) now use the Interfases Consultores logo instead of a
  generic bot image.

**New feature: document-compliance checklist (SENCE pilot)**
- A facilitator defines an ordered list of process stages for their course
  (e.g. Inscripción, Asistencia, Evaluación, Certificación), each with a
  plain-language requirement.
- Students upload the corresponding document per stage from a new page
  (`checklist.php`); Gemini reads it directly (PDF or image, no separate
  extraction step) and returns a compliant/non-compliant verdict with a
  short reason, so a document is checked the moment it's submitted instead
  of waiting on a manual review queue.
- Facilitators see every enrolled student against every stage in one matrix
  (`checklist_admin.php`), can open the original uploaded document, and can
  override the AI's verdict by hand at any time — the AI never has the
  final say.
- New capability `local/chatbot:managechecklist`, declared at course context
  (not site-wide) so a teacher's normal course role grants it only for the
  courses they actually teach.
- New tables `local_chatbot_checklist_stage` and
  `local_chatbot_checklist_submission`; uploaded documents are stored via
  Moodle's File API (not inline in the database) and served through a
  scoped `pluginfile.php` callback that only the uploading student or that
  course's facilitator can reach.

## v1.1.0 (2026-08-22)

Professional restructure ahead of external distribution, plus features
inspired by [OpenMAIC](https://github.com/THU-MAIC/OpenMAIC) (Tsinghua
University's open-source multi-agent classroom project).

**Security**
- Re-enabled TLS certificate verification on every Gemini API call
  (previously `CURLOPT_SSL_VERIFYPEER` was disabled).
- The knowledge base is no longer a single flat file living in the plugin's
  public web directory — see "Knowledge base" below.
- `manage_kb.php` now validates uploaded PDFs by their real content
  (`mime_content_type()`) instead of trusting the browser-supplied MIME type.
- `gemini_api_key` is now stored as a masked password field instead of plain
  text in the admin settings screen.
- Knowledge base management and the analytics dashboards now use their own
  capabilities (`local/chatbot:managekb`, `local/chatbot:viewreports`)
  instead of requiring full `moodle/site:config`, so access can be delegated.
- Fixed a CSRF gap and a cross-course authorization gap on the facilitator
  dashboard's "resolve alert" action; escaped student name/email output that
  was previously printed unescaped.

**Knowledge base (new)**
- Replaced the old single append-only `knowledge_base.txt` file with a
  proper `local_chatbot_kb_documents` database table: every uploaded PDF is
  its own row, listed individually with size/date, and can be **deleted**
  — previously the knowledge base could only grow, with no way to remove a
  document uploaded by mistake or gone out of date.
- `manage_kb.php` now explains, in plain language, what the page does and
  that the knowledge base is site-wide (not per-course) — this was
  previously unclear from the page itself.
- Existing installs migrate their old flat-file knowledge base into the new
  table automatically on first access.

**New feature: web search grounding (OpenMAIC-inspired)**
- The tutor agent can optionally use Gemini's built-in Google Search
  grounding to answer with current information instead of relying only on
  training data or uploaded PDFs, and cites its sources in the reply.
  Off by default (admin opt-in via Site administration), since it sends
  part of the conversation to Google.

**Restored/fixed OpenMAIC-style modes**
- Debate mode (two virtual peer students), presentation mode (slide
  carousel), mind-map mode (Mermaid diagrams) and the interactive quiz UI
  are backend-prompted in `ajax.php` but had no matching frontend renderer
  in the version that shipped — restored the full rendering logic
  (multi-agent avatars, slide carousel, Mermaid, radio-button quiz options)
  and added quick-prompt buttons so students can actually reach these modes.

**Structure**
- Added `classes/` with `gemini_client`, `grade_converter` and `kb_store`,
  removing three duplicated copies of the Gemini HTTP call and two
  duplicated copies of the Chilean grade-scale conversion.
- Moved the chatbot widget's JavaScript out of an inline `<script>` block
  embedded in a PHP heredoc (`lib.php`) into a static `js/chatbot-widget.js`,
  loaded via a normal `<script src>` tag.
- Removed dead/debug files that shipped alongside the plugin:
  `test.js`, `test_php.php`, `force_install.php`, `install.ps1`,
  `install.sh`, `js/script.js` (an unused, out-of-date duplicate of the
  widget script).
- **Removed ~150 lines of unscoped global CSS from `styles.css`** (bare
  `body`, `h1`-`h5`, `.card`, `.btn`, `a`, `.form-control`, `.breadcrumb-item`
  selectors with `!important`) that a chat-widget stylesheet should never
  have contained — it was silently repainting the *entire site's* navbar,
  cards, buttons, links and headings on every logged-in page, fighting
  whatever theme was installed. A widget's stylesheet should only ever
  affect its own DOM subtree.
- Added `pix/icon.svg`, `LICENSE` (GPLv3), `db/upgrade.php`.

## v1.0 (2026-07-27)

Initial internal release: chatbot widget with 3 agent profiles, PDF
knowledge base, analytics dashboard, facilitator dashboard with Chilean
grading scale and AI sentiment alerts.
