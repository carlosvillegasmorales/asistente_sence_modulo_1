<?php
/**
 * Verifica la Fase 1 del Modulo 1 «Nucleo del Ecosistema»: la ficha de perfil (nucleo_perfil, documento 3 seccion 2), el
 * calendario de la bienvenida, el instrumento diagnostico generado desde el Word (nucleo_instrumento), los niveles, alertas
 * y prioridades (nucleo_diagnostico, documento 3 seccion 4) y los pedidos al asistente (nucleo_asistente, prompt maestro en
 * nucleo_prompt). Casos del cliente: el Perfil A del documento 2.9 (seccion 6) y el PDP de Marcela Rojas del documento 5
 * (seccion 7.1). Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_fase1.php
 */

require_once(__DIR__ . '/_puro.php');
require_once(__DIR__ . '/../classes/ux.php');
require_once(__DIR__ . '/../classes/nucleo.php');
require_once(__DIR__ . '/../classes/nucleo_perfil.php');
require_once(__DIR__ . '/../classes/nucleo_instrumento.php');
require_once(__DIR__ . '/../classes/nucleo_diagnostico.php');
require_once(__DIR__ . '/../classes/nucleo_prompt.php');
require_once(__DIR__ . '/../classes/nucleo_asistente.php');

use local_chatbot\nucleo_asistente as A;
use local_chatbot\nucleo_diagnostico as D;
use local_chatbot\nucleo_instrumento as I;
use local_chatbot\nucleo_perfil as P;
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

// =====================================================================================================================
// Ficha de perfil
// =====================================================================================================================
$campos = P::fields();
local_chatbot_verificar(count($campos) === 18 && isset($campos['p3_especialidad'], $campos['p11_aprendizaje'], $campos['p13']),
    'la ficha tiene P1 a P13 con la especialidad de P3 y los cinco datos de P11 (18 campos)');
local_chatbot_verificar(count($campos['p1']['opciones']) === 6 && count($campos['p3']['opciones']) === 12
    && count($campos['p7']['opciones']) === 8 && count($campos['p12']['opciones']) === 4 && $campos['p7']['tipo'] === P::T_VARIAS,
    'las opciones son las del documento 3 (P1: 6, P3: 12 sectores, P7: 8 de selección múltiple, P12: 4)');
local_chatbot_verificar($campos['p13']['opcional'] ?? false, 'P13 es opcional');
$ficha = ['p1' => 'facilitador', 'p2' => 'otec', 'p3' => 'gastronomia', 'p3_especialidad' => 'Cocina', 'p4' => 'oficios',
    'p5' => 'elearning', 'p6' => '21a30', 'p7' => ['escolaridad', 'jovenes'], 'p8' => '4a7', 'p9' => 'breve', 'p10' => 'poco',
    'p11_curso' => 'Manipulación de alimentos', 'p11_horas' => '20', 'p11_modalidad' => 'elearning', 'p11_participantes' => '25',
    'p11_aprendizaje' => 'Manipular alimentos según las buenas prácticas de higiene del establecimiento.', 'p12' => '1a2'];
$limpia = P::clean($ficha);
local_chatbot_verificar(P::missing($limpia) === [], 'una ficha completa no tiene pendientes');
local_chatbot_verificar(P::missing(P::clean([])) === ['p1', 'p2', 'p3', 'p3_especialidad', 'p4', 'p5', 'p6', 'p7', 'p8', 'p9', 'p10',
    'p11_curso', 'p11_horas', 'p11_modalidad', 'p11_participantes', 'p11_aprendizaje', 'p12'], 'una ficha vacía pide los 17 campos obligatorios, en orden');
$otro = P::clean(['p1' => 'otro', 'p7' => ['otro', 'jovenes']] + $ficha);
local_chatbot_verificar(P::missing($otro) === ['p1_otro', 'p7_otro'], 'elegir «Otro» exige precisarlo');
$otro = P::clean(['p1' => 'otro', 'p1_otro' => 'Monitor de taller', 'p2_otro' => 'no elegido'] + $ficha);
local_chatbot_verificar(P::missing($otro) === [] && $otro['p1_otro'] === 'Monitor de taller' && $otro['p2_otro'] === ''
    && P::answer_text($otro, 'p1') === 'Otro: Monitor de taller', 'lo precisado en «Otro» se guarda solo si se eligió «Otro»');
