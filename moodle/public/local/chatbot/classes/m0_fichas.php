<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0 «Calidad de la plataforma»: definicion de las fichas del estudio en formulario (producto 0.4).
 *
 * Los textos de las preguntas y de las opciones son los de los Anexos 1 a 3 (Parte 1) y de la ficha de perfil del Modulo 1
 * (documento 3), sin cambios; lo que se agrega es lo que pide el producto 0.4: preguntas condicionales, opciones excluyentes,
 * descripciones de verificacion (0.4 §1.5), precarga y codigos de item con prefijo de ficha (PF, EA, DU y EP).
 *
 * Cada campo: id, cod (codigo de item que ve el asistente), tipo (m0_ficha::T_*), label, ayuda, opciones, otro (opcion que
 * pide precisar en texto), excluyentes (opciones de ausencia), opcional, si (se muestra solo si otro campo tiene uno de esos
 * valores: ['campo' => id, 'en' => [...]]), requerido_si (obligatorio solo en esos valores), privado (no viaja al asistente),
 * verificacion (descripcion de verificacion de 0.4 §1.5) y precarga (clave de la precarga). Todo es puro.
 */
class m0_fichas {

    /** @var string Fichas del estudio. */
    const PERFIL = 'perfil';
    const EXANTE = 'ex_ante';
    const DURANTE = 'durante';
    const EXPOST = 'ex_post';

    /** @var string[] Prefijo del codigo de item de cada ficha (0.8 §5). */
    const PREFIJOS = [self::PERFIL => 'PF', self::EXANTE => 'EA', self::DURANTE => 'DU', self::EXPOST => 'EP'];

    /** @var string[] Version de cada formulario: cada envio la guarda (0.8 §5). */
    const VERSIONES = [self::PERFIL => 'PF-1.0', self::EXANTE => 'EA-1.0', self::DURANTE => 'DU-1.0', self::EXPOST => 'EP-1.0'];

    /** @var string Texto de la confirmacion de envio (reemplaza firma, fecha y validacion: 0.4 §1.2). */
    const CONFIRMACION = 'Confirmo que la información corresponde a mi práctica en el curso indicado.';

    /** @var string[] Texto guia de las descripciones (0.4 §1.4), sin modelo de respuesta. */
    const GUIA_DESCRIPCION = 'Describa una situación concreta de su curso: qué se hizo, con quiénes y cómo.';
    const GUIA_VERIFICACION = 'Indique qué registro o documento existe y qué muestra.';

    /** @var string[] Regiones de Chile (lista de la identificacion de la ficha ex ante). */
    const REGIONES = ['arica' => 'Arica y Parinacota', 'tarapaca' => 'Tarapacá', 'antofagasta' => 'Antofagasta',
        'atacama' => 'Atacama', 'coquimbo' => 'Coquimbo', 'valparaiso' => 'Valparaíso',
        'metropolitana' => 'Metropolitana de Santiago', 'ohiggins' => 'Libertador General Bernardo O\'Higgins',
        'maule' => 'Maule', 'nuble' => 'Ñuble', 'biobio' => 'Biobío', 'araucania' => 'La Araucanía', 'losrios' => 'Los Ríos',
        'loslagos' => 'Los Lagos', 'aysen' => 'Aysén del General Carlos Ibáñez del Campo',
        'magallanes' => 'Magallanes y de la Antártica Chilena'];

    /** @var string[] Enunciado de P11 segun el grupo y la modalidad del piloto (0.4 §7). */
    const P11 = [
        'caso_simulado' => [
            m0::CONTROL => 'Último curso implementado',
            m0::PRUEBA => 'Un curso que dicta habitualmente, de preferencia el último implementado (es el que diseñará en el Módulo 2)',
        ],
        'cursos_en_ejecucion' => [
            m0::CONTROL => 'El curso que ejecuta durante el piloto',
            m0::PRUEBA => 'El curso que ejecuta durante el piloto',
        ],
    ];

