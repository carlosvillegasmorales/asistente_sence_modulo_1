# Arquitectura del Módulo 1 - Interfases {ruta: todas}

**MÓDULO 1 · DOCUMENTO DE DISEÑO**

**Arquitectura del Módulo 1. Núcleo central: autoaprendizaje adaptativo de las personas facilitadoras**

Secuencia de seis pestañas, rol del asistente, entradas y salidas

Propósito: describe la arquitectura del Módulo 1: sus seis pestañas, el rol único del asistente y las entradas y salidas de cada etapa. Como en los Módulos 2 y 3, un solo asistente trabaja por etapas dentro de Moodle y entrega sus productos en páginas Moodle, para que la persona facilitadora los revise, edite o pida ajustes.

## SECCIÓN 1. Definición funcional {ruta: todas}

El Módulo 1 es la puerta de entrada de las personas facilitadoras a la suite. Fortalece sus capacidades para planificar, implementar y evaluar la formación con enfoque en competencias, de manera adaptativa a su perfil y a sus brechas. No certifica competencias laborales.

| Elemento | Definición |
| --- | --- |
| Usuario principal | La persona facilitadora de cursos de capacitación y formación en oficios: docente, relator o relatora, tutor o tutora, o profesional que diseña, implementa y evalúa aprendizajes de personas adultas. |
| Referentes | Ocupacional: perfil ChileValora de la persona facilitadora, con tres unidades de competencia (planificar la acción formativa, facilitar el proceso de enseñanza y aprendizaje, y evaluar las competencias adquiridas). Conceptual: manual EDECOMP de SENCE. |
| Resultado esperado | Analiza un curso propio y formula un proyecto que evidencia alineamiento entre referente ocupacional, aprendizaje esperado, criterios, actividades, estrategia, evidencias, instrumento, realimentación y mejora. |
| Lógica adaptativa | Dos capas: una ruta base común, con los mismos aprendizajes esperados y criterios para todas las personas y contenidos contextualizados a su perfil y diagnóstico; y una ruta individual de apoyos adaptativos, definida en el plan de desarrollo profesional (PDP). |
| Asistente IA | Un solo asistente con un único rol transversal, la mentoría metodológica (sección 9). Trabaja dentro de Moodle, como en los Módulos 2 y 3, sin chat conversacional. |
| Relación con la suite | Prepara el trabajo en los Módulos 2 y 3. Los resultados de esos módulos realimentan el PDP, que se mantiene vivo durante toda la trayectoria. |

## SECCIÓN 2. La secuencia de seis pestañas {ruta: n1 n6}

Cada pestaña cumple una función del ecosistema y entrega un producto que habilita la siguiente. En todas interviene el mismo asistente, con el mismo rol.

| Pestaña | Función | Qué genera el asistente | Se habilita |
| --- | --- | --- | --- |
| 1. Bienvenida y perfilamiento | Comprensión | Página de bienvenida personalizada con la ruta y su calendario estimado | Desde el primer acceso |
| 2. Diagnóstico autoaplicado | Interpretación | Página de resultados con la matriz de brechas | Con la ficha de perfil completa |
| 3. Ruta formativa base | Facilitación | Lectura, caso, propuesta de solución y quiz de cada unidad | Con el diagnóstico respondido |
| 4. Proyecto integrador | Realimentación | Realimentación del proyecto por criterio de la rúbrica | Con las cuatro unidades completadas |
| 5. PDP y apoyos adaptativos | Generación | PDP editable, con microcápsulas, casos y desafíos | Con la realimentación del proyecto |
| 6. Articulación con el ecosistema | Acompañamiento | Propuestas de actualización del PDP con resultados de los Módulos 2 y 3 | Con el PDP validado (cierre del módulo) |

### 2.1 Reglas de progresión

**•** Las pestañas y las etapas se recorren en orden; el asistente no avanza sin la confirmación de la persona. Se puede volver a cualquier pestaña completada.

**•** Las cuatro unidades de la ruta base son obligatorias para todas las personas, con los mismos aprendizajes esperados y criterios.

**•** El Módulo 1 se cierra cuando existen el proyecto revisado con su realimentación y el PDP validado por la persona facilitadora.

**•** La pestaña 6 permanece abierta después del cierre: el PDP se sigue actualizando mientras la persona trabaja en los Módulos 2 y 3.

