<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0, tarea 2: valorar el autorreporte (prompt maestro 0.7, tarea 2; escala y reglas de conversion 0.2 = K1; matriz de
 * articulacion 0.3 = K2). Todo puro.
 *
 * Reparto de trabajo (0.8 §1: «calcular con codigo lo que es regla fija»):
 *  - El codigo convierte las opciones cerradas de los items de declaracion en el nivel declarado del sistema (K1 §3.2) y junta,
 *    por tendencia, los items de practica de la matriz (K2 §2 a §4). Eso va en datos_calculados.
 *  - El asistente verifica las descripciones (baja a 2 un 3 sin ejemplo verificable), determina el nivel demostrado y confirma o
 *    descarta una incoherencia.
 *  - El codigo combina declarado y demostrado con la tabla fija (K2 §1.1) y asigna la marca. Si el asistente informa otro nivel
 *    final u otra marca, se guarda el del codigo y queda una alerta.
 *
 * Las valoraciones son de la plataforma, no de la persona: no van al libro de calificaciones y no las ven la persona ni el
 * equipo (0.1 §3.3).
 */
class m0_valoracion {

    /** @var string[] Las diez tendencias. */
    const TENDENCIAS = ['T1', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'T8', 'T9', 'T10'];

    /** @var array Momento de cada ficha: la ex ante es la linea base de ambos grupos (y, en el control, tambien el ex ante). */
    const MOMENTOS = [m0_fichas::EXANTE => 'linea_base', m0_fichas::DURANTE => 'durante', m0_fichas::EXPOST => 'ex_post'];

    /** @var string[] Marcas de la combinacion (prompt maestro, tarea 2). */
    const MARCAS = ['sobredeclaracion', 'subdeclaracion', 'incoherencia', 'ninguna'];

    /** @var array Items de declaracion por ficha y tendencia (K1 §3.1), con sus descripciones. */
    const DECLARACION = [
        m0_fichas::EXANTE => [
            'T1' => ['e1', 'e1_d'], 'T2' => ['e5', 'e5_d'], 'T3' => ['e2', 'e2_d', 'b1', 'b1_d'], 'T4' => ['e4', 'e4_d'],
            'T5' => ['c4', 'c4_d'], 'T6' => ['e6', 'e6_d'], 'T7' => ['d3', 'd3_v'], 'T8' => ['e7', 'e7_d'],
            'T9' => ['d1', 'd1_d'], 'T10' => ['d2_evid', 'd2_inst', 'd2_d'],
        ],
        m0_fichas::DURANTE => [
            'T1' => ['du_6_4_1', 'du_6_4_1_d'], 'T2' => ['du_6_4_8', 'du_6_4_8_v'], 'T3' => ['du_6_4_2', 'du_6_4_2_d'],
            'T4' => ['du_6_4_3', 'du_6_4_3_v'], 'T5' => ['du_6_4_5', 'du_6_4_5_v'], 'T6' => ['du_6_4_9', 'du_6_4_9_v'],
            'T7' => ['du_6_4_6', 'du_6_4_6_v'], 'T8' => ['du_6_4_10', 'du_6_4_10_v'], 'T9' => ['du_6_4_4', 'du_6_4_4_v'],
            'T10' => ['du_6_4_7', 'du_6_4_7_v'],
        ],
        m0_fichas::EXPOST => [
            'T1' => ['ep_4_t1_a', 'ep_4_t1_b', 'ep_4_t1_b_v'], 'T2' => ['ep_4_t2_a', 'ep_4_t2_b', 'ep_4_t2_b_v'],
            'T3' => ['ep_4_t3_a', 'ep_4_t3_b', 'ep_4_t3_b_v'], 'T4' => ['ep_4_t4_a', 'ep_4_t4_b', 'ep_4_t4_b_v'],
            'T5' => ['ep_4_t5_a', 'ep_4_t5_b', 'ep_4_t5_b_v'], 'T6' => ['ep_4_t6_a', 'ep_4_t6_b', 'ep_4_t6_b_v'],
            'T7' => ['ep_4_t7_a', 'ep_4_t7_b', 'ep_4_t7_b_v'], 'T8' => ['ep_4_t8_a', 'ep_4_t8_b', 'ep_4_t8_b_v'],
            'T9' => ['ep_4_t9_a', 'ep_4_t9_b', 'ep_4_t9_b_v'], 'T10' => ['ep_4_t10_a', 'ep_4_t10_b', 'ep_4_t10_b_v'],
        ],
    ];

