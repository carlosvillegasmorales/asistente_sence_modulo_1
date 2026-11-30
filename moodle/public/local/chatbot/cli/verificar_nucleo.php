<?php
/**
 * Verifica el esqueleto del Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras»: las reglas
 * comunes (classes/nucleo.php), la ruta de las seis pestanas (classes/ruta_nucleo.php, reglas de progresion de la Arquitectura,
 * seccion 2.1) y la preparacion del curso (classes/nucleo_setup.php). Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo.php
 */

require_once(__DIR__ . '/_puro.php');
require_once(__DIR__ . '/../classes/ux.php');
require_once(__DIR__ . '/../classes/nucleo.php');
require_once(__DIR__ . '/../classes/nucleo_perfil.php');
require_once(__DIR__ . '/../classes/ruta_nucleo.php');
require_once(__DIR__ . '/../classes/exante.php');
require_once(__DIR__ . '/../classes/nucleo_setup.php');

use local_chatbot\nucleo;
use local_chatbot\nucleo_setup;
use local_chatbot\ruta_nucleo;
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

// --- Interruptor y constantes ---
local_chatbot_verificar((ux::DEFAULTS['nucleo'] ?? null) === 0,
    'el interruptor «nucleo» existe y viene apagado (en construcción; se enciende en cada servidor)');
local_chatbot_verificar(array_keys(nucleo::PESTANAS) === [1, 2, 3, 4, 5, 6] && nucleo::UNIDADES === 4
    && array_keys(nucleo::ETAPAS) === [1, 2, 3, 4], 'seis pestañas, cuatro unidades y cuatro etapas por unidad');
local_chatbot_verificar(nucleo::stage_type(1, 1) === 'u1e1' && nucleo::stage_type(4, 4) === 'u4e4',
    'el tipo de página de cada etapa es uXeY');

// --- Condiciones de uso de la IA (misma regla que el Modulo 1 anterior, RU-CONS-002) ---
local_chatbot_verificar(!nucleo::conditions_current(0, '', '') && !nucleo::conditions_current(0, 'abc', 'abc'),
    'sin fecha de aceptación no hay aceptación, aunque las versiones coincidan');
local_chatbot_verificar(nucleo::conditions_current(100, '', '') && nucleo::conditions_current(100, 'abc', '')
    && nucleo::conditions_current(100, '', 'xyz'),
    'una aceptación sellada sin versión, o con declaración incompleta hoy, sigue vigente');
local_chatbot_verificar(nucleo::conditions_current(100, 'abc', 'abc') && !nucleo::conditions_current(100, 'abc', 'xyz'),
    'si cambian los antecedentes de transparencia, hay que volver a aceptar');

// --- Ficha completa (el detalle de cada campo esta en verificar_nucleo_fase1.php) ---
$ficha = ['p1' => 'facilitador', 'p2' => 'otec', 'p3' => 'gastronomia', 'p3_especialidad' => 'Cocina', 'p4' => 'oficios',
    'p5' => 'presencial', 'p6' => '11a20', 'p7' => ['jovenes', 'migrantes'], 'p8' => '4a7', 'p9' => 'breve', 'p10' => 'poco',
    'p11_curso' => 'Manipulación de alimentos', 'p11_horas' => '20', 'p11_modalidad' => 'presencial',
    'p11_participantes' => '18', 'p11_aprendizaje' => 'Manipular alimentos según las buenas prácticas', 'p12' => '1a2'];
local_chatbot_verificar(nucleo::profile_complete($ficha), 'con P1 a P12 respondidos la ficha está completa (P13 vacío no importa)');
local_chatbot_verificar(!nucleo::profile_complete(['p7' => []] + $ficha) && !nucleo::profile_complete(array_diff_key($ficha, ['p11_curso' => 1]))
    && !nucleo::profile_complete(['p3_especialidad' => '   '] + $ficha) && !nucleo::profile_complete(['p1' => 'inventada'] + $ficha),
    'un campo obligatorio vacío, ausente, en blanco o con una opción inexistente deja la ficha incompleta');
local_chatbot_verificar(nucleo::answered('0') && !nucleo::answered('  ') && !nucleo::answered(['', ' ']) && nucleo::answered(['', 'x']),
    '«0» es una respuesta; un texto en blanco o una lista vacía no');

