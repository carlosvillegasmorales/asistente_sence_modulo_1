<?php
/**
 * Verifica que el Modulo 1 «Nucleo del Ecosistema» use los mismos componentes que los Modulos 2 y 3, como piden los documentos
 * del cliente: el tablero con «el mismo panel y las mismas tres vistas» (documento 9), las secciones editables con «el mismo
 * mecanismo» (Especificacion TI, 7.2: el editor de Moodle), los productos que la persona puede revisar, editar o pedir ajustes
 * (Arquitectura) y «Mi analisis» en el pedido de la propuesta de solucion (Especificacion TI, flujo 3). Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_paridad.php
 */

require_once(__DIR__ . '/_puro.php');
require_once(__DIR__ . '/../classes/ux.php');
require_once(__DIR__ . '/../classes/kb_router.php');
require_once(__DIR__ . '/../classes/nucleo.php');
require_once(__DIR__ . '/../classes/nucleo_perfil.php');
require_once(__DIR__ . '/../classes/nucleo_instrumento.php');
require_once(__DIR__ . '/../classes/nucleo_diagnostico.php');
require_once(__DIR__ . '/../classes/nucleo_unidades.php');
require_once(__DIR__ . '/../classes/nucleo_prompt.php');
require_once(__DIR__ . '/../classes/ruta_nucleo.php');
require_once(__DIR__ . '/../classes/nucleo_quiz.php');
require_once(__DIR__ . '/../classes/nucleo_asistente.php');

use local_chatbot\nucleo_asistente as A;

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

// --- Productos editables (Arquitectura: «los revise, edite o pida ajustes») ---
$si = ['bienvenida', 'diagnostico', 'u1e1', 'u2e2', 'u4e3', 'microcapsula', 'casobreve', 'desafio'];
$no = ['u1e4', 'u3e4', 'proyecto', 'pdp', 'articulacion', 'desafiofb', 'otra', 'u5e1'];
local_chatbot_verificar(array_filter($si, [A::class, 'editable']) === $si,
    'se editan la bienvenida, la síntesis del diagnóstico, la lectura, el caso, la propuesta y los apoyos del PDP');
local_chatbot_verificar(!array_filter($no, [A::class, 'editable']),
    'no se editan el quiz, la realimentación del proyecto y del desafío, el PDP ni la articulación (los arma la plataforma o son el juicio del asistente)');

// --- Secciones editables con el editor de Moodle: texto plano para saber si estan vacias y para contarlas ---
local_chatbot_verificar(A::plain_text('<p><br></p>') === '' && A::plain_text('<p>&nbsp;</p>') === '' && A::plain_text('') === '',
    'un editor vacío («<p><br></p>», un espacio duro) cuenta como sección vacía');
local_chatbot_verificar(A::plain_text('<p>Hola&nbsp;<strong>mundo</strong></p><ul><li>uno</li><li>dos</li></ul>') === 'Hola mundo uno dos',
    'el texto de una sección con formato se lee sin HTML, con sus palabras separadas');
local_chatbot_verificar(A::plain_text("Texto guardado\nantes del editor") === 'Texto guardado antes del editor',
    'un texto guardado antes (sin HTML) se lee igual');

// --- «Mi analisis» en el pedido de la propuesta (Especificacion TI, flujo 3) ---
$p3 = A::build_prompt('u1e3', ['perfil' => 'FICHA', 'unidad' => 'U', 'caso' => 'CASO', 'analisis' => 'Mi análisis de la tarea 1']);
local_chatbot_verificar(strpos($p3, 'ANÁLISIS DE LA PERSONA («Mi análisis»') !== false && strpos($p3, 'Mi análisis de la tarea 1') !== false
    && strpos($p3, 'no lo comente ni lo califique') !== false, 'la propuesta recibe «Mi análisis» y la instrucción de no calificarlo');
local_chatbot_verificar(strpos(A::build_prompt('u1e3', ['perfil' => 'F', 'unidad' => 'U', 'caso' => 'C']), 'ANÁLISIS DE LA PERSONA') === false
    && strpos(A::build_prompt('u1e2', ['perfil' => 'F', 'unidad' => 'U', 'analisis' => 'X']), 'ANÁLISIS DE LA PERSONA') === false,
    'sin análisis, o en otra etapa, no se agrega');

// --- La pagina: editor de Moodle en las secciones editables y en el producto ---
$pagina = (string) file_get_contents(__DIR__ . '/../nucleo.php');
local_chatbot_verificar(strpos($pagina, "editors_get_preferred_editor(FORMAT_HTML)->use_editor(") !== false
    && strpos($pagina, "\$editor('nucleo-respuesta')") !== false && strpos($pagina, "\$editor('nucleo-contenido')") !== false,
    'las secciones editables y el producto usan el editor de Moodle, como las etapas de los Módulos 2 y 3');