## SECCIÓN 3. Pestaña 1 · Bienvenida y perfilamiento {ruta: n1}

Orienta a la persona facilitadora, informa las condiciones de uso de la IA y recoge su perfil, que es la fuente clave para contextualizar todos los recursos que genera el asistente.

| Función | Comprensión |
| --- | --- |
| Entradas | Ficha de perfil en línea y aceptación de las condiciones de uso responsable de la IA. |
| Salidas | Perfil de la persona facilitadora y página de bienvenida personalizada. |
| Recursos Moodle | Página de presentación del módulo, página de trabajo con el asistente y condiciones de uso de la IA, formulario de perfil y aceptación de condiciones. |

### 3.1 Cómo avanza el trabajo

**1.** Presentación del módulo, su relación con la suite y el tiempo estimado de cada pestaña.

**2.** Condiciones de uso responsable de la IA, privacidad y alcance del módulo (no certifica competencias), con aceptación explícita.

**3.** Ficha de perfil, de unos cinco minutos. El nombre y el correo se toman de Moodle.

**4.** El asistente genera una página de bienvenida con la ruta, su calendario estimado según el tiempo disponible y la forma de trabajo: qué productos entregará y cómo pedir ajustes.

### 3.2 Ficha de perfil

| Bloque | Campos | Qué contextualiza |
| --- | --- | --- |
| Contexto de desempeño | Rol, tipo de institución, sector y especialidad, tipo de programa y modalidad | Escenario de los ejemplos, del caso y de las situaciones del quiz; estrategias y evidencias viables |
| Participantes | Tamaño habitual de los grupos y características de las personas participantes | Condiciones de diversidad y de viabilidad en el caso y el quiz |
| Trayectoria | Años de experiencia, formación previa en el enfoque y familiaridad con perfiles ChileValora y planes formativos SENCE | Lenguaje, tipo de ejemplo y grado de introducción de la lectura |
| Aplicación | Curso en que aplicará lo aprendido, tiempo semanal disponible y expectativas | Base del caso y del proyecto integrador; calendario de la ruta y dimensión del PDP |

**Regla:** el perfil define el escenario de los productos; el diagnóstico, su profundidad. Ninguno modifica el aprendizaje esperado ni los criterios. Si un dato del perfil es impreciso, el asistente usa un escenario general y lo señala con la marca [REVISAR].

## SECCIÓN 4. Pestaña 2 · Diagnóstico autoaplicado {ruta: n2}

Identifica fortalezas y brechas metodológicas con una autoevaluación guiada. No es un examen: no tiene peso de aprobación ni consecuencias administrativas.

| Función | Interpretación |
| --- | --- |
| Entradas | Respuestas al instrumento: 35 ítems de frecuencia, ocho situaciones de aplicación, priorización de hasta tres ámbitos y una pregunta de autoanálisis. |
| Salidas | Página de resultados con la matriz de brechas: nivel por dimensión, alertas y prioridades. |
| Recursos Moodle | Formulario del diagnóstico y página de resultados generada por el asistente. |

### 4.1 Ocho dimensiones

| Dimensión | Unidad | Se observa después en |
| --- | --- | --- |
| D1. Comprensión del enfoque de competencias | 1 | Módulo 2: ficha ex ante y diseño |
| D2. Diseño de actividades de aprendizaje | 1 | Módulo 2: diseño y secuencia |
| D3. Estrategias didácticas activas | 2 | Módulo 2: estrategia · Módulo 3: realización de lo diseñado |
| D4. Evaluación del aprendizaje con enfoque en competencias | 3 | Módulo 2: plan e instrumentos · Módulo 3: logro por criterio |
| D5. Realimentación del aprendizaje | 3 | Módulo 2: plan de evaluación · Módulo 3: registro de implementación |
| D6. Uso de evidencias y portafolios | 3 | Módulo 3: registro y evaluación ex post |
| D7. Reflexión sobre la práctica | 4 | Módulo 3: documento de reflexión (fase 4) |
| D8. Planificación de mejoras en el desempeño profesional | 4 | Módulo 3: plan de desarrollo (fase 4) · PDP |

El uso responsable de la IA se aborda en la pestaña 1 y en las condiciones de trabajo con el asistente; no forma parte del diagnóstico.

### 4.2 Cómo avanza el trabajo

**1.** La persona responde el instrumento en Moodle, en unos 20 minutos.

