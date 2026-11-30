<?php
/**
 * Prepara un curso para el Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras».
 *
 * 1. Agrega el curso al ajuste «nucleocursos» (el Nucleo solo funciona en esos cursos).
 * 2. Lo agrega a «nochatcourses»: el Nucleo trabaja en paginas y no conversa como chatbot (Arquitectura, seccion 9; plan, D-4).
 * 3. Pone al final de cada una de las seis pestanas del curso el boton a la pestana del asistente (classes/nucleo_setup.php).
 * 4. Con --encender, enciende el interruptor «nucleo» (sin esa opcion solo informa su estado).
 * 5. Con --modulo2=ID y --modulo3=ID, fija los cursos de los Modulos 2 y 3 a los que enlaza la pestana 6 (articulacion).
 *
 * Idempotente: una segunda pasada no cambia nada. Con --simular muestra lo que haria. El contenido de las pestanas es del
 * cliente y no se toca. Correrlo de nuevo despues de restaurar el curso.
 *
 * Uso (como el usuario del servidor web):
 *   php cli/configurar_nucleo.php --curso=ID [--encender] [--simular]
 *
 * @package local_chatbot
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');

use local_chatbot\nucleo;
use local_chatbot\nucleo_setup;

[$options, $unrecognised] = cli_get_params(['curso' => 0, 'encender' => false, 'simular' => false, 'modulo2' => 0,
    'modulo3' => 0, 'help' => false], ['c' => 'curso', 'h' => 'help']);

if ($options['help'] || empty($options['curso'])) {
    echo "Prepara un curso para el Modulo 1 «Nucleo del Ecosistema»: lista de cursos, sin chat flotante y botones en sus seis pestañas.\n\n"
        . "  --curso=ID   curso del Nucleo (obligatorio)\n"
        . "  --encender   enciende el interruptor «nucleo» (sin esta opcion solo se informa)\n"
        . "  --modulo2=ID y --modulo3=ID   cursos de los Modulos 2 y 3 a los que enlaza la pestaña 6 (articulacion)\n"
        . "  --simular    muestra lo que haria, sin escribir\n";
    exit(0);
}

\core\session\manager::set_user(get_admin());
global $DB, $CFG;

$simular = (bool) $options['simular'];
$course = $DB->get_record('course', ['id' => (int) $options['curso']], '*', MUST_EXIST);
$cursoid = (int) $course->id;
if ($cursoid === (int) SITEID) {
    cli_error('El curso del Nucleo no puede ser la portada del sitio.');
}
echo ($simular ? '[SIMULACION] ' : '') . "Curso {$cursoid}: " . format_string($course->fullname) . "\n";
$cambios = 0;

// 1 y 2. Ajustes del plugin.
foreach (['nucleocursos' => 'el Nucleo funciona en el curso', 'nochatcourses' => 'sin chat flotante en el curso'] as $ajuste => $que) {
    $actual = (string) get_config('local_chatbot', $ajuste);
    $nuevo = nucleo::add_to_list($actual, $cursoid);
    if ($nuevo === trim($actual)) {
        echo "  {$ajuste}: ya incluye el curso ({$que})\n";
        continue;
    }
    $cambios++;
    echo "  {$ajuste}: «{$actual}» -> «{$nuevo}» ({$que})\n";
    if (!$simular) {
        set_config($ajuste, $nuevo, 'local_chatbot');
    }
}

// 5. Cursos de los Modulos 2 y 3 a los que enlaza la pestana 6 (articulacion), si se indican.
foreach (['modulo2' => 'nucleom2curso', 'modulo3' => 'nucleom3curso'] as $opcion => $ajuste) {
    $id = (int) $options[$opcion];
    if ($id <= 0) {
        echo "  {$ajuste}: " . ((int) get_config('local_chatbot', $ajuste) ?: 'sin curso') . " (para cambiarlo: --{$opcion}=ID)\n";
        continue;
    }
    if (!$DB->record_exists('course', ['id' => $id]) || $id === (int) SITEID) {
        cli_error("El curso {$id} (--{$opcion}) no existe.");
    }
    if ((int) get_config('local_chatbot', $ajuste) === $id) {
        echo "  {$ajuste}: ya es el curso {$id}\n";
        continue;
    }
    $cambios++;
    echo "  {$ajuste}: -> curso {$id} (enlace de la pestaña 6)\n";
    if (!$simular) {
        set_config($ajuste, $id, 'local_chatbot');
    }
}

// 4. Interruptor.
if (\local_chatbot\ux::on('nucleo')) {
    echo "  interruptor «nucleo»: encendido\n";
} else if ($options['encender']) {
    $cambios++;
    echo "  interruptor «nucleo»: se enciende\n";
    if (!$simular) {
        set_config('ux_nucleo', 1, 'local_chatbot');
    }
} else {
    echo "  interruptor «nucleo»: APAGADO (el Nucleo no se ve hasta encenderlo: --encender o la administracion del plugin)\n";
}

// 3. Botones al final de cada pestana.
$modinfo = get_fast_modinfo($course);
$secciones = [];
foreach ($modinfo->get_section_info_all() as $info) {
    $nivel = $DB->get_field('course_format_options', 'value', ['sectionid' => $info->id, 'name' => 'level']);
    $secciones[$info->section] = ['name' => get_section_name($course, $info), 'level' => (int) $nivel];
}
$items = [];
foreach ($DB->get_records('course_sections', ['course' => $cursoid], 'section') as $seccion) {
    $items[] = ['seccion' => (int) $seccion->section, 'tipo' => 'resumen', 'id' => (int) $seccion->id,
        'html' => (string) $seccion->summary];
}
foreach ($modinfo->get_instances_of('label') as $cm) {
    $items[] = ['seccion' => (int) $cm->sectionnum, 'tipo' => 'label', 'id' => (int) $cm->id,
        'html' => (string) $DB->get_field('label', 'intro', ['id' => $cm->instance])];
}
$urls = [];
foreach (array_keys(nucleo_setup::BOTONES) as $n) {
    $urls[$n] = (new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $cursoid, 'pestana' => $n]))->out(false);
}
$botones = 0;
foreach (nucleo_setup::plan($secciones, $items, $urls) as $accion) {
    $texto = nucleo_setup::BOTONES[$accion['pestana']];
    $hoja = $accion['seccion'] === null ? '?' : $accion['seccion'] . ' «' . $secciones[$accion['seccion']]['name'] . '»';
    if ($accion['accion'] === 'sin_seccion') {
        echo "  «{$texto}»: el curso no tiene la pestaña (se busca una sección que empiece con «"
            . nucleo_setup::PATRONES[$accion['pestana']] . "»)\n";
        continue;
    }
    if ($accion['accion'] === 'ok') {
        echo "  «{$texto}»: ya está en la sección {$hoja}\n";
        continue;
    }
    $cambios++;
    $botones++;
    $que = ['crear' => 'se agrega al final de la sección', 'actualizar' => 'se actualiza su enlace en la sección',
        'enlazar' => 'se enlaza el botón del texto del cliente en la sección'][$accion['accion']];
    echo "  «{$texto}»: {$que} {$hoja} -> " . $urls[$accion['pestana']] . "\n";
    if ($simular) {
        continue;
    }
    if ($accion['accion'] === 'crear') {
        create_module((object) ['modulename' => 'label', 'course' => $cursoid, 'section' => (int) $accion['seccion'],
            'name' => $texto, 'introeditor' => ['text' => $accion['html'], 'format' => FORMAT_HTML, 'itemid' => 0],
            'visible' => 1]);
    } else if ($accion['tipo'] === 'label') {
        $cm = $modinfo->get_cm((int) $accion['id']);
        $DB->update_record('label', (object) ['id' => $cm->instance, 'intro' => $accion['html'], 'timemodified' => time()]);
    } else {
        $DB->set_field('course_sections', 'summary', $accion['html'], ['id' => (int) $accion['id']]);
    }
}
if (!$simular && $botones) {
    rebuild_course_cache($cursoid, true);
}
echo $cambios ? ($simular ? "Simulación: {$cambios} cambio(s) por hacer.\n" : "Listo: {$cambios} cambio(s).\n") : "Sin cambios.\n";
