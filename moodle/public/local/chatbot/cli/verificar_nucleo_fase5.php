<?php
/**
 * Verifica la Fase 5 del Modulo 1 «Nucleo del Ecosistema»: la pestana 6, articulacion con los Modulos 2 y 3 (documento 5,
 * seccion 6). La correspondencia de cada resultado con las dimensiones (seccion 6.1: items criticos de la ficha ex ante, rubrica
 * tecnica de la Etapa 8 sin el criterio 9, registro de la implementacion y documento de reflexion), las reglas de actualizacion
 * (seccion 6.2: nueva meta o espera, prioridad que sube, meta que se completa, contraste de D7 y D8), la lectura de la propuesta
 * del asistente, la huella que evita proponer dos veces lo mismo y el pedido. Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_fase5.php
 */

require_once(__DIR__ . '/_puro.php');
require_once(__DIR__ . '/../classes/guardrails.php');
require_once(__DIR__ . '/../classes/exante.php');
require_once(__DIR__ . '/../classes/diseno.php');
require_once(__DIR__ . '/../classes/implementacion.php');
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
require_once(__DIR__ . '/../classes/nucleo_articulacion.php');

use local_chatbot\diseno;
use local_chatbot\exante;
use local_chatbot\implementacion;
use local_chatbot\kb_router;
use local_chatbot\nucleo_articulacion as R;
use local_chatbot\nucleo_asistente as A;
use local_chatbot\nucleo_pdp as P;
use local_chatbot\nucleo_prompt;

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
 * Una meta del PDP para las pruebas.
 */
function local_chatbot_meta(int $id, string $d, string $estado, string $prioridad = 'media'): \stdClass {
    return (object) ['id' => $id, 'dimension' => $d, 'estado' => $estado, 'prioridad' => $prioridad];
}

// --- Correspondencia (seccion 6.1) ---
local_chatbot_verificar(R::RUBRICA_M2 === ['r1' => ['D1', 'D2'], 'r2' => ['D1', 'D2'], 'r3' => ['D3'], 'r4' => ['D2'], 'r5' => ['D3'],
    'r6' => ['D4', 'D5'], 'r7' => ['D4', 'D6'], 'r8' => ['D2', 'D3']], 'rúbrica técnica: cada criterio con sus dimensiones (sección 6.1)');
local_chatbot_verificar(!isset(R::RUBRICA_M2['r9']) && isset(diseno::rubrica()['r9'])
    && !array_diff(array_keys(R::RUBRICA_M2), array_keys(diseno::rubrica())), 'el criterio 9 (calidad formal) no actualiza el PDP');
local_chatbot_verificar(diseno::rubrica()['r4']['nombre'] === 'Secuencia instruccional' && diseno::rubrica()['r6']['nombre'] === 'Plan de evaluación'
    && diseno::rubrica()['r8']['nombre'] === 'Factibilidad de implementación', 'los criterios de la rúbrica del Módulo 2 son los del documento');
local_chatbot_verificar(R::ETAPA0_DIM === 'D1' && R::FASE4_DIMS === ['D7', 'D8'] && array_values(R::M3_ELEMENTOS) === ['D3', 'D4', 'D5', 'D6'],
    'ficha ex ante → D1; Módulo 3, Fases 1 y 2 → D3 a D6; documento de reflexión → D7 y D8');

// --- Etapa 0 del Modulo 2: items criticos observados ---
$items = array_fill_keys(exante::checklist_ids(), ['estado' => exante::CUMPLE]);
local_chatbot_verificar(R::dims_etapa0($items) === ['dims' => [], 'detalle' => []], 'sin ítems críticos observados no hay brecha');
$items['c1_3'] = ['estado' => exante::PARCIAL, 'forma' => true];
$items['c6_1'] = ['estado' => exante::NO_CUMPLE];
local_chatbot_verificar(R::dims_etapa0($items)['dims'] === [], 'una diferencia de forma o un ítem no crítico no cuentan');
$items['c2_2'] = ['estado' => exante::NO_CUMPLE];
$items['c9_2'] = ['estado' => exante::PARCIAL];
local_chatbot_verificar(R::dims_etapa0($items) === ['dims' => ['D1' => 'brecha'], 'detalle' => ['c2_2' => 'no_cumple', 'c9_2' => 'parcial']],
    'ítems críticos observados: brecha en D1');