// --- Listas de cursos ---
local_chatbot_verificar(nucleo::add_to_list('', 25) === '25' && nucleo::add_to_list('4,5', 25) === '4,5,25'
    && nucleo::add_to_list('4, 25', 25) === '4, 25' && nucleo::add_to_list('4;5', 6) === '4,5,6',
    'agregar un curso a una lista no lo repite ni pierde los demás');
local_chatbot_verificar(nucleo::course_listed(25, '4,25') && !nucleo::course_listed(2, '4,25') && !nucleo::course_listed(1, '1')
    && !nucleo::course_listed(25, ''), 'un curso está activo solo si figura en la lista (nunca la portada)');

// --- Ruta de las seis pestanas ---
$base = ['perfil' => false, 'diagnostico' => false, 'etapas' => [], 'unidades' => [], 'proyecto' => false, 'pdp' => false];
$todas = ['perfil' => true, 'diagnostico' => true, 'unidades' => [1, 2, 3, 4], 'etapas' => []] + $base;

$m = ruta_nucleo::model($base);
local_chatbot_verificar(!$m['pasos'][1]['locked'] && !$m['pasos'][1]['done'] && $m['pasos'][2]['locked'] && $m['pasos'][6]['locked']
    && $m['siguiente'][0] === 'nc_next_perfil' && $m['siguiente'][2] === 1 && $m['pasos'][1]['here'],
    'al comienzo solo la pestaña 1 está abierta y el próximo paso es la ficha de perfil');
$m = ruta_nucleo::model(['perfil' => true] + $base);
local_chatbot_verificar($m['pasos'][1]['done'] && !$m['pasos'][2]['locked'] && $m['pasos'][3]['locked']
    && $m['siguiente'][0] === 'nc_next_diag', 'con el perfil completo se abre el diagnóstico');
$m = ruta_nucleo::model(['diagnostico' => true] + $base);
local_chatbot_verificar(!$m['pasos'][2]['done'] && $m['pasos'][2]['locked'] && $m['siguiente'][0] === 'nc_next_perfil',
    'un diagnóstico sin perfil completo no cuenta (las pestañas van en orden)');
$m = ruta_nucleo::model(['perfil' => true, 'diagnostico' => true] + $base);
local_chatbot_verificar(!$m['pasos'][3]['locked'] && $m['pasos'][3]['avance'] === '0/4' && !$m['unidades'][1]['locked']
    && $m['unidades'][2]['locked'] && $m['siguiente'][0] === 'nc_next_etapa' && $m['siguiente'][1]->unidad === 1
    && $m['siguiente'][1]->etapa === 1 && $m['siguiente'][2] === 3 && $m['siguiente'][3] === 1,
    'con el diagnóstico se abre la ruta base en la unidad 1, etapa 1 (lectura); las demás unidades esperan');
$m = ruta_nucleo::model(['perfil' => true, 'diagnostico' => true, 'etapas' => [1 => [1, 2]]] + $base);
local_chatbot_verificar($m['siguiente'][1]->etapa === 3, 'con lectura y caso confirmados, sigue la propuesta de solución');
$m = ruta_nucleo::model(['perfil' => true, 'diagnostico' => true, 'etapas' => [1 => [1, 2, 3]]] + $base);
local_chatbot_verificar($m['siguiente'][0] === 'nc_next_quiz' && $m['siguiente'][1]->unidad === 1,
    'con las tres primeras etapas confirmadas, sigue responder el quiz');
$m = ruta_nucleo::model(['perfil' => true, 'diagnostico' => true, 'unidades' => [1]] + $base);
local_chatbot_verificar($m['unidades'][1]['done'] && !$m['unidades'][2]['locked'] && $m['unidades'][3]['locked']
    && $m['pasos'][3]['avance'] === '1/4' && $m['siguiente'][1]->unidad === 2 && $m['siguiente'][1]->etapa === 1,
    'la unidad se completa al responder el quiz y abre la siguiente');
$m = ruta_nucleo::model(['perfil' => true, 'diagnostico' => true, 'unidades' => [2]] + $base);
local_chatbot_verificar(!$m['unidades'][2]['done'] && $m['unidades'][2]['locked'] && $m['siguiente'][1]->unidad === 1,
    'una unidad no cuenta si la anterior no está completa (orden de las unidades)');
