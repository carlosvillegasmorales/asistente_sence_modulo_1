# Asistente de IA — Módulo 1 (SENCE / Interfases Consultores)

Plugin de Moodle que agrega un asistente de IA (Tutor, Coach, Evaluador
formativo) al Módulo 1 de un programa de formación. Encargado por
**Interfases Consultores**, gobernado por sus documentos de requerimientos
(carpeta `Documentos Cliente/`) y por el `docs/Spec_Asistente_IA_para_IDE.md`
que este equipo redactó a partir de ellos.

**Regla que nunca se relaja:** el asistente no califica ni certifica. No
toca el libro de calificaciones de Moodle. Si una tarea pide que el
asistente ponga notas o certifique competencias, es un malentendido del
alcance — revisar `Documentos Cliente/0. Arquitectura del Módulo 1...docx`
antes de implementar nada así. El Módulo 0 sí asigna niveles 1 a 3 por tendencia, pero para **evaluar la plataforma**:
van a un registro propio, fuera del libro de calificaciones, no los ven la persona ni el equipo y no se usan para decidir
nada sobre ella (Arquitectura del Módulo 0, §3.3 y §11.3). Eso no relaja la regla.

## Un solo repositorio

Esta copia trae todo junto: Moodle, infraestructura, documentos, herramientas y el plugin en
`moodle/public/local/chatbot/` como archivos normales, sin historial previo. Un `git push` basta. (En el desarrollo
original el plugin vive en su propio repo, `moodle-chatbot-ia`; aquí no.)

## Detalle por módulo

Claude Code carga el detalle de cada módulo cuando se toca uno de sus archivos (`.claude/rules/*.md`, con `paths:`).
Para responder sobre un módulo **sin haber abierto su código**, leer primero su archivo de regla:

- `.claude/rules/modulo1.md` — Módulo 1 anterior: Tutor/Coach/Evaluador, diagnóstico, PDP, apoyos adaptativos,
  puente con el curso y ruta de 6 etapas, cierre por fecha, consentimiento versionado, Anexo G.
- `.claude/rules/modulo2.md` — Módulo 2: ficha ex-ante (Fase 1), Prompt Maestro de diseño (Fases 2 y 3), documento
  final y operativo, Centro de producción de recursos, tablero, «Panorama integral».
- `.claude/rules/modulo3.md` — Módulo 3: ficha de implementación, calidad (Fases 2 y 3), evaluación ex post (Fase 4),
  documentos de continuidad y reflexión, producción de materiales, botones del curso, tablero.
- `.claude/rules/nucleo.md` — nuevo Módulo 1 «Núcleo» (rama `modulo1-nucleo`): pestañas, fases 1 a 6, quiz, tablero.
- `.claude/rules/modulo0.md` — Módulo 0 «Calidad de la plataforma» (rama `modulo0`): estudio comparado, fichas del estudio,
  consentimientos versionados, cola de llamadas al asistente (cuarto rol, sin conversación). Plan en `docs/PLAN_MODULO0.md`.
- `.claude/rules/requisitos.md` — cómo se regeneran el SPEC, la matriz y el manual.

Compartidos: `classes/material_ui.php` (Módulos 2 y 3: un cambio afecta a los dos), `classes/informe_ficha_pdf.php`
(fichas de los Módulos 2 y 3) y `classes/kb_router.php` (librerías `m2`, `m3` y `nucleo`).

Skills del proyecto (`.claude/skills/`): `desplegar` (los dos VPS), `revisar-seguridad` y `revision-visual`. Son las
únicas: la antigua carpeta `.agents/skills/` (agentes genéricos de Moodle con MySQL/Apache y «calificaciones») se borró
el 15-12-2026 porque contradecía este proyecto; no recrearla.

## Piezas transversales del plugin

- `cli/verificar_*.php` — la suite de pruebas del proyecto (no hay PHPUnit
  configurado). Correr todos antes de dar por cerrado cualquier cambio:
  ```bash
  cd moodle/public/local/chatbot
  for f in cli/verificar_*.php; do php $f; done
  ```
  Deben pasar sin fallos (es el mismo comando que corre el CI).
  `verificar_puente.php` y `verificar_versionado.php` necesitan base de datos:
  solo corren en el servidor. `verificar_idiomas.php` compara `lang/en` con `lang/es`:
  toda cadena nueva va en **los dos**, porque Moodle arma las claves desde el
  inglés y una cadena solo en español se muestra como `[[clave]]`.
- `classes/ux.php` — **interruptores de las mejoras de experiencia** (v1.11 en
  adelante): ruta, guía del PDP, orden de metas, próximo paso, ruta en el curso,
  respuestas en vivo, etc. Se apagan en la administración del plugin sin
  desplegar nada. Es **la** forma de retroceder una mejora: bajar la versión del
  código no se puede con la base ya migrada. Toda mejora visible nueva lleva su
  interruptor en `ux::DEFAULTS`.
