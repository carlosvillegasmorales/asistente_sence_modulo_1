<?php
/**
 * Prepara un curso para el Modulo 0 «Calidad de la plataforma» (plan: docs/PLAN_MODULO0.md; protocolo 0.6, seccion 2.2).
 *
 * 1. Agrega el curso a «m0cursos» (el Modulo 0 solo funciona ahi) y a «nochatcourses» (el asistente no conversa con las
 *    personas en este modulo: 0.1 §11.2).
 * 2. Crea los grupos «Prueba» y «Control» si faltan (el grupo se asigna antes del primer ingreso: 0.6 §3).
 * 3. Crea los campos de perfil de usuario del piloto (0.8 §4): «Línea base enviada», «Ficha durante habilitada», «Ficha ex post
 *    habilitada» y «Cuenta de prueba» (casillas bloqueadas, visibles solo para la administracion).
 * 4. Registra el piloto con sus parametros, que no cambian mientras esta activo (0.1 §2.3). Si el curso ya tiene un piloto,
 *    lo informa y no lo toca.
 * 5. Pestanas del curso: en las secciones «Ingreso al estudio», «Línea base» y «Mi último curso» / «Mi curso en ejecución»
 *    (las crea con --crear-secciones si faltan) agrega el boton a la pestana del Modulo 0; la tercera se restringe al grupo
 *    «Control». En la seccion general, el enlace fijo a «Sus datos: cómo gestionarlos» (3.3 §5.1).
 * 6. Con --encender, enciende el interruptor «modulo0».
 *
 * Idempotente. Con --simular muestra lo que haria.
 *
 * Uso: php cli/configurar_modulo0.php --curso=ID --piloto=CODIGO [--objetivo="..."] [--modalidad=caso_simulado]
 *      [--composicion=control_y_prueba] [--tamano=30] [--crear-secciones] [--encender] [--simular]
 *
 * @package local_chatbot
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/group/lib.php');

use local_chatbot\m0;
use local_chatbot\nucleo;
use local_chatbot\nucleo_setup;

[$options] = cli_get_params(['curso' => 0, 'piloto' => '', 'objetivo' => '', 'modalidad' => 'caso_simulado',
    'composicion' => 'control_y_prueba', 'tamano' => m0::TAMANO_REFERENCIA, 'crear-secciones' => false, 'encender' => false,
    'simular' => false, 'help' => false], ['h' => 'help']);

if ($options['help'] || empty($options['curso'])) {
    echo "Prepara un curso para el Modulo 0 «Calidad de la plataforma».\n\n"
        . "  --curso=ID            curso del Modulo 0 (obligatorio)\n"
        . "  --piloto=CODIGO       codigo del piloto (obligatorio si el curso aun no tiene piloto)\n"
        . "  --objetivo=TEXTO      objetivo declarado del piloto\n"
        . "  --modalidad=X         caso_simulado (defecto) o cursos_en_ejecucion\n"
        . "  --composicion=X       control_y_prueba (defecto), solo_control o solo_prueba\n"
        . "  --tamano=N            tamano de referencia por grupo (defecto 30)\n"
        . "  --crear-secciones     crea las secciones de las pestanas si faltan\n"
        . "  --encender            enciende el interruptor «modulo0»\n"
        . "  --simular             muestra lo que haria, sin escribir\n";
    exit(0);
}

\core\session\manager::set_user(get_admin());
$simular = (bool) $options['simular'];
$course = $DB->get_record('course', ['id' => (int) $options['curso']], '*', MUST_EXIST);
$cursoid = (int) $course->id;
if ($cursoid === (int) SITEID) {
    cli_error('El curso del Modulo 0 no puede ser la portada del sitio.');
}
echo ($simular ? '[SIMULACION] ' : '') . "Curso {$cursoid}: " . format_string($course->fullname) . "\n";

// 1. Ajustes del plugin.
foreach (['m0cursos' => 'el Modulo 0 funciona en el curso', 'nochatcourses' => 'sin chat flotante en el curso'] as $ajuste => $que) {
    $actual = (string) get_config('local_chatbot', $ajuste);
    $nuevo = nucleo::add_to_list($actual, $cursoid);
    if ($nuevo === trim($actual)) {
        echo "  {$ajuste}: ya incluye el curso ({$que})\n";
        continue;
    }
    echo "  {$ajuste}: «{$actual}» -> «{$nuevo}» ({$que})\n";
    if (!$simular) {
        set_config($ajuste, $nuevo, 'local_chatbot');
    }
}

// 2. Grupos.
$grupos = [];
foreach (['Prueba', 'Control'] as $nombre) {
    $existente = null;
    foreach (groups_get_all_groups($cursoid) as $g) {
        if (m0::group_from_names([$g->name]) === m0::group_from_names([$nombre])) {
            $existente = $g;
        }
    }
    if ($existente) {
        $grupos[$nombre] = (int) $existente->id;
        echo "  grupo «{$nombre}»: ya existe (id {$existente->id})\n";
        continue;
    }
    echo "  grupo «{$nombre}»: se crea\n";
    if (!$simular) {
        $grupos[$nombre] = (int) groups_create_group((object) ['courseid' => $cursoid, 'name' => $nombre,
            'description' => 'Módulo 0: grupo «' . $nombre . '» del estudio comparado.']);
    }
}

// 3. Campos de perfil de usuario del piloto.
$categoria = $DB->get_record('user_info_category', ['name' => 'Módulo 0 · Estudio comparado']);
if (!$categoria) {
    echo "  categoría de campos de perfil «Módulo 0 · Estudio comparado»: se crea\n";
    if (!$simular) {
        $orden = (int) $DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_category}') + 1;
        $categoria = (object) ['name' => 'Módulo 0 · Estudio comparado', 'sortorder' => $orden];
        $categoria->id = $DB->insert_record('user_info_category', $categoria);
    }
}
$orden = 0;
foreach (m0::CAMPOS_PERFIL as $clave => $campo) {
    $orden++;
    if ($DB->record_exists('user_info_field', ['shortname' => $campo['shortname']])) {
        echo "  campo de perfil «{$campo['name']}»: ya existe\n";
        continue;
    }
    echo "  campo de perfil «{$campo['name']}» ({$campo['shortname']}): se crea (casilla bloqueada, visible solo para la administración)\n";
    if (!$simular) {
        $DB->insert_record('user_info_field', (object) ['shortname' => $campo['shortname'], 'name' => $campo['name'],
            'datatype' => 'checkbox', 'description' => 'Lo marca ' . ($clave === 'prueba' ? 'la administración' : 'el Módulo 0')
                . '. Especificación TI del Módulo 0, sección 4.', 'descriptionformat' => FORMAT_HTML,
            'categoryid' => $categoria->id, 'sortorder' => $orden, 'required' => 0, 'locked' => 1, 'visible' => 0,
            'forceunique' => 0, 'signup' => 0, 'defaultdata' => '0', 'defaultdataformat' => 0]);
    }
}

// 4. Piloto.
$piloto = m0::pilot($cursoid);
if ($piloto) {
    echo "  piloto: ya existe «{$piloto->codigo}» ({$piloto->modalidad}, {$piloto->composicion}, tamaño {$piloto->tamano}, "
        . "estado {$piloto->estado}); sus parámetros no cambian mientras está activo\n";
} else {
    $codigo = trim((string) $options['piloto']);
    if ($codigo === '') {
        cli_error('El curso no tiene piloto: indique --piloto=CODIGO.');
    }
    if (!m0::valid_parameters((string) $options['modalidad'], (string) $options['composicion'])) {
        cli_error('Modalidad o composición inválida.');
    }
    echo "  piloto «{$codigo}»: se registra ({$options['modalidad']}, {$options['composicion']}, tamaño {$options['tamano']})\n";
    if (!$simular) {
        $ahora = time();
        $DB->insert_record('local_chatbot_m0_piloto', (object) ['courseid' => $cursoid, 'codigo' => $codigo,
            'objetivo' => (string) $options['objetivo'], 'estado' => m0::PILOTO_ACTIVO, 'modalidad' => $options['modalidad'],
            'composicion' => $options['composicion'], 'tamano' => max(1, (int) $options['tamano']), 'timeopen' => $ahora,
            'timeclose' => 0, 'timecreated' => $ahora, 'timemodified' => $ahora]);
    }
}

// 5. Pestanas del curso y sus botones.
$tercera = $options['modalidad'] === 'cursos_en_ejecucion' ? 'Mi curso en ejecución' : 'Mi último curso';
$pestanas = [1 => ['Ingreso al estudio', 'ingreso', 'Ir al ingreso al estudio'],
    2 => ['Línea base', 'linea base', 'Responder la ficha de línea base'],
    3 => [$tercera, 'mi ', 'Ir a las fichas de mi curso']];
$buscar = static function() use ($course): array {
    $salida = [];
    foreach (get_fast_modinfo($course)->get_section_info_all() as $info) {
        $salida[(int) $info->section] = [nucleo_setup::normalize(get_section_name($course, $info)), $info];
    }
    return $salida;
};
$secciones = $buscar();
$cambiocurso = false;
foreach ($pestanas as $n => [$nombre, $patron, $boton]) {
    $num = null;
    foreach ($secciones as $s => [$normal]) {
        if ($s > 0 && strpos($normal, $patron) === 0) {
            $num = $s;
            break;
        }
    }
    if ($num === null) {
        if (!$options['crear-secciones']) {
            echo "  pestaña {$n} «{$nombre}»: el curso no tiene esa sección (use --crear-secciones o créela y vuelva a correr)\n";
            continue;
        }
        echo "  pestaña {$n} «{$nombre}»: se crea la sección\n";
        if ($simular) {
            continue;
        }
        $nueva = course_create_section($course);
        course_update_section($course, $nueva, ['name' => $nombre]);
        $num = (int) $nueva->section;
        $secciones = $buscar();
        $cambiocurso = true;
    }
    $info = $secciones[$num][1];
    if ($n === 3 && !empty($grupos['Control'])) {
        // La pestana 3 es solo del grupo «Control» (0.1 §3.3, restriccion nativa).
        $disp = json_encode(['op' => '&', 'c' => [['type' => 'group', 'id' => $grupos['Control']]], 'showc' => [false]]);
        if ((string) $info->availability !== $disp) {
            echo "  pestaña 3: se restringe al grupo «Control»\n";
            if (!$simular) {
                $DB->set_field('course_sections', 'availability', $disp, ['id' => $info->id]);
                $cambiocurso = true;
            }
        }
    }
    $marca = 'BOTON M0 ' . $n;
    $url = (new moodle_url('/local/chatbot/m0.php', ['courseid' => $cursoid, 'pestana' => $n]))->out(false);
    $hay = false;
    foreach (get_fast_modinfo($course)->get_instances_of('label') as $cm) {
        if ((int) $cm->sectionnum === $num && strpos((string) $DB->get_field('label', 'intro', ['id' => $cm->instance]),
                '<!-- ' . $marca . ' -->') !== false) {
            $hay = true;
        }
    }
    if ($hay) {
        echo "  pestaña {$n}: el botón ya está en la sección {$num}\n";
        continue;
    }
    echo "  pestaña {$n}: se agrega el botón «{$boton}» en la sección {$num} -> {$url}\n";
    if (!$simular) {
        create_module((object) ['modulename' => 'label', 'course' => $cursoid, 'section' => $num, 'name' => $boton,
            'introeditor' => ['text' => \local_chatbot\modulo3_setup::button_html($url, $boton, $marca), 'format' => FORMAT_HTML,
                'itemid' => 0], 'visible' => 1]);
        $cambiocurso = true;
    }
}
// Enlace fijo a «Sus datos» en la seccion general.
$marca = 'ENLACE M0 SUSDATOS';
$general = (string) $DB->get_field('course_sections', 'summary', ['course' => $cursoid, 'section' => 0]);
if (strpos($general, '<!-- ' . $marca . ' -->') === false) {
    echo "  sección general: se agrega el enlace a «Sus datos: cómo gestionarlos»\n";
    if (!$simular) {
        $enlace = '<!-- ' . $marca . ' --><p><a href="' . (new moodle_url('/local/chatbot/m0.php', ['courseid' => $cursoid,
            'susdatos' => 1]))->out(false) . '">Sus datos: cómo gestionarlos</a></p>';
        $DB->set_field('course_sections', 'summary', $general . $enlace, ['course' => $cursoid, 'section' => 0]);
        $cambiocurso = true;
    }
} else {
    echo "  sección general: el enlace a «Sus datos» ya está\n";
}
if ($cambiocurso && !$simular) {
    rebuild_course_cache($cursoid, true);
}

// 6. Interruptor.
if (\local_chatbot\ux::on('modulo0')) {
    echo "  interruptor «modulo0»: encendido\n";
} else if ($options['encender']) {
    echo "  interruptor «modulo0»: se enciende\n";
    if (!$simular) {
        set_config('ux_modulo0', 1, 'local_chatbot');
    }
} else {
    echo "  interruptor «modulo0»: APAGADO (use --encender)\n";
}

$faltan = \local_chatbot\m0_textos::missing_data(\local_chatbot\m0_textos::values());
if ($faltan) {
    echo "  AVISO: faltan datos institucionales de los textos (administración del plugin): " . implode(', ', $faltan) . "\n";
}
echo "Listo.\n";
