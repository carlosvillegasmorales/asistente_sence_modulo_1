<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Las cuatro unidades de la ruta formativa base del Modulo 1 «Nucleo del Ecosistema» (matriz de consistencia,
 * secciones 3 y 6.1), textuales. ARCHIVO GENERADO por tools/libreria/generar_unidades_nucleo.py desde el Word del
 * cliente: no editarlo a mano. El aprendizaje esperado y los criterios son fijos (prompt maestro, REGLA 2).
 */
class nucleo_unidades {

    /** @var string Huella de las unidades (cambia si cambia el Word). */
    const HUELLA = '601f4e20fdac';

    /** @var array unidad => nombre, ae, criterios (codigo => texto), documentos, tareas y quiz (codigo => numeros). */
    const UNIDADES = [
        1 => [
            'nombre' => 'Formación con enfoque en competencias y diseño de actividades de aprendizaje',
            'ae' => 'Analizar los principios de la formación con enfoque en competencias y sus implicancias en el diseño de actividades de aprendizaje que integran conocimientos, habilidades y actitudes pertinentes al contexto laboral.',
            'criterios' => [
                '1.1' => 'Explica los principios de la formación con enfoque en competencias, distinguiéndola de una formación centrada en contenidos.',
                '1.2' => 'Selecciona técnicas para diseñar actividades de aprendizaje pertinentes al aprendizaje esperado y a las características del grupo.',
                '1.3' => 'Justifica decisiones de diseño de actividades según su aporte al logro del aprendizaje esperado y de sus criterios de evaluación.',
            ],
            'documentos' => 'Lectura 2.1 · Caso y quiz 2.2 (riego tecnificado, agroindustria)',
            'tareas' => [
                '1.1' => [1],
                '1.2' => [2, 3],
                '1.3' => [4],
            ],
            'quiz' => [
                '1.1' => [1, 2, 6],
                '1.2' => [3, 4, 7, 8],
                '1.3' => [5, 9, 10],
            ],
        ],
        2 => [
            'nombre' => 'Estrategias didácticas para el aprendizaje en la formación laboral, técnica y profesional',
            'ae' => 'Analizar las principales estrategias didácticas de la formación laboral, técnica y profesional, sus características, ventajas y condiciones de aplicación, para seleccionar las más pertinentes al desarrollo de competencias.',
            'criterios' => [
                '2.1' => 'Describe estrategias didácticas centradas en el aprendizaje, sus características y sus beneficios para el desarrollo de competencias.',
                '2.2' => 'Reconoce las ventajas y condiciones de aplicación del aprendizaje basado en proyectos y en problemas, el estudio de casos, el aula invertida y la simulación.',
                '2.3' => 'Evalúa la pertinencia de estrategias didácticas en situaciones formativas concretas, según su aporte a conocimientos, habilidades técnicas y habilidades socioemocionales.',
            ],
            'documentos' => 'Lectura 2.3 · Caso y quiz 2.4 (tableros eléctricos, electricidad industrial)',
            'tareas' => [
                '2.1' => [1],
                '2.2' => [2],
                '2.3' => [3, 4],
            ],
            'quiz' => [
                '2.1' => [1, 2, 6],
                '2.2' => [3, 4, 7, 8],
                '2.3' => [5, 9, 10],
            ],
        ],
        3 => [
            'nombre' => 'Evaluación del aprendizaje con enfoque en competencias',
            'ae' => 'Explicar las estrategias e instrumentos de evaluación con enfoque en competencias, su utilidad y formas de aplicación, para evaluar aprendizajes de manera auténtica y contextualizada a partir de criterios y evidencias.',
            'criterios' => [
                '3.1' => 'Explica las funciones y momentos de la evaluación (diagnóstica, formativa y sumativa) y su relación con los criterios de evaluación y las evidencias.',
                '3.2' => 'Reconoce las ventajas de instrumentos y estrategias como la pauta de cotejo, la rúbrica, el portafolio de evidencias, la autoevaluación y la evaluación entre pares.',
                '3.3' => 'Fundamenta cómo la evaluación y la realimentación contribuyen a la mejora del proceso formativo y a la formación integral de las y los participantes.',
            ],
            'documentos' => 'Lectura 2.5 · Caso y quiz 2.6 (atención al cliente en canales digitales)',
            'tareas' => [
                '3.1' => [1],
                '3.2' => [2, 3],
                '3.3' => [4],
            ],
            'quiz' => [
                '3.1' => [1, 2, 6],
                '3.2' => [3, 4, 7, 8],
                '3.3' => [5, 9, 10],
            ],
        ],
        4 => [
            'nombre' => 'Reflexión sobre la práctica docente y de facilitación para el desarrollo profesional',
            'ae' => 'Analizar la importancia de la reflexión sobre la práctica de facilitación y las herramientas para integrarla en el ejercicio profesional, como base de la mejora continua de los procesos formativos con enfoque en competencias.',
            'criterios' => [
                '4.1' => 'Explica la relevancia de la reflexión sobre la práctica de facilitación para la mejora continua y el desarrollo profesional.',
                '4.2' => 'Reconoce herramientas de reflexión sobre la práctica, como el diario de reflexión, la observación entre pares, los grupos de reflexión y el registro de evidencias de la propia práctica.',
                '4.3' => 'Evalúa cómo la sistematización de la reflexión y de la evidencia de la práctica orienta decisiones de mejora de los procesos de aprendizaje y fortalece la relación con las personas participantes.',
            ],
            'documentos' => 'Lectura 2.7 · Caso y quiz 2.8 (curso de asistente administrativo, práctica propia)',
            'tareas' => [
                '4.1' => [1],
                '4.2' => [2],
                '4.3' => [3, 4],
            ],
            'quiz' => [
                '4.1' => [1, 2, 6],
                '4.2' => [3, 4, 7, 8],
                '4.3' => [5, 9, 10],
            ],
        ],
    ];
}
