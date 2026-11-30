<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema», pestana 5: el plan de desarrollo profesional (PDP) y sus apoyos adaptativos (documento 5,
 * secciones 2 a 5).
 *
 * El codigo calcula lo que es regla fija (Especificacion TI, seccion 5): la evidencia de cada dimension en sus tres fuentes, la
 * prioridad de cada brecha, las metas (hasta tres) y las brechas en espera, el tipo de apoyo de cada meta y el plazo total. El
 * asistente redacta las metas, la evidencia de avance y los apoyos.
 *
 * Datos de las fuentes (los escriben las pestanas 2, 3 y 4):
 * - diagnostico: nucleo_diagnostico::compute();
 * - quiz: unidad => porcriterio del primer intento, con forma [criterio => ['total' => int, 'incorrectas' => int[]]] (numeros de
 *   item 1 a 10; los items 1 a 5 son conceptuales y 6 a 10, minicasos);
 * - proyecto: nivel (1 a 4) de cada criterio de la rubrica (1 a 7) en la ultima version evaluada.
 *
 * Todo aqui es puro salvo lo que se indica; lo ejercita cli/verificar_nucleo_fase4.php con el PDP de Marcela Rojas (seccion 7).
 */
class nucleo_pdp {

    /** @var array Criterios del quiz de cada dimension (documento 5, seccion 2.2). */
    const DIM_QUIZ = ['D1' => ['1.1'], 'D2' => ['1.2', '1.3'], 'D3' => ['2.1', '2.2', '2.3'], 'D4' => ['3.1', '3.2'],
        'D5' => ['3.3'], 'D6' => ['3.2'], 'D7' => ['4.1', '4.2'], 'D8' => ['4.3']];

    /** @var array Criterios de la rubrica del proyecto de cada dimension (documento 5, seccion 2.2). */
    const DIM_RUBRICA = ['D1' => [1, 2], 'D2' => [2, 3], 'D3' => [4], 'D4' => [5], 'D5' => [6], 'D6' => [5], 'D7' => [7],
        'D8' => [7]];

    /** @var string[] Preferencia de tipo de apoyo (documento 3, seccion 5; documento 5, seccion 4.1). */
    const PREFERENCIAS = ['capsula' => 'Cápsula breve', 'ejemplos' => 'Ejemplos aplicados', 'plantillas' => 'Plantillas',
        'reflexion' => 'Actividades guiadas de reflexión', 'productos' => 'Realimentación sobre productos'];

    /** @var int[] Plazo total del PDP segun P12: de cuatro a ocho semanas (menos tiempo semanal, mas semanas). */
    const SEMANAS = ['menos1' => 8, '1a2' => 6, '2a4' => 5, 'mas4' => 4];

    // Prioridades (documento 5, seccion 2.3).
    const ALTA = 'alta';
    const MEDIA = 'media';
    const PROFUNDIZACION = 'profundizacion';

    // Apoyos (documento 5, seccion 4).
    const MICROCAPSULA = 'microcapsula';
    const CASOBREVE = 'casobreve';
    const DESAFIO = 'desafio';

    // Estados de una meta (documento 5, seccion 3.2) y de una brecha que aun no es meta.
    const PENDIENTE = 'pendiente';
    const EN_CURSO = 'en_curso';
    const EVIDENCIA = 'evidencia';
    const COMPLETADA = 'completada';
    const ESPERA = 'espera';
    const DESCARTADA = 'descartada';

    /** @var int Metas como maximo (documento 5, seccion 1). */
    const MAX_METAS = 3;

    /** @var int Ultimo item conceptual del quiz (los minicasos son 6 a 10). */
    const ULTIMO_CONCEPTUAL = 5;

    /** @var string[] Niveles de la rubrica del proyecto (documento 4.3). */
    const NIVELES_RUBRICA = [1 => 'Inicial', 2 => 'En desarrollo', 3 => 'Logrado', 4 => 'Destacado'];

    /** @var string[] Numero de fuentes en palabras, para la columna «Brecha». */
    const FUENTES_TEXTO = [1 => 'una fuente', 2 => 'dos fuentes', 3 => 'tres fuentes'];

    /**
     * Brechas del quiz por criterio: un criterio tiene brecha si la mitad o mas de sus items quedaron incorrectos en el primer
     * intento (documento 5, seccion 2.1).
     *
     * @param array $quiz unidad => [criterio => ['total' => int, 'incorrectas' => int[]]].
     * @return array criterio => ['brecha' => bool, 'conceptual' => bool, 'minicaso' => bool, 'incorrectas' => int[], 'total' => int].
     */
    public static function quiz_gaps(array $quiz): array {
        $salida = [];
        foreach ($quiz as $porcriterio) {
            foreach ((array) $porcriterio as $criterio => $x) {
                $total = (int) ($x['total'] ?? 0);
                $mal = array_values(array_unique(array_map('intval', (array) ($x['incorrectas'] ?? []))));
                $brecha = $total > 0 && count($mal) * 2 >= $total;
                $salida[(string) $criterio] = ['brecha' => $brecha, 'total' => $total, 'incorrectas' => $mal,
                    'conceptual' => $brecha && (bool) array_filter($mal, static function($n) {
                        return $n <= self::ULTIMO_CONCEPTUAL;
                    }),
                    'minicaso' => $brecha && (bool) array_filter($mal, static function($n) {
                        return $n > self::ULTIMO_CONCEPTUAL;
                    })];
            }
        }
        return $salida;
    }