// --- Etapa 8 del Modulo 2: rubrica tecnica ---
$crit = [];
foreach (['r1' => 3, 'r2' => 2, 'r3' => 4, 'r4' => 3, 'r5' => 3, 'r6' => 4, 'r7' => 1, 'r8' => 3, 'r9' => 1] as $r => $p) {
    $crit[$r] = ['puntaje' => $p];
}
$e8 = R::dims_etapa8($crit);
local_chatbot_verificar($e8['dims'] === ['D1' => 'brecha', 'D2' => 'brecha', 'D3' => 'logro', 'D4' => 'brecha', 'D5' => 'logro', 'D6' => 'brecha'],
    'una dimensión con algún criterio en 1 o 2 es brecha; con todos en 3 o 4, logro; el criterio 9 no cuenta');
local_chatbot_verificar($e8['detalle']['D2'] === ['r1' => 3, 'r2' => 2, 'r4' => 3, 'r8' => 3] && !isset($e8['detalle']['D7']),
    'detalle de los criterios de cada dimensión');

// --- Fases 1 y 2 del Modulo 3: registro de la implementacion ---
$data = ['presentes' => '10', 'criterio1' => 'Aplica la técnica', 'ins1' => '1', 'bas1' => '2', 'ade1' => '5', 'ava1' => '2',
    'criterio2' => 'Registra los datos', 'ins2' => '3', 'bas2' => '3', 'ade2' => '3', 'ava2' => '1', 'val33' => '2', 'val34' => '4'];
$f12 = R::dims_fase12($data, ['c4_2' => ['estado' => 'cumple'], 'c4_5' => ['estado' => 'parcial'], 'c6_1' => ['estado' => 'cumple']]);
local_chatbot_verificar($f12['dims'] === ['D3' => 'brecha', 'D4' => 'logro', 'D5' => 'brecha', 'D6' => 'brecha'],
    'valoración 3.3 baja (D3), 3.4 alta (D4), un criterio bajo el 60 % (D5) y un ítem de evidencias observado (D6)');
local_chatbot_verificar($f12['detalle']['logro'] === ['Aplica la técnica' => 70.0, 'Registra los datos' => 40.0],
    'logro por criterio calculado con (Adecuado + Avanzado) / presentes');
$data['ade2'] = '5';
$data['ins2'] = '1';
$f12 = R::dims_fase12($data, ['c4_2' => ['estado' => 'cumple'], 'c4_5' => ['estado' => 'cumple'], 'c6_1' => ['estado' => 'cumple']]);
local_chatbot_verificar($f12['dims']['D5'] === 'logro' && $f12['dims']['D6'] === 'logro', 'con todos los criterios sobre 60 % y las evidencias en orden, logro');
local_chatbot_verificar(R::dims_fase12(['val33' => ''], [])['dims'] === [], 'sin datos no hay dimensiones');

// --- Reglas de actualizacion (seccion 6.2) ---
$metas = [local_chatbot_meta(1, 'D8', P::PENDIENTE, 'alta'), local_chatbot_meta(2, 'D7', P::EN_CURSO, 'alta'),
    local_chatbot_meta(3, 'D5', P::EVIDENCIA, 'media'), local_chatbot_meta(4, 'D4', P::ESPERA, 'media')];
$ef = R::effects(R::M2_ETAPA8, ['D5' => 'brecha'], $metas);
local_chatbot_verificar($ef === [['tipo' => R::PRIORIDAD, 'dim' => 'D5', 'metaid' => 3, 'de' => 'media', 'a' => 'alta']],
    'brecha en una dimensión con meta: sube su prioridad (de media a alta)');
local_chatbot_verificar(R::effects(R::M2_ETAPA8, ['D8' => 'brecha'], $metas) === [], 'si la meta ya es alta, no hay efecto');
local_chatbot_verificar(R::effects(R::M2_ETAPA8, ['D2' => 'brecha'], $metas) === [['tipo' => R::ESPERA, 'dim' => 'D2', 'metaid' => 0, 'de' => '',
    'a' => 'media']], 'brecha nueva con tres metas: queda en espera');