    /**
     * Una ficha por su nombre.
     *
     * @param string $ficha
     * @param string $grupo m0::PRUEBA o m0::CONTROL.
     * @param string $modalidad Modalidad del piloto.
     * @return array numero de seccion => ['titulo', 'intro' (opcional), 'campos'].
     */
    public static function get(string $ficha, string $grupo, string $modalidad): array {
        switch ($ficha) {
            case self::PERFIL:
                return self::perfil($grupo, $modalidad);
            case self::EXANTE:
                return self::exante();
            case self::DURANTE:
                return class_exists('\local_chatbot\m0_fichas_control') ? m0_fichas_control::durante() : [];
            case self::EXPOST:
                return class_exists('\local_chatbot\m0_fichas_control') ? m0_fichas_control::expost() : [];
        }
        return [];
    }

    /**
     * Ficha de perfil: la del Modulo 1 (documento 3, seccion 2), sin cambios, con las precisiones de 0.4 §3: P12 y P13 solo en
     * el grupo de prueba y el enunciado de P11 segun el grupo y la modalidad.
     *
     * @param string $grupo
     * @param string $modalidad
     * @return array
     */
    public static function perfil(string $grupo, string $modalidad): array {
        $salida = [];
        foreach (nucleo_perfil::sections() as $n => $s) {
            $campos = [];
            foreach ($s['campos'] as $c) {
                if (in_array($c['id'], ['p12', 'p13'], true) && $grupo !== m0::PRUEBA) {
                    continue;
                }
                $c['cod'] = 'PF.' . strtoupper(str_replace('_', '.', $c['id']));
                if ($c['id'] === 'p11_curso') {
                    $c['label'] = self::P11[$modalidad][$grupo] ?? self::P11['caso_simulado'][$grupo] ?? $c['label'];
                }
                if ($c['id'] === 'p12') {
                    $c['label'] = 'Tiempo semanal disponible';
                }
                if ($c['id'] === 'p13') {
                    $c['label'] = 'Qué espera fortalecer';
                }
                $campos[] = $c;
            }
            $salida[$n] = ['titulo' => $s['titulo'], 'campos' => $campos];
        }
        return $salida;
    }

    /**
     * Opciones de las tres respuestas graduadas de las preguntas E1 a E7 (descripcion obligatoria en la segunda y la tercera).
     *
     * @param string $id
     * @param string $num
     * @param string $tendencia
     * @param string $pregunta
     * @param string[] $opciones Tres textos.
     * @param string $descripcion Rotulo de la descripcion.
     * @param string $ayuda
     * @return array[] Dos campos.
     */
    private static function graduada(string $id, string $num, string $tendencia, string $pregunta, array $opciones,
            string $descripcion, string $ayuda = ''): array {
        return [
            ['id' => $id, 'cod' => 'EA.' . $num, 'tipo' => m0_ficha::T_UNA, 'label' => $num . '. ' . $pregunta,
                'tendencias' => [$tendencia], 'ayuda' => $ayuda,
                'opciones' => ['1' => $opciones[0], '2' => $opciones[1], '3' => $opciones[2]]],
            ['id' => $id . '_d', 'cod' => 'EA.' . $num . '.d', 'tipo' => m0_ficha::T_DESCRIPCION, 'label' => $descripcion,
                'requerido_si' => ['campo' => $id, 'en' => ['2', '3']]],
        ];
    }