$rara = P::clean(['p1' => 'inventada', 'p7' => ['jovenes', 'marcianos'], 'p11_horas' => '-4', 'p6' => ['21a30'], 'xx' => 'y'] + $ficha);
local_chatbot_verificar($rara['p1'] === '' && $rara['p7'] === ['jovenes'] && $rara['p11_horas'] === '' && $rara['p6'] === ''
    && !isset($rara['xx']), 'opciones inexistentes, números negativos y campos ajenos se descartan');
$texto = P::to_text($limpia);
local_chatbot_verificar(strpos($texto, 'P3. Sector productivo: Gastronomía y turismo') !== false
    && strpos($texto, 'P7. Características de las personas participantes: Jóvenes; Escolaridad heterogénea') !== false
    && strpos($texto, 'P13. Qué espera fortalecer en este módulo: (sin respuesta)') !== false,
    'la ficha en texto para el asistente lleva cada campo con su número, rótulo y respuesta');
local_chatbot_verificar(P::context_note($limpia, 'Inicial') === [['Sector', 'Gastronomía y turismo · Cocina'],
    ['Modalidad', 'E-learning asincrónico'], ['Curso de aplicación', 'Manipulación de alimentos'], ['Nivel', 'Inicial']],
    'la nota de contexto lleva sector, modalidad, curso de aplicación y nivel');

// --- Calendario (tiempos de referencia del prompt maestro y P12) ---
$c = P::calendar('1a2');
local_chatbot_verificar($c['horas_semana'] === 1.5 && $c['semanas'] === 9 && $c['filas'][2]['desde'] === 1 && $c['filas'][2]['hasta'] === 1
    && $c['filas'][3]['desde'] === 1 && $c['filas'][3]['hasta'] === 6 && $c['filas'][4]['desde'] === 6 && $c['filas'][4]['hasta'] === 9
    && $c['filas'][5]['desde'] === 9 && $c['filas'][5]['hasta'] === 9, 'con 1 a 2 horas semanales la ruta toma 9 semanas');
local_chatbot_verificar(P::calendar('menos1')['semanas'] === 18 && P::calendar('2a4')['semanas'] === 5 && P::calendar('mas4')['semanas'] === 3,
    'con menos tiempo semanal el calendario se alarga (18, 5 y 3 semanas)');
local_chatbot_verificar(P::calendar('')['filas'] === [] && P::calendar('inventada')['semanas'] === 0, 'sin P12 válido no hay calendario');
local_chatbot_verificar(abs(array_sum(P::TIEMPOS) - (1 / 3 + 8 + 4 + 1)) < 1e-9,
    'tiempos de referencia: diagnóstico 20 min, cuatro unidades de 2 h, proyecto 4 h y PDP 1 h');
local_chatbot_verificar(A::hours_text(1 / 3) === '20 minutos' && A::hours_text(8.0) === '8 horas' && A::hours_text(1.0) === '1 hora'
    && A::hours_text(1.5) === '1,5 horas', 'las horas se escriben en español de Chile');
local_chatbot_verificar(strpos(A::calendar_text(P::calendar('1a2')), 'Total estimado: 9 semanas') !== false
    && strpos(A::calendar_text(P::calendar('1a2')), 'Ruta formativa base (4 unidades): 8 horas; semana 1 a 6.') !== false,
    'el calendario en texto para el asistente');

// =====================================================================================================================
// Instrumento (generado desde el Word del cliente)
// =====================================================================================================================
local_chatbot_verificar(array_keys(I::ITEMS) === range(1, 35) && count(I::SITUACIONES) === 8 && count(I::CLAVE) === 8
    && count(I::DIMENSIONES) === 8 && preg_match('/^[0-9a-f]{12}$/', I::HUELLA) === 1, '35 ítems, 8 situaciones, clave de 8 y 8 dimensiones');