**2.** Se calculan dos niveles por dimensión: el declarado, a partir de los ítems de frecuencia, y el demostrado, a partir de la situación de aplicación. El nivel final es el menor de ambos.

**3.** El asistente genera la página de resultados: matriz de brechas, fortalezas, alertas y hasta tres prioridades. Si lo declarado y lo demostrado no coinciden, lo plantea con respeto como un punto a explorar.

**4.** La persona revisa la página y puede agregar comentarios sobre su contexto o pedir una revisión en el formulario de ajustes.

| Nivel final | Profundidad de los productos de la ruta base |
| --- | --- |
| Inicial | Lectura con más ejemplos guiados y pasos explícitos; caso acotado, situado en la práctica de la propia persona. |
| Intermedio | Versión estándar de los cuatro productos, situada en el curso de aplicación declarado. |
| Avanzado | Caso con más restricciones o de alcance institucional; situaciones de quiz de mayor complejidad. |

**Regla:** el diagnóstico no clasifica a la persona como competente o no competente; describe necesidades de apoyo en un momento de su desarrollo profesional.

## SECCIÓN 5. Pestaña 3 · Ruta formativa base {ruta: n3u1e1 n3u1e2 n3u1e3 n3u1e4 n3u2e1 n3u2e2 n3u2e3 n3u2e4 n3u3e1 n3u3e2 n3u3e3 n3u3e4 n3u4e1 n3u4e2 n3u4e3 n3u4e4}

Nivela a todas las personas facilitadoras en cuatro unidades obligatorias. Cada unidad tiene un aprendizaje esperado y tres criterios de evaluación, comunes para todas; el asistente genera sus contenidos contextualizados al perfil y al diagnóstico de cada persona.

| Función | Facilitación |
| --- | --- |
| Entradas | Perfil (pestaña 1), matriz de brechas (pestaña 2), aprendizaje esperado y criterios de la unidad, formatos de los cuatro productos y documentos de referencia de cada unidad (lectura, y caso con propuesta de solución y quiz), cargados en el conocimiento del asistente. |
| Salidas | Cuatro productos por unidad, respuestas a los quizzes y dificultades recurrentes por criterio. |
| Recursos Moodle | Una sección por unidad con cuatro páginas generadas por el asistente (una por etapa) y un cuestionario Moodle. |

### 5.1 Cuatro unidades

| Unidad | Unidad de competencia (ChileValora) | Base en EDECOMP | Dimensiones |
| --- | --- | --- | --- |
| 1. Formación con enfoque en competencias y diseño de actividades de aprendizaje | Planificar la acción formativa | Módulo Cero; Módulo Uno, 2 | D1, D2 |
| 2. Estrategias didácticas para el aprendizaje en la formación laboral, técnica y profesional | Facilitar el proceso de enseñanza y aprendizaje | Módulo Uno | D3 |
| 3. Evaluación del aprendizaje con enfoque en competencias | Evaluar las competencias adquiridas | Módulo Dos | D4, D5, D6 |
| 4. Reflexión sobre la práctica docente y de facilitación para el desarrollo profesional | Transversal (mejora continua) | Módulo Cero, 3 y 4.5; Módulo Dos, 1.6 | D7, D8 |

Los aprendizajes esperados y criterios de cada unidad están en la Matriz de consistencia de las cuatro unidades. Cada unidad tiene dos documentos de referencia, anclados en EDECOMP y en el perfil ChileValora, que son la fuente conceptual y el modelo de sus productos.

### 5.2 Las cuatro etapas de cada unidad

El asistente entrega cada etapa en una página Moodle y espera la confirmación de la persona para generar la siguiente. Cada página indica el contexto usado (sector, modalidad, curso de aplicación y nivel) y cada producto sigue su formato.

| Etapa | Qué entrega el asistente | Cómo se contextualiza |
| --- | --- | --- |
| 1. Lectura | Texto base de la unidad, organizado según el aprendizaje esperado y sus criterios. | Ejemplos del sector y la modalidad de la persona; introducción y andamiaje según su trayectoria y su nivel en las dimensiones de la unidad. |
| 2. Caso de estudio | Situación realista de capacitación, con tareas de análisis asociadas a los criterios y una sección editable opcional para el análisis de la persona. | Situado en el curso de aplicación o en un curso como el de la persona, con su grupo y su modalidad; complejidad según el nivel. |
| 3. Propuesta de solución | Respuesta esperada por tarea, que modela el razonamiento sin ser la única respuesta posible. | Decisiones viables en las condiciones declaradas; explicita los errores frecuentes de las dimensiones con brecha. |
| 4. Quiz formativo | Diez preguntas de selección múltiple, cinco conceptuales y cinco minicasos de transferencia, con realimentación por alternativa. | Situaciones distintas del caso, en el sector y la modalidad de la persona, que cubren todos los criterios. |

