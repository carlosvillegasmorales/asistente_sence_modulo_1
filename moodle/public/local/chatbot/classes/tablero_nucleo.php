<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema»: tablero con las tres vistas de la Arquitectura (seccion 10), avisos de pendientes y la
 * encuesta de utilidad del asistente. Mismo patron que los tableros de los Modulos 2 y 3: facts() resume a cada persona a
 * partir de sus datos (funcion pura); program() y agent() agregan sin nombres; notices() calcula los avisos.
 *
 * Vistas: «Mi avance» (la persona: avance por pestana y etapa, nivel por dimension, quizzes por criterio, proyecto, metas del
 * PDP y avisos), «Programa» (coordinacion, capacidad viewanalytics: finalizacion por pestana, niveles y alertas por dimension,
 * errores en quizzes por criterio, calidad de los proyectos por criterio y metas propuestas, aceptadas y completadas) y
 * «Calidad del agente» (administracion, capacidad managekb: ajustes por producto, marcas [REVISAR] confirmadas o corregidas,
 * propuestas de articulacion aceptadas o editadas y percepcion de utilidad).
 *
 * Lo ejercita cli/verificar_nucleo_fase6.php.
 */
class tablero_nucleo {

    /** @var int Dias sin actividad para el aviso «Proceso detenido». */
    const PLAZO_DETENIDO = 7;

    /** @var int Dias con el PDP propuesto y sin validar para su aviso. */
    const PLAZO_PDP = 7;

    /** @var string Preferencia de usuario con los avisos ya enviados (una por curso). */
    const PREFERENCIA = 'local_chatbot_avisos_nucleo';

    /** @var string[] Avisos que se repiten cada tantos dias como su plazo mientras siguen activos. */
    const REPETIBLES = ['detenido', 'pdp'];

    /** @var string[] Tipos de aviso, en el orden en que se muestran. */
    const AVISOS = ['marcas', 'revision', 'pdp', 'articulacion', 'encuesta', 'detenido'];

    /** @var array Grupo de cada tipo de pagina, para las solicitudes de ajuste por producto. */
    const PRODUCTOS = ['bienvenida' => 'bienvenida', 'diagnostico' => 'diagnostico', 'proyecto' => 'proyecto', 'pdp' => 'pdp',
        'microcapsula' => 'apoyos', 'casobreve' => 'apoyos', 'desafio' => 'apoyos', 'desafiofb' => 'apoyos',
        'articulacion' => 'articulacion'];

    /** @var int[] Escala de la encuesta. */
    const UTILIDAD = [1, 2, 3, 4, 5];

    /**
     * Grupo de producto de un tipo de pagina («ruta» para las etapas uXeY). Funcion pura.
     *
     * @param string $tipo
     * @return string
     */
    public static function product_of(string $tipo): string {
        return self::PRODUCTOS[$tipo] ?? (preg_match('/^u[1-4]e[1-4]$/', $tipo) ? 'ruta' : 'otro');
    }

