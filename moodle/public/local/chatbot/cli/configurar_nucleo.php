<?php
/**
 * Prepara un curso para el Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras».
 *
 * 1. Agrega el curso al ajuste «nucleocursos» (el Nucleo solo funciona en esos cursos).
 * 2. Lo agrega a «nochatcourses»: el Nucleo trabaja en paginas y no conversa como chatbot (Arquitectura, seccion 9; plan, D-4).
 * 3. Pone al final de cada una de las seis pestanas del curso el boton a la pestana del asistente (classes/nucleo_setup.php).
 * 4. Con --encender, enciende el interruptor «nucleo» (sin esa opcion solo informa su estado).
 * 5. Con --modulo2=ID y --modulo3=ID, fija los cursos de los Modulos 2 y 3 a los que enlaza la pestana 6 (articulacion).
 * 6. Condiciones de habilitacion de la Especificacion TI, seccion 2 (classes/nucleo_bridge.php), SOLO con --condiciones: una
 *    actividad oculta por hito, la restriccion de acceso de cada pestana con el hito anterior y la finalizacion del curso. Por
 *    decision del cliente (30-11-2026) las pestanas van abiertas, como en los Modulos 2 y 3: por defecto no se aplican, y
 *    --sin-condiciones las quita (las actividades quedan, sin efecto).
 *
 * Idempotente: una segunda pasada no cambia nada. Con --simular muestra lo que haria. El contenido de las pestanas es del
 * cliente y no se toca. Correrlo de nuevo despues de restaurar el curso.
 *
 * Uso (como el usuario del servidor web):
 *   php cli/configurar_nucleo.php --curso=ID [--encender] [--modulo2=ID --modulo3=ID] [--condiciones | --sin-condiciones] [--simular]
 *
 * @package local_chatbot
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/resourcelib.php');

use local_chatbot\nucleo;
use local_chatbot\nucleo_bridge;
use local_chatbot\nucleo_setup;

[$options, $unrecognised] = cli_get_params(['curso' => 0, 'encender' => false, 'simular' => false, 'modulo2' => 0,
    'modulo3' => 0, 'condiciones' => false, 'sin-condiciones' => false, 'help' => false], ['c' => 'curso', 'h' => 'help']);

if ($options['help'] || empty($options['curso'])) {
    echo "Prepara un curso para el Modulo 1 «Nucleo del Ecosistema»: lista de cursos, sin chat flotante y botones en sus seis pestañas.\n\n"
        . "  --curso=ID   curso del Nucleo (obligatorio)\n"
        . "  --encender   enciende el interruptor «nucleo» (sin esta opcion solo se informa)\n"
        . "  --modulo2=ID y --modulo3=ID   cursos de los Modulos 2 y 3 a los que enlaza la pestaña 6 (articulacion)\n"
        . "  --sin-condiciones   quita las restricciones de las pestañas y la finalización del curso del Núcleo\n"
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

// 6. Condiciones de habilitacion de las pestanas del curso. Por decision del cliente (30-11-2026: «No deben estar bloqueadas,
// iguales logica que los otros modulos») NO se aplican por defecto: el curso muestra todas sus pestanas, como los Modulos 2 y 3,
// y el orden lo lleva el asistente en sus paginas. --condiciones las aplica (Especificacion TI, seccion 2) y --sin-condiciones
// las quita.
if ($options['condiciones'] || $options['sin-condiciones']) {
    // 6. Condiciones de habilitacion (Especificacion TI, seccion 2): actividad oculta por hito, restriccion de cada pestana y
    // finalizacion del curso.
    $pestanas = nucleo_setup::tab_sections($secciones);
    $cms = nucleo_bridge::milestone_cms($cursoid);
    if (!$options['sin-condiciones']) {
        if (!$course->enablecompletion) {
            $cambios++;
            echo "  finalización de actividades: se activa en el curso\n";
            if (!$simular) {
                $DB->set_field('course', 'enablecompletion', 1, ['id' => $cursoid]);
                $course->enablecompletion = 1;
            }
        }
        if (!get_config('core', 'allowstealth')) {
            echo "  AVISO: «allowstealth» está apagado en el sitio: las actividades de los hitos se verán en la portada del curso\n";
        }
        foreach (nucleo_bridge::HITOS as $hito => $def) {
            if (isset($cms[$hito])) {
                echo "  actividad {$def['code']}: ya existe (en la sección {$cms[$hito]->sectionnum})\n";
                continue;
            }
            $seccion = $pestanas[$def['pestana']];
            if ($seccion === null) {
                echo "  actividad {$def['code']}: el curso no tiene la pestaña {$def['pestana']}\n";
                continue;
            }
            $cambios++;
            echo "  actividad {$def['code']}: se crea, oculta en la portada, en la sección {$seccion} «{$secciones[$seccion]['name']}»\n";
            if ($simular) {
                continue;
            }
            $modulo = create_module((object) ['modulename' => 'url', 'course' => $cursoid, 'section' => $seccion,
                'name' => get_string('nc_paso_' . $hito, 'local_chatbot'), 'cmidnumber' => $def['code'],
                'externalurl' => (new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $cursoid, 'pestana' => $def['pestana']]))->out(false),
                'display' => RESOURCELIB_DISPLAY_OPEN,
                'introeditor' => ['text' => '<p>' . get_string('nc_paso_desc', 'local_chatbot') . '</p>', 'format' => FORMAT_HTML,
                    'itemid' => 0],
                'visible' => 1, 'visibleoncoursepage' => 0, 'completion' => COMPLETION_TRACKING_MANUAL, 'completionexpected' => 0,
                'timemodified' => time()]);
            // create_module lee el codigo como 'cmidnumber': se comprueba, sin codigo la actividad no sirve.
            if ($DB->get_field('course_modules', 'idnumber', ['id' => $modulo->coursemodule]) !== $def['code']) {
                set_coursemodule_idnumber($modulo->coursemodule, $def['code']);
            }
        }
        if (!$simular) {
            rebuild_course_cache($cursoid, true);
            $cms = nucleo_bridge::milestone_cms($cursoid);
        }
    }
    $cmids = array_map(static function($cm) {
        return (int) $cm->id;
    }, $cms);
    foreach (nucleo_bridge::HITOS as $hito => $def) {
        $seccion = $pestanas[$def['abre']];
        if ($seccion === null) {
            continue;
        }
        if (!isset($cmids[$hito])) {
            if (!$options['sin-condiciones']) {
                echo "  pestaña {$def['abre']}: se restringe al crear la actividad {$def['code']}\n";
            }
            continue;
        }
        $fila = $DB->get_record('course_sections', ['course' => $cursoid, 'section' => $seccion], 'id, availability', MUST_EXIST);
        $nueva = $options['sin-condiciones'] ? nucleo_bridge::availability_without($fila->availability, array_values($cmids))
            : nucleo_bridge::availability_with($fila->availability, $cmids[$hito]);
        if ((string) $nueva === (string) $fila->availability) {
            echo "  pestaña {$def['abre']} «{$secciones[$seccion]['name']}»: " . ($options['sin-condiciones']
                ? 'sin la condición del Núcleo' : "ya se abre con {$def['code']}") . "\n";
            continue;
        }
        $cambios++;
        echo "  pestaña {$def['abre']} «{$secciones[$seccion]['name']}»: " . ($options['sin-condiciones']
            ? 'se quita la condición del Núcleo' : "se abre al completar {$def['code']}") . "\n";
        if (!$simular) {
            $DB->set_field('course_sections', 'availability', $nueva, ['id' => $fila->id]);
        }
    }
    // Finalizacion del curso con los cinco hitos (el modulo se cierra con el proyecto realimentado y el PDP validado).
    $actuales = array_map('intval', $DB->get_fieldset_select('course_completion_criteria', 'moduleinstance',
        'course = ? AND criteriatype = ?', [$cursoid, COMPLETION_CRITERIA_TYPE_ACTIVITY]));
    sort($actuales);
    $deseados = $options['sin-condiciones'] ? [] : array_values($cmids);
    sort($deseados);
    if ($options['sin-condiciones'] || count($cmids) === count(nucleo_bridge::HITOS)) {
        if ($actuales === $deseados) {
            echo '  finalización del curso: ' . ($deseados ? 'ya exige los cinco hitos' : 'sin criterios de actividad') . "\n";
        } else {
            $cambios++;
            echo '  finalización del curso: ' . ($deseados ? 'exigirá los cinco hitos' : 'se quitan los criterios de actividad') . "\n";
            if (!$simular) {
                require_once($CFG->dirroot . '/completion/criteria/completion_criteria_activity.php');
                require_once($CFG->dirroot . '/completion/completion_aggregation.php');
                $DB->delete_records('course_completion_criteria', ['course' => $cursoid,
                    'criteriatype' => COMPLETION_CRITERIA_TYPE_ACTIVITY]);
                if ($deseados) {
                    // update_config() recibe los datos por referencia: tiene que ser una variable (una expresion es un error fatal).
                    $datoscriterio = (object) ['id' => $cursoid, 'criteria_activity' => array_fill_keys($deseados, 1)];
                    (new completion_criteria_activity())->update_config($datoscriterio);
                    $agregacion = new completion_aggregation(['course' => $cursoid, 'criteriatype' => null]);
                    $agregacion->setMethod(COMPLETION_AGGREGATION_ALL);
                    $agregacion->save();
                }
            }
        }
    } else {
        echo '  finalización del curso: ' . ($simular ? 'exigirá los cinco hitos, al crear sus actividades'
            : 'faltan actividades de hitos, no se cambia') . "\n";
    }
    if (!$simular) {
        rebuild_course_cache($cursoid, true);
        // Quien ya avanzo no debe encontrar cerradas sus pestanas: se marcan sus hitos de inmediato.
        if (!$options['sin-condiciones'] && count($cmids) === count(nucleo_bridge::HITOS)) {
            $personas = 0;
            $marcas = 0;
            foreach (get_enrolled_users(context_course::instance($cursoid), '', 0, 'u.id') as $u) {
                $marcas += count(nucleo_bridge::sync((int) $u->id, $cursoid));
                $personas++;
            }
            echo "  hitos de las personas inscritas: {$personas} revisadas, {$marcas} marca(s) puestas al día\n";
        }
    }
} else {
    $restringidas = 0;
    foreach ($DB->get_records('course_sections', ['course' => $cursoid], '', 'id, availability') as $fila) {
        $restringidas += strpos((string) $fila->availability, '"completion"') !== false ? 1 : 0;
    }
    echo '  condiciones de habilitación: no se aplican (pestañas abiertas, como los Módulos 2 y 3)'
        . ($restringidas ? " — AVISO: {$restringidas} pestaña(s) con restricción de finalización; para quitarlas: --sin-condiciones" : '') . "
";
}
echo $cambios ? ($simular ? "Simulación: {$cambios} cambio(s) por hacer.\n" : "Listo: {$cambios} cambio(s).\n") : "Sin cambios.\n";