local_chatbot_verificar(R::effects(R::M2_ETAPA8, ['D4' => 'brecha'], $metas) === [], 'una brecha que ya está en espera no se repite');
$dos = array_slice($metas, 1);
local_chatbot_verificar(R::effects(R::M2_ETAPA8, ['D4' => 'brecha', 'D2' => 'brecha', 'D1' => 'brecha'], $dos) === [
    ['tipo' => R::NUEVA_META, 'dim' => 'D4', 'metaid' => 4, 'de' => '', 'a' => 'media'],
    ['tipo' => R::ESPERA, 'dim' => 'D2', 'metaid' => 0, 'de' => '', 'a' => 'media'],
    ['tipo' => R::ESPERA, 'dim' => 'D1', 'metaid' => 0, 'de' => '', 'a' => 'media']],
    'con dos metas: la primera brecha pasa a meta (la que estaba en espera) y las demás quedan en espera');
local_chatbot_verificar(R::effects(R::M2_ETAPA8, ['D7' => 'logro', 'D3' => 'logro'], $metas) === [
    ['tipo' => R::COMPLETAR, 'dim' => 'D7', 'metaid' => 2, 'de' => '', 'a' => '']], 'logro en una dimensión con meta: se propone completarla');
$completa = [local_chatbot_meta(5, 'D6', P::COMPLETADA)];
local_chatbot_verificar(R::effects(R::M2_ETAPA8, ['D6' => 'logro'], $completa) === []
    && R::effects(R::M2_ETAPA8, ['D6' => 'brecha'], $completa)[0]['tipo'] === R::NUEVA_META,
    'una meta completada no se vuelve a completar; una brecha nueva en esa dimensión crea otra meta');
local_chatbot_verificar(R::effects(R::M2_ETAPA8, ['D1' => 'brecha'], [local_chatbot_meta(6, 'D1', P::PENDIENTE, 'profundizacion')])[0]['a']
    === 'media', 'la prioridad sube un paso: de profundización a media');
local_chatbot_verificar(R::effects(R::M2_ETAPA8, [], $metas) === [], 'un resultado sin brechas ni logros no publica nada');
$f4 = R::effects(R::M3_FASE4, [], $metas);
local_chatbot_verificar(count($f4) === 2 && $f4[0] === ['tipo' => R::CONTRASTE, 'dim' => 'D7', 'metaid' => 2, 'de' => '', 'a' => '']
    && $f4[1]['metaid'] === 1, 'el documento de reflexión se contrasta con las metas de D7 y D8');
local_chatbot_verificar(R::effects(R::M3_FASE4, [], [])[0]['metaid'] === 0, 'sin metas de D7 y D8, el contraste puede agregar una');

// --- Frases de los efectos ---
local_chatbot_verificar(R::effect_text($ef[0]) === 'Sube la prioridad de la meta de D5. Realimentación del aprendizaje de media a alta.'
    && strpos(R::effect_text(['tipo' => R::ESPERA, 'dim' => 'D2', 'metaid' => 0, 'de' => '', 'a' => 'media']), 'queda en espera') !== false
    && strpos(R::effect_text($f4[0]), 'Contrastar la meta de D7') === 0, 'cada efecto en una frase');

// --- Propuesta del asistente ---
$efs = [['tipo' => R::NUEVA_META, 'dim' => 'D3', 'metaid' => 0, 'de' => '', 'a' => 'media'],
    ['tipo' => R::PRIORIDAD, 'dim' => 'D5', 'metaid' => 3, 'de' => 'media', 'a' => 'alta']];
$json = ['texto' => "## Resultado\nSu diseño...", 'metas' => ['D3' => ['meta' => 'Usar estudio de casos en la sesión 2.', 'evidencia' => 'Pauta',
    'plazo' => 'Semana 2'], 'D9' => ['meta' => 'x']]];
$p = R::parse_proposal(json_encode($json), $efs);
local_chatbot_verificar($p !== null && array_keys($p['metas']) === ['D3'] && $p['fase4'] === [], 'lee la propuesta: la meta nueva y nada más');
unset($json['metas']['D3']);
local_chatbot_verificar(R::parse_proposal(json_encode($json), $efs) === null && R::parse_proposal('{"metas": {}}', $efs) === null,
    'sin la meta nueva o sin texto, la propuesta no sirve');