$todos = [];
foreach (I::CORRESPONDENCIA as $d => $x) {
    $todos = array_merge($todos, $x['items']);
}
sort($todos);
local_chatbot_verificar($todos === range(1, 35), 'cada ítem pertenece a una sola dimensión');
local_chatbot_verificar(I::CORRESPONDENCIA['D4']['items'] === [3, 5, 6, 7, 8, 16, 17, 21] && I::CORRESPONDENCIA['D8']['items'] === [20, 25, 27, 34, 35]
    && I::CORRESPONDENCIA['D3']['situacion'] === 'S3' && I::CORRESPONDENCIA['D7']['unidad'] === 4, 'la correspondencia es la del documento 3, sección 4.1');
$mejores = [];
foreach (I::CLAVE as $s => $k) {
    $mejores[] = array_search(2, $k['puntos'], true);
}
local_chatbot_verificar(array_count_values($mejores) == ['a' => 2, 'b' => 2, 'c' => 2, 'd' => 2] && I::CLAVE['S1']['puntos'] === ['c' => 2, 'b' => 1, 'a' => 0, 'd' => 0]
    && I::CLAVE['S8']['puntos']['c'] === 1, 'la clave es la del documento 3 (4.3) y la mejor alternativa se reparte: dos veces cada letra');
local_chatbot_verificar(I::ITEMS[1]['parte'] === 'A' && I::ITEMS[12]['parte'] === 'B' && I::ITEMS[21]['parte'] === 'C' && I::ITEMS[29]['parte'] === 'D'
    && I::PARTES['D']['pregunta'] === '' && I::PARTES['B']['pregunta'] !== '', 'partes A a D y sus preguntas opcionales (la D no tiene)');

// =====================================================================================================================
// Diagnostico: niveles, alertas y prioridades
// =====================================================================================================================
/**
 * Respuestas: todos los items en $base y cada situacion con la alternativa de $puntos puntos; luego se aplican los cambios.
 */
function local_chatbot_respuestas(int $base, int $puntos, array $cambios = []): array {
    $r = ['final' => 'Mi práctica se orienta al enfoque, con brechas en evaluación.', 'f' => []];
    foreach (I::ITEMS as $n => $it) {
        $r['i' . $n] = $base;
    }
    foreach (I::CLAVE as $s => $k) {
        $r[strtolower($s)] = array_search($puntos, $k['puntos'], true);
    }
    return D::clean(array_merge($r, $cambios));
}
/**
 * Pone todos los items de una dimension en un valor.
 */
function local_chatbot_dim(string $d, int $valor): array {
    $salida = [];
    foreach (I::CORRESPONDENCIA[$d]['items'] as $n) {
        $salida['i' . $n] = $valor;
    }
    return $salida;
}
function local_chatbot_sit(string $d, int $puntos): array {
    $s = I::CORRESPONDENCIA[$d]['situacion'];
    return [strtolower($s) => array_search($puntos, I::CLAVE[$s]['puntos'], true)];
}

local_chatbot_verificar(D::declared_level(2.99) === D::INICIAL && D::declared_level(3.0) === D::INTERMEDIO && D::declared_level(3.99) === D::INTERMEDIO
    && D::declared_level(4.0) === D::AVANZADO, 'umbrales del nivel declarado: menos de 3,0 / 3,0 a menos de 4,0 / 4,0 o más');
local_chatbot_verificar(D::demonstrated_level(0) === D::INICIAL && D::demonstrated_level(1) === D::INTERMEDIO && D::demonstrated_level(2) === D::AVANZADO,
    'nivel demostrado: 0 inicial, 1 intermedio, 2 avanzado');

// Perfil A del documento 2.9, seccion 6: inicial en D2 con alerta de brecha no percibida.
$r = D::compute(local_chatbot_respuestas(3, 1, local_chatbot_dim('D2', 5) + local_chatbot_sit('D2', 0)));
local_chatbot_verificar($r['dimensiones']['D2']['declarado'] === D::AVANZADO && $r['dimensiones']['D2']['demostrado'] === D::INICIAL
    && $r['dimensiones']['D2']['final'] === D::INICIAL && in_array(D::BRECHA_NO_PERCIBIDA, $r['dimensiones']['D2']['alertas'], true)
    && $r['prioridades'][0] === 'D2' && D::unit_level($r, 1) === D::INICIAL && D::unit_level($r, 2) === D::INTERMEDIO,
    'Perfil A (documento 2.9): D2 declarado avanzado y demostrado inicial es brecha no percibida, prioridad 1 y unidad 1 inicial');

