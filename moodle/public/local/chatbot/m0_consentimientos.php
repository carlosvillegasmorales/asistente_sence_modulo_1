<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Modulo 0: «Mis consentimientos» (3.3 §4 y 0.8 §10). La persona ve los textos que acepto, con su version y fecha, y puede
 * retirar cada aceptacion por autoservicio. El retiro queda registrado y detiene de inmediato las llamadas al asistente
 * (m0_cola no llama sin aceptacion vigente); los contenidos siguen visibles. Se llega desde «Privacidad y politicas» del perfil
 * (lib.php, local_chatbot_myprofile_navigation).
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');

use local_chatbot\m0_consent;
use local_chatbot\m0_textos;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('guest');
}
$context = context_user::instance($USER->id);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/chatbot/m0_consentimientos.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('m0_misconsentimientos', 'local_chatbot'));
$PAGE->set_heading(fullname($USER));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && optional_param('action', '', PARAM_ALPHA) === 'retirar') {
    require_sesskey();
    $texto = required_param('texto', PARAM_ALPHANUMEXT);
    if (isset(m0_textos::definitions()[$texto]) && m0_consent::withdraw($USER->id, $texto)) {
        redirect($PAGE->url, get_string('m0_retirada', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    redirect($PAGE->url);
}

$valores = m0_textos::values();
echo $OUTPUT->header();
echo '<div class="container-fluid" style="max-width: 980px;"><h3>' . get_string('m0_misconsentimientos', 'local_chatbot')
    . '</h3><p class="text-muted">' . get_string('m0_misconsentimientos_ayuda', 'local_chatbot') . '</p>';

$historial = m0_consent::history($USER->id);
if (!$historial) {
    echo $OUTPUT->notification(get_string('m0_sin_aceptaciones', 'local_chatbot'), 'info');
}
$vistos = [];
foreach ($historial as $fila) {
    if (isset($vistos[$fila->texto]) || !isset(m0_textos::definitions()[$fila->texto])) {
        continue;
    }
    $vistos[$fila->texto] = true;
    $d = m0_textos::definitions()[$fila->texto];
    $vigente = m0_consent::is_current($fila, m0_textos::version($fila->texto, $valores));
    echo '<div class="card mb-3"><div class="card-body"><h4 class="h6">' . s($d['titulo']) . '</h4><p class="small mb-2">';
    if ($fila->estado === m0_consent::RETIRADA) {
        echo get_string('m0_estado_retirada', 'local_chatbot', userdate((int) $fila->timewithdrawn));
    } else {
        echo get_string($vigente ? 'm0_estado_vigente' : 'm0_estado_desactualizada', 'local_chatbot', (object) [
            'version' => s($fila->version), 'fecha' => userdate((int) $fila->timeaccepted)]);
    }
    echo '</p>';
    if ($fila->estado === m0_consent::ACEPTADA) {
        echo '<details class="mb-2"><summary class="small">' . get_string('m0_ver_texto', 'local_chatbot') . '</summary><div class="small mt-2">'
            . m0_textos::html($fila->texto, $valores) . '</div></details>'
            . '<form method="post" onsubmit="return confirm(' . s(json_encode(get_string('m0_retirar_confirmar', 'local_chatbot')))
            . ');"><input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="action" value="retirar">'
            . '<input type="hidden" name="texto" value="' . s($fila->texto) . '"><button class="btn btn-outline-danger btn-sm" '
            . 'type="submit">' . get_string('m0_retirar', 'local_chatbot') . '</button></form>';
    }
    echo '</div></div>';
}
echo '<p class="small text-muted">' . get_string('m0_misconsentimientos_pie', 'local_chatbot') . '</p></div>';
echo $OUTPUT->footer();
