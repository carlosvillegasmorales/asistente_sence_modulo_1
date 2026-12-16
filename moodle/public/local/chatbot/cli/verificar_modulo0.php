<?php
/**
 * Verifica el Modulo 0 «Calidad de la plataforma» sin base de datos (plan: docs/PLAN_MODULO0.md).
 *
 * - Fichas (producto 0.4): ids y codigos de item unicos; condiciones, tablas y precargas que apuntan a campos existentes; el
 *   formulario no pregunta el grupo ni el nombre; P12 y P13 solo en el grupo de prueba; P11 segun grupo y modalidad; y, si
 *   el envio del cliente esta en docs/, cada opcion de las fichas ex ante, durante y ex post es textual de su anexo.
 * - Motor de formularios (m0_ficha): opciones excluyentes, «Otro», condiciones (tambien encadenadas), obligatorias por
 *   opcion, tablas, fechas, devolucion por campo, origen de la precarga e items para el asistente sin datos privados.
 * - Textos (3.3 y producto 0.10): las dos declaraciones textuales del cliente, la version con huella, los datos entre
 *   corchetes, la presentacion y el consentimiento del estudio sin revelar que grupo recibe la plataforma, y el catalogo de
 *   motivos.
 * - Cola (0.8 §6.1 y prompt 0.7): clave de idempotencia, tareas habilitadas por parametros, paquete sin grupo ni nombre,
 *   lectura del JSON, encabezado comun y esquema de la tarea 1; el prompt maestro es el del cliente, sin cambios.
 * - Regla del proyecto: nada del Modulo 0 escribe en el libro de calificaciones.
 *
 * Uso:  php cli/verificar_modulo0.php
 */

require_once(__DIR__ . '/_puro.php');
if (!function_exists('s')) {
    function s($t) {
        return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
    }
}
foreach (['ux', 'nucleo', 'modulo2_setup', 'modulo3_setup', 'nucleo_setup', 'nucleo_perfil', 'm0', 'm0_ficha', 'm0_fichas',
        'm0_fichas_control', 'm0_textos', 'm0_textos_010', 'm0_consent', 'm0_cola', 'm0_valoracion'] as $clase) {
    if (file_exists(__DIR__ . '/../classes/' . $clase . '.php')) {
        require_once(__DIR__ . '/../classes/' . $clase . '.php');
    }
}

use local_chatbot\m0;
use local_chatbot\m0_cola;
use local_chatbot\m0_consent;
use local_chatbot\m0_ficha;
use local_chatbot\m0_fichas;
use local_chatbot\m0_textos;
use local_chatbot\m0_textos_010;
use local_chatbot\m0_valoracion;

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

/** Texto de un .docx (todas las celdas y parrafos), con espacios normalizados. */
function local_chatbot_docx_text(string $ruta): ?string {
    if (!is_file($ruta) || !class_exists('ZipArchive')) {
        return null;
    }
    $z = new ZipArchive();
    if ($z->open($ruta) !== true) {
        return null;
    }
    $xml = (string) $z->getFromName('word/document.xml');
    $z->close();
    $xml = preg_replace(['/<w:tab\/>/', '/<\/w:p>/'], [' ', "\n"], $xml);
    return local_chatbot_norm(html_entity_decode(strip_tags((string) $xml), ENT_QUOTES | ENT_XML1, 'UTF-8'));
}

function local_chatbot_norm(string $t): string {
    return trim((string) preg_replace('/\s+/u', ' ', str_replace(["\u{00A0}", '☐'], ' ', $t)));
}

$envio = realpath(__DIR__ . '/../../../../../docs/Envío TI - Módulo 0/Envío TI - Módulo 0');
$k = $envio ? $envio . '/2 Configuración del asistente/Conocimiento - todas las tareas/' : '';

// --- Grupo, codigo y parametros ---
local_chatbot_verificar(m0::group_from_names(['Prueba']) === m0::PRUEBA && m0::group_from_names(['CONTROL']) === m0::CONTROL
    && m0::group_from_names(['Grupo de control', 'Otro']) === m0::CONTROL, 'el grupo sale del nombre del grupo de Moodle');
local_chatbot_verificar(m0::group_from_names(['Prueba', 'Control']) === null && m0::group_from_names([]) === null
    && m0::group_from_names(['Tutores']) === null, 'en los dos grupos o en ninguno, la persona no tiene grupo válido');
$codigos = [];
for ($i = 0; $i < 200; $i++) {
    $codigos[] = m0::new_code();
}
local_chatbot_verificar(count(array_filter($codigos, [m0::class, 'valid_code'])) === 200 && count(array_unique($codigos)) > 195,
    'los códigos seudónimos son válidos y aleatorios');
local_chatbot_verificar(!array_filter($codigos, static function($c) {
    return preg_match('/^(P|C)-/', $c);
}), 'el código no lleva la letra del grupo (valoración ciega, plan D-4)');
local_chatbot_verificar(m0::valid_parameters('caso_simulado', 'control_y_prueba') && !m0::valid_parameters('otro', 'solo_control'),
    'modalidad y composición se validan (0.1 §2)');
local_chatbot_verificar(m0::group_in_composition(m0::CONTROL, 'solo_control') && !m0::group_in_composition(m0::PRUEBA, 'solo_control')
    && !m0::group_in_composition(m0::CONTROL, 'solo_prueba') && m0::group_in_composition(m0::PRUEBA, 'control_y_prueba'),
    'cada composición activa solo sus grupos (0.1 §2.2)');

// --- Definicion de las fichas ---
$fichas = ['perfil prueba' => m0_fichas::perfil(m0::PRUEBA, 'caso_simulado'),
    'perfil control' => m0_fichas::perfil(m0::CONTROL, 'caso_simulado'), 'ex ante' => m0_fichas::exante()];
if (class_exists('\local_chatbot\m0_fichas_control')) {
    $fichas['durante'] = m0_fichas::get(m0_fichas::DURANTE, m0::CONTROL, 'caso_simulado');
    $fichas['ex post'] = m0_fichas::get(m0_fichas::EXPOST, m0::CONTROL, 'caso_simulado');
}
local_chatbot_verificar(count($fichas) === 5, 'están definidas las cuatro fichas del estudio');
$tipos = [m0_ficha::T_UNA, m0_ficha::T_VARIAS, m0_ficha::T_TEXTO, m0_ficha::T_PARRAFO, m0_ficha::T_DESCRIPCION, m0_ficha::T_NUMERO,
    m0_ficha::T_FECHA, m0_ficha::T_LISTA, m0_ficha::T_ESCALA, m0_ficha::T_TABLA];
