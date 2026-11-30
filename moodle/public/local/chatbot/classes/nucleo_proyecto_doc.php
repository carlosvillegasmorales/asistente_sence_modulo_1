<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Textos del proyecto integrador del Modulo 1 «Nucleo del Ecosistema» (pestana 4), textuales: problema propuesto
 * (documento 4.1), formulario (4.2) y rubrica con sus indicadores y dimensiones (4.3, secciones 1 y 2). ARCHIVO
 * GENERADO por tools/libreria/generar_proyecto_nucleo.py desde los Word del cliente: no editarlo a mano.
 */
class nucleo_proyecto_doc {

    /** @var string Huella de los textos (cambia si cambian los Word). */
    const HUELLA = 'b603977547db';

    /** @var array Problema propuesto: titulo, contexto y encargo (con los espacios entre corchetes), intro y viñetas del encargo, objetivo, actividades A a F y entrega 1 a 4. */
    const PROBLEMA = [
        'titulo' => 'Rediseño de un aprendizaje esperado de su curso de aplicación con enfoque en competencias',
        'contexto' => 'Usted es persona facilitadora del curso [nombre del curso de aplicación], que se imparte en modalidad [modalidad] a [descripción del grupo participante] en [tipo de institución] del sector [sector y especialidad].',
        'encargo' => 'La [institución o empresa] ha decidido actualizar el curso con enfoque en competencias. Ha observado que las personas participantes logran responder preguntas sobre los contenidos, pero no siempre aplican lo aprendido en las situaciones de trabajo, y quiere que el curso prepare para el desempeño que el sector requiere.',
        'intro' => 'Se le encomienda rediseñar un aprendizaje esperado del curso, asegurando que:',
        'vinetas' => ['el aprendizaje esperado exprese un desempeño observable, derivado del referente del curso;', 'las actividades sean coherentes con los principios de la formación con enfoque en competencias y se desarrollen en escenarios reales o simulados del trabajo;', 'las estrategias didácticas sean pertinentes al aprendizaje esperado, al grupo y a las condiciones del curso, e integren conocimientos, habilidades técnicas y habilidades socioemocionales;', 'la evaluación sea auténtica, basada en criterios y evidencias, e incluya realimentación continua;', 'usted prevea cómo revisará su propia práctica y qué ajustará si los resultados no son los esperados.'],
        'objetivo' => 'El proyecto busca que usted demuestre cómo el diseño de una situación de aprendizaje alineada con el enfoque en competencias, desde el referente hasta la evaluación y la reflexión sobre la propia práctica, contribuye a que las personas participantes desarrollen los conocimientos, habilidades y actitudes que su trabajo requiere. Es evidencia para su desarrollo profesional y la base de su plan de desarrollo; no certifica competencias.',
        'actividades_intro' => 'Desarrolle las siguientes actividades en el formulario del proyecto. Entre paréntesis se indica la unidad de la ruta base que apoya cada componente.',
        'actividades' => [
            'A' => [
                'titulo' => 'Contexto y referente (ficha de perfil)',
                'items' => [
                    'a' => 'Describa el curso y el grupo participante con los datos que condicionan el diseño: modalidad, duración, recursos y características de las personas.',
                    'b' => 'Identifique el referente del curso (perfil ChileValora y UCL, plan formativo SENCE o requerimiento laboral) y explique qué desempeño laboral atiende y por qué es pertinente para el grupo.',
                ],
            ],
            'B' => [
                'titulo' => 'Aprendizaje esperado y criterios (unidad 1)',
                'items' => [
                    'a' => 'Formule el aprendizaje esperado con un verbo de acción, el objeto y la condición.',
                    'b' => 'Defina al menos tres criterios de evaluación que expresen desempeños observables.',
                ],
            ],
            'C' => [
                'titulo' => 'Situación de aprendizaje (unidad 1)',
                'items' => [
                    'a' => 'Proponga una secuencia de actividades con inicio, desarrollo y cierre, en un escenario real o simulado del trabajo.',
                    'b' => 'Justifique cada actividad por el criterio que permite practicar, considerando al grupo, y explique qué principios del enfoque en competencias se expresan en el diseño.',
                ],
            ],
            'D' => [
                'titulo' => 'Estrategia didáctica (unidad 2)',
                'items' => [
                    'a' => 'Identifique las estrategias que articulan la situación de aprendizaje y verifique sus condiciones de aplicación en su curso.',
                    'b' => 'Explique su aporte a conocimientos, habilidades técnicas y habilidades socioemocionales.',
                ],
            ],
            'E' => [
                'titulo' => 'Evaluación y realimentación (unidad 3)',
                'items' => [
                    'a' => 'Defina para cada criterio la evidencia, el instrumento de evaluación y el momento en que se aplicará.',
                    'b' => 'Describa la evaluación diagnóstica y la formativa, y su función en el curso.',
                    'c' => 'Explique cómo, cuándo y por quién se realimentará, y cómo esa realimentación orientará la mejora.',
                ],
            ],
            'F' => [
                'titulo' => 'Reflexión y ajustes (unidad 4)',
                'items' => [
                    'a' => 'Analice las decisiones de diseño más importantes y sus riesgos.',
                    'b' => 'Defina qué evidencia de su práctica registrará al implementar la situación de aprendizaje, con qué herramienta, y qué ajustes hará si un criterio no se logra.',
                ],
            ],
        ],
        'entrega' => [
            1 => 'Revise la rúbrica (sección 5) y el ejemplo de proyecto completado. Luego complete el formulario del proyecto en Moodle. Puede guardar y volver las veces que necesite. Extensión orientadora: entre 1.500 y 2.500 palabras; puede adjuntar un archivo complementario, como un instrumento de evaluación.',
            2 => 'Autoevalúese con la rúbrica (componente G del formulario) y envíe el proyecto. El asistente aplica la rúbrica y publica una página de realimentación por criterio, con el nivel de integración del proyecto.',
            3 => 'Si lo desea, entregue una versión revisada, que vuelve a recibir realimentación. Es especialmente recomendable si algún criterio quedó en el nivel inicial.',
            4 => 'Los criterios en los niveles inicial o en desarrollo pasan como brechas a su plan de desarrollo profesional (pestaña 5). Puede usar herramientas de IA como apoyo, pero el proyecto debe reflejar su curso y sus decisiones.',
        ],
    ];