// PDP de Marcela Rojas (documento 5, seccion 7.1): D1 avanzado, D2 a D7 intermedio y D8 inicial con prioridad marcada.
$marcela = local_chatbot_respuestas(3, 1, local_chatbot_dim('D1', 5) + local_chatbot_sit('D1', 2) + local_chatbot_dim('D8', 2)
    + ['f' => ['D8']]);
$r = D::compute($marcela);
$finales = array_map(static function($x) {
    return $x['final'];
}, $r['dimensiones']);
local_chatbot_verificar($finales === ['D1' => 'avanzado', 'D2' => 'intermedio', 'D3' => 'intermedio', 'D4' => 'intermedio', 'D5' => 'intermedio',
    'D6' => 'intermedio', 'D7' => 'intermedio', 'D8' => 'inicial'], 'Marcela (documento 5): D1 avanzado, D2 a D7 intermedio y D8 inicial');
local_chatbot_verificar(in_array(D::PRIORIDAD_COINCIDENTE, $r['dimensiones']['D8']['alertas'], true) && $r['prioridades'] === ['D8']
    && $r['fortalezas'] === ['D1'] && $r['dimensiones']['D8']['prioridad'] === 1 && $r['instrumento'] === I::HUELLA,
    'Marcela: D8 es prioridad coincidente (marcada en la parte F) y D1 su fortaleza');

// Promedios con decimales (D4 tiene 8 items).
$x = D::compute(local_chatbot_respuestas(3, 1, ['i3' => 4, 'i5' => 4, 'i6' => 4, 'i7' => 4, 'i8' => 4, 'i16' => 4, 'i17' => 4, 'i21' => 3]
    + local_chatbot_sit('D4', 2)))['dimensiones']['D4'];
local_chatbot_verificar($x['promedio'] === 3.88 && $x['declarado'] === D::INTERMEDIO && $x['final'] === D::INTERMEDIO
    && in_array(D::FORTALEZA_NO_RECONOCIDA, $x['alertas'], true), 'un promedio de 3,875 es intermedio; demostrar más de lo declarado es fortaleza no reconocida');
$x = D::compute(local_chatbot_respuestas(3, 1, local_chatbot_dim('D4', 4) + local_chatbot_sit('D4', 2) + ['f' => ['D4']]))['dimensiones']['D4'];
local_chatbot_verificar($x['final'] === D::AVANZADO && in_array(D::PRIORIDAD_NO_CONFIRMADA, $x['alertas'], true) && $x['prioridad'] === null,
    'una dimensión marcada en la parte F con nivel final avanzado es prioridad no confirmada y no se prioriza');

// Orden de las prioridades y maximo de tres.
$r = D::compute(local_chatbot_respuestas(3, 1, local_chatbot_dim('D7', 5) + local_chatbot_sit('D7', 0)
    + local_chatbot_dim('D1', 2) + local_chatbot_dim('D2', 2) + ['f' => ['D1', 'D3']]));
local_chatbot_verificar($r['prioridades'] === ['D7', 'D1', 'D2'] && $r['dimensiones']['D3']['prioridad'] === null,
    'orden: brecha no percibida (D7), inicial coincidente (D1), inicial (D2); el intermedio marcado (D3) queda fuera por el máximo de tres');
$r = D::compute(local_chatbot_respuestas(2, 0));
local_chatbot_verificar($r['prioridades'] === ['D1', 'D2', 'D3'] && $r['fortalezas'] === [], 'con todo inicial, las tres primeras dimensiones en orden');
$r = D::compute(local_chatbot_respuestas(5, 2));
local_chatbot_verificar($r['prioridades'] === [] && count($r['fortalezas']) === 8, 'con todo avanzado no hay prioridades y todas son fortalezas');
local_chatbot_verificar(D::unit_level($r, 3) === D::AVANZADO && D::unit_level(D::compute(local_chatbot_respuestas(5, 2, local_chatbot_sit('D6', 1))), 3) === D::INTERMEDIO,
    'el nivel de la unidad es el menor entre sus dimensiones');