$prefijos = ['perfil prueba' => 'PF.', 'perfil control' => 'PF.', 'ex ante' => 'EA.', 'durante' => 'DU.', 'ex post' => 'EP.'];
foreach ($fichas as $nombre => $def) {
    $ids = [];
    $cods = [];
    $mal = [];
    $vistos = [];
    foreach ($def as $s) {
        foreach ($s['campos'] as $c) {
            $ids[] = $c['id'];
            $cods[] = strtoupper($c['cod'] ?? '');
            if (!in_array($c['tipo'], $tipos, true)) {
                $mal[] = $c['id'] . ' (tipo)';
            }
            if (in_array($c['tipo'], [m0_ficha::T_UNA, m0_ficha::T_VARIAS, m0_ficha::T_LISTA, m0_ficha::T_ESCALA], true)
                    && empty($c['opciones'])) {
                $mal[] = $c['id'] . ' (sin opciones)';
            }
            if (strpos((string) ($c['cod'] ?? ''), $prefijos[$nombre]) !== 0) {
                $mal[] = $c['id'] . ' (prefijo)';
            }
            foreach (['si', 'requerido_si'] as $cond) {
                if (!empty($c[$cond]) && !in_array($c[$cond]['campo'], $vistos, true)) {
                    $mal[] = $c['id'] . " ({$cond} apunta a un campo que no está antes)";
                }
            }
            if (!empty($c['filas_de']) && !in_array($c['filas_de'], $vistos, true)) {
                $mal[] = $c['id'] . ' (filas_de)';
            }
            if (!empty($c['otro']) && !isset($c['opciones'][$c['otro']])) {
                $mal[] = $c['id'] . ' (otro)';
            }
            foreach ((array) ($c['excluyentes'] ?? []) as $x) {
                if (!isset($c['opciones'][$x])) {
                    $mal[] = $c['id'] . ' (excluyente)';
                }
            }
            $vistos[] = $c['id'];
        }
    }
    local_chatbot_verificar(count($ids) === count(array_unique($ids)) && count($cods) === count(array_unique($cods)),
        "ficha {$nombre}: ids y códigos de ítem únicos");
    local_chatbot_verificar($mal === [], "ficha {$nombre}: tipos, opciones, prefijo y condiciones bien formados"
        . ($mal ? ': ' . implode(', ', array_slice($mal, 0, 6)) : ''));
    $textos = mb_strtolower(implode(' ', array_map(static function($c) {
        return $c['label'];
    }, m0_ficha::fields($def))));
    local_chatbot_verificar(strpos($textos, 'grupo del piloto') === false && strpos($textos, 'nombre de la persona facilitadora') === false
        && !preg_match('/\bfirma\b/u', $textos), "ficha {$nombre}: no pregunta el grupo, el nombre ni la firma (0.4 §1.2)");
}
$pp = m0_ficha::fields($fichas['perfil prueba']);
$pc = m0_ficha::fields($fichas['perfil control']);
local_chatbot_verificar(isset($pp['p12'], $pp['p13']) && !isset($pc['p12']) && !isset($pc['p13']) && !empty($pp['p13']['opcional']),
    'P12 y P13 solo en el grupo de prueba; P13 opcional (0.4 §3)');
local_chatbot_verificar($pc['p11_curso']['label'] === 'Último curso implementado'
    && strpos($pp['p11_curso']['label'], 'Módulo 2') !== false
    && m0_ficha::fields(m0_fichas::perfil(m0::CONTROL, 'cursos_en_ejecucion'))['p11_curso']['label'] === 'El curso que ejecuta durante el piloto',
    'el enunciado de P11 depende del grupo y de la modalidad (0.4 §7)');
$ea = m0_ficha::fields($fichas['ex ante']);
local_chatbot_verificar(!empty($ea['a_organismo']['privado']) && $ea['b1']['cod'] === 'EA.B1' && $ea['c1']['cod'] === 'EA.C1'
    && $ea['d3_v']['verificacion'] === true, 'ex ante: organismo ejecutor privado, códigos del anexo y verificación de D3');
local_chatbot_verificar(count($fichas['ex ante']) === 6 && count(array_filter(array_keys($ea), static function($id) {
    return preg_match('/^e[1-7]$/', $id);
})) === 7, 'ex ante: secciones A a F y las siete preguntas E1 a E7');
if (isset($fichas['durante'])) {
    // Precargas que vienen de otra ficha: deben apuntar a campos que existen.
    $origenes = ['durante' => m0_ficha::fields(m0_fichas::exante()), 'ex post' => m0_ficha::fields($fichas['durante'])];
    $mal = [];
    foreach ($origenes as $nombre => $fuente) {
        foreach (m0_ficha::fields($fichas[$nombre]) as $c) {
            if (!empty($c['precarga']) && !isset($fuente[$c['precarga']])) {
                $mal[] = $c['id'] . ' <- ' . $c['precarga'];
            }
        }
    }
    local_chatbot_verificar($mal === [], 'durante y ex post: cada precarga apunta a un campo de la ficha anterior'
        . ($mal ? ': ' . implode(', ', $mal) : ''));
}

// Textos de las opciones: textuales de los anexos (Parte 1), si el envio del cliente esta en docs/.
$anexos = ['ex ante' => 'K4 Ficha Ex Ante Práctica de Diseño (Parte 1, Anexo 1).docx',
    'durante' => 'K5 Ficha Durante Registro de la Implementación (Parte 1, Anexo 2).docx',
    'ex post' => 'K6 Ficha Ex Post Evaluación del Ciclo Formativo (Parte 1, Anexo 3).docx'];
foreach ($anexos as $nombre => $archivo) {
    $texto = $k ? local_chatbot_docx_text($k . $archivo) : null;
    if ($texto === null || !isset($fichas[$nombre])) {
        echo "  (se omite la comparación textual de la ficha {$nombre}: el envío del cliente no está en docs/)\n";
        continue;
    }
    $distintas = [];
    foreach (m0_ficha::fields($fichas[$nombre]) as $c) {
        // La lista de regiones la agrega el formulario (el anexo deja la region en blanco).
        $listas = [$c['tipo'] === m0_ficha::T_LISTA ? [] : (array) ($c['opciones'] ?? [])];
        foreach ((array) ($c['columnas'] ?? []) as $col) {
            $listas[] = (array) ($col['opciones'] ?? []);
        }
        foreach ($listas as $opciones) {
            foreach ($opciones as $op) {
                // Las escalas llevan «N – etiqueta»; se busca la etiqueta.
                $op = local_chatbot_norm((string) preg_replace('/^\d\s*[–-]\s*/u', '', (string) $op));
                if ($op !== '' && mb_strlen($op) > 3 && mb_stripos($texto, $op) === false) {
                    $distintas[] = $c['id'] . ': «' . mb_substr($op, 0, 50) . '»';
                }
            }
        }
    }
    local_chatbot_verificar($distintas === [], "ficha {$nombre}: cada opción es textual del anexo"
        . ($distintas ? ' (' . count($distintas) . '): ' . implode('; ', array_slice($distintas, 0, 4)) : ''));
}

// --- Motor de formularios ---
$def = m0_fichas::exante();
$d = m0_ficha::clean($def, ['d3' => ['lms', 'sin', 'software'], 'c_motivos' => ['empleo'], 'c_motivos_otro' => 'x',
    'a_participantes' => '-3', 'a_inicio' => '2026-02-30', 'b1' => '9', 'zzz' => 'no existe']);
local_chatbot_verificar($d['d3'] === ['sin'] && $d['c_motivos_otro'] === '' && $d['a_participantes'] === '' && $d['a_inicio'] === ''
    && $d['b1'] === '' && !isset($d['zzz']), 'clean(): ausencia excluyente, «Otro» sin elegir, número, fecha y opción inválidos');
$faltan = m0_ficha::missing($def, m0_ficha::clean($def, []));
local_chatbot_verificar(in_array('b1', $faltan, true) && in_array('b1_d', $faltan, true) && !in_array('c1_d', $faltan, true)
    && !in_array('c2_como', $faltan, true) && !in_array('f3', $faltan, true) && !in_array('d3_obs', $faltan, true),
    'missing(): obligatorias, condicionales ocultas y opcionales');
