<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema»: el Asistente de desarrollo profesional publica cada producto como una pagina
 * (local_chatbot_nucleo_pagina), con el mismo motor de los Modulos 2 y 3: la pagina pide la generacion, run() la hace con un
 * candado y la persona revisa, confirma las marcas [REVISAR], pide ajustes o acepta.
 *
 * El pedido al modelo (build_prompt(), pura) lleva el rol y las reglas comunes del prompt maestro (nucleo_prompt, textual), la
 * seccion de la pestana, las reglas de esta plataforma, los datos de la persona (seudonimizados) y la libreria de la tarea
 * (kb_router::select_known(), ambito nucleo). Lo que es regla fija lo calcula el codigo y no se le pide al modelo: el
 * calendario de la bienvenida y la matriz de brechas del diagnostico los muestra la plataforma.
 */
class nucleo_asistente {

    /** @var string Version de los pedidos de esta clase (se guarda con cada pagina). */
    const PROMPT_VERSION = 'M1N-v1';

    /** @var int Segundos antes de dar por caida una generacion. */
    const MAX_SEGUNDOS = 240;

    // Estados de la generacion (los mismos de los Modulos 2 y 3).
    const PENDIENTE = 'pendiente';
    const PROCESANDO = 'procesando';
    const LISTO = 'listo';
    const ERROR = 'error';

    /** @var array Tipo de pagina => [tarea de la libreria, bloque de la pestana del prompt maestro]. */
    const TIPOS = ['bienvenida' => ['n1', 'p1'], 'diagnostico' => ['n2', 'p2']];

    /** @var string Reglas de la plataforma, comunes a todas las paginas. */
    const PLATAFORMA = 'CÓMO SE APLICA EN ESTA PLATAFORMA (obligatorio):' . "\n"
        . '- Entregue solo el cuerpo de la página, en Markdown (títulos con ##, listas y tablas en Markdown), sin bloques de '
        . 'código ni comentarios sobre su tarea.' . "\n"
        . '- El encabezado de la pestaña, la nota de contexto y el cierre (confirmación para avanzar y formulario de ajustes) '
        . 'los agrega la plataforma: no los escriba.' . "\n"
        . '- Escriba en español de Chile, con trato de «usted», en lenguaje claro, cercano y respetuoso.' . "\n"
        . '- Use lenguaje inclusivo («la persona facilitadora», «las personas participantes») y no suponga el género de la '
        . 'persona.' . "\n"
        . '- Cuando un dato requiera la confirmación de la persona, márquelo justo después del dato con [REVISAR: motivo breve]. '
        . 'Los corchetes se reservan para esos datos reales: si explica cómo funcionan las marcas, escriba «la marca REVISAR», sin '
        . 'corchetes ni ejemplos.' . "\n"
        . '- Los datos calculados por la plataforma (niveles, prioridades, calendario) son exactos: úselos tal cual, sin '
        . 'recalcularlos ni contradecirlos.';

    /** @var array Reglas de la plataforma propias de cada pagina. */
    const PLATAFORMA_TIPO = [
        'bienvenida' => '- La plataforma calcula el calendario estimado y lo muestra en una tabla debajo de su texto: refiérase '
            . 'a él (por ejemplo, el total de semanas) sin copiar la tabla.' . "\n"
            . '- La pestaña 2 ya quedó habilitada con la ficha completa: invite a responder el diagnóstico, sin decir que se '
            . 'habilita al confirmar esta página.' . "\n"
            . '- Extensión: no más de 300 palabras.',
        'diagnostico' => '- La plataforma muestra la matriz de brechas (niveles declarado, demostrado y final, alertas y '
            . 'prioridades) y la lista de fortalezas en una tabla: no la repita.' . "\n"
            . '- Usted escribe solo la síntesis, de no más de 150 palabras, que integre el perfil y la pregunta final y describa '
            . 'las brechas con las respuestas abiertas. Si lo declarado y lo demostrado no coinciden, plantéelo con respeto como '
            . 'un punto a explorar. Termine con una invitación breve a comentar su contexto o a pedir una revisión.' . "\n"
            . '- No muestre la clave de la parte E ni la correspondencia de ítems y dimensiones.',
    ];

