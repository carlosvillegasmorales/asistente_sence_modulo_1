<?php
/**
 * Verifica el quiz formativo de cada unidad del Modulo 1 «Nucleo del Ecosistema» (pestana 3, etapa 4; documento 2.9, seccion 5;
 * Especificacion TI, 7.1, opcion A): la lectura del JSON del asistente, el orden de los items por criterio y tipo, la clave
 * distribuida, los controles de calidad, la version corregida, la correccion de un intento (brecha si la mitad o mas de los items
 * de un criterio quedan incorrectos, documento 5, 2.1), el GIFT, el pedido de la etapa 4, la apertura de la etapa y el indicador
 * «errores recurrentes por item» del tablero. Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_quiz.php
 */

require_once(__DIR__ . '/_puro.php');
require_once(__DIR__ . '/../classes/guardrails.php');
require_once(__DIR__ . '/../classes/exante.php');
require_once(__DIR__ . '/../classes/ux.php');
require_once(__DIR__ . '/../classes/kb_router.php');
require_once(__DIR__ . '/../classes/nucleo.php');
require_once(__DIR__ . '/../classes/nucleo_perfil.php');
require_once(__DIR__ . '/../classes/nucleo_instrumento.php');
require_once(__DIR__ . '/../classes/nucleo_diagnostico.php');
require_once(__DIR__ . '/../classes/nucleo_unidades.php');
require_once(__DIR__ . '/../classes/nucleo_prompt.php');
require_once(__DIR__ . '/../classes/ruta_nucleo.php');
require_once(__DIR__ . '/../classes/nucleo_asistente.php');
require_once(__DIR__ . '/../classes/nucleo_pdp.php');
require_once(__DIR__ . '/../classes/nucleo_proyecto_doc.php');
require_once(__DIR__ . '/../classes/nucleo_proyecto.php');
require_once(__DIR__ . '/../classes/nucleo_articulacion.php');
require_once(__DIR__ . '/../classes/nucleo_quiz.php');
require_once(__DIR__ . '/../classes/tablero_nucleo.php');

use local_chatbot\kb_router;
use local_chatbot\nucleo_asistente as A;
use local_chatbot\nucleo_pdp as P;
use local_chatbot\nucleo_quiz as Q;
use local_chatbot\ruta_nucleo;
use local_chatbot\tablero_nucleo as T;

$fallidos = 0;
$total = 0;

function local_chatbot_verificar(bool $condicion, string $descripcion): void {
    global $fallidos, $total;
    $total++;
    if (!$condicion) {
        echo "  FALLA  {$descripcion}\n";
        $fallidos++;
    }
}

/**
 * Un quiz de la unidad 1 como lo entregaria el asistente: items con su criterio y tipo segun la tabla, alternativas de
 * extension similar y realimentacion por alternativa que no nombra letras.
 *
 * @param array $claves Letra correcta de cada item (10).
 * @return array Items en el formato del JSON del asistente.
 */
function local_chatbot_quiz_ejemplo(array $claves): array {
    $plan = Q::layout(1);
    $items = [];
    foreach ($plan as $n => $x) {
        $alt = [];
        $fb = [];
        foreach (Q::LETRAS as $i => $l) {
            $alt[$l] = 'Propuesta número ' . ($i + 1) . ' del ítem ' . $n . ', plausible y de extensión parecida';
            $fb[$l] = $l === $claves[$n - 1] ? 'Es correcta porque organiza el curso desde el desempeño (EDECOMP, p. 76).'
                : 'Representa un error frecuente: confundir actividad con desempeño.';
        }
        $items[] = ['n' => $n, 'criterio' => $x['criterio'], 'tipo' => $x['tipo'], 'enunciado' => 'Enunciado del ítem ' . $n . '.',
            'alternativas' => $alt, 'correcta' => $claves[$n - 1], 'realimentacion' => $fb, 'diversidad' => $n === 7];
    }
    return $items;
}

$claves = ['c', 'a', 'b', 'd', 'a', 'c', 'b', 'd', 'a', 'b'];
$ejemplo = local_chatbot_quiz_ejemplo($claves);
$json = json_encode(['items' => $ejemplo], JSON_UNESCAPED_UNICODE);