$d = m0_ficha::clean($def, ['c1' => '4', 'c2' => 'si', 'c4' => 'no', 'd3' => ['audiovisual'], 'c_motivos' => ['otro']]);
$faltan = m0_ficha::missing($def, $d);
local_chatbot_verificar(in_array('c1_d', $faltan, true) && in_array('c2_como', $faltan, true) && in_array('c2_evid', $faltan, true)
    && !in_array('c4_d', $faltan, true) && !in_array('d3_v', $faltan, true) && in_array('c_motivos_otro', $faltan, true),
    'missing(): descripción exigida por la opción, preguntas que se abren y «Otro» sin precisar');
$d['d3'] = ['lms', 'guias'];
local_chatbot_verificar(in_array('d3_v', m0_ficha::missing($def, $d), true), 'la descripción de verificación aparece con la '
    . 'plataforma virtual marcada (0.4 §1.5)');
$d = m0_ficha::clean($def, ['a_inicio' => '2027-05-01']);
local_chatbot_verificar(in_array('a_inicio', m0_ficha::missing($def, $d, '2026-12-15'), true)
    && !in_array('a_inicio', m0_ficha::missing($def, $d), true), 'una fecha posterior al envío se rechaza');
// Condiciones encadenadas: si la madre se oculta, la hija tambien.
$cadena = [1 => ['titulo' => 'x', 'campos' => [
    ['id' => 'a', 'cod' => 'X.a', 'tipo' => m0_ficha::T_UNA, 'label' => 'a', 'opciones' => ['si' => 'Sí', 'no' => 'No']],
    ['id' => 'b', 'cod' => 'X.b', 'tipo' => m0_ficha::T_UNA, 'label' => 'b', 'opciones' => ['1' => '1', '2' => '2'],
        'si' => ['campo' => 'a', 'en' => ['si']]],
    ['id' => 'c', 'cod' => 'X.c', 'tipo' => m0_ficha::T_DESCRIPCION, 'label' => 'c', 'si' => ['campo' => 'b', 'en' => ['2']]],
    ['id' => 'd', 'cod' => 'X.d', 'tipo' => m0_ficha::T_UNA, 'label' => 'd', 'opciones' => ['r' => 'R', 'n' => 'No recogí'],
        'opcional' => true],
    ['id' => 'e', 'cod' => 'X.e', 'tipo' => m0_ficha::T_TEXTO, 'label' => 'e', 'si' => ['campo' => 'd', 'no_en' => ['n']]],
    ['id' => 't', 'cod' => 'X.t', 'tipo' => m0_ficha::T_TABLA, 'label' => 't', 'agregables' => true, 'max' => 3,
        'columnas' => [['id' => 'k', 'tipo' => m0_ficha::T_TEXTO, 'label' => 'k']]],
    ['id' => 'u', 'cod' => 'X.u', 'tipo' => m0_ficha::T_TABLA, 'label' => 'u', 'filas_de' => 't',
        'columnas' => [['id' => 'n', 'tipo' => m0_ficha::T_TEXTO, 'label' => 'n'],
            ['id' => 'o', 'tipo' => m0_ficha::T_TEXTO, 'label' => 'o', 'opcional' => true]]],
]]];
$d = m0_ficha::clean($cadena, ['a' => 'no', 'b' => '2', 'c' => '', 't' => [['k' => ''], ['k' => '']]]);
$faltan = m0_ficha::missing($cadena, $d);
local_chatbot_verificar(!in_array('c', $faltan, true) && !in_array('e', $faltan, true) && in_array('t', $faltan, true),
    'condición encadenada oculta a la nieta; «no_en» sin respuesta no abre; tabla con filas vacías no cuenta');
$d = m0_ficha::clean($cadena, ['a' => 'si', 'b' => '2', 'd' => 'r', 't' => [['k' => 'C1'], ['k' => 'C2'], ['k' => 'C3'], ['k' => 'C4']],
    'u' => [['n' => 'x']]]);
$faltan = m0_ficha::missing($cadena, $d);
local_chatbot_verificar(count($d['t']) === 3 && count($d['u']) === 3 && in_array('c', $faltan, true) && in_array('e', $faltan, true)
    && in_array('u.1.n', $faltan, true) && in_array('u.2.n', $faltan, true) && !in_array('u.0.o', $faltan, true),
    'tablas: máximo de filas, una fila por fila de origen y columnas obligatorias por fila');
local_chatbot_verificar(m0_ficha::editable('b1', m0::BORRADOR, []) && m0_ficha::editable('b1', m0::DEVUELTA, ['b1'])
    && !m0_ficha::editable('c1', m0::DEVUELTA, ['b1']) && !m0_ficha::editable('b1', m0::ENVIADA, [])
    && !m0_ficha::editable('b1', m0::ACEPTADA, []), 'devuelta: solo se editan los campos señalados (0.4 §1.6)');
$merge = m0_ficha::merge_returned(['b1' => '1', 'b1_d' => 'vieja', 'c1' => '2'], ['b1' => '3', 'b1_d' => 'nueva', 'c1' => '5'],
    ['b1_d']);
local_chatbot_verificar($merge === ['b1' => '1', 'b1_d' => 'nueva', 'c1' => '2'], 'al reenviar solo cambian los campos devueltos');
local_chatbot_verificar(m0_ficha::origins(['a_plan' => 'Soldadura', 'a_modalidad' => 'presencial'],
    ['a_plan' => 'Soldadura', 'a_modalidad' => 'hibrida']) === ['a_plan' => 'precarga', 'a_modalidad' => 'persona'],
    'origen del dato precargado: confirmado o cambiado por la persona');
local_chatbot_verificar(m0_fichas::exante_preload(['p11_curso' => 'Soldadura', 'p11_participantes' => '20', 'p11_modalidad' => 'combinada'])
    === ['a_plan' => 'Soldadura', 'a_participantes' => '20', 'a_modalidad' => 'hibrida'], 'precarga de la ex ante desde P11');
$d = m0_ficha::clean($def, ['a_mismo' => 'si', 'a_organismo' => 'OTEC Secreta', 'a_plan' => 'Soldadura', 'c2' => 'no',
    'c2_como' => ['prueba']]);
$items = m0_ficha::items($def, $d, ['a_plan' => 'precarga']);
$cods = array_column($items, 'item');
local_chatbot_verificar(!in_array('EA.A.organismo', $cods, true) && !in_array('EA.A.mismo', $cods, true)
    && !in_array('EA.C2.como', $cods, true) && in_array('EA.B1', $cods, true)
    && strpos(json_encode($items, JSON_UNESCAPED_UNICODE), 'OTEC Secreta') === false,
    'el asistente no recibe el organismo ejecutor ni las preguntas ocultas');
local_chatbot_verificar($items[array_search('EA.A.plan', $cods, true)]['origen'] === 'precarga_confirmada'
    && m0_ficha::field_of_code($def, 'ea.c1') === 'c1' && m0_ficha::field_of_code($def, 'EA.ZZ') === null,
    'origen en los ítems y búsqueda del campo por su código');

// --- Textos ---
$vacios = [];
$llenos = ['m0institucion' => 'Interfases', 'm0correo' => 'a@b.cl', 'm0correoequipo' => 'e@b.cl', 'm0proveedor' => 'X',
    'm0region' => 'Chile', 'm0vigente' => '21/12/2026'];
local_chatbot_verificar(m0_textos::required(m0::CONTROL) === ['estudio', 'ia_estudio']
    && m0_textos::required(m0::PRUEBA) === ['estudio', 'plataforma'], 'cada grupo acepta el estudio y su texto (3.3 §1)');
