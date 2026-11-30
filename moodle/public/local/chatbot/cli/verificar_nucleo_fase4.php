<?php
/**
 * Verifica la Fase 4 del Modulo 1 «Nucleo del Ecosistema»: la pestana 5, PDP y apoyos adaptativos (documento 5). Lo que calcula
 * el codigo y no el asistente: la evidencia de cada dimension en sus tres fuentes, la prioridad de cada brecha, las metas (hasta
 * tres) y las brechas en espera, el apoyo de cada meta, el plazo total, las fortalezas y lo que falta para validar. Se prueba con
 * el PDP de Marcela Rojas del documento 5, seccion 7. Tambien la lectura de las metas redactadas, la marca de logro del desafio,
 * el pliegue de la respuesta comentada y el pedido de cada pagina. Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_fase4.php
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
require_once(__DIR__ . '/../classes/nucleo_asistente.php');
require_once(__DIR__ . '/../classes/nucleo_pdp.php');

use local_chatbot\kb_router;
use local_chatbot\nucleo_asistente as A;
use local_chatbot\nucleo_diagnostico as D;
use local_chatbot\nucleo_pdp as P;
use local_chatbot\nucleo_prompt;
use local_chatbot\nucleo_unidades as U;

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
 * Resultado de diagnostico minimo: nivel final, alertas y prioridades.
 *
 * @param array $finales D => nivel final.
 * @param string[] $prioridades
 * @param array $alertas D => alertas.
 * @return array
 */
function local_chatbot_diag(array $finales, array $prioridades, array $alertas = []): array {
    $dims = [];
    foreach ($finales as $d => $f) {
        $dims[$d] = ['final' => $f, 'alertas' => $alertas[$d] ?? []];
    }
    return ['dimensiones' => $dims, 'prioridades' => $prioridades];
}

/**
 * Quiz de una unidad sin errores, con el numero de items de cada criterio de la matriz.
 *
 * @param int $u
 * @param array $incorrectas criterio => items incorrectos.
 * @return array
 */
function local_chatbot_quiz(int $u, array $incorrectas = []): array {
    $salida = [];
    foreach (U::UNIDADES[$u]['quiz'] as $c => $items) {
        $salida[$c] = ['total' => count($items), 'incorrectas' => $incorrectas[$c] ?? []];
    }
    return $salida;
}

// --- El PDP de Marcela Rojas (documento 5, seccion 7) ---
$diag = local_chatbot_diag(['D1' => D::AVANZADO, 'D2' => D::INTERMEDIO, 'D3' => D::INTERMEDIO, 'D4' => D::INTERMEDIO,
    'D5' => D::INTERMEDIO, 'D6' => D::AVANZADO, 'D7' => D::INTERMEDIO, 'D8' => D::INICIAL], ['D8']);
$quiz = [1 => local_chatbot_quiz(1), 2 => local_chatbot_quiz(2), 3 => local_chatbot_quiz(3),
    4 => local_chatbot_quiz(4, ['4.2' => [7, 8], '4.3' => [5, 9]])];
$proyecto = [1 => 3, 2 => 4, 3 => 4, 4 => 3, 5 => 3, 6 => 2, 7 => 2];
$ev = P::evidence($diag, $quiz, $proyecto);
local_chatbot_verificar(array_keys($ev) === ['D1', 'D2', 'D3', 'D4', 'D5', 'D6', 'D7', 'D8'], 'evidencia de las ocho dimensiones');
local_chatbot_verificar($ev['D8']['fuentes'] === ['diagnostico', 'quiz', 'proyecto'] && $ev['D8']['prioridad'] === P::ALTA,
    'D8: brecha en las tres fuentes, prioridad alta (sección 7.1)');
local_chatbot_verificar($ev['D7']['fuentes'] === ['quiz', 'proyecto'] && $ev['D7']['prioridad'] === P::ALTA,
    'D7: brecha en el quiz y el proyecto, prioridad alta');