    /**
     * Resumen de una persona a partir de sus datos (los arma load()). Funcion pura.
     *
     * @param array $d userid, perfil_ok (bool), diag (estado, result), paginas (tipo, ref, estado, generacion, revisar,
     *        revisar_ok, revisar_mod, timemodified), intentos (unidad, numero, porcriterio), proyectos (version, estado, total,
     *        banda, evaluacion), pdp (null o id, estado, timecreated, metas, aceptadas), ajustes (paginaid), resultados (id,
     *        estado), encuesta (null o utilidad, comentario, timecreated) y actividad (ultima marca de tiempo).
     * @return array
     */
    public static function facts(array $d): array {
        $diag = (array) ($d['diag'] ?? []);
        $diagok = ($diag['estado'] ?? '') === nucleo::ENVIADO;
        $result = $diagok ? (array) ($diag['result'] ?? []) : [];
        // Etapas aceptadas y quizzes del primer intento (avance de la pestana 3).
        $etapas = [];
        $marcas = ['pendientes' => 0, 'confirmadas' => 0, 'corregidas' => 0, 'paginas' => 0];
        $tipos = [];
        foreach ((array) ($d['paginas'] ?? []) as $p) {
            $tipos[(int) $p['id']] = (string) $p['tipo'];
            if (($p['estado'] ?? '') === nucleo::ACEPTADO && preg_match('/^u([1-4])e([1-4])$/', (string) $p['tipo'], $m)) {
                $etapas[(int) $m[1]][] = (int) $m[2];
            }
            $marcas['pendientes'] += (int) ($p['revisar'] ?? 0);
            $marcas['confirmadas'] += (int) ($p['revisar_ok'] ?? 0);
            $marcas['corregidas'] += (int) ($p['revisar_mod'] ?? 0);
            $marcas['paginas'] += (int) ($p['revisar'] ?? 0) > 0 ? 1 : 0;
        }
        $quiz = [];
        $unidades = [];
        foreach ((array) ($d['intentos'] ?? []) as $i) {
            if ((int) $i['numero'] === 1) {
                $unidades[] = (int) $i['unidad'];
                $quiz[(int) $i['unidad']] = (array) $i['porcriterio'];
            }
        }
        // Proyecto: la ultima version evaluada.
        $proyecto = ['versiones' => 0, 'evaluado' => false, 'total' => 0, 'banda' => '', 'niveles' => [], 'version' => 0];
        foreach ((array) ($d['proyectos'] ?? []) as $v) {
            if (($v['estado'] ?? '') !== nucleo::BORRADOR) {
                $proyecto['versiones']++;
            }
            if (($v['estado'] ?? '') === nucleo::EVALUADO && (int) $v['version'] >= $proyecto['version']) {
                $niveles = [];
                foreach ((array) (($v['evaluacion'] ?? [])['criterios'] ?? []) as $c => $x) {
                    $niveles[(int) $c] = (int) ($x['nivel'] ?? 0);
                }
                $proyecto = ['versiones' => $proyecto['versiones'], 'evaluado' => true, 'total' => (int) $v['total'],
                    'banda' => (string) $v['banda'], 'niveles' => $niveles, 'version' => (int) $v['version']];
            }
        }
        // PDP y metas.
        $pdp = (array) ($d['pdp'] ?? []);
        $metas = ['propuestas' => 0, 'aceptadas' => 0, 'completadas' => 0, 'descartadas' => 0, 'espera' => 0, 'articulacion' => 0];
        foreach ((array) ($pdp['metas'] ?? []) as $m) {
            $estado = (string) $m['estado'];
            if ($estado === nucleo_pdp::ESPERA) {
                $metas['espera']++;
                continue;
            }
            $metas['propuestas']++;
            $metas['completadas'] += $estado === nucleo_pdp::COMPLETADA ? 1 : 0;
            $metas['descartadas'] += $estado === nucleo_pdp::DESCARTADA ? 1 : 0;
            $metas['aceptadas'] += !empty(((array) ($pdp['aceptadas'] ?? []))[(int) $m['id']]) ? 1 : 0;
            $metas['articulacion'] += ($m['origen'] ?? '') === 'articulacion' ? 1 : 0;
        }
        // Ajustes pedidos por producto.
        $ajustes = [];
        foreach ((array) ($d['ajustes'] ?? []) as $a) {
            $g = self::product_of($tipos[(int) $a['paginaid']] ?? '');
            $ajustes[$g] = ($ajustes[$g] ?? 0) + 1;
        }
        // Articulacion.
        $art = [];
        $pendientes = [];
        foreach ((array) ($d['resultados'] ?? []) as $r) {
            $art[(string) $r['estado']] = ($art[(string) $r['estado']] ?? 0) + 1;
            if ($r['estado'] === nucleo_articulacion::PENDIENTE) {
                $pendientes[] = (int) $r['id'];
            }
        }
        $estado = ['perfil' => (bool) ($d['perfil_ok'] ?? false), 'diagnostico' => $diagok, 'etapas' => $etapas,
            'unidades' => array_values(array_unique($unidades)), 'proyecto' => $proyecto['evaluado'],
            'pdp' => ($pdp['estado'] ?? '') === nucleo::VALIDADO];
        $modelo = ruta_nucleo::model($estado + ['pestana' => 1]);
        return [
            'userid' => (int) ($d['userid'] ?? 0),
            'pasos' => array_map(static function($p) {
                return (bool) $p['done'];
            }, $modelo['pasos']),
            'cerrado' => (bool) $modelo['cerrado'],
            'siguiente' => $modelo['siguiente'],
            'etapas' => $etapas,
            'unidades' => $estado['unidades'],
            'niveles' => array_map(static function($x) {
                return (string) ($x['final'] ?? '');
            }, (array) ($result['dimensiones'] ?? [])),
            'alertas' => array_map(static function($x) {
                return (array) ($x['alertas'] ?? []);
            }, (array) ($result['dimensiones'] ?? [])),
            'prioridades' => (array) ($result['prioridades'] ?? []),
            'quiz' => nucleo_pdp::quiz_gaps($quiz),
            'proyecto' => $proyecto,
            'pdp' => ['estado' => (string) ($pdp['estado'] ?? ''), 'desde' => (int) ($pdp['timecreated'] ?? 0),
                'id' => (int) ($pdp['id'] ?? 0)] + $metas,
            'ajustes' => $ajustes,
            'marcas' => $marcas,
            'articulacion' => $art,
            'articulacion_pendientes' => $pendientes,
            'encuesta' => isset($d['encuesta']['utilidad']) ? (int) $d['encuesta']['utilidad'] : null,
            'comentario' => trim((string) ($d['encuesta']['comentario'] ?? '')),
            'actividad' => (int) ($d['actividad'] ?? 0),
        ];
    }

