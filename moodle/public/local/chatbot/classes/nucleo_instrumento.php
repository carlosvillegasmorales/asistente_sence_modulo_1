<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Instrumento diagnostico del Modulo 1 «Nucleo del Ecosistema» (documento 3, secciones 3 y 4), textual. ARCHIVO GENERADO
 * por tools/libreria/generar_instrumento_nucleo.py desde el Word del cliente: no editarlo a mano. La clave de la parte E
 * vive aqui (los niveles los calcula nucleo_diagnostico); el asistente no la recibe.
 */
class nucleo_instrumento {

    /** @var string Huella del instrumento (cambia si cambia el Word): se guarda con cada diagnostico. */
    const HUELLA = 'ec6a68e32f8d';

    const PRESENTACION = ['Este instrumento apoya el diagnóstico de sus fortalezas y brechas en la formación con enfoque en competencias. Tiene fines formativos y de desarrollo profesional: no evalúa su desempeño contractual ni lo califica. Sus resultados permiten contextualizar la ruta del módulo y priorizar los ámbitos de su plan de desarrollo profesional.', 'En las partes A a D, responda pensando en lo que ocurre con mayor frecuencia en su trabajo, no en una experiencia puntual. En la parte E, elija la alternativa que mejor represente lo que usted haría. Tiempo estimado: 20 minutos.', 'Escala de las partes A a D: 1 = Nunca · 2 = Rara vez · 3 = Algunas veces · 4 = Frecuentemente · 5 = Siempre.'];

    const PARTES = [
        'A' => [
            'titulo' => 'Planificación y diseño de la evaluación para el aprendizaje',
            'pregunta' => 'si identificó dificultades frecuentes en esta parte, señale brevemente en qué aspecto de la planificación o del diseño de la evaluación le resulta más difícil avanzar.',
        ],
        'B' => [
            'titulo' => 'Implementación de estrategias y evaluación para el aprendizaje',
            'pregunta' => 'si identificó dificultades frecuentes en esta parte, señale qué factores inciden más en ellas (por ejemplo, tiempo, recursos, diversidad del grupo o carga administrativa).',
        ],
        'C' => [
            'titulo' => 'Evaluación, análisis de resultados y realimentación',
            'pregunta' => 'si identificó dificultades frecuentes en esta parte, señale qué tipo de análisis o de realimentación le resulta más complejo realizar.',
        ],
        'D' => [
            'titulo' => 'Portafolio de evidencias, reflexión y desarrollo profesional',
            'pregunta' => '',
        ],
    ];

