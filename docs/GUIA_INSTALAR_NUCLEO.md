# Guía: instalar el Módulo 1 «Núcleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras»

El Núcleo viaja en el mismo plugin que los Módulos 2 y 3 (`moodle/public/local/chatbot/`, desde `M1-v1.36.0`; completo hasta la
Fase 6 desde `M1-v1.42.0`; el tablero según la propuesta del cliente desde `M1-v1.43.0`). Reemplaza al Módulo 1 anterior **por curso**: el motor viejo (chat de tres modos, actividades
`M1-PASO-*`) sigue funcionando en sus cursos mientras haya personas en ellos. Lo que **no** viaja, a propósito: la clave del
proveedor de IA, las claves de los servidores, las personas y su avance.

| Pieza | Qué es | Dónde está |
|---|---|---|
| 1. El plugin | Página de las seis pestañas, tablero, clases, idiomas y migración (12 tablas `local_chatbot_nucleo_*`) | `moodle/public/local/chatbot/` |
| 2. La librería | Arquitectura, matriz, documentos de referencia de las cuatro unidades, formatos, ficha e instrumento, proyecto, PDP y articulación, y el perfil ChileValora del facilitador (18 documentos, enrutados por tarea) | `deploy/libreria_nucleo/` (no viaja con el plugin: se sube aparte) |
| 3. El curso | El curso del cliente con sus seis secciones (curso 10 en el VPS del cliente; copia en el curso 25 del VPS propio) | Ya existe en el servidor |
| 4. La configuración | Lista de cursos del Núcleo, chat oculto, botones al final de cada sección, interruptor y cursos de los Módulos 2 y 3 | `cli/configurar_nucleo.php` |

## Qué necesita para funcionar

- **El curso con sus seis secciones** («Bienvenida y Perfilamiento», «Diagnóstico Autoaplicado», «Ruta Formativa Base», «Proyecto
  Integrador», «PDP y Apoyos Adaptativos» y «Articulación con otros Módulos del Ecosistema»). Los botones se ubican por el nombre
  de la sección, no por id.
- **La clave del proveedor de IA** configurada en el plugin (la misma de los otros módulos).
- **El interruptor `nucleo` encendido** y el curso en el ajuste `nucleocursos`: los pone `configurar_nucleo.php`.
- Para la pestaña 6, los **cursos de los Módulos 2 y 3** (opcional: sin ellos, la pestaña no muestra los enlaces).

## Pasos

1. **Instalar el plugin** (respaldo antes, y los verificadores **antes** de migrar; ver «Patrón de despliegue» en `CLAUDE.md`):
   ```bash
   php admin/cli/purge_caches.php --lang          # solo idiomas: así las cadenas nuevas no salen como [[clave]]
   for f in local/chatbot/cli/verificar_*.php; do php $f; done
   php admin/cli/upgrade.php --non-interactive    # crea las tablas local_chatbot_nucleo_* que falten
   php admin/cli/purge_caches.php
   ```
2. **Cargar la librería** en el ámbito `nucleo` (la carpeta se sube aparte; es idempotente y tiene `--simular`):
   ```bash
   php local/chatbot/cli/cargar_libreria.php --dir=/ruta/a/libreria_nucleo --ambito=nucleo --simular
   php local/chatbot/cli/cargar_libreria.php --dir=/ruta/a/libreria_nucleo --ambito=nucleo
   ```
   La clave de la parte E del diagnóstico y la correspondencia de ítems van con `{ruta: ninguna}`: el asistente nunca las recibe
   (las calcula el código). `verificar_libreria_nucleo.php` comprueba el reparto por tarea.
3. **Configurar el curso** (idempotente; primero con `--simular`):
   ```bash
   php local/chatbot/cli/configurar_nucleo.php --curso=ID --simular
   php local/chatbot/cli/configurar_nucleo.php --curso=ID --encender --modulo2=ID_M2 --modulo3=ID_M3
   ```
   Además de los botones y los ajustes, crea las **condiciones de habilitación** de la Especificación TI §2: cinco actividades
   ocultas (`NC-PASO-*`) que el plugin marca solo, la restricción de acceso de las pestañas 2 a 6 y la finalización del curso.
   Para retirarlas: `--sin-condiciones`. Las restricciones no se ven con una cuenta de administración o de profesorado con
   edición: revisarlas con una cuenta de estudiante.
   **Correrlo de nuevo después de restaurar el curso.**

## Qué hace cada pestaña

