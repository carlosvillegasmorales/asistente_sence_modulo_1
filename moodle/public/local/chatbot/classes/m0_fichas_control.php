<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0 «Calidad de la plataforma»: fichas del grupo de control en formulario (producto 0.4, secciones 5 y 6).
 *
 * - Ficha durante: registro de la implementacion (Parte 1, Anexo 2). Prefijo DU.
 * - Ficha ex post: evaluacion del ciclo formativo (Parte 1, Anexo 3). Prefijo EP.
 *
 * Los textos de las preguntas y de las opciones son los de los anexos, sin cambios. Lo que se agrega es lo que pide el
 * producto 0.4: obligatoriedad y condiciones (§1.3, §5 y §6), opciones de ausencia excluyentes, descripciones de verificacion
 * (§1.5, textos literales), precarga (§5 y §6) y codigos de item con la numeracion del anexo (§8). No se preguntan el nombre
 * de la persona facilitadora ni el grupo, y la firma, la fecha y la validacion (seccion 7 del Anexo 2) se reemplazan por la
 * confirmacion de envio que agrega el sistema (§1.2). Las tendencias de cada item salen de la matriz de articulacion
 * (producto 0.3, secciones 3 y 4). Mismo formato que m0_fichas; lo consume m0_ficha. Todo es puro.
 */
class m0_fichas_control {

    /** @var string Opcion «Otras» de los anexos 2 y 3 y rotulo del texto que la explica. */
    const OTRAS = 'otras';
    const OTRAS_LABEL = 'Explique cuáles:';

    /** @var string Ayuda de las selecciones multiples. */
    const VARIAS = 'Puede marcar más de una opción.';

    /**
     * Opciones numeradas desde 1, con opciones finales (ausencia, «Otras»).
     *
     * @param string[] $textos
     * @param string[] $finales clave => texto.
     * @return string[]
     */
    private static function numeradas(array $textos, array $finales = []): array {
        $salida = [];
        foreach (array_values($textos) as $i => $t) {
            $salida[(string) ($i + 1)] = $t;
        }
        foreach ($finales as $k => $t) {
            $salida[$k] = $t;
        }
        return $salida;
    }

    /**
     * Escala de 1 a 4 con su etiqueta, como en el anexo (0.4 §1.3).
     *
     * @param string[] $etiquetas Cuatro etiquetas.
     * @return string[]
     */
    private static function escala(array $etiquetas): array {
        $salida = [];
        foreach (array_values($etiquetas) as $i => $e) {
            $salida[(string) ($i + 1)] = ($i + 1) . ' – ' . $e;
        }
        return $salida;
    }

