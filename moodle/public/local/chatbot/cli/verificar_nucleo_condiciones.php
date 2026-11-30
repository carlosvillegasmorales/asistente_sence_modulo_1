<?php
/**
 * Verifica las condiciones de habilitacion del Modulo 1 «Nucleo del Ecosistema» (Especificacion TI, seccion 2: «La habilitacion
 * se configura con las condiciones de finalizacion y las restricciones de acceso de Moodle»): los hitos y las pestanas que abren,
 * su calculo desde la ruta, la restriccion de cada seccion (sin tocar las condiciones del cliente), la sincronizacion de la
 * finalizacion y la ubicacion de las pestanas en el curso. Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_condiciones.php
 */

require_once(__DIR__ . '/_puro.php');
require_once(__DIR__ . '/../classes/ux.php');
require_once(__DIR__ . '/../classes/nucleo.php');
require_once(__DIR__ . '/../classes/ruta_nucleo.php');
require_once(__DIR__ . '/../classes/modulo2_setup.php');
require_once(__DIR__ . '/../classes/modulo3_setup.php');
require_once(__DIR__ . '/../classes/nucleo_setup.php');
require_once(__DIR__ . '/../classes/nucleo_bridge.php');

use local_chatbot\nucleo_bridge as B;
use local_chatbot\nucleo_setup as S;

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

// --- Hitos de la Especificacion TI, seccion 2 ---
local_chatbot_verificar(array_column(B::HITOS, 'abre') === [2, 3, 4, 5, 6] && array_column(B::HITOS, 'pestana') === [1, 2, 3, 4, 5]
    && count(array_unique(array_column(B::HITOS, 'code'))) === 5,
    'cinco hitos: cada uno va en su pestaña y abre la siguiente (2 a 6); la pestaña 1 está siempre abierta');
local_chatbot_verificar(B::milestone_for_code('NC-PASO-RUTA') === 'ruta' && B::milestone_for_code(' NC-PASO-PDP ') === 'pdp'
    && B::milestone_for_code('M1-PASO-PDP') === '' && B::milestone_for_code('') === '',
    'reconoce sus actividades por el código (no las del Módulo 1 anterior)');

// --- Hitos desde la ruta del Nucleo ---
$vacio = ['perfil' => false, 'diagnostico' => false, 'etapas' => [], 'unidades' => [], 'proyecto' => false, 'pdp' => false];
local_chatbot_verificar(array_filter(B::milestones($vacio)) === [], 'sin ficha no hay ningún hito');
$h = B::milestones(['perfil' => true, 'diagnostico' => true, 'unidades' => [1, 2, 3]] + $vacio);
local_chatbot_verificar($h === ['perfil' => true, 'diagnostico' => true, 'ruta' => false, 'proyecto' => false, 'pdp' => false],
    'con tres quizzes la ruta no está completa: la pestaña 4 sigue cerrada (se abre con el quiz de la unidad 4)');
local_chatbot_verificar(B::milestones(['perfil' => true, 'diagnostico' => true, 'unidades' => [1, 2, 3, 4], 'proyecto' => true]
    + $vacio) === ['perfil' => true, 'diagnostico' => true, 'ruta' => true, 'proyecto' => true, 'pdp' => false],
    'con los cuatro quizzes y el proyecto realimentado se abre la pestaña 5');
local_chatbot_verificar(array_filter(B::milestones(['perfil' => true, 'diagnostico' => true, 'unidades' => [1, 2, 3, 4],
    'proyecto' => true, 'pdp' => true] + $vacio)) === array_fill_keys(array_keys(B::HITOS), true), 'con el PDP validado, los cinco');
local_chatbot_verificar(array_filter(B::milestones(['perfil' => false, 'diagnostico' => true, 'unidades' => [1, 2, 3, 4]] + $vacio)) === [],
    'si la ficha deja de estar vigente (por ejemplo, cambian las condiciones de uso), los hitos siguientes tampoco cuentan');

// --- Restriccion de cada seccion ---
$r = json_decode(B::availability_with(null, 41), true);
local_chatbot_verificar($r === ['op' => '&', 'c' => [['type' => 'completion', 'cm' => 41, 'e' => 1]], 'showc' => [true]],
    'una sección sin restricción queda con «actividad completada», visible para que la persona sepa qué le falta');
$vaciacurso = '{"op":"&","c":[],"showc":[]}';
local_chatbot_verificar(json_decode(B::availability_with($vaciacurso, 41), true) === $r, 'la restricción vacía del curso 10 también');
$cliente = '{"op":"&","c":[{"type":"date","d":">=","t":1800000000}],"showc":[false]}';
$r = json_decode(B::availability_with($cliente, 41), true);
local_chatbot_verificar($r['c'][0] === ['type' => 'date', 'd' => '>=', 't' => 1800000000] && $r['showc'] === [false, true]
    && $r['c'][1]['cm'] === 41, 'una condición puesta por el cliente se conserva, con su visibilidad');