$m = ruta_nucleo::model($todas);
local_chatbot_verificar($m['pasos'][3]['done'] && $m['pasos'][3]['avance'] === '' && !$m['pasos'][4]['locked']
    && $m['siguiente'][0] === 'nc_next_proyecto' && $m['siguiente'][2] === 4,
    'con las cuatro unidades se abre el proyecto integrador');
$m = ruta_nucleo::model(['proyecto' => true, 'pdp' => true, 'unidades' => [1, 2, 3]] + $todas);
local_chatbot_verificar(!$m['pasos'][4]['done'] && !$m['cerrado'] && $m['siguiente'][1]->unidad === 4,
    'un proyecto sin las cuatro unidades no cuenta y el módulo no se cierra');
$m = ruta_nucleo::model(['proyecto' => true] + $todas);
local_chatbot_verificar($m['pasos'][4]['done'] && !$m['pasos'][5]['locked'] && $m['pasos'][6]['locked']
    && $m['siguiente'][0] === 'nc_next_pdp' && !$m['cerrado'], 'con la realimentación del proyecto se abre el PDP');
$m = ruta_nucleo::model(['proyecto' => true, 'pdp' => true, 'pestana' => 6] + $todas);
local_chatbot_verificar($m['cerrado'] && $m['pasos'][5]['done'] && !$m['pasos'][6]['locked'] && !$m['pasos'][6]['done']
    && $m['siguiente'][0] === 'nc_next_articulacion' && $m['resumen'][0] === 'nc_summary_cerrado',
    'con el PDP validado el módulo se cierra y la pestaña 6 queda abierta, sin darse por terminada');
$m = ruta_nucleo::model(['pdp' => true] + $todas);
local_chatbot_verificar(!$m['cerrado'] && !$m['pasos'][5]['done'], 'un PDP validado sin proyecto no cierra el módulo');
$m = ruta_nucleo::model(['perfil' => true, 'pestana' => 4] + $base);
local_chatbot_verificar($m['pasos'][4]['here'] && $m['pasos'][4]['locked'] && $m['resumen'][0] === 'nc_summary_locked',
    'en una pestaña bloqueada se dice que se habilita al completar la anterior');
$m = ruta_nucleo::model(['perfil' => true, 'pestana' => 1] + $base);
local_chatbot_verificar($m['resumen'][0] === 'nc_summary_done', 'se puede volver a una pestaña completada');
local_chatbot_verificar(ruta_nucleo::model(['pestana' => 9] + $base)['pasos'][6]['here']
    && ruta_nucleo::model(['pestana' => -2] + $base)['pasos'][1]['here'], 'una pestaña fuera de rango se lleva a la más cercana');

// --- Preparacion del curso ---
local_chatbot_verificar(nucleo_setup::normalize('  Diagnóstico   Autoaplicado ') === 'diagnostico autoaplicado'
    && nucleo_setup::normalize('Articulación con otros Módulos') === 'articulacion con otros modulos', 'nombres sin tildes ni espacios dobles');
$curso10 = [0 => ['name' => 'Bienvenida y Perfilamiento', 'level' => 0], 1 => ['name' => 'Diagnóstico Autoaplicado', 'level' => 0],
    2 => ['name' => 'Ruta Formativa Base', 'level' => 0], 3 => ['name' => 'Proyecto Integrador', 'level' => 0],
    4 => ['name' => 'PDP y Apoyos Adaptativos', 'level' => 0],
    5 => ['name' => 'Articulación con otros Módulos del Ecosistema', 'level' => 0]];
local_chatbot_verificar(nucleo_setup::target_sections($curso10) === [1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 5],
    'en el curso 10 del cliente cada pestaña se ubica por su nombre');
$consub = [0 => ['name' => 'Bienvenida', 'level' => 0], 1 => ['name' => 'Ruta formativa base', 'level' => 0],
    2 => ['name' => 'Unidad 1', 'level' => 1], 3 => ['name' => 'Unidad 2', 'level' => 1], 4 => ['name' => 'Proyecto integrador', 'level' => 0]];
$t = nucleo_setup::target_sections($consub);
local_chatbot_verificar($t[3] === 3 && $t[1] === 0 && $t[4] === 4 && $t[2] === null && $t[6] === null,
    'el botón va en la última subsección de la pestaña; una pestaña que no está queda sin sección');