    /** @var array Items de practica por ficha y tendencia, segun la matriz de articulacion (K2, secciones 2 a 4). */
    const PRACTICA = [
        m0_fichas::EXANTE => [
            'T1' => ['b_criterio', 'e1_d'], 'T2' => ['c1', 'c1_d'],
            'T3' => ['c2', 'c2_como', 'c2_evid', 'c2_d', 'c_momento', 'c_motivos', 'c1', 'c1_d'],
            'T4' => ['c3', 'c3_evid', 'c3_d', 'e4_d'], 'T5' => ['c3', 'c3_d', 'c4_d'], 'T6' => [],
            'T7' => ['d1_d', 'd3', 'd3_v'], 'T8' => [], 'T9' => ['d1', 'd1_d'],
            'T10' => ['b_criterio', 'b_tiempo', 'd2_evid', 'd2_inst', 'd2_d'],
        ],
        m0_fichas::DURANTE => [
            'T1' => ['du_2_criterios', 'du_4_1'], 'T2' => ['du_4_2', 'du_5_4', 'du_5_4_acc'],
            'T3' => ['du_3_1', 'du_3_1_sit', 'du_3_1_aj', 'du_3_1_d', 'du_3_2', 'du_3_2_sit', 'du_3_2_aj', 'du_3_2_v', 'du_3_3',
                'du_3_3_sit', 'du_3_3_aj', 'du_3_3_v', 'du_3_4', 'du_3_4_sit', 'du_3_4_aj', 'du_3_4_v', 'du_4_2', 'du_6_3'],
            'T4' => ['du_3_3', 'du_3_3_aj', 'du_3_3_v', 'du_6_2'], 'T5' => [], 'T6' => [], 'T7' => [], 'T8' => [],
            'T9' => ['du_3_3', 'du_3_3_aj', 'du_3_3_v', 'du_6_2'],
            'T10' => ['du_3_4', 'du_3_4_aj', 'du_3_4_v', 'du_4_1', 'du_6_2'],
        ],
        m0_fichas::EXPOST => [
            'T1' => ['ep_3_2', 'ep_3_2_v', 'ep_4_t1_a'], 'T2' => ['ep_2_5', 'ep_3_2', 'ep_3_2_v', 'ep_5_2'],
            'T3' => ['ep_1_3', 'ep_1_5', 'ep_2_2', 'ep_2_4', 'ep_2_4_v', 'ep_5_2'],
            'T4' => ['ep_3_1', 'ep_3_1_v', 'ep_3_3', 'ep_3_4', 'ep_5_2'], 'T5' => [], 'T6' => ['ep_5_2'],
            'T7' => ['ep_3_2', 'ep_3_2_v', 'ep_5_1', 'ep_5_2', 'ep_4_t7_a'], 'T8' => [],
            'T9' => ['ep_5_1', 'ep_2_3', 'ep_2_3_v', 'ep_5_2'],
            'T10' => ['ep_2_1', 'ep_2_2', 'ep_2_4', 'ep_2_4_v', 'ep_5_1', 'ep_5_2'],
        ],
    ];