local_chatbot_verificar(strpos(m0_textos::plain('plataforma', $vacios), '[Nombre de la institución responsable]') !== false
    && strpos(m0_textos::plain('plataforma', $llenos), 'Interfases es responsable') !== false
    && count(m0_textos::missing_data($vacios)) === count(m0_textos::DATOS) && m0_textos::missing_data($llenos) === [],
    'los datos institucionales se completan desde los ajustes; si faltan, quedan entre corchetes');
local_chatbot_verificar(m0_textos::version('plataforma', $vacios) !== m0_textos::version('plataforma', $llenos)
    && m0_textos::version('ia_estudio', $vacios) === m0_textos::version('ia_estudio', $vacios)
    && strpos(m0_textos::version('estudio', $vacios), 'v1.0-') === 0,
    'la versión lleva la huella del texto: si cambia un dato, se pide aceptar de nuevo (3.3 §4)');
$consent = $envio ? local_chatbot_docx_text($envio . '/3 Complemento del Módulo 0/3.3 Consentimiento Informado de la Plataforma, secciones 4 y 5.docx')
    : null;
if ($consent !== null) {
    $distintas = [];
    foreach (['plataforma', 'ia_estudio'] as $clave) {
        $dd = m0_textos::definitions()[$clave];
        $frases = [$dd['titulo'], $dd['casilla'], $dd['pie']];
        foreach ($dd['bloques'] as $b) {
            $frases = array_merge($frases, isset($b['p']) ? [$b['p']] : array_merge([$b['h']], $b['li']));
        }
        foreach ($frases as $f) {
            $f = local_chatbot_norm(m0_textos::fill($f, $vacios, '[v1.0]'));
            if (mb_strpos($consent, $f) === false) {
                $distintas[] = $clave . ': «' . mb_substr($f, 0, 60) . '»';
            }
        }
    }
    local_chatbot_verificar($distintas === [], 'las dos declaraciones son textuales del documento 3.3 (secciones 2 y 3)'
        . ($distintas ? ': ' . implode('; ', array_slice($distintas, 0, 3)) : ''));
} else {
    echo "  (se omite la comparación textual de las declaraciones: el envío del cliente no está en docs/)\n";
}
$neutro = mb_strtolower(json_encode([m0_textos_010::PRESENTACION, m0_textos_010::ESTUDIO], JSON_UNESCAPED_UNICODE));
local_chatbot_verificar(strpos($neutro, 'grupo de prueba') === false && strpos($neutro, 'grupo de control') === false
    && strpos($neutro, 'intervención') === false, 'presentación y consentimiento del estudio no dicen qué grupo recibe la plataforma');
$todo = mb_strtolower(json_encode([m0_textos_010::PRESENTACION, m0_textos_010::ESTUDIO, m0_textos_010::CIERRE,
    m0_textos_010::your_data(m0::CONTROL), m0_textos_010::your_data(m0::PRUEBA),
    m0_textos_010::instructions('perfil', m0::PRUEBA), m0_textos_010::instructions('ex_ante', m0::CONTROL)], JSON_UNESCAPED_UNICODE));
local_chatbot_verificar(strpos($todo, 'retroalimentaci') === false && !preg_match('/\b(tú|tu ficha|puedes|debes)\b/u', $todo),
    'textos en «usted» y con «realimentación» (regla 10 del prompt)');
local_chatbot_verificar(substr_count(json_encode(m0_textos_010::instructions('ex_ante', m0::CONTROL), JSON_UNESCAPED_UNICODE),
    'registro de asistencia') === 1, 'la instrucción trae un solo ejemplo, ajeno a las tendencias (0.4 §1.4)');
local_chatbot_verificar(m0_textos_010::reason('M3', 'EA.C2') === 'La respuesta no es consistente con la respuesta del ítem EA.C2.'
    && m0_textos_010::reason('M1') === 'La descripción no indica qué se hizo en el curso.'
    && m0_textos_010::reason('M9') === m0_textos_010::MOTIVOS['M4'], 'motivos textuales del catálogo de la tarea 1');

// --- Aceptaciones ---
local_chatbot_verificar(m0_consent::is_current((object) ['estado' => 'aceptada', 'version' => 'v1.0-abc'], 'v1.0-abc')
    && !m0_consent::is_current((object) ['estado' => 'retirada', 'version' => 'v1.0-abc'], 'v1.0-abc')
    && !m0_consent::is_current((object) ['estado' => 'aceptada', 'version' => 'v1.0-abc'], 'v1.0-def')
    && !m0_consent::is_current(null, 'v1.0-abc'), 'vigente: aceptada, no retirada y de la versión actual');

// --- Cola ---
local_chatbot_verificar(m0_cola::key('envio_ficha', 5, 1, 'perfil', 9, 0) === m0_cola::key('envio_ficha', 5, 1, 'perfil', 9, 0)
    && m0_cola::key('envio_ficha', 5, 1, 'perfil', 9, 0) !== m0_cola::key('envio_ficha', 5, 1, 'perfil', 9, 1)
    && strlen(m0_cola::key('a', 1, 1, '', 0, 0)) === 40, 'idempotencia: el mismo evento da la misma clave; un reenvío, otra');
local_chatbot_verificar(m0_cola::enabled(1, 'piloto_activo', 'caso_simulado', 'control_y_prueba', 'perfil')
    && m0_cola::enabled(6, 'piloto_activo', 'caso_simulado', 'control_y_prueba')
    && !m0_cola::enabled(5, 'piloto_activo', 'cursos_en_ejecucion', 'control_y_prueba')
    && !m0_cola::enabled(3, 'piloto_activo', 'caso_simulado', 'solo_control')
    && !m0_cola::enabled(1, 'piloto_activo', 'cursos_en_ejecucion', 'solo_prueba', 'durante')
    && m0_cola::enabled(2, 'piloto_activo', 'cursos_en_ejecucion', 'solo_prueba', 'ex_ante')
    && !m0_cola::enabled(1, 'produccion', 'caso_simulado', 'control_y_prueba') && m0_cola::enabled(3, 'produccion', '', '')
    && !m0_cola::enabled(7, 'piloto_activo', 'caso_simulado', 'control_y_prueba')
    && m0_cola::enabled(7, 'piloto_activo', 'caso_simulado', 'control_y_prueba', '', true),
    'tareas habilitadas según estado, modalidad y composición (prompt maestro)');
$piloto = (object) ['estado' => 'piloto_activo', 'codigo' => 'P-2026-01', 'modalidad' => 'caso_simulado',
    'composicion' => 'control_y_prueba'];
$paquete = json_decode(m0_cola::package($piloto, 1, 'ex_ante', 'M0-ABC234', ['ficha' => 'ex_ante', 'items' => $items]), true);
local_chatbot_verificar($paquete['codigo_persona'] === 'M0-ABC234' && $paquete['parametros']['codigo_piloto'] === 'P-2026-01'
    && $paquete['versiones']['conocimiento'] === m0_cola::VERSION_CONOCIMIENTO && !isset($paquete['grupo'])
    && strpos(json_encode($paquete), 'control') === strpos(json_encode($paquete), 'control_y_prueba'),
    'paquete de entrada: parámetros, código y material, sin el grupo de la persona');
local_chatbot_verificar(m0_cola::parse("```json\n{\"a\": 1}\n```") === ['a' => 1] && m0_cola::parse('sin json') === null,
    'lee el JSON aunque venga entre cercas de código');
$cab = ['tarea' => '1', 'subtipo' => 'ex_ante', 'version_prompt' => 'M0-PM 1.0', 'codigo_persona' => 'M0-ABC234',
    'estado_registro' => 'ok', 'alertas' => [], 'observaciones_entrada' => ''];
