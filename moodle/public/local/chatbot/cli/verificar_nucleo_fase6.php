<?php
/**
 * Verifica la Fase 6 del Modulo 1 «Nucleo del Ecosistema»: el tablero segun la «Propuesta de dashboard del Modulo 1» del
 * cliente (documento 9). Los hechos de cada persona (fuentes de la seccion 1), los diez avisos de la vista individual (seccion
 * 4), los indicadores A a F de la vista acumulada con sus filtros y el minimo de cinco personas (secciones 2 y 3), la calidad del
 * agente (grupo G), las siete alertas (seccion 5) y la encuesta breve de ocho preguntas (seccion 6). Tambien los datos nuevos que
 * el tablero necesita: la pregunta interactiva de la microcapsula, la regla que impide un ajuste y la fecha limite de una meta.
 * Sin base de datos.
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
use local_chatbot\nucleo_asistente as A;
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

// --- Fecha limite de una meta ---
local_chatbot_verificar(T::deadline('Semana 4', $ahora) === $ahora + 28 * $dia && T::deadline('semana n.º 2 del curso', $ahora) === $ahora + 14 * $dia
    && T::deadline('Semana 4', 0) === null && T::deadline('al cierre', $ahora) === null
    && T::deadline('12-03-2027', 0) === mktime(23, 59, 59, 3, 12, 2027) && T::deadline('31/02/2027', 0) === null,
    'plazo de una meta: «Semana N» desde la validación del PDP o una fecha; lo demás no se lee');

// --- Hechos de una persona ---
$porcriterio = static function(array $malas = []): array {
    return ['4.1' => ['total' => 3, 'incorrectas' => []], '4.2' => ['total' => 4, 'incorrectas' => $malas],
        '4.3' => ['total' => 3, 'incorrectas' => []]];
};
$paginas = [];
foreach ([1, 2, 3, 4] as $u) {
    foreach ([1, 2, 3] as $e) {
        $paginas[] = ['id' => 10 * $u + $e, 'tipo' => 'u' . $u . 'e' . $e, 'estado' => nucleo::ACEPTADO, 'generacion' => 'listo',
            'respuesta' => $e === 2 && $u <= 3 ? 'Mi análisis' : '', 'revisar' => 0, 'revisar_ok' => 1, 'revisar_mod' => 0,
            'timeaccepted' => $ahora - 50 * $dia, 'contexto' => []];
    }
}
$paginas[] = ['id' => 90, 'tipo' => 'proyecto', 'estado' => 'borrador', 'generacion' => 'listo', 'respuesta' => '', 'revisar' => 2,
    'revisar_ok' => 0, 'revisar_mod' => 2, 'timeaccepted' => 0, 'contexto' => []];
$paginas[] = ['id' => 91, 'tipo' => 'microcapsula', 'estado' => 'borrador', 'generacion' => 'listo', 'respuesta' => 'c', 'revisar' => 0,
    'revisar_ok' => 0, 'revisar_mod' => 0, 'timeaccepted' => 0, 'contexto' => ['correcta' => 'c']];
$paginas[] = ['id' => 92, 'tipo' => 'desafiofb', 'estado' => 'borrador', 'generacion' => 'listo', 'respuesta' => '', 'revisar' => 0,
    'revisar_ok' => 0, 'revisar_mod' => 0, 'timeaccepted' => 0, 'contexto' => ['logro' => true]];
$intentos = [];
foreach ([1, 2, 3, 4] as $u) {
    $intentos[] = ['unidad' => $u, 'numero' => 1, 'porcriterio' => $u === 4 ? $porcriterio([7, 8]) : ($u === 1
        ? ['1.1' => ['total' => 2, 'incorrectas' => [1]]] : []), 'timecreated' => $ahora - 45 * $dia];
}
$crit = [];
foreach ([1 => 3, 2 => 3, 3 => 4, 4 => 3, 5 => 3, 6 => 1, 7 => 2] as $c => $n) {
    $crit[$c] = ['nivel' => $n];
}
$autoev = ['g1' => 3, 'g2' => 3, 'g3' => 4, 'g4' => 3, 'g5' => 3, 'g6' => 3, 'g7' => 1];
$validado = $ahora - 35 * $dia;
$d = ['userid' => 7, 'inicio' => $ahora - 60 * $dia, 'perfil' => ['p1' => 'facilitador', 'p3' => 'salud', 'p5' => 'presencial',
    'p8' => '4a7', 'p9' => 'breve', 'p12' => '1a2'], 'perfil_ok' => true, 'perfil_fin' => $ahora - 58 * $dia, 'grupos' => [3],
    'organismo' => 'OTEC Sur',
    'diag' => ['estado' => nucleo::ENVIADO, 'timesubmitted' => $ahora - 55 * $dia, 'f' => ['D8', 'D5'], 'result' => ['dimensiones' => [
        'D1' => ['declarado' => 'avanzado', 'demostrado' => 'avanzado', 'final' => 'avanzado', 'alertas' => []],
        'D2' => ['declarado' => 'inicial', 'demostrado' => 'inicial', 'final' => 'inicial', 'alertas' => []],
        'D8' => ['declarado' => 'avanzado', 'demostrado' => 'inicial', 'final' => 'inicial', 'alertas' => ['brecha_no_percibida']]],
        'prioridades' => ['D8']]],
    'paginas' => $paginas, 'intentos' => $intentos,
    'proyectos' => [['id' => 70, 'version' => 1, 'estado' => nucleo::EVALUADO, 'total' => 17, 'banda' => 'Integración parcial',
        'evaluacion' => ['criterios' => $crit], 'datos' => $autoev, 'timemodified' => $ahora - 40 * $dia],
        ['id' => 71, 'version' => 2, 'estado' => nucleo::EVALUADO, 'total' => 19, 'banda' => 'Integración parcial',
        'evaluacion' => ['criterios' => $crit], 'datos' => $autoev, 'timemodified' => $ahora - 38 * $dia]],
    'pdp' => ['id' => 5, 'estado' => nucleo::VALIDADO, 'preferencia' => 'plantillas', 'timecreated' => $ahora - 37 * $dia,
        'timevalidated' => $validado, 'sintesis' => ['aceptadas' => [51 => 1, 52 => 1, 55 => 1], 'editadas' => [52 => 1],
        'completadas_por' => [52 => 'articulacion']],
        'metas' => [['id' => 51, 'dimension' => 'D8', 'prioridad' => 'alta', 'estado' => P::EN_CURSO, 'meta' => 'M', 'plazo' => 'Semana 4',
            'apoyo' => 'microcapsula', 'origen' => 'pdp', 'timemodified' => $ahora - 10 * $dia],
        ['id' => 52, 'dimension' => 'D7', 'prioridad' => 'alta', 'estado' => P::COMPLETADA, 'meta' => 'M', 'plazo' => 'Semana 2',
            'apoyo' => 'desafio', 'origen' => 'pdp', 'timemodified' => $validado + 10 * $dia],
        ['id' => 53, 'dimension' => 'D5', 'prioridad' => 'media', 'estado' => P::PENDIENTE, 'meta' => 'M', 'plazo' => 'Semana 6',
            'apoyo' => 'casobreve', 'origen' => 'pdp', 'timemodified' => $validado],
        ['id' => 54, 'dimension' => 'D4', 'prioridad' => 'media', 'estado' => P::ESPERA, 'meta' => '', 'plazo' => '', 'apoyo' => null,
            'origen' => 'pdp', 'timemodified' => $validado],
        ['id' => 55, 'dimension' => 'D3', 'prioridad' => 'media', 'estado' => P::PENDIENTE, 'meta' => 'M', 'plazo' => 'Semana 3',
            'apoyo' => null, 'origen' => 'articulacion', 'timemodified' => $validado]]],
    'ajustes' => [['paginaid' => 11, 'estado' => 'aplicado', 'motivo' => 'Más corto', 'timecreated' => $ahora - 50 * $dia],
        ['paginaid' => 11, 'estado' => 'rechazado', 'motivo' => 'Cambie el aprendizaje esperado', 'timecreated' => $ahora - 49 * $dia],
        ['paginaid' => 90, 'estado' => 'aplicado', 'motivo' => 'Revise el criterio 4', 'timecreated' => $ahora - 39 * $dia]],
    'resultados' => [['id' => 3, 'fuente' => 'm2_etapa8', 'estado' => 'aceptada', 'timecreated' => $ahora - 20 * $dia],
        ['id' => 4, 'fuente' => 'm2_etapa0', 'estado' => 'pendiente', 'timecreated' => $ahora - 9 * $dia],
        ['id' => 5, 'fuente' => 'm3_fase12', 'estado' => 'sin_efecto', 'timecreated' => $ahora - 9 * $dia]],
    'encuesta' => null, 'm2' => ['inicio' => $validado + 4 * $dia, 'etapa8' => [26, 30]], 'actividad' => $ahora - 9 * $dia];
$h = T::facts($d, $ahora);
local_chatbot_verificar($h['pasos'][5] && $h['cerrado'] && $h['organismo'] === 'OTEC Sur' && $h['grupos'] === [3]
    && $h['sector'] === 'salud' && $h['modalidad'] === 'presencial', 'hechos: avance, organismo (institución), cohorte, sector y modalidad');
local_chatbot_verificar($h['tiempos'][1] === ['hab' => $ahora - 60 * $dia, 'fin' => $ahora - 58 * $dia, 'dias' => 2.0]
    && $h['tiempos'][2]['dias'] === 3.0 && $h['tiempos'][3]['dias'] === 10.0 && $h['tiempos'][4]['dias'] === 5.0
    && $h['tiempos'][5]['dias'] === 5.0, 'tiempo por pestaña: de la habilitación (fin de la anterior) a la finalización');
local_chatbot_verificar($h['calendario'][2] === ['desde' => 1, 'hasta' => 1] && isset($h['calendario'][5]),
    'calendario de la bienvenida para comparar (P12)');
local_chatbot_verificar($h['niveles']['D8'] === ['declarado' => 'avanzado', 'demostrado' => 'inicial', 'final' => 'inicial']
    && $h['partef'] === ['D8', 'D5'], 'niveles declarado, demostrado y final; prioridades declaradas (parte F)');
local_chatbot_verificar($h['quiz']['4.2']['correctas'] === 2 && $h['quiz']['4.2']['brecha'] && $h['mi_analisis'] === ['casos' => 4, 'con' => 3],
    'quiz por criterio con ítems correctos; uso de «Mi análisis»');
local_chatbot_verificar($h['coherencia'] === ['D1' => true], 'coherencia: D1 avanzado con brecha en el criterio 1.1 del quiz');
local_chatbot_verificar($h['proyecto']['version'] === 2 && $h['proyecto']['diferencia'] === 2 && $h['proyecto']['difieren'] === 2
    && $h['proyecto']['sobre'] === 1 && $h['proyecto']['sub'] === 1, 'proyecto: versión revisada (+2) y autoevaluación (1 sobre, 1 sub)');
$m51 = $h['metas'][0];
local_chatbot_verificar($m51['limite'] === $validado + 28 * $dia && $m51['vencida'] && !$m51['cumplida'] && $m51['pendiente']
    && $h['metas'][1]['cumplida'] && count($h['metas']) === 4, 'metas: fecha límite, vencida y cumplida a tiempo (sin las en espera)');
local_chatbot_verificar($h['pdp']['propuestas'] === 4 && $h['pdp']['aceptadas'] === 3 && $h['pdp']['sin_cambios'] === 2
    && $h['pdp']['por_articulacion'] === 1 && $h['pdp']['articulacion'] === 1 && $h['pdp']['espera'] === 1,
    'metas aceptadas, sin cambios, completadas por la articulación y en espera');
local_chatbot_verificar($h['apoyos']['microcapsula'] === ['publicados' => 1, 'abiertos' => 1] && $h['micro'] === ['respuestas' => 1, 'correctas' => 1]
    && $h['desafios'] === ['publicados' => 1, 'logrados' => 1], 'apoyos: abiertos, respuesta de la microcápsula y desafío logrado');
local_chatbot_verificar($h['ajustes']['ruta'] === ['solicitudes' => 2, 'regla' => 1] && $h['marcas']['proyecto']['publicadas'] === 4
    && $h['marcas']['proyecto']['corregidas'] === 2, 'ajustes por producto (uno explicado por una regla) y marcas publicadas');
local_chatbot_verificar($h['articulacion'] === ['m2_etapa8' => ['aceptada' => 1], 'm2_etapa0' => ['pendiente' => 1]]
    && $h['articulacion_pendientes'] === [4 => $ahora - 9 * $dia], 'propuestas de articulación por fuente (sin las sin efecto)');
local_chatbot_verificar($h['m2']['tras_pdp'] && $h['m2']['dias'] === 4.0 && $h['m2']['etapa8'] === 28.0 && $h['m2']['inicial16'] === 1,
    'Módulo 2: inicio 4 días después de validar el PDP, puntaje de la Etapa 8 y dimensiones D1 a D6 iniciales');

// --- Los diez avisos (seccion 4) ---
$plazos = T::PLAZOS;
$av = T::notices($h, $ahora, $plazos);
local_chatbot_verificar(array_column($av, 'clave') === ['quiz-1.1.4.2', 'meta-vencida-51', 'meta-proxima-53', 'meta-vencida-55', 'propuesta-4',
    'encuesta'], 'con el módulo cerrado: brecha en el quiz, plazos de metas (vencidos y próximo), propuesta sin responder y encuesta');
local_chatbot_verificar($av[2]['a']['dias'] === 7 && $av[0]['a']['criterios'] === ['1.1', '4.2'], 'datos de los avisos');
$nuevo = ['userid' => 8, 'inicio' => $ahora - 10 * $dia, 'perfil' => [], 'perfil_ok' => false, 'actividad' => $ahora - 10 * $dia];
local_chatbot_verificar(array_column(T::notices(T::facts($nuevo, $ahora), $ahora, $plazos), 'tipo') === ['ficha'], 'ficha incompleta');
$sindiag = $nuevo + [];
$sindiag['perfil_ok'] = true;
$sindiag['perfil_fin'] = $ahora - 9 * $dia;
local_chatbot_verificar(array_column(T::notices(T::facts($sindiag, $ahora), $ahora, $plazos), 'tipo') === ['diagnostico'], 'diagnóstico pendiente');
$ruta = $d;
$ruta['intentos'] = [];
$ruta['proyectos'] = [];
$ruta['pdp'] = null;
$ruta['resultados'] = [];
$hr = T::facts($ruta, $ahora);
local_chatbot_verificar(array_column(T::notices($hr, $ahora, $plazos), 'tipo') === ['unidad'] && $hr['siguiente'][2] === 3,
    'unidad detenida (sin confirmar la etapa siguiente en el plazo)');
$proy = $d;
$proy['proyectos'] = [];
$proy['pdp'] = null;
$proy['resultados'] = [];
local_chatbot_verificar(in_array('proyecto', array_column(T::notices(T::facts($proy, $ahora), $ahora, $plazos), 'tipo'), true),
    'proyecto pendiente');
$ini = $d;
array_pop($ini['proyectos']);
$ini['pdp']['estado'] = nucleo::PROPUESTA;
$tipos = array_column(T::notices(T::facts($ini, $ahora), $ahora, $plazos), 'tipo');
local_chatbot_verificar(in_array('inicial', $tipos, true) && in_array('pdp', $tipos, true) && !in_array('encuesta', $tipos, true),
    'criterio en nivel inicial (con una versión revisada posible) y PDP por validar');
$prox = $d;
$prox['pdp']['metas'][0]['plazo'] = 'Semana 6';
$prox['pdp']['timevalidated'] = $ahora - 38 * $dia;
$ap = array_values(array_filter(T::notices(T::facts($prox, $ahora), $ahora, $plazos), static function($a) {
    return $a['tipo'] === 'meta';
}));
local_chatbot_verificar($ap && $ap[0]['clave'] === 'meta-proxima-51' && $ap[0]['a']['dias'] === 4, 'plazo de una meta: faltan 7 días o menos');
$enviados = ['propuesta-4' => $ahora - 8 * $dia, 'quiz-1.1.4.2' => $ahora - 30 * $dia];
local_chatbot_verificar(array_column(T::due($av, $enviados, $ahora, $plazos), 'clave') === ['meta-vencida-51', 'meta-proxima-53', 'meta-vencida-55',
    'propuesta-4', 'encuesta'],
    'se envían los nuevos y los de plazo cumplido desde el último envío; los demás, una vez');

// --- Vista acumulada: filtros, minimo y grupos A a F ---
$hechos = [$h, T::facts($ini, $ahora), T::facts($sindiag, $ahora)];
local_chatbot_verificar(count(T::filter($hechos, ['grupo' => 3])) === 2 && count(T::filter($hechos, ['organismo' => 'otec sur'])) === 2
    && count(T::filter($hechos, ['sector' => 'salud', 'modalidad' => 'presencial'])) === 2
    && count(T::filter($hechos, ['desde' => $ahora - 20 * $dia])) === 1, 'filtros: cohorte, organismo, sector, modalidad y período');
local_chatbot_verificar(T::visible(2, []) && !T::visible(4, ['sector' => 'salud']) && T::visible(5, ['sector' => 'salud']),
    'con un filtro que deja menos de cinco personas, el dato no se muestra');
$p = T::program($hechos, 4);
local_chatbot_verificar($p['a']['tasa_inicio'] === 75 && $p['a']['avance'][1] === ['inician' => 3, 'completan' => 3, 'pct' => 100]
    && $p['a']['avance'][2]['completan'] === 2 && $p['a']['tasa_cierre'] === 33 && $p['a']['tiempos'][1]['mediana'] === 2.0,
    'A: tasa de inicio, avance por pestaña, tiempo (mediana) y tasa de cierre');
local_chatbot_verificar($p['b']['perfil']['p3'] === ['salud' => 2] && $p['b']['niveles']['D8'] === ['inicial' => 2]
    && $p['b']['partef']['D8'] === 2 && $p['b']['revision'] === 0, 'B: perfil, niveles, prioridades declaradas y revisión del diagnóstico');
local_chatbot_verificar($p['c']['quiz']['4.2'] === ['respondieron' => 2, 'brecha' => 2, 'items' => 8, 'correctas' => 4]
    && $p['c']['mi_analisis']['pct'] === 75 && $p['c']['coherencia']['D1'] === ['avanzado' => 2, 'brecha' => 2],
    'C: resultado y brecha por criterio, «Mi análisis» y coherencia del diagnóstico');
local_chatbot_verificar($p['d']['promedio'] === 18.0 && $p['d']['auto']['pct'] === 29 && $p['d']['pct_revisadas'] === 50
    && $p['d']['diferencia'] === 2.0 && $p['d']['rubrica'][6] === [1 => 2], 'D: puntaje, autoevaluación, versión revisada y criterios');
local_chatbot_verificar($p['e']['metas']['D8'] === ['alta' => 2] && $p['e']['estados'][P::COMPLETADA] === 1
    && $p['e']['plazos']['vencidas'] >= 1 && $p['e']['preferencias'] === ['plantillas' => 2],
    'E: metas por dimensión y prioridad, estado de las metas validadas, plazos y preferencia');
local_chatbot_verificar($p['f']['paso_m2'] === 1 && $p['f']['pct_paso_m2'] === 100 && $p['f']['dias_m2'] === 4.0
    && $p['f']['actualizaciones']['m2_etapa8'] === ['aceptada' => 2] && $p['f']['diseno'][1] === 28.0,
    'F: paso al Módulo 2, actualizaciones por fuente y calidad del diseño según el diagnóstico');

// --- Calidad del agente (grupo G), encuesta (seccion 6) y alertas (seccion 5) ---
$encuestas = [['p1' => 4, 'p2' => 2, 'p3' => 3, 'p4' => 4, 'p5' => 3, 'p6' => 4, 'errores' => 1, 'tipos' => 'perfil,regla', 'comentario' => 'Bien'],
    ['p1' => 3, 'p2' => 2, 'p3' => 3, 'p4' => 3, 'p5' => 3, 'p6' => 3, 'errores' => 0, 'tipos' => '', 'comentario' => '']];
$s = T::survey_stats($encuestas, 3);
local_chatbot_verificar($s['n'] === 2 && $s['tasa'] === 67 && $s['promedios'][2] === 2.0 && $s['indice'] === 3.08 && $s['pct_errores'] === 50
    && $s['tipos'] === ['perfil' => 1, 'contenido' => 0, 'regla' => 1, 'otro' => 0], 'encuesta: tasa, promedios, índice y errores por tipo');
$rev = [['experto' => [1 => 3, 2 => 3], 'asistente' => [1 => 3, 2 => 2]], ['experto' => [1 => 3], 'asistente' => [1 => 3]]];
$a = T::agent($hechos, $rev, $encuestas);
local_chatbot_verificar($a['ajustes']['ruta']['solicitudes'] === 4 && $a['ajustes']['ruta']['paginas'] === 24 && $a['ajustes']['ruta']['pct'] === 17
    && $a['regla'] === 33, 'G: solicitudes de ajuste por páginas publicadas y explicadas por una regla');
local_chatbot_verificar($a['marcas']['proyecto']['pct'] === 50 && $a['calibracion'] === ['revisados' => 2, 'difieren' => 1, 'pct' => 50]
    && $a['aceptadas']['articulacion']['pct'] === 100, 'G: marcas corregidas, calibración y propuestas aceptadas sin cambios');
$tipos = array_column(T::alerts($a, 3.7), 'tipo');
local_chatbot_verificar($tipos === ['calidad', 'pregunta', 'ajustes', 'ajustes', 'marcas', 'calibracion', 'errores'],
    'alertas: calidad baja, pregunta crítica, ajustes frecuentes (proyecto y ruta), marcas corregidas, calibración y errores reportados');
$a['encuesta'] = T::survey_stats([$encuestas[0]], 3);
local_chatbot_verificar(in_array('representatividad', array_column(T::alerts($a, null), 'tipo'), true), 'alerta de baja representatividad');
$bien = ['p1' => 5, 'p2' => 5, 'p3' => 5, 'p4' => 5, 'p5' => 5, 'p6' => 5, 'errores' => 0, 'tipos' => '', 'comentario' => ''];
$a2 = T::agent([], [], [$bien, $bien]);
local_chatbot_verificar(T::alerts($a2, 4.9) === [] && array_column(T::alerts($a2, 5.6), 'tipo') === ['calidad'],
    'sin problemas no hay alertas; una caída de 0,5 o más respecto del período anterior sí');
local_chatbot_verificar(T::clean_survey(array_merge($bien, ['errores' => 'si', 'tipos' => ['regla', 'x']])) === ['p1' => 5, 'p2' => 5, 'p3' => 5,
    'p4' => 5, 'p5' => 5, 'p6' => 5, 'errores' => 1, 'tipos' => 'regla', 'comentario' => ''] && T::clean_survey(['p1' => 5]) === null
    && T::clean_survey(array_merge($bien, ['errores' => 'tal vez'])) === null
    && T::clean_survey(array_merge($bien, ['errores' => 'no', 'tipos' => ['regla']]))['tipos'] === '', 'la encuesta exige las preguntas 1 a 7');
local_chatbot_verificar(count(T::ENCUESTA) === 6 && T::ENCUESTA[6][1] === 'Utilidad percibida'
    && T::ENCUESTA[2][0] === 'Los ejemplos, casos y preguntas correspondieron a mi sector, mi modalidad y mi curso.'
    && array_keys(T::ERRORES) === ['perfil', 'contenido', 'regla', 'otro'], 'preguntas de la encuesta, textuales (sección 6)');

// --- Datos nuevos: pregunta de la microcapsula, regla que impide un ajuste y respuesta plegada ---
local_chatbot_verificar(A::parse_answer("Texto\n\n[[RESPUESTA: C]]") === ['Texto', 'c'] && A::parse_answer('Sin marca')[1] === null,
    'la letra correcta de la microcápsula se lee y no se muestra');
local_chatbot_verificar(A::list_spacing("¿Cuál?\na) Uno\nb) Dos\n**c)** Tres") === "¿Cuál?\n\na) Uno\n\nb) Dos\n\n**c)** Tres",
    'las alternativas de la pregunta quedan cada una en su párrafo (se vio en la prueba con la IA real)');
local_chatbot_verificar(A::parse_rule("Igual\n[[REGLA: el aprendizaje esperado es fijo (REGLA 2)]]") === ['Igual', 'el aprendizaje esperado es fijo (REGLA 2)']
    && A::parse_rule('Ajustado')[1] === null, 'la regla que impide un ajuste se lee y no se muestra');
$html = '<h2>Pregunta de aplicación</h2><p>a) uno</p><h3>Respuesta y realimentación</h3><p>c</p>';
local_chatbot_verificar(strpos(P::fold_answer($html, 'Ver', 'Respuesta y realimentación'), '<details class="nucleo-respuesta border rounded p-2 mt-3">') !== false
    && strpos(P::fold_answer($html, 'Ver', 'Respuesta y realimentación', true), '<details class="nucleo-respuesta border rounded p-2 mt-3" open>') !== false,
    'la respuesta de la microcápsula queda plegada hasta responder');
local_chatbot_verificar(strpos(A::PLATAFORMA_TIPO['microcapsula'], '[[RESPUESTA: c]]') !== false && A::LETRAS === ['a', 'b', 'c', 'd']
    && strpos(A::build_prompt('u1e1', ['perfil' => 'P', 'ajustes' => 'Más corto', 'unidad' => 'U']), '[[REGLA:') !== false
    && strpos(A::build_prompt('pdp', ['perfil' => 'P', 'ajustes' => 'Cambie D8']), '[[REGLA:') === false,
    'pedidos: marca de la respuesta en la microcápsula y de la regla en los ajustes de las páginas en Markdown');

// --- Paginas pedidas en segundo plano ---
local_chatbot_verificar(!A::stale('pendiente', $ahora - 3600, $ahora) && A::stale('procesando', $ahora - 3600, $ahora)
    && !A::stale('procesando', $ahora - 60, $ahora), 'una página pendiente espera a que la persona la abra');

// --- Registro en Moodle ---
local_chatbot_verificar(ux::DEFAULTS['tableronucleo'] === 1 && ux::DEFAULTS['avisosnucleo'] === 1, 'interruptores del tablero y de los avisos');
local_chatbot_verificar(strpos((string) file_get_contents(__DIR__ . '/../db/tasks.php'), "local_chatbot\\task\\send_nucleo_notices") !== false
    && strpos((string) file_get_contents(__DIR__ . '/../db/messages.php'), "'avisonucleo'") !== false, 'tarea y proveedor de mensajes');
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$claves = ['messageprovider:avisonucleo', 'task_send_nucleo_notices', 'nucleoplazo_setting', 'nc_av_asunto', 'nc_av_meta_vencida',
    'nc_av_meta_proxima', 'nc_micro_correcta', 'nc_ajuste_regla', 'nc_tablero_minimo', 'nc_encuesta_titulo'];
foreach (T::AVISOS as $t) {
    $claves[] = 'nc_av_sug_' . $t;
    if ($t !== 'meta') {
        $claves[] = 'nc_av_' . $t;
    }
}
foreach (array_keys(T::PLAZOS) as $t) {
    $claves[] = 'nc_av_nombre_' . $t;
}
foreach (['calidad', 'pregunta', 'ajustes', 'marcas', 'calibracion', 'errores', 'representatividad'] as $t) {
    $claves[] = 'nc_tal_' . $t;
}
foreach (array_keys(T::PERIODOS) as $t) {
    $claves[] = 'nc_tablero_periodo_' . $t;
}
foreach (array_unique(array_merge(array_values(T::PRODUCTOS), ['ruta', 'otro'])) as $g) {
    $claves[] = 'nc_tablero_producto_' . $g;
}
$faltan = array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k], $en[$k]);
});
local_chatbot_verificar(!$faltan, 'cadenas de la Fase 6 en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));
local_chatbot_verificar($es['nc_av_sug_encuesta'] === 'Responder la encuesta (3 minutos) para mejorar el asistente.'
    && $es['nc_av_sug_meta'] === 'Presentar la evidencia de avance o ajustar el plazo en la sección editable.',
    'sugerencias de los avisos, textuales (sección 4)');

// --- Acceso al tablero: el boton flotante, igual que en los Modulos 2 y 3 (v1.46.4) ---
local_chatbot_verificar(T::fab_view(true, true, false) === 'programa' && T::fab_view(true, false, true) === 'mio'
    && T::fab_view(true, false, false) === null && T::fab_view(false, true, true) === null,
    'botón flotante: la coordinación a la vista acumulada, quien tiene su ficha a «Mi avance», sin datos no aparece');
$lib = (string) file_get_contents(__DIR__ . '/../lib.php');
$pagina = (string) file_get_contents(__DIR__ . '/../nucleo.php');
local_chatbot_verificar(strpos($lib, "ux::on('fabnucleo')") !== false && strpos($lib, 'tablero_nucleo::fab_view(') !== false
    && strpos($lib, "get_string('nc_tablero_fab'") !== false && isset(ux::DEFAULTS['fabnucleo'], $es['ux_fabnucleo'], $en['ux_fabnucleo_desc']),
    'el botón flotante del Núcleo usa el mismo mecanismo de los Módulos 2 y 3, con su interruptor «fabnucleo»');
local_chatbot_verificar(strpos($pagina, "'/local/chatbot/tablero_nucleo.php'") === false && !isset($es['nc_tablero_ir']),
    'las páginas del Núcleo ya no llevan el botón «Ver mi avance» en el pie (como los Módulos 2 y 3)');

echo ($fallidos ? "FALLAS: {$fallidos} de {$total}\n" : "OK: {$total} verificaciones de la Fase 6 del Núcleo (tablero según la propuesta 9)\n");
exit($fallidos ? 1 : 0);