    /**
     * @var array Tendencias cuyo nivel 3 sale solo de la declaracion (sin items de practica para el nivel 3: K2, «se mantiene la
     * regla de conversion vigente» o «solo por declaracion documentada»). Su nivel final es el declarado, sin el tope de 2.
     */
    const SOLO_DECLARACION = [
        m0_fichas::EXANTE => ['T6', 'T8'],
        m0_fichas::DURANTE => ['T5', 'T6', 'T7', 'T8'],
        m0_fichas::EXPOST => ['T5', 'T6', 'T8'],
    ];

    /**
     * Nivel declarado del sistema: la conversion de las opciones cerradas (K1 §3.2). La tercera opcion da 3 «solo si la
     * descripcion da un ejemplo verificable»: eso lo verifica el asistente, que puede bajarlo a 2. null si no hay respuesta o
     * si es «Otras» (la codifica el asistente).
     *
     * @param string $ficha
     * @param string $tendencia
     * @param array $d Respuestas de la ficha.
     * @return int|null
     */
    public static function declared(string $ficha, string $tendencia, array $d): ?int {
        $una = static function(string $id) use ($d): ?int {
            $v = (string) ($d[$id] ?? '');
            return in_array($v, ['1', '2', '3'], true) ? (int) $v : null;
        };
        if ($ficha === m0_fichas::EXANTE) {
            switch ($tendencia) {
                case 'T3':
                    // Con mas de un item de declaracion se usa el nivel mas alto (K1 §3.1).
                    $niveles = array_filter([$una('e2'), $una('b1')], static function($n) {
                        return $n !== null;
                    });
                    return $niveles ? max($niveles) : null;
                case 'T5':
                    // C4 va de la presencia a la ausencia: se convierte por su sentido, no por su posicion.
                    return ['no' => 1, 'parcial' => 2, 'si' => 3][(string) ($d['c4'] ?? '')] ?? null;
                case 'T7':
                    $d3 = array_map('strval', (array) ($d['d3'] ?? []));
                    if (!$d3) {
                        return null;
                    }
                    if (array_intersect($d3, ['lms', 'software', 'organismo'])) {
                        return 3;
                    }
                    return array_intersect($d3, ['audiovisual', 'guias']) ? 2 : 1;
                case 'T9':
                    $d1 = (string) ($d['d1'] ?? '');
                    if ($d1 === '') {
                        return null;
                    }
                    return $d1 === 'expositiva' ? 1 : (in_array($d1, ['demostracion', 'mixta'], true) ? 2 : 3);
                case 'T10':
                    $evid = (string) ($d['d2_evid'] ?? '');
                    if ($evid === '') {
                        return null;
                    }
                    // Desempeno observado o producto con rubrica, lista de cotejo o pauta -> 3; desempeno o producto sin
                    // instrumento estructurado -> 2; lo demas (informe o presentacion sin instrumento estructurado) -> 1.
                    $estructurado = (bool) array_intersect(array_map('strval', (array) ($d['d2_inst'] ?? [])),
                        ['rubrica', 'cotejo', 'observacion']);
                    if ($estructurado) {
                        return 3;
                    }
                    return in_array($evid, ['producto', 'desempeno'], true) ? 2 : 1;
            }
            $id = ['T1' => 'e1', 'T2' => 'e5', 'T4' => 'e4', 'T6' => 'e6', 'T8' => 'e7'][$tendencia] ?? '';
            return $id !== '' ? $una($id) : null;
        }
        if ($ficha === m0_fichas::DURANTE) {
            return $una((string) (self::DECLARACION[$ficha][$tendencia][0] ?? ''));
        }
        if ($ficha === m0_fichas::EXPOST) {
            $n = substr($tendencia, 1);
            $a = array_map('strval', (array) ($d['ep_4_t' . $n . '_a'] ?? []));
            if (!$a) {
                return null;
            }
            if ($a === ['no']) {
                return 1;
            }
            return (string) ($d['ep_4_t' . $n . '_b'] ?? '') === 'documentada' ? 3 : 2;
        }
        return null;
    }