    /**
     * Item 3.x de la ficha durante: escala, situaciones contingentes, ajuste o alternativa y su descripcion. Situaciones y
     * ajuste son obligatorios con valor 1 a 3 y opcionales con 4 (0.4 §5). En 3.1 la descripcion es la del anexo (obligatoria
     * al marcar un ajuste); en 3.2 a 3.4 es la descripcion de verificacion de 0.4 §1.5 (se muestra al marcar un ajuste o
     * alternativa distinta de «Otras»).
     *
     * @param string $num
     * @param string $pregunta
     * @param string[] $situaciones Sin «Otras».
     * @param string $pregunta_ajuste
     * @param string[] $ajustes Sin «Otras».
     * @param string[] $tend_escala Tendencias de la escala (matriz 0.3 §3).
     * @param string[] $tend_ajuste Tendencias del ajuste y su descripcion.
     * @return array[]
     */
    private static function coherencia(string $num, string $pregunta, array $situaciones, string $pregunta_ajuste,
            array $ajustes, array $tend_escala, array $tend_ajuste): array {
        $id = 'du_' . str_replace('.', '_', $num);
        $sinotras = array_map('strval', array_keys(self::numeradas($ajustes)));
        $escala = ['id' => $id, 'cod' => 'DU.' . $num, 'tipo' => m0_ficha::T_ESCALA, 'label' => $num . ' ' . $pregunta,
            'opciones' => self::escala(['Casi nada', 'Poco', 'Bastante', 'Totalmente'])];
        if ($tend_escala) {
            $escala['tendencias'] = $tend_escala;
        }
        $campos = [
            $escala,
            ['id' => $id . '_sit', 'cod' => 'DU.' . $num . '.situaciones', 'tipo' => m0_ficha::T_VARIAS, 'tendencias' => ['T3'],
                'label' => '¿Qué situaciones contingentes se presentaron?',
                'opciones' => self::numeradas($situaciones, [self::OTRAS => 'Otras']),
                'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                'requerido_si' => ['campo' => $id, 'en' => ['1', '2', '3']]],
            ['id' => $id . '_aj', 'cod' => 'DU.' . $num . '.ajuste', 'tipo' => m0_ficha::T_VARIAS, 'tendencias' => $tend_ajuste,
                'label' => $pregunta_ajuste,
                'opciones' => self::numeradas($ajustes, [self::OTRAS => 'Otras']),
                'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                'requerido_si' => ['campo' => $id, 'en' => ['1', '2', '3']]],
        ];
        if ($num === '3.1') {
            $campos[] = ['id' => $id . '_d', 'cod' => 'DU.' . $num . '.d', 'tipo' => m0_ficha::T_DESCRIPCION,
                'tendencias' => $tend_ajuste, 'label' => 'Describa brevemente el ajuste señalado.',
                'requerido_si' => ['campo' => $id . '_aj', 'en' => $sinotras]];
        } else {
            $campos[] = ['id' => $id . '_v', 'cod' => 'DU.' . $num . '.v', 'tipo' => m0_ficha::T_DESCRIPCION,
                'verificacion' => true, 'tendencias' => $tend_ajuste, 'label' => 'Describa brevemente el ajuste señalado.',
                'si' => ['campo' => $id . '_aj', 'en' => $sinotras]];
        }
        return $campos;
    }

    /**
     * Item 5.x de la ficha durante: escala y acciones. Obligatorios; la opcion «no requirio ajuste» es excluyente (0.4 §5).
     *
     * @param string $num
     * @param string $aspecto
     * @param string $pregunta
     * @param string[] $acciones Las tres primeras opciones.
     * @param string $sinajuste Texto de la opcion de ausencia.
     * @param string[] $tendencias De las acciones (matriz 0.3 §3).
     * @return array[]
     */
    private static function entorno(string $num, string $aspecto, string $pregunta, array $acciones, string $sinajuste,
            array $tendencias = []): array {
        $id = 'du_' . str_replace('.', '_', $num);
        $acc = ['id' => $id . '_acc', 'cod' => 'DU.' . $num . '.acciones', 'tipo' => m0_ficha::T_VARIAS, 'label' => $pregunta,
            'opciones' => self::numeradas($acciones, ['sin_ajuste' => $sinajuste, self::OTRAS => 'Otras']),
            'excluyentes' => ['sin_ajuste'], 'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL];
        if ($tendencias) {
            $acc['tendencias'] = $tendencias;
        }
        return [
            ['id' => $id, 'cod' => 'DU.' . $num, 'tipo' => m0_ficha::T_ESCALA, 'label' => $num . ' ' . $aspecto,
                'opciones' => self::escala(['Muy bajo', 'Bajo', 'Alto', 'Muy alto'])],
            $acc,
        ];
    }

    /**
     * Item 6.4.x de la ficha durante: seleccion unica con «Otras» y su descripcion. En 6.4.1 y 6.4.2 la descripcion es la del
     * anexo, obligatoria en las opciones segunda y tercera; en 6.4.3 a 6.4.10 es la descripcion de verificacion de 0.4 §1.5,
     * que aparece en la tercera opcion (0.4 §5).
     *
     * @param string $num
     * @param string $tendencia
     * @param string $pregunta
     * @param string[] $niveles Tres opciones.
     * @param string $descripcion Rotulo de la descripcion del anexo ('' = descripcion de verificacion).
     * @param string $ayuda
     * @return array[]
     */
    private static function tendencia_du(string $num, string $tendencia, string $pregunta, array $niveles,
            string $descripcion = '', string $ayuda = ''): array {
        $id = 'du_' . str_replace('.', '_', $num);
        $campos = [
            ['id' => $id, 'cod' => 'DU.' . $num, 'tipo' => m0_ficha::T_UNA, 'tendencias' => [$tendencia],
                'label' => $num . ' ' . $pregunta, 'ayuda' => $ayuda,
                'opciones' => self::numeradas($niveles, [self::OTRAS => 'Otras']),
                'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL],
        ];
        if ($descripcion !== '') {
            $campos[] = ['id' => $id . '_d', 'cod' => 'DU.' . $num . '.d', 'tipo' => m0_ficha::T_DESCRIPCION,
                'tendencias' => [$tendencia], 'label' => $descripcion,
                'requerido_si' => ['campo' => $id, 'en' => ['2', '3']]];
        } else {
            $campos[] = ['id' => $id . '_v', 'cod' => 'DU.' . $num . '.v', 'tipo' => m0_ficha::T_DESCRIPCION,
                'verificacion' => true, 'tendencias' => [$tendencia],
                'label' => 'Describa un ejemplo de lo ocurrido en el curso.',
                'si' => ['campo' => $id, 'en' => ['3']]];
        }
        return $campos;
    }

    /**
     * Ficha durante: registro de la implementacion (Anexo 2), con las reglas de 0.4 §5. Grupo de control, sobre su curso de
     * referencia (0.4 §7).
     *
     * @return array numero de seccion => ['titulo', 'intro' (opcional), 'campos'].
     */
    public static function durante(): array {
        $t = m0_ficha::T_TEXTO;
        $p = m0_ficha::T_PARRAFO;
        $v = m0_ficha::T_VARIAS;
        return [
            1 => ['titulo' => '1 · Identificación general', 'campos' => [
                // Precarga: desde la ficha ex ante (caso simulado) o desde P11 (cursos en ejecucion), 0.4 §5.
                ['id' => 'du_1_plan', 'cod' => 'DU.1.plan', 'tipo' => $t, 'label' => 'Plan formativo y módulo',
                    'precarga' => 'a_plan'],
                ['id' => 'du_1_experiencia', 'cod' => 'DU.1.experiencia', 'tipo' => $t,
                    'label' => 'Nombre de la experiencia de aprendizaje'],
                ['id' => 'du_1_tiempo_total', 'cod' => 'DU.1.tiempo.total', 'tipo' => $t,
                    'label' => 'Tiempo total disponible para el aprendizaje'],
                ['id' => 'du_1_tiempo_exp', 'cod' => 'DU.1.tiempo.experiencia', 'tipo' => $t,
                    'label' => 'Tiempo asignado a la experiencia de aprendizaje'],
                // «Fecha(s)»: una o varias fechas; filas agregables de una fecha cada una.
                ['id' => 'du_1_fechas', 'cod' => 'DU.1.fechas', 'tipo' => m0_ficha::T_TABLA, 'label' => 'Fecha(s)',
                    'agregables' => true, 'max' => 5,
                    'columnas' => [['id' => 'fecha', 'tipo' => m0_ficha::T_FECHA, 'label' => 'Fecha(s)']]],
                ['id' => 'du_1_horario', 'cod' => 'DU.1.horario', 'tipo' => $t, 'label' => 'Horario'],
                ['id' => 'du_1_participantes', 'cod' => 'DU.1.participantes', 'tipo' => m0_ficha::T_NUMERO,
                    'label' => 'N.º de participantes presentes'],
            ]],
            2 => ['titulo' => '2 · Aprendizaje esperado y criterios de evaluación trabajados',
                'intro' => 'Complete con la información disponible.', 'campos' => [
                ['id' => 'du_2_ae', 'cod' => 'DU.2.ae', 'tipo' => $t, 'label' => 'Aprendizaje esperado'],
                // Hasta cinco criterios; al menos uno obligatorio (0.4 §5).
                ['id' => 'du_2_criterios', 'cod' => 'DU.2.criterios', 'tipo' => m0_ficha::T_TABLA, 'tendencias' => ['T1'],
                    'label' => 'Criterios de evaluación', 'agregables' => true, 'max' => 5,
                    'columnas' => [['id' => 'criterio', 'tipo' => $t, 'label' => 'Criterio de evaluación']]],
            ]],
            3 => ['titulo' => '3 · Coherencia entre diseño y ejecución',
                'intro' => 'Valore cada aspecto según lo que realmente ocurrió (1 = Casi nada · 2 = Poco · 3 = Bastante · '
                    . '4 = Totalmente). En las preguntas sobre situaciones y ajustes puede marcar más de una opción.',
                'campos' => array_merge(
                    self::coherencia('3.1', 'Las actividades realizadas se ajustaron a la secuencia del proceso de aprendizaje '
                        . 'diseñada', [
                        'El tiempo de sesión no me alcanzó para completar la secuencia prevista',
                        'Las personas participantes necesitaron más tiempo del previsto en alguna actividad',
                        'Surgieron imprevistos externos (espacio físico, recursos, asistencia)',
                        'La secuencia no resultó adecuada para este grupo y la reordené',
                        'Me extendí demasiado en alguna actividad'],
                        '¿Qué ajuste adoptó?', [
                        'Reduje actividades manteniendo los aprendizajes esperados',
                        'Sustituí una actividad por otra equivalente',
                        'Trasladé parte de la secuencia a la siguiente sesión',
                        'Continué sin ajuste formal, adaptando sobre la marcha'],
                        [], ['T3']),
                    self::coherencia('3.2', 'Se trabajaron efectivamente los aprendizajes esperados previstos para la sesión', [
                        'El tiempo de sesión no me alcanzó para desarrollar todos los aprendizajes previstos',
                        'El nivel de entrada del grupo fue menor al considerado en el diseño',
                        'Los aprendizajes esperados resultaron demasiado complejos para el tiempo disponible',
                        'El grupo presentó dificultades de comprensión que frenaron el avance',
                        'Me extendí demasiado en el abordaje de uno o varios temas'],
                        '¿Qué hizo para compensar?', [
                        'Ajusté el nivel de exigencia sin cambiar el aprendizaje esperado',
                        'Prioricé criterios clave y pospuse los demás para la siguiente sesión',
                        'Incorporé una actividad remedial o de refuerzo en el momento',
                        'Registré la brecha para abordarla en la planificación siguiente'],
                        [], ['T3']),
                    self::coherencia('3.3', 'Se aplicaron las estrategias didácticas planificadas', [
                        'Los recursos necesarios no estaban disponibles cuando los necesité',
                        'La dinámica del grupo pidió un enfoque diferente al planificado',
                        'El tiempo disponible no me permitió aplicarla como estaba diseñada',
                        'La estrategia no generó el nivel de participación esperado',
                        'No pude conducir bien la dinámica'],
                        '¿Qué estrategia alternativa utilizó?', [
                        'Exposición directa con ejemplos aplicados al oficio',
                        'Trabajo en grupos pequeños con consigna adaptada',
                        'Demostración práctica seguida de réplica por las personas participantes',
                        'Resolución de caso o situación problema del contexto laboral'],
                        ['T9'], ['T3', 'T4', 'T9']),
                    self::coherencia('3.4', 'Se aplicó el plan de evaluación diseñado (momentos, evidencias e instrumentos)', [
                        'No tuve tiempo para aplicar el instrumento evaluativo previsto',
                        'No pude recoger las evidencias como estaba planificado',
                        'Los criterios no resultaron adecuados para lo que observé en el grupo',
                        'El instrumento no estaba disponible o no era aplicable al contexto'],
                        '¿Qué hizo en lugar del plan original?', [
                        'Realicé seguimiento observacional sin instrumento formal',
                        'Utilicé un instrumento simplificado o adaptado en el momento',
                        'Pospuse la evaluación formal a la siguiente sesión',
                        'Recogí evidencias parciales para complementar posteriormente'],
                        ['T10'], ['T3', 'T10'])
                )],
            4 => ['titulo' => '4 · Desempeño de las personas participantes', 'campos' => [
                // Una fila por cada criterio de la seccion 2 (0.4 §5); la fila i corresponde al criterio i.
                ['id' => 'du_4_1', 'cod' => 'DU.4.1', 'tipo' => m0_ficha::T_TABLA, 'tendencias' => ['T1', 'T10'],
                    'label' => '4.1 Síntesis de desempeño del grupo',
                    'ayuda' => 'Complete una fila por cada criterio de evaluación trabajado en la sesión. En el nivel predominante, '
                        . 'marque una opción.',
                    'filas_de' => 'du_2_criterios',
                    'columnas' => [
                        ['id' => 'evidencias', 'tipo' => $p, 'label' => 'Evidencias observadas'],
                        ['id' => 'nivel', 'tipo' => m0_ficha::T_UNA, 'label' => 'Nivel predominante del grupo',
                            'opciones' => ['insuficiente' => 'Insuficiente', 'basico' => 'Básico', 'adecuado' => 'Adecuado',
                                'avanzado' => 'Avanzado']],
                        ['id' => 'comentario', 'tipo' => $p, 'label' => 'Comentario de la persona facilitadora', 'opcional' => true],
                    ]],
                // Opcional; si se completa una fila, la evidencia observada es obligatoria (0.4 §5).
                ['id' => 'du_4_2', 'cod' => 'DU.4.2', 'tipo' => m0_ficha::T_TABLA, 'tendencias' => ['T2', 'T3'], 'opcional' => true,
                    'label' => '4.2 Observaciones específicas sobre participantes o subgrupos',
                    'ayuda' => 'Registre solo situaciones significativas: logros destacados, dificultades persistentes o necesidades '
                        . 'específicas de apoyo. Agregue filas si es necesario.',
                    'agregables' => true,
                    'columnas' => [
                        ['id' => 'categoria', 'tipo' => m0_ficha::T_LISTA, 'label' => 'Categoría',
                            'opciones' => ['logros' => 'Logros destacados', 'dificultades' => 'Dificultades persistentes',
                                'necesidades' => 'Necesidades específicas de apoyo', 'otra' => 'Otra observación relevante']],
                        ['id' => 'observaciones', 'tipo' => $p, 'label' => 'Observaciones sobre participantes o subgrupos',
                            'opcional' => true],
                        ['id' => 'evidencia', 'tipo' => $p, 'label' => 'Evidencia observada'],
                        ['id' => 'comentario', 'tipo' => $p, 'label' => 'Comentario de la persona facilitadora', 'opcional' => true],
                    ]],
            ]],
            5 => ['titulo' => '5 · Condiciones del entorno y recursos',
                'intro' => 'Valore cada aspecto según las condiciones reales de la sesión (1 = Muy bajo · 2 = Bajo · 3 = Alto · '
                    . '4 = Muy alto). En las preguntas sobre lo que hizo puede marcar más de una opción.',
                'campos' => array_merge(
                    self::entorno('5.1', 'Adecuación del espacio físico', '¿Qué hizo ante las limitaciones del espacio?', [
                        'Reorganicé la disposición del espacio durante la sesión',
                        'Adapté las actividades a las condiciones disponibles',
                        'Solicité apoyo o cambio de espacio para sesiones siguientes'],
                        'Las condiciones fueron adecuadas; no requirió ajuste'),
                    self::entorno('5.2', 'Funcionamiento de los recursos tecnológicos',
                        '¿Qué hizo ante fallas o limitaciones tecnológicas?', [
                        'Utilicé una alternativa no tecnológica para la actividad',
                        'Adapté la actividad para prescindir del recurso que falló',
                        'Esperé que se resolviera la falla y continué con retraso'],
                        'Los recursos funcionaron correctamente; no requirió ajuste'),
                    self::entorno('5.3', 'Suficiencia y pertinencia de los materiales didácticos',
                        '¿Qué hizo ante la insuficiencia o falta de pertinencia de los materiales?', [
                        'Improvisé o adapté materiales disponibles en el momento',
                        'Prescindí de los materiales y conduje la actividad de forma oral o demostrativa',
                        'Rediseñé la actividad para no depender de esos materiales'],
                        'Los materiales fueron suficientes y pertinentes; no requirió ajuste'),
                    self::entorno('5.4', 'Clima de aula (participación, respeto y colaboración)',
                        '¿Qué hizo ante un clima de aula desfavorable?', [
                        'Realicé una pausa o actividad de reencuadre grupal',
                        'Adapté la dinámica para favorecer la participación',
                        'Atendí individualmente a participantes con dificultades de integración'],
                        'El clima fue favorable durante toda la sesión; no requirió ajuste', ['T2'])
                )],
            6 => ['titulo' => '6 · Juicio fundado sobre la experiencia implementada', 'campos' => [
                ['id' => 'du_6_1', 'cod' => 'DU.6.1', 'tipo' => m0_ficha::T_UNA,
                    'label' => '6.1 ¿En qué medida la experiencia, tal como se implementó, permitió avanzar en los aprendizajes '
                        . 'esperados?',
                    'opciones' => ['muyalto' => 'Muy alto', 'alto' => 'Alto', 'medio' => 'Medio', 'bajo' => 'Bajo']],
                ['id' => 'du_6_1_d', 'cod' => 'DU.6.1.d', 'tipo' => m0_ficha::T_DESCRIPCION,
                    'label' => 'Fundamente su juicio con ejemplos y datos concretos.'],
                ['id' => 'du_6_2', 'cod' => 'DU.6.2', 'tipo' => $v, 'tendencias' => ['T4', 'T9', 'T10'],
                    'label' => '6.2 ¿Qué elementos del diseño o de la implementación resultaron más pertinentes?',
                    'ayuda' => self::VARIAS, 'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                    'opciones' => self::numeradas([
                        'La secuencia de actividades fue coherente con el ritmo y el nivel del grupo',
                        'Los materiales y recursos resultaron adecuados para los aprendizajes previstos',
                        'La estrategia didáctica generó participación activa y sostenida',
                        'Los criterios de evaluación orientaron efectivamente el desempeño del grupo',
                        'El tiempo asignado fue suficiente para los aprendizajes previstos',
                        'La vinculación con el contexto laboral real facilitó la comprensión'], [self::OTRAS => 'Otras'])],
                ['id' => 'du_6_3', 'cod' => 'DU.6.3', 'tipo' => $v, 'tendencias' => ['T3'],
                    'label' => '6.3 En retrospectiva, ¿qué aspectos del diseño original limitaron la calidad de la implementación?',
                    'ayuda' => self::VARIAS, 'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                    'opciones' => self::numeradas([
                        'El diseño no anticipó adecuadamente las condiciones reales del grupo',
                        'La secuencia de actividades fue demasiado rígida para adaptarse al ritmo del grupo',
                        'Los tiempos asignados en el diseño no correspondieron con la realidad de la sesión',
                        'Los materiales o recursos previstos no eran los más adecuados para este grupo',
                        'Los criterios de evaluación eran difíciles de aplicar en las condiciones reales',
                        'El diseño no consideró suficientemente el contexto específico del grupo'], [self::OTRAS => 'Otras'])],
            ]],
            // 6.4 en su propia pagina: diez items con su instruccion propia.
            7 => ['titulo' => '6.4 · Alineación con las tendencias de la formación por competencias',
                'intro' => 'Valore según lo observado durante la implementación de la sesión. Marque la opción que mejor describa '
                    . 'lo ocurrido.',
                'campos' => array_merge(
                    self::tendencia_du('6.4.1', 'T1', 'Durante la implementación se observó el desarrollo de competencias '
                        . 'transversales además de las técnicas (Modelo T)', [
                        'El trabajo se centró en competencias técnicas del oficio, sin abordar transversales.',
                        'Se abordaron una o dos competencias transversales de forma esporádica o no sistemática.',
                        'Se trabajó explícitamente con competencias técnicas y transversales, con evidencias diferenciadas.'],
                        'En los casos afirmativos, describa brevemente cómo se abordaron las competencias transversales.'),
                    self::tendencia_du('6.4.2', 'T3', 'La implementación se ajustó al contexto específico del grupo más allá del '
                        . 'diseño estándar', [
                        'Se siguió el plan sin modificaciones al contexto específico del grupo.',
                        'Ajustes menores no registrados: se adaptó informalmente según la dinámica del grupo.',
                        'Ajustes significativos registrados, con justificación y evidencia.'],
                        'En los casos afirmativos, mencione uno o dos ejemplos de ajuste.'),
                    self::tendencia_du('6.4.3', 'T4', 'Durante la sesión participaron o se referenciaron actores del ecosistema '
                        . 'laboral del oficio (empresas, profesionales del sector, experiencias de trabajo real)', [
                        'El trabajo se desarrolló en el aula o la plataforma sin referencia a actores externos del ecosistema '
                            . 'laboral.',
                        'Referencia verbal, sin participación activa ni evidencia documentada.',
                        'Participación activa o uso documentado de evidencias del ecosistema laboral real.']),
                    self::tendencia_du('6.4.4', 'T9', 'La estrategia didáctica utilizada promovió la participación activa y el '
                        . 'aprendizaje situado', [
                        'La sesión se desarrolló principalmente mediante exposición directa de la persona facilitadora.',
                        'Se combinaron momentos expositivos con actividades de práctica o aplicación a cargo de las personas '
                            . 'participantes.',
                        'La sesión se estructuró en torno a la actividad o el problema de la persona participante, con un rol '
                            . 'mediador de la persona facilitadora.']),
                    self::tendencia_du('6.4.5', 'T5', 'Durante la sesión se incorporaron referencias al entorno local o '
                        . 'territorial del oficio', [
                        'La sesión no incorporó referencias al entorno local ni al territorio.',
                        'Se mencionó el contexto local de forma ocasional, sin vincularlo explícitamente al aprendizaje.',
                        'El entorno territorial fue un referente explícito y documentado en las actividades o ejemplos de la '
                            . 'sesión.']),
                    self::tendencia_du('6.4.6', 'T7', 'Se utilizaron recursos digitales o tecnológicos durante la implementación '
                        . 'de la sesión', [
                        'La sesión se desarrolló sin uso de recursos digitales o tecnológicos.',
                        'Se usaron recursos digitales de apoyo (presentaciones, videos, plataforma de aprendizaje) sin que las '
                            . 'personas participantes interactuaran activamente con ellos.',
                        'Las personas participantes utilizaron herramientas digitales o tecnológicas de forma activa como parte '
                            . 'del aprendizaje.']),
                    self::tendencia_du('6.4.7', 'T10', 'La evaluación formativa aplicada en la sesión recogió evidencias del '
                        . 'desempeño real de las personas participantes', [
                        'No se aplicó evaluación formal; el seguimiento fue observacional e informal.',
                        'Se recogieron evidencias del desempeño, pero sin instrumento estructurado ni criterios explícitos.',
                        'Se aplicó un instrumento de evaluación formativa (rúbrica, lista de cotejo, pauta) con criterios '
                            . 'explícitos vinculados al aprendizaje esperado.'],
                        '', 'Nota: la evaluación sumativa del aprendizaje se registra en la ficha ex post.'),
                    self::tendencia_du('6.4.8', 'T2', 'Durante la sesión se promovió la participación equitativa y se utilizaron '
                        . 'lenguaje y ejemplos inclusivos', [
                        'No se observaron acciones específicas de inclusión o equidad de género.',
                        'Se usó lenguaje inclusivo o se favoreció la participación, de forma no sistemática.',
                        'Se observaron acciones explícitas de equidad: lenguaje inclusivo, participación equilibrada o ejemplos '
                            . 'que reconocen la diversidad del grupo.']),
                    self::tendencia_du('6.4.9', 'T6', 'Durante la sesión se incorporaron dimensiones ambientales o sociales del '
                        . 'trabajo (uso responsable de recursos, impacto ambiental, seguridad y bienestar, comunidad)', [
                        'La sesión no incorporó dimensiones ambientales ni sociales del trabajo.',
                        'Se mencionaron de forma ocasional, sin vincularlas a actividades ni criterios de evaluación.',
                        'Se trabajaron explícitamente en actividades o criterios de evaluación, con evidencia documentada de '
                            . 'prácticas sostenibles del oficio.']),
                    self::tendencia_du('6.4.10', 'T8', 'Durante la sesión se utilizaron estándares, normas o referentes '
                        . 'internacionales del sector (normas técnicas, certificaciones o buenas prácticas reconocidas '
                        . 'internacionalmente)', [
                        'La sesión no utilizó estándares ni referentes internacionales.',
                        'Se mencionaron de forma general, sin aplicarlos en actividades ni criterios.',
                        'Se aplicaron explícitamente en actividades o criterios, con referencia documentada a la norma o estándar '
                            . 'internacional.'])
                )],
        ];
    }