local_chatbot_verificar(m0_cola::header_error($cab, 1, 'M0-ABC234') === null && m0_cola::header_error($cab, 2, 'M0-ABC234') !== null
    && m0_cola::header_error($cab, 1, 'M0-OTRO22') !== null
    && m0_cola::header_error(['estado_registro' => 'error', 'error' => ['codigo' => 'x']] + $cab, 1, 'M0-ABC234') !== null
    && m0_cola::header_error(['estado_registro' => 'error', 'error' => ['codigo' => 'entrada_incompleta']] + $cab, 1, 'M0-ABC234') === null,
    'encabezado común: tarea, código, estado y códigos de error del prompt');
$def = m0_fichas::exante();
$datos = m0_ficha::clean($def, ['c2' => 'no', 'b1' => '1', 'b1_d' => 'sí']);
$ok = m0_cola::validate_t1($cab + ['ficha' => 'ex_ante', 'resultado' => 'aceptada', 'campos_devueltos' => []], 'ex_ante', $def, $datos);
$dev = m0_cola::validate_t1($cab + ['ficha' => 'ex_ante', 'resultado' => 'devuelta', 'campos_devueltos' => [
    ['item' => 'EA.B1.d', 'motivo' => 'M1'], ['item' => 'EA.C1', 'motivo' => 'm3', 'item_relacionado' => 'EA.C2']]], 'ex_ante', $def,
    $datos);
local_chatbot_verificar(($ok['resultado'] ?? '') === m0::ACEPTADA && ($dev['resultado'] ?? '') === m0::DEVUELTA
    && array_column($dev['devueltos'], 'id') === ['b1_d', 'c1'] && $dev['devueltos'][1]['motivo'] === 'M3'
    && $dev['devueltos'][1]['relacionado'] === 'EA.C2', 'tarea 1: aceptada, o devuelta con campos, motivos y el ítem relacionado');
$malos = [
    ['ficha' => 'perfil', 'resultado' => 'aceptada', 'campos_devueltos' => []],
    ['ficha' => 'ex_ante', 'resultado' => 'quizas', 'campos_devueltos' => []],
    ['ficha' => 'ex_ante', 'resultado' => 'devuelta', 'campos_devueltos' => []],
    ['ficha' => 'ex_ante', 'resultado' => 'aceptada', 'campos_devueltos' => [['item' => 'EA.B1', 'motivo' => 'M1']]],
    ['ficha' => 'ex_ante', 'resultado' => 'devuelta', 'campos_devueltos' => [['item' => 'EA.B1', 'motivo' => 'M7']]],
    ['ficha' => 'ex_ante', 'resultado' => 'devuelta', 'campos_devueltos' => [['item' => 'EA.A.organismo', 'motivo' => 'M4']]],
    ['ficha' => 'ex_ante', 'resultado' => 'devuelta', 'campos_devueltos' => [['item' => 'EA.C2.como', 'motivo' => 'M4']]],
];
$rechazos = 0;
foreach ($malos as $m) {
    $rechazos += isset(m0_cola::validate_t1($cab + $m, 'ex_ante', $def, $datos)['error']) ? 1 : 0;
}
local_chatbot_verificar($rechazos === count($malos), 'tarea 1: se rechaza otra ficha, un resultado inválido, una devolución sin '
    . 'campos, una aceptada con campos, un motivo fuera del catálogo y un ítem privado u oculto');

// --- Prompt maestro y regla del proyecto ---
$prompt = (string) file_get_contents(__DIR__ . '/../m0/prompt_maestro.txt');
local_chatbot_verificar(strpos($prompt, 'M0-PM 1.0') !== false && strpos($prompt, '#TAREA 1. VERIFICAR UNA FICHA') !== false,
    'el prompt maestro del rol está en el plugin');
$original = $envio ? $envio . '/2 Configuración del asistente/2.1 Prompt Maestro Módulo 0 - Instrucciones del rol (0.7).txt' : '';
if ($original && is_file($original)) {
    local_chatbot_verificar(str_replace("\r\n", "\n", $prompt) === str_replace("\r\n", "\n", (string) file_get_contents($original)),
        'el prompt maestro es el del cliente (2.1), sin cambios');
}

// --- Documentos de conocimiento (nota de envio §2; 0.8 §13) ---
$todas = ['K1', 'K2', 'K3', 'K4', 'K5', 'K6'];
local_chatbot_verificar(m0_cola::knowledge_keys(1) === $todas && m0_cola::knowledge_keys(2) === $todas
    && m0_cola::knowledge_keys(7) === array_merge($todas, ['K7', 'K8']),
    'conocimiento: K1 a K6 en todas las tareas; K7 y K8 solo en la tarea 7');
$docs1 = m0_cola::knowledge(1);
$docs7 = m0_cola::knowledge(7);
local_chatbot_verificar($docs1 !== null && $docs7 !== null && count($docs7) === 8,
    'conocimiento: los ocho documentos están en m0/conocimiento/');
local_chatbot_verificar($docs7 !== null && m0_cola::knowledge_fingerprint($docs7) === m0_cola::HUELLA_CONOCIMIENTO,
    'conocimiento: la huella coincide con HUELLA_CONOCIMIENTO (un documento cambiado exige subir VERSION_CONOCIMIENTO)');
if ($docs1 !== null) {
    $bloque = m0_cola::knowledge_block($docs1);
    $p = m0_cola::prompt($prompt, $bloque, '{"tarea": "1"}');
    $enorden = strpos($p, '#TAREA 1. VERIFICAR UNA FICHA') < strpos($p, '===== K1 ·')
        && strpos($p, '===== FIN DE K6 =====') < strrpos($p, '#PAQUETE DE ENTRADA DE ESTA LLAMADA');
    local_chatbot_verificar($enorden && strpos($bloque, m0_cola::VERSION_CONOCIMIENTO) !== false
        && strpos($bloque, '===== K7') === false && strpos($bloque, trim(str_replace("\r\n", "\n", $docs1['K4']))) !== false,
        'conocimiento: el prompt lleva maestro, conocimiento y paquete en ese orden, con K4 completo y sin K7 en la tarea 1');
}
$kdocx = ['K1' => 'Conocimiento - todas las tareas/K1 Escala, Reglas de Conversión y Rúbrica de Producto (0.2).docx',
    'K2' => 'Conocimiento - todas las tareas/K2 Matriz de Articulación (0.3).docx',
    'K3' => 'Conocimiento - todas las tareas/K3 Escenario del Caso Simulado (0.5).docx',
    'K4' => 'Conocimiento - todas las tareas/' . $anexos['ex ante'],
    'K5' => 'Conocimiento - todas las tareas/' . $anexos['durante'],
    'K6' => 'Conocimiento - todas las tareas/' . $anexos['ex post'],
    'K7' => 'Conocimiento - solo tarea 7/K7 Metodología del Estudio Comparado (Parte 1).docx',
    'K8' => 'Conocimiento - solo tarea 7/K8 Vista 4 del Dashboard (Parte 2).docx'];