    const ITEMS = [
        1 => [
            'texto' => 'Identifico los conocimientos, habilidades técnicas y habilidades socioemocionales que las y los participantes deben desarrollar para alcanzar los aprendizajes esperados.',
            'dimension' => 'D1',
            'parte' => 'A',
        ],
        2 => [
            'texto' => 'Organizo secuencias de actividades que permiten avanzar progresivamente hacia el logro de los aprendizajes esperados.',
            'dimension' => 'D2',
            'parte' => 'A',
        ],
        3 => [
            'texto' => 'Determino momentos oportunos para evaluar aprendizajes previos, monitorear el proceso y valorar resultados finales.',
            'dimension' => 'D4',
            'parte' => 'A',
        ],
        4 => [
            'texto' => 'Defino formas y momentos específicos para entregar realimentación a las y los participantes durante el proceso de aprendizaje.',
            'dimension' => 'D5',
            'parte' => 'A',
        ],
        5 => [
            'texto' => 'Identifico con claridad los criterios de evaluación que deben ser observados en cada instancia evaluativa.',
            'dimension' => 'D4',
            'parte' => 'A',
        ],
        6 => [
            'texto' => 'Determino los productos, desempeños o evidencias que mejor permiten verificar el logro de los criterios de evaluación.',
            'dimension' => 'D4',
            'parte' => 'A',
        ],
        7 => [
            'texto' => 'Selecciono instrumentos de evaluación coherentes con los aprendizajes esperados, los criterios de evaluación y el contexto de aplicación.',
            'dimension' => 'D4',
            'parte' => 'A',
        ],
        8 => [
            'texto' => 'Elaboro indicadores, reactivos o pautas de evaluación ajustados al contexto real o simulado en que se desarrollará el aprendizaje.',
            'dimension' => 'D4',
            'parte' => 'A',
        ],
        9 => [
            'texto' => 'Considero diferencias de contexto, ritmo y características del grupo al diseñar actividades e instancias de evaluación.',
            'dimension' => 'D2',
            'parte' => 'A',
        ],
        10 => [
            'texto' => 'Organizo mis cursos a partir de los desempeños que las personas deben demostrar en su trabajo, más que a partir de la secuencia de contenidos.',
            'dimension' => 'D1',
            'parte' => 'A',
        ],
        11 => [
            'texto' => 'Relaciono los aprendizajes esperados de mis cursos con el perfil ocupacional, las unidades de competencia laboral o el plan formativo de referencia.',
            'dimension' => 'D1',
            'parte' => 'A',
        ],
        12 => [
            'texto' => 'Implemento las actividades de capacitación de acuerdo con la planificación y con las características reales del grupo participante.',
            'dimension' => 'D2',
            'parte' => 'B',
        ],
        13 => [
            'texto' => 'Aplico diversas estrategias de mediación de aprendizajes para favorecer el desarrollo de conocimientos, habilidades técnicas y habilidades socioemocionales.',
            'dimension' => 'D3',
            'parte' => 'B',
        ],
        14 => [
            'texto' => 'Ajusto la ejecución de las secuencias de aprendizaje de acuerdo con los ritmos y necesidades del grupo.',
            'dimension' => 'D3',
            'parte' => 'B',
        ],
        15 => [
            'texto' => 'Dispongo oportunamente de recursos, materiales, herramientas, equipamiento o infraestructura requeridos para el desarrollo de las actividades.',
            'dimension' => 'D3',
            'parte' => 'B',
        ],
        16 => [
            'texto' => 'Implemento la evaluación como un proceso continuo que acompaña el aprendizaje y no solo como aplicación puntual de pruebas o pautas.',
            'dimension' => 'D4',
            'parte' => 'B',
        ],
        17 => [
            'texto' => 'Integro heteroevaluación, autoevaluación o coevaluación cuando la naturaleza del aprendizaje lo hace pertinente.',
            'dimension' => 'D4',
            'parte' => 'B',
        ],
        18 => [
            'texto' => 'Recopilo evidencias de aprendizaje de manera ordenada durante el desarrollo de la capacitación.',
            'dimension' => 'D6',
            'parte' => 'B',
        ],
        19 => [
            'texto' => 'Organizo y sistematizo la información recogida para apoyar decisiones pedagógicas durante el proceso formativo.',
            'dimension' => 'D6',
            'parte' => 'B',
        ],
        20 => [
            'texto' => 'Ajusto mis decisiones metodológicas cuando la evidencia muestra dificultades de aprendizaje en el grupo.',
            'dimension' => 'D8',
            'parte' => 'B',
        ],
        21 => [
            'texto' => 'Establezco el nivel de aprendizaje alcanzado por las y los participantes a partir de aprendizajes esperados, criterios de evaluación y evidencias disponibles.',
            'dimension' => 'D4',
            'parte' => 'C',
        ],
        22 => [
            'texto' => 'Analizo resultados individuales y grupales para comprender cómo se comporta el proceso evaluativo.',
            'dimension' => 'D6',
            'parte' => 'C',
        ],
        23 => [
            'texto' => 'Utilizo los resultados de la evaluación para revisar la efectividad de las actividades, secuencias e instrumentos aplicados.',
            'dimension' => 'D7',
            'parte' => 'C',
        ],
        24 => [
            'texto' => 'Elaboro realimentación comprensible y útil para que las y los participantes identifiquen logros y oportunidades de mejora.',
            'dimension' => 'D5',
            'parte' => 'C',
        ],
        25 => [
            'texto' => 'Recojo opiniones, juicios o sugerencias de las y los participantes para introducir mejoras en futuras acciones formativas.',
            'dimension' => 'D8',
            'parte' => 'C',
        ],
        26 => [
            'texto' => 'Distingo entre dificultades asociadas al aprendizaje de las y los participantes y dificultades asociadas al diseño o implementación de la capacitación.',
            'dimension' => 'D7',
            'parte' => 'C',
        ],
        27 => [
            'texto' => 'Tomo decisiones de mejora a partir de los resultados evaluativos y de la realimentación disponible.',
            'dimension' => 'D8',
            'parte' => 'C',
        ],
        28 => [
            'texto' => 'Promuevo que las y los participantes usen la realimentación recibida para mejorar sus productos o desempeños.',
            'dimension' => 'D5',
            'parte' => 'C',
        ],
        29 => [
            'texto' => 'Oriento a las y los participantes sobre el propósito de su portafolio y la manera de organizar evidencias de aprendizaje.',
            'dimension' => 'D6',
            'parte' => 'D',
        ],
        30 => [
            'texto' => 'Oriento a las y los participantes para revisar integralmente su portafolio e identificar áreas de mejora y crecimiento.',
            'dimension' => 'D6',
            'parte' => 'D',
        ],
        31 => [
            'texto' => 'Promuevo que las y los participantes utilicen la evidencia reunida para reconocer avances y proyectar mejoras.',
            'dimension' => 'D6',
            'parte' => 'D',
        ],
        32 => [
            'texto' => 'Mantengo mi propio registro o portafolio de evidencias sobre mi práctica de facilitación para revisar y mejorar futuros procesos formativos.',
            'dimension' => 'D7',
            'parte' => 'D',
        ],
        33 => [
            'texto' => 'Reflexiono sistemáticamente sobre la relación entre diseño, implementación, evaluación y resultados de aprendizaje en mi práctica.',
            'dimension' => 'D7',
            'parte' => 'D',
        ],
        34 => [
            'texto' => 'Identifico ámbitos prioritarios de fortalecimiento profesional a partir de evidencia de mi propia práctica.',
            'dimension' => 'D8',
            'parte' => 'D',
        ],
        35 => [
            'texto' => 'Convierto esa reflexión en decisiones o metas concretas de mejora profesional.',
            'dimension' => 'D8',
            'parte' => 'D',
        ],
    ];