**Reglas:** la ruta base no incluye microactividades de transferencia ni apoyos adaptativos; estos se definen en el PDP. El quiz es formativo, sin peso de aprobación, y se configura como cuestionario Moodle. Una unidad se completa al responder el quiz.

## SECCIÓN 6. Pestaña 4 · Proyecto integrador {ruta: n4}

Evidencia la transferencia del enfoque al curso de aplicación declarado en el perfil. Cada unidad aporta un componente, y su estructura reproduce, en pequeño, la lógica de diseño del Módulo 2, por lo que funciona como puente hacia ese módulo.

| Función | Realimentación |
| --- | --- |
| Entradas | Proyecto en formulario estructurado, autoevaluación con la rúbrica y, si se quiere, un archivo complementario. |
| Salidas | Página de realimentación por criterio, nivel de integración y brechas persistentes, que pasan al PDP. |
| Recursos Moodle | Problema propuesto contextualizado, ejemplo de proyecto con su realimentación (archivo incrustado en la presentación, que se abre en una página nueva con un botón), tarea con formulario estructurado, rúbrica visible y página de realimentación generada por el asistente. |

### 6.1 Contenido del proyecto

| Componente | Contenido |
| --- | --- |
| A. Contexto | Curso de aplicación: especialidad, grupo, modalidad, recursos y referente; desempeño laboral que atiende y su pertinencia. |
| B y C. Unidad 1 | Aprendizaje esperado con verbo, objeto y condición; al menos tres criterios de evaluación; situación de aprendizaje justificada por los criterios y por los principios del enfoque. |
| D. Unidad 2 | Estrategia didáctica, con sus condiciones de aplicación verificadas y su aporte a conocimientos, habilidades técnicas y socioemocionales. |
| E. Unidad 3 | Evidencia, instrumento y momento por criterio; evaluación diagnóstica y formativa; realimentación prevista. |
| F. Unidad 4 | Reflexión sobre las decisiones adoptadas, evidencia de la práctica que se registrará y ajustes previstos ante resultados insuficientes. |
| G. Autoevaluación | Nivel en cada criterio de la rúbrica, con un comentario. |

### 6.2 Cómo avanza el trabajo

**1.** La persona revisa el problema propuesto, contextualizado con su ficha de perfil, la rúbrica y el ejemplo.

**2.** Completa el formulario y se autoevalúa con la rúbrica.

**3.** El asistente aplica la rúbrica de siete criterios y cuatro niveles, y publica la realimentación en el formato estándar (sección 9.3) con el nivel de integración del proyecto.

**4.** La persona puede entregar una versión revisada, que vuelve a recibir realimentación; es recomendable si algún criterio quedó en el nivel inicial.

**5.** Las brechas que persisten se registran como insumo del PDP.

**Regla:** el asistente no crea criterios nuevos ni califica con criterios ocultos: aplica solo la rúbrica oficial. La aprobación formal, cuando exista, sigue las reglas institucionales y la revisión humana.

## SECCIÓN 7. Pestaña 5 · PDP y apoyos adaptativos {ruta: n5 n5u1 n5u2 n5u3 n5u4}

Traduce toda la evidencia del módulo en un plan de desarrollo profesional visible, editable y trazable en Moodle, con los apoyos adaptativos de cada meta: microcápsulas, casos y desafíos.

| Función | Generación |
| --- | --- |
| Entradas | Matriz de brechas (pestaña 2), resultados de los quizzes (pestaña 3), realimentación del proyecto (pestaña 4), tiempo disponible (perfil) y preferencia de tipo de apoyo. |
| Salidas | PDP validado por la persona facilitadora, con su versión, el estado de cada meta y sus apoyos adaptativos. |
| Recursos Moodle | Página del PDP con secciones editables, formulario de preferencias de apoyo, formulario de solicitud de ajustes y páginas de microcápsulas, casos y desafíos generadas por el asistente. |

### 7.1 Estructura del PDP