    /** @var string Reglas de la plataforma comunes a las etapas de la ruta formativa base (pestana 3). */
    const PLATAFORMA_RUTA = '- La plataforma ya muestra en el encabezado la unidad, la etapa, el aprendizaje esperado y los criterios, '
        . 'y la nota de contexto: no los repita.' . "\n"
        . '- El aprendizaje esperado y los criterios son exactamente los que se indican abajo: no los modifique (REGLA 2).' . "\n"
        . '- Use los documentos de referencia de la unidad, en la librería, como fuente conceptual y modelo de calidad: mantenga '
        . 'sus conceptos, sus anclajes en EDECOMP con página y su estructura; contextualice los ejemplos con la ficha de perfil y '
        . 'ajuste la profundidad al nivel de la unidad que se indica abajo.';

    /** @var array Reglas de la plataforma propias de cada etapa de la ruta (documento 2.9, secciones 2 a 4). */
    const PLATAFORMA_ETAPA = [
        1 => '- Entregue solo la lectura (etapa 1), con el formato del documento 2.9, sección 2: ficha (como tabla: unidad de '
            . 'competencia, fuentes y tiempo estimado de lectura; el aprendizaje esperado y los criterios ya están en el '
            . 'encabezado), introducción, entre cuatro y siete apartados que indiquen el criterio al que responden, al menos un '
            . 'ejemplo aplicado por criterio, implicancias para la práctica, «Ideas clave» (cuatro) y «Referencias». Extensión '
            . 'total: entre 1.300 y 2.000 palabras, como límite estricto, contando la ficha, los ejemplos y las ideas clave. El '
            . 'documento de referencia es el modelo de estructura, conceptos y anclajes, no de extensión: sintetice sus apartados '
            . 'para no superar el límite.',
        2 => '- Entregue solo el caso de estudio (etapa 2), con el formato del documento 2.9, sección 3: título, presentación '
            . '(150 a 250 palabras), tabla de antecedentes, desafío, tabla de cuatro tareas con su criterio (todos los criterios '
            . 'cubiertos) y «Orientaciones para responder» (50 a 90 palabras). Sitúe el caso según el nivel: práctica propia '
            . '(inicial), curso de aplicación (intermedio), o equipo, institución o más restricciones (avanzado). Los antecedentes '
            . 'deben traer los datos que las tareas exigen. No incluya la solución ni la sugiera.' . "\n"
            . '- La sección editable «Mi análisis» la agrega la plataforma al final: no la escriba.',
        3 => '- Entregue solo la propuesta de solución (etapa 3), con el formato del documento 2.9, sección 4: advertencia '
            . 'inicial, una respuesta por cada tarea del caso vigente (que va abajo) con su criterio, de 120 a 250 palabras, con '
            . 'tablas cuando ordenen la respuesta, alternativas descartadas cuando la tarea pide seleccionar y «Errores frecuentes» '
            . 'de las dimensiones con brecha (40 a 80 palabras).' . "\n"
            . '- Si la persona escribió su análisis, la plataforma lo muestra al lado: no lo comente ni lo califique.',
    ];

    /**
     * Tarea de la libreria, bloque del prompt maestro, unidad y etapa de un tipo de pagina. Funcion pura.
     *
     * @param string $tipo bienvenida, diagnostico o uXeY (etapas 1 a 3 de la ruta; el quiz, etapa 4, aun no se genera).
     * @return array|null [tarea, bloque, unidad, etapa] o null si el tipo no se genera.
     */
    public static function task_of(string $tipo): ?array {
        if (isset(self::TIPOS[$tipo])) {
            return [self::TIPOS[$tipo][0], self::TIPOS[$tipo][1], 0, 0];
        }
        if (preg_match('/^u([1-4])e([1-3])$/', $tipo, $m)) {
            return ['n3u' . $m[1] . 'e' . $m[2], 'p3', (int) $m[1], (int) $m[2]];
        }
        return null;
    }