    const INSTRUCCION_E = 'Lea cada situación y elija la alternativa que mejor responda a sus condiciones. Todas las alternativas describen prácticas posibles; una sola es la más adecuada para la situación planteada.';

    const SITUACIONES = [
        'S1' => [
            'enunciado' => 'Un curso de atención al cliente tiene como aprendizaje esperado «Atender requerimientos de clientes según el protocolo de servicio de la empresa». El facilitador lo ha organizado en cinco sesiones expositivas sobre tipos de clientes, comunicación y protocolo, con una prueba escrita final. ¿Qué cambio es más pertinente?',
            'alternativas' => [
                'a' => 'Agregar sesiones sobre las habilidades socioemocionales del servicio, porque el aprendizaje esperado integra conocimientos, habilidades y actitudes que hoy no se abordan.',
                'b' => 'Reemplazar la prueba escrita por una evaluación práctica con rúbrica, manteniendo las sesiones expositivas que entregan la base conceptual del protocolo.',
                'c' => 'Reorganizar el curso en torno a situaciones de atención en que las personas apliquen el protocolo, y evaluar ese desempeño con criterios explícitos.',
                'd' => 'Mantener la estructura e incorporar una guía resumida del protocolo, para que cada participante pueda consultarla cuando atienda clientes en su puesto de trabajo.',
            ],
        ],
        'S2' => [
            'enunciado' => 'El aprendizaje esperado es «Instalar un enchufe domiciliario según la norma eléctrica vigente». El grupo tiene 18 personas: algunas ya trabajan como ayudantes eléctricos y otras nunca han manipulado una instalación. ¿Qué secuencia de actividades es más adecuada?',
            'alternativas' => [
                'a' => 'Demostración del procedimiento por el facilitador, práctica individual en tableros de simulación y evaluación final con una pauta de verificación de los pasos de la norma.',
                'b' => 'Diagnóstico breve de entrada, práctica en parejas que combinan distinta experiencia en tableros de simulación con pauta de verificación y cierre con análisis de errores.',
                'c' => 'Revisión inicial de la norma y del procedimiento con apoyo de un video, y un cuestionario de verificación de los pasos antes de pasar a la práctica en el taller.',
                'd' => 'Práctica en tableros de simulación desde el inicio, con la norma disponible para consulta, para que cada persona avance según su propia experiencia previa.',
            ],
        ],
        'S3' => [
            'enunciado' => 'Un curso e-learning asincrónico de prevención de riesgos en bodega se dirige a trabajadoras y trabajadores que rotan por turnos. Se espera que identifiquen los riesgos de su propio puesto de trabajo. ¿Qué estrategia es más pertinente?',
            'alternativas' => [
                'a' => 'Aula invertida: materiales de estudio previos y una sesión sincrónica en que el grupo analiza situaciones de riesgo con apoyo del facilitador.',
                'b' => 'Simulación en línea de una bodega tipo, en que cada persona identifica riesgos y recibe realimentación automática sobre sus respuestas.',
                'c' => 'Foro asincrónico en que cada persona describe una situación de riesgo que ha vivido y comenta las situaciones descritas por otras dos personas.',
                'd' => 'Análisis de fotografías de su propio puesto, en que cada persona identifica riesgos y propone medidas, con realimentación del tutor.',
            ],
        ],
        'S4' => [
            'enunciado' => 'El criterio de evaluación es «Registra la recepción de mercadería en el sistema, verificando cantidades contra la guía de despacho». ¿Qué evidencia e instrumento son más coherentes con este criterio?',
            'alternativas' => [
                'a' => 'Desempeño en una recepción simulada en el sistema, observado con una pauta de cotejo que incluye verificar cantidades contra la guía.',
                'b' => 'Desempeño en una recepción simulada en el sistema, observado con una escala de apreciación sobre rapidez, orden y trato con el transportista.',
                'c' => 'Informe escrito en que la persona describe paso a paso el procedimiento de recepción, evaluado con una rúbrica de completitud y precisión.',
                'd' => 'Prueba de selección múltiple con guías de despacho que presentan diferencias, en que la persona elige cómo registrar cada discrepancia.',
            ],
        ],
        'S5' => [
            'enunciado' => 'Una participante entrega un plan de trabajo que identifica bien las tareas y los plazos, pero no indica quién es responsable de cada tarea. ¿Qué realimentación es más útil para que mejore su producto?',
            'alternativas' => [
                'a' => '«Su plan identifica las tareas y los plazos. Le sugiero revisar nuevamente la guía del producto y completar los elementos que faltan antes de la próxima entrega.»',
                'b' => '«El plan cumple los criterios de tareas y plazos, pero no el de asignación de responsables, por lo que obtiene tres de cinco puntos en la rúbrica.»',
                'c' => '«Buen trabajo en general. Para la próxima entrega, recuerde que un plan de trabajo completo incluye tareas, plazos, responsables y recursos.»',
                'd' => '«Identificó bien las tareas y los plazos. Falta indicar quién realiza cada una: complete esa columna según los roles del equipo y vuelva a entregarlo.»',
            ],
        ],
        'S6' => [
            'enunciado' => 'Una facilitadora de un curso de cocina de 40 horas quiere usar un portafolio de evidencias para apoyar el aprendizaje de las personas participantes. ¿Qué práctica es más adecuada?',
            'alternativas' => [
                'a' => 'Definir al inicio las evidencias por criterio y revisar el portafolio completo al cierre del curso, con una rúbrica que valore cada evidencia.',
                'b' => 'Definir al inicio las evidencias por criterio, revisarlas en hitos del curso y pedir a cada persona una breve reflexión sobre sus avances.',
                'c' => 'Pedir que registren con fotografías cada preparación del curso y revisar en hitos la cantidad y calidad de las imágenes reunidas.',
                'd' => 'Pedir que incorporen las fichas técnicas y las pautas de cada sesión, para disponer de un registro completo del trabajo del curso.',
            ],
        ],
        'S7' => [
            'enunciado' => 'Al terminar un curso, el 40 % de las personas no logró el criterio de lectura de planos. ¿Cuál es el primer paso de reflexión más pertinente para el facilitador?',
            'alternativas' => [
                'a' => 'Comparar el resultado con el de cursos anteriores del mismo plan formativo, para determinar si el porcentaje de logro está dentro de lo habitual.',
                'b' => 'Ajustar la actividad de lectura de planos para el próximo curso, agregando ejercicios prácticos y más tiempo de práctica guiada.',
                'c' => 'Revisar las evidencias por criterio y por actividad, para distinguir si la dificultad fue de aprendizaje, de diseño o de implementación.',
                'd' => 'Aplicar una encuesta a las personas participantes sobre la claridad de las explicaciones y la utilidad de los materiales de lectura de planos.',
            ],
        ],
        'S8' => [
            'enunciado' => 'En su registro de práctica, una facilitadora detecta que en sus tres últimos cursos la realimentación sobre los productos llegó tarde. ¿Qué meta de mejora está mejor formulada?',
            'alternativas' => [
                'a' => '«En los próximos dos cursos, realimentar cada producto en un máximo de 48 horas y verificar en mi registro si mejoran las segundas entregas.»',
                'b' => '«Durante el próximo semestre, mejorar la oportunidad de mi realimentación, priorizando los productos de mayor peso en la evaluación final de cada curso.»',
                'c' => '«Completar este año un curso sobre realimentación formativa y aplicar en mis próximos cursos las técnicas que allí aprenda.»',
                'd' => '«Acordar con la coordinación una reducción de productos por curso, para disponer de más tiempo para revisarlos y realimentarlos.»',
            ],
        ],
    ];

