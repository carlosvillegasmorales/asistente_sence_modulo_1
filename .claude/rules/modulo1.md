---
paths:
  - "moodle/public/local/chatbot/classes/assistant.php"
  - "moodle/public/local/chatbot/classes/diagnostic.php"
  - "moodle/public/local/chatbot/classes/pdp.php"
  - "moodle/public/local/chatbot/classes/adaptive.php"
  - "moodle/public/local/chatbot/classes/trace.php"
  - "moodle/public/local/chatbot/classes/course_bridge.php"
  - "moodle/public/local/chatbot/classes/journey.php"
  - "moodle/public/local/chatbot/classes/profile.php"
  - "moodle/public/local/chatbot/classes/kb_store.php"
  - "moodle/public/local/chatbot/classes/site_setup.php"
  - "moodle/public/local/chatbot/classes/closure.php"
  - "moodle/public/local/chatbot/classes/project.php"
  - "moodle/public/local/chatbot/classes/coach_context.php"
  - "moodle/public/local/chatbot/classes/coach_goal.php"
  - "moodle/public/local/chatbot/classes/coach_report.php"
  - "moodle/public/local/chatbot/diagnostico.php"
  - "moodle/public/local/chatbot/pdp.php"
  - "moodle/public/local/chatbot/proyecto.php"
  - "moodle/public/local/chatbot/cierre.php"
  - "moodle/public/local/chatbot/instrumento.php"
  - "moodle/public/local/chatbot/cli/preparar_curso.php"
  - "moodle/public/local/chatbot/cli/configurar_modulo1.php"
  - "moodle/public/local/chatbot/cli/exportar_curso.php"
  - "moodle/public/local/chatbot/cli/verificar_ruta.php"
  - "moodle/public/local/chatbot/cli/verificar_puente.php"
  - "deploy/curso/**"
  - "docs/GUIA_INSTALAR_MODULO1.md"
---

# Módulo 1 anterior (Tutor, Coach, Evaluador formativo)

Se carga sola cuando se toca un archivo de este módulo. Texto movido desde el `CLAUDE.md` raíz (sin cambios); las reglas generales del proyecto siguen allá.

## Arquitectura

- `classes/assistant.php` — contexto y reglas de cada modo (Tutor/Coach/Evaluador).
- `classes/diagnostic.php` — instrumento de diagnóstico y matriz de brechas.
- `classes/pdp.php` — Plan Personal de Desarrollo: metas, decisiones.
- `classes/adaptive.php` — motor de apoyos adaptativos. `build_record()` es
  función pura (recibe el contexto ya armado, no consulta BD); `store_record()`
  arma ese contexto desde BD y llama a `build_record()`. Implementa el
  registro estructurado del Coach del Anexo F §10 (`RU-ADAPT-007`).
- `classes/trace.php` — códigos y eventos de trazabilidad del **Anexo G**.
  Antes de emitir un evento nuevo, comprobar que el código exista en el
  catálogo del Anexo G — se emitió una vez `EVT-U1-QF-VIEW` inventado, que
  no estaba en el catálogo (el quiz solo tiene START/SUBMIT/REVIEW/COMPLETE).
- `classes/course_bridge.php` — puente entre el asistente y el curso de
  Moodle. Las cinco actividades del recorrido (`M1-PASO-PERFIL`,
  `M1-PASO-DIAG`, `M1-PASO-PDP`, `M1-PASO-PROY`, `M1-PASO-CIERRE`) se crean con
  `cli/preparar_curso.php` y se autocompletan cuando la persona termina ese
  paso en el asistente — no hay que marcarlas a mano. Los códigos son los de
  `course_bridge.php`: dos van abreviados (`-DIAG` y `-PROY`, no
  `-DIAGNOSTICO` ni `-PROYECTO`), y buscar los largos da un falso faltante.
  Desde v1.16.0 la ruta es de **6 etapas** (interruptor `route6`, ajustes del
  cliente del 08-10): la Ruta Formativa Base no tiene actividad del puente (son
  los recursos `U1-LF/CA/ER/QF` de su sección) y el PDP es opcional, así que no
  entra en los criterios de finalización. **`course_bridge::route_model()` es la
  única fuente de la ruta** (barra, barra del curso, widget, próximo paso, lista
  de la página de Perfil, contexto del Tutor): no armar listas de pasos a mano —
  la de Perfil y la exigencia del PDP en `proyecto.php` quedaron con la ruta vieja
  y solo se vieron al probar en el navegador. Los nombres de las etapas son los
  del documento del cliente, textuales (`journey::NAMES6` y `stage6_*`, fijados
  en `verificar_ruta.php`): no acortarlos, porque el cliente pide que la barra
  tenga «la misma estructura».
  **Cierre por fecha** (v1.21.9, interruptor `aperturaruta` + ajuste `aperturafecha`): hasta esa fecha solo la
  Bienvenida y Perfilamiento; `course_bridge::closed_until()` manda en la ruta, las páginas (`require_open()`), el
  widget y las pestañas del curso (restricción «desde la fecha», `sync_opening()`). Quien ignora restricciones (admin,
  profesor con edición) lo ve abierto: para revisar, usar una cuenta de estudiante. Con `perfilm2` + `aperturam2`
  (v1.21.10), al terminar el perfil se matricula en el Módulo 2 y aparece «Ir al Módulo 2». Ambos se aplican con
  `configurar_modulo1.php --apertura=AAAA-MM-DD --modulo2=ID`.
- `classes/profile.php` — consentimiento versionado (`RU-CONS-002`):
  `has_consent()` compara contra `disclosure_version()` (hash de los 4
  antecedentes de transparencia) y fuerza reconsentimiento si cambian. **No
  debe tener excepción por rol** — ni siquiera para el admin del sitio; ya se
  quitó una vez un `if (is_siteadmin($userid)) return true;` que contradecía
  el requisito.
- `classes/kb_store.php` — versión del recurso citado y de la base de
  conocimiento (`RU-PRIV-006`), se guarda en cada interacción.
- `cli/preparar_curso.php` — crea las actividades del puente en un curso.
  El campo correcto para el código de actividad en `create_module()` es
  **`cmidnumber`**, no `idnumber` (ese se ignora en silencio).
- `cli/configurar_modulo1.php` + `classes/site_setup.php` — configuración del Módulo 1 que el plugin no trae en su código
  (ajustes, HTML adicional del sitio, `allowstealth`, curso sin «Avisos», enlaces reescritos al sitio/curso de destino y
  finalización de las actividades del recorrido). Idempotente, con `--simular`. Va junto con la copia base del curso
  (`deploy/curso/Modulo1_curso_base.mbz`, sin datos de personas; se regenera con `cli/exportar_curso.php`). Guía:
  `docs/GUIA_INSTALAR_MODULO1.md`. **Todo cambio de configuración manual en un servidor debe pasar también por este
  guion**, o el siguiente servidor no lo tendrá.

## Códigos del Anexo G

El cliente identifica cada recurso de una unidad con un código fijo
(`U1-LF-01` lectura, `U1-CA-01` caso, `U1-ER-01` ejemplo, `U1-QF-01` quiz,
`U1-QF-01-P01`…`P10` preguntas). Estos van en el campo **"Número de
identificación"** de la actividad en Moodle. Sin ese código, el asistente
funciona pero esa actividad no genera eventos de trazabilidad Anexo G. Al
tocar algo de trazabilidad, el catálogo completo de 25 códigos está en
`Documentos Cliente/.../6.7. ... Anexo G ....docx` y replicado en
`docs/Spec_Asistente_IA_para_IDE.md`.
