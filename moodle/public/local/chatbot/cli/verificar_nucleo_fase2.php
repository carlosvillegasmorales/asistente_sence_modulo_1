<?php
/**
 * Verifica la Fase 2 del Modulo 1 «Nucleo del Ecosistema»: la ruta formativa base, etapas 1 a 3 (lectura, caso de estudio y
 * propuesta de solucion) de cada unidad. Las unidades (nucleo_unidades, generado desde la matriz de consistencia), el pedido de
 * cada etapa (nucleo_asistente::build_prompt(): seccion de la pestana 3 del prompt maestro, formato del documento 2.9, aprendizaje
 * esperado y criterios fijos, nivel de la unidad calculado), los avisos de formato que revisa el codigo y la apertura de las
 * etapas. Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_fase2.php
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
require_once(__DIR__ . '/../classes/nucleo_asistente.php');

use local_chatbot\kb_router;
use local_chatbot\nucleo_asistente as A;
use local_chatbot\nucleo_diagnostico as D;
use local_chatbot\nucleo_instrumento as I;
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

// --- Unidades (generadas desde la matriz de consistencia) ---
local_chatbot_verificar(array_keys(U::UNIDADES) === [1, 2, 3, 4] && preg_match('/^[0-9a-f]{12}$/', U::HUELLA) === 1,
    'cuatro unidades generadas desde la matriz de consistencia');
local_chatbot_verificar(strpos(U::UNIDADES[1]['ae'], 'Analizar los principios de la formación con enfoque en competencias') === 0
    && array_keys(U::UNIDADES[3]['criterios']) === ['3.1', '3.2', '3.3']
    && U::UNIDADES[4]['criterios']['4.2'] === 'Reconoce herramientas de reflexión sobre la práctica, como el diario de reflexión, la observación entre pares, los grupos de reflexión y el registro de evidencias de la propia práctica.',
    'aprendizajes esperados y criterios textuales de la matriz (sección 3)');
local_chatbot_verificar(U::UNIDADES[2]['tareas'] === ['2.1' => [1], '2.2' => [2], '2.3' => [3, 4]]
    && U::UNIDADES[1]['quiz']['1.2'] === [3, 4, 7, 8], 'la correspondencia de tareas y del quiz por criterio (sección 6.1)');
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$nombres = true;
foreach (U::UNIDADES as $u => $x) {
    $nombres = $nombres && ($es['nc_unit' . $u . '_name'] ?? '') === $x['nombre'];
}
local_chatbot_verificar($nombres, 'los nombres de las unidades en la barra son los de la matriz');

// --- Tareas de cada pagina ---
local_chatbot_verificar(A::task_of('u1e1') === ['n3u1e1', 'p3', 1, 1] && A::task_of('u4e3') === ['n3u4e3', 'p3', 4, 3]
    && A::task_of('bienvenida') === ['n1', 'p1', 0, 0] && A::task_of('u1e4') === ['n3u1e4', 'p3', 1, 4] && A::task_of('u5e1') === null
    && A::task_of('u1e5') === null && A::task_of('otra') === null, 'cada etapa 1 a 4 pide su tarea de la librería');
$registradas = true;
for ($u = 1; $u <= 4; $u++) {
    for ($e = 1; $e <= 4; $e++) {
        $registradas = $registradas && in_array(A::task_of('u' . $u . 'e' . $e)[0], kb_router::TAREAS_NUCLEO, true);
    }
}
local_chatbot_verificar($registradas, 'las tareas de las dieciséis etapas están registradas en el enrutador (select_known las reconoce)');

// --- Pedido de cada etapa ---
$r = ['final' => 'Mis cursos se orientan a competencias.', 'f' => ['D8']];
foreach (I::ITEMS as $n => $it) {
    $r['i' . $n] = 3;
}
foreach (I::CORRESPONDENCIA['D2']['items'] as $n) {
    $r['i' . $n] = 5;
}
foreach (I::CLAVE as $s => $k) {
    $r[strtolower($s)] = array_search(1, $k['puntos'], true);
}
$r['s2'] = array_search(0, I::CLAVE['S2']['puntos'], true);
$res = D::compute(D::clean($r));
$ut = A::unit_text(1, $res);
local_chatbot_verificar(strpos($ut, 'APRENDIZAJE ESPERADO (fijo): ' . U::UNIDADES[1]['ae']) !== false
    && strpos($ut, '- 1.3 ' . U::UNIDADES[1]['criterios']['1.3']) !== false
    && strpos($ut, 'NIVEL DE LA UNIDAD (calculado por la plataforma): inicial') !== false
    && strpos($ut, 'D2. Diseño de actividades de aprendizaje: nivel final inicial; alertas: brecha no percibida') !== false
    && strpos($ut, 'DIMENSIONES CON BRECHA (para los errores frecuentes): D2') !== false,
    'la unidad en el pedido lleva aprendizaje esperado y criterios fijos, el nivel calculado y las dimensiones con brecha');
local_chatbot_verificar(strpos(A::unit_text(2, $res), 'NIVEL DE LA UNIDAD (calculado por la plataforma): intermedio') !== false
    && strpos(A::unit_text(2, $res), 'DIMENSIONES CON BRECHA (para los errores frecuentes): ninguna') !== false,
    'otra unidad lleva su propio nivel');
$b = nucleo_prompt::BLOQUES;
$p1 = A::build_prompt('u1e1', ['perfil' => 'FICHA', 'unidad' => $ut]);
local_chatbot_verificar(strpos($p1, $b['p3']) !== false && strpos($p1, $b['p1']) === false && strpos($p1, $b['p2']) === false
    && strpos($p1, A::PLATAFORMA_RUTA) !== false && strpos($p1, A::PLATAFORMA_ETAPA[1]) !== false
    && strpos($p1, A::PLATAFORMA_ETAPA[2]) === false && strpos($p1, $ut) !== false && strpos($p1, 'CASO VIGENTE') === false,
    'la lectura lleva la pestaña 3 del prompt, las reglas de la ruta y de la lectura y la unidad, sin las otras pestañas ni caso');
$p2 = A::build_prompt('u1e2', ['perfil' => 'FICHA', 'unidad' => $ut]);
local_chatbot_verificar(strpos($p2, A::PLATAFORMA_ETAPA[2]) !== false && strpos($p2, '«Mi análisis» la agrega la plataforma') !== false
    && strpos($p2, 'No incluya la solución ni la sugiera') !== false, 'el caso no trae la solución y deja «Mi análisis» a la plataforma');
$p3 = A::build_prompt('u1e3', ['perfil' => 'FICHA', 'unidad' => $ut, 'caso' => 'El caso de riego de la persona']);
local_chatbot_verificar(strpos($p3, A::PLATAFORMA_ETAPA[3]) !== false && strpos($p3, 'CASO VIGENTE DE LA PERSONA (etapa 2)') !== false
    && strpos($p3, 'El caso de riego de la persona') !== false && strpos($p3, 'no lo comente ni lo califique') !== false,
    'la propuesta responde el caso vigente de la persona y no califica su análisis');
// Prueba con la IA real del 30-11-2026: la primera lectura salio de 2.817 palabras (el documento de referencia mide unas 2.300).
local_chatbot_verificar(strpos($p1, 'límite estricto') !== false && strpos($p1, 'no de extensión') !== false,
    'la lectura lleva el límite de extensión como estricto y aclara que la referencia no es modelo de extensión');
local_chatbot_verificar(strpos($p1, 'entre 1.300 y 2.000 palabras') !== false && strpos($p2, '150 a 250 palabras') !== false
    && strpos($p3, 'de 120 a 250 palabras') !== false, 'cada etapa pide la extensión de su formato (documento 2.9)');

// --- Avisos de formato (los revisa el codigo) ---
$corta = '<h2>Introducción</h2><p>' . str_repeat('palabra ', 300) . '</p>';
local_chatbot_verificar(A::stage_warnings(1, 1, $corta) === ['corta', 'sin_ideas', 'sin_referencias'],
    'una lectura corta y sin ideas clave ni referencias da tres avisos');
$bien = '<h2>Introducción</h2><p>' . str_repeat('palabra ', 1500) . '</p><h2>Ideas clave</h2><ul><li>Una</li></ul><h2>Referencias</h2><p>EDECOMP</p>';
local_chatbot_verificar(A::stage_warnings(1, 1, $bien) === [], 'una lectura de 1.500 palabras con ideas clave y referencias no da avisos');
local_chatbot_verificar(A::stage_warnings(1, 1, str_replace(str_repeat('palabra ', 1500), str_repeat('palabra ', 2400), $bien)) === ['larga'],
    'una lectura de 2.400 palabras es larga');
local_chatbot_verificar(A::stage_warnings(1, 2, '<table><tr><td>1</td><td>1.1</td></tr><tr><td>2</td><td>1.2</td></tr></table>') === ['sin_orientaciones', 'criterios'],
    'un caso sin orientaciones y sin el criterio 1.3 da dos avisos');
local_chatbot_verificar(A::stage_warnings(2, 3, '<h3>Tarea 1 (Criterio 2.1)</h3><h3>Tarea 2 (Criterio 2.2)</h3><h3>Tarea 3 (Criterio 2.3)</h3>') === [],
    'una propuesta que nombra los tres criterios no da avisos');

// --- Apertura de las etapas ---
$listo = ['perfil' => true, 'diagnostico' => true, 'etapas' => [], 'unidades' => [], 'proyecto' => false, 'pdp' => false];
local_chatbot_verificar(A::stage_open($listo, 1, 1) && !A::stage_open($listo, 1, 2) && !A::stage_open($listo, 2, 1),
    'con el diagnóstico se abre la lectura de la unidad 1; el caso y la unidad 2 esperan');
local_chatbot_verificar(A::stage_open(['etapas' => [1 => [1]]] + $listo, 1, 2) && !A::stage_open(['etapas' => [1 => [1]]] + $listo, 1, 3)
    && A::stage_open(['etapas' => [1 => [1, 2]]] + $listo, 1, 3), 'cada etapa se abre con la anterior confirmada');
local_chatbot_verificar(A::stage_open(['unidades' => [1]] + $listo, 2, 1) && !A::stage_open(['unidades' => [1]] + $listo, 3, 1),
    'con el quiz de la unidad 1 respondido se abre la unidad 2, no la 3');
local_chatbot_verificar(!A::stage_open(['diagnostico' => false] + $listo, 1, 1) && !A::stage_open($listo, 1, 4) && !A::stage_open($listo, 0, 1)
    && !A::stage_open($listo, 1, 5), 'sin diagnóstico no se abre ninguna etapa; el quiz espera la propuesta; la etapa 5 y la unidad 0 no existen');

// --- Cadenas armadas con variables ---
$claves = ['nc_aviso_corta', 'nc_aviso_larga', 'nc_aviso_sin_ideas', 'nc_aviso_sin_referencias', 'nc_aviso_sin_orientaciones',
    'nc_aviso_criterios', 'nc_error_sincaso', 'nc_etapa_n', 'nc_ae', 'nc_criterios', 'nc_etapa_bloqueada',
    'nc_mi_analisis', 'nc_su_analisis', 'nc_caso_cambio', 'nc_avisos_titulo', 'nc_unidad_bloqueada'];
$faltan = array_values(array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k]) || !isset($en[$k]);
}));
local_chatbot_verificar($faltan === [], 'las cadenas de la pestaña 3 existen en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Fase 2 del Núcleo conforme: unidades, pedidos de las etapas 1 a 4, avisos de formato y apertura de las etapas.\n";
    exit(0);
}
echo "Fase 2 del Núcleo NO conforme: revisar classes/nucleo_asistente.php y classes/nucleo_unidades.php.\n";
exit(1);