// --- Posiciones del quiz (matriz de consistencia, seccion 6.1) ---
$plan = Q::layout(1);
local_chatbot_verificar(array_keys($plan) === range(1, 10) && array_column($plan, 'criterio') === ['1.1', '1.1', '1.2', '1.2', '1.3', '1.1',
    '1.2', '1.2', '1.3', '1.3'], 'diez posiciones con la cobertura 3-4-3 de los documentos de referencia (1.1 en 1, 2 y 6)');
local_chatbot_verificar($plan[5]['tipo'] === 'conceptual' && $plan[6]['tipo'] === 'minicaso' && $plan[10]['tipo'] === 'minicaso',
    'los ítems 1 a 5 son conceptuales y los 6 a 10, minicasos');
local_chatbot_verificar(array_column(Q::layout(3), 'criterio') === ['3.1', '3.1', '3.2', '3.2', '3.3', '3.1', '3.2', '3.2', '3.3', '3.3'],
    'cada unidad con sus propios criterios');
local_chatbot_verificar(strpos(Q::layout_text(2), '- Ítem 6: criterio 2.1, minicaso de transferencia') !== false
    && strpos(Q::layout_text(2), '- Ítem 1: criterio 2.1, conceptual') !== false, 'la tabla de posiciones en texto, para el pedido');

// --- Lectura del JSON ---
$q = Q::parse($json);
local_chatbot_verificar($q !== null && count($q['items']) === 10 && $q['regla'] === null && $q['items'][0]['correcta'] === 'c'
    && $q['items'][6]['diversidad'] && Q::complete($q['items'][0]), 'lee los diez ítems completos');
$raro = json_encode(['items' => [['criterio' => 'Criterio 1.2', 'tipo' => 'Minicaso de transferencia', 'enunciado' => "Un\n  texto",
    'alternativas' => ['uno', 'dos', 'tres', 'cuatro'], 'correcta' => 'C)', 'retroalimentacion' => ['A' => 'x', 'B' => 'y', 'C' => 'z',
    'D' => 'w']]], 'regla' => 'No se cambia la clave.'], JSON_UNESCAPED_UNICODE);
$r = Q::parse("```json\n" . $raro . "\n```");
local_chatbot_verificar($r['items'][0]['criterio'] === '1.2' && $r['items'][0]['tipo'] === 'minicaso' && $r['items'][0]['correcta'] === 'c'
    && $r['items'][0]['alternativas'] === ['a' => 'uno', 'b' => 'dos', 'c' => 'tres', 'd' => 'cuatro']
    && $r['items'][0]['realimentacion']['d'] === 'w' && $r['items'][0]['enunciado'] === 'Un texto' && $r['regla'] === 'No se cambia la clave.',
    'acepta variantes: bloque de código, «Criterio 1.2», alternativas en lista, «C)», «retroalimentacion» y la regla del ajuste');
local_chatbot_verificar(Q::parse('no es un quiz') === null && Q::parse('{"metas": []}') === null && Q::parse(null) === null,
    'lo que no es un quiz no se lee');
$incompleto = $ejemplo[0];
$incompleto['realimentacion']['d'] = '';
local_chatbot_verificar(!Q::complete($incompleto) && !Q::complete(['correcta' => 'e'] + $ejemplo[0]),
    'un ítem sin la realimentación de una alternativa o sin letra válida está incompleto');

// --- Orden por criterio y tipo ---
$desorden = [$ejemplo[5], $ejemplo[0], $ejemplo[8], $ejemplo[2], $ejemplo[1], $ejemplo[3], $ejemplo[4], $ejemplo[9], $ejemplo[6], $ejemplo[7]];
$orden = Q::arrange($desorden, 1);
local_chatbot_verificar(array_column($orden, 'enunciado') === array_column($ejemplo, 'enunciado') && array_column($orden, 'n') === range(1, 10),
    'si la cobertura calza, cada ítem vuelve a la posición de su criterio y su tipo');
$cruzados = Q::arrange(array_merge(array_slice($ejemplo, 0, 8), [$ejemplo[9], $ejemplo[8]]), 1);
local_chatbot_verificar($cruzados[8]['enunciado'] === 'Enunciado del ítem 10.' && $cruzados[9]['enunciado'] === 'Enunciado del ítem 9.',
    'dentro de un mismo criterio y tipo se conserva el orden en que los entregó el asistente');
$otro = $ejemplo;
$otro[0]['criterio'] = '1.3';
$sin = Q::arrange(array_reverse($otro), 1);
local_chatbot_verificar($sin[0]['enunciado'] === 'Enunciado del ítem 10.' && array_column($sin, 'n') === range(1, 10),
    'si la cobertura no calza, quedan como vinieron (numerados de 1 a 10)');