$o = '{"op":"|","show":true,"c":[{"type":"group","id":5},{"type":"group","id":6}]}';
$r = json_decode(B::availability_with($o, 41), true);
local_chatbot_verificar($r['op'] === '&' && $r['c'][0]['op'] === '|' && !isset($r['c'][0]['show']) && $r['c'][1]['cm'] === 41,
    'una «o» del cliente queda como subárbol y se exige además el hito');
$una = B::availability_with(null, 41);
local_chatbot_verificar(B::availability_with($una, 41) === $una, 'idempotente: una segunda pasada no cambia nada');
local_chatbot_verificar(B::availability_without($una, [41, 42]) === null
    && json_decode((string) B::availability_without(B::availability_with($cliente, 41), [41]), true)
        === json_decode($cliente, true), 'retroceder quita solo la condición del Núcleo y deja la del cliente');

// --- Sincronizacion de la finalizacion ---
local_chatbot_verificar(B::pending_changes(['perfil' => true, 'diagnostico' => false], ['perfil' => 0, 'diagnostico' => 0]) === ['perfil' => 1],
    'un hito cumplido se marca');
local_chatbot_verificar(B::pending_changes(['perfil' => true, 'diagnostico' => false], ['perfil' => 1, 'diagnostico' => 1])
    === ['diagnostico' => 0], 'un hito marcado sin estar cumplido se desmarca (la verdad vive en el asistente)');
local_chatbot_verificar(B::pending_changes(['perfil' => true], ['perfil' => 1, 'ruta' => 0]) === [], 'lo que ya coincide no se toca');

// --- Las pestanas del curso (nombres de las secciones del curso 10 del cliente) ---
$curso10 = [0 => ['name' => 'Bienvenida y Perfilamiento', 'level' => 0], 1 => ['name' => 'Diagnóstico Autoaplicado', 'level' => 0],
    2 => ['name' => 'Ruta Formativa Base', 'level' => 0], 3 => ['name' => 'Proyecto Integrador', 'level' => 0],
    4 => ['name' => 'PDP y Apoyos Adaptativos', 'level' => 0], 5 => ['name' => 'Articulación con otros Módulos del Ecosistema', 'level' => 0]];
local_chatbot_verificar(S::tab_sections($curso10) === [1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 5],
    'ubica las seis pestañas del curso 10 por su nombre');
local_chatbot_verificar(S::target_sections($curso10) === [1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 5],
    'los botones siguen en las mismas secciones');
$consub = $curso10;
$consub[3] = ['name' => 'Unidad 1', 'level' => 1];
$consub[6] = ['name' => 'Proyecto Integrador', 'level' => 0];
local_chatbot_verificar(S::tab_sections($consub)[4] === 6 && S::target_sections($consub)[3] === 3,
    'con subsecciones, la restricción va en la sección de la pestaña y el botón en su última subsección');

// --- La pagina sincroniza y el guion configura ---
$pagina = (string) file_get_contents(__DIR__ . '/../nucleo.php');
local_chatbot_verificar(strpos($pagina, 'nucleo_bridge::sync((int) $USER->id, $courseid)') !== false, 'nucleo.php sincroniza los hitos al cargar');
$guion = (string) file_get_contents(__DIR__ . '/configurar_nucleo.php');
local_chatbot_verificar(strpos($guion, "'visibleoncoursepage' => 0") !== false && strpos($guion, 'COMPLETION_TRACKING_MANUAL') !== false
    && strpos($guion, 'COMPLETION_AGGREGATION_ALL') !== false && strpos($guion, "'sin-condiciones'") !== false,
    'el guion crea las actividades ocultas con finalización manual, la finalización del curso y permite retroceder');
// Decision del cliente del 30-11-2026: «No deben estar bloqueadas, iguales logica que los otros modulos». Por defecto el guion
// no aplica las restricciones (las pestanas quedan abiertas, como en los Modulos 2 y 3); solo con --condiciones.
local_chatbot_verificar(strpos($guion, "'condiciones' => false") !== false
    && strpos($guion, "if (\$options['condiciones'] || \$options['sin-condiciones']) {") !== false,
    'por decisión del cliente, las pestañas del curso quedan abiertas: el guion solo pone restricciones con --condiciones');
// Prueba en el VPS propio del 30-11: update_config() recibe sus datos por referencia y una expresion es un error fatal.
local_chatbot_verificar(strpos($guion, '->update_config((object)') === false && strpos($guion, '->update_config($datoscriterio)') !== false,
    'los datos de la finalización del curso van en una variable (update_config los recibe por referencia)');

// --- Cadenas ---
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$faltan = [];
foreach (array_merge(array_map(static function($h) {
    return 'nc_paso_' . $h;
}, array_keys(B::HITOS)), ['nc_paso_desc']) as $k) {
    if (!isset($es[$k]) || !isset($en[$k])) {
        $faltan[] = $k;
    }
}
local_chatbot_verificar($faltan === [], 'los nombres de los hitos existen en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Condiciones de habilitación del Núcleo conformes a la Especificación TI, sección 2.\n";
    exit(0);
}
echo "Condiciones de habilitación del Núcleo NO conformes: revisar classes/nucleo_bridge.php y cli/configurar_nucleo.php.\n";
exit(1);