    /**
     * Ficha ex ante: practica de diseno (Anexo 1), con las reglas de 0.4 §4. Sobre el ultimo curso implementado, en todas las
     * modalidades. No se pregunta el grupo ni el nombre (0.4 §1.2); la fecha la registra el sistema.
     *
     * @return array
     */
    public static function exante(): array {
        $u = m0_ficha::T_UNA;
        $v = m0_ficha::T_VARIAS;
        $d = m0_ficha::T_DESCRIPCION;
        $t = m0_ficha::T_TEXTO;
        return [
            1 => ['titulo' => 'A · Identificación general', 'campos' => [
                ['id' => 'a_mismo', 'cod' => 'EA.A.mismo', 'tipo' => $u, 'privado' => true,
                    'label' => '¿El último curso que implementó es el mismo que indicó en su ficha de perfil (P11)?',
                    'ayuda' => 'Si lo es, los datos que coinciden se completan desde su perfil para que los confirme o corrija.',
                    'opciones' => ['si' => 'Sí', 'no' => 'No']],
                ['id' => 'a_organismo', 'cod' => 'EA.A.organismo', 'tipo' => $t, 'label' => 'Organismo ejecutor', 'privado' => true],
                ['id' => 'a_plan', 'cod' => 'EA.A.plan', 'tipo' => $t, 'label' => 'Plan formativo y nivel', 'precarga' => 'p11_curso'],
                ['id' => 'a_inicio', 'cod' => 'EA.A.inicio', 'tipo' => m0_ficha::T_FECHA, 'label' => 'Fecha de inicio'],
                ['id' => 'a_termino', 'cod' => 'EA.A.termino', 'tipo' => m0_ficha::T_FECHA, 'label' => 'Fecha de término'],
                ['id' => 'a_participantes', 'cod' => 'EA.A.participantes', 'tipo' => m0_ficha::T_NUMERO,
                    'label' => 'N.º de participantes', 'precarga' => 'p11_participantes'],
                ['id' => 'a_region', 'cod' => 'EA.A.region', 'tipo' => m0_ficha::T_LISTA, 'label' => 'Región',
                    'opciones' => self::REGIONES],
                ['id' => 'a_modalidad', 'cod' => 'EA.A.modalidad', 'tipo' => $u, 'label' => 'Modalidad', 'precarga' => 'p11_modalidad',
                    'opciones' => ['presencial' => 'Presencial', 'hibrida' => 'Híbrida', 'enlinea' => 'En línea']],
            ]],
            2 => ['titulo' => 'B · Aprendizaje esperado y alineación con las necesidades del grupo', 'campos' => [
                ['id' => 'b_ae', 'cod' => 'EA.B.ae', 'tipo' => $t, 'label' => '¿Cuál fue el aprendizaje esperado?',
                    'tendencias' => ['T3', 'T10']],
                ['id' => 'b_criterio', 'cod' => 'EA.B.criterio', 'tipo' => $t, 'label' => '¿Cuál fue el criterio principal de evaluación?',
                    'tendencias' => ['T10']],
                ['id' => 'b_tiempo', 'cod' => 'EA.B.tiempo', 'tipo' => $t, 'label' => '¿Cuánto tiempo tomó la evaluación?',
                    'tendencias' => ['T10']],
                ['id' => 'b1', 'cod' => 'EA.B1', 'tipo' => $u, 'tendencias' => ['T3'],
                    'label' => 'B1. Al diseñar el último curso que implementó, ¿el plan formativo estuvo alineado con lo que el grupo '
                        . 'necesitaba aprender?',
                    'opciones' => ['1' => 'Totalmente alineado: el plan respondía bien a las necesidades del grupo.',
                        '2' => 'Parcialmente alineado: hubo contenidos que ajusté o que no respondían al grupo.',
                        '3' => 'Con ajustes importantes pendientes: el plan tenía brechas de pertinencia notables.']],
                ['id' => 'b1_d', 'cod' => 'EA.B1.d', 'tipo' => $d,
                    'label' => 'Describa brevemente cómo fue esa alineación en la práctica: qué funcionó y qué no respondió bien al grupo.'],
            ]],
            3 => ['titulo' => 'C · Caracterización del grupo y del contexto', 'campos' => [
                ['id' => 'c1', 'cod' => 'EA.C1', 'tipo' => $u, 'tendencias' => ['T2', 'T3'],
                    'label' => 'C1. ¿Cuál de las siguientes opciones describe mejor cómo preparó el diseño del curso?',
                    'ayuda' => 'Marque solo una opción.',
                    'opciones' => ['1' => 'Partí de los objetivos del curso y diseñé las actividades para el grupo en su conjunto.',
                        '2' => 'Revisé si había participantes con perfiles distintos, pero mantuve un diseño común, adaptando el '
                            . 'lenguaje o los ejemplos.',
                        '3' => 'Organicé al grupo en subgrupos según sus necesidades y adapté algunas actividades o contenidos para '
                            . 'cada uno.',
                        '4' => 'Diseñé experiencias diferenciadas por subgrupo, con actividades, estrategias y materiales distintos '
                            . 'según el perfil.',
                        '5' => 'Diseñé experiencias diferenciadas y establecí un mecanismo de seguimiento individual durante el curso.']],
                ['id' => 'c1_d', 'cod' => 'EA.C1.d', 'tipo' => $d,
                    'label' => 'Si adaptó el diseño (opciones 3, 4 o 5), describa brevemente cómo lo hizo.',
                    'requerido_si' => ['campo' => 'c1', 'en' => ['3', '4', '5']]],
                ['id' => 'c_motivos', 'cod' => 'EA.C.motivos', 'tipo' => $v, 'otro' => 'otro',
                    'label' => '¿Cuáles considera que fueron los principales motivos por los que las personas participantes tomaron '
                        . 'este curso?',
                    'ayuda' => 'Marque todos los que apliquen, según lo que identificó al diseñar la experiencia.',
                    'otro_label' => 'Especifique otros motivos observados en el grupo.',
                    'opciones' => ['empleo' => 'Conseguir un nuevo empleo o acceder a uno mejor remunerado',
                        'reforzar' => 'Reforzar o actualizar conocimientos y habilidades del oficio',
                        'independiente' => 'Trabajar de forma independiente (por cuenta propia)',
                        'negocio' => 'Abrir o fortalecer un negocio propio',
                        'requisito' => 'Cumplir un requisito laboral o de certificación',
                        'interes' => 'Interés personal o curiosidad por la temática',
                        'ingresos' => 'Mejorar sus ingresos en el empleo actual',
                        'reinsercion' => 'Reinsertarse en el mercado laboral',
                        'otro' => 'Otro (especifique a continuación)']],
                ['id' => 'c_momento', 'cod' => 'EA.C.momento', 'tipo' => $u,
                    'label' => '¿En qué momento identificó estas necesidades de las personas participantes?',
                    'ayuda' => 'Marque la opción que predominó.',
                    'opciones' => ['antes' => 'Antes de iniciar el diseño del curso, como insumo para planificarlo',
                        'durante' => 'Durante el desarrollo del curso, a medida que conoció al grupo',
                        'final' => 'Al finalizar el curso, en retrospectiva']],
                ['id' => 'c2', 'cod' => 'EA.C2', 'tipo' => $u, 'tendencias' => ['T3'],
                    'label' => 'C2. Al diseñar el último curso, ¿en qué medida exploró el dominio previo del grupo?',
                    'opciones' => ['si' => 'Realicé algún tipo de diagnóstico o exploración del dominio previo antes de comenzar.',
                        'no' => 'No realicé una exploración formal del dominio previo antes de implementar.']],
                ['id' => 'c2_como', 'cod' => 'EA.C2.como', 'tipo' => $v, 'otro' => 'otro', 'si' => ['campo' => 'c2', 'en' => ['si']],
                    'label' => 'Si exploró el dominio previo, ¿cómo lo hizo?', 'ayuda' => 'Marque todas las que apliquen.',
                    'opciones' => ['prueba' => 'Prueba diagnóstica escrita o en línea',
                        'oral' => 'Exploración oral o conversacional al inicio de la sesión',
                        'antecedentes' => 'Revisión de antecedentes o historial formativo del grupo',
                        'practica' => 'Actividad práctica inicial de sondeo', 'otro' => 'Otro']],
                ['id' => 'c2_evid', 'cod' => 'EA.C2.evid', 'tipo' => $v, 'si' => ['campo' => 'c2', 'en' => ['si']],
                    'excluyentes' => ['sin'],
                    'label' => '¿Qué evidencia generó esa revisión?', 'ayuda' => 'Marque todas las que apliquen.',
                    'opciones' => ['registro' => 'Registro escrito o digital con resultados del diagnóstico',
                        'ajuste' => 'Ajuste documentado del plan o la estrategia según los resultados',
                        'informal' => 'Solo observación informal, sin registro formal',
                        'sin' => 'Sin evidencia: la revisión fue informal o no la realicé']],
                ['id' => 'c2_d', 'cod' => 'EA.C2.d', 'tipo' => $d, 'si' => ['campo' => 'c2', 'en' => ['si']],
                    'label' => 'Describa cómo incorporó el dominio previo en ese último curso.'],
                ['id' => 'c3', 'cod' => 'EA.C3', 'tipo' => $u, 'tendencias' => ['T4'],
                    'label' => 'C3. Al diseñar el último curso, ¿cómo estableció la alineación del plan formativo con la norma de '
                        . 'competencia?',
                    'ayuda' => 'Los planes SENCE están referenciados a una norma o estándar. Esta pregunta busca identificar cómo '
                        . 'concretó esa alineación en el diseño del último curso.',
                    'opciones' => ['1' => 'Apliqué el estándar tal como está definido, sin modificaciones.',
                        '2' => 'Contextualicé el estándar: mantuve el contenido, pero adapté ejemplos, lenguaje o situaciones al '
                            . 'grupo y al territorio.',
                        '3' => 'Adapté el nivel de profundidad o la secuencia según el grupo, respetando los criterios del estándar.',
                        '4' => 'Incorporé elementos del puesto de trabajo real que van más allá del estándar.']],
                ['id' => 'c3_evid', 'cod' => 'EA.C3.evid', 'tipo' => $v, 'excluyentes' => ['sin'],
                    'label' => '¿Qué evidencia documental existió de esa alineación?', 'ayuda' => 'Marque todas las que apliquen.',
                    'opciones' => ['cita' => 'La ficha técnica o el plan formativo citaba explícitamente la norma o estándar de '
                            . 'referencia.',
                        'trazable' => 'Los criterios de evaluación eran trazables a los criterios del estándar.',
                        'mapeo' => 'Existía un mapeo o tabla de equivalencia entre los contenidos y el estándar.',
                        'registro' => 'La contextualización o adaptación quedó registrada por escrito en el plan o en una nota técnica.',
                        'sin' => 'No hubo evidencia documental: la alineación era de mi conocimiento o del organismo ejecutor.']],
                ['id' => 'c3_d', 'cod' => 'EA.C3.d', 'tipo' => $d,
                    'label' => 'Describa cómo aplicó o adaptó la norma o el estándar en ese último curso.'],
                ['id' => 'c4', 'cod' => 'EA.C4', 'tipo' => $u, 'tendencias' => ['T5'],
                    'label' => 'C4. Pertinencia territorial: al diseñar el último curso, ¿el entorno local ofrecía situaciones reales '
                        . 'aprovechables para el aprendizaje?',
                    'opciones' => ['si' => 'Sí: el entorno local ofreció ejemplos o contextos directamente aprovechables.',
                        'parcial' => 'Parcialmente.', 'no' => 'No: el entorno local no facilitó referencias directas.']],
                ['id' => 'c4_d', 'cod' => 'EA.C4.d', 'tipo' => $d, 'label' => 'Mencione ejemplos relacionados con su respuesta.',
                    'requerido_si' => ['campo' => 'c4', 'en' => ['si', 'parcial']]],
            ]],
            4 => ['titulo' => 'D · Práctica de diseño e implementación',
                'intro' => 'Describa cómo diseñó e implementó el último curso con este tipo de grupo. No hay respuestas correctas: el '
                    . 'objetivo es registrar sus decisiones de diseño en esa experiencia.', 'campos' => [
                ['id' => 'd1', 'cod' => 'EA.D1', 'tipo' => $u, 'tendencias' => ['T9'],
                    'label' => 'D1. Estrategia didáctica que seleccionó al diseñar el último curso para este tipo de aprendizaje',
                    'opciones' => ['proyecto' => 'Proyecto o trabajo por encargo', 'problemas' => 'Resolución de problemas',
                        'casos' => 'Estudio de casos', 'expositiva' => 'Clase expositiva o charla magistral',
                        'demostracion' => 'Demostración guiada', 'simulacion' => 'Simulación o juego de roles',
                        'terreno' => 'Práctica supervisada en terreno', 'taller' => 'Taller práctico',
                        'mixta' => 'Mixta o según el grupo']],
                ['id' => 'd1_d', 'cod' => 'EA.D1.d', 'tipo' => $d,
                    'label' => 'Describa cómo aplicó esta estrategia en ese último curso: qué hacía la persona participante y qué '
                        . 'hacía usted.'],
                ['id' => 'd2_evid', 'cod' => 'EA.D2.evid', 'tipo' => $u, 'tendencias' => ['T10'],
                    'label' => 'D2. Evidencia e instrumento de evaluación que planificó al diseñar el último curso: evidencia principal',
                    'opciones' => ['producto' => 'Producto elaborado', 'desempeno' => 'Desempeño observado',
                        'informe' => 'Informe o presentación']],
                ['id' => 'd2_inst', 'cod' => 'EA.D2.inst', 'tipo' => $v, 'tendencias' => ['T10'], 'label' => 'Instrumento evaluativo',
                    'opciones' => ['rubrica' => 'Rúbrica', 'cotejo' => 'Lista de cotejo', 'observacion' => 'Pauta de observación',
                        'prueba' => 'Prueba aplicada']],
                ['id' => 'd2_d', 'cod' => 'EA.D2.d', 'tipo' => $d,
                    'label' => 'Describa cuándo y cómo aplicó el o los instrumentos de evaluación en ese último curso.'],
                ['id' => 'd3', 'cod' => 'EA.D3', 'tipo' => $v, 'tendencias' => ['T7'], 'excluyentes' => ['sin'],
                    'label' => 'D3. Recursos digitales que incorporó al diseñar el último curso',
                    'ayuda' => 'Marque todos los que apliquen.',
                    'opciones' => ['lms' => 'Plataforma virtual o LMS', 'software' => 'Software especializado',
                        'audiovisual' => 'Material audiovisual', 'guias' => 'Guías o manuales del sector',
                        'organismo' => 'Plataforma o software del organismo ejecutor', 'sin' => 'Sin recursos digitales']],
                ['id' => 'd3_v', 'cod' => 'EA.D3.v', 'tipo' => $d, 'verificacion' => true,
                    'si' => ['campo' => 'd3', 'en' => ['lms', 'software', 'organismo']],
                    'label' => 'Describa cómo usaron ese recurso las personas participantes.'],
                ['id' => 'd3_obs', 'cod' => 'EA.D3.obs', 'tipo' => $d, 'opcional' => true, 'label' => 'Observaciones (opcional).'],
            ]],
            5 => ['titulo' => 'E · Tendencias de la formación por competencias',
                'intro' => 'Responda pensando en las decisiones que tomó al diseñar el último curso con este tipo de grupo.',
                'campos' => array_merge(
                    self::graduada('e1', 'E1', 'T1', 'Al diseñar el último curso, ¿el plan incorporó competencias transversales además '
                        . 'de las técnicas del oficio (Modelo T)?', [
                        'El plan abordó únicamente competencias técnicas del oficio, sin incorporar elementos transversales.',
                        'Sí, de forma implícita: había elementos transversales, pero no declarados formalmente.',
                        'Sí, de forma explícita: el plan definía actividades o criterios formales para competencias transversales.'],
                        'Describa qué competencias transversales estuvieron presentes en ese último curso.'),
                    self::graduada('e2', 'E2', 'T3', 'Al diseñar el último curso, ¿adaptó el plan formativo al contexto específico del '
                        . 'grupo, más allá del estándar?', [
                        'Implementé el plan estándar del organismo ejecutor sin adaptaciones al contexto del grupo.',
                        'Adaptación informal: hice ajustes según el grupo, sin dejar registro escrito.',
                        'Adaptación documentada: el plan tuvo modificaciones registradas para el contexto del grupo.'],
                        'Describa las adaptaciones que realizó al plan en ese último curso.'),
                    self::graduada('e3', 'E3', 'COMPLEMENTARIO', 'Al diseñar el último curso, ¿le dio al plan una estructura modular '
                        . 'con competencias acumulables o reconocibles?', [
                        'Fue un bloque único, sin diferenciación de módulos ni progresión reconocible.',
                        'Tuvo partes diferenciadas, pero no eran acumulables ni tenían reconocimiento parcial.',
                        'Sí: tuvo módulos con progresión reconocible y posibilidad de reconocimiento parcial.'],
                        'Describa cómo estaba estructurado el plan en módulos o etapas en ese último curso.'),
                    self::graduada('e4', 'E4', 'T4', 'Al diseñar el último curso, ¿vinculó el aprendizaje con actores del ecosistema '
                        . 'laboral y con el impacto en la empleabilidad?', [
                        'El plan se centró en el contenido, sin vinculación explícita con el ecosistema laboral ni con el puesto de '
                            . 'trabajo.',
                        'Referencia parcial: se mencionó el puesto o a actores, pero sin articulación explícita ni documentada.',
                        'Articulación explícita: actores externos participaron y los aprendizajes se vincularon con funciones reales.'],
                        'Describa cómo el plan vinculó el aprendizaje con el puesto de trabajo o con actores del ecosistema en ese '
                            . 'último curso.',
                        'Considere si incorporó insumos de empresas o sindicatos, y si los aprendizajes se articularon con funciones '
                            . 'reales del puesto.'),
                    self::graduada('e5', 'E5', 'T2', 'Al diseñar el último curso, ¿consideró la perspectiva de género en el plan '
                        . 'formativo?', [
                        'El diseño no consideró la perspectiva de género de forma explícita.',
                        'Se incorporó de forma parcial o informal: lenguaje inclusivo o ejemplos equilibrados, sin sistematización.',
                        'Se incorporó de forma explícita y documentada: el plan consideró trayectorias o condiciones diferenciadas por '
                            . 'género en contenidos, ejemplos o actividades.'],
                        'Describa cómo se consideró la perspectiva de género en el diseño del plan.',
                        'Considere si el diseño incluyó lenguaje inclusivo, ejemplos no estereotipados o ajustes a las condiciones y '
                            . 'trayectorias diferenciadas de mujeres y hombres en el oficio.'),
                    self::graduada('e6', 'E6', 'T6', 'Al diseñar el último curso, ¿incorporó dimensiones ambientales o sociales del '
                        . 'trabajo en el plan formativo?', [
                        'El diseño no incorporó dimensiones ambientales ni sociales del trabajo.',
                        'Se incorporaron de forma parcial o informal: se mencionaron en algún momento, sin actividades ni criterios '
                            . 'definidos.',
                        'Se incorporaron de forma explícita y documentada: el plan incluyó actividades o criterios de evaluación sobre '
                            . 'prácticas sostenibles del oficio.'],
                        'Describa cómo se incorporaron las dimensiones ambientales o sociales en el diseño del plan.',
                        'Considere, por ejemplo, el uso responsable de materiales, energía y residuos, el impacto ambiental de las '
                            . 'tareas del oficio, la seguridad y el bienestar en el trabajo o el aporte a la comunidad.'),
                    self::graduada('e7', 'E7', 'T8', 'Al diseñar el último curso, ¿utilizó estándares, normas o referentes '
                        . 'internacionales del sector?', [
                        'El diseño no utilizó estándares ni referentes internacionales.',
                        'Se mencionaron de forma general, sin incorporarlos en contenidos, actividades o criterios de evaluación.',
                        'Se incorporaron de forma explícita y documentada: contenidos, actividades o criterios referidos a una norma o '
                            . 'estándar internacional identificado.'],
                        'Describa qué estándares o referentes internacionales utilizó y cómo los incorporó.',
                        'Considere, por ejemplo, normas técnicas internacionales (ISO u otras), certificaciones reconocidas '
                            . 'internacionalmente, estándares de organismos internacionales o comparaciones con prácticas de otros '
                            . 'países.')
                )],
            6 => ['titulo' => 'F · Síntesis global', 'campos' => [
                ['id' => 'f1_pert', 'cod' => 'EA.F1.pertinencia', 'tipo' => $u,
                    'label' => 'F1. Valoración global del diseño del último curso: pertinencia global',
                    'opciones' => ['muyalta' => 'Muy alta', 'alta' => 'Alta', 'media' => 'Media', 'baja' => 'Baja']],
                ['id' => 'f1_dif', 'cod' => 'EA.F1.dificultad', 'tipo' => $u, 'label' => 'Principal dificultad en el diseño',
                    'opciones' => ['recursos' => 'Falta de recursos', 'dominio' => 'Bajo dominio previo del grupo',
                        'alineacion' => 'Escasa alineación del plan', 'tiempo' => 'Tiempo insuficiente']],
                ['id' => 'f2', 'cod' => 'EA.F2', 'tipo' => $d,
                    'label' => 'F2. Al diseñar ese último curso, ¿qué aspecto le resultó más difícil? Describa brevemente la dificultad '
                        . 'y cómo la enfrentó (o por qué no pudo resolverla).'],
                ['id' => 'f3', 'cod' => 'EA.F3', 'tipo' => $d, 'opcional' => true,
                    'label' => 'F3. Si encontró alguna dificultad en el diseño, describa con precisión cuál o cuáles fueron',
                    'ayuda' => 'Puede incluir más de una. Indique su naturaleza (técnica, de tiempo, de información disponible, de '
                        . 'recursos u otra) y en qué momento del diseño se presentó.'],
            ]],
        ];
    }

