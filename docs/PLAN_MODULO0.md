# Plan del Módulo 0 · Calidad de la plataforma

Borrador del 15-12-2026. Fuente: el envío de Interfases `docs/Envío TI - Módulo 0/` (productos 0.1 a 0.9; la nota de envío
fija el orden de lectura). Rama `modulo0`.

## Plazos del cliente (15-12-2026)

- 16 y 17-12: reuniones informativas con los grupos del piloto.
- Semana del 21-12: participantes matriculados en el Módulo 0. **Las pestañas 1 y 2 deben estar operativas el lunes 21.**
- Piloto cerrado a mediados o en la tercera semana de enero de 2027 (de eso depende el cobro de principios de febrero).

Por eso el orden de trabajo sigue la ruta crítica: cada pieza se construye antes de que la primera persona llegue a ella.

## Qué es

El módulo del estudio comparado: grupo «Prueba» (usa los Módulos 2, 3 y 1) contra grupo «Control» (no los usa), valorados en
las 10 tendencias en tres momentos (ex ante, durante, ex post). El asistente toma un cuarto rol, sin conversación: lo activan
eventos, recibe un paquete seudonimizado y devuelve un JSON por tarea (siete tareas, prompt maestro 0.7). Las valoraciones
**no van al libro de calificaciones**, no las ven la persona ni el equipo y no certifican nada (0.1 §3.3 y §11.3): es una
evaluación de la plataforma, compatible con la regla del proyecto de que el asistente no califica personas.

Piloto actual: modalidad **caso simulado**, composición **control y prueba**. Recorrido del grupo de prueba: Módulos 0 → 2 → 3 → 1.

## Decisiones de TI (las toma este equipo; la Especificación TI deja la implementación a TI)

- **D-1 · El «servicio de integración» es el plugin.** La cola es una tabla (`local_chatbot_m0_llamada`) más una tarea
  programada; la verificación de una ficha (tarea 1) se ejecuta además desde la página, porque la persona espera el
  resultado (mismo patrón `action=ejecutar` + `espera.js` del Núcleo). Dos reintentos, idempotencia por evento + persona +
  tarea + versión (índice único), salida validada contra el esquema de la tarea.
- **D-2 · Interruptor `modulo0`** (apagado por defecto) y ajuste **`m0cursos`** (cursos del Módulo 0), como `nucleo` y
  `nucleocursos`.
- **D-3 · El grupo es el grupo de Moodle** («Prueba» o «Control») del curso del Módulo 0; nunca se pregunta (0.4 §1.2).
- **D-4 · El código seudónimo es aleatorio y neutro** (no lleva la letra del grupo): el asistente valora sin conocer el grupo
  (regla 3 del prompt). La maqueta del seguimiento muestra «P-014» / «C-032»; ahí el grupo va en su propia columna.
  El vínculo código ↔ cuenta va en una tabla aparte (0.8 §4), que la anonimización borra.
- **D-5 · Los textos de las pestañas (producto 0.10) los redacta TI** con lo que exigen 0.4 §1.4 y §2, 0.1 §4.1 y 3.3 §5.1, y
  los aprueba Interfases. Cada texto aceptable lleva versión; la aceptación guarda texto + versión + fecha + módulo de origen.
- **D-6 · La ficha de perfil es la del Núcleo** (`nucleo_perfil`, documento 3, P1–P13): P12 y P13 solo en el grupo de prueba
  y el enunciado de P11 según grupo y modalidad (0.4 §7). El traspaso al Núcleo copia ficha y aceptación (Fase B).
- **D-7 · Motor de formularios propio** (`m0_ficha`): una página por sección con avance, borrador, envío definitivo con
  confirmación, modo de consulta, devolución por campo con el motivo del catálogo, preguntas condicionales, opciones
  excluyentes, «Otro» con texto obligatorio y descripciones de verificación (0.4 §1). Textos de los anexos sin cambios.
- **D-8 · Alcance del primer piloto.** Se construye completo lo que usa este piloto (caso simulado, control y prueba). La tabla
  de pilotos guarda todos los parámetros de 0.1 §2 para los siguientes, pero las modalidades y composiciones que este piloto no
  usa quedan para después, salvo lo que no cuesta nada dejar listo.
- **D-9 · Experiencia de usuario de los Módulos 2 y 3** (lección del Núcleo): marco de 980 px, título y subtítulo, barra de
  ruta, mismo estilo de tablero; las vistas usan los gráficos nativos de Moodle (0.9 §1).

- **D-10 · Matrícula sin mostrar la identidad.** El seguimiento identifica a cada persona solo por su código (0.1 §8), pero la
  administración debe matricularla en el módulo siguiente (0.6 §3). En vez de mostrar el nombre, el botón «Matricular en…»
  inscribe la cuenta vinculada al código; solo lo ve quien puede matricular en el curso de destino.
- **D-11 · El Módulo 2 exige el perfil aceptado**, no solo enviado (además de aceptación y línea base): en la prueba del 15-12
  una cuenta con el perfil devuelto envió la línea base y habría pasado al Módulo 2.

- **D-12 · D2 «Informe o presentación».** K1 §3.2 convierte D2 con «prueba o sin instrumento → 1; desempeño o producto sin
  instrumento estructurado → 2; con rúbrica, lista de cotejo o pauta → 3», pero el anexo trae «informe o presentación» como
  evidencia. Se convierte en 1 sin instrumento estructurado y en 3 con él; el asistente verifica igual con la descripción.

## Fases

| Fase | Para cuándo | Qué incluye |
|---|---|---|
| **A** | lun 21-12 | Tablas, interruptor, piloto y configuración del curso (grupos, secciones, enlaces). Código seudónimo. Pestaña 1: presentación, consentimiento del estudio, uso de IA (control) o declaración de la plataforma (prueba), «Sus datos», ficha de perfil. Pestaña 2: ficha ex ante (Anexo 1). Cola y tarea 1 (verificar y devolver campos). «Mis consentimientos» con retiro. «Cuenta de prueba». Verificadores. |
| **B** | ~28-12 | **Hecho en v1.49.0:** pestaña 3 del control (durante y ex post), condición de inicio del Módulo 2 (aceptación, perfil aceptado y línea base), traspaso de perfil y aceptación al Núcleo, panel de seguimiento («Matricular en»). **Hecho en v1.50.0:** tarea 2 (valorar el autorreporte) con K1 y K2 y registro de valoración. **Falta:** Privacy API; ajustes de privacidad del sitio (0.6 §2.2). |
| **C** | ~primera semana de enero | Caso simulado: entregas A1, A2 y B, bandeja del equipo, cálculos del caso, precarga bloqueada con su origen en el Módulo 3, tareas 3, 5 y 6. Señales pendientes hacia el PDP. |
| **D** | antes del cierre (~15-01) | Estabilidad (tarea 4, kappa), observaciones, vista 4 en modo piloto, análisis estadístico, tarea 7 e informe en Word. |
| **E** | después del cierre | Anonimización a los 90 días, modo producción de la vista 4, otras modalidades. |

## Pendiente del cliente

- Datos entre corchetes de la declaración de la plataforma (3.3 §2): institución responsable, correo, proveedor, país o
  región del procesamiento, versión y fecha. Revisión de la persona encargada de protección de datos.
- Aprobación de los textos de la pestaña 1 (D-5).
- Confirmar que el traspaso va al Núcleo (curso 10 del cliente) y los cursos del Módulo 2 y 3 del piloto.
- HTTPS en el VPS del cliente antes de recoger datos personales (pendiente conocido).