// Completitud y limpieza.
local_chatbot_verificar(count(D::missing(D::clean([]))) === 44, 'un diagnóstico vacío pide 35 ítems, 8 situaciones y la pregunta final');
local_chatbot_verificar(D::missing(local_chatbot_respuestas(3, 1, ['f' => ['D1', 'D2', 'D3', 'D4']])) === ['f_max']
    && D::missing(local_chatbot_respuestas(3, 1, ['f' => ['D1', 'D2', 'D3']])) === [] && D::missing(local_chatbot_respuestas(3, 1, ['final' => ' '])) === ['final'],
    'la parte F admite hasta tres ámbitos y la pregunta final es obligatoria');
$sucia = D::clean(['i1' => 6, 'i2' => 0, 'i3' => '4', 's1' => 'E', 's2' => 'B', 'f' => ['D9', 'D2']]);
local_chatbot_verificar($sucia['i1'] === 0 && $sucia['i2'] === 0 && $sucia['i3'] === 4 && $sucia['s1'] === '' && $sucia['s2'] === 'b' && $sucia['f'] === ['D2'],
    'valores fuera de escala, alternativas y dimensiones inexistentes se descartan');
$txt = D::to_text(D::compute($marcela), $marcela);
local_chatbot_verificar(strpos($txt, 'D8. Planificación de mejoras en el desempeño profesional (unidad 4): declarado inicial (promedio 2,0), demostrado intermedio, final inicial; alertas: fortaleza no reconocida, prioridad coincidente; prioridad: 1; marcada en la parte F') !== false
    && strpos($txt, 'Pregunta final de autoanálisis:') !== false && stripos($txt, 'clave') === false && strpos($txt, 'S8') === false
    && !preg_match('/ítems?\s+\d/u', $txt), 'el resultado para el asistente lleva niveles, alertas y prioridades, sin ítems, situaciones ni clave');

// =====================================================================================================================
// Prompt maestro y pedidos al asistente
// =====================================================================================================================
$b = nucleo_prompt::BLOQUES;
local_chatbot_verificar(array_keys($b) === ['rol', 'documentos', 'estructura', 'interaccion', 'gobernanza', 'economia', 'formato', 'p1', 'p2', 'p3',
    'p4', 'p5', 'p6', 'ajustes', 'calidad', 'registro', 'inicio'] && preg_match('/^[0-9a-f]{12}$/', nucleo_prompt::HUELLA) === 1,
    'el prompt maestro está completo, en sus 17 bloques');
$reglas = true;
for ($i = 1; $i <= 9; $i++) {
    $reglas = $reglas && strpos($b['gobernanza'], 'REGLA ' . $i . '.') !== false;
}
local_chatbot_verificar($reglas && strpos($b['rol'], 'Eres el Asistente de desarrollo profesional') === 0 && strpos($b['p1'], '300 palabras') !== false
    && strpos($b['p2'], '150 palabras') !== false && strpos($b['gobernanza'], 'Escribes «realimentación», no «retroalimentación»') !== false,
    'el prompt es textual: rol, las nueve reglas de gobernanza y las extensiones de las páginas');
$pb = A::build_prompt('bienvenida', ['perfil' => P::to_text($limpia), 'calendario' => A::calendar_text(P::calendar('1a2'))]);
local_chatbot_verificar(strpos($pb, $b['rol']) === 0 && strpos($pb, $b['gobernanza']) !== false && strpos($pb, $b['p1']) !== false
    && strpos($pb, $b['p2']) === false && strpos($pb, $b['p3']) === false && strpos($pb, 'Total estimado: 9 semanas') !== false
    && strpos($pb, 'P11. Curso en que aplicará lo aprendido: Manipulación de alimentos') !== false,
    'el pedido de la bienvenida lleva el rol, las reglas, la pestaña 1, la ficha y el calendario, y no las otras pestañas');
local_chatbot_verificar(strpos($pb, 'REGISTRO PARA EL DASHBOARD') === false && strpos($pb, 'INICIO OPERATIVO') === false
    && strpos($pb, 'FORMULARIO DE AJUSTES') === false && strpos($pb, 'CÓMO SE APLICA EN ESTA PLATAFORMA') !== false
    && strpos($pb, 'no más de 300 palabras') !== false, 'sin ajuste no lleva el formulario de ajustes; lleva las reglas de la plataforma');