    /** @var array Criterio 1 a 7 => nombre, ubicacion, componente, niveles (4 a 1), indicadores y dimensiones. */
    const RUBRICA = [
        1 => [
            'nombre' => 'Contexto y referente',
            'ubicacion' => 'Contexto · componente A',
            'componente' => 'A',
            'niveles' => [
                4 => 'Describe el curso y el grupo con los datos que condicionan el diseño (modalidad, duración, recursos, características de las personas), identifica el referente y explica qué desempeño laboral atiende y por qué es pertinente.',
                3 => 'Describe el curso, el grupo y el referente, y señala el desempeño laboral que atiende, aunque omite algún dato que condiciona el diseño.',
                2 => 'Describe el curso de manera general; el referente o el desempeño laboral que atiende no se identifican con claridad.',
                1 => 'No describe el curso de aplicación o lo hace sin datos del grupo ni del referente.',
            ],
            'indicadores' => ['Describe el curso de aplicación: especialidad, modalidad, duración, recursos y grupo participante.', 'Identifica el referente: perfil ChileValora o UCL, plan formativo SENCE o requerimiento laboral.', 'Explica qué desempeño laboral atiende el curso y por qué es pertinente para el grupo.'],
            'dimensiones' => ['D1'],
        ],
        2 => [
            'nombre' => 'Aprendizaje esperado y criterios',
            'ubicacion' => 'Unidad 1 · componente B',
            'componente' => 'B',
            'niveles' => [
                4 => 'El aprendizaje esperado tiene un solo verbo de acción, objeto y condición, es observable y se deriva del referente. Define al menos tres criterios, que expresan desempeños observables, cubren el aprendizaje esperado y pueden verificarse con una evidencia.',
                3 => 'El aprendizaje esperado tiene verbo de acción, objeto y condición y se relaciona con el referente. Define al menos tres criterios observables, aunque alguno no es verificable directamente o no cubre una parte del aprendizaje esperado.',
                2 => 'El aprendizaje esperado usa un verbo que alude a un proceso interno (conocer, comprender) o carece de condición; define menos de tres criterios, o los criterios describen contenidos o actividades en lugar de desempeños.',
                1 => 'No formula un aprendizaje esperado, o enuncia un tema o contenido; no define criterios.',
            ],
            'indicadores' => ['Formula el aprendizaje esperado con un verbo de acción, objeto y condición, observable y derivado del referente.', 'Define al menos tres criterios de evaluación que expresan desempeños observables del aprendizaje esperado.'],
            'dimensiones' => ['D1', 'D2'],
        ],
        3 => [
            'nombre' => 'Situación de aprendizaje',
            'ubicacion' => 'Unidad 1 · componente C',
            'componente' => 'C',
            'niveles' => [
                4 => 'La secuencia tiene inicio, desarrollo y cierre, en un escenario real o simulado del trabajo, con tiempos y recursos viables. Cada actividad se justifica por el criterio que permite practicar, considera las características del grupo y se explicitan los principios del enfoque que expresa.',
                3 => 'La secuencia es completa y está situada en un escenario del trabajo; la justificación se refiere al aprendizaje esperado, pero no a cada criterio, no considera al grupo o no explicita los principios del enfoque.',
                2 => 'La secuencia está incompleta o las actividades no permiten practicar el desempeño; la justificación se basa en rasgos generales («participativa», «dinámica»).',
                1 => 'Describe actividades aisladas, sin secuencia ni relación con el aprendizaje esperado.',
            ],
            'indicadores' => ['Propone una secuencia de actividades con inicio, desarrollo y cierre, en un escenario real o simulado.', 'Justifica las actividades por su aporte al aprendizaje esperado y a sus criterios, considerando al grupo.', 'Explica qué principios de la formación con enfoque en competencias se expresan en el diseño.'],
            'dimensiones' => ['D2'],
        ],
        4 => [
            'nombre' => 'Estrategia didáctica',
            'ubicacion' => 'Unidad 2 · componente D',
            'componente' => 'D',
            'niveles' => [
                4 => 'Selecciona estrategias centradas en el aprendizaje, verifica sus condiciones de aplicación con los datos del curso (modalidad, duración, grupo, recursos) y explica su aporte a conocimientos, habilidades técnicas y habilidades socioemocionales.',
                3 => 'Selecciona estrategias pertinentes y explica su aporte, pero no verifica todas sus condiciones de aplicación o no considera alguno de los tres tipos de aprendizaje.',
                2 => 'Nombra estrategias activas sin justificar su pertinencia para el aprendizaje esperado o el grupo, o elige una estrategia cuyas condiciones no se cumplen en el curso.',
                1 => 'No identifica una estrategia o la estrategia es expositiva y centrada en la enseñanza.',
            ],
            'indicadores' => ['Selecciona una o más estrategias centradas en el aprendizaje y verifica sus condiciones de aplicación en el curso.', 'Explica su aporte a conocimientos, habilidades técnicas y habilidades socioemocionales.'],
            'dimensiones' => ['D3'],
        ],
        5 => [
            'nombre' => 'Evaluación y evidencias',
            'ubicacion' => 'Unidad 3 · componente E',
            'componente' => 'E',
            'niveles' => [
                4 => 'Para cada criterio define una evidencia de desempeño o producto, un instrumento coherente con ella y el momento de evaluación; incluye evaluación diagnóstica, formativa y sumativa con funciones diferenciadas.',
                3 => 'Define evidencias e instrumentos coherentes para la mayoría de los criterios e incluye los tres momentos, aunque alguno sin función clara.',
                2 => 'Las evidencias o instrumentos no permiten observar el desempeño (por ejemplo, solo pruebas de contenido), o falta la evaluación formativa.',
                1 => 'No define cómo se evaluará, o la evaluación no se relaciona con el aprendizaje esperado.',
            ],
            'indicadores' => ['Define para cada criterio la evidencia, el instrumento y el momento de evaluación.', 'Incluye evaluación diagnóstica, formativa y sumativa con funciones diferenciadas.'],
            'dimensiones' => ['D4', 'D6'],
        ],
        6 => [
            'nombre' => 'Realimentación',
            'ubicacion' => 'Unidad 3 · componente E',
            'componente' => 'E',
            'niveles' => [
                4 => 'Define cómo, cuándo y por quién se realimenta, con instancias formales e informales; la realimentación reconoce logros, precisa brechas por criterio, orienta acciones y permite a la persona responder.',
                3 => 'Define cuándo y cómo se realimenta y su orientación a la mejora, pero no precisa la relación con los criterios o no incluye la respuesta de la persona.',
                2 => 'Menciona que se realimentará sin precisar cómo ni cuándo, o la realimentación se limita a la nota.',
                1 => 'No considera realimentación.',
            ],
            'indicadores' => ['Define cómo, cuándo y por quién se realimentará: quien facilita, pares o la propia persona.', 'Explica cómo la realimentación orienta la mejora del desempeño y del proceso.'],
            'dimensiones' => ['D5'],
        ],
        7 => [
            'nombre' => 'Reflexión y ajustes',
            'ubicacion' => 'Unidad 4 · componente F',
            'componente' => 'F',
            'niveles' => [
                4 => 'Analiza las decisiones de diseño y sus riesgos, define qué evidencia de su práctica registrará y con qué herramienta, y prevé ajustes concretos y verificables ante resultados insuficientes en un criterio.',
                3 => 'Reflexiona sobre sus decisiones y prevé ajustes, pero no define con qué evidencia o herramienta revisará su práctica, o los ajustes son generales.',
                2 => 'La reflexión describe lo que hará sin analizar sus decisiones, o los ajustes no se relacionan con los criterios.',
                1 => 'No incluye reflexión ni ajustes.',
            ],
            'indicadores' => ['Reflexiona sobre las decisiones de diseño adoptadas y sus riesgos.', 'Define qué evidencia de su práctica registrará y qué ajustes hará ante resultados insuficientes en un criterio.'],
            'dimensiones' => ['D7', 'D8'],
        ],
    ];