foreach ($kdocx as $clave => $rel) {
    $ruta = $envio ? $envio . '/2 Configuración del asistente/' . $rel : '';
    if (!$ruta || !is_file($ruta) || !class_exists('ZipArchive') || $docs7 === null) {
        echo "  (se omite la comparación textual de {$clave}: el envío del cliente no está en docs/)\n";
        continue;
    }
    $z = new ZipArchive();
    $z->open($ruta);
    $xml = (string) $z->getFromName('word/document.xml');
    $z->close();
    $md = local_chatbot_norm(str_replace(['<br>', '\\|'], [' ', '|'], $docs7[$clave]));
    $faltan = [];
    foreach (explode('</w:p>', preg_replace('/<w:(tab|br|cr)\/>/', ' ', $xml)) as $parrafo) {
        $t = local_chatbot_norm(html_entity_decode(strip_tags($parrafo), ENT_QUOTES | ENT_XML1, 'UTF-8'));
        if ($t !== '' && mb_strpos($md, $t) === false) {
            $faltan[] = mb_substr($t, 0, 50);
        }
    }
    local_chatbot_verificar($faltan === [], "conocimiento: cada párrafo del Word de {$clave} está, sin cambios, en {$clave}.md"
        . ($faltan ? ' (' . count($faltan) . '): «' . implode('»; «', array_slice($faltan, 0, 3)) . '»' : ''));
}

// Nivel de pensamiento: solo valores que Gemini 3 acepta, y fijado para la tarea 1 (sin fijarlo, un intento agoto los 150 s).
local_chatbot_verificar(isset(m0_cola::PENSAMIENTO[1]) && array_diff(m0_cola::PENSAMIENTO, ['minimal', 'low', 'medium', 'high']) === [],
    'tarea 1: nivel de pensamiento fijado y válido para Gemini 3');

// Tiempos: un intento cabe holgado antes de que la cola recupere la llamada (si no, una llamada viva se ejecutaria dos veces).
local_chatbot_verificar(m0_cola::MAX_SEGUNDOS >= 200 && m0_cola::MAX_SEGUNDOS + 120 < m0_cola::RECUPERAR_SEGUNDOS,
    'cola: el límite de un intento (' . m0_cola::MAX_SEGUNDOS . ' s) deja margen antes de recuperar la llamada ('
    . m0_cola::RECUPERAR_SEGUNDOS . ' s)');
$notas = [m0_cola::attempt_note(1, 240.4, 'servicio: transport_error '), m0_cola::attempt_note(2, 31.6, 'la salida no es un JSON válido')];
local_chatbot_verificar($notas[0] === 'intento 1 (240 s): servicio: transport_error'
    && m0_cola::attempt_log($notas) === 'intento 1 (240 s): servicio: transport_error | intento 2 (32 s): la salida no es un JSON válido'
    && m0_cola::attempt_log([]) === null,
    'cola: cada intento fallido queda registrado con su número, duración y motivo, aunque el siguiente resulte');

// --- Pestana 3: apertura de las fichas y precarga (0.1 §4 a §6; 0.4 §5 y §6) ---
$e = [m0_fichas::PERFIL => 'aceptada', m0_fichas::EXANTE => 'enviada', m0_fichas::DURANTE => '', m0_fichas::EXPOST => ''];
local_chatbot_verificar(m0::form_open(m0_fichas::PERFIL, m0::PRUEBA, 'caso_simulado', [])
    && !m0::form_open(m0_fichas::EXANTE, m0::CONTROL, 'caso_simulado', [m0_fichas::PERFIL => 'borrador'])
    && m0::form_open(m0_fichas::EXANTE, m0::CONTROL, 'caso_simulado', [m0_fichas::PERFIL => 'devuelta']),
    'apertura: el perfil siempre; la ex ante, con el perfil enviado (aunque vuelva devuelto)');
local_chatbot_verificar(m0::form_open(m0_fichas::DURANTE, m0::CONTROL, 'caso_simulado', $e)
    && !m0::form_open(m0_fichas::DURANTE, m0::PRUEBA, 'caso_simulado', $e)
    && !m0::form_open(m0_fichas::DURANTE, m0::CONTROL, 'caso_simulado', [m0_fichas::EXANTE => 'borrador'])
    && !m0::form_open(m0_fichas::EXPOST, m0::CONTROL, 'caso_simulado', $e)
    && m0::form_open(m0_fichas::EXPOST, m0::CONTROL, 'caso_simulado', [m0_fichas::DURANTE => 'devuelta'] + $e),
    'apertura: durante y ex post solo en el grupo de control; la durante con la línea base enviada; la ex post con la durante');
local_chatbot_verificar(!m0::form_open(m0_fichas::DURANTE, m0::CONTROL, 'cursos_en_ejecucion', $e)
    && m0::form_open(m0_fichas::DURANTE, m0::CONTROL, 'cursos_en_ejecucion', $e, ['durante' => true])
    && !m0::form_open(m0_fichas::EXPOST, m0::CONTROL, 'cursos_en_ejecucion', [m0_fichas::DURANTE => 'aceptada'] + $e,
        ['durante' => true])
    && m0::form_open(m0_fichas::EXPOST, m0::CONTROL, 'cursos_en_ejecucion', [m0_fichas::DURANTE => 'aceptada'] + $e,
        ['durante' => true, 'expost' => true]),
    'apertura: con cursos en ejecución, además, «Ficha durante/ex post habilitada» (calendario del curso)');
$pd = m0_fichas::preload(m0_fichas::get(m0_fichas::DURANTE, m0::CONTROL, 'caso_simulado'), ['a_plan' => 'Electricidad domiciliaria']);
$pe = m0_fichas::preload(m0_fichas::get(m0_fichas::EXPOST, m0::CONTROL, 'caso_simulado'), ['du_1_plan' => 'Electricidad',
    'du_1_fechas' => [['fecha' => '2026-10-02'], ['fecha' => '2026-09-07'], ['fecha' => '']], 'du_1_participantes' => '18']);
local_chatbot_verificar(($pd['du_1_plan'] ?? '') === 'Electricidad domiciliaria'
    && $pe === ['ep_id_curso' => 'Electricidad', 'ep_id_desde' => '2026-09-07', 'ep_id_hasta' => '2026-10-02',
        'ep_id_participantes' => '18'],
    'precarga: la durante toma el plan de la ex ante; la ex post, el plan, la primera y la última fecha y los participantes de la '
    . 'durante' . ($pe ? ' (' . json_encode($pe) . ')' : ''));
local_chatbot_verificar(m0_fichas::preload(m0_fichas::get(m0_fichas::EXPOST, m0::CONTROL, 'caso_simulado'), ['du_1_fechas' => []]) === [],
    'precarga: sin datos de origen no se propone nada');

// --- Fase B: condicion de inicio del Modulo 2, traspaso al Nucleo y seguimiento (0.8 §9; 0.1 §8) ---
local_chatbot_verificar(m0::m2_missing(true, 'aceptada', true) === []
    && m0::m2_missing(false, 'devuelta', false) === ['consentimiento', 'perfil', 'lineabase']
    && m0::m2_missing(true, 'enviada', true) === ['perfil'],
    'Módulo 2: el asistente inicia con aceptación vigente, perfil aceptado (no basta enviado) y línea base');
$m0perfil = ['p1' => 'facilitador', 'p11_curso' => 'Electricidad'];
local_chatbot_verificar(m0::nucleo_transfer([], false, false, $m0perfil, true) === [$m0perfil, true]
    && m0::nucleo_transfer([], false, false, [], true) === [[], true]
    && m0::nucleo_transfer(['p1' => 'docente'], true, true, $m0perfil, true) === null
    && m0::nucleo_transfer(['p1' => 'docente'], true, false, $m0perfil, true) === [['p1' => 'docente'], true]
    && m0::nucleo_transfer(['p1' => 'docente'], false, true, $m0perfil, true) === [$m0perfil, false]
    && m0::nucleo_transfer([], false, false, [], false) === null,
    'traspaso al Núcleo: llena un perfil vacío o incompleto, nunca pisa uno completo, y sella la aceptación solo si falta');