    /**
     * Avisos de pendientes de una persona. Funcion pura.
     *
     * - marcas: hay datos con la marca REVISAR por confirmar o corregir (uno por cantidad);
     * - revision: el proyecto quedo con un criterio en el nivel inicial y aun puede entregar la version revisada;
     * - pdp: el PDP lleva mas de su plazo propuesto y sin validar (se repite);
     * - articulacion: hay propuestas de actualizacion del PDP por decidir (una por la mas reciente);
     * - encuesta: el modulo se cerro y no respondio la encuesta de utilidad;
     * - detenido: empezo y lleva mas de su plazo sin actividad, sin el modulo cerrado (se repite).
     *
     * @param array $h De facts().
     * @param int $now
     * @param array $plazos ['detenido', 'pdp'] en dias.
     * @return array Lista de ['tipo', 'clave', 'a'].
     */
    public static function notices(array $h, int $now, array $plazos): array {
        $dia = 86400;
        $p = static function(string $k) use ($plazos): int {
            return max(1, (int) ($plazos[$k] ?? self::PLAZO_DETENIDO));
        };
        $avisos = [];
        if ($h['marcas']['pendientes'] > 0) {
            $avisos[] = ['tipo' => 'marcas', 'clave' => 'marcas-' . $h['marcas']['pendientes'],
                'a' => ['n' => $h['marcas']['pendientes'], 'paginas' => $h['marcas']['paginas']]];
        }
        if ($h['proyecto']['evaluado'] && in_array(1, $h['proyecto']['niveles'], true)
                && $h['proyecto']['versiones'] < nucleo_proyecto::MAX_VERSIONES && $h['pdp']['estado'] !== nucleo::VALIDADO) {
            $avisos[] = ['tipo' => 'revision', 'clave' => 'revision-' . $h['proyecto']['version'],
                'a' => ['criterios' => array_keys(array_filter($h['proyecto']['niveles'], static function($n) {
                    return $n === 1;
                }))]];
        }
        if ($h['pdp']['estado'] === nucleo::PROPUESTA && $h['pdp']['desde'] > 0 && $now - $h['pdp']['desde'] > $p('pdp') * $dia) {
            $avisos[] = ['tipo' => 'pdp', 'clave' => 'pdp-' . $h['pdp']['id'],
                'a' => ['dias' => (int) floor(($now - $h['pdp']['desde']) / $dia)]];
        }
        if ($h['articulacion_pendientes']) {
            $avisos[] = ['tipo' => 'articulacion', 'clave' => 'articulacion-' . max($h['articulacion_pendientes']),
                'a' => ['n' => count($h['articulacion_pendientes'])]];
        }
        if ($h['cerrado'] && $h['encuesta'] === null) {
            $avisos[] = ['tipo' => 'encuesta', 'clave' => 'encuesta', 'a' => []];
        }
        if (!$h['cerrado'] && $h['actividad'] > 0 && $now - $h['actividad'] > $p('detenido') * $dia) {
            $avisos[] = ['tipo' => 'detenido', 'clave' => 'detenido-' . $h['siguiente'][2] . '-' . $h['siguiente'][3],
                'a' => ['dias' => (int) floor(($now - $h['actividad']) / $dia), 'pestana' => (int) $h['siguiente'][2]]];
        }
        return $avisos;
    }