| Pestaña | Qué hace el código | Qué hace el asistente |
|---|---|---|
| 1. Bienvenida y perfilamiento | Condiciones de uso (con la regla de reconsentimiento de RU-CONS-002), ficha P1–P13 y calendario | Bienvenida personalizada |
| 2. Diagnóstico | Instrumento, niveles declarado, demostrado y final, alertas, prioridades y matriz de brechas | Síntesis del diagnóstico |
| 3. Ruta base | Unidades, aprendizaje esperado y criterios fijos, nivel de cada unidad, apertura de etapas, avisos de formato; en el quiz, orden de los ítems, clave repartida, controles de formato, corrección del intento, brecha por criterio y GIFT | Lectura, caso, propuesta de solución y los diez ítems del quiz con su realimentación |
| 4. Proyecto integrador | Problema contextualizado, formulario A–G, regla 2, puntaje, nivel de integración, contraste y brechas | Nivel y realimentación de cada criterio |
| 5. PDP y apoyos | Evidencia por dimensión, prioridades, metas, espera, apoyo de cada meta, plazo y validación | Metas, microcápsulas, casos breves, desafíos y su realimentación |
| 6. Articulación | Resultados de los Módulos 2 y 3, dimensiones y reglas de actualización | Propuesta de actualización y próximo paso en la suite |

El **tablero** usa el mismo panel de los Módulos 2 y 3 (tarjetas de indicadores, barras con su valor y «Descargar PDF») y sigue la
«Propuesta de dashboard del Módulo 1» del cliente (`tablero_nucleo.php?courseid=ID`, enlace «Ver mi
avance» al pie de cada pestaña): vista individual (la persona, con sus avisos), vista acumulada (capacidad `viewanalytics`, sin
nombres, con filtros de organismo ejecutor —el campo institución del perfil de Moodle—, cohorte —grupos del curso—, sector,
modalidad y período; con un filtro que deja menos de cinco personas no se muestra nada) y calidad del agente (capacidad
`managekb`, con las siete alertas y la **revisión experta** de una muestra de proyectos, a ciegas). La **encuesta breve** de
ocho preguntas aparece al validar el PDP (pestaña 5). Los **diez avisos** salen por la tarea `send_nucleo_notices` (cada hora,
proveedor `avisonucleo`).

## Interruptores y ajustes (Administración → Plugins → Plugins locales → Asistente IA)

| Nombre | Para qué | Por defecto |
|---|---|---|
| `nucleo` | Las seis pestañas en los cursos de `nucleocursos` | Apagado (lo enciende `configurar_nucleo.php --encender`) |
| `tableronucleo` | Tablero y encuesta de utilidad | Encendido |
| `avisosnucleo` | Avisos de pendientes por notificaciones | Encendido |
| `nucleocursos` | Cursos donde funciona el Núcleo | Lo pone el guion |
| `nochatcourses` | Oculta el chat flotante en el curso (el Núcleo trabaja en páginas) | Lo pone el guion |
| `nucleom2curso`, `nucleom3curso` | Cursos a los que enlaza la pestaña 6 | 0 (sin enlace) |
| `nucleoplazoficha`, `nucleoplazodiagnostico`, `nucleoplazounidad`, `nucleoplazoproyecto`, `nucleoplazopdp`, `nucleoplazopropuesta` | Plazos «X» de los avisos de la propuesta de dashboard (los define el cliente) | 7 |

## Lista de prueba con una cuenta de estudiante

Quien ignora restricciones (administración, profesorado con edición) ve el curso distinto: probar con una cuenta de estudiante.

1. Pestaña 1: sin aceptar las condiciones no se guarda la ficha; con la ficha completa aparece la bienvenida y el calendario.
2. Pestaña 2: guardar a medias y volver; enviar con todo respondido; revisar la matriz de brechas y la síntesis.
3. Pestaña 3: la unidad 1 abre la lectura; el caso y la propuesta se abren al confirmar la etapa anterior; «Mi análisis» se guarda.
   El quiz (etapa 4) se abre al confirmar la propuesta: enviar sin responder todo avisa lo que falta; al enviar se ven la
   respuesta correcta y la realimentación de cada alternativa; el primer intento completa la unidad y abre la siguiente;
   «Responder de nuevo» no cambia el resultado del primer intento; «Descargar en formato GIFT» baja el archivo.
4. Pestañas 4 a 6: se abren en orden (quiz de las cuatro unidades → proyecto realimentado → PDP validado).
5. Pedir un ajuste en una página, confirmar y corregir una marca REVISAR, y comprobar que el tablero lo cuenta. Editar una página
   con «Editar» (editor de Moodle) y guardar; escribir «Mi análisis» con formato (negrita, lista) y ver que se muestra igual al
   lado de la propuesta.
6. Responder la pregunta de una microcápsula (la respuesta y la realimentación se ven al responder) y la encuesta al validar
   el PDP; con una cuenta de gestión, revisar un proyecto de la muestra en «Calidad del agente».

## Limitaciones conocidas

- **Decisiones por confirmar con el cliente** (detalle en `docs/PLAN_MODULO1_NUEVO.md`): tramos del nivel de integración (D-5),
  correspondencia del Módulo 3 (Fases 1 y 2) con D3 a D6, la pregunta de preferencia de apoyo, la extensión de la lectura y los
  textos de condiciones y botones.
- El plugin no tiene proveedor de privacidad de Moodle (`classes/privacy`), ni para el Núcleo ni para los otros módulos.
- El SPEC (`tools/matriz/datos_v5.py`) y el manual de facilitadores describen el Módulo 1 anterior.