// --- Letras citadas en los textos ---
$it = $ejemplo[0];
$cita = static function(string $texto) use ($it): bool {
    $it['realimentacion']['b'] = $texto;
    return Q::letters_referenced($it);
};
local_chatbot_verificar($cita('La alternativa b confunde actividad con desempeño.') && $cita('Como en c), falta la evidencia.')
    && $cita('La b y la d valoran rasgos secundarios.') && $cita('Igual que la opción d.'),
    'reconoce cuando la realimentación nombra letras («alternativa b», «c)», «la b y la d», «opción d»)');
local_chatbot_verificar(!$cita('Es una alternativa a la clase expositiva.') && !$cita('Da respuesta a las personas y a la empresa.')
    && !$cita('Atiende a cada participante.') && !Q::letters_referenced($ejemplo[3]),
    '«a» como preposición no es una letra («alternativa a la clase», «y a la empresa»)');

// --- Clave distribuida (cada letra correcta dos o tres veces) ---
$todoa = local_chatbot_quiz_ejemplo(array_fill(0, 10, 'a'));
$bal = Q::balance_key($todoa);
$cuenta = Q::key_counts($bal);
$conserva = true;
foreach ($bal as $i => $x) {
    $conserva = $conserva && $x['alternativas'][$x['correcta']] === $todoa[$i]['alternativas']['a']
        && $x['realimentacion'][$x['correcta']] === $todoa[$i]['realimentacion']['a'];
}
local_chatbot_verificar(min($cuenta) >= 2 && max($cuenta) <= 3, 'con la clave en «a» diez veces, el código la reparte: cada letra 2 o 3 veces');
local_chatbot_verificar($conserva, 'la alternativa correcta y su realimentación se mueven juntas a la nueva letra');
local_chatbot_verificar(Q::balance_key($ejemplo) === $ejemplo, 'una clave ya distribuida no se toca');
$citan = $todoa;
foreach ($citan as $i => $x) {
    $citan[$i]['realimentacion']['b'] = 'La alternativa c tampoco considera el criterio.';
}
local_chatbot_verificar(Q::balance_key($citan) === $citan, 'si los textos nombran letras, no se cambia el orden de las alternativas');

// --- Controles de calidad (documento 2.9, 5.1, 5.2 y 7.7) ---
local_chatbot_verificar(Q::issues($ejemplo, 1) === [], 'un quiz que cumple el formato no tiene observaciones');
local_chatbot_verificar(array_keys(Q::issues($citan, 1)) === ['clave'], 'la clave sin distribuir se observa');
$larga = $ejemplo;
$larga[3]['alternativas'][$larga[3]['correcta']] .= ', con muchos más detalles y matices que las otras alternativas del ítem';
local_chatbot_verificar(Q::issues($larga, 1) === ['larga' => [4]], 'la correcta claramente más larga se observa con su ítem');
$parecida = $ejemplo;
$parecida[3]['alternativas'][$parecida[3]['correcta']] .= ' algo';
local_chatbot_verificar(Q::issues($parecida, 1) === [], 'una correcta apenas más larga (dentro de la tolerancia) no se observa');
$sindiv = $ejemplo;
$sindiv[6]['diversidad'] = false;
local_chatbot_verificar(array_keys(Q::issues($sindiv, 1)) === ['diversidad'], 'sin un minicaso con diversidad del grupo (P7) se observa');
$abs = $ejemplo;
$abs[1]['alternativas']['b'] = 'Siempre se evalúa con una rúbrica al final del curso.';
$abs[8]['alternativas']['d'] = 'Se usa únicamente la observación directa.';
local_chatbot_verificar(Q::issues($abs, 1) === ['absolutos' => [2, 9]], 'términos absolutos en las alternativas, con sus ítems');
local_chatbot_verificar(Q::issues($otro, 1) === ['cobertura' => [1]], 'un ítem fuera de su criterio rompe la cobertura');
local_chatbot_verificar(Q::issues(array_slice($ejemplo, 0, 9), 1)['estructura'] === [] && Q::issues([$incompleto] + $ejemplo, 1)['estructura'] === [1],
    'nueve ítems o un ítem incompleto: el quiz no se puede usar');