    /**
     * La unidad en texto para el pedido de una etapa: aprendizaje esperado y criterios fijos, nivel de la unidad y estado de
     * sus dimensiones (calculados por la plataforma). Funcion pura.
     *
     * @param int $unidad
     * @param array $resultado Resultado del diagnostico (nucleo_diagnostico::compute()).
     * @return string
     */
    public static function unit_text(int $unidad, array $resultado): string {
        $u = nucleo_unidades::UNIDADES[$unidad];
        $lineas = ['UNIDAD ' . $unidad . ': ' . $u['nombre'], 'APRENDIZAJE ESPERADO (fijo): ' . $u['ae'], 'CRITERIOS DE EVALUACIÓN (fijos):'];
        foreach ($u['criterios'] as $codigo => $texto) {
            $lineas[] = '- ' . $codigo . ' ' . $texto;
        }
        $lineas[] = 'NIVEL DE LA UNIDAD (calculado por la plataforma): ' . nucleo_diagnostico::unit_level($resultado, $unidad);
        $brechas = [];
        foreach (nucleo_diagnostico::UNIDADES[$unidad] as $d) {
            $x = $resultado['dimensiones'][$d] ?? null;
            if (!$x) {
                continue;
            }
            $lineas[] = '- ' . $d . '. ' . $x['nombre'] . ': nivel final ' . $x['final'] . ($x['alertas']
                ? '; alertas: ' . str_replace('_', ' ', implode(', ', $x['alertas'])) : '');
            if ($x['final'] === nucleo_diagnostico::INICIAL || $x['prioridad']) {
                $brechas[] = $d;
            }
        }
        $lineas[] = 'DIMENSIONES CON BRECHA (para los errores frecuentes): ' . ($brechas ? implode(', ', $brechas) : 'ninguna');
        return implode("\n", $lineas);
    }