local_chatbot_verificar($ev['D5']['fuentes'] === ['proyecto'] && $ev['D5']['prioridad'] === P::MEDIA,
    'D5: brecha solo en el proyecto, prioridad media');
local_chatbot_verificar($ev['D1']['prioridad'] === null && $ev['D2']['prioridad'] === null && $ev['D6']['prioridad'] === null
    && $ev['D3']['prioridad'] === null && $ev['D4']['prioridad'] === null, 'D1, D2, D3, D4 y D6 sin brecha');
local_chatbot_verificar($ev['D8']['quiz']['conceptual'] && $ev['D8']['quiz']['minicaso'] && !$ev['D7']['quiz']['conceptual']
    && $ev['D7']['quiz']['minicaso'], 'D8 falla un ítem conceptual (5) y un minicaso (9); D7 solo minicasos (7 y 8)');
local_chatbot_verificar(P::support_for($ev['D8']) === P::MICROCAPSULA && P::support_for($ev['D7']) === P::CASOBREVE
    && P::support_for($ev['D5']) === P::DESAFIO, 'apoyos de la sección 7.2: microcápsula, caso breve y desafío');
$plan = P::plan($ev, '1a2', 'plantillas');
local_chatbot_verificar(array_keys($plan['metas']) === ['D8', 'D7', 'D5'], 'metas en el orden de la sección 7.2: D8, D7, D5');
local_chatbot_verificar($plan['metas']['D8']['apoyo'] === P::MICROCAPSULA && $plan['metas']['D7']['apoyo'] === P::CASOBREVE
    && $plan['metas']['D5']['apoyo'] === P::DESAFIO, 'cada meta con el apoyo de su tabla');
local_chatbot_verificar($plan['espera'] === [] && $plan['semanas'] === 6, 'sin brechas en espera; plazo de 6 semanas con 1 a 2 horas');
local_chatbot_verificar(in_array('D2', $plan['fortalezas'], true) && in_array('D6', $plan['fortalezas'], true)
    && count($plan['fortalezas']) <= 3, 'fortalezas: incluye D2 y D6 (sección 7.1), como máximo tres');
$celdas = P::evidence_cells($ev['D8']);
local_chatbot_verificar($celdas['diag'] === D::INICIAL && $celdas['prioridad'] && $celdas['quiz'] === '4.3: ítems 5 y 9 incorrectos'
    && $celdas['proyecto'] === 'En desarrollo' && $celdas['brecha'] === 'Alta (tres fuentes)', 'fila de D8 en la síntesis (sección 7.1)');
$celdas = P::evidence_cells($ev['D7']);
local_chatbot_verificar($celdas['quiz'] === '4.2: ítems 7 y 8 incorrectos' && $celdas['brecha'] === 'Alta (dos fuentes)'
    && !$celdas['prioridad'], 'fila de D7 en la síntesis');
$celdas = P::evidence_cells($ev['D5']);
local_chatbot_verificar($celdas['quiz'] === 'Sin brecha' && $celdas['proyecto'] === 'En desarrollo' && $celdas['brecha'] === 'Media (una fuente)',
    'fila de D5 en la síntesis');
$celdas = P::evidence_cells($ev['D2']);
local_chatbot_verificar($celdas['proyecto'] === 'criterio 2: Destacado; criterio 3: Destacado' || $celdas['proyecto'] === 'Destacado',
    'proyecto de D2 con sus dos criterios en destacado');
local_chatbot_verificar(P::evidence_cells($ev['D1'])['proyecto'] === 'criterio 1: Logrado; criterio 2: Destacado'
    && P::evidence_cells($ev['D1'])['brecha'] === '', 'niveles distintos por criterio se muestran por separado; sin brecha, vacío');
$texto = P::to_text($ev, $plan);
local_chatbot_verificar(strpos($texto, 'D8 · prioridad alta · apoyo: microcapsula') !== false
    && strpos($texto, 'PLAZO TOTAL DEL PDP: 6 semanas.') !== false && strpos($texto, 'BRECHAS EN ESPERA: ninguna') !== false,
    'el texto para el asistente lleva las metas, las brechas en espera y el plazo calculados');