local_chatbot_verificar(strpos($pagina, "'editarpag'") === false && strpos($pagina, "\$action === 'editar'") === false
    && strpos($pagina, "optional_param('respuesta', null, PARAM_RAW)") !== false && strpos($pagina, "'respuesta', '', PARAM_TEXT") === false,
    'el producto va directamente en el editor, sin un modo de edición aparte, y las secciones guardan su formato');

// --- La experiencia de las etapas de los Modulos 2 y 3 (validada por el cliente) ---
$esquema = ['container-fluid" style="max-width: 980px;', "'nc_subtitle' . \$pestana", 'chatbot-diseno-etapas', 'chatbot-diseno-etapa ',
    "get_string('nc_incluye'", 'nucleo_asistente::INCLUYE[$etapa]', 'chatbot-gatebtn', "'nc_ir_etapa_actual'", 'id="producto"',
    "'nc_producto_etapa'", 'badge text-bg-success', 'badge text-bg-warning', 'value="completar"', "'nc_revision_pedir'",
    'name="contenido" rows="24"', 'value="aceptar" class="btn btn-success px-4"', 'value="guardar" class="btn btn-outline-primary px-4"',
    'card border-0 bg-light mb-4', "'nc_ajustar_titulo'", 'value="ajustar"', "'action' => 'word'", 'btn btn-outline-dark',
    'border-top pt-3', 'btn btn-outline-secondary', "'nc_regresar'", 'chatbot-backbtn chatbot-nextphase', 'btn btn-secondary disabled',
    'ruta_nucleo::next_screen(', 'nucleo_setup::tab_sections(', 'course_get_url($course, $seccionpestana)'];
$faltan = array_values(array_filter($esquema, static function($p) use ($pagina) {
    return strpos($pagina, $p) === false;
}));
local_chatbot_verificar($faltan === [], 'la página usa el esquema de las etapas de los Módulos 2 y 3' . ($faltan ? ': faltan '
    . implode(' | ', $faltan) : ''));
local_chatbot_verificar(strpos($pagina, 'chatbot-backtocourse') === false && strpos($pagina, 'list-group-item-action') === false
    && strpos($pagina, 'nav nav-pills') === false && strpos($pagina, '<details class="mb-4"><summary class="fw-medium">\' . get_string(\'nc_ajustes') === false,
    'sin el botón de arriba, la lista de unidades, las pestañas de etapas ni los ajustes plegados del esquema anterior');
local_chatbot_verificar(count(A::INCLUYE) === 4 && min(array_map('count', A::INCLUYE)) >= 4,
    'cada etapa de la ruta dice lo que incluye (documento 2.9, secciones 2 a 5)');

// --- Pie: avanzar a la etapa, la unidad o la pestana siguiente (como «Avanzar a la etapa siguiente» de los Modulos 2 y 3) ---
use local_chatbot\ruta_nucleo as R;
$e = ['perfil' => true, 'diagnostico' => true, 'etapas' => [1 => [1, 2]], 'unidades' => []];
$n = R::next_screen($e, 3, 1, 1);
local_chatbot_verificar($n['clave'] === 'nc_avanzar_etapa' && $n['pestana'] === 3 && $n['unidad'] === 1 && $n['etapa'] === 2 && $n['abierto'],
    'de una etapa aceptada se avanza a la siguiente de la unidad');
$n = R::next_screen($e, 3, 1, 3);
local_chatbot_verificar($n['etapa'] === 4 && !$n['abierto'] && $n['bloqueo'] === 'nc_avanzar_bloq_etapa',
    'sin aceptar la etapa, «Avanzar» queda deshabilitado con su motivo');
$n = R::next_screen($e, 3, 1, 4);
local_chatbot_verificar($n['clave'] === 'nc_avanzar_unidad' && $n['unidad'] === 2 && !$n['abierto'] && $n['bloqueo'] === 'nc_avanzar_bloq_quiz',
    'después del quiz se avanza a la unidad siguiente cuando el quiz está respondido');
$n = R::next_screen(['unidades' => [1]] + $e, 3, 1, 4);
local_chatbot_verificar($n['abierto'] && $n['unidad'] === 2 && $n['etapa'] === 0, 'con el quiz respondido, la unidad siguiente se abre');
$n = R::next_screen(['unidades' => [1, 2, 3, 4]] + $e, 3, 4, 4);
local_chatbot_verificar($n['clave'] === 'nc_avanzar_pestana' && $n['pestana'] === 4 && $n['abierto'],
    'después del quiz de la unidad 4 se avanza al proyecto integrador');