    const INSTRUCCION_F = '¿En qué ámbitos considera que requiere mayor fortalecimiento actualmente? Seleccione hasta tres.';

    const PREGUNTA_FINAL = 'En breves palabras, ¿considera que sus prácticas de facilitación y evaluación se orientan hacia una formación con enfoque en competencias? Si su respuesta es positiva, mencione una o dos evidencias concretas de su práctica habitual. Si considera que aún tiene brechas importantes, señale las principales.';

    const DIMENSIONES = [
        'D1' => 'Comprensión del enfoque de competencias',
        'D2' => 'Diseño de actividades de aprendizaje',
        'D3' => 'Estrategias didácticas activas',
        'D4' => 'Evaluación del aprendizaje con enfoque en competencias',
        'D5' => 'Realimentación del aprendizaje',
        'D6' => 'Uso de evidencias y portafolios',
        'D7' => 'Reflexión sobre la práctica',
        'D8' => 'Planificación de mejoras en el desempeño profesional',
    ];

    const CORRESPONDENCIA = [
        'D1' => [
            'items' => [1, 10, 11],
            'situacion' => 'S1',
            'unidad' => 1,
        ],
        'D2' => [
            'items' => [2, 9, 12],
            'situacion' => 'S2',
            'unidad' => 1,
        ],
        'D3' => [
            'items' => [13, 14, 15],
            'situacion' => 'S3',
            'unidad' => 2,
        ],
        'D4' => [
            'items' => [3, 5, 6, 7, 8, 16, 17, 21],
            'situacion' => 'S4',
            'unidad' => 3,
        ],
        'D5' => [
            'items' => [4, 24, 28],
            'situacion' => 'S5',
            'unidad' => 3,
        ],
        'D6' => [
            'items' => [18, 19, 22, 29, 30, 31],
            'situacion' => 'S6',
            'unidad' => 3,
        ],
        'D7' => [
            'items' => [23, 26, 32, 33],
            'situacion' => 'S7',
            'unidad' => 4,
        ],
        'D8' => [
            'items' => [20, 25, 27, 34, 35],
            'situacion' => 'S8',
            'unidad' => 4,
        ],
    ];