$json = ['texto' => 'Contraste', 'fase4' => ['D7' => 'reemplazar', 'D8' => 'nueva'], 'metas' => ['D7' => ['meta' => 'Diario semanal'],
    'D8' => ['meta' => 'Plan de mejora']]];
$p = R::parse_proposal(json_encode($json), $f4);
local_chatbot_verificar($p['fase4'] === ['D7' => 'reemplazar', 'D8' => 'mantener'] && array_keys($p['metas']) === ['D7'],
    'en la Fase 4 solo valen las decisiones posibles («nueva» no, si D8 ya tiene meta)');
$json['fase4'] = ['D7' => 'reemplazar'];
$json['metas'] = [];
local_chatbot_verificar(R::parse_proposal(json_encode($json), $f4)['fase4']['D7'] === 'mantener', 'reemplazar sin la meta nueva queda en mantener');
local_chatbot_verificar(R::parse_proposal(json_encode(['texto' => 'X', 'fase4' => ['D7' => 'nueva'], 'metas' => ['D7' => ['meta' => 'M']]]),
    R::effects(R::M3_FASE4, [], []))['fase4']['D7'] === 'nueva', 'sin meta en D7, puede agregarse la del documento de reflexión');

// --- Huella y textos ---
local_chatbot_verificar(R::fingerprint(R::M2_ETAPA8, 5, $e8['dims'], $e8['detalle']) === R::fingerprint(R::M2_ETAPA8, 5, $e8['dims'], $e8['detalle'])
    && R::fingerprint(R::M2_ETAPA8, 5, $e8['dims'], $e8['detalle']) !== R::fingerprint(R::M2_ETAPA8, 6, $e8['dims'], $e8['detalle'])
    && strlen(R::fingerprint(R::M2_ETAPA0, 1, [], [])) === 40, 'la huella identifica el resultado: el mismo no se propone dos veces');
local_chatbot_verificar(R::dims_text($ef, ['D1' => 'brecha']) === 'D1,D5' && strlen(R::dims_text([], array_fill_keys(['D1', 'D2', 'D3', 'D4',
    'D5', 'D6', 'D7', 'D8'], 'brecha'))) <= 40, 'dimensiones en texto corto para el registro');
$t = R::result_text(['fuente' => R::M2_ETAPA8, 'titulo' => 'Plan X · Módulo Y', 'detalle' => $e8['detalle']]);
local_chatbot_verificar(strpos($t, 'Módulo 2 · Etapa 8 (rúbrica técnica del diseño) · Plan X · Módulo Y') === 0
    && strpos($t, '- D4: criterio 6 «Plan de evaluación»: 4; criterio 7 «Instrumentos evaluativos»: 1') !== false, 'el resultado en texto (Etapa 8)');
$t = R::result_text(['fuente' => R::M2_ETAPA0, 'detalle' => ['c2_2' => 'no_cumple']]);
local_chatbot_verificar(strpos($t, 'Ítem crítico observado: Los criterios de evaluación están completos') !== false && strpos($t, '(no cumple)') !== false,
    'el resultado en texto (Etapa 0)');
$t = R::result_text(['fuente' => R::M3_FASE12, 'detalle' => $f12['detalle'] + ['val33' => 2], 'ajuste' => 'Acciones remediales']);
local_chatbot_verificar(strpos($t, 'Valoración 3.3 (se aplicaron las estrategias didácticas planificadas): 2 de 4') !== false
    && strpos($t, 'Tipo de ajuste decidido (Fase 2): Acciones remediales') !== false, 'el resultado en texto (Módulo 3, Fases 1 y 2)');

// --- Pedido al asistente ---
local_chatbot_verificar(A::task_of('articulacion') === ['n6', 'p6', 0, 0] && in_array('n6', kb_router::all_tasks(), true),
    'la propuesta usa la pestaña 6 del prompt maestro y la tarea n6 de la librería');
$pr = A::build_prompt('articulacion', ['perfil' => 'P11', 'articulacion' => "RESULTADO:\nX"]);
local_chatbot_verificar(strpos($pr, nucleo_prompt::BLOQUES['p6']) !== false && strpos($pr, A::PLATAFORMA_TIPO['articulacion']) !== false
    && strpos($pr, "RESULTADO DE LOS MÓDULOS 2 Y 3 Y CAMBIOS CALCULADOS POR LA PLATAFORMA:\nRESULTADO:\nX") !== false,
    'pedido: pestaña 6, formato JSON, resultado y cambios calculados');