// --- Revision y version corregida ---
local_chatbot_verificar(Q::corrections_text(['absolutos' => [2]]) === '', 'solo con términos absolutos no se pide otra versión (queda como aviso)');
$txt = Q::corrections_text(['larga' => [4, 7], 'absolutos' => [2]]);
local_chatbot_verificar(strpos($txt, 'en los ítems 4, 7') !== false && strpos($txt, 'ítems 2') !== false,
    'la corrección pedida nombra los ítems observados');
$rv = Q::review(json_encode(['items' => array_reverse($todoa)]), 1);
local_chatbot_verificar($rv['problemas'] === [] && array_column($rv['items'], 'n') === range(1, 10),
    'la revisión ordena los ítems y reparte la clave antes de los controles');
$buena = ['items' => $ejemplo, 'regla' => null, 'problemas' => []];
$conlarga = ['items' => $ejemplo, 'regla' => null, 'problemas' => ['larga' => [4]]];
$mala = ['items' => [], 'regla' => null, 'problemas' => ['estructura' => []]];
local_chatbot_verificar(Q::better($conlarga, $buena) === $buena && Q::better($buena, $conlarga) === $buena
    && Q::better($conlarga, $mala) === $conlarga && Q::better($mala, $buena) === $buena && Q::better($mala, null) === null
    && Q::better(null, null) === null, 'se publica la versión corregida si se puede usar y no empeora; si ninguna sirve, error');

// --- Correccion de un intento (documento 5, seccion 2.1) ---
$resp = [];
foreach ($ejemplo as $x) {
    $resp[$x['n']] = $x['correcta'];
}
$resp[1] = 'd';
$resp[2] = 'd';
$resp[3] = 'a';
$g = Q::grade($ejemplo, $resp);
local_chatbot_verificar($g['correctas'] === 7 && $g['total'] === 10 && $g['porcriterio']['1.1'] === ['total' => 3, 'incorrectas' => [1, 2],
    'brecha' => true] && $g['porcriterio']['1.2'] === ['total' => 4, 'incorrectas' => [3], 'brecha' => false]
    && !$g['porcriterio']['1.3']['brecha'], 'brecha si la mitad o más de los ítems del criterio quedan incorrectos (2 de 3 sí; 1 de 4 no)');
$resp[4] = 'a';
local_chatbot_verificar(Q::grade($ejemplo, $resp)['porcriterio']['1.2']['brecha'], '2 de 4 incorrectos también es brecha');
local_chatbot_verificar($g['detalle'][1] === ['criterio' => '1.1', 'elegida' => 'd', 'correcta' => 'c'], 'el detalle guarda elegida y correcta por ítem');
local_chatbot_verificar(array_map(static function($x) {
    return $x['brecha'];
}, P::quiz_gaps([1 => $g['porcriterio']])) === ['1.1' => true, '1.2' => false, '1.3' => false],
    'el resultado por criterio es el formato que lee el PDP (nucleo_pdp::quiz_gaps) y da la misma brecha');
local_chatbot_verificar(Q::missing_answers($ejemplo, [1 => 'a', 2 => 'x']) === [2, 3, 4, 5, 6, 7, 8, 9, 10] && Q::missing_answers($ejemplo, $resp) === [],
    'las respuestas que faltan o no son una letra válida');

// --- GIFT (documento 2.9, 5.3) ---
local_chatbot_verificar(Q::gift_escape("a:b {c} = d ~ e # f\n g\\h") === 'a\:b \{c\} \= d \~ e \# f g\\\\h',
    'GIFT: escapa los caracteres de control y deja el texto en una línea');
$gift = Q::gift($ejemplo, 1);
local_chatbot_verificar(strpos($gift, '$CATEGORY: $course$/top/Módulo 1 Núcleo/Unidad 1') !== false
    && substr_count($gift, '::M1N-U1-P') === 10 && strpos($gift, '// [id:M1N-U1-P06] [tag:Unidad1] [tag:Criterio1.1]') !== false,
    'GIFT: una categoría por unidad y cada pregunta con su código, su unidad y su criterio');
local_chatbot_verificar(preg_match_all('/^=/m', $gift) === 10 && preg_match_all('/^~/m', $gift) === 30
    && strpos($gift, "=Propuesta número 3 del ítem 1, plausible y de extensión parecida#Es correcta") !== false,
    'GIFT: una respuesta correcta y tres incorrectas por pregunta, cada una con su realimentación');

