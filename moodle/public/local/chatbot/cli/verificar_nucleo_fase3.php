<?php
/**
 * Verifica la Fase 3 del Modulo 1 «Nucleo del Ecosistema»: la pestana 4, proyecto integrador (documentos 4.1 a 4.4). Los textos
 * del cliente (nucleo_proyecto_doc, generado), el problema contextualizado por el codigo con la ficha (4.1, seccion 6), el
 * formulario A a G (4.2) y lo que calcula el codigo y no el asistente (4.3): la regla 2 (un componente vacio deja su criterio en
 * el nivel inicial), el puntaje de 7 a 28, el nivel de integracion, el contraste con la autoevaluacion, los cambios de una version
 * revisada, las brechas para el PDP y el vinculo con el PDP de cada criterio. Se calibra con el ejemplo de Marcela Rojas
 * (documento 4.4). Sin base de datos.
 *
 * Uso:  php cli/verificar_nucleo_fase3.php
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
require_once(__DIR__ . '/../classes/nucleo_proyecto_doc.php');
require_once(__DIR__ . '/../classes/nucleo_proyecto.php');

use local_chatbot\kb_router;
use local_chatbot\nucleo_asistente as A;
use local_chatbot\nucleo_pdp;
use local_chatbot\nucleo_prompt;
use local_chatbot\nucleo_proyecto as P;
use local_chatbot\nucleo_proyecto_doc as Doc;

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

// --- Textos del cliente (generados desde los Word 4.1, 4.2 y 4.3) ---
local_chatbot_verificar(preg_match('/^[0-9a-f]{12}$/', Doc::HUELLA) === 1 && array_keys(Doc::RUBRICA) === [1, 2, 3, 4, 5, 6, 7],
    'rúbrica de siete criterios generada desde el documento 4.3');
local_chatbot_verificar(Doc::RUBRICA[6]['niveles'][3] === 'Define cuándo y cómo se realimenta y su orientación a la mejora, pero no '
    . 'precisa la relación con los criterios o no incluye la respuesta de la persona.'
    && Doc::RUBRICA[2]['niveles'][1] === 'No formula un aprendizaje esperado, o enuncia un tema o contenido; no define criterios.',
    'descriptores textuales de la rúbrica');
local_chatbot_verificar(array_column(Doc::RUBRICA, 'componente') === ['A', 'B', 'C', 'D', 'E', 'E', 'F'],
    'cada criterio con su componente (el E tiene dos: evaluación y realimentación)');
$inversa = [];
foreach (Doc::RUBRICA as $c => $r) {
    foreach ($r['dimensiones'] as $d) {
        $inversa[$d][] = $c;
    }
}
ksort($inversa);
local_chatbot_verificar($inversa === nucleo_pdp::DIM_RUBRICA, 'las dimensiones de la rúbrica (4.3, sección 2) son las del PDP (documento 5, sección 2.2)');
local_chatbot_verificar(count(Doc::PROBLEMA['vinetas']) === 5 && array_keys(Doc::PROBLEMA['actividades']) === ['A', 'B', 'C', 'D', 'E', 'F']
    && count(Doc::PROBLEMA['entrega']) === 4, 'problema propuesto: encargo, actividades A a F y entrega (4.1)');

// --- Problema contextualizado con la ficha (4.1, seccion 6), con la ficha del ejemplo 4.4 ---
$marcela = ['p2' => 'otec', 'p3' => 'salud', 'p3_especialidad' => 'Cuidado de personas mayores', 'p4' => 'sociales', 'p5' => 'presencial',
    'p6' => '11a20', 'p7' => ['desocupados', 'escolaridad'], 'p11_curso' => 'Asistencia en el cuidado de personas mayores en domicilio',
    'p11_horas' => '60', 'p11_modalidad' => 'presencial', 'p11_participantes' => '20', 'p12' => '1a2'];
$e = P::context_slots($marcela);
local_chatbot_verificar($e['nombre del curso de aplicación'] === 'Asistencia en el cuidado de personas mayores en domicilio'
    && $e['modalidad'] === 'presencial' && $e['tipo de institución'] === 'un OTEC'
    && $e['sector y especialidad'] === 'salud y cuidados, especialidad cuidado de personas mayores' && $e['institución o empresa'] === 'El OTEC'
    && !$e['revisar'], 'espacios del contexto como en el ejemplo 4.4 (curso, modalidad, OTEC, sector y especialidad)');
local_chatbot_verificar($e['descripción del grupo participante'] === '20 personas participantes (personas desocupadas y escolaridad heterogénea)',
    'grupo participante con P11 (número) y P7 (características)');
[$ctx, $encargo] = P::context_html($marcela);
local_chatbot_verificar(strpos($ctx, 'del curso <strong>Asistencia en el cuidado de personas mayores en domicilio</strong>, que se imparte en '
    . 'modalidad <strong>presencial</strong>') !== false && strpos($encargo, '<strong>El OTEC</strong> ha decidido actualizar') === 0
    && strpos($ctx . $encargo, '[') === false, 'el contexto queda sin espacios por llenar; «La [institución o empresa]» lleva su artículo');
$e = P::context_slots(['p2' => 'empresa', 'p3' => 'ti', 'p3_especialidad' => 'TI de soporte', 'p11_modalidad' => 'elearning',
    'p11_participantes' => '15']);
local_chatbot_verificar($e['institución o empresa'] === 'La empresa' && $e['tipo de institución'] === 'una empresa'
    && $e['modalidad'] === 'e-learning asincrónica' && $e['sector y especialidad'] === 'tecnologías de la información, especialidad TI de soporte',
    'empresa: «La empresa»; las siglas conservan sus mayúsculas');
$e = P::context_slots(['p2' => 'otro', 'p3' => 'comercio', 'p3_especialidad' => '', 'p4' => 'interna', 'p5' => 'sincronica']);
local_chatbot_verificar($e['institución o empresa'] === 'La empresa' && $e['tipo de institución'] === 'la institución' && $e['revisar']
    && strpos($e['sector y especialidad'], '[REVISAR: especialidad]') !== false && $e['modalidad'] === 'virtual sincrónica',
    'datos imprecisos: «la institución», la empresa según el programa (P4), la especialidad con REVISAR y la modalidad habitual (P5)');
$problema = P::problem_html($marcela);
local_chatbot_verificar(strpos($problema, '1. Contexto') !== false && strpos($problema, Doc::PROBLEMA['objetivo']) !== false
    && strpos($problema, htmlspecialchars(Doc::PROBLEMA['actividades']['E']['items']['c'])) !== false
    && strpos($problema, htmlspecialchars(Doc::RUBRICA[7]['niveles'][4])) !== false && strpos($problema, 'Destacado (4)') !== false,
    'el problema publicado trae objetivo, actividades, entrega y la rúbrica sin cambios');

// --- Formulario A a G (4.2) ---
$campos = P::fields();
local_chatbot_verificar($campos['a_referente']['label'] === 'Referente' && strpos($campos['a_desempeno']['ayuda'], '60 a 120 palabras') !== false
    && $campos['c_justificacion']['label'] === 'Justificación de la secuencia' && $campos['f_ajustes']['label'] === 'Ajustes previstos'
    && $campos['e_realimentacion']['label'] === 'Realimentación' && $campos['g_archivo']['label'] === 'Archivo complementario (opcional)',
    'rótulos y ayudas del formulario tomados del documento 4.2');
local_chatbot_verificar(count(array_filter($campos, static function($c) {
    return $c['comp'] === 'G';
})) === 15, 'autoevaluación: nivel y comentario de los siete criterios, más el archivo');
$limpio = P::clean(['g1' => '4', 'g2' => 9, 'c1_momento' => 'cierre', 'c2_momento' => 'medio', 'a_curso' => '  X  ',
    'f_ajustes' => str_repeat('a', 5000)]);
local_chatbot_verificar($limpio['g1'] === 4 && $limpio['g2'] === 0 && $limpio['c1_momento'] === 'cierre' && $limpio['c2_momento'] === ''
    && $limpio['a_curso'] === 'X' && mb_strlen($limpio['f_ajustes']) === P::LARGO_PARRAFO, 'limpieza: niveles 1 a 4, momentos conocidos, largos');
$pre = P::prefill($marcela);
local_chatbot_verificar($pre['a_curso'] === 'Asistencia en el cuidado de personas mayores en domicilio'
    && $pre['a_especialidad'] === 'Cuidado de personas mayores; sector salud y cuidados' && $pre['a_modalidad'] === 'Presencial; 60 horas en total'
    && strpos($pre['a_grupo'], '20 personas; ') === 0 && $pre['c1_momento'] === 'inicio' && $pre['c4_momento'] === 'cierre'
    && $pre['c5_momento'] === '', 'el formulario trae los datos del curso desde la ficha y los momentos de la secuencia');
local_chatbot_verificar(P::missing_components($pre) === [2, 3, 4, 5, 6, 7], 'con solo lo precargado faltan los componentes B a F');
local_chatbot_verificar(P::submit_issues($pre) === ['g1', 'g2', 'g3', 'g4', 'g5', 'g6', 'g7'], 'para enviar, la autoevaluación completa');

// El formulario del ejemplo 4.4 (abreviado).
$f = $pre;
$f += [];
$f['a_recursos'] = 'Sala con una cama clínica, una silla de ruedas, un maniquí de cuidados e insumos de higiene.';
$f['a_referente'] = 'Perfil ocupacional de cuidado de personas mayores del catálogo ChileValora.';
$f['a_desempeno'] = 'Asistir en la higiene, la alimentación y la movilización a personas mayores con dependencia leve o moderada.';
$f['b_verbo'] = 'Asistir';
$f['b_completo'] = 'Asistir a la persona mayor en las actividades básicas de la vida diaria según su nivel de dependencia.';
$f['b_crit_a'] = 'Prepara el entorno y los materiales.';
$f['b_crit_b'] = 'Aplica técnicas seguras de movilización e higiene.';
$f['b_crit_c'] = 'Se comunica con trato respetuoso.';
$f['c1_actividad'] = 'Relatan una situación de cuidado.';
$f['c1_tiempo'] = '30 min';
$f['c1_criterio'] = 'b, c';
$f['c2_actividad'] = 'Demostración y práctica en tríos.';
$f['c_justificacion'] = 'El aprendizaje esperado pide asistir.';
$f['d1_estrategia'] = 'Simulación con juego de roles';
$f['d1_condiciones'] = 'Modalidad presencial; hay cama clínica.';
$f['e_a_evidencia'] = 'Preparación del entorno en la simulación.';
$f['e_a_instrumento'] = 'Pauta de cotejo';
$f['e_diagnostica'] = 'Conversación inicial.';
$f['e_realimentacion'] = 'Después de cada simulación, la observadora comenta lo que vio con la pauta.';
$f['f_decisiones'] = 'Elegí trabajar en tríos.';
$f['f_evidencia'] = 'Revisaré cómo resultan las simulaciones.';
$f['f_ajustes'] = 'Si no logran las técnicas, haré más práctica.';
foreach ([1 => 3, 2 => 3, 3 => 4, 4 => 3, 5 => 3, 6 => 3, 7 => 3] as $c => $n) {
    $f['g' . $c] = $n;
}
$f['g3_com'] = 'Las participantes practican todo el tiempo.';
local_chatbot_verificar(P::missing_components($f) === [] && P::submit_issues($f) === [], 'el formulario del ejemplo está completo');
$texto = P::to_text($f);
local_chatbot_verificar(strpos($texto, 'A. CONTEXTO Y REFERENTE') === 0 && strpos($texto, '- Referente: Perfil ocupacional') !== false
    && strpos($texto, '  Inicio | Relatan una situación de cuidado. | (sin respuesta) | 30 min | b, c') !== false
    && strpos($texto, '  a) Preparación del entorno en la simulación. | Pauta de cotejo | (sin respuesta)') !== false
    && strpos($texto, '  d) ') === false && strpos($texto, 'g3') === false, 'el formulario en texto para el asistente, sin la autoevaluación');
local_chatbot_verificar(strpos(P::self_text($f), '- 3. Situación de aprendizaje: Destacado (4) — «Las participantes practican todo el tiempo.»')
    !== false, 'la autoevaluación en texto, con su comentario');
local_chatbot_verificar(P::word_count($f) > 50 && P::word_count($f) < 300, 'cuenta de palabras del formulario (sin la autoevaluación)');

// --- Evaluacion del asistente y calculos (4.3) con la realimentacion del ejemplo 4.4 ---
$niveles = [1 => 3, 2 => 3, 3 => 4, 4 => 3, 5 => 3, 6 => 2, 7 => 2];
$json = ['criterios' => [], 'sintesis' => 'Su proyecto tiene una situación de aprendizaje muy bien diseñada.',
    'contraste' => 'Usted marcó los criterios 6 y 7 en el nivel logrado y quedaron en desarrollo.', 'cambios' => ''];
foreach ($niveles as $c => $n) {
    $json['criterios'][(string) $c] = ['nivel' => $n, 'fortaleza' => 'F' . $c, 'aspecto' => $n === 4 ? '—' : 'A' . $c, 'porque' => 'P' . $c,
        'accion' => 'Acción ' . $c, 'vinculo' => ''];
}
$json['criterios']['6']['vinculo'] = 'meta sobre realimentación individual por criterio';
$json['criterios']['7']['vinculo'] = 'meta sobre registro de evidencias y decisiones de mejora.';
$ev = P::parse_evaluation("```json\n" . json_encode($json, JSON_UNESCAPED_UNICODE) . "\n```");
local_chatbot_verificar($ev !== null && array_column($ev['criterios'], 'nivel') === array_values($niveles), 'lee la evaluación del asistente');
local_chatbot_verificar(P::total($ev) === 20 && P::band(20) === 'Integración parcial', 'puntaje 20 = «Integración parcial», como en el ejemplo 4.4');
local_chatbot_verificar(P::band(7) === 'Integración inicial' && P::band(13) === 'Integración inicial' && P::band(14) === 'Integración parcial'
    && P::band(21) === 'Integración lograda' && P::band(28) === 'Integración lograda', 'tramos del nivel de integración (propuesta D-5)');
$mal = $json;
unset($mal['criterios']['7']);
local_chatbot_verificar(P::parse_evaluation(json_encode($mal)) === null, 'si falta un criterio, la respuesta no sirve');
$mal = $json;
$mal['criterios']['3']['nivel'] = 5;
$mal2 = $json;
$mal2['criterios']['3']['nivel'] = 2.5;
local_chatbot_verificar(P::parse_evaluation(json_encode($mal)) === null && P::parse_evaluation(json_encode($mal2)) === null
    && P::parse_evaluation('sin json') === null, 'niveles enteros de 1 a 4; sin JSON no sirve');
$con = P::contrast($ev, $f);
local_chatbot_verificar(array_keys($con) === [6, 7] && $con[6] === ['propio' => 3, 'asignado' => 2, 'pdp' => true],
    'contraste: los criterios 6 y 7, que deciden el paso al PDP (ejemplo 4.4)');
$f2 = $f;
$f2['g3'] = 3;
local_chatbot_verificar(P::contrast($ev, $f2)[3] === ['propio' => 3, 'asignado' => 4, 'pdp' => false], 'una diferencia sobre logrado no cambia el paso al PDP');
$brechas = P::gaps($ev, []);
local_chatbot_verificar(count($brechas) === 2 && $brechas[0] === ['criterio' => 6, 'nivel' => 2, 'dimensiones' => ['D5' => 'media']]
    && $brechas[1]['dimensiones'] === ['D7' => 'media', 'D8' => 'media'], 'brechas al PDP: D5, y D7 y D8, de prioridad media (ejemplo 4.4)');
local_chatbot_verificar(P::gaps($ev, ['D8'])[1]['dimensiones'] === ['D7' => 'media', 'D8' => 'alta'],
    'en desarrollo es alta si la dimensión es prioridad del diagnóstico (4.3, sección 4.3)');
local_chatbot_verificar(P::link_text(1, $ev['criterios'][1], []) === 'Fortaleza: confirma el nivel de D1.'
    && P::link_text(2, $ev['criterios'][2], []) === 'Fortaleza: confirma el nivel de D1 y D2.'
    && P::link_text(6, $ev['criterios'][6], []) === 'Brecha en D5, prioridad media: meta sobre realimentación individual por criterio.'
    && P::link_text(7, $ev['criterios'][7], []) === 'Brecha en D7 y D8, prioridad media: meta sobre registro de evidencias y decisiones de mejora.',
    'vínculo con el PDP de cada criterio, textual al ejemplo 4.4');
local_chatbot_verificar(P::link_text(7, $ev['criterios'][7], ['D8']) === 'Brecha en D7, prioridad media; D8, prioridad alta: meta sobre registro de evidencias y decisiones de mejora.',
    'vínculo con prioridades distintas por dimensión');

// Regla 2: un componente vacio deja su criterio en el nivel inicial.
$sinf = $f;
foreach (P::F as $id) {
    $sinf[$id] = '';
}
$ev2 = P::apply_rules($ev, $sinf);
local_chatbot_verificar($ev2['criterios'][7]['nivel'] === 1 && !empty($ev2['criterios'][7]['forzado'])
    && strpos($ev2['criterios'][7]['aspecto'], 'componente F') !== false && $ev2['criterios'][6]['nivel'] === 2 && P::total($ev2) === 19,
    'regla 2: sin el componente F, el criterio 7 queda en el nivel inicial aunque el asistente diga otro');
$sinr = $f;
$sinr['e_realimentacion'] = '';
local_chatbot_verificar(P::apply_rules($ev, $sinr)['criterios'][6]['nivel'] === 1 && P::apply_rules($ev, $sinr)['criterios'][5]['nivel'] === 3,
    'sin realimentación queda en inicial el criterio 6, no el 5');
local_chatbot_verificar(P::gaps($ev2, [])[1]['dimensiones'] === ['D7' => 'alta', 'D8' => 'alta'], 'un criterio inicial es brecha alta');

// Pagina de realimentacion (4.3, seccion 4).
$html = P::feedback_html($ev, $f, 1, null, []);
foreach (['<h2>Síntesis</h2>', '<h2>Realimentación por criterio</h2>', '<h2>Contraste con su autoevaluación</h2>',
        '<h2>Brechas para su plan de desarrollo profesional</h2>', '<h2>Siguiente paso</h2>'] as $bloque) {
    local_chatbot_verificar(strpos($html, $bloque) !== false, 'la página trae el bloque ' . strip_tags($bloque));
}
local_chatbot_verificar(strpos($html, '<td><strong>20</strong></td><td colspan="2"><strong>Integración parcial</strong>') !== false
    && strpos($html, '<h3>6. Realimentación · En desarrollo (2)</h3>') !== false
    && strpos($html, '<th>Vínculo con el PDP</th><td>Brecha en D5, prioridad media: meta sobre realimentación individual por criterio.</td>') !== false,
    'síntesis con puntaje y nivel de integración, y la realimentación de cada criterio con su vínculo');
local_chatbot_verificar(strpos($html, 'Ningún criterio quedó en el nivel inicial.') !== false && strpos($html, 'entregue antes una versión revisada') !== false
    && strpos($html, 'Cambios respecto') === false, 'siguiente paso sin criterios iniciales; la primera entrega no muestra cambios');
$html = P::feedback_html($ev2, $sinf, 1, null, []);
local_chatbot_verificar(strpos($html, 'El criterio 7 quedó en el nivel inicial: le recomendamos entregar una versión revisada') !== false,
    'con un criterio inicial se recomienda la versión revisada');
$ev3 = $ev;
$ev3['criterios'][6]['nivel'] = 3;
$ev3['cambios'] = 'El criterio 6 sube porque ahora la realimentación es individual y por criterio.';
$html = P::feedback_html($ev3, $f, 2, $ev, []);
local_chatbot_verificar(P::changes($ev, $ev3) === [6 => ['antes' => 2, 'ahora' => 3]]
    && strpos($html, '<h2>Cambios respecto de la primera entrega</h2>') !== false && strpos($html, 'El criterio 6 sube') !== false
    && strpos($html, 'entregue antes una versión revisada') === false, 'versión revisada: los cambios de nivel y sin ofrecer otra revisión');
local_chatbot_verificar(strpos(P::feedback_html($ev, P::clean(['g1' => 3, 'g2' => 3, 'g3' => 4, 'g4' => 3, 'g5' => 3, 'g6' => 2, 'g7' => 2]), 1,
    null, []), 'Su autoevaluación coincide') !== false, 'sin diferencias, la página lo dice');
local_chatbot_verificar(strpos(P::feedback_html(P::parse_evaluation(str_replace('F1', '<b>F1</b>', json_encode($json))), $f, 1, null, []),
    '&lt;b&gt;F1&lt;/b&gt;') !== false, 'los textos del asistente se escapan');

// --- Pedido al asistente ---
local_chatbot_verificar(A::task_of('proyecto') === ['n4', 'p4', 0, 0] && in_array('n4', kb_router::all_tasks(), true),
    'la realimentación usa la pestaña 4 del prompt maestro y la tarea n4 de la librería');
$p = A::build_prompt('proyecto', ['perfil' => 'P11', 'proyecto' => 'A. CONTEXTO', 'autoevaluacion' => '- 1. Contexto: Logrado (3)',
    'anterior' => '- 6. Realimentación: En desarrollo (2)']);
local_chatbot_verificar(strpos($p, nucleo_prompt::BLOQUES['p4']) !== false && strpos($p, A::PLATAFORMA_TIPO['proyecto']) !== false
    && strpos($p, "FORMULARIO DEL PROYECTO (componentes A a F):\nA. CONTEXTO") !== false
    && strpos($p, "AUTOEVALUACIÓN DE LA PERSONA (componente G):\n- 1. Contexto") !== false
    && strpos($p, "EVALUACIÓN DE LA VERSIÓN ANTERIOR (para indicar los cambios de nivel):\n- 6.") !== false,
    'pedido: pestaña 4, formato JSON, formulario, autoevaluación y evaluación anterior');
local_chatbot_verificar(strpos(A::PLATAFORMA_TIPO['proyecto'], 'asigne el menor') !== false
    && strpos(A::PLATAFORMA_TIPO['proyecto'], 'documento 4.4') !== false && strpos(A::PLATAFORMA_TIPO['proyecto'], 'sin puntaje') !== false,
    'reglas de aplicación: entre dos niveles el menor, calibración con 4.4 y el puntaje lo calcula la plataforma');

// --- Cadenas ---
$string = [];
require(__DIR__ . '/../lang/es/local_chatbot.php');
$es = $string;
$string = [];
require(__DIR__ . '/../lang/en/local_chatbot.php');
$en = $string;
$claves = ['nc_proy_problema', 'nc_proy_enviar', 'nc_proy_guardar', 'nc_proy_revisar', 'nc_proy_palabras', 'nc_proy_falta_autoevaluacion',
    'nc_proy_realimentacion_v1', 'nc_proy_realimentacion_v2', 'nc_error_sinproyecto', 'nc_pdp_evidencia_cambio'];
$faltan = array_filter($claves, static function($k) use ($es, $en) {
    return !isset($es[$k], $en[$k]);
});
local_chatbot_verificar(!$faltan, 'cadenas de la pestaña 4 en los dos idiomas' . ($faltan ? ': ' . implode(', ', $faltan) : ''));

echo ($fallidos ? "FALLAS: {$fallidos} de {$total}\n" : "OK: {$total} verificaciones de la Fase 3 del Núcleo (proyecto integrador)\n");
exit($fallidos ? 1 : 0);