    /**
     * Avisos que corresponde enviar ahora (los nuevos y los repetibles con su plazo cumplido). Funcion pura.
     *
     * @param array $avisos
     * @param array $enviados clave => ultima vez.
     * @param int $now
     * @param array $plazos
     * @return array
     */
    public static function due(array $avisos, array $enviados, int $now, array $plazos): array {
        return array_values(array_filter($avisos, static function($a) use ($enviados, $now, $plazos) {
            if (!isset($enviados[$a['clave']])) {
                return true;
            }
            if (!in_array($a['tipo'], self::REPETIBLES, true)) {
                return false;
            }
            return $now - (int) $enviados[$a['clave']] >= max(1, (int) ($plazos[$a['tipo']] ?? self::PLAZO_DETENIDO)) * 86400;
        }));
    }

    /**
     * Vista «Programa»: agregados sin nombres. Funcion pura.
     *
     * @param array $hechos Lista de facts().
     * @param int $inscritos Personas inscritas en el curso.
     * @return array
     */
    public static function program(array $hechos, int $inscritos): array {
        $pestanas = array_fill(1, 6, 0);
        $niveles = [];
        $alertas = [];
        $quiz = [];
        $rubrica = [];
        $bandas = [];
        $metas = ['propuestas' => 0, 'aceptadas' => 0, 'completadas' => 0, 'descartadas' => 0, 'espera' => 0, 'articulacion' => 0];
        $revisadas = 0;
        $cerrados = 0;
        foreach ($hechos as $h) {
            foreach (range(1, 5) as $n) {
                $pestanas[$n] += !empty($h['pasos'][$n]) ? 1 : 0;
            }
            $cerrados += $h['cerrado'] ? 1 : 0;
            foreach ($h['niveles'] as $d => $nivel) {
                if ($nivel !== '') {
                    $niveles[$d][$nivel] = ($niveles[$d][$nivel] ?? 0) + 1;
                }
            }
            foreach ($h['alertas'] as $d => $as) {
                foreach ($as as $a) {
                    $alertas[$d][$a] = ($alertas[$d][$a] ?? 0) + 1;
                }
            }
            foreach ($h['quiz'] as $c => $x) {
                $quiz[$c]['respondieron'] = ($quiz[$c]['respondieron'] ?? 0) + 1;
                $quiz[$c]['brecha'] = ($quiz[$c]['brecha'] ?? 0) + ($x['brecha'] ? 1 : 0);
            }
            if ($h['proyecto']['evaluado']) {
                foreach ($h['proyecto']['niveles'] as $c => $n) {
                    $rubrica[$c][$n] = ($rubrica[$c][$n] ?? 0) + 1;
                }
                $bandas[$h['proyecto']['banda']] = ($bandas[$h['proyecto']['banda']] ?? 0) + 1;
                $revisadas += $h['proyecto']['versiones'] > 1 ? 1 : 0;
            }
            foreach (array_keys($metas) as $k) {
                $metas[$k] += (int) ($h['pdp'][$k] ?? 0);
            }
        }
        ksort($niveles);
        ksort($alertas);
        ksort($quiz);
        ksort($rubrica);
        $medias = [];
        foreach ($rubrica as $c => $dist) {
            $n = array_sum($dist);
            $suma = 0;
            foreach ($dist as $nivel => $k) {
                $suma += $nivel * $k;
            }
            $medias[$c] = $n ? round($suma / $n, 1) : null;
        }
        $pestanas[6] = $cerrados;
        return ['personas' => count($hechos), 'inscritos' => $inscritos, 'pestanas' => $pestanas, 'niveles' => $niveles,
            'alertas' => $alertas, 'quiz' => $quiz, 'rubrica' => $rubrica, 'medias' => $medias, 'bandas' => $bandas,
            'revisadas' => $revisadas, 'metas' => $metas];
    }