local_chatbot_verificar(strpos(P::origin_text($ev['D8']), 'quiz: 4.3 (ítems 5 y 9 incorrectos)') !== false
    && strpos(P::origin_text($ev['D8']), 'proyecto: criterio 7 en desarrollo') !== false, 'evidencia de origen de la meta D8');

// --- Reglas de prioridad (seccion 2.3) ---
$sin = local_chatbot_diag(array_fill_keys(array_keys(P::DIM_QUIZ), D::INTERMEDIO), []);
$ev = P::evidence($sin, [], [1 => 1]);
local_chatbot_verificar($ev['D1']['prioridad'] === P::ALTA && $ev['D1']['fuentes'] === ['proyecto'],
    'un criterio del proyecto en el nivel inicial es prioridad alta aunque sea una sola fuente');
$ev = P::evidence(local_chatbot_diag(['D3' => D::AVANZADO], [], ['D3' => [D::BRECHA_NO_PERCIBIDA]]), [], []);
local_chatbot_verificar($ev['D3']['prioridad'] === P::ALTA && $ev['D3']['fuentes'] === [], 'brecha no percibida: prioridad alta');
$ev = P::evidence(local_chatbot_diag(['D4' => D::AVANZADO], [], ['D4' => [D::PRIORIDAD_NO_CONFIRMADA]]), [], []);
local_chatbot_verificar($ev['D4']['prioridad'] === P::PROFUNDIZACION && P::support_for($ev['D4']) === P::MICROCAPSULA
    && P::evidence_cells($ev['D4'])['brecha'] === 'Profundización', 'prioridad no confirmada: profundización, con microcápsula');
$ev = P::evidence(local_chatbot_diag(['D2' => D::INICIAL], ['D2']), [], []);
local_chatbot_verificar($ev['D2']['prioridad'] === P::MEDIA && P::support_for($ev['D2']) === P::MICROCAPSULA,
    'brecha solo en el diagnóstico: media, con microcápsula');
$g = P::quiz_gaps([1 => ['1.2' => ['total' => 4, 'incorrectas' => [3]], '1.1' => ['total' => 2, 'incorrectas' => [1]]]]);
local_chatbot_verificar(!$g['1.2']['brecha'] && $g['1.1']['brecha'], 'brecha del quiz: la mitad o más de los ítems del criterio');
$ev = P::evidence($sin, [2 => local_chatbot_quiz(2, ['2.3' => [3, 4]])], [4 => 2]);
local_chatbot_verificar($ev['D3']['prioridad'] === P::ALTA && P::support_for($ev['D3']) === P::MICROCAPSULA,
    'si el quiz y el proyecto la muestran, el apoyo lo decide el quiz');

// --- Orden, tope de metas, tiempo y preferencia ---
$diag = local_chatbot_diag(array_fill_keys(array_keys(P::DIM_QUIZ), D::INTERMEDIO), ['D1', 'D2', 'D3']);
$ev = P::evidence($diag, [], [5 => 2, 7 => 2]);
$plan = P::plan($ev, 'menos1', 'productos');
local_chatbot_verificar(count($plan['metas']) === 3 && count($plan['espera']) === 4, 'hasta tres metas; las demás brechas quedan en espera');
local_chatbot_verificar(array_keys($plan['metas']) === ['D4', 'D6', 'D7'] && array_keys($plan['espera']) === ['D8', 'D1', 'D2', 'D3'],
    'a igual prioridad, lo demostrado (proyecto) antes que lo declarado (diagnóstico)');
local_chatbot_verificar($plan['metas']['D4']['apoyo'] === P::DESAFIO && $plan['metas']['D6']['apoyo'] === P::CASOBREVE
    && $plan['metas']['D7']['apoyo'] === P::CASOBREVE, 'con menos de una hora semanal, como máximo un desafío');