    /**
     * datos_calculados de la tarea 2: por tendencia, el nivel declarado del sistema y los items de declaracion y de practica
     * (con su respuesta) que la matriz asocia (K2 §1.2, paso 1).
     *
     * @param string $ficha
     * @param array $def Definicion de la ficha (codigos de item).
     * @param array $datos Respuestas aceptadas.
     * @param array $items De m0_ficha::items(): solo lo visible y no privado.
     * @return array
     */
    public static function calculated(string $ficha, array $def, array $datos, array $items): array {
        $campos = m0_ficha::fields($def);
        $respuesta = [];
        foreach ($items as $it) {
            $respuesta[(string) $it['item']] = (string) $it['respuesta'];
        }
        $lista = static function(array $ids) use ($campos, $respuesta): array {
            $salida = [];
            foreach ($ids as $id) {
                $cod = (string) ($campos[$id]['cod'] ?? '');
                if ($cod !== '' && array_key_exists($cod, $respuesta)) {
                    $salida[] = ['item' => $cod, 'respuesta' => $respuesta[$cod]];
                }
            }
            return $salida;
        };
        $tendencias = [];
        foreach (self::TENDENCIAS as $t) {
            $tendencias[] = ['tendencia' => $t,
                'declaracion' => ['nivel_sistema' => self::declared($ficha, $t, $datos),
                    'items' => $lista(self::DECLARACION[$ficha][$t] ?? [])],
                'practica' => $lista(self::PRACTICA[$ficha][$t] ?? []),
                'nivel_3_solo_por_declaracion' => in_array($t, self::SOLO_DECLARACION[$ficha] ?? [], true)];
        }
        return ['momento' => self::MOMENTOS[$ficha] ?? '', 'tendencias' => $tendencias];
    }

    /**
     * Nivel final y marca con la tabla fija de combinaciones (K2 §1.1; K1 §3.4). Sin practica para el nivel 3, el final es el
     * declarado (o el demostrado, si la practica sostiene un nivel mayor).
     *
     * @param int $declarado Nivel declarado (ya verificado por el asistente).
     * @param int|null $demostrado
     * @param bool $solodeclaracion
     * @param string $incoherencia confirmada, descartada o no_aplica.
     * @return array [final, marca]
     */
    public static function combine(int $declarado, ?int $demostrado, bool $solodeclaracion, string $incoherencia): array {
        $dem = $demostrado ?? 1;
        if ($solodeclaracion) {
            return [max($declarado, $dem), $dem > $declarado ? 'subdeclaracion' : 'ninguna'];
        }
        if ($declarado === 1 && $dem === 3) {
            return [3, 'incoherencia'];
        }
        $final = max(min($declarado, 2), $dem);
        if ($declarado === 3 && $dem < 3) {
            return [$final, 'sobredeclaracion'];
        }
        return [$final, $dem > $declarado ? 'subdeclaracion' : 'ninguna'];
    }