$ok = ['perfil' => 'aceptada', 'ex_ante' => 'aceptada'];
local_chatbot_verificar(m0::stage(m0::PRUEBA, true, $ok, true, false, false) === ['etapa' => 'lineabase', 'modulo' => 'm2']
    && m0::stage(m0::PRUEBA, true, $ok, true, true, false) === ['etapa' => 'diseno', 'modulo' => 'm3']
    && m0::stage(m0::PRUEBA, true, $ok, true, true, true) === ['etapa' => 'fase4', 'modulo' => 'm1']
    && m0::stage(m0::PRUEBA, true, ['perfil' => 'devuelta', 'ex_ante' => 'aceptada'], true, false, false)['modulo'] === ''
    && m0::stage(m0::PRUEBA, false, [], false, false, false)['etapa'] === 'pendiente',
    'seguimiento: el grupo de prueba se matricula en el Módulo 2 (línea base con perfil aceptado), 3 (diseño validado) y 1 '
    . '(Fase 4 cerrada)');
local_chatbot_verificar(m0::stage(m0::CONTROL, true, $ok, false, false, false) === ['etapa' => 'lineabase', 'modulo' => '']
    && m0::stage(m0::CONTROL, true, $ok + ['durante' => 'enviada'], false, false, false)['etapa'] === 'durante'
    && m0::stage(m0::CONTROL, true, $ok + ['durante' => 'devuelta'], false, false, false)['etapa'] === 'devuelta'
    && m0::stage(m0::CONTROL, true, $ok + ['durante' => 'aceptada', 'ex_post' => 'aceptada'], false, false, false)['etapa'] === 'expost'
    && m0::stage(m0::CONTROL, true, $ok + ['durante' => 'devuelta', 'ex_post' => 'aceptada'], false, false, false)['etapa'] === 'devuelta',
    'seguimiento: el grupo de control avanza por sus fichas, sin matrícula; una ficha devuelta se muestra como devuelta');
$perfiles = [];
for ($i = 0; $i < 10; $i++) {
    $perfiles[] = ['grupo' => m0::PRUEBA, 'datos' => ['p1' => $i < 5 ? 'facilitador' : 'docente', 'p5' => 'presencial']];
    $perfiles[] = ['grupo' => m0::CONTROL, 'datos' => ['p1' => $i < 7 ? 'facilitador' : 'docente', 'p5' => 'presencial']];
}
$bal = m0::balance($perfiles);
local_chatbot_verificar($bal['p1']['diferencia'] == 20.0 && !$bal['p1']['balanceado'] && $bal['p5']['balanceado']
    && $bal['p5']['diferencia'] == 0.0 && m0::balance(array_slice($perfiles, 0, 1)) === [],
    'balance: diferencia en puntos porcentuales por campo; más de 10 es desbalance; con un solo grupo no se compara');
local_chatbot_verificar(m0::alerts([m0::PRUEBA => 25, m0::CONTROL => 30], 30, 1, $bal)
    === [['consentimientos', 1], ['tamano_prueba', 25], ['desbalance', 'P1']]
    && m0::alerts([m0::PRUEBA => 30, m0::CONTROL => 30], 30, 0, []) === [],
    'alertas: consentimientos pendientes, grupo bajo el tamaño de referencia y desbalance; sin alertas de plazo');

// --- Tarea 2: valorar el autorreporte (K1 §3.2 y §3.4; K2) ---
$malitems = [];
foreach ([m0_fichas::EXANTE, m0_fichas::DURANTE, m0_fichas::EXPOST] as $f) {
    $campos = m0_ficha::fields(m0_fichas::get($f, m0::CONTROL, 'caso_simulado'));
    foreach ([m0_valoracion::DECLARACION[$f], m0_valoracion::PRACTICA[$f]] as $mapa) {
        foreach ($mapa as $t => $ids) {
            foreach ($ids as $id) {
                if (empty($campos[$id]['cod'])) {
                    $malitems[] = "{$f}/{$t}/{$id}";
                }
            }
        }
    }
    if (array_keys(m0_valoracion::DECLARACION[$f]) !== m0_valoracion::TENDENCIAS
            || array_keys(m0_valoracion::PRACTICA[$f]) !== m0_valoracion::TENDENCIAS) {
        $malitems[] = "{$f}: no están las diez tendencias";
    }
}
local_chatbot_verificar($malitems === [], 'tarea 2: cada ítem de declaración y de práctica de la matriz existe en su ficha'
    . ($malitems ? ': ' . implode(', ', array_slice($malitems, 0, 5)) : ''));
$dec = static function(string $f, string $t, array $d) {
    return m0_valoracion::declared($f, $t, $d);
};
local_chatbot_verificar($dec('ex_ante', 'T5', ['c4' => 'si']) === 3 && $dec('ex_ante', 'T5', ['c4' => 'parcial']) === 2
    && $dec('ex_ante', 'T5', ['c4' => 'no']) === 1 && $dec('ex_ante', 'T3', ['e2' => '1', 'b1' => '3']) === 3
    && $dec('ex_ante', 'T1', ['e1' => '2']) === 2 && $dec('ex_ante', 'T1', []) === null,
    'tarea 2: los ítems de tres opciones se convierten por su sentido (C4 empieza por «Sí»); T3 toma el más alto de E2 y B1');
local_chatbot_verificar($dec('ex_ante', 'T7', ['d3' => ['sin']]) === 1 && $dec('ex_ante', 'T7', ['d3' => ['audiovisual']]) === 2
    && $dec('ex_ante', 'T7', ['d3' => ['guias', 'lms']]) === 3 && $dec('ex_ante', 'T9', ['d1' => 'expositiva']) === 1
    && $dec('ex_ante', 'T9', ['d1' => 'mixta']) === 2 && $dec('ex_ante', 'T9', ['d1' => 'taller']) === 3
    && $dec('ex_ante', 'T10', ['d2_evid' => 'desempeno', 'd2_inst' => ['cotejo']]) === 3
    && $dec('ex_ante', 'T10', ['d2_evid' => 'producto', 'd2_inst' => ['prueba']]) === 2
    && $dec('ex_ante', 'T10', ['d2_evid' => 'informe', 'd2_inst' => ['prueba']]) === 1,
    'tarea 2: D1, D2 y D3 se convierten con las reglas de K1 §3.2');
local_chatbot_verificar($dec('durante', 'T9', ['du_6_4_4' => '3']) === 3 && $dec('durante', 'T9', ['du_6_4_4' => 'otras']) === null
    && $dec('ex_post', 'T4', ['ep_4_t4_a' => ['no']]) === 1
    && $dec('ex_post', 'T4', ['ep_4_t4_a' => ['1', '2'], 'ep_4_t4_b' => 'informal']) === 2
    && $dec('ex_post', 'T4', ['ep_4_t4_a' => ['1'], 'ep_4_t4_b' => 'documentada']) === 3,
    'tarea 2: durante (opción «Otras» para el asistente) y ex post (partes a y b) se convierten con su regla');
$tabla = [[3, 3, 3, 'ninguna'], [3, 2, 2, 'sobredeclaracion'], [3, 1, 2, 'sobredeclaracion'], [2, 3, 3, 'subdeclaracion'],
    [2, 2, 2, 'ninguna'], [2, 1, 2, 'ninguna'], [1, 3, 3, 'incoherencia'], [1, 2, 2, 'subdeclaracion'], [1, 1, 1, 'ninguna']];