$n = R::next_screen(['perfil' => true], 1);
local_chatbot_verificar($n['pestana'] === 2 && $n['abierto'] && !R::next_screen([], 1)['abierto'] && R::next_screen($e, 6) === null,
    'en las demás pestañas se avanza a la siguiente cuando ya está abierta; la pestaña 6 es la última');

// --- El editor reenvia el producto en cada accion: solo un cambio del texto cuenta como edicion ---
local_chatbot_verificar(!A::changed('<p>Hola mundo</p>', '<p>Hola <strong>mundo</strong></p>') && A::changed('<p>Hola</p>', '<p>Chao</p>'),
    'el formato que agrega el editor no cuenta como edición; un cambio del texto, sí');
local_chatbot_verificar(A::same_print(A::content_print('<p>Caso</p>'), '<div>Caso</div>') && A::same_print(sha1('<p>Caso</p>'), '<p>Caso</p>')
    && !A::same_print(A::content_print('<p>Caso</p>'), '<p>Otro caso</p>'),
    'la propuesta reconoce el caso al que responde aunque el editor cambie su formato (y acepta la huella anterior)');
local_chatbot_verificar(A::missing_request([]) === '' && strpos(A::missing_request(['Falta «Ideas clave».', ' ']), 'Falta «Ideas clave».') !== false,
    '«Pedir lo que falta al asistente» arma el ajuste con los avisos de la revisión automática');
local_chatbot_verificar(A::page_title('u2e3') === '[[nc_unit]] · [[nc_etapa_n]]' && A::page_title('bienvenida') === '[[nc_tab1]]'
    && A::page_title('casobreve') === '[[nc_pdp_apoyo_casobreve]]', 'el Word de cada página lleva su título');

// --- El tablero: el mismo panel de los Modulos 2 y 3 (documento 9) ---
$tablero = (string) file_get_contents(__DIR__ . '/../tablero_nucleo.php');
$piezas = ['class="m1-dash m2d"', 'm1-dash-head', 'm1-dash-course', 'class="m2d-tabs"', 'class="m1-kpis"', 'class="m1-kpi"',
    'm1-bar-row', 'class="m2d-avisos"', 'class="m1-grid"', 'class="m1-table"', 'id="m2d-pdf"', 'js/pdf_tablero.js', 'm1-empty',
    "set_pagelayout('report')"];
$faltan = array_values(array_filter($piezas, static function($p) use ($tablero) {
    return strpos($tablero, $p) === false;
}));
local_chatbot_verificar($faltan === [], 'el tablero usa las piezas del panel de los Módulos 2 y 3' . ($faltan ? ': faltan ' . implode(', ', $faltan) : ''));
local_chatbot_verificar(strpos($tablero, 'nav nav-tabs') === false && strpos($tablero, "'alert alert-") === false,
    'sin las pestañas y alertas de Bootstrap del tablero anterior');
local_chatbot_verificar(strpos($tablero, "array_intersect([1, 2, 3]") !== false,
    'el avance de la ruta cuenta las etapas 1 a 3 (el quiz confirmado, etapa 4, se informa aparte)');

// --- Cadenas ---
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
// Solo claves completas (seguidas de «)» o «,»): las armadas con variables («'nc_nivel_' . $n») se revisan en su verificador.
preg_match_all("/get_string\('(nc_[a-z0-9_]+)'\s*[,)]|\\\$g\('(nc_[a-z0-9_]+)'\s*[,)]/", $tablero . $pagina, $m);
$claves = array_values(array_unique(array_filter(array_merge($m[1], $m[2]))));
foreach (['mio', 'programa', 'agente'] as $v) {
    $claves[] = 'nc_tablero_sub_' . $v;
    $claves[] = 'nc_tablero_privacidad_' . $v;
}
foreach (['validado', 'propuesta', 'sin'] as $e) {
    $claves[] = 'nc_tk_pdp_' . $e;
}
$faltan = array_values(array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k]) || !isset($en[$k]);
}));
local_chatbot_verificar($faltan === [] && count($claves) > 80, 'las cadenas de la página y del tablero existen en los dos idiomas'
    . ($faltan ? ': ' . implode(', ', $faltan) : ''));

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Núcleo a la par de los Módulos 2 y 3: panel del tablero, editor en las secciones y productos editables.\n";
    exit(0);
}
echo "Núcleo NO a la par de los Módulos 2 y 3: revisar tablero_nucleo.php, nucleo.php y classes/nucleo_asistente.php.\n";
exit(1);