    /**
     * Valida la salida de la tarea 2 contra su esquema y aplica la combinacion fija. Funcion pura.
     *
     * Rechaza (cuenta como falla y se reintenta): otra ficha u otro momento, tendencias que faltan o se repiten, niveles fuera
     * de 1 a 3, un declarado mayor que el del sistema (el asistente solo puede bajar un 3 sin ejemplo verificable), una
     * incoherencia descartada que deja el demostrado en 3, y enumeraciones invalidas.
     *
     * @param array $r Registro del modelo (encabezado ya validado, estado_registro ok).
     * @param string $ficha
     * @param array $calculados De calculated().
     * @return array ['error' => motivo] o ['filas' => por tendencia, 'alertas' => string[]].
     */
    public static function validate_t2(array $r, string $ficha, array $calculados): array {
        if ((string) ($r['ficha'] ?? '') !== $ficha) {
            return ['error' => 'ficha distinta'];
        }
        if ((string) ($r['momento'] ?? '') !== (string) $calculados['momento']) {
            return ['error' => 'momento distinto'];
        }
        $sistema = [];
        $solo = [];
        foreach ($calculados['tendencias'] as $c) {
            $sistema[$c['tendencia']] = $c['declaracion']['nivel_sistema'];
            $solo[$c['tendencia']] = (bool) $c['nivel_3_solo_por_declaracion'];
        }
        $nivel = static function($v): ?int {
            return (is_int($v) || (is_string($v) && ctype_digit($v))) && (int) $v >= 1 && (int) $v <= 3 ? (int) $v : null;
        };
        $filas = [];
        $alertas = [];
        foreach ((array) ($r['tendencias'] ?? []) as $t) {
            $nombre = (string) ($t['tendencia'] ?? '');
            if (!in_array($nombre, self::TENDENCIAS, true) || isset($filas[$nombre])) {
                return ['error' => 'tendencia inválida o repetida: ' . $nombre];
            }
            $decl = $nivel($t['declarado']['nivel'] ?? null);
            $demcrudo = $t['demostrado']['nivel'] ?? null;
            $dem = $demcrudo === null ? null : $nivel($demcrudo);
            $final = $nivel($t['nivel_final'] ?? null);
            $marca = (string) ($t['marca'] ?? '');
            $incoh = (string) ($t['incoherencia'] ?? 'no_aplica');
            if ($decl === null || ($demcrudo !== null && $dem === null) || $final === null) {
                return ['error' => $nombre . ': nivel fuera de 1 a 3'];
            }
            if (!in_array($marca, self::MARCAS, true) || !in_array($incoh, ['confirmada', 'descartada', 'no_aplica'], true)) {
                return ['error' => $nombre . ': marca o incoherencia inválida'];
            }
            if ($sistema[$nombre] !== null && $decl > $sistema[$nombre]) {
                return ['error' => $nombre . ': el declarado supera al del sistema'];
            }
            if ($decl === 1 && $dem === 3 && $incoh !== 'confirmada') {
                return ['error' => $nombre . ': incoherencia descartada con demostrado 3'];
            }
            if ($dem === null && !$solo[$nombre]) {
                $dem = 1;
            }
            [$finalcod, $marcacod] = self::combine($decl, $dem, $solo[$nombre], $incoh);
            $alerta = null;
            if ($finalcod !== $final || $marcacod !== $marca) {
                $alerta = 'El asistente informó nivel ' . $final . ' (' . $marca . '); se registra ' . $finalcod . ' (' . $marcacod
                    . '), según la tabla de combinaciones.';
                $alertas[] = $nombre . ': ' . $alerta;
            }
            $limite = (array) ($t['caso_limite'] ?? []);
            $filas[$nombre] = ['tendencia' => $nombre, 'nivelsistema' => $sistema[$nombre], 'declarado' => $decl, 'demostrado' => $dem,
                'final' => $finalcod, 'marca' => $marcacod, 'incoherencia' => $incoh, 'casolimite' => !empty($limite['es']) ? 1 : 0,
                'duda' => \core_text::substr(trim((string) ($limite['duda'] ?? '')), 0, 1000),
                'itemsdecl' => array_values(array_map('strval', (array) ($t['declarado']['items'] ?? []))),
                'itemsdem' => array_values(array_map('strval', (array) ($t['demostrado']['items'] ?? []))),
                'fragmentos' => ['declarado' => (string) ($t['declarado']['fragmento'] ?? ''),
                    'demostrado' => array_values((array) ($t['demostrado']['fragmentos'] ?? []))], 'alerta' => $alerta];
        }
        $faltan = array_diff(self::TENDENCIAS, array_keys($filas));
        if ($faltan) {
            return ['error' => 'faltan tendencias: ' . implode(', ', $faltan)];
        }
        return ['filas' => array_values($filas), 'alertas' => $alertas];
    }
}