local_chatbot_verificar(strpos(A::PLATAFORMA_TIPO['articulacion'], 'sin agregar ni quitar cambios') !== false
    && strpos(A::PLATAFORMA_TIPO['articulacion'], 'nunca se usan para sancionar') !== false
    && strpos(A::PLATAFORMA_TIPO['articulacion'], 'Próximo paso en la suite') !== false,
    'los cambios son de la plataforma, sin sanción y con el próximo paso en la suite');

// --- Listas pegadas al parrafo (se vieron en la prueba con la IA real) y origen de las metas ---
local_chatbot_verificar(A::list_spacing("Resultado:\n- D1: nivel 3\n- D3: nivel 2") === "Resultado:\n\n- D1: nivel 3\n- D3: nivel 2"
    && A::list_spacing("Se proponen:\n1. Completar\n2. Esperar") === "Se proponen:\n\n1. Completar\n2. Esperar"
    && A::list_spacing("Texto. \n* EVIDENCIA: 45 %") === "Texto. \n\n* EVIDENCIA: 45 %",
    'una lista pegada al párrafo anterior recibe su línea en blanco');
$igual = ["| a | b |\n- x", "**Situación:** texto\n**Preguntas:** otra", "- a\n  sigue\n- b", "## Título\n- a", "Párrafo\n\n- a"];
local_chatbot_verificar(array_map([A::class, 'list_spacing'], $igual) === $igual, 'tablas, negritas, continuaciones y listas ya separadas no cambian');
$plan = ['metas' => ['D3' => ['prioridad' => 'media', 'apoyo' => 'microcapsula', 'origen' => 'articulación: Módulo 2 · Etapa 8']],
    'espera' => [], 'fortalezas' => [], 'semanas' => 6];
local_chatbot_verificar(strpos(P::to_text([], $plan), '- D3 · prioridad media · apoyo: microcapsula · evidencia de origen: articulación: Módulo 2 · Etapa 8')
    !== false, 'al redactar una meta que entró por la articulación, el asistente recibe su origen');

// --- Cadenas ---
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$claves = ['nucleom2curso_setting', 'nucleom3curso_setting', 'nc_art_aceptar', 'nc_art_descartar', 'nc_art_propuestas_titulo'];
foreach (R::DECISIONES as $d) {
    $claves[] = 'nc_art_dec_' . $d;
}
foreach ([R::ACEPTADA, R::EDITADA, R::DESCARTADA, R::SIN_EFECTO] as $e) {
    $claves[] = 'nc_art_estado_' . $e;
}
$faltan = array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k], $en[$k]);
});
local_chatbot_verificar(!$faltan, 'cadenas de la pestaña 6 en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));

// --- La tarea de cada hora procesa los resultados nuevos (Especificacion TI, seccion 4, flujo 9, y seccion 6) ---
$tarea = (string) file_get_contents(__DIR__ . '/../classes/task/send_nucleo_notices.php');
$antes = strpos($tarea, "ux::on('avisosnucleo')");
local_chatbot_verificar(strpos($tarea, 'nucleo_articulacion::scan($userid, $courseid)') !== false
    && strpos($tarea, 'nucleo_asistente::run((int) $p->id, $userid)') !== false,
    'la tarea de cada hora revisa los resultados nuevos y el asistente redacta su propuesta, sin esperar a que la persona abra la pestaña 6');
local_chatbot_verificar($antes !== false && strpos($tarea, "!\\local_chatbot\\ux::on('nucleo') || !\\local_chatbot\\ux::on('avisosnucleo')") === false
    && strpos($tarea, "estado = ?") !== false && strpos($tarea, 'MAX_PROPUESTAS') !== false,
    'la revisión depende solo del interruptor «nucleo» (no del de avisos), solo con el PDP validado y con un tope por pasada');

echo ($fallidos ? "FALLAS: {$fallidos} de {$total}\n" : "OK: {$total} verificaciones de la Fase 5 del Núcleo (articulación)\n");
exit($fallidos ? 1 : 0);
