<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras»: pagina de las seis pestanas.
 *
 * nucleo.php?courseid=ID[&pestana=N][&unidad=U]. Sin pestana, abre la del proximo paso. Solo funciona en los cursos de la
 * lista «nucleocursos» con el interruptor «nucleo» encendido (classes/nucleo.php::active()). Esta version es el esqueleto
 * de la Fase 0 del plan (docs/PLAN_MODULO1_NUEVO.md): la barra de la ruta y cada pestana con su aviso; las fases 1 a 5
 * agregan el trabajo con el asistente en cada pestana.
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');

use local_chatbot\nucleo;
use local_chatbot\ruta_nucleo;

$courseid = required_param('courseid', PARAM_INT);
if ((int) $courseid === (int) SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/chatbot:use', $context);

$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('nc_title', 'local_chatbot'));
$PAGE->set_heading(format_string($course->fullname));

if (!nucleo::active($courseid)) {
    $PAGE->set_url(new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid]));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('nc_disabled', 'local_chatbot'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$modelo = ruta_nucleo::model(ruta_nucleo::state($USER->id, $courseid));
$pestana = optional_param('pestana', 0, PARAM_INT);
if ($pestana < 1 || $pestana > 6) {
    $pestana = (int) $modelo['siguiente'][2];
}
$unidad = optional_param('unidad', 0, PARAM_INT);
if ($unidad < 0 || $unidad > nucleo::UNIDADES) {
    $unidad = 0;
}
$modelo = ruta_nucleo::model(ruta_nucleo::state($USER->id, $courseid) + ['pestana' => $pestana, 'unidad' => $unidad]);

$PAGE->set_url(new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => $pestana]
    + ($unidad ? ['unidad' => $unidad] : [])));

echo $OUTPUT->header();
$volver = (new moodle_url('/course/view.php', ['id' => $courseid]))->out();
echo '<div class="chatbot-backtocourse"><a class="chatbot-backbtn" href="' . $volver . '">'
    . '<span class="chatbot-backbtn-arrow" aria-hidden="true">←</span>' . get_string('back_to_course_clear', 'local_chatbot')
    . '</a></div>';
echo ruta_nucleo::render_model($courseid, $modelo);
echo $OUTPUT->heading(get_string('nc_tab' . $pestana, 'local_chatbot'), 2);

if ($modelo['pasos'][$pestana]['locked']) {
    echo $OUTPUT->notification(get_string('nc_locked', 'local_chatbot', ruta_nucleo::next_text($modelo['siguiente'])),
        'warning');
} else {
    if ($pestana === 3) {
        // Las cuatro unidades, con su estado.
        echo '<ol class="list-group list-group-numbered mb-3">';
        foreach ($modelo['unidades'] as $u => $x) {
            $estado = $x['done'] ? get_string('nc_unit_done', 'local_chatbot')
                : ($x['locked'] ? get_string('nc_unit_locked', 'local_chatbot') : get_string('nc_unit_open', 'local_chatbot'));
            echo '<li class="list-group-item' . ($u === $unidad ? ' active' : '') . '">'
                . get_string('nc_unit', 'local_chatbot', $u) . ' · ' . s(get_string('nc_unit' . $u . '_name', 'local_chatbot'))
                . ' <span class="badge bg-secondary ms-2">' . s($estado) . '</span></li>';
        }
        echo '</ol>';
    }
    echo $OUTPUT->notification(get_string('nc_construccion', 'local_chatbot'), 'info');
}

echo '<div class="mt-4"><a class="chatbot-backbtn mb-4 me-2" href="' . $volver . '">'
    . '<span class="chatbot-backbtn-arrow" aria-hidden="true">←</span>' . get_string('back_to_course_clear', 'local_chatbot')
    . '</a></div>';
echo $OUTPUT->footer();