local_chatbot_verificar($plan['semanas'] === 8, 'menos de una hora semanal: 8 semanas');
$ev = P::evidence(local_chatbot_diag(array_fill_keys(array_keys(P::DIM_QUIZ), D::INTERMEDIO), []),
    [4 => local_chatbot_quiz(4, ['4.2' => [7, 8]])], []);
local_chatbot_verificar(P::plan($ev, '2a4', 'productos')['metas']['D7']['apoyo'] === P::DESAFIO
    && P::plan($ev, '2a4', 'plantillas')['metas']['D7']['apoyo'] === P::CASOBREVE,
    '«realimentación sobre productos» privilegia el desafío; las demás preferencias no cambian el tipo');
local_chatbot_verificar(P::SEMANAS === ['menos1' => 8, '1a2' => 6, '2a4' => 5, 'mas4' => 4]
    && min(P::SEMANAS) >= 4 && max(P::SEMANAS) <= 8, 'plazo total entre cuatro y ocho semanas según P12');
local_chatbot_verificar(array_keys(P::PREFERENCIAS) === ['capsula', 'ejemplos', 'plantillas', 'reflexion', 'productos'],
    'las cinco preferencias de apoyo de la Arquitectura (sección 3.5)');
local_chatbot_verificar(P::unit_of('D1') === 1 && P::unit_of('D3') === 2 && P::unit_of('D6') === 3 && P::unit_of('D8') === 4,
    'unidad de cada dimensión, para pedir la librería del apoyo');
local_chatbot_verificar(P::DIM_RUBRICA['D5'] === [6] && P::DIM_QUIZ['D8'] === ['4.3'], 'correspondencia de la sección 2.2');

// --- Metas redactadas por el asistente ---
$json = '```json' . "\n" . '{"metas": [{"dimension": "d8", "meta": "Registrar el logro por criterio.", "evidencia": "Registro", '
    . '"plazo": "Semana 4"}, {"dimension": "D7", "meta": "Diario de reflexión.", "evidencia": "Diario", "plazo": "Semana 6"}, '
    . '{"dimension": "D3", "meta": "No pedida", "evidencia": "", "plazo": ""}], "fortalezas": {"D2": "Diseña bien.", "X9": "no"}}'
    . "\n```";
$r = P::parse_goals($json, ['D8', 'D7']);
local_chatbot_verificar($r !== null && array_keys($r['metas']) === ['D8', 'D7'] && $r['metas']['D8']['plazo'] === 'Semana 4',
    'lee las metas pedidas (aunque vengan en un bloque de código) y descarta las no pedidas');
local_chatbot_verificar($r !== null && $r['fortalezas'] === ['D2' => 'Diseña bien.'], 'solo fortalezas de dimensiones válidas');
local_chatbot_verificar(P::parse_goals($json, ['D8', 'D7', 'D5']) === null, 'si falta una meta pedida, la respuesta no sirve');
local_chatbot_verificar(P::parse_goals('Aquí van sus metas', ['D8']) === null, 'una respuesta sin JSON no sirve');
local_chatbot_verificar(P::parse_goals('{"metas": [{"dimension": "D8", "meta": "  "}]}', ['D8']) === null, 'una meta vacía no cuenta');

// --- Realimentacion del desafio ---
[$md, $logro] = P::parse_achievement("## Fortaleza observada\nBien.\n\n[[LOGRO: sí]]");
local_chatbot_verificar($logro === true && strpos($md, 'LOGRO') === false && strpos($md, 'Fortaleza observada') !== false,
    'marca de logro cumplido, que no se muestra');
local_chatbot_verificar(P::parse_achievement("Texto\n[[ logro : No ]]")[1] === false, 'marca de logro no cumplido');
local_chatbot_verificar(P::parse_achievement("Texto sin marca")[1] === null, 'sin marca no cambia el estado de la meta');