    const CLAVE = [
        'S1' => [
            'dimension' => 'D1',
            'puntos' => [
                'c' => 2,
                'b' => 1,
                'a' => 0,
                'd' => 0,
            ],
        ],
        'S2' => [
            'dimension' => 'D2',
            'puntos' => [
                'b' => 2,
                'a' => 1,
                'c' => 0,
                'd' => 0,
            ],
        ],
        'S3' => [
            'dimension' => 'D3',
            'puntos' => [
                'd' => 2,
                'b' => 1,
                'a' => 0,
                'c' => 0,
            ],
        ],
        'S4' => [
            'dimension' => 'D4',
            'puntos' => [
                'a' => 2,
                'b' => 1,
                'c' => 0,
                'd' => 0,
            ],
        ],
        'S5' => [
            'dimension' => 'D5',
            'puntos' => [
                'd' => 2,
                'b' => 1,
                'a' => 0,
                'c' => 0,
            ],
        ],
        'S6' => [
            'dimension' => 'D6',
            'puntos' => [
                'b' => 2,
                'a' => 1,
                'c' => 0,
                'd' => 0,
            ],
        ],
        'S7' => [
            'dimension' => 'D7',
            'puntos' => [
                'c' => 2,
                'b' => 1,
                'a' => 0,
                'd' => 0,
            ],
        ],
        'S8' => [
            'dimension' => 'D8',
            'puntos' => [
                'a' => 2,
                'c' => 1,
                'b' => 0,
                'd' => 0,
            ],
        ],
    ];

}