$urls = [];
foreach (array_keys(nucleo_setup::BOTONES) as $n) {
    $urls[$n] = 'https://x/local/chatbot/nucleo.php?courseid=25&pestana=' . $n;
}
$plan = nucleo_setup::plan($curso10, [], $urls);
local_chatbot_verificar(count($plan) === 6 && count(array_filter($plan, static function($a) {
    return $a['accion'] === 'crear' && strpos((string) $a['html'], '<!-- BOTON NUCLEO ' . $a['pestana'] . ' -->') === 0;
})) === 6, 'en un curso sin botones se crean las seis etiquetas, cada una con su marca');
$items = [];
foreach ($plan as $i => $a) {
    $items[] = ['seccion' => $a['seccion'], 'tipo' => 'label', 'id' => $i + 1, 'html' => $a['html']];
}
local_chatbot_verificar(count(array_filter(nucleo_setup::plan($curso10, $items, $urls), static function($a) {
    return $a['accion'] === 'ok';
})) === 6, 'una segunda pasada no cambia nada (idempotente)');
$otras = $urls;
$otras[2] = 'https://y/local/chatbot/nucleo.php?courseid=25&pestana=2';
$acciones = array_column(nucleo_setup::plan($curso10, $items, $otras), 'accion', 'pestana');
local_chatbot_verificar($acciones[2] === 'actualizar' && $acciones[1] === 'ok', 'si cambia la URL de una pestaña, solo se actualiza esa etiqueta');
$cliente = [['seccion' => 1, 'tipo' => 'resumen', 'id' => 9,
    'html' => '<p><a href="#">' . nucleo_setup::BOTONES[2] . '</a></p>']];
$acc = array_values(array_filter(nucleo_setup::plan($curso10, $cliente, $urls), static function($a) {
    return $a['pestana'] === 2;
}))[0];
local_chatbot_verificar($acc['accion'] === 'enlazar'
    && strpos((string) $acc['html'], 'href="' . htmlspecialchars($urls[2], ENT_QUOTES) . '"') !== false,
    'si el texto del cliente ya trae el botón, se enlaza ese en vez de agregar otro');
local_chatbot_verificar(nucleo_setup::plan([0 => ['name' => 'Otra cosa', 'level' => 0]], [], $urls)[0]['accion'] === 'sin_seccion',
    'en un curso sin las pestañas del Núcleo no se agrega nada');

// --- Cadenas que el codigo arma con un numero ---
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$faltan = [];
$claves = ['nc_title', 'nc_route_title', 'nc_here', 'nc_locked', 'nc_disabled', 'nc_construccion', 'nc_avance_unidades',
    'nc_next_perfil', 'nc_next_diag', 'nc_next_etapa', 'nc_next_quiz', 'nc_next_proyecto', 'nc_next_pdp', 'nc_next_articulacion',
    'nc_summary_cerrado', 'nc_summary_done', 'nc_summary_pending', 'nc_summary_locked', 'ux_nucleo', 'ux_nucleo_desc',
    'nucleocursos_setting', 'nucleocursos_setting_desc'];
for ($i = 1; $i <= 6; $i++) {
    $claves[] = 'nc_tab' . $i;
}
for ($i = 1; $i <= 4; $i++) {
    $claves[] = 'nc_stage' . $i;
    $claves[] = 'nc_unit' . $i . '_name';
}
foreach ($claves as $c) {
    if (!isset($es[$c]) || !isset($en[$c])) {
        $faltan[] = $c;
    }
}
local_chatbot_verificar($faltan === [], 'las cadenas que el código arma con un número existen en los dos idiomas'
    . ($faltan ? ': faltan ' . implode(', ', $faltan) : ''));
local_chatbot_verificar(($es['nc_tab1'] ?? '') === 'Bienvenida y perfilamiento' && ($es['nc_tab6'] ?? '') === 'Articulación con el ecosistema'
    && ($es['nc_here'] ?? '') === 'Está aquí', 'los nombres de las pestañas son los de la Arquitectura y el trato es de «usted»');

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Núcleo conforme: ruta de seis pestañas, condiciones de uso y preparación del curso.\n";
    exit(0);
}
echo "Núcleo NO conforme: revisar classes/nucleo.php, classes/ruta_nucleo.php y classes/nucleo_setup.php.\n";
exit(1);