    /**
     * Evidencia de cada dimension en sus tres fuentes y la brecha resultante (documento 5, secciones 2.1 a 2.3).
     *
     * @param array $diag Resultado del diagnostico (nucleo_diagnostico::compute()).
     * @param array $quiz Ver quiz_gaps(); vacio si aun no hay quizzes respondidos.
     * @param array $proyecto criterio (1 a 7) => nivel (1 a 4); vacio si aun no hay proyecto evaluado.
     * @return array D => ['diag' => [...], 'quiz' => [...], 'proyecto' => [...], 'fuentes' => string[], 'prioridad' =>
     *         alta|media|profundizacion|null, 'demostrada' => bool].
     */
    public static function evidence(array $diag, array $quiz, array $proyecto): array {
        $brechasquiz = self::quiz_gaps($quiz);
        $prioridades = (array) ($diag['prioridades'] ?? []);
        $salida = [];
        foreach (array_keys(self::DIM_QUIZ) as $d) {
            $x = (array) ($diag['dimensiones'][$d] ?? []);
            $alertas = (array) ($x['alertas'] ?? []);
            $fuentes = [];
            // Diagnostico: brecha si la dimension esta entre sus prioridades.
            $diagbrecha = in_array($d, $prioridades, true);
            if ($diagbrecha) {
                $fuentes[] = 'diagnostico';
            }
            // Quiz: brecha si algun criterio de la dimension la tiene.
            $q = ['estado' => 'sin_datos', 'criterios' => [], 'conceptual' => false, 'minicaso' => false];
            foreach (self::DIM_QUIZ[$d] as $c) {
                if (!isset($brechasquiz[$c])) {
                    continue;
                }
                if ($q['estado'] === 'sin_datos') {
                    $q['estado'] = 'sin_brecha';
                }
                if ($brechasquiz[$c]['brecha']) {
                    $q['estado'] = 'brecha';
                    $q['criterios'][$c] = $brechasquiz[$c]['incorrectas'];
                    $q['conceptual'] = $q['conceptual'] || $brechasquiz[$c]['conceptual'];
                    $q['minicaso'] = $q['minicaso'] || $brechasquiz[$c]['minicaso'];
                }
            }
            if ($q['estado'] === 'brecha') {
                $fuentes[] = 'quiz';
            }
            // Proyecto: brecha si algun criterio de la rubrica de la dimension quedo en inicial (1) o en desarrollo (2).
            $p = ['estado' => 'sin_datos', 'niveles' => [], 'inicial' => false];
            foreach (self::DIM_RUBRICA[$d] as $c) {
                if (!isset($proyecto[$c])) {
                    continue;
                }
                $nivel = (int) $proyecto[$c];
                $p['niveles'][$c] = $nivel;
                $p['estado'] = ($p['estado'] === 'brecha' || $nivel <= 2) ? 'brecha' : 'sin_brecha';
                $p['inicial'] = $p['inicial'] || $nivel === 1;
            }
            if ($p['estado'] === 'brecha') {
                $fuentes[] = 'proyecto';
            }
            // Prioridad (seccion 2.3).
            $prioridad = null;
            if (count($fuentes) >= 2 || $p['inicial'] || in_array(nucleo_diagnostico::BRECHA_NO_PERCIBIDA, $alertas, true)) {
                $prioridad = self::ALTA;
            } else if (count($fuentes) === 1) {
                $prioridad = self::MEDIA;
            } else if (in_array(nucleo_diagnostico::PRIORIDAD_NO_CONFIRMADA, $alertas, true)) {
                $prioridad = self::PROFUNDIZACION;
            }
            $salida[$d] = ['diag' => ['final' => $x['final'] ?? null, 'prioridad' => $diagbrecha, 'alertas' => $alertas],
                'quiz' => $q, 'proyecto' => $p, 'fuentes' => $fuentes, 'prioridad' => $prioridad,
                'demostrada' => in_array('quiz', $fuentes, true) || in_array('proyecto', $fuentes, true)];
        }
        return $salida;
    }

    /**
     * Apoyo de una brecha segun donde aparece (documento 5, seccion 4.1): microcapsula si aparece en el quiz con items
     * conceptuales incorrectos o solo en el diagnostico; caso breve si en el quiz aparece solo en minicasos; desafio si
     * aparece solo en el proyecto. Si el quiz y el proyecto la muestran, manda el quiz (el apoyo trabaja primero la
     * comprension o la decision). Una brecha de profundizacion recibe una microcapsula.
     *
     * @param array $e Evidencia de la dimension (evidence()).
     * @return string
     */
    public static function support_for(array $e): string {
        if ($e['quiz']['estado'] === 'brecha') {
            return $e['quiz']['conceptual'] ? self::MICROCAPSULA : self::CASOBREVE;
        }
        if ($e['proyecto']['estado'] === 'brecha') {
            return self::DESAFIO;
        }
        return self::MICROCAPSULA;
    }