    /**
     * Vista «Calidad del agente». Funcion pura.
     *
     * @param array $hechos Lista de facts().
     * @return array ajustes (producto => n), marcas (confirmadas, corregidas, pendientes, pct_corregidas), articulacion
     *         (estado => n), utilidad (n, media, distribucion 1..5, comentarios).
     */
    public static function agent(array $hechos): array {
        $ajustes = [];
        $marcas = ['confirmadas' => 0, 'corregidas' => 0, 'pendientes' => 0];
        $art = [];
        $notas = [];
        $comentarios = [];
        foreach ($hechos as $h) {
            foreach ($h['ajustes'] as $g => $n) {
                $ajustes[$g] = ($ajustes[$g] ?? 0) + $n;
            }
            foreach (array_keys($marcas) as $k) {
                $marcas[$k] += $h['marcas'][$k];
            }
            foreach ($h['articulacion'] as $e => $n) {
                $art[$e] = ($art[$e] ?? 0) + $n;
            }
            if ($h['encuesta'] !== null) {
                $notas[] = $h['encuesta'];
                if ($h['comentario'] !== '') {
                    $comentarios[] = $h['comentario'];
                }
            }
        }
        arsort($ajustes);
        $resueltas = $marcas['confirmadas'] + $marcas['corregidas'];
        $marcas['pct_corregidas'] = $resueltas ? (int) round(100 * $marcas['corregidas'] / $resueltas) : null;
        $dist = array_fill_keys(self::UTILIDAD, 0);
        foreach ($notas as $n) {
            $dist[$n] = ($dist[$n] ?? 0) + 1;
        }
        return ['ajustes' => $ajustes, 'marcas' => $marcas, 'articulacion' => $art,
            'utilidad' => ['n' => count($notas), 'media' => $notas ? round(array_sum($notas) / count($notas), 1) : null,
                'distribucion' => $dist, 'comentarios' => array_slice($comentarios, 0, 20)]];
    }