$pd = A::build_prompt('diagnostico', ['perfil' => P::to_text($limpia), 'diagnostico' => $txt, 'ajustes' => 'Más breve, por favor',
    'actual' => 'Síntesis anterior']);
local_chatbot_verificar(strpos($pd, $b['p2']) !== false && strpos($pd, $b['p1']) === false && strpos($pd, 'MATRIZ DE BRECHAS') !== false
    && strpos($pd, $b['ajustes']) !== false && strpos($pd, 'Más breve, por favor') !== false && strpos($pd, 'Síntesis anterior') !== false
    && strpos($pd, 'no la repita') !== false && strpos($pd, 'CALENDARIO') === false,
    'el pedido de los resultados lleva la pestaña 2, el resultado calculado y, en un ajuste, la solicitud y la versión vigente');
// Hallazgos de la prueba con la IA real del 30-11-2026: el modelo copio el ejemplo «[REVISAR: motivo breve]» al explicar las
// marcas (la plataforma lo contaba como un dato por confirmar) y escribio «Como facilitador» suponiendo el genero.
local_chatbot_verificar(strpos($pb, 'escriba «la marca REVISAR», sin corchetes') !== false && strpos($pb, 'lenguaje inclusivo') !== false
    && strpos($pb, 'no suponga el género') !== false && strpos($pb, 'La pestaña 2 ya quedó habilitada') !== false
    && strpos($pd, 'La pestaña 2 ya quedó habilitada') === false,
    'las reglas de la plataforma piden lenguaje inclusivo, reservan los corchetes de [REVISAR] y aclaran que la pestaña 2 ya está abierta');
local_chatbot_verificar(array_keys(A::TIPOS) === ['bienvenida', 'diagnostico', 'proyecto', 'pdp', 'articulacion']
    && A::TIPOS['bienvenida'][0] === 'n1' && A::TIPOS['diagnostico'][0] === 'n2' && A::TIPOS['proyecto'][0] === 'n4'
    && A::TIPOS['pdp'][0] === 'n5' && A::TIPOS['articulacion'][0] === 'n6' && strpos(A::PROMPT_VERSION, 'M1N-') === 0,
    'cada página pide la librería de su tarea (n1, n2, n4 desde la Fase 3, n5 desde la Fase 4 y n6 desde la Fase 5)');

// =====================================================================================================================
// Cadenas que el codigo arma con una variable
// =====================================================================================================================
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$claves = [];
foreach (['dimension', 'declarado', 'demostrado', 'final', 'alerta', 'prioridad'] as $k) {
    $claves[] = 'nc_matriz_' . $k;
}
foreach ([D::BRECHA_NO_PERCIBIDA, D::FORTALEZA_NO_RECONOCIDA, D::PRIORIDAD_COINCIDENTE, D::PRIORIDAD_NO_CONFIRMADA] as $k) {
    $claves[] = 'nc_alerta_' . $k;
}
foreach (array_keys(D::ORDEN) as $k) {
    $claves[] = 'nc_nivel_' . $k;
}
foreach (['servicio', 'sinclave', 'sinperfil', 'sindiagnostico', 'ilegible', 'tiempo', 'tipo'] as $k) {
    $claves[] = 'nc_error_' . $k;
}
foreach (['rol', 'paginas', 'decide', 'alcance', 'datos'] as $k) {
    $claves[] = 'nc_condiciones_' . $k;
}
$faltan = array_values(array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k]) || !isset($en[$k]);
}));
local_chatbot_verificar($faltan === [], 'las cadenas armadas con variables existen en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));
local_chatbot_verificar(($es['nc_condiciones_acepto'] ?? '') === 'Acepto las condiciones de uso responsable de la IA',
    'la aceptación usa el texto de la Especificación TI (sección 3)');

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Fase 1 del Núcleo conforme: ficha, calendario, diagnóstico y pedidos al asistente.\n";
    exit(0);
}
echo "Fase 1 del Núcleo NO conforme: revisar classes/nucleo_perfil.php, nucleo_diagnostico.php y nucleo_asistente.php.\n";
exit(1);
