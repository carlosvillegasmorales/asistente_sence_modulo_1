<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema»: tablero segun la «Propuesta de dashboard del Modulo 1» del cliente (documento 9:
 * indicadores, vistas y uso). Mismo patron que los tableros de los Modulos 2 y 3: facts() resume a cada persona a partir de
 * sus datos (funcion pura); program() y agent() agregan sin nombres; notices() calcula los avisos de la vista individual y
 * alerts(), las alertas de la administracion.
 *
 * Vistas (seccion 2): individual (la persona), acumulada (coordinacion, capacidad viewanalytics; filtros de organismo
 * ejecutor, cohorte, sector P3, modalidad P5 y periodo; con un filtro que deja menos de cinco personas no se muestran datos) y
 * calidad del agente (administracion, capacidad managekb; con la revision experta de una muestra de proyectos).
 *
 * Lo ejercita cli/verificar_nucleo_fase6.php.
 */
class tablero_nucleo {

    /** @var int[] Plazos «X» de los avisos, en dias (seccion 4; el cliente los define antes de produccion). */
    const PLAZOS = ['ficha' => 7, 'diagnostico' => 7, 'unidad' => 7, 'proyecto' => 7, 'pdp' => 7, 'propuesta' => 7];

    /** @var int Dias antes del plazo de una meta en que se avisa (seccion 4). */
    const META_ANTICIPACION = 7;

    /** @var string Preferencia de usuario con los avisos ya enviados (una por curso). */
    const PREFERENCIA = 'local_chatbot_avisos_nucleo';

    /** @var string[] Los diez avisos de la seccion 4, en orden. */
    const AVISOS = ['ficha', 'diagnostico', 'unidad', 'quiz', 'proyecto', 'inicial', 'pdp', 'meta', 'propuesta', 'encuesta'];

    /** @var string[] Avisos de plazo, que se repiten cada tantos dias como su plazo mientras siguen activos. */
    const REPETIBLES = ['ficha', 'diagnostico', 'unidad', 'proyecto', 'pdp', 'propuesta'];

    /** @var array Grupo de cada tipo de pagina («ruta» para las etapas uXeY). */
    const PRODUCTOS = ['bienvenida' => 'bienvenida', 'diagnostico' => 'diagnostico', 'proyecto' => 'proyecto', 'pdp' => 'pdp',
        'microcapsula' => 'apoyos', 'casobreve' => 'apoyos', 'desafio' => 'apoyos', 'desafiofb' => 'apoyos',
        'articulacion' => 'articulacion'];

    /** @var int Personas minimas para mostrar datos con un filtro (seccion 2). */
    const MINIMO = 5;

    /** @var int[] Periodos del filtro, en dias. */
    const PERIODOS = ['semana' => 7, 'mes' => 30, 'semestre' => 182, 'anio' => 365];

    /** @var array Encuesta breve (seccion 6): preguntas 1 a 6, escala de 1 (muy en desacuerdo) a 5 (muy de acuerdo), textuales. */
    const ENCUESTA = [
        1 => ['Las páginas que generó el asistente fueron claras y fáciles de seguir.', 'Claridad'],
        2 => ['Los ejemplos, casos y preguntas correspondieron a mi sector, mi modalidad y mi curso.',
            'Pertinencia de la contextualización'],
        3 => ['Los resultados del diagnóstico representan mi práctica.', 'Fidelidad del diagnóstico'],
        4 => ['La realimentación de mi proyecto identificó correctamente mis fortalezas y lo que debo mejorar.',
            'Precisión de la realimentación'],
        5 => ['Las metas y los apoyos de mi PDP son aplicables en mi curso y en mi tiempo disponible.', 'Aplicabilidad del PDP'],
        6 => ['El módulo me ayudó a fortalecer mi práctica de facilitación.', 'Utilidad percibida'],
    ];

    /** @var string Pregunta 7 de la encuesta, textual. */
    const PREGUNTA_ERRORES = '¿Detectó errores del asistente?';

    /** @var string[] Tipos de error de la pregunta 7, textuales. */
    const ERRORES = ['perfil' => 'Datos que no corresponden a mi perfil', 'contenido' => 'Contenido incorrecto',
        'regla' => 'Regla mal aplicada', 'otro' => 'Otro'];

    /** @var string Pregunta 8 de la encuesta, textual. */
    const PREGUNTA_COMENTARIO = 'Comentario o sugerencia (opcional, respuesta breve).';

    // Umbrales de las alertas para la administracion (seccion 5).
    const INDICE_MIN = 3.5;
    const CAIDA_INDICE = 0.5;
    const PREGUNTA_MIN = 3.0;
    const AJUSTES_MAX = 15;
    const MARCAS_MAX = 30;
    const CALIBRACION_MAX = 20;
    const ERRORES_MAX = 10;
    const ERRORES_REPETIDO = 3;
    const RESPUESTA_MIN = 50;

    /** @var string[] Campos de la ficha de la distribucion del perfil (indicador B1). */
    const PERFIL_CAMPOS = ['p1', 'p3', 'p5', 'p8', 'p9'];

    // ----------------------------------------------------------------------------------------------------------------------
    // Ayudas. Funciones puras.
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Grupo de producto de un tipo de pagina.
     *
     * @param string $tipo
     * @return string
     */
    public static function product_of(string $tipo): string {
        return self::PRODUCTOS[$tipo] ?? (preg_match('/^u[1-4]e[1-4]$/', $tipo) ? 'ruta' : 'otro');
    }