    /**
     * Metas, brechas en espera y fortalezas del PDP.
     *
     * Orden: prioridad (alta, media, profundizacion); a igual prioridad, mas fuentes; luego lo demostrado (quiz o proyecto) sobre
     * lo declarado; luego el orden de las dimensiones. Hasta tres metas; las demas brechas quedan en espera. La preferencia
     * ajusta la presentacion del apoyo, no su tipo, salvo «realimentacion sobre productos», que privilegia el desafio (un caso
     * breve pasa a desafio). Con menos de una hora semanal hay como maximo un desafio: los demas pasan a caso breve.
     *
     * @param array $evidencia De evidence().
     * @param string $p12 Tiempo semanal (P12).
     * @param string $preferencia Clave de PREFERENCIAS.
     * @return array ['metas' => [D => [prioridad, fuentes, apoyo]], 'espera' => [D => [prioridad, fuentes]], 'fortalezas' => D[],
     *         'semanas' => int].
     */
    public static function plan(array $evidencia, string $p12, string $preferencia): array {
        $orden = [self::ALTA => 0, self::MEDIA => 1, self::PROFUNDIZACION => 2];
        $brechas = array_filter($evidencia, static function($e) {
            return $e['prioridad'] !== null;
        });
        $dims = array_keys($brechas);
        usort($dims, static function($a, $b) use ($brechas, $orden) {
            $ea = $brechas[$a];
            $eb = $brechas[$b];
            return [$orden[$ea['prioridad']], -count($ea['fuentes']), $ea['demostrada'] ? 0 : 1, $a]
                <=> [$orden[$eb['prioridad']], -count($eb['fuentes']), $eb['demostrada'] ? 0 : 1, $b];
        });
        $metas = [];
        $espera = [];
        $desafios = 0;
        foreach ($dims as $d) {
            $e = $brechas[$d];
            if (count($metas) >= self::MAX_METAS) {
                $espera[$d] = ['prioridad' => $e['prioridad'], 'fuentes' => $e['fuentes']];
                continue;
            }
            $apoyo = self::support_for($e);
            if ($preferencia === 'productos' && $apoyo === self::CASOBREVE) {
                $apoyo = self::DESAFIO;
            }
            if ($apoyo === self::DESAFIO) {
                if ($p12 === 'menos1' && $desafios >= 1) {
                    $apoyo = self::CASOBREVE;
                } else {
                    $desafios++;
                }
            }
            $metas[$d] = ['prioridad' => $e['prioridad'], 'fuentes' => $e['fuentes'], 'apoyo' => $apoyo];
        }
        return ['metas' => $metas, 'espera' => $espera, 'fortalezas' => self::strengths($evidencia),
            'semanas' => self::SEMANAS[$p12] ?? 6];
    }

    /**
     * Fortalezas: de una a tres dimensiones sin brecha en ninguna fuente (documento 5, seccion 3.1), las de mejor evidencia
     * primero (destacado en el proyecto o avanzado en el diagnostico, y luego logrado).
     *
     * @param array $evidencia
     * @return string[]
     */
    public static function strengths(array $evidencia): array {
        $puntos = [];
        foreach ($evidencia as $d => $e) {
            if ($e['fuentes'] || $e['prioridad'] !== null) {
                continue;
            }
            $p = ($e['diag']['final'] ?? '') === nucleo_diagnostico::AVANZADO ? 2 : 0;
            foreach ($e['proyecto']['niveles'] as $nivel) {
                $p += $nivel >= 4 ? 2 : ($nivel === 3 ? 1 : 0);
            }
            if ($p > 0) {
                $puntos[$d] = $p;
            }
        }
        uksort($puntos, static function($a, $b) use ($puntos) {
            return [-$puntos[$a], $a] <=> [-$puntos[$b], $b];
        });
        return array_slice(array_keys($puntos), 0, self::MAX_METAS);
    }

    /**
     * Unidad de la ruta base de una dimension (para pedir la libreria del apoyo).
     *
     * @param string $d
     * @return int
     */
    public static function unit_of(string $d): int {
        foreach (nucleo_diagnostico::UNIDADES as $u => $dims) {
            if (in_array($d, $dims, true)) {
                return $u;
            }
        }
        return 1;
    }

    /**
     * Evidencia de origen de una meta en texto (para la meta y para el asistente).
     *
     * @param array $e Evidencia de la dimension.
     * @return string
     */
    public static function origin_text(array $e): string {
        $partes = [];
        if ($e['diag']['prioridad']) {
            $partes[] = 'diagnóstico: prioridad, nivel final ' . $e['diag']['final'];
        }
        if ($e['quiz']['estado'] === 'brecha') {
            $c = [];
            foreach ($e['quiz']['criterios'] as $criterio => $items) {
                $c[] = $criterio . ' (ítems ' . implode(' y ', $items) . ' incorrectos)';
            }
            $partes[] = 'quiz: ' . implode('; ', $c);
        }
        if ($e['proyecto']['estado'] === 'brecha') {
            $c = [];
            foreach ($e['proyecto']['niveles'] as $criterio => $nivel) {
                if ($nivel <= 2) {
                    $c[] = 'criterio ' . $criterio . ' en ' . ($nivel === 1 ? 'inicial' : 'desarrollo');
                }
            }
            $partes[] = 'proyecto: ' . implode('; ', $c);
        }
        if (!$partes && in_array(nucleo_diagnostico::PRIORIDAD_NO_CONFIRMADA, $e['diag']['alertas'], true)) {
            $partes[] = 'diagnóstico: marcada por usted como prioridad, con nivel final avanzado';
        }
        return implode(' · ', $partes);
    }