    /**
     * Lo que falta en una etapa de la ruta segun su formato (documento 2.9), revisado por el codigo. Funcion pura.
     *
     * @param int $unidad
     * @param int $etapa 1 lectura, 2 caso, 3 propuesta.
     * @param string $html Producto.
     * @return string[] Avisos: corta, larga, sin_ideas, sin_referencias, sin_orientaciones, criterios.
     */
    public static function stage_warnings(int $unidad, int $etapa, string $html): array {
        $texto = html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '</td>', '<br'], [' </p>', ' </li>', ' </td>', ' <br'],
            $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $avisos = [];
        if ($etapa === 1) {
            $palabras = str_word_count($texto, 0, 'áéíóúüñÁÉÍÓÚÜÑ0123456789');
            if ($palabras < 1200) {
                $avisos[] = 'corta';
            } else if ($palabras > 2200) {
                $avisos[] = 'larga';
            }
            if (mb_stripos($texto, 'ideas clave') === false) {
                $avisos[] = 'sin_ideas';
            }
            if (mb_stripos($texto, 'referencias') === false) {
                $avisos[] = 'sin_referencias';
            }
        }
        if ($etapa === 2 && mb_stripos($texto, 'orientaciones') === false) {
            $avisos[] = 'sin_orientaciones';
        }
        if ($etapa === 2 || $etapa === 3) {
            foreach (array_keys(nucleo_unidades::UNIDADES[$unidad]['criterios']) as $codigo) {
                if (strpos($texto, (string) $codigo) === false) {
                    $avisos[] = 'criterios';
                    break;
                }
            }
        }
        return $avisos;
    }

    /**
     * Si una etapa de la ruta se puede generar: la unidad esta abierta y la etapa anterior, confirmada. Funcion pura.
     *
     * @param array $estado Entrada de ruta_nucleo::model() (state()).
     * @param int $unidad
     * @param int $etapa 1 a 3.
     * @return bool
     */
    public static function stage_open(array $estado, int $unidad, int $etapa): bool {
        $modelo = ruta_nucleo::model($estado);
        if ($unidad < 1 || $unidad > nucleo::UNIDADES || $etapa < 1 || $etapa > 3 || $modelo['unidades'][$unidad]['locked']) {
            return false;
        }
        return $etapa === 1 || in_array($etapa - 1, array_map('intval', (array) (($estado['etapas'] ?? [])[$unidad] ?? [])), true);
    }

    /**
     * Pedido al modelo para una pagina. Funcion pura.
     *
     * @param string $tipo Tipo de pagina (task_of()).
     * @param array $c perfil (texto de la ficha), calendario (texto), diagnostico (texto del resultado), unidad (texto de la
     *        unidad, en la ruta), caso (caso vigente, en la propuesta), ajustes (solicitud de la persona, si regenera por
     *        ajuste) y actual (texto vigente de la pagina, en un ajuste).
     * @return string
     */
    public static function build_prompt(string $tipo, array $c): string {
        $b = nucleo_prompt::BLOQUES;
        [, $bloque, , $etapa] = self::task_of($tipo);
        $partes = [$b['rol'], $b['interaccion'], $b['gobernanza'], $b['economia'], $b['formato'], $b[$bloque], $b['calidad']];
        $ajustes = trim((string) ($c['ajustes'] ?? ''));
        if ($ajustes !== '') {
            $partes[] = $b['ajustes'];
        }
        $partes[] = self::PLATAFORMA . "\n" . ($etapa ? self::PLATAFORMA_RUTA . "\n" . self::PLATAFORMA_ETAPA[$etapa]
            : (self::PLATAFORMA_TIPO[$tipo] ?? ''));
        $datos = ['DATOS DE LA PERSONA FACILITADORA (identificador seudonimizado; no se envían nombre ni correo)',
            'FICHA DE PERFIL VIGENTE:', (string) ($c['perfil'] ?? '')];
        if ($etapa) {
            $datos[] = (string) ($c['unidad'] ?? '');
        }
        if ($etapa === 3) {
            $datos[] = 'CASO VIGENTE DE LA PERSONA (etapa 2), cuyas tareas debe responder:';
            $datos[] = (string) ($c['caso'] ?? '');
        }
        if ($tipo === 'bienvenida') {
            $datos[] = 'CALENDARIO ESTIMADO (calculado por la plataforma):';
            $datos[] = (string) ($c['calendario'] ?? '');
        }
        if ($tipo === 'diagnostico') {
            $datos[] = 'RESULTADO DEL DIAGNÓSTICO (calculado por la plataforma):';
            $datos[] = (string) ($c['diagnostico'] ?? '');
        }
        if ($ajustes !== '') {
            $datos[] = 'SOLICITUD DE AJUSTE DE LA PERSONA (regenere solo lo pedido, si es compatible con las reglas):';
            $datos[] = $ajustes;
            $datos[] = 'VERSIÓN VIGENTE DE LA PÁGINA:';
            $datos[] = (string) ($c['actual'] ?? '');
        }
        $partes[] = implode("\n", $datos);
        return implode("\n\n", $partes);
    }

    /**
     * Calendario en texto para el pedido de la bienvenida. Funcion pura.
     *
     * @param array $cal De nucleo_perfil::calendar().
     * @return string
     */
    public static function calendar_text(array $cal): string {
        if (!$cal['filas']) {
            return '(sin tiempo semanal válido)';
        }
        $nombres = [2 => 'Diagnóstico autoaplicado', 3 => 'Ruta formativa base (4 unidades)', 4 => 'Proyecto integrador',
            5 => 'PDP y apoyos adaptativos (más el tiempo de sus apoyos)'];
        $lineas = ['Tiempo semanal considerado: ' . str_replace('.', ',', (string) $cal['horas_semana']) . ' horas.'];
        foreach ($cal['filas'] as $p => $f) {
            $lineas[] = '- ' . $nombres[$p] . ': ' . self::hours_text($f['horas']) . '; semana '
                . ($f['desde'] === $f['hasta'] ? $f['desde'] : $f['desde'] . ' a ' . $f['hasta']) . '.';
        }
        $lineas[] = 'Total estimado: ' . $cal['semanas'] . ' semanas. La articulación con los Módulos 2 y 3 sigue abierta después.';
        return implode("\n", $lineas);
    }

    /**
     * Horas en texto («20 minutos», «2 horas», «1,5 horas»). Funcion pura.
     *
     * @param float $horas
     * @return string
     */
    public static function hours_text(float $horas): string {
        if ($horas < 1) {
            return (int) round($horas * 60) . ' minutos';
        }
        $txt = rtrim(rtrim(number_format($horas, 1, ',', ''), '0'), ',');
        return $txt . ($txt === '1' ? ' hora' : ' horas');
    }

    /**
     * Pagina de la persona, o null. Da por caida la generacion que lleva demasiado tiempo.
     *
     * @param int $userid
     * @param int $courseid
     * @param string $tipo
     * @param int $ref
     * @return \stdClass|null
     */
    public static function get_page(int $userid, int $courseid, string $tipo, int $ref = 0): ?\stdClass {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['userid' => $userid, 'courseid' => $courseid, 'tipo' => $tipo,
            'ref' => $ref]);
        if (!$fila) {
            return null;
        }
        if (in_array($fila->generacion, [self::PENDIENTE, self::PROCESANDO], true)
                && (int) $fila->timemodified < time() - self::MAX_SEGUNDOS) {
            $fila->generacion = self::ERROR;
            $fila->error = 'tiempo';
            $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $fila->id, 'generacion' => self::ERROR,
                'error' => 'tiempo', 'timemodified' => time()]);
        }
        return $fila;
    }

    /**
     * Pide (o vuelve a pedir, con un ajuste) la generacion de una pagina.
     *
     * @param int $userid
     * @param int $courseid
     * @param string $tipo
     * @param int $ref
     * @param string $ajustes Solicitud de ajuste de la persona ('' en la primera generacion).
     * @return int id de la pagina.
     */
    public static function request(int $userid, int $courseid, string $tipo, int $ref = 0, string $ajustes = ''): int {
        global $DB;
        $ajustes = \core_text::substr(trim($ajustes), 0, 4000);
        $fila = self::get_page($userid, $courseid, $tipo, $ref);
        if (!$fila) {
            $id = $DB->insert_record('local_chatbot_nucleo_pagina', (object) ['userid' => $userid, 'courseid' => $courseid,
                'tipo' => $tipo, 'ref' => $ref, 'estado' => nucleo::BORRADOR, 'generacion' => self::PENDIENTE,
                'ajustes' => $ajustes, 'timecreated' => time(), 'timemodified' => time()]);
        } else {
            $id = (int) $fila->id;
            if (in_array($fila->generacion, [self::PENDIENTE, self::PROCESANDO], true)) {
                return $id;
            }
            $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'generacion' => self::PENDIENTE,
                'ajustes' => $ajustes, 'error' => null, 'rondas' => (int) $fila->rondas + ($ajustes !== '' ? 1 : 0),
                'timemodified' => time()]);
        }
        if ($ajustes !== '') {
            $DB->insert_record('local_chatbot_nucleo_ajuste', (object) ['userid' => $userid, 'courseid' => $courseid,
                'paginaid' => $id, 'elemento' => $tipo, 'motivo' => $ajustes, 'estado' => 'aplicado', 'timecreated' => time(),
                'timemodified' => time()]);
        }
        return $id;
    }

    /**
     * Genera la pagina pendiente (con candado: una sola generacion a la vez por pagina).
     *
     * @param int $id
     * @param int $userid
     * @return string Estado de la generacion.
     */
    public static function run(int $id, int $userid): string {
        global $DB;
        $candado = \core\lock\lock_config::get_lock_factory('local_chatbot_nucleo')->get_lock('pag' . $id, 0);
        if (!$candado) {
            return self::PROCESANDO;
        }
        try {
            $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
            if (!$fila || $fila->generacion !== self::PENDIENTE) {
                return $fila ? (string) $fila->generacion : self::ERROR;
            }
            $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'generacion' => self::PROCESANDO,
                'timemodified' => time()]);
            [$estado, $campos] = self::generate($fila);
            $DB->update_record('local_chatbot_nucleo_pagina', (object) (['id' => $id, 'generacion' => $estado,
                'timemodified' => time()] + $campos));
            return $estado;
        } finally {
            $candado->release();
        }
    }

    /**
     * Llama al modelo para una pagina.
     *
     * @param \stdClass $fila
     * @return array [estado, campos a guardar].
     */
    private static function generate(\stdClass $fila): array {
        $tarea = self::task_of((string) $fila->tipo);
        if ($tarea === null) {
            return [self::ERROR, ['error' => 'tipo']];
        }
        [, , $unidad, $etapa] = $tarea;
        if (!ai\provider_factory::is_configured()) {
            return [self::ERROR, ['error' => 'sinclave']];
        }
        $perfil = nucleo_perfil::get((int) $fila->userid, (int) $fila->courseid);
        if (!$perfil || !nucleo::profile_complete($perfil->data)) {
            return [self::ERROR, ['error' => 'sinperfil']];
        }
        $c = ['perfil' => pseudonymizer::scrub(nucleo_perfil::to_text($perfil->data)), 'ajustes' => (string) $fila->ajustes,
            'actual' => $fila->contenido ? html_to_text((string) $fila->contenido, 0, false) : ''];
        $huella = [$fila->tipo, (int) $perfil->version];
        $nivel = '';
        $base = '';
        if ($fila->tipo === 'bienvenida') {
            $c['calendario'] = self::calendar_text(nucleo_perfil::calendar((string) ($perfil->data['p12'] ?? '')));
        } else {
            $diag = nucleo_diagnostico::get((int) $fila->userid, (int) $fila->courseid);
            if (!$diag || $diag->estado !== nucleo::ENVIADO || !$diag->result) {
                return [self::ERROR, ['error' => 'sindiagnostico']];
            }
            $huella[] = (int) $diag->timesubmitted;
            if ($fila->tipo === 'diagnostico') {
                $c['diagnostico'] = pseudonymizer::scrub(nucleo_diagnostico::to_text($diag->result, $diag->data));
            } else {
                $c['unidad'] = self::unit_text($unidad, $diag->result);
                $nivel = nucleo_diagnostico::unit_level($diag->result, $unidad);
                if ($etapa === 3) {
                    $caso = self::get_page((int) $fila->userid, (int) $fila->courseid, nucleo::stage_type($unidad, 2));
                    if (!$caso || $caso->estado !== nucleo::ACEPTADO || trim((string) $caso->contenido) === '') {
                        return [self::ERROR, ['error' => 'sincaso']];
                    }
                    $c['caso'] = html_to_text((string) $caso->contenido, 0, false);
                    $huella[] = $base = sha1((string) $caso->contenido);
                }
            }
        }
        $libreria = kb_router::select_known(kb_store::documents(kb_store::AMBITO_NUCLEO), $tarea[0], null)['texto'];
        $contenido = [['role' => 'user', 'parts' => exante::request_parts(self::build_prompt($fila->tipo, $c), [], $libreria,
            ux::on('libreriaruta'))]];
        $modelo = ai\provider_factory::get_configured_model();
        $resultado = exante::generate_steady($contenido, self::MAX_SEGUNDOS - 20, $modelo, false);
        if (isset($resultado['error'])) {
            return [self::ERROR, ['error' => 'servicio']];
        }
        $markdown = diseno::clean_markdown(gemini_client::extract_text($resultado));
        if ($markdown === '') {
            return [self::ERROR, ['error' => 'ilegible']];
        }
        $html = diseno::product_html($markdown);
        $nota = nucleo_perfil::context_note($perfil->data, $nivel !== '' ? get_string('nc_nivel_' . $nivel, 'local_chatbot') : '');
        return [self::LISTO, ['contenido' => $html, 'estado' => nucleo::BORRADOR, 'error' => null, 'nivel' => $nivel ?: null,
            'revisar' => centro_recursos::count_review_marks($html), 'version' => (int) $fila->version + 1,
            'huella' => sha1(implode('|', $huella)), 'contexto' => json_encode(['nota' => $nota,
                'perfilversion' => (int) $perfil->version, 'base' => $base,
                'avisos' => $etapa ? self::stage_warnings($unidad, $etapa, $html) : []], JSON_UNESCAPED_UNICODE),
            'modelo' => (string) $modelo, 'promptversion' => self::PROMPT_VERSION . '/' . nucleo_prompt::HUELLA,
            'timeaccepted' => 0]];
    }

    /**
     * Confirma o corrige una marca [REVISAR] de una pagina y lleva la cuenta para el tablero (calidad del agente).
     *
     * @param int $id Pagina.
     * @param int $userid
     * @param int $indice Marca (desde 0, en orden de aparicion).
     * @param string $correccion Texto que reemplaza la marca; vacio para confirmar el dato y quitar la marca.
     * @return bool
     */
    public static function resolve_mark(int $id, int $userid, int $indice, string $correccion = ''): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
        if (!$fila) {
            return false;
        }
        $nuevo = centro_recursos::resolve_mark((string) $fila->contenido, $indice, $correccion);
        if ($nuevo === null) {
            return false;
        }
        $corrige = trim($correccion) !== '';
        $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'contenido' => clean_text($nuevo, FORMAT_HTML),
            'revisar' => centro_recursos::count_review_marks($nuevo),
            'revisar_ok' => (int) $fila->revisar_ok + ($corrige ? 0 : 1),
            'revisar_mod' => (int) $fila->revisar_mod + ($corrige ? 1 : 0), 'timemodified' => time()]);
        return true;
    }

    /**
     * Acepta una pagina (la persona la confirma) o guarda su seccion editable.
     *
     * @param int $id
     * @param int $userid
     * @param string|null $respuesta Seccion editable (null: no se toca).
     * @param bool $acepta
     * @return bool
     */
    public static function save(int $id, int $userid, ?string $respuesta, bool $acepta): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
        if (!$fila || $fila->generacion !== self::LISTO) {
            return false;
        }
        $cambios = ['id' => $id, 'timemodified' => time()];
        if ($respuesta !== null) {
            $cambios['respuesta'] = \core_text::substr(trim($respuesta), 0, 4000);
        }
        if ($acepta) {
            $cambios['estado'] = nucleo::ACEPTADO;
            $cambios['timeaccepted'] = time();
        }
        $DB->update_record('local_chatbot_nucleo_pagina', (object) $cambios);
        return true;
    }
}