// --- Contenido y version vigente ---
local_chatbot_verificar(strpos(Q::html($ejemplo), 'EDECOMP') === false && substr_count(Q::html($ejemplo), '<li>') === 50,
    'el contenido de la página lleva enunciados y alternativas, sin clave ni realimentación');
local_chatbot_verificar(Q::parse(Q::json($ejemplo))['items'] === $ejemplo, 'el JSON vigente (para un ajuste) se vuelve a leer igual');

// --- Pedido de la etapa 4 ---
local_chatbot_verificar(A::task_of('u2e4') === ['n3u2e4', 'p3', 2, 4] && A::task_of('u1e5') === null && in_array('n3u4e4', kb_router::TAREAS_NUCLEO, true),
    'el quiz pide su tarea de la librería (n3uXe4)');
local_chatbot_verificar(A::is_json('u1e4') && !A::is_json('u1e3') && A::is_json('pdp') && !A::is_json('microcapsula'),
    'el quiz se entrega en JSON; las demás etapas, en Markdown');
$pq = A::build_prompt('u1e4', ['perfil' => 'FICHA', 'unidad' => 'UNIDAD 1', 'caso' => 'El caso de riego de la persona']);
local_chatbot_verificar(strpos($pq, A::PLATAFORMA_ETAPA[4]) !== false && strpos($pq, A::PLATAFORMA_ETAPA[3]) === false
    && strpos($pq, Q::layout_text(1)) !== false && strpos($pq, 'CASO DE LA PERSONA (etapa 2; los minicasos deben ser situaciones distintas)') !== false
    && strpos($pq, 'El caso de riego de la persona') !== false && strpos($pq, 'CASO VIGENTE') === false,
    'el pedido del quiz lleva su formato, la tabla de posiciones y el caso de la persona (para que los minicasos sean otros)');
local_chatbot_verificar(strpos($pq, 'no lo escriba') !== false && strpos($pq, 'No nombre las letras') !== false
    && strpos($pq, 'una condición determinante (inicial)') !== false, 'el GIFT lo arma la plataforma; las letras no se nombran; minicasos por nivel');
$pa = A::build_prompt('u1e4', ['perfil' => 'FICHA', 'unidad' => 'U', 'ajustes' => 'Cambie el ítem 3', 'actual' => Q::json($ejemplo)]);
local_chatbot_verificar(strpos($pa, '[[REGLA:') === false && strpos($pa, '"regla"') !== false && strpos($pa, 'Cambie el ítem 3') !== false
    && strpos($pa, 'Enunciado del ítem 10.') !== false, 'en un ajuste, la regla va en el JSON y la versión vigente es el quiz completo');
$pc = A::build_prompt('u1e4', ['perfil' => 'FICHA', 'unidad' => 'U', 'correcciones' => '- Iguale la extensión.', 'quiz_anterior' => '{"items": []}']);
local_chatbot_verificar(strpos($pc, 'REVISIÓN DE LA PLATAFORMA') !== false && strpos($pc, '- Iguale la extensión.') !== false
    && strpos($pc, 'VERSIÓN ANTERIOR:') !== false && strpos(A::build_prompt('u1e4', ['perfil' => 'F', 'unidad' => 'U']), 'REVISIÓN DE LA PLATAFORMA') === false,
    'la versión corregida lleva lo que se observó y la versión anterior');

// --- Apertura de la etapa 4 y unidad completa ---
$listo = ['perfil' => true, 'diagnostico' => true, 'etapas' => [], 'unidades' => [], 'proyecto' => false, 'pdp' => false];
local_chatbot_verificar(!A::stage_open(['etapas' => [1 => [1, 2]]] + $listo, 1, 4) && A::stage_open(['etapas' => [1 => [1, 2, 3]]] + $listo, 1, 4)
    && !A::stage_open(['etapas' => [1 => [1, 2, 3]]] + $listo, 1, 5), 'el quiz se abre con la propuesta de solución confirmada');
$m = ruta_nucleo::model(['etapas' => [1 => [1, 2, 3, 4]], 'unidades' => [1]] + $listo);
local_chatbot_verificar($m['unidades'][1]['done'] && !$m['unidades'][2]['locked'] && $m['unidades'][3]['locked']
    && $m['siguiente'][0] === 'nc_next_etapa' && $m['siguiente'][3] === 2, 'con el primer intento la unidad se completa y se abre la siguiente');