    /**
     * Celdas de la fila de una dimension en la sintesis de evidencia de la pagina (documento 5, seccion 7.1). Funcion pura.
     *
     * @param array $e Evidencia de la dimension (evidence()).
     * @return array ['diag' => nivel final o '', 'prioridad' => bool (prioridad marcada en el diagnostico), 'quiz' => texto o '',
     *         'proyecto' => texto o '', 'brecha' => texto o ''] ('' = sin datos o sin brecha; la pagina pone el rotulo).
     */
    public static function evidence_cells(array $e): array {
        $quiz = '';
        if ($e['quiz']['estado'] === 'brecha') {
            $c = [];
            foreach ($e['quiz']['criterios'] as $criterio => $items) {
                $c[] = $criterio . ': ítems ' . implode(' y ', $items) . ' incorrectos';
            }
            $quiz = implode('; ', $c);
        } else if ($e['quiz']['estado'] === 'sin_brecha') {
            $quiz = 'Sin brecha';
        }
        $proyecto = '';
        $niveles = (array) $e['proyecto']['niveles'];
        if ($niveles) {
            if (count(array_unique($niveles)) === 1) {
                $proyecto = self::NIVELES_RUBRICA[reset($niveles)] ?? '';
            } else {
                $c = [];
                foreach ($niveles as $criterio => $nivel) {
                    $c[] = 'criterio ' . $criterio . ': ' . (self::NIVELES_RUBRICA[$nivel] ?? '');
                }
                $proyecto = implode('; ', $c);
            }
        }
        $brecha = '';
        if ($e['prioridad'] === self::PROFUNDIZACION) {
            $brecha = 'Profundización';
        } else if ($e['prioridad'] !== null) {
            $n = count($e['fuentes']);
            $brecha = ($e['prioridad'] === self::ALTA ? 'Alta' : 'Media') . ($n ? ' (' . self::FUENTES_TEXTO[$n] . ')' : '');
        }
        return ['diag' => (string) ($e['diag']['final'] ?? ''), 'prioridad' => (bool) $e['diag']['prioridad'], 'quiz' => $quiz,
            'proyecto' => $proyecto, 'brecha' => $brecha];
    }

    /**
     * Lo que falta para validar el PDP, meta por meta (documento 5, seccion 5): cada meta vigente redactada, sin marcas
     * [REVISAR] pendientes y aceptada por la persona. Funcion pura.
     *
     * @param \stdClass[] $metas Metas vigentes (active_goals()).
     * @param array $aceptadas metaid => fecha de aceptacion.
     * @return array metaid => string[] (sintexto, revisar, sinaceptar); vacio si se puede validar (y hay metas).
     */
    public static function validation_issues(array $metas, array $aceptadas): array {
        $salida = [];
        if (!$metas) {
            return [0 => ['sinmetas']];
        }
        foreach ($metas as $m) {
            $faltan = [];
            if (trim((string) $m->meta) === '') {
                $faltan[] = 'sintexto';
            }
            if (preg_match('/\[\s*REVISAR/iu', (string) $m->meta . ' ' . (string) $m->evidencia . ' ' . (string) $m->plazo)) {
                $faltan[] = 'revisar';
            }
            if ($m->estado !== self::COMPLETADA && empty($aceptadas[$m->id])) {
                $faltan[] = 'sinaceptar';
            }
            if ($faltan) {
                $salida[(int) $m->id] = $faltan;
            }
        }
        return $salida;
    }

    /**
     * Texto de la evidencia y del plan para el asistente (sin datos personales).
     *
     * @param array $evidencia
     * @param array $plan De plan().
     * @return string
     */
    public static function to_text(array $evidencia, array $plan): string {
        $lineas = ['SÍNTESIS DE EVIDENCIA (calculada por la plataforma; no la recalcule):'];
        foreach ($evidencia as $d => $e) {
            $lineas[] = '- ' . $d . ': ' . (self::origin_text($e) ?: 'sin brecha') . ($e['prioridad'] ? ' → brecha ' . $e['prioridad']
                . ' (' . count($e['fuentes']) . ' fuente/s)' : '');
        }
        $lineas[] = 'METAS QUE DEBE FORMULAR, en este orden (calculadas por la plataforma):';
        foreach ($plan['metas'] as $d => $m) {
            $lineas[] = '- ' . $d . ' · prioridad ' . $m['prioridad'] . ' · apoyo: ' . ($m['apoyo'] ?: 'sin apoyo')
                . (trim((string) ($m['origen'] ?? '')) !== '' ? ' · evidencia de origen: ' . $m['origen'] : '');
        }
        $lineas[] = 'BRECHAS EN ESPERA: ' . ($plan['espera'] ? implode(', ', array_keys($plan['espera'])) : 'ninguna');
        $lineas[] = 'FORTALEZAS: ' . ($plan['fortalezas'] ? implode(', ', $plan['fortalezas']) : 'ninguna');
        $lineas[] = 'PLAZO TOTAL DEL PDP: ' . $plan['semanas'] . ' semanas.';
        return implode("\n", $lineas);
    }