| Campo | Descripción |
| --- | --- |
| Brecha priorizada y evidencia de origen | Dimensión y dato que la sustenta: diagnóstico, quiz o proyecto. |
| Meta y prioridad | Meta concreta, observable y con plazo; prioridad alta, media o de profundización. |
| Apoyos adaptativos | Microcápsulas, casos y desafíos generados por el asistente para esa meta, según la preferencia de apoyo y el tiempo disponible. |
| Evidencia de avance y plazo | Producto o actividad que mostrará el avance, y su plazo, editable. |
| Estado | Pendiente, en curso, evidencia presentada o completada. |

### 7.2 Cómo avanza el trabajo

**1.** La persona indica su preferencia de tipo de apoyo: cápsula breve, ejemplos aplicados, plantillas, actividades guiadas de reflexión o realimentación sobre productos.

**2.** El asistente publica una propuesta de PDP con las brechas priorizadas por la evidencia del módulo, privilegiando lo demostrado en los quizzes y el proyecto por sobre lo declarado. Lo que necesita confirmación aparece con la marca [REVISAR].

**3.** La persona edita directamente las secciones editables (metas, plazos, evidencias de avance) y acepta o descarta cada meta.

**4.** Si quiere un cambio que requiere al asistente, lo solicita en el formulario de ajustes, indicando qué meta, microcápsula, caso o desafío cambiar y por qué. El asistente publica la versión ajustada.

**5.** Con el PDP validado se cierra el Módulo 1. Cada versión queda registrada: qué cambió, por qué y con qué evidencia.

**Regla:** no hay chat conversacional. Toda interacción con el asistente ocurre en Moodle: secciones editables, marcas [REVISAR] y solicitudes de ajuste.

## SECCIÓN 8. Pestaña 6 · Articulación con el ecosistema {ruta: n6}

Orienta el paso a los módulos instrumentales y mantiene el PDP vivo: los resultados de los Módulos 2 y 3 vuelven al PDP como nueva evidencia de la práctica.

| Función | Acompañamiento |
| --- | --- |
| Entradas | Resultados de la persona en los Módulos 2 y 3. |
| Salidas | Propuestas de actualización del PDP y recomendación del próximo paso en la suite. |
| Recursos Moodle | Página de acceso a los módulos, vista del PDP vigente y página de propuestas de actualización generada por el asistente. |

### 8.1 Cómo los Módulos 2 y 3 realimentan el PDP

| Fuente | Resultado | Dimensiones | Efecto en el PDP |
| --- | --- | --- | --- |
| Módulo 2 · Etapa 0 | Ítems críticos observados en la ficha ex ante | D1 | Refuerza o crea metas sobre la relación entre referente ocupacional y aprendizaje esperado. |
| Módulo 2 · Etapa 8 | Criterios de la rúbrica técnica del diseño (secuencia, estrategia, materiales, plan de evaluación, instrumentos y factibilidad) | D1 a D6, según criterio | Crea, prioriza o cierra metas en la dimensión que corresponde a cada criterio. |
| Módulo 3 · Fases 1 y 2 | Logro por criterio, observaciones al registro y tipo de ajuste | D3 a D6 | Refuerza metas de estrategia, evaluación, realimentación y uso de evidencias. |
| Módulo 3 · Fase 4 | Lecciones aprendidas y plan de desarrollo del documento de reflexión | D7, D8 | Actualiza las metas de reflexión y mejora profesional y marca las metas logradas. |

La correspondencia detallada por criterio está en el documento PDP, apoyos adaptativos y articulación. Cuando llega un nuevo resultado, el asistente publica una propuesta de actualización con la marca [REVISAR]; la persona facilitadora la acepta, la edita o la descarta. Los resultados de los Módulos 2 y 3 nunca se usan para sancionar: son evidencia para el desarrollo profesional.

## SECCIÓN 9. El asistente: un solo rol transversal {ruta: todas}

El asistente tiene un rol único para todo el módulo: la mentoría metodológica. Acompaña el desarrollo profesional de la persona facilitadora generando, realimentando y ajustando productos a partir de su evidencia, siempre dentro de Moodle.

### 9.1 Mentoría metodológica