// --- Respuesta comentada del caso breve, plegada ---
$html = '<h2>Situación</h2><p>Una facilitadora...</p><h2>Preguntas</h2><p>Revise la respuesta comentada al final.</p>'
    . '<h2>Respuesta comentada</h2><p>La decisión adecuada...</p>';
$plegado = P::fold_answer($html, 'Ver la respuesta');
local_chatbot_verificar(strpos($plegado, '<details') === strpos($plegado, '<h2>Respuesta comentada') - strlen('<details class="nucleo-respuesta border rounded p-2 mt-3"><summary class="fw-medium">Ver la respuesta</summary>')
    && substr($plegado, -10) === '</details>', 'la respuesta comentada queda plegada desde su título hasta el final');
local_chatbot_verificar(strpos($plegado, 'Revise la respuesta comentada al final.</p><h2>Preguntas') === false
    && strpos($plegado, '<p>Revise la respuesta comentada al final.</p><details') !== false, 'una mención en minúscula no pliega');
local_chatbot_verificar(P::fold_answer('<p><strong>Respuesta comentada:</strong> texto</p>', 'X') !== '<p><strong>Respuesta comentada:</strong> texto</p>'
    && P::fold_answer('<p>Sin respuesta</p>', 'X') === '<p>Sin respuesta</p>', 'también con el título en negrita; sin título no cambia');

// --- Lo que falta para validar (seccion 5) ---
$m1 = (object) ['id' => 11, 'meta' => 'Registrar el logro.', 'evidencia' => 'Registro', 'plazo' => 'Semana 4', 'estado' => P::EN_CURSO];
$m2 = (object) ['id' => 12, 'meta' => 'Diario [REVISAR: número de sesiones]', 'evidencia' => '', 'plazo' => '', 'estado' => P::PENDIENTE];
$m3 = (object) ['id' => 13, 'meta' => '', 'evidencia' => '', 'plazo' => '', 'estado' => P::PENDIENTE];
$m4 = (object) ['id' => 14, 'meta' => 'Plan', 'evidencia' => '', 'plazo' => '', 'estado' => P::COMPLETADA];
$f = P::validation_issues([$m1, $m2, $m3, $m4], [11 => 1, 12 => 1]);
local_chatbot_verificar(!isset($f[11]) && $f[12] === ['revisar'] && $f[13] === ['sintexto', 'sinaceptar'] && !isset($f[14]),
    'validar: cada meta redactada, sin marcas REVISAR y aceptada; una completada no necesita aceptación');
local_chatbot_verificar(P::validation_issues([$m1], [11 => 1]) === [] && P::validation_issues([], []) === [0 => ['sinmetas']],
    'con todo listo se puede validar; sin metas vigentes, no');

// --- Pedidos al asistente ---
local_chatbot_verificar(A::task_of('pdp') === ['n5', 'p5', 0, 0] && A::task_of('desafio') === ['n5', 'p5', 0, 0]
    && A::task_of('desafiofb') === ['n5', 'p5', 0, 0], 'el PDP y sus apoyos usan la pestaña 5 del prompt maestro');
$tareas = kb_router::all_tasks();
local_chatbot_verificar(!array_diff(['n5', 'n5u1', 'n5u2', 'n5u3', 'n5u4'], $tareas),
    'tareas de la librería del PDP (n5) y de los apoyos por unidad (n5u1 a n5u4)');
$c = ['perfil' => 'P3: Cuidado de personas mayores', 'pdp' => 'SÍNTESIS DE EVIDENCIA ... METAS QUE DEBE FORMULAR'];
$p = A::build_prompt('pdp', $c);
local_chatbot_verificar(strpos($p, nucleo_prompt::BLOQUES['p5']) !== false && strpos($p, A::PLATAFORMA_TIPO['pdp']) !== false
    && strpos($p, "EVIDENCIA Y PLAN DEL PDP:\n" . $c['pdp']) !== false, 'pedido del PDP: pestaña 5, formato JSON y evidencia calculada');