    /**
     * Precarga de una ficha desde la anterior (0.4 §5 y §6: durante desde la ex ante, ex post desde la durante): cada campo con
     * «precarga» toma el valor del campo indicado. Si el origen es una tabla de fechas, toma la primera o la ultima
     * («precarga_toma»). La persona confirma o corrige; el origen queda registrado al enviar (m0_ficha::origins()). Pura.
     *
     * @param array $def Ficha que se precarga.
     * @param array $fuente Datos de la ficha anterior.
     * @return array id del campo => valor propuesto.
     */
    public static function preload(array $def, array $fuente): array {
        $salida = [];
        foreach (m0_ficha::fields($def) as $id => $c) {
            $origen = (string) ($c['precarga'] ?? '');
            if ($origen === '' || !array_key_exists($origen, $fuente)) {
                continue;
            }
            $valor = $fuente[$origen];
            if (is_array($valor)) {
                $fechas = [];
                foreach ($valor as $fila) {
                    foreach ((array) $fila as $x) {
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $x)) {
                            $fechas[] = (string) $x;
                        }
                    }
                }
                if (!$fechas) {
                    continue;
                }
                sort($fechas);
                $valor = ($c['precarga_toma'] ?? 'primera') === 'ultima' ? end($fechas) : reset($fechas);
            }
            $valor = trim((string) $valor);
            if ($valor !== '') {
                $salida[$id] = $valor;
            }
        }
        return $salida;
    }

    /**
     * Precarga de la ficha ex ante desde el perfil (0.4 §4, A): solo si la persona indica que el ultimo curso es el mismo de P11.
     * La modalidad del perfil se traduce a las tres de la ficha.
     *
     * @param array $perfil Datos de la ficha de perfil.
     * @return array id del campo => valor propuesto.
     */
    public static function exante_preload(array $perfil): array {
        $modalidad = ['presencial' => 'presencial', 'elearning' => 'enlinea', 'sincronica' => 'enlinea', 'combinada' => 'hibrida'];
        return array_filter([
            'a_plan' => trim((string) ($perfil['p11_curso'] ?? '')),
            'a_participantes' => trim((string) ($perfil['p11_participantes'] ?? '')),
            'a_modalidad' => $modalidad[(string) ($perfil['p11_modalidad'] ?? '')] ?? '',
        ], static function($v) {
            return $v !== '';
        });
    }
}
