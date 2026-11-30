<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema», pestana 3, etapa 4: el quiz formativo de cada unidad (documento 2.9, seccion 5).
 *
 * Opcion A de la Especificacion TI, seccion 7.1 (la que recomienda el cliente): el asistente genera para cada persona diez items
 * contextualizados, en JSON; la pagina los muestra como quiz interactivo con realimentacion inmediata por alternativa y registra
 * cada intento (local_chatbot_nucleo_intento). El primer intento es el que cuenta: completa la unidad y su resultado por criterio
 * alimenta el PDP (documento 5, seccion 2.1) y el tablero. Sin calificacion e intentos ilimitados. El archivo GIFT (documento 2.9,
 * 5.3) lo arma el codigo desde el mismo JSON, como descarga opcional.
 *
 * Lo que es regla fija lo hace el codigo, no el modelo: el orden de los items (cada posicion conserva su criterio y su tipo,
 * nucleo_unidades 'quiz'), la distribucion de la clave (cada letra correcta dos o tres veces), los controles de calidad del
 * documento 2.9 (5.2 y 7.7) y la correccion. Las funciones puras las ejercita cli/verificar_nucleo_quiz.php.
 */
class nucleo_quiz {

    /** @var int Items del quiz: cinco conceptuales (1 a 5) y cinco minicasos (6 a 10). */
    const ITEMS = 10;

    /** @var int Ultimo item conceptual. */
    const ULTIMO_CONCEPTUAL = 5;

    /** @var string[] Letras de las alternativas. */
    const LETRAS = ['a', 'b', 'c', 'd'];

    /** @var float La correcta es «la mas larga» si supera en este factor a la mas larga de las demas (documento 2.9, 5.2). */
    const TOLERANCIA_LARGA = 1.15;

    /** @var string[] Terminos absolutos que las alternativas no deben usar (documento 2.9, 5.2). */
    const ABSOLUTOS = ['siempre', 'nunca', 'jamás', 'únicamente', 'exclusivamente', 'en ningún caso', 'en todos los casos'];

    /** @var string[] Controles que piden generar el quiz de nuevo (una vez) si no se cumplen. */
    const REINTENTAN = ['estructura', 'cobertura', 'larga', 'diversidad', 'clave'];

    /**
     * Criterio y tipo de cada posicion del quiz de una unidad (matriz de consistencia, seccion 6.1). Funcion pura.
     *
     * @param int $unidad
     * @return array n => ['criterio' => '1.1', 'tipo' => 'conceptual'|'minicaso'].
     */
    public static function layout(int $unidad): array {
        $salida = [];
        foreach ((array) (nucleo_unidades::UNIDADES[$unidad]['quiz'] ?? []) as $criterio => $numeros) {
            foreach ($numeros as $n) {
                $salida[(int) $n] = ['criterio' => (string) $criterio, 'tipo' => $n <= self::ULTIMO_CONCEPTUAL ? 'conceptual' : 'minicaso'];
            }
        }
        ksort($salida);
        return $salida;
    }

    /**
     * La tabla de posiciones en texto, para el pedido. Funcion pura.
     *
     * @param int $unidad
     * @return string
     */
    public static function layout_text(int $unidad): string {
        $lineas = [];
        foreach (self::layout($unidad) as $n => $x) {
            $lineas[] = '- Ítem ' . $n . ': criterio ' . $x['criterio'] . ', ' . ($x['tipo'] === 'conceptual' ? 'conceptual' : 'minicaso de transferencia');
        }
        return implode("\n", $lineas);
    }