    /**
     * Lee la respuesta del asistente con las metas redactadas: un JSON {"metas": [{"dimension", "meta", "evidencia", "plazo"}],
     * "fortalezas": {"D2": "frase"}}. Solo acepta las dimensiones pedidas y recorta los textos. Funcion pura.
     *
     * @param string|null $texto Respuesta del modelo.
     * @param string[] $pedidas Dimensiones de las metas pedidas.
     * @return array|null ['metas' => [D => [meta, evidencia, plazo]], 'fortalezas' => [D => frase]] o null si no se puede leer
     *         o falta alguna meta pedida.
     */
    public static function parse_goals(?string $texto, array $pedidas): ?array {
        $json = exante::decode_json($texto);
        if (!is_array($json) || !is_array($json['metas'] ?? null)) {
            return null;
        }
        $metas = [];
        foreach ($json['metas'] as $m) {
            $d = strtoupper(trim((string) ($m['dimension'] ?? '')));
            if (!in_array($d, $pedidas, true) || isset($metas[$d])) {
                continue;
            }
            $metas[$d] = ['meta' => \core_text::substr(trim((string) ($m['meta'] ?? '')), 0, 1000),
                'evidencia' => \core_text::substr(trim((string) ($m['evidencia'] ?? '')), 0, 1000),
                'plazo' => \core_text::substr(trim((string) ($m['plazo'] ?? '')), 0, 100)];
            if ($metas[$d]['meta'] === '') {
                unset($metas[$d]);
            }
        }
        if (count($metas) !== count($pedidas)) {
            return null;
        }
        $fortalezas = [];
        foreach ((array) ($json['fortalezas'] ?? []) as $d => $frase) {
            $d = strtoupper(trim((string) $d));
            if (preg_match('/^D[1-8]$/', $d) && trim((string) $frase) !== '') {
                $fortalezas[$d] = \core_text::substr(trim((string) $frase), 0, 400);
            }
        }
        return ['metas' => $metas, 'fortalezas' => $fortalezas];
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Base de datos
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Las tres fuentes de evidencia de la persona, leidas de las tablas del Nucleo.
     *
     * @param int $userid
     * @param int $courseid
     * @return array [diagnostico, quiz, proyecto] en el formato de evidence().
     */
    public static function sources(int $userid, int $courseid): array {
        global $DB;
        $diag = nucleo_diagnostico::get($userid, $courseid);
        $quiz = [];
        foreach ($DB->get_records('local_chatbot_nucleo_intento', ['userid' => $userid, 'courseid' => $courseid, 'numero' => 1],
                'unidad', 'id, unidad, porcriterio') as $i) {
            $quiz[(int) $i->unidad] = (array) json_decode((string) $i->porcriterio, true);
        }
        $proyecto = [];
        $ultimo = $DB->get_records('local_chatbot_nucleo_proyecto', ['userid' => $userid, 'courseid' => $courseid,
            'estado' => nucleo::EVALUADO], 'version DESC', 'id, evaluacion', 0, 1);
        if ($ultimo) {
            foreach ((array) (json_decode((string) reset($ultimo)->evaluacion, true)['criterios'] ?? []) as $c => $x) {
                $proyecto[(int) $c] = (int) ($x['nivel'] ?? 0);
            }
        }
        return [$diag && $diag->estado === nucleo::ENVIADO ? $diag->result : [], $quiz, array_filter($proyecto)];
    }

    /**
     * PDP de la persona en el curso, con sus metas (en orden) y su registro de versiones.
     *
     * @param int $userid
     * @param int $courseid
     * @return \stdClass|null Fila con ->metas, ->versiones y ->sintesisdata agregados.
     */
    public static function get(int $userid, int $courseid): ?\stdClass {
        global $DB;
        $pdp = $DB->get_record('local_chatbot_nucleo_pdp', ['userid' => $userid, 'courseid' => $courseid]);
        if (!$pdp) {
            return null;
        }
        $pdp->metas = $DB->get_records('local_chatbot_nucleo_meta', ['pdpid' => $pdp->id], 'orden, id');
        $pdp->versiones = $DB->get_records('local_chatbot_nucleo_pdp_ver', ['pdpid' => $pdp->id], 'version');
        $pdp->sintesisdata = (array) json_decode((string) $pdp->sintesis, true);
        return $pdp;
    }

    /**
     * Agrega una version al registro del PDP: que cambio, por que y con que evidencia.
     *
     * @param int $pdpid
     * @param string $cambio
     * @param string $motivo
     * @param string $evidencia
     * @param string $origen persona, asistente, desafio o articulacion.
     * @return int Numero de la version.
     */
    public static function add_version(int $pdpid, string $cambio, string $motivo, string $evidencia, string $origen): int {
        global $DB;
        $version = (int) $DB->get_field('local_chatbot_nucleo_pdp', 'version', ['id' => $pdpid]) + 1;
        $DB->insert_record('local_chatbot_nucleo_pdp_ver', (object) ['pdpid' => $pdpid, 'version' => $version, 'cambio' => $cambio,
            'motivo' => $motivo, 'evidencia' => $evidencia, 'origen' => $origen, 'timecreated' => time()]);
        $DB->update_record('local_chatbot_nucleo_pdp', (object) ['id' => $pdpid, 'version' => $version, 'timemodified' => time()]);
        return $version;
    }

    /**
     * Crea el PDP con la preferencia de apoyo: calcula la evidencia, las metas y las brechas en espera, y pide al asistente
     * que redacte las metas. Si ya existe, lo devuelve sin cambiarlo.
     *
     * @param int $userid
     * @param int $courseid
     * @param string $preferencia
     * @return \stdClass|null El PDP, o null si falta el diagnostico o la preferencia no es valida.
     */
    public static function create(int $userid, int $courseid, string $preferencia): ?\stdClass {
        global $DB;
        if ($existe = self::get($userid, $courseid)) {
            return $existe;
        }
        [$diag, $quiz, $proyecto] = self::sources($userid, $courseid);
        $perfil = nucleo_perfil::get($userid, $courseid);
        if (!$diag || !$perfil || !isset(self::PREFERENCIAS[$preferencia])) {
            return null;
        }
        $evidencia = self::evidence($diag, $quiz, $proyecto);
        $plan = self::plan($evidencia, (string) ($perfil->data['p12'] ?? ''), $preferencia);
        $ahora = time();
        $pdpid = $DB->insert_record('local_chatbot_nucleo_pdp', (object) ['userid' => $userid, 'courseid' => $courseid,
            'preferencia' => $preferencia, 'version' => 0, 'estado' => nucleo::PROPUESTA,
            'sintesis' => json_encode(['evidencia' => $evidencia, 'plan' => $plan, 'fortalezas' => []], JSON_UNESCAPED_UNICODE),
            'huella' => sha1(json_encode([$diag, $quiz, $proyecto])), 'timecreated' => $ahora, 'timemodified' => $ahora]);
        $orden = 0;
        foreach ($plan['metas'] + $plan['espera'] as $d => $m) {
            $orden++;
            $DB->insert_record('local_chatbot_nucleo_meta', (object) ['pdpid' => $pdpid, 'userid' => $userid, 'orden' => $orden,
                'dimension' => $d, 'fuentes' => json_encode(['fuentes' => $m['fuentes'], 'origen' => self::origin_text($evidencia[$d])],
                JSON_UNESCAPED_UNICODE), 'prioridad' => $m['prioridad'],
                'estado' => isset($plan['metas'][$d]) ? self::PENDIENTE : self::ESPERA, 'apoyo' => $m['apoyo'] ?? null,
                'origen' => 'pdp', 'timecreated' => $ahora, 'timemodified' => $ahora]);
        }
        self::add_version($pdpid, 'Propuesta inicial del PDP: ' . count($plan['metas']) . ' meta(s) y ' . count($plan['espera'])
            . ' brecha(s) en espera.', 'Evidencia del módulo, con preferencia de apoyo «' . self::PREFERENCIAS[$preferencia] . '».',
            'Diagnóstico' . ($quiz ? ', quizzes' : '') . ($proyecto ? ', proyecto integrador' : '') . '.', 'asistente');
        nucleo_asistente::request($userid, $courseid, 'pdp', (int) $pdpid);
        return self::get($userid, $courseid);
    }

    /**
     * Metas activas (las que no estan en espera ni descartadas).
     *
     * @param \stdClass $pdp De get().
     * @return \stdClass[]
     */
    public static function active_goals(\stdClass $pdp): array {
        return array_values(array_filter($pdp->metas, static function($m) {
            return !in_array($m->estado, [self::ESPERA, self::DESCARTADA], true);
        }));
    }

    /**
     * La persona edita una meta (meta, evidencia de avance, plazo y estado; «completada» no la marca la persona).
     *
     * @param int $metaid
     * @param int $userid
     * @param array $datos meta, evidencia, plazo, estado.
     * @return bool
     */
    public static function edit_goal(int $metaid, int $userid, array $datos): bool {
        global $DB;
        $m = $DB->get_record('local_chatbot_nucleo_meta', ['id' => $metaid, 'userid' => $userid]);
        if (!$m || in_array($m->estado, [self::ESPERA, self::DESCARTADA], true)) {
            return false;
        }
        $estado = (string) ($datos['estado'] ?? $m->estado);
        if (!in_array($estado, [self::PENDIENTE, self::EN_CURSO, self::EVIDENCIA], true) || $m->estado === self::COMPLETADA) {
            $estado = $m->estado;
        }
        $nuevo = ['meta' => \core_text::substr(trim((string) ($datos['meta'] ?? $m->meta)), 0, 1000),
            'evidencia' => \core_text::substr(trim((string) ($datos['evidencia'] ?? $m->evidencia)), 0, 1000),
            'plazo' => \core_text::substr(trim((string) ($datos['plazo'] ?? $m->plazo)), 0, 100), 'estado' => $estado];
        $cambios = [];
        foreach ($nuevo as $k => $v) {
            if ((string) $m->$k !== $v) {
                $cambios[] = $k;
            }
        }
        if (!$cambios) {
            return true;
        }
        $DB->update_record('local_chatbot_nucleo_meta', (object) (['id' => $metaid, 'timemodified' => time()] + $nuevo));
        // Tablero (calidad del agente, «propuestas aceptadas sin cambios»): la persona cambio el texto antes de aceptarla.
        if (array_intersect($cambios, ['meta', 'evidencia', 'plazo'])) {
            $sintesis = (array) json_decode((string) $DB->get_field('local_chatbot_nucleo_pdp', 'sintesis', ['id' => $m->pdpid]), true);
            if (empty($sintesis['aceptadas'][$metaid])) {
                self::mark((int) $m->pdpid, 'editadas', $metaid, time());
            }
        }
        self::add_version((int) $m->pdpid, 'Meta ' . $m->dimension . ': cambia ' . implode(', ', $cambios) . '.',
            'Edición de la persona facilitadora.', $m->dimension . ' · ' . ($nuevo['estado'] !== $m->estado
                ? 'estado ' . $m->estado . ' → ' . $nuevo['estado'] : 'sin cambio de estado') . '.', 'persona');
        return true;
    }

    /**
     * La persona descarta una meta: la primera brecha en espera ocupa su lugar (documento 5, seccion 5) y el asistente la
     * redacta.
     *
     * @param int $metaid
     * @param int $userid
     * @return string|null Dimension que entra en su lugar, '' si no habia brechas en espera, null si no se pudo.
     */
    public static function discard_goal(int $metaid, int $userid): ?string {
        global $DB;
        $m = $DB->get_record('local_chatbot_nucleo_meta', ['id' => $metaid, 'userid' => $userid]);
        if (!$m || in_array($m->estado, [self::ESPERA, self::DESCARTADA, self::COMPLETADA], true)) {
            return null;
        }
        $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $metaid, 'estado' => self::DESCARTADA, 'timemodified' => time()]);
        $entra = self::promote_waiting((int) $m->pdpid);
        self::add_version((int) $m->pdpid, 'Meta ' . $m->dimension . ' descartada' . ($entra ? '; entra la brecha en espera ' . $entra
            : '; no hay brechas en espera') . '.', 'Decisión de la persona facilitadora.', $m->dimension . '.', 'persona');
        return $entra;
    }

    /**
     * La primera brecha en espera pasa a meta (al descartar o completar una) y se pide al asistente que la redacte.
     *
     * @param int $pdpid
     * @return string Dimension que entra, o '' si no habia brechas en espera.
     */
    public static function promote_waiting(int $pdpid): string {
        global $DB;
        $pdp = $DB->get_record('local_chatbot_nucleo_pdp', ['id' => $pdpid], '*', MUST_EXIST);
        $siguiente = $DB->get_records('local_chatbot_nucleo_meta', ['pdpid' => $pdpid, 'estado' => self::ESPERA], 'orden, id', '*', 0, 1);
        if (!$siguiente) {
            return '';
        }
        $s = reset($siguiente);
        $sintesis = (array) json_decode((string) $pdp->sintesis, true);
        $e = $sintesis['evidencia'][$s->dimension] ?? null;
        $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $s->id, 'estado' => self::PENDIENTE,
            'apoyo' => $e ? self::support_for($e) : self::MICROCAPSULA, 'timemodified' => time()]);
        nucleo_asistente::request((int) $pdp->userid, (int) $pdp->courseid, 'pdp', $pdpid);
        return (string) $s->dimension;
    }

    /**
     * Anota un dato de una meta en la sintesis del PDP, para el tablero: aceptadas, editadas (antes de aceptarla) o
     * completadas_por (desafio o articulacion).
     *
     * @param int $pdpid
     * @param string $clave
     * @param int $metaid
     * @param mixed $valor
     * @return void
     */
    public static function mark(int $pdpid, string $clave, int $metaid, $valor): void {
        global $DB;
        $sintesis = (array) json_decode((string) $DB->get_field('local_chatbot_nucleo_pdp', 'sintesis', ['id' => $pdpid]), true);
        $sintesis[$clave][$metaid] = $valor;
        $DB->set_field('local_chatbot_nucleo_pdp', 'sintesis', json_encode($sintesis, JSON_UNESCAPED_UNICODE), ['id' => $pdpid]);
    }

    /**
     * La persona acepta una meta tal como esta (documento 5, seccion 5, paso 3). La aceptacion se pierde si el asistente la
     * vuelve a redactar.
     *
     * @param int $metaid
     * @param int $userid
     * @return bool
     */
    public static function accept_goal(int $metaid, int $userid): bool {
        global $DB;
        $m = $DB->get_record('local_chatbot_nucleo_meta', ['id' => $metaid, 'userid' => $userid]);
        if (!$m || in_array($m->estado, [self::ESPERA, self::DESCARTADA], true) || trim((string) $m->meta) === '') {
            return false;
        }
        $pdp = $DB->get_record('local_chatbot_nucleo_pdp', ['id' => $m->pdpid], '*', MUST_EXIST);
        $sintesis = (array) json_decode((string) $pdp->sintesis, true);
        if (!empty($sintesis['aceptadas'][$metaid])) {
            return true;
        }
        $sintesis['aceptadas'][$metaid] = time();
        $DB->update_record('local_chatbot_nucleo_pdp', (object) ['id' => $pdp->id,
            'sintesis' => json_encode($sintesis, JSON_UNESCAPED_UNICODE), 'timemodified' => time()]);
        self::add_version((int) $pdp->id, 'Meta ' . $m->dimension . ' aceptada.', 'Decisión de la persona facilitadora.',
            $m->dimension . '.', 'persona');
        return true;
    }

    /**
     * La persona confirmo la pagina de apoyo de una meta: si la meta estaba pendiente, pasa a «en curso».
     *
     * @param int $metaid
     * @return void
     */
    public static function support_reviewed(int $metaid): void {
        global $DB;
        $m = $DB->get_record('local_chatbot_nucleo_meta', ['id' => $metaid]);
        if (!$m || $m->estado !== self::PENDIENTE) {
            return;
        }
        $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $metaid, 'estado' => self::EN_CURSO, 'timemodified' => time()]);
        self::add_version((int) $m->pdpid, 'Meta ' . $m->dimension . ': en curso.', 'La persona revisó el apoyo de la meta.',
            'Apoyo: ' . $m->apoyo . '.', 'persona');
    }

    /**
     * La persona entrego el desafio de una meta: la meta pasa a «evidencia presentada».
     *
     * @param int $metaid
     * @return void
     */
    public static function evidence_presented(int $metaid): void {
        global $DB;
        $m = $DB->get_record('local_chatbot_nucleo_meta', ['id' => $metaid]);
        if (!$m || in_array($m->estado, [self::EVIDENCIA, self::COMPLETADA, self::ESPERA, self::DESCARTADA], true)) {
            return;
        }
        $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $metaid, 'estado' => self::EVIDENCIA, 'timemodified' => time()]);
        self::add_version((int) $m->pdpid, 'Meta ' . $m->dimension . ': evidencia presentada.', 'La persona entregó el desafío.',
            'Entrega del desafío.', 'persona');
    }

    /**
     * Resultado de la realimentacion del desafio (documento 5, seccion 3.3): logrado, la meta se completa (el asistente constata
     * la evidencia de avance) y la primera brecha en espera pasa a meta; no logrado, la meta vuelve a «en curso».
     *
     * @param int $metaid
     * @param bool|null $logro null si la realimentacion no lo declaro (no cambia nada).
     * @return void
     */
    public static function achievement(int $metaid, ?bool $logro): void {
        global $DB;
        $m = $DB->get_record('local_chatbot_nucleo_meta', ['id' => $metaid]);
        if ($logro === null || !$m || in_array($m->estado, [self::COMPLETADA, self::ESPERA, self::DESCARTADA], true)) {
            return;
        }
        $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $metaid,
            'estado' => $logro ? self::COMPLETADA : self::EN_CURSO, 'timemodified' => time()]);
        if ($logro) {
            self::mark((int) $m->pdpid, 'completadas_por', $metaid, 'desafio');
        }
        $entra = $logro ? self::promote_waiting((int) $m->pdpid) : '';
        self::add_version((int) $m->pdpid, 'Meta ' . $m->dimension . ($logro ? ': completada' . ($entra ? '; entra la brecha en espera '
            . $entra : '') : ': vuelve a «en curso»') . '.', $logro ? 'El desafío se realimentó como logrado.'
            : 'La realimentación indica que aún no se cumplen los criterios de logro.', 'Realimentación del desafío.', 'desafio');
    }

    /**
     * La persona valida el PDP: se cierra el Modulo 1 (con el proyecto realimentado) y se abre la pestana 6.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool
     */
    public static function validate(int $userid, int $courseid): bool {
        global $DB;
        $pdp = self::get($userid, $courseid);
        if (!$pdp || $pdp->estado === nucleo::VALIDADO
                || self::validation_issues(self::active_goals($pdp), (array) ($pdp->sintesisdata['aceptadas'] ?? []))) {
            return false;
        }
        $DB->update_record('local_chatbot_nucleo_pdp', (object) ['id' => $pdp->id, 'estado' => nucleo::VALIDADO,
            'timevalidated' => time(), 'timemodified' => time()]);
        self::add_version((int) $pdp->id, 'PDP validado por la persona facilitadora.', 'Cierre del Módulo 1.',
            count(self::active_goals($pdp)) . ' meta(s) vigente(s).', 'persona');
        return true;
    }

    /**
     * Pliega la «Respuesta comentada» del caso breve (documento 5, seccion 4.3: va al final, despues de «Mi respuesta») para
     * que la persona responda antes de leerla. Funcion pura.
     *
     * Tambien pliega la «Respuesta y realimentacion» de la pregunta de la microcapsula hasta que la persona responde.
     *
     * @param string $html Pagina del caso breve o de la microcapsula.
     * @param string $resumen Rotulo del boton que la despliega.
     * @param string $titulo Titulo desde el que se pliega.
     * @param bool $abierto Desplegado (la persona ya respondio).
     * @return string El HTML con la respuesta dentro de un <details>, o el mismo HTML si no encuentra el titulo.
     */
    public static function fold_answer(string $html, string $resumen, string $titulo = 'Respuesta comentada',
            bool $abierto = false): string {
        if (!preg_match('/<(h[1-6]|p)\b[^>]*>(?:(?!<\/\1>).)*?' . preg_quote($titulo, '/') . '/su', $html, $m, PREG_OFFSET_CAPTURE)) {
            return $html;
        }
        $corte = $m[0][1];
        return substr($html, 0, $corte) . '<details class="nucleo-respuesta border rounded p-2 mt-3"' . ($abierto ? ' open' : '')
            . '><summary class="fw-medium">' . htmlspecialchars($resumen, ENT_QUOTES, 'UTF-8') . '</summary>' . substr($html, $corte)
            . '</details>';
    }

    /**
     * Si la realimentacion de un desafio declara cumplidos los criterios de logro: la marca [[LOGRO: si]] o [[LOGRO: no]] al
     * final de la respuesta del asistente. Funcion pura.
     *
     * @param string $markdown
     * @return array [texto sin la marca, bool|null (null si no la declaro)].
     */
    public static function parse_achievement(string $markdown): array {
        $logro = null;
        if (preg_match('/\[\[\s*LOGRO\s*:\s*(s[ií]|no)\s*\]\]/iu', $markdown, $m)) {
            $logro = mb_strtolower($m[1], 'UTF-8') !== 'no';
            $markdown = trim((string) preg_replace('/\s*\[\[\s*LOGRO\s*:[^\]]*\]\]\s*/iu', "\n", $markdown));
        }
        return [$markdown, $logro];
    }
}