    /** @var array Formulario: intro y, por componente A a G, titulo, instruccion, apoyo, tablas y parrafos. */
    const FORMULARIO = [
        'intro' => 'Complete los componentes A a G en los espacios indicados. Los textos entre corchetes describen lo que se espera en cada espacio. El formulario trae los datos de su curso de aplicación desde su ficha de perfil; confírmelos o actualícelos. Puede guardar y volver las veces que necesite.',
        'componentes' => [
            'A' => [
                'titulo' => 'Contexto y referente',
                'instruccion' => 'describa el curso de aplicación con los datos que condicionan el diseño, identifique el referente y explique qué desempeño laboral atiende.',
                'apoyo' => 'ficha de perfil; lectura de la unidad 1, apartado 4.',
                'tablas' => [[['Campo', 'Respuesta'], ['Nombre del curso, plan formativo o módulo', 'Desde la ficha de perfil'], ['Especialidad y sector', 'Desde la ficha de perfil'], ['Modalidad y duración', 'Modalidad; horas totales y horas del aprendizaje esperado elegido'], ['Grupo participante', 'Número de personas, experiencia, escolaridad, edad, otras características relevantes'], ['Recursos disponibles', 'Espacios, equipos, materiales, plataforma'], ['Referente', 'Perfil ChileValora y UCL, plan formativo SENCE o requerimiento de la empresa o institución'], ['Desempeño laboral que atiende y pertinencia', 'Qué deberán hacer las personas en su trabajo y por qué es pertinente para este grupo. 60 a 120 palabras']]],
                'parrafos' => [],
            ],
            'B' => [
                'titulo' => 'Aprendizaje esperado y criterios de evaluación',
                'instruccion' => 'formule un aprendizaje esperado de su curso con un verbo de acción, el objeto y la condición, y defina al menos tres criterios de evaluación observables, como establece el manual de elaboración de planes formativos de SENCE.',
                'apoyo' => 'lectura de la unidad 1, apartados 1, 4 y 6.',
                'tablas' => [[['Elemento', 'Respuesta'], ['Verbo', 'Un verbo de acción, en infinitivo'], ['Objeto', 'Sobre qué recae la acción'], ['Condición', 'Según qué estándar, procedimiento o contexto'], ['Aprendizaje esperado completo', 'Verbo + objeto + condición'], ['Relación con el referente', 'Qué parte del referente traduce']], [['N.º', 'Criterio de evaluación'], ['a', 'Desempeño observable'], ['b', 'Desempeño observable'], ['c', 'Desempeño observable'], ['d', 'Opcional']]],
                'parrafos' => [],
            ],
            'C' => [
                'titulo' => 'Situación de aprendizaje',
                'instruccion' => 'proponga la secuencia de actividades en un escenario real o simulado del trabajo, justifique cada actividad por el criterio que permite practicar, considerando al grupo, y explique qué principios del enfoque en competencias se expresan en el diseño.',
                'apoyo' => 'lectura y caso de la unidad 1.',
                'tablas' => [[['Momento', 'Actividad y qué hacen las personas participantes', 'Recursos', 'Tiempo', 'Criterio que practica'], ['Inicio', '', '', '', ''], ['Desarrollo', '', '', '', ''], ['Desarrollo', '', '', '', ''], ['Cierre', '', '', '', '']]],
                'parrafos' => ['Justificación de la secuencia', 'Por qué estas actividades permiten lograr el aprendizaje esperado y sus criterios con este grupo, y qué principios del enfoque en competencias se expresan en el diseño. 100 a 200 palabras'],
            ],
            'D' => [
                'titulo' => 'Estrategia didáctica',
                'instruccion' => 'identifique las estrategias que articulan la situación de aprendizaje, verifique sus condiciones de aplicación en su curso y explique su aporte.',
                'apoyo' => 'lectura y caso de la unidad 2.',
                'tablas' => [[['Estrategia', 'Condiciones de aplicación verificadas en el curso', 'Por qué es pertinente para el aprendizaje esperado y el grupo'], ['', 'Modalidad, duración, grupo, recursos', ''], ['', '', '']], [['Aporte a conocimientos', 'Aporte a habilidades técnicas', 'Aporte a habilidades socioemocionales'], ['', '', '']]],
                'parrafos' => [],
            ],
            'E' => [
                'titulo' => 'Evaluación y realimentación',
                'instruccion' => 'defina para cada criterio la evidencia, el instrumento y el momento de evaluación; describa la evaluación diagnóstica y la formativa; y explique cómo, cuándo y por quién se realimentará.',
                'apoyo' => 'lectura y caso de la unidad 3. Puede adjuntar el instrumento como archivo complementario.',
                'tablas' => [[['Criterio', 'Evidencia (desempeño o producto)', 'Instrumento', 'Momento'], ['a', '', 'Pauta de cotejo, rúbrica, portafolio u otro', 'Formativa o sumativa'], ['b', '', '', ''], ['c', '', '', '']], [['Elemento', 'Respuesta'], ['Evaluación diagnóstica', 'Qué línea base recoge y qué ajustes permite'], ['Evaluación formativa', 'Cuándo y cómo se observa el avance; incluye autoevaluación o evaluación entre pares si corresponde'], ['Realimentación', 'Cómo, cuándo y por quién; cómo orienta la mejora y cómo responde la persona. 60 a 120 palabras']]],
                'parrafos' => [],
            ],
            'F' => [
                'titulo' => 'Reflexión y ajustes',
                'instruccion' => 'analice las decisiones de diseño más importantes y sus riesgos, defina qué evidencia de su práctica registrará al implementar y qué ajustes hará si un criterio no se logra.',
                'apoyo' => 'lectura y caso de la unidad 4.',
                'tablas' => [[['Elemento', 'Respuesta'], ['Decisiones clave y sus riesgos', 'Dos o tres decisiones, por qué las tomó y qué podría fallar. 80 a 150 palabras'], ['Evidencia de su práctica y herramienta', 'Qué registrará (resultados por criterio, observaciones, opiniones del grupo) y con qué herramienta: diario, observación entre pares, registro de evidencias'], ['Ajustes previstos', 'Si el logro de un criterio es insuficiente: qué cambiará, cuándo y cómo verificará el efecto']]],
                'parrafos' => [],
            ],
            'G' => [
                'titulo' => 'Autoevaluación con la rúbrica',
                'instruccion' => 'marque su nivel en cada criterio de la rúbrica y comente brevemente por qué.',
                'apoyo' => '',
                'tablas' => [[['Criterio', 'Destacado', 'Logrado', 'En desarrollo', 'Inicial', 'Comentario'], ['1. Contexto y referente', '☐', '☐', '☐', '☐', ''], ['2. Aprendizaje esperado y criterios', '☐', '☐', '☐', '☐', ''], ['3. Situación de aprendizaje', '☐', '☐', '☐', '☐', ''], ['4. Estrategia didáctica', '☐', '☐', '☐', '☐', ''], ['5. Evaluación y evidencias', '☐', '☐', '☐', '☐', ''], ['6. Realimentación', '☐', '☐', '☐', '☐', ''], ['7. Reflexión y ajustes', '☐', '☐', '☐', '☐', '']], [['Archivo complementario (opcional)', 'Nombre del archivo y qué contiene']]],
                'parrafos' => [],
            ],
        ],
    ];

}
