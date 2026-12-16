---
paths:
  - "**/m0*"
  - "**/*modulo0*"
  - "docs/PLAN_MODULO0.md"
  - "docs/modulo0/**"
---

# Módulo 0 «Calidad de la plataforma: estudio comparado y vista 4 del dashboard»

Se carga sola cuando se toca un archivo de este módulo. Plan, decisiones (D-1 a D-9) y fases: `docs/PLAN_MODULO0.md`. Fuente:
el envío de Interfases `docs/Envío TI - Módulo 0/` (productos 0.1 a 0.9; la nota de envío fija el orden de lectura). Rama
`modulo0`. **Plazos del cliente:** matrícula la semana del 21-12-2026; piloto cerrado a mediados de enero de 2027.

## Qué es

Estudio comparado: grupo «Prueba» (usa los Módulos 2, 3 y 1) contra «Control» (no los usa), valorados en las 10 tendencias en
tres momentos. El asistente toma un **cuarto rol sin conversación**: eventos → paquete seudonimizado → JSON por tarea (siete
tareas, prompt maestro 0.7 en `m0/prompt_maestro.txt`, textual: no se edita; el verificador lo compara con el del cliente).
Las valoraciones **no van al libro de calificaciones** ni las ven la persona o el equipo (0.1 §3.3): es evaluación de la
plataforma, no de personas, y el verificador comprueba que el código del módulo no toque el libro.

## Arquitectura (v1.48.0, Fase A)

- `classes/m0.php` — activación (interruptor `modulo0`, apagado por defecto, y ajuste `m0cursos`), grupo desde el **grupo de
  Moodle** «Prueba»/«Control» (nunca se pregunta), piloto del curso, participante con **código seudónimo aleatorio y neutro**
  `M0-XXXXXX` (no lleva la letra del grupo: valoración ciega). El vínculo código ↔ cuenta va **solo** en
  `local_chatbot_m0_vinculo` (la anonimización lo borra); participantes, envíos y llamadas no tienen `userid`. Campos de
  perfil de usuario del piloto (`m0lineabase`, `m0durante`, `m0expost`, `m0cuentaprueba`) creados por la CLI.
- `classes/m0_fichas.php` (perfil = `nucleo_perfil` con P12/P13 solo en prueba y P11 según grupo y modalidad; ex ante =
  Anexo 1) y `classes/m0_fichas_control.php` (durante y ex post, Anexos 2 y 3). **Textos de los anexos sin cambios**: el
  verificador compara cada opción con el Word del cliente. Códigos de ítem `PF.`, `EA.`, `DU.`, `EP.`.
- `classes/m0_ficha.php` — motor puro de formularios: excluyentes, «Otro», condiciones `si`/`requerido_si` (`en`/`no_en`,
  **la visibilidad se hereda**), tablas (`agregables`/`max` o `filas_de`), fechas, devolución por campo (`merge_returned`),
  origen de la precarga e `items()` para el asistente **sin campos privados ni ocultos**.
- `classes/m0_textos.php` (declaración de la plataforma e IA en el estudio, textuales de 3.3; datos entre corchetes desde los
  ajustes `m0institucion`, `m0correo`, `m0correoequipo`, `m0proveedor`, `m0region`, `m0vigente`; **la versión lleva la huella
  del texto**: cambiar un dato pide aceptar de nuevo) y `classes/m0_textos_010.php` (producto 0.10 redactado por TI, borrador
  en `docs/modulo0/Textos_pestanas_0.10_borrador.md`, pendiente de aprobación).
- `classes/m0_consent.php` — aceptaciones versionadas; cada aceptación y retiro es una fila. `m0_consentimientos.php` +
  `local_chatbot_myprofile_navigation()` en `lib.php`: «Mis consentimientos» en «Privacidad y políticas».
- `classes/m0_envio.php` — envíos (borrador → enviada → aceptada/devuelta). Perfil: `datos` es la versión del ingreso; las
  actualizaciones van fechadas en `actualizaciones`.