    /**
     * Item de la seccion 4 de la ficha ex post: (a) como se evidencio la tendencia y (b) si recogio informacion. «No se
     * evidencio» es excluyente y, si se marca, (b) no se muestra; con «Sí, tengo evidencia documentada» aparece la descripcion
     * de verificacion (0.4 §1.5 y §6).
     *
     * @param string $tendencia T1 a T10.
     * @param string $nombre Encabezado de la tendencia en el anexo.
     * @param string[] $evidencias Opciones de (a), sin la de ausencia ni «Otras».
     * @return array[]
     */
    private static function tendencia_ep(string $tendencia, string $nombre, array $evidencias): array {
        $id = 'ep_4_' . strtolower($tendencia);
        $cod = 'EP.4.' . $tendencia;
        return [
            ['id' => $id . '_a', 'cod' => $cod . '.a', 'tipo' => m0_ficha::T_VARIAS, 'tendencias' => [$tendencia],
                'label' => $nombre . ' · (a) ¿Cómo se evidenció durante la implementación?',
                'opciones' => self::numeradas($evidencias, ['no' => 'No se evidenció de manera explícita',
                    self::OTRAS => 'Otras']),
                'excluyentes' => ['no'], 'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL],
            ['id' => $id . '_b', 'cod' => $cod . '.b', 'tipo' => m0_ficha::T_UNA, 'tendencias' => [$tendencia],
                'label' => $nombre . ' · (b) ¿Recogió información para evaluar la cobertura de esta tendencia?',
                'si' => ['campo' => $id . '_a', 'no_en' => ['no']],
                'opciones' => ['documentada' => 'Sí, tengo evidencia documentada', 'informal' => 'Sí, de manera informal',
                    'no' => 'No recogí información específica sobre esta tendencia']],
            ['id' => $id . '_b_v', 'cod' => $cod . '.b.v', 'tipo' => m0_ficha::T_DESCRIPCION, 'verificacion' => true,
                'tendencias' => [$tendencia], 'label' => 'Indique qué registro o documento existe y qué muestra.',
                'si' => ['campo' => $id . '_b', 'en' => ['documentada']]],
        ];
    }

    /**
     * Ficha ex post: evaluacion del ciclo formativo (Anexo 3), con las reglas de 0.4 §6. Grupo de control, sobre su curso de
     * referencia, despues de enviar la ficha durante. La fecha de aplicacion la registra el sistema. Las opciones «No aplica»
     * de 1.2, 1.3, 1.5 y 3.2 no se muestran: esas preguntas se ocultan cuando la anterior las deja sin objeto (0.4 §1.2).
     *
     * @return array numero de seccion => ['titulo', 'intro' (opcional), 'campos'].
     */
    public static function expost(): array {
        $u = m0_ficha::T_UNA;
        $v = m0_ficha::T_VARIAS;
        $d = m0_ficha::T_DESCRIPCION;
        $otras = [self::OTRAS => 'Otras'];
        $recogio = ['sistematica' => 'Sí, de manera sistemática (con instrumento formal)',
            'informal' => 'Sí, de manera informal (observación, comentarios espontáneos)',
            'parcial' => 'Parcialmente (solo en algunos módulos o momentos)', 'no' => 'No recogí esta información'];
        $ep32 = self::numeradas([
            'Conocimientos teóricos en situaciones prácticas del trabajo',
            'Habilidades técnicas específicas del área',
            'Procedimientos o protocolos nuevos',
            'Trabajo en equipo o colaboración mejorada',
            'Uso de herramientas digitales o tecnológicas',
            'Prácticas de equidad e inclusión en el trabajo'], $otras);
        return [
            1 => ['titulo' => 'Identificación',
                'intro' => 'Instrucciones: responda desde su experiencia como persona facilitadora. En cada ítem se le pregunta '
                    . '(a) si recogió o no la información, (b) qué recogió o hizo específicamente y (c) qué acciones tomó con '
                    . 'los resultados. Puede marcar más de una opción cuando se indique.',
                'campos' => [
                // Precargados desde la ficha durante (0.4 §6): la clave es el id del campo de origen.
                ['id' => 'ep_id_curso', 'cod' => 'EP.ID.curso', 'tipo' => m0_ficha::T_TEXTO, 'label' => 'Nombre del curso y módulo',
                    'precarga' => 'du_1_plan'],
                // El periodo son dos fechas: desde la primera y la ultima de DU.1.fechas.
                ['id' => 'ep_id_desde', 'cod' => 'EP.ID.periodo.desde', 'tipo' => m0_ficha::T_FECHA,
                    'label' => 'Período evaluado (fechas del curso) · Desde', 'precarga' => 'du_1_fechas', 'precarga_toma' => 'primera'],
                ['id' => 'ep_id_hasta', 'cod' => 'EP.ID.periodo.hasta', 'tipo' => m0_ficha::T_FECHA,
                    'label' => 'Período evaluado (fechas del curso) · Hasta', 'precarga' => 'du_1_fechas', 'precarga_toma' => 'ultima'],
                ['id' => 'ep_id_participantes', 'cod' => 'EP.ID.participantes', 'tipo' => m0_ficha::T_NUMERO,
                    'label' => 'N.º de participantes del grupo', 'precarga' => 'du_1_participantes'],
            ]],
            2 => ['titulo' => '1 · Reacción: satisfacción y percepción de las personas participantes', 'campos' => [
                ['id' => 'ep_1_1', 'cod' => 'EP.1.1', 'tipo' => $u, 'opciones' => $recogio,
                    'label' => '1.1 ¿Recogió información sobre la satisfacción de las personas participantes con el contenido del '
                        . 'curso?'],
                ['id' => 'ep_1_2', 'cod' => 'EP.1.2', 'tipo' => $v, 'si' => ['campo' => 'ep_1_1', 'no_en' => ['no']],
                    'label' => '1.2 Si recogió información, ¿a través de qué medios?', 'ayuda' => self::VARIAS,
                    'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                    'opciones' => self::numeradas([
                        'Cuestionario escrito aplicado al finalizar el curso',
                        'Formulario digital o encuesta en línea',
                        'Entrevista o conversación individual con participantes',
                        'Grupo de discusión o plenaria de cierre',
                        'Observación directa durante las sesiones',
                        'Comentarios en plataforma de aprendizaje (foros, chats)'], $otras)],
                ['id' => 'ep_1_3', 'cod' => 'EP.1.3', 'tipo' => $v, 'tendencias' => ['T3'],
                    'si' => ['campo' => 'ep_1_1', 'no_en' => ['no']],
                    'label' => '1.3 ¿Qué hizo con la información de satisfacción obtenida?', 'ayuda' => self::VARIAS,
                    'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL, 'excluyentes' => ['sin_acciones'],
                    'opciones' => self::numeradas([
                        'La analicé y realicé ajustes al curso o a mi práctica',
                        'La compartí con el equipo coordinador o la institución',
                        'La registré en un informe o bitácora',
                        'La consideré para planificar futuras capacitaciones'],
                        ['sin_acciones' => 'La recibí, pero no tomé acciones concretas'] + $otras)],
                ['id' => 'ep_1_4', 'cod' => 'EP.1.4', 'tipo' => $u,
                    'label' => '1.4 ¿Recogió información sobre la percepción de las personas participantes respecto de su '
                        . 'desempeño como persona facilitadora?',
                    'opciones' => ['sistematica' => 'Sí, de manera sistemática', 'informal' => 'Sí, de manera informal',
                        'parcial' => 'Parcialmente', 'no' => 'No recogí esta información']],
                ['id' => 'ep_1_5', 'cod' => 'EP.1.5', 'tipo' => $v, 'tendencias' => ['T3'],
                    'si' => ['campo' => 'ep_1_4', 'no_en' => ['no']],
                    'label' => '1.5 ¿Qué hizo con la información sobre la percepción de su desempeño?', 'ayuda' => self::VARIAS,
                    'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL, 'excluyentes' => ['sin_acciones'],
                    'opciones' => self::numeradas([
                        'La analicé para identificar áreas de mejora en mi práctica',
                        'La compartí con el equipo coordinador o la institución',
                        'La registré en un informe o bitácora personal',
                        'La consideré para ajustar mi metodología en sesiones posteriores'],
                        ['sin_acciones' => 'La recibí, pero no tomé acciones concretas'] + $otras)],
                ['id' => 'ep_1_6', 'cod' => 'EP.1.6', 'tipo' => $u,
                    'label' => '1.6 En términos generales, ¿cómo evalúa el nivel de satisfacción que percibió en el grupo al '
                        . 'finalizar el curso?',
                    'opciones' => ['muyalto' => 'Muy alto: la mayoría expresó satisfacción plena',
                        'alto' => 'Alto: la mayoría mostró satisfacción, con aspectos puntuales de mejora',
                        'medio' => 'Medio: hubo opiniones divididas entre satisfacción e insatisfacción',
                        'bajo' => 'Bajo: la mayoría expresó insatisfacción',
                        'sin_info' => 'No tengo información suficiente para evaluarlo']],
            ]],
            3 => ['titulo' => '2 · Aprendizaje: evaluación de conocimientos y habilidades adquiridos', 'campos' => [
                ['id' => 'ep_2_1', 'cod' => 'EP.2.1', 'tipo' => $u, 'tendencias' => ['T10'],
                    'label' => '2.1 ¿Aplicó algún instrumento de evaluación del aprendizaje al finalizar el curso (evaluación '
                        . 'sumativa)?',
                    'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                    'opciones' => ['prueba' => 'Sí, una prueba o examen formal',
                        'practica' => 'Sí, una evaluación práctica o demostración de habilidades',
                        'portafolio' => 'Sí, un portafolio o producto entregable', 'rubrica' => 'Sí, una rúbrica de observación',
                        'no' => 'No apliqué evaluación formal al finalizar'] + $otras],
                ['id' => 'ep_2_2', 'cod' => 'EP.2.2', 'tipo' => $u, 'tendencias' => ['T3', 'T10'],
                    'label' => '2.2 ¿Comparó los resultados de aprendizaje con una evaluación inicial (diagnóstica)?',
                    'opciones' => ['mismo' => 'Sí, comparé resultados antes y después con el mismo instrumento',
                        'distintos' => 'Sí, pero con instrumentos diferentes',
                        'parcial' => 'Parcialmente (solo en algunos temas o módulos)', 'no' => 'No realicé comparación',
                        'sin_inicial' => 'No se aplicó evaluación inicial']],
                ['id' => 'ep_2_3', 'cod' => 'EP.2.3', 'tipo' => $u, 'tendencias' => ['T9'],
                    'label' => '2.3 ¿Cuál fue el nivel de logro de aprendizaje general del grupo al finalizar el curso?',
                    'opciones' => ['muyalto' => 'Muy alto: más del 80 % alcanzó los objetivos de aprendizaje',
                        'alto' => 'Alto: entre 60 % y 80 % alcanzó los objetivos',
                        'medio' => 'Medio: entre 40 % y 60 % alcanzó los objetivos',
                        'bajo' => 'Bajo: menos del 40 % alcanzó los objetivos',
                        'sin_datos' => 'No cuento con datos suficientes para determinarlo']],
                ['id' => 'ep_2_3_v', 'cod' => 'EP.2.3.v', 'tipo' => $d, 'verificacion' => true, 'tendencias' => ['T9'],
                    'label' => 'Indique de qué registro proviene este dato.',
                    'si' => ['campo' => 'ep_2_3', 'en' => ['muyalto', 'alto', 'medio', 'bajo']]],
                ['id' => 'ep_2_4', 'cod' => 'EP.2.4', 'tipo' => $v, 'tendencias' => ['T3', 'T10'],
                    'label' => '2.4 ¿Qué hizo con los resultados de la evaluación del aprendizaje?', 'ayuda' => self::VARIAS,
                    'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL, 'excluyentes' => ['sin_acciones'],
                    'opciones' => ['analisis' => 'Los analicé para identificar los temas con mayor dificultad',
                        'individual' => 'Entregué realimentación individual a cada participante',
                        'grupal' => 'Entregué realimentación al grupo en sesión plenaria',
                        'registro' => 'Los registré en un informe o expediente',
                        'compartir' => 'Los compartí con la institución o la coordinación',
                        'ajuste' => 'Los usé para ajustar el diseño del curso',
                        'sin_acciones' => 'Los recibí, pero no tomé acciones concretas'] + $otras],
                ['id' => 'ep_2_4_v', 'cod' => 'EP.2.4.v', 'tipo' => $d, 'verificacion' => true, 'tendencias' => ['T10'],
                    'label' => 'Describa cómo la entregó.', 'si' => ['campo' => 'ep_2_4', 'en' => ['individual']]],
                ['id' => 'ep_2_5', 'cod' => 'EP.2.5', 'tipo' => $u, 'tendencias' => ['T2'],
                    'label' => '2.5 ¿Identificó participantes con dificultades de aprendizaje que requirieran apoyo adicional?',
                    'opciones' => ['apoyo' => 'Sí, y proporcioné apoyo o recursos adicionales',
                        'sin_apoyo' => 'Sí, pero no fue posible proporcionar apoyo adicional',
                        'no' => 'No identifiqué participantes con dificultades específicas',
                        'sin_info' => 'No cuento con información para determinarlo']],
            ]],
            4 => ['titulo' => '3 · Aplicación: transferencia al entorno laboral', 'campos' => [
                ['id' => 'ep_3_1', 'cod' => 'EP.3.1', 'tipo' => $u, 'tendencias' => ['T4'],
                    'label' => '3.1 ¿Tiene evidencia de que las personas participantes han aplicado los conocimientos y '
                        . 'habilidades del curso en su entorno laboral?',
                    'opciones' => ['directa' => 'Sí, evidencia directa (visita, observación, reporte formal)',
                        'indirecta' => 'Sí, evidencia indirecta (comunicación con participantes o empleadores)',
                        'parcial' => 'Tengo información parcial o de algunos participantes',
                        'no' => 'No tengo evidencia de aplicación',
                        'sin_contacto' => 'No he tenido contacto posterior con las personas participantes']],
                ['id' => 'ep_3_1_v', 'cod' => 'EP.3.1.v', 'tipo' => $d, 'verificacion' => true, 'tendencias' => ['T4'],
                    'label' => 'Describa la evidencia de aplicación con que cuenta.',
                    'si' => ['campo' => 'ep_3_1', 'en' => ['directa', 'indirecta', 'parcial']]],
                ['id' => 'ep_3_2', 'cod' => 'EP.3.2', 'tipo' => $v, 'tendencias' => ['T1', 'T2', 'T7'],
                    'si' => ['campo' => 'ep_3_1', 'en' => ['directa', 'indirecta', 'parcial']],
                    'label' => '3.2 Si tiene evidencia de aplicación, ¿qué han aplicado específicamente?', 'ayuda' => self::VARIAS,
                    'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL, 'opciones' => $ep32],
                ['id' => 'ep_3_2_v', 'cod' => 'EP.3.2.v', 'tipo' => $d, 'verificacion' => true, 'tendencias' => ['T1', 'T2', 'T7'],
                    'label' => 'Describa un ejemplo de aplicación.',
                    'si' => ['campo' => 'ep_3_2', 'en' => array_map('strval', array_keys($ep32))]],
                ['id' => 'ep_3_3', 'cod' => 'EP.3.3', 'tipo' => $v, 'tendencias' => ['T4'],
                    'label' => '3.3 ¿Identificó barreras que limitan la aplicación de lo aprendido?', 'ayuda' => self::VARIAS,
                    'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL, 'excluyentes' => ['sin_barreras'],
                    'opciones' => self::numeradas([
                        'Falta de recursos materiales o tecnológicos en el lugar de trabajo',
                        'Falta de apoyo de la jefatura directa o supervisores',
                        'Resistencia al cambio de compañeras o compañeros',
                        'Falta de tiempo para aplicar nuevas prácticas',
                        'Desconexión entre los contenidos del curso y la realidad laboral',
                        'Factores económicos o presupuestarios'],
                        ['sin_barreras' => 'No identifiqué barreras específicas'] + $otras)],
                ['id' => 'ep_3_4', 'cod' => 'EP.3.4', 'tipo' => $v, 'tendencias' => ['T4'],
                    'label' => '3.4 ¿Qué acciones tomó para facilitar la transferencia de los aprendizajes al contexto laboral?',
                    'ayuda' => self::VARIAS, 'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                    'excluyentes' => ['sin_acciones'],
                    'opciones' => self::numeradas([
                        'Diseñé actividades prácticas vinculadas a situaciones reales de trabajo',
                        'Proporcioné materiales de apoyo para consulta posterior',
                        'Realicé seguimiento con las personas participantes después del curso',
                        'Coordiné con empleadores o supervisores',
                        'Propuse ajustes al diseño del curso para mayor pertinencia'],
                        ['sin_acciones' => 'No tomé acciones específicas para facilitar la transferencia'] + $otras)],
            ]],
            5 => ['titulo' => '4 · Cobertura de las 10 tendencias de la formación por competencias',
                'intro' => 'Para cada tendencia indique (a) cómo se evidenció durante la implementación y (b) si recogió '
                    . 'información para evaluarla. En (a) puede marcar más de una opción.',
                'campos' => array_merge(
                    self::tendencia_ep('T1', 'Modelo T: formación integral de habilidades técnicas y transversales', [
                        'Actividades que combinaron conocimiento técnico y habilidades transversales',
                        'Casos prácticos que integraron múltiples competencias',
                        'Evaluaciones que valoraron tanto el saber como el saber hacer y el ser']),
                    self::tendencia_ep('T2', 'Equidad de género e inclusión', [
                        'Uso de lenguaje no sexista e inclusivo en materiales y comunicación',
                        'Contenidos que abordan explícitamente la equidad de género en el ámbito laboral',
                        'Dinámicas y actividades que promovieron la participación equitativa',
                        'Adaptaciones para participantes con necesidades específicas (discapacidad, edad u otras)',
                        'Abordaje de sesgos o estereotipos de género relacionados con el área de capacitación']),
                    self::tendencia_ep('T3', 'Contextualización: pertinencia con el entorno laboral real', [
                        'Casos y ejemplos tomados del contexto laboral real de las personas participantes',
                        'Actividades realizadas en el entorno de trabajo real',
                        'Ajustes al contenido a partir del diagnóstico de necesidades del grupo',
                        'Participación de empleadores o referentes del sector en el curso']),
                    self::tendencia_ep('T4', 'Ecosistema laboral: vinculación con el mercado y el sector productivo', [
                        'Información actualizada sobre tendencias del mercado laboral del sector',
                        'Vinculación con empresas o empleadores del área',
                        'Análisis de perfiles ocupacionales actualizados',
                        'Información sobre certificaciones o estándares reconocidos por el sector']),
                    self::tendencia_ep('T5', 'Territorialidad: pertinencia con el contexto geográfico y cultural local', [
                        'Contenidos adaptados a las condiciones y recursos del territorio local',
                        'Uso de ejemplos y referencias del contexto cultural y geográfico del grupo',
                        'Reconocimiento de saberes y prácticas locales como punto de partida',
                        'Vínculos con instituciones, organizaciones o redes locales']),
                    self::tendencia_ep('T6', 'Sostenibilidad: incorporación de dimensiones ambientales y sociales', [
                        'Contenidos sobre prácticas sostenibles en el área de trabajo',
                        'Reflexión sobre el impacto ambiental de las actividades del sector',
                        'Integración de criterios sociales (bienestar, comunidad) en el análisis del trabajo',
                        'Uso de materiales y metodologías con criterios de sostenibilidad']),
                    self::tendencia_ep('T7', 'Digitalización: uso de tecnologías digitales en la formación y en el trabajo', [
                        'Uso de herramientas digitales como parte de las actividades de aprendizaje',
                        'Contenidos sobre competencias digitales requeridas en el sector',
                        'Uso de plataforma de aprendizaje en línea o recursos digitales',
                        'Actividades que requirieron que las personas participantes usaran tecnología']),
                    self::tendencia_ep('T8', 'Internacionalización: estándares y referentes internacionales', [
                        'Referencia a estándares, normas o certificaciones internacionales del sector',
                        'Comparación de prácticas nacionales con referentes internacionales',
                        'Uso de materiales o recursos de organismos internacionales',
                        'Mención de tendencias globales relevantes para el área de capacitación']),
                    self::tendencia_ep('T9', 'Aprendizaje activo: metodologías centradas en la persona participante', [
                        'Actividades prácticas, simulaciones o talleres que involucraron activamente a las personas participantes',
                        'Trabajo colaborativo o en equipos',
                        'Proyectos o productos desarrollados por las personas participantes',
                        'Estrategias de resolución de problemas reales',
                        'Espacios de reflexión y metacognición sobre el propio aprendizaje']),
                    self::tendencia_ep('T10', 'Evaluación auténtica: evaluación vinculada al desempeño real', [
                        'Evaluaciones basadas en tareas o productos del mundo real',
                        'Rúbricas que valoran el desempeño en contexto',
                        'Observación directa del desempeño en el entorno de trabajo',
                        'Portafolios o evidencias acumuladas del aprendizaje',
                        'Autoevaluación y coevaluación de las personas participantes'])
                )],
            6 => ['titulo' => '5 · Valoración global del proceso formativo', 'campos' => [
                ['id' => 'ep_5_1', 'cod' => 'EP.5.1', 'tipo' => $v, 'tendencias' => ['T7', 'T9', 'T10'],
                    'label' => '5.1 En retrospectiva, ¿qué aspectos del diseño del proceso de aprendizaje funcionaron mejor '
                        . 'durante la implementación?',
                    'ayuda' => self::VARIAS, 'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                    'opciones' => self::numeradas([
                        'La secuencia y organización de los contenidos',
                        'Las estrategias didácticas y la metodología empleada',
                        'Los materiales y recursos utilizados',
                        'La evaluación y la realimentación a las personas participantes',
                        'La pertinencia de los contenidos con el contexto laboral',
                        'La incorporación de tecnología en el proceso formativo'], $otras)],
                ['id' => 'ep_5_2', 'cod' => 'EP.5.2', 'tipo' => $v,
                    'tendencias' => ['T2', 'T3', 'T4', 'T6', 'T7', 'T9', 'T10'],
                    'label' => '5.2 ¿Qué aspectos del diseño del proceso de aprendizaje requieren mejora para futuras '
                        . 'implementaciones?',
                    'ayuda' => self::VARIAS, 'otro' => self::OTRAS, 'otro_label' => self::OTRAS_LABEL,
                    'opciones' => self::numeradas([
                        'Mayor contextualización de contenidos al entorno laboral real',
                        'Mayor incorporación de metodologías activas y participativas',
                        'Mejora de los instrumentos de evaluación',
                        'Mayor atención a la equidad de género y la inclusión',
                        'Mayor incorporación de herramientas digitales',
                        'Mayor vinculación con el mercado laboral y los empleadores',
                        'Mayor cobertura de criterios de sostenibilidad'], $otras)],
                ['id' => 'ep_5_3', 'cod' => 'EP.5.3', 'tipo' => $u,
                    'label' => '5.3 ¿Cómo evalúa el nivel de logro general del curso en relación con sus objetivos originales?',
                    'opciones' => ['muyalto' => 'Muy alto: se cumplieron todos los objetivos previstos',
                        'alto' => 'Alto: se cumplió la mayoría de los objetivos con resultados satisfactorios',
                        'medio' => 'Medio: se cumplieron parcialmente los objetivos',
                        'bajo' => 'Bajo: hubo dificultades significativas para cumplir los objetivos',
                        'sin_info' => 'No cuento con información suficiente para evaluarlo']],
            ]],
        ];
    }
}