    /**
     * Lee la respuesta del modelo. Acepta alternativas y realimentacion como objeto (a a d) o como lista de cuatro. Funcion pura.
     *
     * @param string|null $texto
     * @return array|null ['items' => item[] en el orden recibido, 'regla' => string|null] o null si no es un quiz.
     */
    public static function parse(?string $texto): ?array {
        $json = exante::decode_json($texto);
        if (!is_array($json) || !is_array($json['items'] ?? null)) {
            return null;
        }
        $txt = static function($v, int $largo): string {
            return \core_text::substr(trim(preg_replace('/\s+/u', ' ', (string) (is_scalar($v) ? $v : ''))), 0, $largo);
        };
        $porletra = static function($v) use ($txt): array {
            $salida = [];
            $v = is_array($v) ? $v : [];
            $lista = array_values($v) === $v;
            foreach (self::LETRAS as $i => $l) {
                $x = $lista ? ($v[$i] ?? '') : ($v[$l] ?? $v[strtoupper($l)] ?? '');
                $salida[$l] = $txt($x, 1500);
            }
            return $salida;
        };
        $items = [];
        foreach (array_values($json['items']) as $i => $x) {
            if (!is_array($x)) {
                continue;
            }
            preg_match('/\d\.\d/', (string) (is_scalar($x['criterio'] ?? null) ? $x['criterio'] : ''), $m);
            preg_match('/[a-d]/', strtolower(trim((string) (is_scalar($x['correcta'] ?? null) ? $x['correcta'] : ''))), $l);
            $items[] = [
                'n' => $i + 1,
                'criterio' => $m[0] ?? '',
                'tipo' => stripos((string) (is_scalar($x['tipo'] ?? null) ? $x['tipo'] : ''), 'mini') !== false ? 'minicaso' : 'conceptual',
                'enunciado' => $txt($x['enunciado'] ?? '', 3000),
                'alternativas' => $porletra($x['alternativas'] ?? []),
                'correcta' => $l[0] ?? '',
                'realimentacion' => $porletra($x['realimentacion'] ?? $x['retroalimentacion'] ?? []),
                'diversidad' => !empty($x['diversidad']),
            ];
        }
        $regla = $txt($json['regla'] ?? '', 500);
        return ['items' => $items, 'regla' => $regla !== '' ? $regla : null];
    }