$m4 = ruta_nucleo::model(['unidades' => [1, 2, 3, 4]] + $listo);
local_chatbot_verificar($m4['pasos'][3]['done'] && !$m4['pasos'][4]['locked'], 'con los cuatro quizzes respondidos se abre el proyecto integrador');

// --- Tablero: errores recurrentes por item (propuesta de dashboard, grupo C) ---
$ahora = 1800000000;
$persona = static function(int $id, array $elegidas) use ($ejemplo, $ahora): array {
    $resp = [];
    foreach ($ejemplo as $x) {
        $resp[$x['n']] = $elegidas[$x['n']] ?? $x['correcta'];
    }
    $g = Q::grade($ejemplo, $resp);
    return ['userid' => $id, 'inicio' => $ahora - 10 * 86400, 'perfil' => [], 'perfil_ok' => false, 'actividad' => $ahora,
        'intentos' => [['unidad' => 1, 'numero' => 1, 'respuestas' => ['version' => 1, 'items' => $g['detalle']], 'porcriterio' => $g['porcriterio'],
        'timecreated' => $ahora], ['unidad' => 1, 'numero' => 2, 'respuestas' => ['version' => 1, 'items' => []], 'porcriterio' => [],
        'timecreated' => $ahora]]];
};
$h1 = T::facts($persona(1, [1 => 'd', 6 => 'a']), $ahora);
local_chatbot_verificar($h1['quiz_items'][1][1] === ['criterio' => '1.1', 'ok' => false] && $h1['quiz_items'][1][2]['ok']
    && count($h1['quiz_items'][1]) === 10, 'hechos: acierto por posición del primer intento (el segundo no cuenta)');
$pp = T::program([$h1, T::facts($persona(2, [1 => 'a']), $ahora), T::facts($persona(3, []), $ahora)], 3);
local_chatbot_verificar($pp['c']['items'][1][1] === ['criterio' => '1.1', 'respondieron' => 3, 'incorrectas' => 2, 'pct' => 67]
    && $pp['c']['items'][1][6]['pct'] === 33 && $pp['c']['items'][1][10]['pct'] === 0,
    'acumulado: personas que eligen una incorrecta ÷ personas que responden, por posición');

// --- Cadenas ---
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$claves = ['nc_quiz_ayuda', 'nc_quiz_ver_ultimo', 'nc_quiz_item', 'nc_quiz_conceptual', 'nc_quiz_minicaso', 'nc_quiz_criterio',
    'nc_quiz_enviar', 'nc_quiz_faltan', 'nc_quiz_completada', 'nc_quiz_registrado', 'nc_quiz_puntaje', 'nc_quiz_criterio_titulo',
    'nc_quiz_col_criterio', 'nc_quiz_col_items', 'nc_quiz_col_correctas', 'nc_quiz_col_resultado', 'nc_quiz_brecha', 'nc_quiz_sin_brecha',
    'nc_quiz_primero_nota', 'nc_quiz_version_cambio', 'nc_quiz_bien', 'nc_quiz_mal', 'nc_quiz_su_respuesta', 'nc_quiz_otra_vez',
    'nc_quiz_gift', 'nc_error_quiz', 'nc_tablero_items_titulo', 'nc_tablero_items_nota', 'nc_tablero_item', 'nc_tablero_unidad_col',
    'nc_tablero_incorrectas'];
foreach (array_keys(Q::issues($sindiv, 1) + Q::issues($abs, 1) + Q::issues($larga, 1) + Q::issues($citan, 1) + Q::issues($otro, 1)) as $k) {
    $claves[] = 'nc_aviso_quiz_' . $k;
}
$faltan = array_values(array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k]) || !isset($en[$k]);
}));
local_chatbot_verificar($faltan === [] && count($claves) === 36, 'las cadenas del quiz existen en los dos idiomas'
    . ($faltan ? ': ' . implode(', ', $faltan) : ''));
local_chatbot_verificar(!isset($es['nc_quiz_proximamente']) && !isset($en['nc_quiz_proximamente']), 'ya no queda el aviso «próximamente»');

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Quiz del Núcleo conforme: lectura, orden, clave, controles, corrección, GIFT, pedido, apertura y tablero.\n";
    exit(0);
}
echo "Quiz del Núcleo NO conforme: revisar classes/nucleo_quiz.php y classes/nucleo_asistente.php.\n";
exit(1);