- **Revisión visual** con Playwright y Edge: skill `revision-visual`. Verificar el HTML no alcanza. Un botón
  dentro de una alerta lleva clase propia con colores explícitos (`.chatbot-gatebtn`): el tema tiñe todo enlace
  de `.alert-*`.

### Gotcha recurrente: `$PAGE` sin `__isset`

`moodle_page` define `__get` pero **no** `__isset`: `isset($PAGE->url)` da
siempre falso y `empty($PAGE->cm)` siempre verdadero, sin error ni aviso. Ya
causó tres fallas silenciosas: el widget nunca supo en qué página estaba (abría
siempre en Tutor), las reglas de la fase de diagnóstico (`RU-DIAG-002`) solo se
aplicaban en modo Coach, y el recurso de origen del Anexo E §11 nunca se
registró. Usar `$PAGE->has_set_url()` para la URL y leer `$PAGE->cm` directo
(devuelve null fuera de una actividad).

### Gotcha recurrente: `SITEID`

`SITEID` en Moodle es un **string `'1'`**, no un entero. Una comparación
`$courseid === SITEID` nunca se cumple si `$courseid` viene de la BD como
int — usar `(int) $courseid === (int) SITEID`. Este bug ya causó que el
widget tomara datos de "curso 1" en vez del recorrido general (`courseid=0`)
y obligó a migrar filas en producción. Si algo del asistente actúa raro
"fuera de un curso", sospechar primero de esta comparación.

## Fuente de verdad para requisitos

`docs/Spec_Asistente_IA_para_IDE.md` — 111 requisitos (RU, RS, EARS, caso de prueba y estado). Se genera desde
`tools/matriz/datos_v5.py`: nunca se edita a mano (detalle en `.claude/rules/requisitos.md`).
`docs/ESTADO_TRABAJO.md` es el checkpoint de trabajo en curso: revisar su fecha antes de asumir que
está al día, porque se actualiza a mano en cada sesión y puede quedar atrás de lo que ya se hizo.

Si vas a implementar algo nuevo, parte por el SPEC: cita el requisito
(`RU-TUT-007`) en el commit y en el verificador que le corresponda.

## Los dos VPS

Hay un VPS propio y un VPS del cliente, y **deben mantenerse en la misma versión de plugin y de Moodle**. Los
datos de conexión están **solo** en `tools/operacion/deploy_vps.py` (en `.gitignore`): nunca se comitean ni salen
del equipo. Para desplegar o tocar un servidor, usar la skill `desplegar` (patrón seguro, respaldos, reversión,
trampas ya vividas).

## Credenciales y harness del repo

- **Nunca** una clave literal en un archivo versionado: variables de entorno y plantillas `*.example`
  (`.env.example`, `deploy/.env.example`, `deploy/config.php.example`, `moodle/config.php.example`).
  `config.php`, `.env` y todo `tools/operacion/` están en `.gitignore`.
- **Hook pre-commit** (`tools/hooks/pre-commit`, se instala con `sh tools/hooks/instalar.sh`): bloquea secretos, claves privadas, `.env`/`config.php`, volcados y archivos de más de
  5 MB, y nunca imprime el valor encontrado. `git commit --no-verify` solo para un falso positivo comprobado.
- **CI**: corre `tools/hooks/escanear_arbol.sh`, compila `tools/` y ejecuta los verificadores del plugin.

## Convenciones de código

La lógica que se puede probar sin base de datos vive en **funciones puras**
(reciben todo lo que necesitan como parámetro, no consultan `$DB`), y cada
verificador en `cli/verificar_*.php` las ejercita directamente. Si agregas
lógica nueva, separa el cálculo puro de la consulta a BD siguiendo ese
mismo patrón — es lo que permite tener 500+ casos de prueba sin PHPUnit ni
un Moodle de pruebas levantado.

## Idioma

Todo el trabajo de este proyecto es en **español** — commits, documentos,
comentarios de cara al cliente, esta guía. Nunca portugués, ni siquiera en
modos de respuesta comprimidos.

## Qué falta y no es código

HTTPS en ambos servidores, tres de los cuatro datos de transparencia del
consentimiento (proveedor, región y canal de derechos; la conservación ya está —
dependen del cliente, y es el único incumplimiento conocido), la rúbrica
oficial del proyecto integrador, y accesibilidad (requiere prueba humana con
teclado/lector de pantalla). Las fuentes 7-9 de la base de conocimiento ya están
cargadas en ambos servidores desde el 29-09: no se pueden subir por el panel
(el proveedor de IA se niega a reproducirlas, `RECITATION`), se cargaron
extrayendo el texto aparte. Detalle completo y priorizado en
`docs/ESTADO_TRABAJO.md` y en la sección de estado de cada requisito del SPEC.