    /**
     * Si un item esta completo: enunciado, cuatro alternativas, letra correcta y realimentacion de cada alternativa. Funcion pura.
     *
     * @param array $item
     * @return bool
     */
    public static function complete(array $item): bool {
        if (trim((string) ($item['enunciado'] ?? '')) === '' || !in_array($item['correcta'] ?? '', self::LETRAS, true)) {
            return false;
        }
        foreach (self::LETRAS as $l) {
            if (trim((string) ($item['alternativas'][$l] ?? '')) === '' || trim((string) ($item['realimentacion'][$l] ?? '')) === '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Ordena los items en sus posiciones: si el modelo entrego los diez con la cobertura de la unidad pero en otro orden, cada
     * uno pasa a la posicion de su criterio y su tipo, conservando el orden relativo. Si la cobertura no calza, quedan como
     * vinieron. Numera de 1 a 10. Funcion pura.
     *
     * @param array $items
     * @param int $unidad
     * @return array
     */
    public static function arrange(array $items, int $unidad): array {
        $items = array_values($items);
        $plan = self::layout($unidad);
        $clave = static function(array $x): string {
            return $x['criterio'] . '|' . $x['tipo'];
        };
        $pedido = array_count_values(array_map($clave, $plan));
        $recibido = array_count_values(array_map($clave, $items));
        ksort($pedido);
        ksort($recibido);
        if (count($items) === self::ITEMS && $pedido === $recibido) {
            $usados = [];
            $orden = [];
            foreach ($plan as $n => $x) {
                foreach ($items as $i => $it) {
                    if (!isset($usados[$i]) && $clave($it) === $clave($x)) {
                        $usados[$i] = true;
                        $orden[] = $it;
                        break;
                    }
                }
            }
            $items = $orden;
        }
        foreach ($items as $i => $it) {
            $items[$i]['n'] = $i + 1;
        }
        return $items;
    }

    /**
     * Si los textos de un item nombran letras de alternativas («la alternativa b», «c)», «la b y la d»): entonces no se puede
     * cambiar el orden de sus alternativas. Funcion pura.
     *
     * @param array $item
     * @return bool
     */
    public static function letters_referenced(array $item): bool {
        $textos = array_merge([(string) ($item['enunciado'] ?? '')], array_values((array) ($item['alternativas'] ?? [])),
            array_values((array) ($item['realimentacion'] ?? [])));
        // «a» tambien es preposicion: «una alternativa a la clase» no nombra una letra.
        $noarticulo = '(?![\p{L}\d])(?!\s+(?:la|las|los|el|un|una|unos|unas|su|sus|que|este|esta|estos|estas|cada|partir)(?![\p{L}]))';
        foreach ($textos as $t) {
            if (preg_match('/(?<![\p{L}])(?:alternativas?|opci[oó]n(?:es)?|letras?)\s+\(?[a-d]\)?' . $noarticulo . '/iu', $t)
                    || preg_match('/(?<![\p{L}\d])\(?[a-d]\)(?![\p{L}])/u', $t)
                    || preg_match('/(?<![\p{L}])las?\s+[a-d]' . $noarticulo . '/u', $t)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Cuantas veces es correcta cada letra. Funcion pura.
     *
     * @param array $items
     * @return array letra => veces.
     */
    public static function key_counts(array $items): array {
        $cuenta = array_fill_keys(self::LETRAS, 0);
        foreach ($items as $it) {
            if (isset($cuenta[$it['correcta'] ?? ''])) {
                $cuenta[$it['correcta']]++;
            }
        }
        return $cuenta;
    }

    /**
     * Distribuye la clave (documento 2.9, 5.2: cada letra correcta dos o tres veces) intercambiando, en los items necesarios, la
     * alternativa correcta con la de la letra que falta, junto con su realimentacion. No toca los items cuyos textos nombran
     * letras (letters_referenced()). Funcion pura.
     *
     * @param array $items Diez items completos.
     * @return array
     */
    public static function balance_key(array $items): array {
        if (count($items) !== self::ITEMS) {
            return $items;
        }
        for ($vuelta = 0; $vuelta < self::ITEMS * 2; $vuelta++) {
            $cuenta = self::key_counts($items);
            if (max($cuenta) - min($cuenta) <= 1) {
                break;
            }
            $sobra = array_search(max($cuenta), $cuenta, true);
            $falta = array_search(min($cuenta), $cuenta, true);
            $elegido = null;
            foreach (array_reverse(array_keys($items)) as $i) {
                if ($items[$i]['correcta'] === $sobra && !self::letters_referenced($items[$i])) {
                    $elegido = $i;
                    break;
                }
            }
            if ($elegido === null) {
                break;
            }
            foreach (['alternativas', 'realimentacion'] as $campo) {
                [$items[$elegido][$campo][$sobra], $items[$elegido][$campo][$falta]]
                    = [$items[$elegido][$campo][$falta], $items[$elegido][$campo][$sobra]];
            }
            $items[$elegido]['correcta'] = $falta;
        }
        return $items;
    }

    /**
     * Controles de calidad del quiz (documento 2.9, secciones 5.1, 5.2 y 7.7). Funcion pura.
     *
     * @param array $items Ordenados (arrange()).
     * @param int $unidad
     * @return array codigo => items afectados (lista vacia si el control es del quiz completo): estructura, cobertura, clave,
     *         larga, diversidad y absolutos.
     */
    public static function issues(array $items, int $unidad): array {
        $salida = [];
        $incompletos = [];
        foreach ($items as $it) {
            if (!self::complete($it)) {
                $incompletos[] = (int) $it['n'];
            }
        }
        if (count($items) !== self::ITEMS || $incompletos) {
            $salida['estructura'] = $incompletos;
        }
        if (count($items) === self::ITEMS) {
            $plan = self::layout($unidad);
            $mal = [];
            foreach ($items as $it) {
                $x = $plan[(int) $it['n']] ?? null;
                if (!$x || $x['criterio'] !== $it['criterio'] || $x['tipo'] !== $it['tipo']) {
                    $mal[] = (int) $it['n'];
                }
            }
            if ($mal) {
                $salida['cobertura'] = $mal;
            }
            $cuenta = self::key_counts($items);
            if (min($cuenta) < 2 || max($cuenta) > 3) {
                $salida['clave'] = [];
            }
        }
        $largas = [];
        $absolutos = [];
        $patron = '/(?<![\p{L}])(?:' . implode('|', array_map(static function($t) {
            return preg_quote($t, '/');
        }, self::ABSOLUTOS)) . ')(?![\p{L}])/iu';
        foreach ($items as $it) {
            if (!self::complete($it)) {
                continue;
            }
            $largo = array_map(static function($t) {
                return \core_text::strlen((string) $t);
            }, $it['alternativas']);
            $correcta = $largo[$it['correcta']];
            unset($largo[$it['correcta']]);
            if ($correcta > self::TOLERANCIA_LARGA * max($largo)) {
                $largas[] = (int) $it['n'];
            }
            foreach ($it['alternativas'] as $t) {
                if (preg_match($patron, (string) $t)) {
                    $absolutos[] = (int) $it['n'];
                    break;
                }
            }
        }
        if ($largas) {
            $salida['larga'] = $largas;
        }
        $minicasos = array_filter($items, static function($it) {
            return ($it['tipo'] ?? '') === 'minicaso';
        });
        if ($minicasos && !array_filter($minicasos, static function($it) {
            return !empty($it['diversidad']);
        })) {
            $salida['diversidad'] = [];
        }
        if ($absolutos) {
            $salida['absolutos'] = $absolutos;
        }
        return $salida;
    }

    /**
     * Lee y revisa una respuesta del modelo: la ordena, distribuye la clave y aplica los controles. Funcion pura.
     *
     * @param string|null $texto
     * @param int $unidad
     * @return array|null ['items', 'regla', 'problemas' => issues()] o null si no es un quiz.
     */
    public static function review(?string $texto, int $unidad): ?array {
        $q = self::parse($texto);
        if ($q === null) {
            return null;
        }
        $items = self::balance_key(self::arrange($q['items'], $unidad));
        return ['items' => $items, 'regla' => $q['regla'], 'problemas' => self::issues($items, $unidad)];
    }

    /**
     * Entre la primera version y la corregida, la que se publica: la corregida si se puede usar y no tiene mas problemas de los
     * que piden corregir; si no, la primera. Null si ninguna se puede usar (sin diez items completos). Funcion pura.
     *
     * @param array|null $primera De review().
     * @param array|null $segunda De review(), o null si no hubo segunda o fallo.
     * @return array|null
     */
    public static function better(?array $primera, ?array $segunda): ?array {
        $usable = static function(?array $q): bool {
            return $q !== null && !isset($q['problemas']['estructura']);
        };
        $graves = static function(array $q): int {
            return count(array_intersect(array_keys($q['problemas']), self::REINTENTAN));
        };
        if (!$usable($segunda)) {
            return $usable($primera) ? $primera : null;
        }
        if (!$usable($primera)) {
            return $segunda;
        }
        return $graves($segunda) <= $graves($primera) ? $segunda : $primera;
    }

    /**
     * Lo que se le pide corregir al modelo cuando el quiz no cumple los controles (una sola vez). Funcion pura.
     *
     * @param array $problemas De issues().
     * @return string '' si no hay que pedir otra version.
     */
    public static function corrections_text(array $problemas): string {
        if (!array_intersect(array_keys($problemas), self::REINTENTAN)) {
            return '';
        }
        $textos = [
            'estructura' => 'Entregue exactamente diez ítems completos: enunciado, cuatro alternativas (a a d), la letra correcta y una '
                . 'realimentación para cada alternativa.',
            'cobertura' => 'Respete la tabla «ÍTEMS DEL QUIZ»: el criterio y el tipo de cada ítem (3, 4 y 3 ítems por criterio; los '
                . 'ítems 1 a 5 conceptuales y los 6 a 10 minicasos).',
            'clave' => 'Distribuya la clave: cada letra debe ser la correcta dos o tres veces.',
            'larga' => 'La alternativa correcta es claramente la más larga en los ítems %s: iguale la extensión y el detalle de las '
                . 'cuatro alternativas.',
            'diversidad' => 'Al menos un minicaso debe incluir una condición de diversidad del grupo (P7), marcado con "diversidad": true.',
            'absolutos' => 'Quite los términos absolutos (siempre, nunca, únicamente…) de las alternativas de los ítems %s.',
        ];
        $lineas = [];
        foreach ($textos as $k => $t) {
            if (isset($problemas[$k])) {
                $lineas[] = '- ' . sprintf($t, implode(', ', $problemas[$k]));
            }
        }
        return implode("\n", $lineas);
    }

    /**
     * Las respuestas que faltan. Funcion pura.
     *
     * @param array $items
     * @param array $respuestas n => letra.
     * @return int[]
     */
    public static function missing_answers(array $items, array $respuestas): array {
        $faltan = [];
        foreach ($items as $it) {
            if (!in_array($respuestas[(int) $it['n']] ?? '', self::LETRAS, true)) {
                $faltan[] = (int) $it['n'];
            }
        }
        return $faltan;
    }

    /**
     * Corrige un intento: correctas, resultado por criterio (brecha si la mitad o mas de sus items quedaron incorrectos,
     * documento 5, seccion 2.1) y el detalle por item. Funcion pura.
     *
     * @param array $items
     * @param array $respuestas n => letra.
     * @return array ['correctas' => int, 'total' => int, 'porcriterio' => [criterio => ['total', 'incorrectas' => int[], 'brecha']],
     *         'detalle' => [n => ['criterio', 'elegida', 'correcta']]].
     */
    public static function grade(array $items, array $respuestas): array {
        $correctas = 0;
        $porcriterio = [];
        $detalle = [];
        foreach ($items as $it) {
            $n = (int) $it['n'];
            $c = (string) $it['criterio'];
            $elegida = (string) ($respuestas[$n] ?? '');
            $bien = $elegida === $it['correcta'];
            $correctas += $bien ? 1 : 0;
            $porcriterio[$c] = $porcriterio[$c] ?? ['total' => 0, 'incorrectas' => [], 'brecha' => false];
            $porcriterio[$c]['total']++;
            if (!$bien) {
                $porcriterio[$c]['incorrectas'][] = $n;
            }
            $detalle[$n] = ['criterio' => $c, 'elegida' => $elegida, 'correcta' => (string) $it['correcta']];
        }
        foreach ($porcriterio as $c => $x) {
            $porcriterio[$c]['brecha'] = $x['total'] > 0 && count($x['incorrectas']) * 2 >= $x['total'];
        }
        ksort($porcriterio);
        return ['correctas' => $correctas, 'total' => count($items), 'porcriterio' => $porcriterio, 'detalle' => $detalle];
    }

    /**
     * Escapa un texto para GIFT: los caracteres de control llevan barra invertida y el texto va en una sola linea. Funcion pura.
     *
     * @param string $texto
     * @return string
     */
    public static function gift_escape(string $texto): string {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        return addcslashes($texto, '\\~=#{}:');
    }

    /**
     * El quiz en formato GIFT, para importarlo al banco de preguntas de Moodle (documento 2.9, 5.3): una categoria por unidad
     * y cada pregunta con su codigo, su unidad y su criterio como etiquetas, opcion multiple con una respuesta correcta y
     * realimentacion por alternativa. Funcion pura.
     *
     * @param array $items
     * @param int $unidad
     * @return string
     */
    public static function gift(array $items, int $unidad): string {
        $lineas = ['// Módulo 1 «Núcleo del Ecosistema» · Unidad ' . $unidad . ' · Quiz formativo (documento 2.9, sección 5).',
            '// Opción múltiple con una respuesta correcta y realimentación por alternativa; formativo, sin peso de aprobación.', '',
            '$CATEGORY: $course$/top/Módulo 1 Núcleo/Unidad ' . $unidad, ''];
        foreach ($items as $it) {
            $codigo = sprintf('M1N-U%d-P%02d', $unidad, (int) $it['n']);
            $lineas[] = '// [id:' . $codigo . '] [tag:Unidad' . $unidad . '] [tag:Criterio' . $it['criterio'] . ']';
            $lineas[] = '::' . self::gift_escape($codigo . ' · Criterio ' . $it['criterio']) . '::' . self::gift_escape((string) $it['enunciado']) . ' {';
            foreach (self::LETRAS as $l) {
                $lineas[] = ($l === $it['correcta'] ? '=' : '~') . self::gift_escape((string) $it['alternativas'][$l]) . '#'
                    . self::gift_escape((string) $it['realimentacion'][$l]);
            }
            $lineas[] = '}';
            $lineas[] = '';
        }
        return implode("\n", $lineas);
    }

    /**
     * El quiz como texto, sin la clave: la version vigente que se manda en un ajuste lleva tambien la clave y la realimentacion
     * (json()). Esta es la que se guarda como contenido de la pagina. Funcion pura.
     *
     * @param array $items
     * @return string HTML.
     */
    public static function html(array $items): string {
        $e = static function(string $t): string {
            return htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        };
        $html = '<ol>';
        foreach ($items as $it) {
            $html .= '<li><p><em>Criterio ' . $e((string) $it['criterio']) . '</em> · ' . $e((string) $it['enunciado']) . '</p><ul>';
            foreach (self::LETRAS as $l) {
                $html .= '<li>' . $l . ') ' . $e((string) ($it['alternativas'][$l] ?? '')) . '</li>';
            }
            $html .= '</ul></li>';
        }
        return $html . '</ol>';
    }

    /**
     * El quiz en el JSON que entrega el asistente (para el ajuste y la correccion). Funcion pura.
     *
     * @param array $items
     * @return string
     */
    public static function json(array $items): string {
        return (string) json_encode(['items' => array_map(static function($it) {
            return ['n' => (int) $it['n'], 'criterio' => $it['criterio'], 'tipo' => $it['tipo'], 'enunciado' => $it['enunciado'],
                'alternativas' => $it['alternativas'], 'correcta' => $it['correcta'], 'realimentacion' => $it['realimentacion'],
                'diversidad' => (bool) $it['diversidad']];
        }, array_values($items))], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Los items vigentes de una pagina del quiz (estructurado).
     *
     * @param \stdClass $fila Pagina uXe4.
     * @return array
     */
    public static function items(\stdClass $fila): array {
        return array_values((array) (((array) json_decode((string) ($fila->estructurado ?? ''), true))['items'] ?? []));
    }

    /**
     * Los intentos de un quiz, en orden.
     *
     * @param int $paginaid
     * @return \stdClass[] Con respuestasdata y porcriteriodata decodificados.
     */
    public static function attempts(int $paginaid): array {
        global $DB;
        $salida = [];
        foreach ($DB->get_records('local_chatbot_nucleo_intento', ['paginaid' => $paginaid], 'numero') as $r) {
            $r->respuestasdata = (array) json_decode((string) $r->respuestas, true);
            $r->porcriteriodata = (array) json_decode((string) $r->porcriterio, true);
            $salida[] = $r;
        }
        return $salida;
    }

    /**
     * Registra un intento. El primero completa la unidad (ruta_nucleo::state()) y deja la etapa 4 confirmada.
     *
     * @param int $paginaid
     * @param int $userid
     * @param array $respuestas n => letra.
     * @return \stdClass|null El intento, o null si la pagina no es un quiz listo de la persona o faltan respuestas.
     */
    public static function submit(int $paginaid, int $userid, array $respuestas): ?\stdClass {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $paginaid, 'userid' => $userid]);
        if (!$fila || !preg_match('/^u([1-4])e4$/', (string) $fila->tipo, $m) || $fila->generacion !== nucleo_asistente::LISTO) {
            return null;
        }
        $items = self::items($fila);
        if (count($items) !== self::ITEMS || self::missing_answers($items, $respuestas)) {
            return null;
        }
        $r = self::grade($items, $respuestas);
        $intento = (object) ['paginaid' => $paginaid, 'userid' => $userid, 'courseid' => (int) $fila->courseid, 'unidad' => (int) $m[1],
            'correctas' => $r['correctas'], 'respuestas' => json_encode(['version' => (int) $fila->version, 'items' => $r['detalle']],
            JSON_UNESCAPED_UNICODE), 'porcriterio' => json_encode($r['porcriterio'], JSON_UNESCAPED_UNICODE), 'timecreated' => time()];
        // Dos envios a la vez chocan con el indice unico (paginaid, numero): se toma el numero siguiente una vez mas.
        for ($vuelta = 0; $vuelta < 2; $vuelta++) {
            $intento->numero = (int) $DB->get_field_sql('SELECT COALESCE(MAX(numero), 0) FROM {local_chatbot_nucleo_intento} '
                . 'WHERE paginaid = ?', [$paginaid]) + 1;
            try {
                $intento->id = $DB->insert_record('local_chatbot_nucleo_intento', $intento);
                break;
            } catch (\dml_write_exception $e) {
                if ($vuelta === 1) {
                    throw $e;
                }
            }
        }
        if ((int) $intento->numero === 1) {
            $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $paginaid, 'estado' => nucleo::ACEPTADO,
                'timeaccepted' => time(), 'timemodified' => time()]);
        }
        return $intento;
    }
}
