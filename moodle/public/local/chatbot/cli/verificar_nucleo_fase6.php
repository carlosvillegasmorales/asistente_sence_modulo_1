<?php
/**
 * Verifica la Fase 6 del Modulo 1 «Nucleo del Ecosistema»: el tablero (Arquitectura, seccion 10) con sus tres vistas, los avisos
 * de pendientes y la encuesta de utilidad. Los hechos de cada persona (facts()), los avisos (notices(), due()), los agregados del
 * programa sin nombres (program()), la calidad del agente (agent()) y el registro de la tarea, del proveedor de mensajes y de
 * los interruptores. Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_fase6.php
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
require_once(__DIR__ . '/../classes/tablero_nucleo.php');

use local_chatbot\nucleo;
use local_chatbot\nucleo_pdp as P;
use local_chatbot\tablero_nucleo as T;
use local_chatbot\ux;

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

$ahora = 1800000000;
$dia = 86400;
$porcriterio = static function(array $malas = []): array {
    return ['4.1' => ['total' => 3, 'incorrectas' => []], '4.2' => ['total' => 4, 'incorrectas' => $malas],
        '4.3' => ['total' => 3, 'incorrectas' => []]];
};
$diag = ['estado' => nucleo::ENVIADO, 'result' => ['dimensiones' => ['D1' => ['final' => 'avanzado', 'alertas' => []],
    'D8' => ['final' => 'inicial', 'alertas' => ['brecha_no_percibida']]], 'prioridades' => ['D8']]];
$paginas = [];
foreach ([1, 2, 3, 4] as $u) {
    foreach ([1, 2, 3] as $e) {
        $paginas[] = ['id' => 10 * $u + $e, 'tipo' => 'u' . $u . 'e' . $e, 'estado' => nucleo::ACEPTADO, 'revisar' => 0, 'revisar_ok' => 1,
            'revisar_mod' => 0];
    }
}
$paginas[] = ['id' => 90, 'tipo' => 'proyecto', 'estado' => 'borrador', 'revisar' => 2, 'revisar_ok' => 0, 'revisar_mod' => 1];
$paginas[] = ['id' => 91, 'tipo' => 'casobreve', 'estado' => 'borrador', 'revisar' => 0, 'revisar_ok' => 0, 'revisar_mod' => 0];
$intentos = [];
foreach ([1, 2, 3, 4] as $u) {
    $intentos[] = ['unidad' => $u, 'numero' => 1, 'porcriterio' => $u === 4 ? $porcriterio([7, 8]) : []];
}
$intentos[] = ['unidad' => 4, 'numero' => 2, 'porcriterio' => $porcriterio([])];
$crit = [];
foreach ([1 => 3, 2 => 3, 3 => 4, 4 => 3, 5 => 3, 6 => 1, 7 => 2] as $c => $n) {
    $crit[$c] = ['nivel' => $n];
}
$d = ['userid' => 7, 'perfil_ok' => true, 'diag' => $diag, 'paginas' => $paginas, 'intentos' => $intentos,
    'proyectos' => [['version' => 1, 'estado' => nucleo::EVALUADO, 'total' => 19, 'banda' => 'Integración parcial',
        'evaluacion' => ['criterios' => $crit]]],
    'pdp' => ['id' => 5, 'estado' => nucleo::PROPUESTA, 'timecreated' => $ahora - 10 * $dia, 'aceptadas' => [51 => 1],
        'metas' => [['id' => 51, 'estado' => P::EN_CURSO, 'origen' => 'pdp'], ['id' => 52, 'estado' => P::COMPLETADA, 'origen' => 'pdp'],
        ['id' => 53, 'estado' => P::DESCARTADA, 'origen' => 'pdp'], ['id' => 54, 'estado' => P::ESPERA, 'origen' => 'pdp'],
        ['id' => 55, 'estado' => P::PENDIENTE, 'origen' => 'articulacion']]],
    'ajustes' => [['paginaid' => 11], ['paginaid' => 12], ['paginaid' => 90], ['paginaid' => 91], ['paginaid' => 999]],
    'resultados' => [['id' => 3, 'estado' => 'aceptada'], ['id' => 4, 'estado' => 'pendiente'], ['id' => 6, 'estado' => 'pendiente']],
    'encuesta' => null, 'actividad' => $ahora - 9 * $dia];
$h = T::facts($d);

// --- Hechos de una persona ---
local_chatbot_verificar($h['pasos'][1] && $h['pasos'][2] && $h['pasos'][3] && $h['pasos'][4] && !$h['pasos'][5] && !$h['cerrado'],
    'avance: perfil, diagnóstico, ruta y proyecto hechos; PDP sin validar; módulo abierto');
local_chatbot_verificar($h['siguiente'][2] === 5 && count(array_unique($h['etapas'][2])) === 3 && $h['unidades'] === [1, 2, 3, 4],
    'próximo paso en la pestaña 5; etapas y quizzes por unidad');
local_chatbot_verificar($h['niveles'] === ['D1' => 'avanzado', 'D8' => 'inicial'] && $h['alertas']['D8'] === ['brecha_no_percibida']
    && $h['prioridades'] === ['D8'], 'nivel, alertas y prioridades por dimensión');
local_chatbot_verificar($h['quiz']['4.2']['brecha'] && !$h['quiz']['4.1']['brecha'], 'quiz por criterio con el primer intento (no el segundo)');
local_chatbot_verificar($h['proyecto']['evaluado'] && $h['proyecto']['total'] === 19 && $h['proyecto']['niveles'][6] === 1
    && $h['proyecto']['versiones'] === 1, 'proyecto: la última versión evaluada');
local_chatbot_verificar($h['pdp']['propuestas'] === 4 && $h['pdp']['aceptadas'] === 1 && $h['pdp']['completadas'] === 1
    && $h['pdp']['descartadas'] === 1 && $h['pdp']['espera'] === 1 && $h['pdp']['articulacion'] === 1,
    'metas del PDP: propuestas (sin las en espera), aceptadas, completadas, descartadas y por articulación');
local_chatbot_verificar($h['ajustes'] === ['ruta' => 2, 'proyecto' => 1, 'apoyos' => 1, 'otro' => 1], 'ajustes pedidos por producto');
local_chatbot_verificar($h['marcas'] === ['pendientes' => 2, 'confirmadas' => 12, 'corregidas' => 1, 'paginas' => 1],
    'marcas REVISAR pendientes, confirmadas y corregidas');
local_chatbot_verificar($h['articulacion'] === ['aceptada' => 1, 'pendiente' => 2] && $h['articulacion_pendientes'] === [4, 6],
    'propuestas de articulación por estado');
local_chatbot_verificar(T::product_of('u3e2') === 'ruta' && T::product_of('desafiofb') === 'apoyos' && T::product_of('x') === 'otro',
    'producto de cada tipo de página');

// --- Avisos ---
$plazos = ['detenido' => 7, 'pdp' => 7];
$av = T::notices($h, $ahora, $plazos);
local_chatbot_verificar(array_column($av, 'tipo') === ['marcas', 'revision', 'pdp', 'articulacion', 'detenido'],
    'avisos: datos por confirmar, versión revisada (criterio inicial), PDP sin validar, propuestas y proceso detenido');
local_chatbot_verificar($av[1]['a']['criterios'] === [6] && $av[2]['a']['dias'] === 10 && $av[3]['clave'] === 'articulacion-6'
    && $av[4]['clave'] === 'detenido-5-0', 'datos de cada aviso y clave única por asunto');
local_chatbot_verificar(T::notices($h, $ahora - 5 * $dia, $plazos)[2]['tipo'] !== 'pdp', 'el aviso del PDP espera su plazo');
$enviados = ['marcas-2' => $ahora - $dia, 'pdp-5' => $ahora - 8 * $dia, 'detenido-5-0' => $ahora - 3 * $dia];
local_chatbot_verificar(array_column(T::due($av, $enviados, $ahora, $plazos), 'tipo') === ['revision', 'pdp', 'articulacion'],
    'se envían los nuevos y los repetibles con su plazo cumplido (el PDP sí; el detenido aún no; las marcas ya)');
$cerrado = $d;
$cerrado['pdp']['estado'] = nucleo::VALIDADO;
$cerrado['paginas'] = array_slice($paginas, 0, 12);
$cerrado['resultados'] = [];
$hc = T::facts($cerrado);
local_chatbot_verificar($hc['cerrado'] && array_column(T::notices($hc, $ahora, $plazos), 'tipo') === ['encuesta'],
    'con el módulo cerrado: sin aviso de proceso detenido ni de versión revisada; encuesta pendiente');
$cerrado['encuesta'] = ['utilidad' => 4, 'comentario' => 'Me sirvió el PDP.'];
local_chatbot_verificar(T::notices(T::facts($cerrado), $ahora, $plazos) === [], 'con la encuesta respondida, sin avisos');

// --- Programa y calidad del agente ---
$hechos = [$h, T::facts($cerrado), T::facts(['userid' => 9, 'perfil_ok' => true, 'diag' => [], 'actividad' => $ahora])];
$p = T::program($hechos, 5);
local_chatbot_verificar($p['personas'] === 3 && $p['inscritos'] === 5 && $p['pestanas'][1] === 3 && $p['pestanas'][4] === 2
    && $p['pestanas'][5] === 1 && $p['pestanas'][6] === 1, 'finalización por pestaña (la 6 cuenta los módulos cerrados)');
local_chatbot_verificar($p['niveles']['D8'] === ['inicial' => 2] && $p['alertas']['D8'] === ['brecha_no_percibida' => 2]
    && $p['quiz']['4.2'] === ['respondieron' => 2, 'brecha' => 2], 'niveles, alertas y errores en quizzes por criterio');
local_chatbot_verificar($p['rubrica'][6] === [1 => 2] && $p['medias'][3] === 4.0 && $p['bandas'] === ['Integración parcial' => 2]
    && $p['revisadas'] === 0, 'calidad de los proyectos por criterio, promedio y nivel de integración');
local_chatbot_verificar($p['metas']['propuestas'] === 8 && $p['metas']['completadas'] === 2, 'metas propuestas y completadas del programa');
$a = T::agent($hechos);
local_chatbot_verificar($a['ajustes']['ruta'] === 4 && $a['marcas']['confirmadas'] === 24 && $a['marcas']['corregidas'] === 1
    && $a['marcas']['pct_corregidas'] === 4, 'ajustes por producto y marcas confirmadas o corregidas');
local_chatbot_verificar($a['utilidad']['n'] === 1 && $a['utilidad']['media'] === 4.0 && $a['utilidad']['distribucion'][4] === 1
    && $a['utilidad']['comentarios'] === ['Me sirvió el PDP.'], 'percepción de utilidad, sin nombres');
local_chatbot_verificar(T::agent([])['marcas']['pct_corregidas'] === null && T::program([], 0)['personas'] === 0, 'sin datos no falla');

// --- Encuesta ---
local_chatbot_verificar(T::clean_survey('4', ' Bien ') === ['utilidad' => 4, 'comentario' => 'Bien'] && T::clean_survey(0, '') === null
    && T::clean_survey(6, '') === null && T::clean_survey('x', '') === null, 'la encuesta acepta solo 1 a 5');

// --- Paginas pedidas en segundo plano (se vio en la prueba de las pantallas) ---
local_chatbot_verificar(!\local_chatbot\nucleo_asistente::stale('pendiente', $ahora - 3600, $ahora)
    && \local_chatbot\nucleo_asistente::stale('procesando', $ahora - 3600, $ahora)
    && !\local_chatbot\nucleo_asistente::stale('procesando', $ahora - 60, $ahora)
    && !\local_chatbot\nucleo_asistente::stale('listo', $ahora - 3600, $ahora),
    'una página pendiente espera a que la persona la abra; solo se da por caída la que empezó y lleva demasiado');

// --- Registro en Moodle ---
local_chatbot_verificar(ux::DEFAULTS['tableronucleo'] === 1 && ux::DEFAULTS['avisosnucleo'] === 1, 'interruptores del tablero y de los avisos');
local_chatbot_verificar(strpos((string) file_get_contents(__DIR__ . '/../db/tasks.php'), "local_chatbot\\task\\send_nucleo_notices") !== false
    && is_file(__DIR__ . '/../classes/task/send_nucleo_notices.php'), 'tarea programada de los avisos registrada');
local_chatbot_verificar(strpos((string) file_get_contents(__DIR__ . '/../db/messages.php'), "'avisonucleo'") !== false,
    'proveedor de mensajes «avisonucleo» registrado');
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$claves = ['messageprovider:avisonucleo', 'task_send_nucleo_notices', 'ux_tableronucleo', 'ux_avisosnucleo', 'nc_tablero',
    'nucleoplazodetenido_setting', 'nucleoplazopdp_setting', 'nc_av_asunto'];
foreach (T::AVISOS as $t) {
    $claves[] = 'nc_av_' . $t;
}
foreach (T::UTILIDAD as $u) {
    $claves[] = 'nc_encuesta_' . $u;
}
foreach (array_unique(array_merge(array_values(T::PRODUCTOS), ['ruta', 'otro'])) as $g) {
    $claves[] = 'nc_tablero_producto_' . $g;
}
$faltan = array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k], $en[$k]);
});
local_chatbot_verificar(!$faltan, 'cadenas de la Fase 6 en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));

echo ($fallidos ? "FALLAS: {$fallidos} de {$total}\n" : "OK: {$total} verificaciones de la Fase 6 del Núcleo (tablero y avisos)\n");
exit($fallidos ? 1 : 0);