- `classes/m0_cola.php` — cola (`local_chatbot_m0_llamada`): clave de idempotencia, tareas habilitadas por parámetros,
  temperatura 0, validación del encabezado y del esquema de la tarea, 3 intentos y aviso por correo a la administración.
  **No llama sin aceptación vigente.** Solo la tarea 1 está construida (`IMPLEMENTADAS`): las demás quedan pendientes en la
  cola hasta que existan. Tarea 1 aceptada → encola la 2; ex ante aceptada del grupo de prueba → `m0lineabase` = 1.
  Tarea programada `m0_cola_task` (cada minuto) y `cli/m0_cola.php --estado|--procesar|--reintentar=ID`.
  **Conocimiento** (v1.48.1): cada llamada lleva maestro + documentos + paquete, en ese orden. K1 a K6 en todas las tareas,
  K7 y K8 solo en la 7 (`m0_cola::CONOCIMIENTO`), en `m0/conocimiento/K*.md`, generados **sin editar** desde el Word con
  `tools/modulo0/conocimiento_m0.py`. Si el cliente manda una versión nueva: correr el script, subir `VERSION_CONOCIMIENTO`
  y poner la huella que imprime en `HUELLA_CONOCIMIENTO` (el verificador falla si no coinciden).
- `cli/m0_borrar_prueba.php --curso=ID [--ejecutar]` — borra los registros de las cuentas marcadas **hoy** como «Cuenta de
  prueba» (0.6 §2.3, antes de abrir el piloto y tras cada prueba). Sin `--ejecutar` solo cuenta.
- `m0.php?courseid=ID&pestana=N` — pestaña 1 (presentación, textos en orden, «Sus datos», perfil), 2 (ex ante por secciones,
  confirmación de envío), 3 (control, Fase B). La verificación corre desde la página (`action=ejecutar`/`estado`) mientras la
  persona espera. `&susdatos=1`: «Sus datos» (enlace fijo de la sección general). Vista del equipo (`moodle/grade:viewall`,
  sin grupo): avance por código, sin valoraciones.
- `cli/configurar_modulo0.php --curso=ID --piloto=CODIGO [--crear-secciones] [--encender]` — m0cursos, nochatcourses, grupos,
  campos de perfil, piloto, botones en las pestañas, pestaña 3 restringida a «Control», enlace a «Sus datos».
- **Fase B (v1.49.0).** Pestaña 3 del control: `m0::form_open()` (qué ficha se abre), `m0_fichas::preload()` (precarga desde la
  ficha anterior) y `local_chatbot_m0_ficha()` en `m0.php` (formulario por secciones de las tres fichas). Inicio del Módulo 2:
  `m0::m2_gate()` en `ficha_exante.php` (página, `validar` y `ejecutar`); exige perfil **aceptado** (D-11). Traspaso al Núcleo:
  `m0::transfer_to_nucleo()` al aceptar la declaración de la plataforma y al aceptarse el perfil; nunca pisa un perfil completo
  del Núcleo. Seguimiento: `m0_seguimiento.php` (`m0::stage()`, `balance()`, `alerts()`, `milestones()`); solo códigos, nunca
  nombres (el verificador lo revisa); «Matricular en…» inscribe sin mostrar la identidad (D-10).
- **Tarea 2 (v1.50.0)**, `classes/m0_valoracion.php` (puro): `declared()` convierte las opciones cerradas (K1 §3.2, **por
  sentido, no por posición**: C4 empieza por «Sí»), `calculated()` arma `datos_calculados` (declaración y práctica por tendencia
  según K2), `combine()` aplica la tabla fija de K2 §1.1 y `validate_t2()` valida la salida. **El nivel final y la marca los
  fija el código**; una diferencia del asistente queda como alerta. `m0_cola::store_valuations()` guarda una fila por llamada y
  tendencia en `local_chatbot_m0_valor` (sin `userid`; nadie la ve: es evaluación de la plataforma).
- Tablas (`db/upgradelib.php`, `local_chatbot_m0_tablas()`, paso 2026121500): `m0_piloto`, `m0_part`, `m0_vinculo`,
  `m0_acepta`, `m0_envio`, `m0_llamada` y, desde el paso 2026121505, `m0_valor`. Verificadores `verificar_modulo0.php` y `verificar_esquema_m0.php`.