| Elemento | Definición |
| --- | --- |
| Nombre | Asistente de desarrollo profesional de la persona facilitadora. |
| Rol | Mentor o mentora metodológica en el enfoque de competencias: orienta, modela y realimenta, sin decidir por la persona. |
| Propósito | Fortalecer las capacidades de la persona facilitadora para alinear referente, aprendizajes, estrategias, evidencias, instrumentos y mejora en sus propios cursos. |
| Base de su trabajo | La ficha de perfil, el diagnóstico, los aprendizajes esperados y criterios de cada unidad, la rúbrica del proyecto, los formatos de sus productos y los documentos de referencia de cada unidad. |
| Cómo actúa en cada pestaña | Personaliza la bienvenida (1), interpreta el diagnóstico (2), genera los contenidos de la ruta (3), realimenta el proyecto (4), propone y ajusta el PDP (5) e integra los resultados de los Módulos 2 y 3 (6). |
| Qué no hace | No conversa como chatbot, no responde los quizzes por la persona, no certifica, no emite diagnósticos psicológicos, laborales o personales y no crea criterios fuera de la rúbrica. |

### 9.2 Interacción en Moodle y reglas de IA gobernada

**• Productos en páginas Moodle:** cada salida del asistente se publica como una página Moodle, como en los Módulos 2 y 3.

**• Trabajo por etapas:** el asistente no avanza sin la confirmación de la persona.

**• Tres formas de intervenir:** secciones editables, marcas [REVISAR] que piden confirmación y solicitudes de ajuste en un formulario.

**• La persona facilitadora decide:** toda propuesta se puede aceptar, editar o descartar.

**• Fuentes trazables:** el asistente cita EDECOMP y el documento de referencia del módulo con página; el contenido técnico o normativo que no provenga de ellos lleva la marca [REVISAR].

**• Instrumentos y reglas explícitos:** el diagnóstico, la rúbrica, los formatos y los criterios de priorización del PDP son visibles.

**• Lenguaje de apoyo y datos mínimos:** sin etiquetas estigmatizantes; el asistente recibe solo la información necesaria, con identificadores seudonimizados.

### 9.3 Formato estándar de realimentación

| Campo | Contenido |
| --- | --- |
| Fortaleza observada | Qué está bien resuelto y en qué evidencia se sustenta. |
| Aspecto a mejorar | Qué criterio presenta una brecha o una ausencia. |
| Por qué importa | Consecuencia formativa o evaluativa de esa brecha. |
| Acción sugerida | Ajuste concreto y viable. |
| Vínculo con el PDP | Meta o apoyo que se crea, actualiza o prioriza. |

## SECCIÓN 10. Datos, dashboard y documentos de diseño {ruta: ninguna}

El Módulo 1 usa el mismo modelo de dashboard que los Módulos 2 y 3, con tres vistas.

| Vista | Indicadores principales |
| --- | --- |
| Individual (persona facilitadora) | Avance por pestaña y etapa, nivel por dimensión, resultados de quizzes por criterio, realimentación del proyecto, estado de las metas del PDP y avisos de pendientes. |
| Agregada (coordinación) | Finalización por pestaña, distribución de niveles y alertas por dimensión, errores recurrentes en quizzes por criterio, calidad de los proyectos por criterio de la rúbrica, metas del PDP propuestas, aceptadas y completadas. |
| Calidad del agente (administración) | Solicitudes de ajuste por producto, marcas [REVISAR] confirmadas o corregidas, propuestas aceptadas o editadas y percepción de utilidad del asistente. |

### 10.1 Documentos de diseño del módulo

| Documento | Contenido |
| --- | --- |
| Matriz de consistencia de las cuatro unidades | Aprendizajes esperados y criterios, referentes, dimensiones, foco de los productos y documentos de referencia de las unidades. |
| Documentos de referencia de las unidades | Lectura, y caso con propuesta de solución y quiz, de cada una de las cuatro unidades. |
| Ficha de perfil e instrumento diagnóstico | Campos del perfil, reglas de contextualización, instrumento, interpretación y uso de los resultados. |
| Formatos de los productos de la ruta base | Estructura, contextualización, ajuste por nivel y control de calidad de la lectura, el caso, la propuesta de solución y el quiz. |
| Proyecto integrador | Problema propuesto, formulario, rúbrica y pauta de aplicación, y ejemplo con su realimentación. |
| PDP, apoyos adaptativos y articulación | Priorización y formato del PDP, formatos de la microcápsula, el caso breve y el desafío, y reglas de actualización con los Módulos 2 y 3. |
| Prompt maestro del asistente | Rol, reglas y procedimiento por pestaña. |