local_chatbot_verificar(strpos(A::PLATAFORMA_TIPO['pdp'], 'devuelva igual, sin cambios, las metas que no menciona') !== false
    && strpos(A::PLATAFORMA_TIPO['pdp'], 'No cambie las dimensiones, las prioridades ni los apoyos') !== false,
    'en un ajuste del PDP, solo cambia lo pedido; dimensiones, prioridades y apoyos son de la plataforma');
$p = A::build_prompt('desafiofb', $c + ['unidad' => 'UNIDAD 3', 'meta' => 'D5. Realimentación', 'desafio' => 'Tarea: plan',
    'entrega' => 'Mi plan']);
local_chatbot_verificar(strpos($p, "META QUE APOYA ESTA PÁGINA:\nD5. Realimentación") !== false
    && strpos($p, "DESAFÍO PROPUESTO (con sus criterios de logro):\nTarea: plan") !== false
    && strpos($p, "ENTREGA DE LA PERSONA:\nMi plan") !== false && strpos($p, '[[LOGRO: sí]]') !== false
    && strpos($p, 'No ponga nota ni puntaje') !== false, 'realimentación del desafío: meta, desafío, entrega y marca de logro, sin nota');
foreach (['microcapsula' => 'Pregunta de aplicación', 'casobreve' => 'Respuesta comentada', 'desafio' => 'Criterios de logro'] as $t => $bloque) {
    $p = A::build_prompt($t, $c + ['unidad' => 'UNIDAD 4', 'meta' => 'D8']);
    local_chatbot_verificar(strpos($p, A::PLATAFORMA_TIPO[$t]) !== false && strpos($p, $bloque) !== false
        && strpos($p, "META QUE APOYA ESTA PÁGINA:\nD8") !== false, 'pedido del apoyo «' . $t . '» con su formato (sección 4)');
}
local_chatbot_verificar(strpos(A::PLATAFORMA, 'No ponga nota') === false && strpos(A::PLATAFORMA_TIPO['desafiofb'], 'nota') !== false,
    'la realimentación nunca califica (regla del proyecto)');

// --- Cadenas ---
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$claves = ['nc_error_sinpdp', 'nc_error_sinmetas', 'nc_error_sinmeta', 'nc_error_sinentrega', 'nc_pdp_validar', 'nc_pdp_entregar'];
foreach ([P::PENDIENTE, P::EN_CURSO, P::EVIDENCIA, P::COMPLETADA, P::ESPERA, P::DESCARTADA] as $e) {
    $claves[] = 'nc_pdp_estado_' . $e;
}
foreach ([P::ALTA, P::MEDIA, P::PROFUNDIZACION] as $e) {
    $claves[] = 'nc_pdp_prioridad_' . $e;
}
foreach ([P::MICROCAPSULA, P::CASOBREVE, P::DESAFIO] as $e) {
    $claves[] = 'nc_pdp_apoyo_' . $e;
}
foreach (['porpreparar', 'preparando', 'error', 'listo', 'revisado', 'entregado', 'realimentado'] as $e) {
    $claves[] = 'nc_pdp_apoyo_st_' . $e;
}
foreach (['sintexto', 'revisar', 'sinaceptar', 'sinmetas'] as $e) {
    $claves[] = 'nc_pdp_falta_' . $e;
}
foreach (['persona', 'asistente', 'desafio', 'articulacion'] as $e) {
    $claves[] = 'nc_pdp_origen_' . $e;
}
$faltan = array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k], $en[$k]);
});
local_chatbot_verificar(!$faltan, 'cadenas de la pestaña 5 en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));
local_chatbot_verificar(strpos($es['nc_pdp_meta_revisar'], '[REVISAR') === false && strpos($es['nc_pdp_falta_revisar'], '[REVISAR') === false,
    'los textos de la pantalla nombran la marca REVISAR sin corchetes (no son marcas)');

echo ($fallidos ? "FALLAS: {$fallidos} de {$total}\n" : "OK: {$total} verificaciones de la Fase 4 del Núcleo (PDP y apoyos)\n");
exit($fallidos ? 1 : 0);