    /**
     * Fecha limite de una meta: el plazo se escribe como «Semana N» (contada desde la validacion del PDP) o como una fecha
     * (dd-mm-aaaa o dd/mm/aaaa).
     *
     * @param string $plazo
     * @param int $desde Validacion del PDP (0 si no se valido).
     * @return int|null Fin del plazo, o null si no se puede leer.
     */
    public static function deadline(string $plazo, int $desde): ?int {
        if (preg_match('/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})\b/u', $plazo, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return mktime(23, 59, 59, (int) $m[2], (int) $m[1], (int) $m[3]);
        }
        if ($desde > 0 && preg_match('/semana\s*(?:n\.?\s*º?\s*)?(\d{1,2})/iu', $plazo, $m) && (int) $m[1] > 0) {
            return $desde + (int) $m[1] * 7 * 86400;
        }
        return null;
    }

    /**
     * Porcentaje entero, o null sin base.
     *
     * @param int|float $parte
     * @param int|float $total
     * @return int|null
     */
    public static function pct($parte, $total): ?int {
        return $total > 0 ? (int) round(100 * $parte / $total) : null;
    }

    /**
     * Promedio con un decimal, o null.
     *
     * @param array $valores
     * @return float|null
     */
    public static function mean(array $valores): ?float {
        return $valores ? round(array_sum($valores) / count($valores), 1) : null;
    }

    /**
     * Mediana con un decimal, o null.
     *
     * @param array $valores
     * @return float|null
     */
    public static function median(array $valores): ?float {
        if (!$valores) {
            return null;
        }
        sort($valores);
        $n = count($valores);
        $m = $n % 2 ? $valores[intdiv($n, 2)] : ($valores[$n / 2 - 1] + $valores[$n / 2]) / 2;
        return round((float) $m, 1);
    }

    /**
     * Comienzo del periodo del filtro (0 para «todo»).
     *
     * @param string $periodo
     * @param int $now
     * @return int
     */
    public static function period_start(string $periodo, int $now): int {
        return isset(self::PERIODOS[$periodo]) ? $now - self::PERIODOS[$periodo] * 86400 : 0;
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Hechos de una persona (seccion 1: fuentes de datos). Funcion pura.
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Resumen de una persona a partir de sus datos (los arma load()).
     *
     * @param array $d Ver load().
     * @param int $now
     * @return array
     */
    public static function facts(array $d, int $now = 0): array {
        $now = $now ?: time();
        $perfil = (array) ($d['perfil'] ?? []);
        $diag = (array) ($d['diag'] ?? []);
        $diagok = ($diag['estado'] ?? '') === nucleo::ENVIADO;
        $result = $diagok ? (array) ($diag['result'] ?? []) : [];

        // Paginas: etapas, marcas, ajustes, apoyos y «Mi analisis».
        $etapas = [];
        $tipos = [];
        $paginas = [];
        $ruta = 0;
        $marcas = [];
        $mianalisis = ['casos' => 0, 'con' => 0];
        $apoyos = ['microcapsula' => ['publicados' => 0, 'abiertos' => 0], 'casobreve' => ['publicados' => 0, 'abiertos' => 0],
            'desafio' => ['publicados' => 0, 'abiertos' => 0]];
        $micro = ['respuestas' => 0, 'correctas' => 0];
        $desafios = ['publicados' => 0, 'logrados' => 0];
        $publicadas = [];
        foreach ((array) ($d['paginas'] ?? []) as $p) {
            $tipo = (string) $p['tipo'];
            $tipos[(int) $p['id']] = $tipo;
            $g = self::product_of($tipo);
            $listo = ($p['generacion'] ?? '') === nucleo_asistente::LISTO;
            if ($listo) {
                $publicadas[$g] = ($publicadas[$g] ?? 0) + 1;
            }
            if (($p['estado'] ?? '') === nucleo::ACEPTADO && preg_match('/^u([1-4])e([1-4])$/', $tipo, $m)) {
                $etapas[(int) $m[1]][] = (int) $m[2];
                $ruta = max($ruta, (int) ($p['timeaccepted'] ?? 0));
            }
            if ($listo && preg_match('/^u[1-4]e2$/', $tipo)) {
                $mianalisis['casos']++;
                $mianalisis['con'] += !empty($p['respuesta']) ? 1 : 0;
            }
            $x = $marcas[$g] ?? ['publicadas' => 0, 'confirmadas' => 0, 'corregidas' => 0, 'pendientes' => 0];
            $x['pendientes'] += (int) ($p['revisar'] ?? 0);
            $x['confirmadas'] += (int) ($p['revisar_ok'] ?? 0);
            $x['corregidas'] += (int) ($p['revisar_mod'] ?? 0);
            $x['publicadas'] = $x['pendientes'] + $x['confirmadas'] + $x['corregidas'];
            $marcas[$g] = $x;
            $ctx = (array) ($p['contexto'] ?? []);
            if (isset($apoyos[$tipo]) && $listo) {
                $apoyos[$tipo]['abiertos']++;
            }
            if ($tipo === 'microcapsula' && !empty($p['respuesta']) && !empty($ctx['correcta'])) {
                $micro['respuestas']++;
                $micro['correctas'] += (string) $p['respuesta'] === (string) $ctx['correcta'] ? 1 : 0;
            }
            if ($tipo === 'desafiofb' && $listo && ($ctx['logro'] ?? null) === true) {
                $desafios['logrados']++;
            }
            $paginas[] = $p;
        }

        // Quizzes del primer intento.
        $quiz = [];
        $unidades = [];
        $quizt = 0;
        // Por posicion del item (cada posicion conserva su criterio): si la persona acerto en el primer intento.
        $quizitems = [];
        foreach ((array) ($d['intentos'] ?? []) as $i) {
            if ((int) $i['numero'] === 1) {
                $unidades[] = (int) $i['unidad'];
                $quiz[(int) $i['unidad']] = (array) $i['porcriterio'];
                $quizt = max($quizt, (int) ($i['timecreated'] ?? 0));
                foreach ((array) ($i['respuestas']['items'] ?? []) as $n => $x) {
                    $quizitems[(int) $i['unidad']][(int) $n] = ['criterio' => (string) ($x['criterio'] ?? ''),
                        'ok' => ($x['elegida'] ?? '') !== '' && ($x['elegida'] ?? '') === ($x['correcta'] ?? '')];
                }
            }
        }
        $brechas = nucleo_pdp::quiz_gaps($quiz);
        foreach ($brechas as $c => $x) {
            $brechas[$c]['correctas'] = max(0, $x['total'] - count($x['incorrectas']));
        }

        // Proyecto: versiones, ultima evaluada, autoevaluacion y version revisada.
        $proyecto = ['versiones' => 0, 'evaluado' => false, 'total' => 0, 'banda' => '', 'niveles' => [], 'version' => 0, 'id' => 0,
            'propio' => [], 'difieren' => 0, 'sobre' => 0, 'sub' => 0, 'diferencia' => null, 'primero' => 0];
        $totales = [];
        foreach ((array) ($d['proyectos'] ?? []) as $v) {
            if (($v['estado'] ?? '') !== nucleo::BORRADOR) {
                $proyecto['versiones']++;
            }
            if (($v['estado'] ?? '') !== nucleo::EVALUADO) {
                continue;
            }
            $totales[(int) $v['version']] = (int) $v['total'];
            $proyecto['primero'] = $proyecto['primero'] ?: (int) ($v['timemodified'] ?? 0);
            if ((int) $v['version'] >= $proyecto['version']) {
                $niveles = [];
                foreach ((array) (($v['evaluacion'] ?? [])['criterios'] ?? []) as $c => $x) {
                    $niveles[(int) $c] = (int) ($x['nivel'] ?? 0);
                }
                $propio = [];
                foreach (array_keys($niveles) as $c) {
                    $propio[$c] = (int) (($v['datos'] ?? [])['g' . $c] ?? 0);
                }
                $proyecto = array_merge($proyecto, ['evaluado' => true, 'total' => (int) $v['total'], 'banda' => (string) $v['banda'],
                    'niveles' => $niveles, 'version' => (int) $v['version'], 'id' => (int) ($v['id'] ?? 0), 'propio' => $propio]);
            }
        }
        foreach ($proyecto['niveles'] as $c => $n) {
            $p = $proyecto['propio'][$c] ?? 0;
            if ($p && $p !== $n) {
                $proyecto['difieren']++;
                $proyecto[$p > $n ? 'sobre' : 'sub']++;
            }
        }
        if (isset($totales[1], $totales[2])) {
            $proyecto['diferencia'] = $totales[2] - $totales[1];
        }

        // PDP y metas.
        $pdp = (array) ($d['pdp'] ?? []);
        $sintesis = (array) ($pdp['sintesis'] ?? []);
        $validado = (int) ($pdp['timevalidated'] ?? 0);
        $metas = [];
        $cuenta = ['propuestas' => 0, 'aceptadas' => 0, 'sin_cambios' => 0, 'completadas' => 0, 'por_articulacion' => 0,
            'descartadas' => 0, 'espera' => 0, 'articulacion' => 0];
        foreach ((array) ($pdp['metas'] ?? []) as $m) {
            $estado = (string) $m['estado'];
            $id = (int) $m['id'];
            if ($estado === nucleo_pdp::ESPERA) {
                $cuenta['espera']++;
                continue;
            }
            $aceptada = !empty($sintesis['aceptadas'][$id]);
            $cuenta['propuestas']++;
            $cuenta['aceptadas'] += $aceptada ? 1 : 0;
            $cuenta['sin_cambios'] += $aceptada && empty($sintesis['editadas'][$id]) ? 1 : 0;
            $cuenta['completadas'] += $estado === nucleo_pdp::COMPLETADA ? 1 : 0;
            $cuenta['por_articulacion'] += ($sintesis['completadas_por'][$id] ?? '') === 'articulacion' ? 1 : 0;
            $cuenta['descartadas'] += $estado === nucleo_pdp::DESCARTADA ? 1 : 0;
            $cuenta['articulacion'] += ($m['origen'] ?? '') === 'articulacion' ? 1 : 0;
            $limite = self::deadline((string) ($m['plazo'] ?? ''), $validado);
            $presentada = in_array($estado, [nucleo_pdp::EVIDENCIA, nucleo_pdp::COMPLETADA], true);
            $metas[] = ['id' => $id, 'dimension' => (string) $m['dimension'], 'prioridad' => (string) $m['prioridad'], 'estado' => $estado,
                'limite' => $limite, 'vencida' => $limite !== null && $now > $limite,
                'cumplida' => $limite !== null && $presentada && (int) ($m['timemodified'] ?? 0) <= $limite,
                'pendiente' => !$presentada && $estado !== nucleo_pdp::DESCARTADA];
            if (!empty($m['apoyo']) && isset($apoyos[$m['apoyo']]) && trim((string) ($m['meta'] ?? '')) !== ''
                    && $estado !== nucleo_pdp::DESCARTADA) {
                $apoyos[$m['apoyo']]['publicados']++;
                $desafios['publicados'] += $m['apoyo'] === nucleo_pdp::DESAFIO ? 1 : 0;
            }
        }

        // Ajustes pedidos (por producto, con su resultado).
        $ajustes = [];
        foreach ((array) ($d['ajustes'] ?? []) as $a) {
            $g = self::product_of($tipos[(int) $a['paginaid']] ?? '');
            $x = $ajustes[$g] ?? ['solicitudes' => 0, 'regla' => 0];
            $x['solicitudes']++;
            $x['regla'] += ($a['estado'] ?? '') === 'rechazado' ? 1 : 0;
            $ajustes[$g] = $x;
        }

        // Articulacion.
        $art = [];
        $pendientes = [];
        foreach ((array) ($d['resultados'] ?? []) as $r) {
            if ($r['estado'] === nucleo_articulacion::SIN_EFECTO) {
                continue;
            }
            $art[(string) $r['fuente']][(string) $r['estado']] = ($art[(string) $r['fuente']][(string) $r['estado']] ?? 0) + 1;
            if ($r['estado'] === nucleo_articulacion::PENDIENTE) {
                $pendientes[(int) $r['id']] = (int) $r['timecreated'];
            }
        }

        // Avance y tiempos por pestana (habilitacion y finalizacion).
        $perfilok = (bool) ($d['perfil_ok'] ?? false);
        $estado = ['perfil' => $perfilok, 'diagnostico' => $diagok, 'etapas' => $etapas, 'unidades' => array_values(array_unique($unidades)),
            'proyecto' => $proyecto['evaluado'], 'pdp' => ($pdp['estado'] ?? '') === nucleo::VALIDADO];
        $modelo = ruta_nucleo::model($estado + ['pestana' => 1]);
        $fin = [1 => $perfilok ? (int) ($d['perfil_fin'] ?? 0) : 0, 2 => $diagok ? (int) ($diag['timesubmitted'] ?? 0) : 0,
            3 => $modelo['pasos'][3]['done'] ? $quizt : 0, 4 => $proyecto['evaluado'] ? $proyecto['primero'] : 0,
            5 => $estado['pdp'] ? $validado : 0];
        $tiempos = [];
        $hab = (int) ($d['inicio'] ?? 0);
        foreach (range(1, 5) as $n) {
            $abierta = $n === 1 ? $hab : ($modelo['pasos'][$n - 1]['done'] ? $fin[$n - 1] : 0);
            $tiempos[$n] = ['hab' => $abierta ?: null, 'fin' => $fin[$n] ?: null,
                'dias' => $abierta && $fin[$n] ? round(max(0, $fin[$n] - $abierta) / 86400, 1) : null];
        }
        $cal = nucleo_perfil::calendar((string) ($perfil['p12'] ?? ''));

        // Coherencia del diagnostico: avanzado en una dimension con brecha en un criterio asociado del quiz.
        $coherencia = [];
        foreach ((array) ($result['dimensiones'] ?? []) as $dim => $x) {
            if (($x['final'] ?? '') !== nucleo_diagnostico::AVANZADO) {
                continue;
            }
            $conbrecha = false;
            foreach (nucleo_pdp::DIM_QUIZ[$dim] ?? [] as $c) {
                $conbrecha = $conbrecha || !empty($brechas[$c]['brecha']);
            }
            $coherencia[$dim] = $conbrecha;
        }

        // Modulo 2: inicio despues de validar el PDP y puntaje de la Etapa 8.
        $m2 = (array) ($d['m2'] ?? []);
        $inicial16 = 0;
        foreach (['D1', 'D2', 'D3', 'D4', 'D5', 'D6'] as $dim) {
            $inicial16 += (($result['dimensiones'][$dim]['final'] ?? '') === nucleo_diagnostico::INICIAL) ? 1 : 0;
        }
        $m2inicio = (int) ($m2['inicio'] ?? 0);

        return [
            'userid' => (int) ($d['userid'] ?? 0),
            'grupos' => array_map('intval', (array) ($d['grupos'] ?? [])),
            'organismo' => trim((string) ($d['organismo'] ?? '')),
            'sector' => (string) ($perfil['p3'] ?? ''),
            'modalidad' => (string) ($perfil['p5'] ?? ''),
            'inicio' => (int) ($d['inicio'] ?? 0),
            'perfil' => array_intersect_key($perfil, array_flip(self::PERFIL_CAMPOS)),
            // Inicio el modulo: tiene fila de ficha (aunque la haya dejado a medias).
            'con_perfil' => array_key_exists('perfil', $d) && is_array($d['perfil']),
            'perfil_ok' => $perfilok,
            'pasos' => array_map(static function($p) {
                return (bool) $p['done'];
            }, $modelo['pasos']),
            'cerrado' => (bool) $modelo['cerrado'],
            'siguiente' => $modelo['siguiente'],
            'etapas' => $etapas,
            'unidades' => $estado['unidades'],
            'tiempos' => $tiempos,
            'calendario' => array_map(static function($f) {
                return ['desde' => (int) $f['desde'], 'hasta' => (int) $f['hasta']];
            }, (array) ($cal['filas'] ?? [])),
            'diagnostico' => $diagok,
            'niveles' => array_map(static function($x) {
                return ['declarado' => (string) ($x['declarado'] ?? ''), 'demostrado' => (string) ($x['demostrado'] ?? ''),
                    'final' => (string) ($x['final'] ?? '')];
            }, (array) ($result['dimensiones'] ?? [])),
            'alertas' => array_map(static function($x) {
                return (array) ($x['alertas'] ?? []);
            }, (array) ($result['dimensiones'] ?? [])),
            'prioridades' => (array) ($result['prioridades'] ?? []),
            'partef' => $diagok ? array_values((array) ($diag['f'] ?? [])) : [],
            'revision_diag' => ($ajustes['diagnostico']['solicitudes'] ?? 0) > 0,
            'quiz' => $brechas,
            'quiz_items' => $quizitems,
            'ruta_actividad' => max($ruta, $quizt, (int) ($tiempos[3]['hab'] ?? 0)),
            'mi_analisis' => $mianalisis,
            'coherencia' => $coherencia,
            'proyecto' => $proyecto,
            'pdp' => ['estado' => (string) ($pdp['estado'] ?? ''), 'id' => (int) ($pdp['id'] ?? 0), 'desde' => (int) ($pdp['timecreated'] ?? 0),
                'validado' => $validado, 'preferencia' => (string) ($pdp['preferencia'] ?? '')] + $cuenta,
            'metas' => $metas,
            'apoyos' => $apoyos,
            'micro' => $micro,
            'desafios' => $desafios,
            'publicadas' => $publicadas,
            'ajustes' => $ajustes,
            'motivos' => array_map(static function($a) use ($tipos) {
                return ['producto' => self::product_of($tipos[(int) $a['paginaid']] ?? ''), 'motivo' => (string) ($a['motivo'] ?? ''),
                    'regla' => ($a['estado'] ?? '') === 'rechazado', 'fecha' => (int) ($a['timecreated'] ?? 0)];
            }, (array) ($d['ajustes'] ?? [])),
            'marcas' => $marcas,
            'articulacion' => $art,
            'articulacion_pendientes' => $pendientes,
            'm2' => ['inicio' => $m2inicio, 'tras_pdp' => $validado > 0 && $m2inicio >= $validado,
                'dias' => $validado > 0 && $m2inicio >= $validado ? round(($m2inicio - $validado) / 86400, 1) : null,
                'etapa8' => isset($m2['etapa8']) && $m2['etapa8'] !== [] ? self::mean((array) $m2['etapa8']) : null,
                'inicial16' => $inicial16],
            'encuesta' => isset($d['encuesta']) && is_array($d['encuesta']) ? $d['encuesta'] : null,
            'actividad' => (int) ($d['actividad'] ?? 0),
        ];
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Avisos de la vista individual (seccion 4). Funciones puras.
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Avisos de pendientes de una persona.
     *
     * @param array $h De facts().
     * @param int $now
     * @param array $plazos De PLAZOS (dias).
     * @return array Lista de ['tipo', 'clave', 'a'].
     */
    public static function notices(array $h, int $now, array $plazos): array {
        $dia = 86400;
        $p = static function(string $k) use ($plazos): int {
            return max(1, (int) ($plazos[$k] ?? self::PLAZOS[$k] ?? 7));
        };
        $dias = static function(int $desde) use ($now, $dia): int {
            return (int) floor(($now - $desde) / $dia);
        };
        $av = [];
        if (!$h['perfil_ok'] && $h['inicio'] > 0 && $now - $h['inicio'] > $p('ficha') * $dia) {
            $av[] = ['tipo' => 'ficha', 'clave' => 'ficha', 'a' => ['dias' => $dias($h['inicio'])]];
        }
        $hab2 = (int) ($h['tiempos'][2]['hab'] ?? 0);
        if ($h['perfil_ok'] && !$h['diagnostico'] && $hab2 > 0 && $now - $hab2 > $p('diagnostico') * $dia) {
            $av[] = ['tipo' => 'diagnostico', 'clave' => 'diagnostico', 'a' => ['dias' => $dias($hab2)]];
        }
        if ($h['pasos'][2] && !$h['pasos'][3] && $h['ruta_actividad'] > 0 && $now - $h['ruta_actividad'] > $p('unidad') * $dia) {
            $av[] = ['tipo' => 'unidad', 'clave' => 'unidad-' . $h['siguiente'][3] . '-' . count($h['etapas'][$h['siguiente'][3]] ?? []),
                'a' => ['dias' => $dias($h['ruta_actividad']), 'unidad' => (int) $h['siguiente'][3]]];
        }
        $conbrecha = array_keys(array_filter($h['quiz'], static function($x) {
            return !empty($x['brecha']);
        }));
        if ($conbrecha) {
            $av[] = ['tipo' => 'quiz', 'clave' => 'quiz-' . implode('.', $conbrecha), 'a' => ['criterios' => $conbrecha]];
        }
        $hab4 = (int) ($h['tiempos'][4]['hab'] ?? 0);
        if ($h['pasos'][3] && $h['proyecto']['versiones'] === 0 && $hab4 > 0 && $now - $hab4 > $p('proyecto') * $dia) {
            $av[] = ['tipo' => 'proyecto', 'clave' => 'proyecto', 'a' => ['dias' => $dias($hab4)]];
        }
        if ($h['proyecto']['evaluado'] && in_array(1, $h['proyecto']['niveles'], true)
                && $h['proyecto']['versiones'] < nucleo_proyecto::MAX_VERSIONES && $h['pdp']['estado'] !== nucleo::VALIDADO) {
            $av[] = ['tipo' => 'inicial', 'clave' => 'inicial-' . $h['proyecto']['version'],
                'a' => ['criterios' => array_keys(array_filter($h['proyecto']['niveles'], static function($n) {
                    return $n === 1;
                }))]];
        }
        if ($h['pdp']['estado'] === nucleo::PROPUESTA && $h['pdp']['desde'] > 0 && $now - $h['pdp']['desde'] > $p('pdp') * $dia) {
            $av[] = ['tipo' => 'pdp', 'clave' => 'pdp-' . $h['pdp']['id'], 'a' => ['dias' => $dias($h['pdp']['desde'])]];
        }
        foreach ($h['metas'] as $m) {
            if (!$m['pendiente'] || $m['limite'] === null || in_array($m['estado'], [nucleo_pdp::COMPLETADA], true)) {
                continue;
            }
            if ($now > $m['limite']) {
                $av[] = ['tipo' => 'meta', 'clave' => 'meta-vencida-' . $m['id'], 'a' => ['dimension' => $m['dimension'], 'vencida' => true]];
            } else if ($m['limite'] - $now <= self::META_ANTICIPACION * $dia) {
                $av[] = ['tipo' => 'meta', 'clave' => 'meta-proxima-' . $m['id'], 'a' => ['dimension' => $m['dimension'], 'vencida' => false,
                    'dias' => (int) ceil(($m['limite'] - $now) / $dia)]];
            }
        }
        foreach ($h['articulacion_pendientes'] as $id => $t) {
            if ($now - $t > $p('propuesta') * $dia) {
                $av[] = ['tipo' => 'propuesta', 'clave' => 'propuesta-' . $id, 'a' => ['dias' => $dias($t)]];
            }
        }
        if ($h['pdp']['estado'] === nucleo::VALIDADO && $h['encuesta'] === null) {
            $av[] = ['tipo' => 'encuesta', 'clave' => 'encuesta', 'a' => []];
        }
        return $av;
    }

    /**
     * Avisos que corresponde enviar ahora (los nuevos y los de plazo con su plazo cumplido desde el ultimo envio).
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
            return $now - (int) $enviados[$a['clave']] >= max(1, (int) ($plazos[$a['tipo']] ?? 7)) * 86400;
        }));
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Vista acumulada (seccion 3, grupos A a F). Funciones puras.
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Personas que cumplen los filtros de la vista acumulada.
     *
     * @param array $hechos
     * @param array $f grupo (int), organismo, sector, modalidad (string) y desde (inicio en el periodo; 0 = todo).
     * @return array
     */
    public static function filter(array $hechos, array $f): array {
        return array_values(array_filter($hechos, static function($h) use ($f) {
            return (empty($f['grupo']) || in_array((int) $f['grupo'], $h['grupos'], true))
                && (($f['organismo'] ?? '') === '' || \core_text::strtolower($h['organismo']) === \core_text::strtolower($f['organismo']))
                && (($f['sector'] ?? '') === '' || $h['sector'] === $f['sector'])
                && (($f['modalidad'] ?? '') === '' || $h['modalidad'] === $f['modalidad'])
                && (empty($f['desde']) || $h['inicio'] >= (int) $f['desde']);
        }));
    }

    /**
     * Vista a la que lleva el boton flotante del tablero en un curso del Nucleo, como en los Modulos 2 y 3
     * (tablero_m2::fab_view(), tablero_m3::fab_view()): la coordinacion a la acumulada, quien tiene su ficha a «Mi avance» y,
     * sin datos, ninguna (el boton no aparece). Funcion pura.
     *
     * @param bool $cursonucleo Si el curso es del Nucleo activo.
     * @param bool $analitica Capacidad local/chatbot:viewanalytics.
     * @param bool $conficha Si la persona tiene su ficha en el curso.
     * @return string|null mio, programa o null.
     */
    public static function fab_view(bool $cursonucleo, bool $analitica, bool $conficha): ?string {
        if (!$cursonucleo) {
            return null;
        }
        return $analitica ? 'programa' : ($conficha ? 'mio' : null);
    }

    /**
     * Si los datos se pueden mostrar: sin filtros, siempre; con un filtro, desde cinco personas (seccion 2).
     *
     * @param int $personas
     * @param array $f
     * @return bool
     */
    public static function visible(int $personas, array $f): bool {
        $filtrado = !empty($f['grupo']) || ($f['organismo'] ?? '') !== '' || ($f['sector'] ?? '') !== '' || ($f['modalidad'] ?? '') !== ''
            || !empty($f['desde']);
        return !$filtrado || $personas >= self::MINIMO;
    }

    /**
     * Indicadores de la vista acumulada (grupos A a F).
     *
     * @param array $hechos Lista de facts() (ya filtrada).
     * @param int $inscritos Personas inscritas (para la tasa de inicio).
     * @return array
     */
    public static function program(array $hechos, int $inscritos): array {
        $n = count($hechos);
        $conperfil = count(array_filter($hechos, static function($h) {
            return $h['perfil_ok'];
        }));
        $condiag = array_values(array_filter($hechos, static function($h) {
            return $h['diagnostico'];
        }));
        // A. Uso y avance.
        $avance = [];
        $tiempos = [];
        foreach (range(1, 5) as $t) {
            $inician = 0;
            $completan = 0;
            $dias = [];
            foreach ($hechos as $h) {
                $inicio = $t === 1 ? $h['con_perfil'] : $h['pasos'][$t - 1];
                $inician += $inicio ? 1 : 0;
                $completan += $inicio && $h['pasos'][$t] ? 1 : 0;
                if ($h['tiempos'][$t]['dias'] !== null) {
                    $dias[] = $h['tiempos'][$t]['dias'];
                }
            }
            $avance[$t] = ['inician' => $inician, 'completan' => $completan, 'pct' => self::pct($completan, $inician)];
            $tiempos[$t] = ['mediana' => self::median($dias), 'n' => count($dias)];
        }
        $cerrados = count(array_filter($hechos, static function($h) {
            return $h['cerrado'];
        }));
        // B. Perfil y diagnostico.
        $perfil = [];
        foreach (self::PERFIL_CAMPOS as $c) {
            foreach ($hechos as $h) {
                $v = (string) ($h['perfil'][$c] ?? '');
                if ($v !== '') {
                    $perfil[$c][$v] = ($perfil[$c][$v] ?? 0) + 1;
                }
            }
            if (isset($perfil[$c])) {
                arsort($perfil[$c]);
            }
        }
        $nd = count($condiag);
        $niveles = [];
        $alertas = [];
        $partef = [];
        $coherencia = [];
        foreach ($condiag as $h) {
            foreach ($h['niveles'] as $dim => $x) {
                $niveles[$dim][$x['final']] = ($niveles[$dim][$x['final']] ?? 0) + 1;
            }
            foreach ($h['alertas'] as $dim => $as) {
                foreach ($as as $a) {
                    $alertas[$dim][$a] = ($alertas[$dim][$a] ?? 0) + 1;
                }
            }
            foreach ($h['partef'] as $dim) {
                $partef[$dim] = ($partef[$dim] ?? 0) + 1;
            }
            foreach ($h['coherencia'] as $dim => $conbrecha) {
                $coherencia[$dim]['avanzado'] = ($coherencia[$dim]['avanzado'] ?? 0) + 1;
                $coherencia[$dim]['brecha'] = ($coherencia[$dim]['brecha'] ?? 0) + ($conbrecha ? 1 : 0);
            }
        }
        ksort($niveles);
        ksort($alertas);
        ksort($coherencia);
        ksort($partef);
        $revdiag = count(array_filter($condiag, static function($h) {
            return $h['revision_diag'];
        }));
        // C. Ruta formativa base.
        $quiz = [];
        $analisis = ['casos' => 0, 'con' => 0];
        foreach ($hechos as $h) {
            foreach ($h['quiz'] as $c => $x) {
                $q = $quiz[$c] ?? ['respondieron' => 0, 'brecha' => 0, 'items' => 0, 'correctas' => 0];
                $q['respondieron']++;
                $q['brecha'] += $x['brecha'] ? 1 : 0;
                $q['items'] += (int) $x['total'];
                $q['correctas'] += (int) $x['correctas'];
                $quiz[$c] = $q;
            }
            $analisis['casos'] += $h['mi_analisis']['casos'];
            $analisis['con'] += $h['mi_analisis']['con'];
        }
        ksort($quiz);
        // Errores recurrentes por item: personas que eligen una alternativa incorrecta en el primer intento ÷ personas que
        // responden, por posicion (las alternativas cambian de persona a persona; la posicion conserva criterio y tipo).
        $porpos = [];
        foreach ($hechos as $h) {
            foreach ((array) ($h['quiz_items'] ?? []) as $u => $items) {
                foreach ($items as $n => $x) {
                    $k = $porpos[$u][$n] ?? ['criterio' => (string) $x['criterio'], 'respondieron' => 0, 'incorrectas' => 0];
                    $k['respondieron']++;
                    $k['incorrectas'] += $x['ok'] ? 0 : 1;
                    $porpos[$u][$n] = $k;
                }
            }
        }
        ksort($porpos);
        foreach ($porpos as $u => $items) {
            ksort($items);
            foreach ($items as $n => $x) {
                $items[$n]['pct'] = self::pct($x['incorrectas'], $x['respondieron']);
            }
            $porpos[$u] = $items;
        }
        // D. Proyecto integrador.
        $proyectos = array_values(array_filter($hechos, static function($h) {
            return $h['proyecto']['evaluado'];
        }));
        $rubrica = [];
        $bandas = [];
        $totales = [];
        $auto = ['criterios' => 0, 'difieren' => 0, 'sobre' => 0, 'sub' => 0];
        $entregados = 0;
        $revisadas = 0;
        $difs = [];
        foreach ($hechos as $h) {
            $entregados += $h['proyecto']['versiones'] > 0 ? 1 : 0;
            $revisadas += $h['proyecto']['versiones'] > 1 ? 1 : 0;
            if ($h['proyecto']['diferencia'] !== null) {
                $difs[] = $h['proyecto']['diferencia'];
            }
        }
        foreach ($proyectos as $h) {
            $totales[] = $h['proyecto']['total'];
            $bandas[$h['proyecto']['banda']] = ($bandas[$h['proyecto']['banda']] ?? 0) + 1;
            foreach ($h['proyecto']['niveles'] as $c => $nv) {
                $rubrica[$c][$nv] = ($rubrica[$c][$nv] ?? 0) + 1;
            }
            $auto['criterios'] += count(array_filter($h['proyecto']['propio']));
            foreach (['difieren', 'sobre', 'sub'] as $k) {
                $auto[$k] += $h['proyecto'][$k];
            }
        }
        ksort($rubrica);
        // E. PDP y apoyos.
        $metasdp = [];
        $estados = [];
        $plazos = ['vencidas' => 0, 'cumplidas' => 0];
        $apoyos = ['microcapsula' => ['publicados' => 0, 'abiertos' => 0], 'casobreve' => ['publicados' => 0, 'abiertos' => 0],
            'desafio' => ['publicados' => 0, 'abiertos' => 0]];
        $micro = ['respuestas' => 0, 'correctas' => 0];
        $desafios = ['publicados' => 0, 'logrados' => 0];
        $preferencias = [];
        $conpdp = 0;
        $cuenta = ['propuestas' => 0, 'aceptadas' => 0, 'completadas' => 0, 'por_articulacion' => 0];
        foreach ($hechos as $h) {
            if ($h['pdp']['estado'] === '') {
                continue;
            }
            $conpdp++;
            $preferencias[$h['pdp']['preferencia']] = ($preferencias[$h['pdp']['preferencia']] ?? 0) + 1;
            foreach (array_keys($cuenta) as $k) {
                $cuenta[$k] += (int) $h['pdp'][$k];
            }
            foreach ($h['metas'] as $m) {
                $metasdp[$m['dimension']][$m['prioridad']] = ($metasdp[$m['dimension']][$m['prioridad']] ?? 0) + 1;
                if ($h['pdp']['estado'] === nucleo::VALIDADO && $m['estado'] !== nucleo_pdp::DESCARTADA) {
                    $estados[$m['estado']] = ($estados[$m['estado']] ?? 0) + 1;
                }
                if ($m['vencida'] || $m['cumplida']) {
                    $plazos['vencidas'] += $m['vencida'] ? 1 : 0;
                    $plazos['cumplidas'] += $m['cumplida'] && $m['vencida'] ? 1 : 0;
                }
            }
            foreach ($h['apoyos'] as $t => $x) {
                $apoyos[$t]['publicados'] += $x['publicados'];
                $apoyos[$t]['abiertos'] += min($x['abiertos'], $x['publicados']);
            }
            foreach (['respuestas', 'correctas'] as $k) {
                $micro[$k] += $h['micro'][$k];
            }
            foreach (['publicados', 'logrados'] as $k) {
                $desafios[$k] += $h['desafios'][$k];
            }
        }
        ksort($metasdp);
        // F. Articulacion.
        $validados = array_values(array_filter($hechos, static function($h) {
            return $h['pdp']['estado'] === nucleo::VALIDADO;
        }));
        $pasom2 = count(array_filter($validados, static function($h) {
            return $h['m2']['tras_pdp'];
        }));
        $diasm2 = array_values(array_filter(array_map(static function($h) {
            return $h['m2']['dias'];
        }, $validados), static function($v) {
            return $v !== null;
        }));
        $actualizaciones = [];
        foreach ($hechos as $h) {
            foreach ($h['articulacion'] as $fuente => $es) {
                foreach ($es as $e => $k) {
                    $actualizaciones[$fuente][$e] = ($actualizaciones[$fuente][$e] ?? 0) + $k;
                }
            }
        }
        $diseno = [];
        foreach ($hechos as $h) {
            if ($h['m2']['etapa8'] !== null && $h['diagnostico']) {
                $k = min(3, $h['m2']['inicial16']);
                $diseno[$k][] = $h['m2']['etapa8'];
            }
        }
        ksort($diseno);
        return [
            'personas' => $n, 'inscritos' => $inscritos,
            'a' => ['tasa_inicio' => self::pct($conperfil, $inscritos), 'con_perfil' => $conperfil, 'avance' => $avance, 'tiempos' => $tiempos,
                'tasa_cierre' => self::pct($cerrados, $conperfil), 'cerrados' => $cerrados],
            'b' => ['perfil' => $perfil, 'con_diagnostico' => $nd, 'niveles' => $niveles, 'alertas' => $alertas, 'partef' => $partef,
                'revision' => self::pct($revdiag, $nd)],
            'c' => ['quiz' => $quiz, 'items' => $porpos, 'mi_analisis' => $analisis + ['pct' => self::pct($analisis['con'],
                $analisis['casos'])], 'coherencia' => $coherencia],
            'd' => ['proyectos' => count($proyectos), 'promedio' => self::mean($totales), 'bandas' => $bandas, 'rubrica' => $rubrica,
                'auto' => $auto + ['pct' => self::pct($auto['difieren'], $auto['criterios'])], 'entregados' => $entregados,
                'revisadas' => $revisadas, 'pct_revisadas' => self::pct($revisadas, $entregados), 'diferencia' => self::mean($difs)],
            'e' => ['metas' => $metasdp, 'estados' => $estados, 'plazos' => $plazos + ['pct' => self::pct($plazos['cumplidas'],
                $plazos['vencidas'])], 'apoyos' => $apoyos, 'micro' => $micro, 'desafios' => $desafios, 'preferencias' => $preferencias,
                'con_pdp' => $conpdp, 'cuenta' => $cuenta],
            'f' => ['validados' => count($validados), 'paso_m2' => $pasom2, 'pct_paso_m2' => self::pct($pasom2, count($validados)),
                'dias_m2' => self::median($diasm2), 'actualizaciones' => $actualizaciones,
                'confirmadas' => $cuenta['por_articulacion'], 'pct_confirmadas' => self::pct($cuenta['por_articulacion'], $cuenta['completadas']),
                'diseno' => array_map([self::class, 'mean'], $diseno), 'diseno_n' => array_map('count', $diseno)],
        ];
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Calidad del agente (grupo G) y alertas (seccion 5). Funciones puras.
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Resumen de las encuestas: tasa de respuesta, promedio de las preguntas 1 a 6, indice de calidad (promedio de los seis
     * promedios) y errores reportados.
     *
     * @param array $encuestas Lista de respuestas (p1..p6, errores, tipos, comentario).
     * @param int $validados PDP validados (base de la tasa de respuesta).
     * @return array
     */
    public static function survey_stats(array $encuestas, int $validados): array {
        $promedios = [];
        foreach (array_keys(self::ENCUESTA) as $n) {
            $vals = [];
            foreach ($encuestas as $e) {
                $v = (int) ($e['p' . $n] ?? 0);
                if ($v >= 1 && $v <= 5) {
                    $vals[] = $v;
                }
            }
            $promedios[$n] = self::mean($vals);
        }
        $validos = array_filter($promedios, static function($v) {
            return $v !== null;
        });
        $tipos = array_fill_keys(array_keys(self::ERRORES), 0);
        $conerrores = 0;
        $comentarios = [];
        foreach ($encuestas as $e) {
            if (!empty($e['errores'])) {
                $conerrores++;
                foreach (array_filter(explode(',', (string) ($e['tipos'] ?? ''))) as $t) {
                    if (isset($tipos[$t])) {
                        $tipos[$t]++;
                    }
                }
            }
            if (trim((string) ($e['comentario'] ?? '')) !== '') {
                $comentarios[] = trim((string) $e['comentario']);
            }
        }
        return ['n' => count($encuestas), 'tasa' => self::pct(count($encuestas), $validados), 'promedios' => $promedios,
            'indice' => $validos ? round(array_sum($validos) / count($validos), 2) : null, 'errores' => $conerrores,
            'pct_errores' => self::pct($conerrores, count($encuestas)), 'tipos' => $tipos, 'comentarios' => array_slice($comentarios, 0, 20)];
    }

    /**
     * Indicadores de calidad del agente (grupo G).
     *
     * @param array $hechos Lista de facts().
     * @param array $revisiones Revisiones expertas: lista de ['experto' => [c => nivel], 'asistente' => [c => nivel]].
     * @param array $encuestas Respuestas de la encuesta del periodo.
     * @return array
     */
    public static function agent(array $hechos, array $revisiones, array $encuestas): array {
        $ajustes = [];
        $marcas = [];
        $motivos = [];
        $art = ['aceptada' => 0, 'editada' => 0, 'descartada' => 0];
        $metas = ['propuestas' => 0, 'sin_cambios' => 0];
        $validados = 0;
        foreach ($hechos as $h) {
            foreach ($h['ajustes'] as $g => $x) {
                $a = $ajustes[$g] ?? ['solicitudes' => 0, 'regla' => 0, 'paginas' => 0];
                $a['solicitudes'] += $x['solicitudes'];
                $a['regla'] += $x['regla'];
                $ajustes[$g] = $a;
            }
            foreach ($h['publicadas'] as $g => $k) {
                $ajustes[$g] = ($ajustes[$g] ?? ['solicitudes' => 0, 'regla' => 0, 'paginas' => 0]);
                $ajustes[$g]['paginas'] += $k;
            }
            foreach ($h['marcas'] as $g => $x) {
                $m = $marcas[$g] ?? ['publicadas' => 0, 'confirmadas' => 0, 'corregidas' => 0, 'pendientes' => 0];
                foreach (array_keys($m) as $k) {
                    $m[$k] += $x[$k];
                }
                $marcas[$g] = $m;
            }
            foreach ($h['motivos'] as $mo) {
                if (trim($mo['motivo']) !== '') {
                    $motivos[] = $mo;
                }
            }
            foreach ($h['articulacion'] as $es) {
                foreach (array_keys($art) as $e) {
                    $art[$e] += (int) ($es[$e] ?? 0);
                }
            }
            $metas['propuestas'] += $h['pdp']['propuestas'] - $h['pdp']['articulacion'];
            $metas['sin_cambios'] += $h['pdp']['sin_cambios'];
            $validados += $h['pdp']['estado'] === nucleo::VALIDADO ? 1 : 0;
        }
        foreach ($ajustes as $g => $a) {
            $ajustes[$g]['pct'] = self::pct($a['solicitudes'], $a['paginas']);
            $ajustes[$g]['pct_regla'] = self::pct($a['regla'], $a['solicitudes']);
        }
        foreach ($marcas as $g => $m) {
            $marcas[$g]['pct'] = self::pct($m['corregidas'], $m['publicadas']);
        }
        ksort($ajustes);
        ksort($marcas);
        usort($motivos, static function($a, $b) {
            return $b['fecha'] <=> $a['fecha'];
        });
        $decididas = $art['aceptada'] + $art['editada'] + $art['descartada'];
        $difieren = 0;
        foreach ($revisiones as $r) {
            foreach ((array) $r['experto'] as $c => $nv) {
                if ((int) $nv !== (int) ($r['asistente'][$c] ?? 0)) {
                    $difieren++;
                    break;
                }
            }
        }
        return [
            'ajustes' => $ajustes,
            'regla' => self::pct(array_sum(array_column($ajustes, 'regla')), array_sum(array_column($ajustes, 'solicitudes'))),
            'motivos' => array_slice($motivos, 0, 15),
            'marcas' => $marcas,
            'aceptadas' => ['metas' => $metas + ['pct' => self::pct($metas['sin_cambios'], $metas['propuestas'])],
                'articulacion' => $art + ['pct' => self::pct($art['aceptada'], $decididas)],
                'pct' => self::pct($metas['sin_cambios'] + $art['aceptada'], $metas['propuestas'] + $decididas)],
            'calibracion' => ['revisados' => count($revisiones), 'difieren' => $difieren, 'pct' => self::pct($difieren, count($revisiones))],
            'encuesta' => self::survey_stats($encuestas, $validados),
        ];
    }

    /**
     * Alertas para la administracion del asistente (seccion 5), sobre los datos del periodo.
     *
     * @param array $a De agent().
     * @param float|null $indiceprevio Indice de calidad del periodo anterior.
     * @return array Lista de ['tipo', 'a'].
     */
    public static function alerts(array $a, ?float $indiceprevio): array {
        $e = $a['encuesta'];
        $al = [];
        if ($e['indice'] !== null && ($e['indice'] < self::INDICE_MIN
                || ($indiceprevio !== null && $indiceprevio - $e['indice'] >= self::CAIDA_INDICE))) {
            $al[] = ['tipo' => 'calidad', 'a' => ['indice' => $e['indice'], 'previo' => $indiceprevio]];
        }
        foreach ($e['promedios'] as $n => $v) {
            if ($v !== null && $v < self::PREGUNTA_MIN) {
                $al[] = ['tipo' => 'pregunta', 'a' => ['n' => $n, 'promedio' => $v]];
            }
        }
        foreach ($a['ajustes'] as $g => $x) {
            if ($x['pct'] !== null && $x['pct'] > self::AJUSTES_MAX) {
                $al[] = ['tipo' => 'ajustes', 'a' => ['producto' => $g, 'pct' => $x['pct']]];
            }
        }
        foreach ($a['marcas'] as $g => $x) {
            if ($x['pct'] !== null && $x['pct'] > self::MARCAS_MAX) {
                $al[] = ['tipo' => 'marcas', 'a' => ['producto' => $g, 'pct' => $x['pct']]];
            }
        }
        if ($a['calibracion']['pct'] !== null && $a['calibracion']['pct'] > self::CALIBRACION_MAX) {
            $al[] = ['tipo' => 'calibracion', 'a' => ['pct' => $a['calibracion']['pct']]];
        }
        $repetido = array_filter($e['tipos'], static function($k) {
            return $k >= self::ERRORES_REPETIDO;
        });
        if (($e['pct_errores'] !== null && $e['pct_errores'] > self::ERRORES_MAX) || $repetido) {
            $al[] = ['tipo' => 'errores', 'a' => ['pct' => (int) $e['pct_errores'], 'tipos' => array_keys($repetido)]];
        }
        if ($e['tasa'] !== null && $e['tasa'] < self::RESPUESTA_MIN) {
            $al[] = ['tipo' => 'representatividad', 'a' => ['pct' => $e['tasa']]];
        }
        return $al;
    }

    /**
     * Valida la respuesta de la encuesta: preguntas 1 a 6 (1 a 5) obligatorias, errores si/no con sus tipos y comentario.
     *
     * @param array $raw p1..p6, errores ('si'/'no'), tipos (string[]), comentario.
     * @return array|null
     */
    public static function clean_survey(array $raw): ?array {
        $salida = [];
        foreach (array_keys(self::ENCUESTA) as $n) {
            $v = is_numeric($raw['p' . $n] ?? null) ? (int) $raw['p' . $n] : 0;
            if ($v < 1 || $v > 5) {
                return null;
            }
            $salida['p' . $n] = $v;
        }
        $errores = (string) ($raw['errores'] ?? '');
        if (!in_array($errores, ['si', 'no'], true)) {
            return null;
        }
        $tipos = $errores === 'si' ? array_values(array_intersect(array_keys(self::ERRORES), array_map('strval', (array) ($raw['tipos'] ?? []))))
            : [];
        $salida['errores'] = $errores === 'si' ? 1 : 0;
        $salida['tipos'] = implode(',', $tipos);
        $salida['comentario'] = \core_text::substr(trim((string) ($raw['comentario'] ?? '')), 0, 1000);
        return $salida;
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
        $salida = [];
        foreach (self::PLAZOS as $k => $defecto) {
            $salida[$k] = (int) get_config('local_chatbot', 'nucleoplazo' . $k) ?: $defecto;
        }
        return $salida;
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
        $version = profile::disclosure_version();
        $d = [];
        foreach ($DB->get_records('local_chatbot_nucleo_perfil', $donde, '', 'id, userid, datos, timeconditions, condiciones, timecreated, '
                . 'timemodified') as $p) {
            if ($userids !== null && !in_array((int) $p->userid, $userids, true)) {
                continue;
            }
            $datos = (array) json_decode((string) $p->datos, true);
            $ok = nucleo::profile_complete($datos) && nucleo::conditions_current((int) $p->timeconditions, (string) $p->condiciones, $version);
            $d[(int) $p->userid] = ['userid' => (int) $p->userid, 'perfil' => $datos, 'perfil_ok' => $ok,
                'perfil_fin' => $ok ? max((int) $p->timeconditions, (int) $p->timecreated) : 0, 'inicio' => (int) $p->timecreated,
                'grupos' => [], 'organismo' => '', 'diag' => [], 'paginas' => [], 'intentos' => [], 'proyectos' => [], 'pdp' => null,
                'ajustes' => [], 'resultados' => [], 'encuesta' => null, 'm2' => [], 'actividad' => (int) $p->timemodified];
        }
        if (!$d) {
            return [];
        }
        $ids = array_keys($d);
        [$en, $par] = $DB->get_in_or_equal($ids);
        $toca = static function(array &$d, int $uid, int $t) {
            $d[$uid]['actividad'] = max($d[$uid]['actividad'], $t);
        };
        // Inscripcion (habilitacion de la pestana 1), organismo (institucion del perfil de Moodle) y cohortes (grupos).
        foreach ($DB->get_records_sql("SELECT ue.userid, MIN(ue.timecreated) AS t FROM {user_enrolments} ue JOIN {enrol} e
                ON e.id = ue.enrolid WHERE e.courseid = ? AND ue.userid {$en} GROUP BY ue.userid", array_merge([$courseid], $par)) as $r) {
            if ((int) $r->t > 0) {
                $d[(int) $r->userid]['inicio'] = min($d[(int) $r->userid]['inicio'], (int) $r->t);
            }
        }
        foreach ($DB->get_records_select('user', "id {$en}", $par, '', 'id, institution') as $u) {
            $d[(int) $u->id]['organismo'] = (string) $u->institution;
        }
        foreach ($DB->get_records_sql("SELECT gm.id, gm.userid, gm.groupid FROM {groups_members} gm JOIN {groups} g ON g.id = gm.groupid
                WHERE g.courseid = ? AND gm.userid {$en}", array_merge([$courseid], $par)) as $r) {
            $d[(int) $r->userid]['grupos'][] = (int) $r->groupid;
        }
        foreach ($DB->get_records('local_chatbot_nucleo_diag', $donde, '', 'id, userid, estado, respuestas, resultado, timesubmitted, '
                . 'timemodified') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['diag'] = ['estado' => $r->estado, 'result' => (array) json_decode((string) $r->resultado, true),
                    'f' => (array) (((array) json_decode((string) $r->respuestas, true))['f'] ?? []), 'timesubmitted' => (int) $r->timesubmitted];
                $toca($d, (int) $r->userid, (int) $r->timemodified);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_pagina', $donde, '', 'id, userid, tipo, ref, estado, generacion, respuesta, '
                . 'contexto, revisar, revisar_ok, revisar_mod, timeaccepted, timemodified') as $r) {
            if (isset($d[(int) $r->userid])) {
                $ctx = (array) json_decode((string) $r->contexto, true);
                $d[(int) $r->userid]['paginas'][] = ['id' => (int) $r->id, 'tipo' => $r->tipo, 'estado' => $r->estado,
                    // Texto plano: la seccion editable se guarda con el editor (HTML); vacia si no tiene texto.
                    'generacion' => $r->generacion, 'respuesta' => nucleo_asistente::plain_text((string) $r->respuesta),
                    'revisar' => (int) $r->revisar,
                    'revisar_ok' => (int) $r->revisar_ok, 'revisar_mod' => (int) $r->revisar_mod, 'timeaccepted' => (int) $r->timeaccepted,
                    'contexto' => array_intersect_key($ctx, ['correcta' => 1, 'logro' => 1])];
                $toca($d, (int) $r->userid, (int) $r->timemodified);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_intento', $donde, '', 'id, userid, unidad, numero, respuestas, porcriterio, '
                . 'timecreated') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['intentos'][] = ['unidad' => (int) $r->unidad, 'numero' => (int) $r->numero,
                    'respuestas' => (array) json_decode((string) $r->respuestas, true),
                    'porcriterio' => (array) json_decode((string) $r->porcriterio, true), 'timecreated' => (int) $r->timecreated];
                $toca($d, (int) $r->userid, (int) $r->timecreated);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_proyecto', $donde, 'version', 'id, userid, version, datos, estado, total, banda, '
                . 'evaluacion, timemodified') as $r) {
            if (isset($d[(int) $r->userid])) {
                $datos = (array) json_decode((string) $r->datos, true);
                $d[(int) $r->userid]['proyectos'][] = ['id' => (int) $r->id, 'version' => (int) $r->version, 'estado' => $r->estado,
                    'total' => (int) $r->total, 'banda' => (string) $r->banda, 'evaluacion' => (array) json_decode((string) $r->evaluacion, true),
                    'datos' => array_intersect_key($datos, array_flip(['g1', 'g2', 'g3', 'g4', 'g5', 'g6', 'g7'])),
                    'timemodified' => (int) $r->timemodified];
                $toca($d, (int) $r->userid, (int) $r->timemodified);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_pdp', $donde, '', 'id, userid, estado, preferencia, sintesis, timecreated, '
                . 'timevalidated, timemodified') as $r) {
            if (!isset($d[(int) $r->userid])) {
                continue;
            }
            $sint = (array) json_decode((string) $r->sintesis, true);
            $d[(int) $r->userid]['pdp'] = ['id' => (int) $r->id, 'estado' => $r->estado, 'preferencia' => (string) $r->preferencia,
                'timecreated' => (int) $r->timecreated, 'timevalidated' => (int) $r->timevalidated, 'metas' => [],
                'sintesis' => array_intersect_key($sint, ['aceptadas' => 1, 'editadas' => 1, 'completadas_por' => 1])];
            $toca($d, (int) $r->userid, (int) $r->timemodified);
            foreach ($DB->get_records('local_chatbot_nucleo_meta', ['pdpid' => $r->id], 'orden, id', 'id, dimension, prioridad, estado, '
                    . 'meta, plazo, apoyo, origen, timemodified') as $m) {
                $d[(int) $r->userid]['pdp']['metas'][] = (array) $m;
                $toca($d, (int) $r->userid, (int) $m->timemodified);
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_ajuste', $donde, '', 'id, userid, paginaid, estado, motivo, timecreated') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['ajustes'][] = ['paginaid' => (int) $r->paginaid, 'estado' => $r->estado,
                    'motivo' => (string) $r->motivo, 'timecreated' => (int) $r->timecreated];
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_resultado', $donde, '', 'id, userid, fuente, estado, timecreated') as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['resultados'][] = ['id' => (int) $r->id, 'fuente' => $r->fuente, 'estado' => $r->estado,
                    'timecreated' => (int) $r->timecreated];
            }
        }
        foreach ($DB->get_records('local_chatbot_nucleo_encuesta', $donde) as $r) {
            if (isset($d[(int) $r->userid])) {
                $d[(int) $r->userid]['encuesta'] = (array) $r;
            }
        }
        // Modulo 2 (cualquier curso): inicio (primera ficha ex ante) y puntaje de la Etapa 8 de sus disenos validados.
        foreach ($DB->get_records_sql("SELECT userid, MIN(timecreated) AS t FROM {local_chatbot_exante} WHERE userid {$en}
                GROUP BY userid", $par) as $r) {
            $d[(int) $r->userid]['m2']['inicio'] = (int) $r->t;
        }
        foreach ($DB->get_records_select('local_chatbot_exante', "userid {$en}", $par, '', 'id, userid') as $f) {
            $ev = diseno::current_evaluation(diseno::get_by_ficha((int) $f->id));
            if ($ev && isset($ev['total'])) {
                $d[(int) $f->userid]['m2']['etapa8'][] = (int) $ev['total'];
            }
        }
        return $d;
    }

    /**
     * Hechos de las personas del curso.
     *
     * @param int $courseid
     * @param int[]|null $userids
     * @return array userid => hechos.
     */
    public static function load_facts(int $courseid, ?array $userids = null): array {
        $ahora = time();
        return array_map(static function($d) use ($ahora) {
            return self::facts($d, $ahora);
        }, self::load($courseid, $userids));
    }

    /**
     * Respuestas de la encuesta de un curso entre dos fechas.
     *
     * @param int $courseid
     * @param int $desde
     * @param int $hasta
     * @return array
     */
    public static function surveys(int $courseid, int $desde, int $hasta): array {
        global $DB;
        return array_map(static function($r) {
            return (array) $r;
        }, array_values($DB->get_records_select('local_chatbot_nucleo_encuesta', 'courseid = ? AND timecreated >= ? AND timecreated < ?',
            [$courseid, $desde, $hasta])));
    }

    /**
     * Revisiones expertas de un curso desde una fecha, con los niveles del asistente de cada proyecto revisado.
     *
     * @param int $courseid
     * @param int $desde
     * @return array
     */
    public static function reviews(int $courseid, int $desde = 0): array {
        global $DB;
        $salida = [];
        foreach ($DB->get_records_select('local_chatbot_nucleo_revision', 'courseid = ? AND timecreated >= ?', [$courseid, $desde]) as $r) {
            $ev = (array) json_decode((string) $DB->get_field('local_chatbot_nucleo_proyecto', 'evaluacion', ['id' => $r->proyectoid]), true);
            $asistente = [];
            foreach ((array) ($ev['criterios'] ?? []) as $c => $x) {
                $asistente[(int) $c] = (int) ($x['nivel'] ?? 0);
            }
            $salida[] = ['proyectoid' => (int) $r->proyectoid, 'experto' => (array) json_decode((string) $r->niveles, true),
                'asistente' => $asistente];
        }
        return $salida;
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
        $DB->insert_record('local_chatbot_nucleo_encuesta', (object) (['userid' => $userid, 'courseid' => $courseid,
            'timecreated' => time()] + $r));
        return true;
    }

    /**
     * Guarda la revision experta de un proyecto (una por version).
     *
     * @param int $proyectoid
     * @param int $revisorid
     * @param array $niveles criterio => nivel 1..4 (los siete).
     * @param string $comentario
     * @return bool
     */
    public static function save_review(int $proyectoid, int $revisorid, array $niveles, string $comentario): bool {
        global $DB;
        $p = $DB->get_record('local_chatbot_nucleo_proyecto', ['id' => $proyectoid, 'estado' => nucleo::EVALUADO]);
        $limpios = [];
        foreach (array_keys(nucleo_proyecto_doc::RUBRICA) as $c) {
            $v = (int) ($niveles[$c] ?? 0);
            if ($v < 1 || $v > 4) {
                return false;
            }
            $limpios[$c] = $v;
        }
        if (!$p || $DB->record_exists('local_chatbot_nucleo_revision', ['proyectoid' => $proyectoid])) {
            return false;
        }
        $DB->insert_record('local_chatbot_nucleo_revision', (object) ['proyectoid' => $proyectoid, 'userid' => $p->userid,
            'courseid' => $p->courseid, 'revisorid' => $revisorid, 'niveles' => json_encode($limpios),
            'comentario' => \core_text::substr(trim($comentario), 0, 2000), 'timecreated' => time()]);
        return true;
    }

    /**
     * Proyectos evaluados del curso sin revision experta (la muestra para calibrar), los mas recientes primero.
     *
     * @param int $courseid
     * @param int $limite
     * @return \stdClass[]
     */
    public static function review_sample(int $courseid, int $limite = 10): array {
        global $DB;
        return array_values($DB->get_records_sql("SELECT p.id, p.version, p.timemodified FROM {local_chatbot_nucleo_proyecto} p
            LEFT JOIN {local_chatbot_nucleo_revision} r ON r.proyectoid = p.id WHERE p.courseid = ? AND p.estado = ? AND r.id IS NULL
            ORDER BY p.timemodified DESC", [$courseid, nucleo::EVALUADO], 0, $limite));
    }

    /**
     * Texto de un aviso con sus datos y su sugerencia (seccion 4).
     *
     * @param array $a
     * @return string
     */
    public static function notice_text(array $a): string {
        $x = $a['a'];
        $clave = $a['tipo'] === 'meta' ? (!empty($x['vencida']) ? 'meta_vencida' : 'meta_proxima') : $a['tipo'];
        return get_string('nc_av_' . $clave, 'local_chatbot', (object) [
            'dias' => (int) ($x['dias'] ?? 0), 'unidad' => (int) ($x['unidad'] ?? 0), 'dimension' => (string) ($x['dimension'] ?? ''),
            'criterios' => implode(', ', (array) ($x['criterios'] ?? []))]) . ' ' . get_string('nc_av_sug_' . $a['tipo'], 'local_chatbot');
    }

    /**
     * Envia a una persona los avisos que le corresponden ahora (proveedor «avisonucleo»).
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