$malcomb = [];
foreach ($tabla as [$d, $m, $f, $marca]) {
    if (m0_valoracion::combine($d, $m, false, $d === 1 && $m === 3 ? 'confirmada' : 'no_aplica') !== [$f, $marca]) {
        $malcomb[] = "{$d}/{$m}";
    }
}
local_chatbot_verificar($malcomb === [] && m0_valoracion::combine(3, null, true, 'no_aplica') === [3, 'ninguna']
    && m0_valoracion::combine(1, 2, true, 'no_aplica') === [2, 'subdeclaracion'],
    'tarea 2: nivel final y marca con la tabla de combinaciones de K2 §1.1; sin práctica, el declarado sin tope'
    . ($malcomb ? ': ' . implode(', ', $malcomb) : ''));
$defea = m0_fichas::exante();
$datosea = ['e1' => '3', 'e1_d' => 'Trabajamos comunicación con el cliente.', 'b_criterio' => 'Circuito funciona', 'c4' => 'si',
    'd1' => 'taller', 'd1_d' => 'En parejas montaron un tablero.', 'e6' => '2', 'e6_d' => 'Separamos residuos.'];
$itemsea = m0_ficha::items($defea, $datosea);
$calc = m0_valoracion::calculated('ex_ante', $defea, $datosea, $itemsea);
$t1 = $calc['tendencias'][0];
local_chatbot_verificar($calc['momento'] === 'linea_base' && count($calc['tendencias']) === 10 && $t1['tendencia'] === 'T1'
    && $t1['declaracion']['nivel_sistema'] === 3 && $t1['declaracion']['items'][0]['item'] === 'EA.E1'
    && in_array('EA.B.criterio', array_column($t1['practica'], 'item'), true)
    && $calc['tendencias'][5]['practica'] === [] && $calc['tendencias'][5]['nivel_3_solo_por_declaracion'] === true,
    'tarea 2: datos calculados con el momento, el nivel del sistema y los ítems de declaración y de práctica por tendencia');
$resp = ['ficha' => 'ex_ante', 'momento' => 'linea_base', 'tendencias' => []];
foreach (m0_valoracion::TENDENCIAS as $t) {
    $resp['tendencias'][] = ['tendencia' => $t, 'declarado' => ['nivel_sistema' => null, 'nivel' => 1, 'items' => []],
        'demostrado' => ['nivel' => 1, 'items' => [], 'fragmentos' => []], 'nivel_final' => 1, 'marca' => 'ninguna',
        'incoherencia' => 'no_aplica', 'caso_limite' => ['es' => false, 'duda' => '']];
}
$resp['tendencias'][0] = ['tendencia' => 'T1', 'declarado' => ['nivel' => 2, 'items' => ['EA.E1'], 'fragmento' => ''],
    'demostrado' => ['nivel' => 3, 'items' => ['EA.B.criterio'], 'fragmentos' => [['item' => 'EA.B.criterio', 'texto' => 'x']]],
    'nivel_final' => 2, 'marca' => 'ninguna', 'incoherencia' => 'no_aplica', 'caso_limite' => ['es' => true, 'duda' => 'Criterio mixto']];
$val = m0_valoracion::validate_t2($resp, 'ex_ante', $calc);
local_chatbot_verificar(isset($val['filas']) && count($val['filas']) === 10 && $val['filas'][0]['final'] === 3
    && $val['filas'][0]['marca'] === 'subdeclaracion' && $val['filas'][0]['casolimite'] === 1 && count($val['alertas']) === 1
    && $val['filas'][0]['alerta'] !== null && $val['filas'][1]['alerta'] === null,
    'tarea 2: si el asistente informa otro nivel final, se registra el de la tabla y queda una alerta');
$malas = [];
$r2 = $resp;
array_pop($r2['tendencias']);
$malas[] = $r2;
$r2 = $resp;
$r2['tendencias'][0]['declarado']['nivel'] = 3;
$r2['tendencias'][0]['nivel_final'] = 3;
$calc2 = $calc;
$calc2['tendencias'][0]['declaracion']['nivel_sistema'] = 2;
$r3 = $resp;
$r3['tendencias'][1] = ['tendencia' => 'T2', 'declarado' => ['nivel' => 1], 'demostrado' => ['nivel' => 3], 'nivel_final' => 2,
    'marca' => 'ninguna', 'incoherencia' => 'descartada', 'caso_limite' => ['es' => false]];
$r4 = $resp;
$r4['momento'] = 'ex_ante';
$r5 = $resp;
$r5['tendencias'][2]['nivel_final'] = 4;
local_chatbot_verificar(isset(m0_valoracion::validate_t2($malas[0], 'ex_ante', $calc)['error'])
    && isset(m0_valoracion::validate_t2($r2, 'ex_ante', $calc2)['error'])
    && isset(m0_valoracion::validate_t2($r3, 'ex_ante', $calc)['error'])
    && isset(m0_valoracion::validate_t2($r4, 'ex_ante', $calc)['error'])
    && isset(m0_valoracion::validate_t2($r5, 'ex_ante', $calc)['error'])
    && isset(m0_valoracion::validate_t2($resp, 'durante', $calc)['error']),
    'tarea 2: se rechaza una tendencia que falta, un declarado mayor que el del sistema, una incoherencia descartada con '
    . 'demostrado 3, otro momento, un nivel fuera de 1 a 3 y otra ficha');

// --- Borrado de las cuentas de prueba (0.6 §2.3) ---
$plan = m0::test_purge_plan([
    ['partid' => 1, 'prueba' => 1, 'userid' => 10, 'marcada' => true],
    ['partid' => 2, 'prueba' => 0, 'userid' => 11, 'marcada' => true],
    ['partid' => 3, 'prueba' => 0, 'userid' => 12, 'marcada' => false],
    ['partid' => 4, 'prueba' => 1, 'userid' => 13, 'marcada' => false],
    ['partid' => 5, 'prueba' => 1, 'userid' => null, 'marcada' => false],
]);
local_chatbot_verificar($plan === ['borrar' => [1, 2], 'revisar' => [4, 5]],
    'cuentas de prueba: se borra solo lo de cuentas marcadas hoy; nunca a una persona real ni a un participante sin vínculo');
local_chatbot_verificar(m0::test_purge_plan([]) === ['borrar' => [], 'revisar' => []]
    && m0::test_purge_plan([['partid' => 7, 'prueba' => 0, 'userid' => 20, 'marcada' => false]])['borrar'] === [],
    'cuentas de prueba: sin cuentas marcadas no se borra nada');

$codigo = '';
foreach (glob(__DIR__ . '/../classes/m0*.php') as $f) {
    $codigo .= file_get_contents($f);
}
$codigo .= file_get_contents(__DIR__ . '/../m0.php');
$seguimiento = (string) file_get_contents(__DIR__ . '/../m0_seguimiento.php');
$codigo .= $seguimiento;
local_chatbot_verificar(!preg_match('/fullname\(|->firstname|->lastname|->email|->username/', $seguimiento),
    'seguimiento: la persona se identifica solo con su código (sin nombre, correo ni usuario: 0.1 §8)');
local_chatbot_verificar(!preg_match('/grade_update|grade_item|gradebook|grade_grades/', $codigo),
    'el Módulo 0 no escribe en el libro de calificaciones (regla del proyecto y 0.1 §3.3)');

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Módulo 0 conforme: fichas, motor de formularios, textos, aceptaciones, cola y tareas 1 y 2.\n";
    exit(0);
}
echo "Módulo 0 NO conforme.\n";
exit(1);