    /**
     * Valida la respuesta de la encuesta. Funcion pura.
     *
     * @param mixed $utilidad
     * @param string $comentario
     * @return array|null ['utilidad' => 1..5, 'comentario' => string] o null si no es valida.
     */
    public static function clean_survey($utilidad, string $comentario): ?array {
        $u = is_numeric($utilidad) ? (int) $utilidad : 0;
        if (!in_array($u, self::UTILIDAD, true)) {
            return null;
        }
        return ['utilidad' => $u, 'comentario' => \core_text::substr(trim($comentario), 0, 1000)];
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Base de datos
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Plazos de los avisos (ajustes del plugin, con los valores por defecto).
     *
     * @return array
     */
    public static function plazos(): array {
        return ['detenido' => (int) get_config('local_chatbot', 'nucleoplazodetenido') ?: self::PLAZO_DETENIDO,
            'pdp' => (int) get_config('local_chatbot', 'nucleoplazopdp') ?: self::PLAZO_PDP];
    }

    /**
     * Datos de las personas del curso con ficha de perfil (de todas, o de las indicadas) para facts().
     *
     * @param int $courseid
     * @param int[]|null $userids
     * @return array userid => datos.
     */
    public static function load(int $courseid, ?array $userids = null): array {
        global $DB;
        $donde = ['courseid' => $courseid];
        $perfiles = $DB->get_records('local_chatbot_nucleo_perfil', $donde, '', 'id, userid, datos, timeconditions, condiciones, timemodified');
        $version = profile::disclosure_version();
        $d = [];
        foreach ($perfiles as $p) {
            if ($userids !== null && !in_array((int) $p->userid, $userids, true)) {
                continue;
            }
            $datos = (array) json_decode((string) $p->datos, true);
            $d[(int) $p->userid] = ['userid' => (int) $p->userid, 'perfil_ok' => nucleo::profile_complete($datos)
                && nucleo::conditions_current((int) $p->timeconditions, (string) $p->condiciones, $version),
                'diag' => [], 'paginas' => [], 'intentos' => [], 'proyectos' => [], 'pdp' => null, 'ajustes' => [], 'resultados' => [],
                'encuesta' => null, 'actividad' => (int) $p->timemodified];
        }
        if (!$d) {
            return [];
        }
        $toca = static function(array &$d, int $uid, int $t) {
            $d[$uid]['actividad'] = max($d[$uid]['actividad'], $t);
        };
        foreach ($DB->get_records('local_chatbot_nucleo_diag', $donde, '', 'id, userid, estado, resultado, timemodified') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['diag'] = ['estado' => $r->estado, 'result' => (array) json_decode((string) $r->resultado, true)];
                $toca($d, (int) $r->userid, (int) $r->timemodified);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_pagina', $donde, '', 'id, userid, tipo, ref, estado, generacion, revisar, '
                . 'revisar_ok, revisar_mod, timemodified') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['paginas'][] = (array) $r;
                $toca($d, (int) $r->userid, (int) $r->timemodified);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_intento', $donde, '', 'id, userid, unidad, numero, porcriterio, timecreated') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['intentos'][] = ['unidad' => (int) $r->unidad, 'numero' => (int) $r->numero,
                    'porcriterio' => (array) json_decode((string) $r->porcriterio, true)];
                $toca($d, (int) $r->userid, (int) $r->timecreated);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_proyecto', $donde, '', 'id, userid, version, estado, total, banda, evaluacion, '
                . 'timemodified') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['proyectos'][] = ['version' => (int) $r->version, 'estado' => $r->estado, 'total' => (int) $r->total,
                    'banda' => (string) $r->banda, 'evaluacion' => (array) json_decode((string) $r->evaluacion, true)];
                $toca($d, (int) $r->userid, (int) $r->timemodified);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_pdp', $donde, '', 'id, userid, estado, sintesis, timecreated, timemodified') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['pdp'] = ['id' => (int) $r->id, 'estado' => $r->estado, 'timecreated' => (int) $r->timecreated,
                    'aceptadas' => (array) (((array) json_decode((string) $r->sintesis, true))['aceptadas'] ?? []), 'metas' => []];
                $toca($d, (int) $r->userid, (int) $r->timemodified);
                foreach ($DB->get_records('local_chatbot_nucleo_meta', ['pdpid' => $r->id], '', 'id, estado, origen, timemodified') as $m) {
                    $d[(int) $r->userid]['pdp']['metas'][] = (array) $m;
                    $toca($d, (int) $r->userid, (int) $m->timemodified);
                }
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_ajuste', $donde, '', 'id, userid, paginaid') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['ajustes'][] = ['paginaid' => (int) $r->paginaid];
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_resultado', $donde, '', 'id, userid, estado') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['resultados'][] = ['id' => (int) $r->id, 'estado' => $r->estado];
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_encuesta', $donde, '', 'id, userid, utilidad, comentario, timecreated') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['encuesta'] = ['utilidad' => (int) $r->utilidad, 'comentario' => (string) $r->comentario];
            }
        }
        return $d;
    }

    /**
     * Hechos de las personas del curso (facts() de cada una).
     *
     * @param int $courseid
     * @param int[]|null $userids
     * @return array userid => hechos.
     */
    public static function load_facts(int $courseid, ?array $userids = null): array {
        return array_map([self::class, 'facts'], self::load($courseid, $userids));
    }

    /**
     * Guarda la respuesta de la encuesta (una por persona y curso).
     *
     * @param int $userid
     * @param int $courseid
     * @param array $r De clean_survey().
     * @return bool
     */
    public static function save_survey(int $userid, int $courseid, array $r): bool {
        global $DB;
        if ($DB->record_exists('local_chatbot_nucleo_encuesta', ['userid' => $userid, 'courseid' => $courseid])) {
            return false;
        }
        $DB->insert_record('local_chatbot_nucleo_encuesta', (object) ['userid' => $userid, 'courseid' => $courseid,
            'utilidad' => $r['utilidad'], 'comentario' => $r['comentario'], 'timecreated' => time()]);
        return true;
    }

    /**
     * Texto de un aviso con sus datos.
     *
     * @param array $a
     * @return string
     */
    public static function notice_text(array $a): string {
        $x = $a['a'];
        $txt = get_string('nc_av_' . $a['tipo'], 'local_chatbot', (object) [
            'n' => (int) ($x['n'] ?? 0), 'paginas' => (int) ($x['paginas'] ?? 0), 'dias' => (int) ($x['dias'] ?? 0),
            'criterios' => implode(', ', (array) ($x['criterios'] ?? [])),
            'pestana' => isset($x['pestana']) ? get_string('nc_tab' . (int) $x['pestana'], 'local_chatbot') : '']);
        return $txt;
    }

    /**
     * Envia a una persona los avisos que le corresponden ahora, por las notificaciones de Moodle (proveedor «avisonucleo»).
     *
     * @param \stdClass $user
     * @param int $courseid
     * @param array $h Hechos de la persona.
     * @param int $now
     * @return int Avisos enviados.
     */
    public static function send_notices(\stdClass $user, int $courseid, array $h, int $now): int {
        $plazos = self::plazos();
        $preferencia = self::PREFERENCIA . '_' . $courseid;
        $enviados = json_decode((string) get_user_preferences($preferencia, '', $user->id), true) ?: [];
        $avisos = self::notices($h, $now, $plazos);
        $pendientes = self::due($avisos, $enviados, $now, $plazos);
        $registro = tablero_m2::record($enviados, $pendientes, $avisos, $now);
        if ($registro !== $enviados) {
            // Se registra antes de enviar: si el registro fallara despues, el mismo aviso saldria cada hora.
            set_user_preference($preferencia, json_encode($registro), $user->id);
        }
        if (!$pendientes) {
            return 0;
        }
        $lineas = array_map([self::class, 'notice_text'], $pendientes);
        $url = new \moodle_url('/local/chatbot/tablero_nucleo.php', ['courseid' => $courseid]);
        $mensaje = new \core\message\message();
        $mensaje->component = 'local_chatbot';
        $mensaje->name = 'avisonucleo';
        $mensaje->userfrom = \core_user::get_noreply_user();
        $mensaje->userto = $user;
        $mensaje->subject = get_string('nc_av_asunto', 'local_chatbot');
        $mensaje->fullmessage = implode("\n", array_map(static function($l) {
            return '• ' . $l;
        }, $lineas)) . "\n\n" . $url->out(false);
        $mensaje->fullmessageformat = FORMAT_PLAIN;
        $mensaje->fullmessagehtml = '<ul><li>' . implode('</li><li>', array_map('s', $lineas)) . '</li></ul><p><a href="'
            . $url->out() . '">' . s(get_string('nc_av_ir', 'local_chatbot')) . '</a></p>';
        $mensaje->smallmessage = get_string('nc_av_asunto', 'local_chatbot');
        $mensaje->notification = 1;
        $mensaje->contexturl = $url->out(false);
        $mensaje->contexturlname = get_string('nc_av_ir', 'local_chatbot');
        $mensaje->courseid = $courseid;
        message_send($mensaje);
        return count($pendientes);
    }
}
