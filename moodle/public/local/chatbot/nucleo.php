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
 * lista «nucleocursos» con el interruptor «nucleo» encendido (classes/nucleo.php::active()).
 *
 * Pestana 1: condiciones de uso de la IA, ficha de perfil (P1 a P13) y pagina de bienvenida del asistente con el calendario
 * calculado por el codigo. Pestana 2: diagnostico autoaplicado (un solo envio), matriz de brechas calculada por el codigo y
 * sintesis del asistente. Pestana 3: etapas 1 a 4 de cada unidad; la 4 es el quiz interactivo (el primer intento completa la
 * unidad; &nuevo=1 responde de nuevo; action=gift descarga el GIFT). Pestana 4: problema propuesto contextualizado por el codigo,
 * formulario A a G con archivo complementario, realimentacion de cada version (la IA asigna niveles y redacta; el codigo suma,
 * fija el nivel de integracion, el contraste y las brechas) y una version revisada. Pestana 5 (&meta=ID abre el apoyo de una meta): preferencia
 * de apoyo, PDP con la evidencia, las metas y los apoyos calculados por el codigo y redactados por el asistente, edicion,
 * aceptacion o descarte de cada meta, ajuste de una meta, entrega y realimentacion del desafio y validacion. Pestana 6:
 * acceso a los Modulos 2 y 3, PDP vigente y propuestas de actualizacion por los resultados de esos modulos (se revisan al
 * abrir la pagina; la persona las acepta, las edita o las descarta).
 * Toda pagina del asistente admite: confirmar o corregir cada marca [REVISAR], pedir un ajuste y confirmarla.
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/editorlib.php');

use local_chatbot\centro_recursos;
use local_chatbot\nucleo;
use local_chatbot\nucleo_articulacion;
use local_chatbot\nucleo_asistente;
use local_chatbot\nucleo_diagnostico;
use local_chatbot\nucleo_form;
use local_chatbot\nucleo_pdp;
use local_chatbot\nucleo_perfil;
use local_chatbot\nucleo_proyecto;
use local_chatbot\nucleo_quiz;
use local_chatbot\profile;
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
$PAGE->requires->js(new moodle_url('/local/chatbot/js/espera.js'), true);

if (!nucleo::active($courseid)) {
    $PAGE->set_url(new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid]));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('nc_disabled', 'local_chatbot'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$action = optional_param('action', '', PARAM_ALPHA);

// --- Llamadas de la propia pagina mientras se genera ---
if ($action === 'ejecutar' || $action === 'estado') {
    $id = required_param('id', PARAM_INT);
    if ($action === 'ejecutar') {
        require_sesskey();
        \core\session\manager::write_close();
        ignore_user_abort(true);
        core_php_time_limit::raise(nucleo_asistente::MAX_SEGUNDOS);
        $estado = nucleo_asistente::run($id, $USER->id);
    } else {
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $USER->id]);
        $fila = $fila ? nucleo_asistente::get_page($USER->id, (int) $fila->courseid, (string) $fila->tipo, (int) $fila->ref) : null;
        $estado = $fila ? (string) $fila->generacion : nucleo_asistente::ERROR;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['estado' => $estado ?: nucleo_asistente::ERROR]);
    exit;
}

$pestana = optional_param('pestana', 0, PARAM_INT);
$unidad = optional_param('unidad', 0, PARAM_INT);
$url = static function(int $p, array $mas = []) use ($courseid): moodle_url {
    return new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => $p] + $mas);
};

// --- El quiz de una unidad en formato GIFT, para el banco de preguntas de Moodle (documento 2.9, 5.3; descarga opcional) ---
if ($action === 'gift') {
    $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => required_param('id', PARAM_INT), 'userid' => $USER->id,
        'courseid' => $courseid]);
    if (!$fila || !preg_match('/^u([1-4])e4$/', (string) $fila->tipo, $m) || $fila->generacion !== nucleo_asistente::LISTO
            || count(nucleo_quiz::items($fila)) !== nucleo_quiz::ITEMS) {
        redirect($url(3));
    }
    send_file(nucleo_quiz::gift(nucleo_quiz::items($fila), (int) $m[1]), 'quiz_unidad_' . $m[1] . '.gift.txt', 0, 0, true, true,
        'text/plain');
}

// --- Descarga en Word de una pagina editable, como la de cada etapa de los Modulos 2 y 3 ---
if ($action === 'word') {
    $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => required_param('id', PARAM_INT), 'userid' => $USER->id,
        'courseid' => $courseid]);
    if (!$fila || $fila->generacion !== nucleo_asistente::LISTO || !nucleo_asistente::editable((string) $fila->tipo)
            || nucleo_asistente::plain_text((string) $fila->contenido) === '') {
        redirect($url($pestana ?: 1));
    }
    $titulo = nucleo_asistente::page_title((string) $fila->tipo);
    $html = (string) $fila->contenido;
    if ($fila->tipo === 'bienvenida' && ($perfil = nucleo_perfil::get($USER->id, $courseid))) {
        $html .= nucleo_form::calendar(nucleo_perfil::calendar((string) ($perfil->data['p12'] ?? '')));
    }
    $ruta = make_request_directory() . '/pagina.docx';
    $subtitulo = format_string($course->fullname) . ' · ' . userdate(time(), get_string('strftimedate', 'langconfig'));
    $producto = \local_chatbot\diseno::normalize_product($html);
    $conformato = \local_chatbot\ux::on('docetapa') && \local_chatbot\documento_final::build($ruta,
        ['portada' => false, 'encabezado' => $titulo . ' · ' . $subtitulo], \local_chatbot\diseno::stage_document_html($titulo, $producto),
        $CFG->dirroot . '/local/chatbot/pix/logo_interfases.png');
    if ($conformato || \local_chatbot\diseno::html_to_docx($ruta, $titulo, $subtitulo, $producto)) {
        send_file($ruta, clean_filename(str_replace([' · ', ': ', ' '], '_', \core_text::strtolower($titulo))) . '.docx', 0, 0, false,
            true, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }
    throw new moodle_exception('diseno_word_error', 'local_chatbot');
}

// --- Acciones con formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '') {
    require_sesskey();
    // Pestana 3, etapa 4: la persona responde el quiz. El primer intento completa la unidad y cuenta para el PDP.
    if ($action === 'quizresp') {
        $vuelta = $url(3, ['unidad' => $unidad, 'etapa' => 4]);
        if (!nucleo_asistente::stage_open(ruta_nucleo::state($USER->id, $courseid), $unidad, 4)) {
            redirect($url(3, ['unidad' => $unidad]));
        }
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => optional_param('id', 0, PARAM_INT), 'userid' => $USER->id,
            'courseid' => $courseid, 'tipo' => nucleo::stage_type($unidad, 4)]);
        if (!$fila) {
            redirect($vuelta);
        }
        $items = nucleo_quiz::items($fila);
        $respuestas = [];
        foreach ($items as $it) {
            $respuestas[(int) $it['n']] = optional_param('r' . (int) $it['n'], '', PARAM_ALPHA);
        }
        $faltan = nucleo_quiz::missing_answers($items, $respuestas);
        if ($faltan) {
            redirect(new moodle_url($vuelta, ['nuevo' => 1]), get_string('nc_quiz_faltan', 'local_chatbot', count($faltan)), null,
                \core\output\notification::NOTIFY_WARNING);
        }
        $intento = nucleo_quiz::submit((int) $fila->id, $USER->id, $respuestas);
        if (!$intento) {
            redirect($vuelta);
        }
        redirect(new moodle_url($vuelta, null, 'resultado'), get_string((int) $intento->numero === 1 ? 'nc_quiz_completada'
            : 'nc_quiz_registrado', 'local_chatbot', $unidad), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    if ($action === 'perfil') {
        $raw = [];
        foreach (nucleo_perfil::fields() as $id => $c) {
            $raw[$id] = $c['tipo'] === nucleo_perfil::T_VARIAS ? optional_param_array($id, [], PARAM_ALPHANUMEXT)
                : optional_param($id, '', PARAM_TEXT);
            if (!empty($c['otro'])) {
                $raw[$id . '_otro'] = optional_param($id . '_otro', '', PARAM_TEXT);
            }
        }
        $datos = nucleo_perfil::clean($raw);
        $fila = nucleo_perfil::save($USER->id, $courseid, $datos, (bool) optional_param('acepto', 0, PARAM_BOOL));
        $faltan = nucleo_perfil::missing($datos);
        $condiciones = nucleo::conditions_current((int) $fila->timeconditions, (string) $fila->condiciones,
            profile::disclosure_version());
        if ($faltan || !$condiciones) {
            redirect($url(1, ['editar' => 1]), get_string($faltan ? 'nc_perfil_incompleto' : 'nc_condiciones_falta', 'local_chatbot',
                count($faltan)), null, \core\output\notification::NOTIFY_WARNING);
        }
        if (!nucleo_asistente::get_page($USER->id, $courseid, 'bienvenida')) {
            nucleo_asistente::request($USER->id, $courseid, 'bienvenida');
        }
        redirect($url(1), get_string('nc_perfil_guardado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    if ($action === 'diagguardar' || $action === 'diagenviar') {
        $raw = ['f' => optional_param_array('f', [], PARAM_ALPHANUM)];
        foreach (array_keys(\local_chatbot\nucleo_instrumento::ITEMS) as $n) {
            $raw['i' . $n] = optional_param('i' . $n, 0, PARAM_INT);
        }
        foreach (array_keys(\local_chatbot\nucleo_instrumento::SITUACIONES) as $s) {
            $raw[strtolower($s)] = optional_param(strtolower($s), '', PARAM_ALPHA);
        }
        foreach (['abierta_a', 'abierta_b', 'abierta_c', 'final'] as $k) {
            $raw[$k] = optional_param($k, '', PARAM_TEXT);
        }
        $datos = nucleo_diagnostico::clean($raw);
        if ($action === 'diagguardar') {
            nucleo_diagnostico::save($USER->id, $courseid, $datos);
            redirect($url(2), get_string('nc_diag_guardado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        $faltan = nucleo_diagnostico::missing($datos);
        if ($faltan) {
            nucleo_diagnostico::save($USER->id, $courseid, $datos);
            redirect($url(2), get_string(in_array('f_max', $faltan, true) ? 'nc_diag_fmax' : 'nc_diag_incompleto', 'local_chatbot',
                count($faltan)), null, \core\output\notification::NOTIFY_WARNING);
        }
        $perfil = nucleo_perfil::get($USER->id, $courseid);
        if (nucleo_diagnostico::submit($USER->id, $courseid, $datos, $perfil ? (int) $perfil->version : 0) !== null) {
            nucleo_asistente::request($USER->id, $courseid, 'diagnostico');
        }
        redirect($url(2));
    }
    // Pestana 4: el proyecto integrador (documento 4.1, seccion 4). Solo con la pestana abierta (las cuatro unidades).
    if (in_array($action, ['proyguardar', 'proyenviar', 'proyrevisar'], true)) {
        if (ruta_nucleo::model(ruta_nucleo::state($USER->id, $courseid))['pasos'][4]['locked']) {
            redirect($url(4));
        }
        if ($action === 'proyrevisar') {
            $ok = nucleo_proyecto::revise($USER->id, $courseid);
            redirect($url(4), get_string($ok ? 'nc_proy_revision_abierta' : 'nc_proy_revision_no', 'local_chatbot'), null,
                $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING);
        }
        $raw = [];
        foreach (nucleo_proyecto::fields() as $id => $c) {
            $raw[$id] = preg_match('/^g\d$/', $id) ? optional_param($id, 0, PARAM_INT) : optional_param($id, '', PARAM_TEXT);
        }
        $datos = nucleo_proyecto::clean($raw);
        $version = nucleo_proyecto::save($USER->id, $courseid, $datos);
        if (!$version) {
            redirect($url(4), get_string('nc_proy_ya_enviado', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
        }
        // Archivo complementario (opcional): PDF, Word, Excel o imagen, hasta 10 MB.
        if (optional_param('quitar_archivo', 0, PARAM_BOOL)) {
            nucleo_proyecto::delete_file((int) $version->id);
        }
        if (!empty($_FILES['archivo']['tmp_name']) && is_uploaded_file($_FILES['archivo']['tmp_name'])) {
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($_FILES['archivo']['tmp_name']);
            if (!nucleo_proyecto::save_file((int) $version->id, $_FILES['archivo']['tmp_name'], (string) ($_FILES['archivo']['name'] ?? ''),
                    $mime)) {
                redirect(new moodle_url($url(4), null, 'comp-G'), get_string('nc_proy_archivo_invalido', 'local_chatbot'), null,
                    \core\output\notification::NOTIFY_WARNING);
            }
        }
        if ($action === 'proyguardar') {
            redirect($url(4), get_string('nc_proy_guardado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        if (nucleo_proyecto::submit_issues($datos)) {
            redirect(new moodle_url($url(4, ['falta' => 1]), null, 'comp-G'), get_string('nc_proy_falta_autoevaluacion', 'local_chatbot'),
                null, \core\output\notification::NOTIFY_WARNING);
        }
        $perfil = nucleo_perfil::get($USER->id, $courseid);
        nucleo_proyecto::submit($USER->id, $courseid, $perfil ? (int) $perfil->version : 0);
        redirect($url(4));
    }

    // Encuesta de utilidad del asistente (tablero, calidad del agente): una vez, con el modulo cerrado (PDP validado).
    if ($action === 'encuesta') {
        $raw = ['errores' => optional_param('errores', '', PARAM_ALPHA), 'tipos' => optional_param_array('tipos', [], PARAM_ALPHA),
            'comentario' => optional_param('comentario', '', PARAM_TEXT)];
        foreach (array_keys(\local_chatbot\tablero_nucleo::ENCUESTA) as $n) {
            $raw['p' . $n] = optional_param('p' . $n, 0, PARAM_INT);
        }
        $r = \local_chatbot\tablero_nucleo::clean_survey($raw);
        $ok = $r && $DB->record_exists('local_chatbot_nucleo_pdp', ['userid' => $USER->id, 'courseid' => $courseid,
            'estado' => nucleo::VALIDADO]) && \local_chatbot\tablero_nucleo::save_survey($USER->id, $courseid, $r);
        redirect($url(5), get_string($ok ? 'nc_encuesta_gracias' : 'nc_encuesta_falta', 'local_chatbot'), null,
            $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING);
    }
    // La persona responde la pregunta de la microcapsula (una vez) y ve la realimentacion.
    if ($action === 'microresp') {
        nucleo_asistente::answer_question(optional_param('id', 0, PARAM_INT), $USER->id, optional_param('letra', '', PARAM_ALPHA));
        redirect(new moodle_url($url(5, ['meta' => optional_param('meta', 0, PARAM_INT)]), null, 'producto'));
    }

    // Pestana 6: aceptar (con lo que la persona edito) o descartar una propuesta de actualizacion del PDP.
    if ($action === 'artaceptar' || $action === 'artdescartar') {
        if (ruta_nucleo::model(ruta_nucleo::state($USER->id, $courseid))['pasos'][6]['locked']) {
            redirect($url(6));
        }
        $pid = optional_param('id', 0, PARAM_INT);
        if ($action === 'artdescartar') {
            $ok = nucleo_articulacion::discard($pid, $USER->id);
            redirect($url(6), $ok ? get_string('nc_art_descartada', 'local_chatbot') : '', null, \core\output\notification::NOTIFY_INFO);
        }
        $metas = [];
        $fase4 = [];
        foreach (array_keys(\local_chatbot\nucleo_instrumento::DIMENSIONES) as $d) {
            $k = strtolower($d);
            if (optional_param($k . '_meta', null, PARAM_TEXT) !== null) {
                $metas[$d] = ['meta' => optional_param($k . '_meta', '', PARAM_TEXT),
                    'evidencia' => optional_param($k . '_evidencia', '', PARAM_TEXT), 'plazo' => optional_param($k . '_plazo', '', PARAM_TEXT)];
            }
            $dec = optional_param($k . '_decision', '', PARAM_ALPHA);
            if ($dec !== '') {
                $fase4[$d] = $dec;
            }
        }
        $ok = nucleo_articulacion::accept($pid, $USER->id, $metas, $fase4);
        redirect($url(6), get_string($ok ? 'nc_art_aceptada' : 'nc_art_no_aplicable', 'local_chatbot'), null,
            $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING);
    }

    // Pestana 5: el PDP (documento 5, seccion 5). Solo con la pestana abierta (proyecto realimentado).
    $pdpacciones = ['pdpcrear', 'metaguardar', 'metaaceptar', 'metadescartar', 'pdpajuste', 'pdpvalidar'];
    if (in_array($action, $pdpacciones, true)) {
        if (ruta_nucleo::model(ruta_nucleo::state($USER->id, $courseid))['pasos'][5]['locked']) {
            redirect($url(5));
        }
        if ($action === 'pdpcrear') {
            $ok = nucleo_pdp::create($USER->id, $courseid, optional_param('preferencia', '', PARAM_ALPHA));
            redirect($url(5), $ok ? '' : get_string('nc_pdp_pref_falta', 'local_chatbot'), null,
                \core\output\notification::NOTIFY_WARNING);
        }
        $pdp = nucleo_pdp::get($USER->id, $courseid);
        if (!$pdp) {
            redirect($url(5));
        }
        $metaid = optional_param('metaid', 0, PARAM_INT);
        if ($action === 'metaguardar' || $action === 'metaaceptar') {
            nucleo_pdp::edit_goal($metaid, $USER->id, ['meta' => optional_param('meta', '', PARAM_TEXT),
                'evidencia' => optional_param('evidencia', '', PARAM_TEXT), 'plazo' => optional_param('plazo', '', PARAM_TEXT),
                'estado' => optional_param('estado', '', PARAM_ALPHANUMEXT)]);
            if ($action === 'metaaceptar' && !nucleo_pdp::accept_goal($metaid, $USER->id)) {
                redirect($url(5), get_string('nc_pdp_meta_sintexto', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
            }
            redirect(new moodle_url($url(5), null, 'meta-' . $metaid), get_string($action === 'metaaceptar' ? 'nc_pdp_meta_aceptada'
                : 'nc_pdp_meta_guardada', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        if ($action === 'metadescartar') {
            $entra = $pdp->estado === nucleo::VALIDADO ? null : nucleo_pdp::discard_goal($metaid, $USER->id);
            redirect($url(5), $entra === null ? '' : get_string($entra !== '' ? 'nc_pdp_descartada_entra' : 'nc_pdp_descartada',
                'local_chatbot', $entra), null, \core\output\notification::NOTIFY_INFO);
        }
        if ($action === 'pdpajuste') {
            $elemento = optional_param('elemento', '', PARAM_ALPHANUM);
            $motivo = trim(optional_param('ajustes', '', PARAM_TEXT));
            $vigentes = array_map(static function($m) {
                return (string) $m->dimension;
            }, array_filter(nucleo_pdp::active_goals($pdp), static function($m) {
                return $m->estado !== nucleo_pdp::COMPLETADA;
            }));
            if ($motivo === '' || !in_array($elemento, $vigentes, true)) {
                redirect($url(5), get_string('nc_pdp_ajuste_falta', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
            }
            nucleo_asistente::request($USER->id, $courseid, 'pdp', (int) $pdp->id, $motivo, $elemento);
            redirect($url(5));
        }
        if ($action === 'pdpvalidar') {
            $ok = nucleo_pdp::validate($USER->id, $courseid);
            redirect($url(5), get_string($ok ? 'nc_pdp_validado' : 'nc_pdp_no_validable', 'local_chatbot'), null,
                $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING);
        }
    }
    $id = optional_param('id', 0, PARAM_INT);
    $propia = $id ? $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $USER->id, 'courseid' => $courseid]) : null;
    if ($propia) {
        $vuelta = $url($pestana ?: 1, array_filter(['unidad' => $unidad, 'etapa' => optional_param('etapa', 0, PARAM_INT),
            'meta' => optional_param('meta', 0, PARAM_INT)]));
        $apoyo = in_array((string) $propia->tipo, nucleo_asistente::APOYOS, true);
        $destino = new moodle_url($vuelta, null, 'producto');
        $deetapa = (bool) preg_match('/^u[1-4]e[1-3]$/', (string) $propia->tipo);
        // El producto va directamente en el editor de Moodle, como en las etapas de los Modulos 2 y 3: lo que la persona edito
        // se guarda con cualquier accion de la pagina, y un ajuste parte de esa version.
        $contenido = optional_param('contenido', null, PARAM_RAW);
        $editado = true;
        if ($contenido !== null && in_array($action, ['guardar', 'aceptar', 'ajustar', 'completar', 'entregar', 'comentar'], true)) {
            $editado = nucleo_asistente::edit($id, $USER->id, $contenido);
        }
        if ($action === 'guardar') {
            $cerrada = $propia->tipo === 'desafio' && ($fb = nucleo_asistente::get_page($USER->id, $courseid, 'desafiofb',
                (int) $propia->ref)) && $fb->generacion !== nucleo_asistente::ERROR;
            nucleo_asistente::save($id, $USER->id, $cerrada ? null : optional_param('respuesta', null, PARAM_RAW), false);
            redirect($destino, get_string($editado ? 'nc_guardado' : 'nc_editado_no', 'local_chatbot'), null,
                $editado ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING);
        }
        if ($action === 'aceptar') {
            if (!$editado) {
                redirect($destino, get_string('nc_editado_no', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
            }
            nucleo_asistente::save($id, $USER->id, optional_param('respuesta', null, PARAM_RAW), true);
            if ($apoyo) {
                // Aceptar el apoyo de una meta lleva de vuelta al PDP; la meta pendiente pasa a «en curso».
                nucleo_pdp::support_reviewed((int) $propia->ref);
                redirect($url(5), get_string('nc_pdp_apoyo_revisado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
            }
            // Como en los Modulos 2 y 3, la persona queda en la pagina aceptada y avanza con el boton del pie.
            redirect($destino, get_string($deetapa ? 'nc_etapa_aceptada' : 'nc_pagina_aceptada', 'local_chatbot'), null,
                \core\output\notification::NOTIFY_SUCCESS);
        }
        if ($action === 'completar') {
            // «Pedir lo que falta al asistente»: el ajuste lo arma la revision automatica con lo que no encontro.
            $avisos = [];
            if (preg_match('/^u([1-4])e([1-3])$/', (string) $propia->tipo, $m)) {
                $texto = (string) $DB->get_field('local_chatbot_nucleo_pagina', 'contenido', ['id' => $id]);
                foreach (nucleo_asistente::stage_warnings((int) $m[1], (int) $m[2], $texto) as $a) {
                    $avisos[] = get_string('nc_aviso_' . $a, 'local_chatbot');
                }
            }
            $pedido = nucleo_asistente::missing_request($avisos);
            if ($pedido === '') {
                redirect($destino, get_string('nc_revision_ok', 'local_chatbot'), null, \core\output\notification::NOTIFY_INFO);
            }
            nucleo_asistente::request($USER->id, $courseid, (string) $propia->tipo, (int) $propia->ref, $pedido);
            redirect($vuelta);
        }
        if ($action === 'entregar' && $propia->tipo === 'desafio') {
            // Entrega del desafio: una sola realimentacion del asistente (documento 5, seccion 4.4).
            $entrega = trim(optional_param('respuesta', '', PARAM_RAW));
            $fb = nucleo_asistente::get_page($USER->id, $courseid, 'desafiofb', (int) $propia->ref);
            $vacia = nucleo_asistente::plain_text($entrega) === '';
            if ($vacia || ($fb && $fb->generacion !== nucleo_asistente::ERROR)) {
                nucleo_asistente::save($id, $USER->id, $entrega, false);
                redirect($vuelta, get_string($vacia ? 'nc_pdp_entrega_vacia' : 'nc_pdp_entrega_hecha', 'local_chatbot'), null,
                    \core\output\notification::NOTIFY_WARNING);
            }
            nucleo_asistente::save($id, $USER->id, $entrega, true);
            nucleo_pdp::evidence_presented((int) $propia->ref);
            nucleo_asistente::request($USER->id, $courseid, 'desafiofb', (int) $propia->ref);
            redirect($vuelta);
        }
        if ($action === 'comentar') {
            if ($propia->tipo === 'desafio' && ($fb = nucleo_asistente::get_page($USER->id, $courseid, 'desafiofb', (int) $propia->ref))
                    && $fb->generacion !== nucleo_asistente::ERROR) {
                redirect($vuelta);
            }
            nucleo_asistente::save($id, $USER->id, optional_param('respuesta', '', PARAM_RAW), false);
            redirect($vuelta, get_string('nc_comentario_guardado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        if ($action === 'regenerar' && $propia->generacion === nucleo_asistente::ERROR) {
            // Reintento: con la misma solicitud de ajuste, si la habia.
            nucleo_asistente::retry($id, $USER->id);
            redirect($vuelta);
        }
        if ($action === 'ajustar' || $action === 'regenerar') {
            $ajustes = $action === 'ajustar' ? trim(optional_param('ajustes', '', PARAM_TEXT)) : '';
            if ($action === 'ajustar' && $ajustes === '') {
                redirect($vuelta, get_string('nc_ajuste_vacio', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
            }
            nucleo_asistente::request($USER->id, $courseid, (string) $propia->tipo, (int) $propia->ref, $ajustes);
            redirect($vuelta);
        }
        if ($action === 'marca') {
            nucleo_asistente::resolve_mark($id, $USER->id, optional_param('indice', 0, PARAM_INT),
                optional_param('correccion', '', PARAM_TEXT));
            redirect($vuelta);
        }
    }
    redirect($url($pestana ?: 1));
}

// --- Estado y pantalla ---
// El curso refleja los hitos de la persona: sus actividades NC-PASO-* abren las pestanas (Especificacion TI, seccion 2). Cada
// accion de esta pagina termina en una recarga, asi que el curso queda al dia apenas se cumple un hito.
\local_chatbot\nucleo_bridge::sync((int) $USER->id, $courseid);
$estado = ruta_nucleo::state($USER->id, $courseid);
if ($pestana < 1 || $pestana > 6) {
    $pestana = (int) ruta_nucleo::model($estado)['siguiente'][2];
}
if ($unidad < 0 || $unidad > nucleo::UNIDADES) {
    $unidad = 0;
}
$modelo = ruta_nucleo::model($estado + ['pestana' => $pestana, 'unidad' => $unidad]);
// Pestana 3: como las etapas de los Modulos 2 y 3, abre en la unidad y la etapa en curso.
$etapa = 0;
if ($pestana === 3) {
    if ($unidad < 1) {
        $unidad = (int) $modelo['siguiente'][2] === 3 ? (int) $modelo['siguiente'][3] : 1;
    }
    $aceptadas = array_map('intval', (array) ($estado['etapas'][$unidad] ?? []));
    $etapa = optional_param('etapa', 0, PARAM_INT);
    if ($etapa < 1 || $etapa > 4) {
        $etapa = 4;
        foreach ([1, 2, 3] as $k) {
            if (!in_array($k, $aceptadas, true)) {
                $etapa = $k;
                break;
            }
        }
    }
}
$PAGE->set_url($url($pestana, $unidad ? ['unidad' => $unidad] + ($etapa ? ['etapa' => $etapa] : []) : []));

/**
 * Una pagina del asistente con lo que la persona puede hacer en ella, con el mismo esquema de las etapas de los Modulos 2 y 3
 * (validado por el cliente): «Producto de la etapa» con su estado, revision automatica con «Pedir lo que falta al asistente», el
 * producto directamente en el editor de Moodle, «Aceptar esta etapa» y «Guardar cambios», la tarjeta «¿Quiere realizar ajustes
 * antes de avanzar?» y la descarga en Word. Las paginas que arma la plataforma (quiz, realimentaciones, PDP) o que esconden una
 * respuesta (microcapsula, caso breve) se muestran sin editor.
 *
 * @param \stdClass|null $fila
 * @param int $pestana
 * @param string $antes HTML que la plataforma pone antes del texto del asistente (calculado por el codigo).
 * @param string $despues HTML que la plataforma pone despues del texto del asistente.
 * @param string $comentario Rotulo de la seccion editable de la persona ('' si la pagina no la lleva).
 * @param array $extra Parametros de la pantalla que se conservan (unidad, etapa, meta).
 * @param array $opciones botones (accion => rotulo: botones propios junto a Guardar), confirmar (bool, por defecto true),
 *        cerrada (bool: la seccion editable se muestra sin formulario), ajustes (bool, por defecto true), plegar (rotulo: pliega
 *        la «Respuesta comentada»), cuerpo (HTML que la plataforma muestra en lugar del contenido: el quiz interactivo), marcas
 *        (bool, por defecto true: confirmar o corregir las marcas [REVISAR]), etapa (bool: es una etapa de la ruta, con sus
 *        rotulos) y avisos (string[]|null: textos de la revision automatica; null si la pagina no la lleva).
 * @return string
 */
function local_chatbot_nucleo_pagina(?\stdClass $fila, int $pestana, string $antes = '', string $despues = '',
        string $comentario = '', array $extra = [], array $opciones = []): string {
    global $courseid, $context;
    $editor = static function(string $id) use ($context): void {
        // El editor de Moodle, como en las etapas de los Modulos 2 y 3 (Especificacion TI, 7.2: el mismo mecanismo).
        editors_get_preferred_editor(FORMAT_HTML)->use_editor($id, ['context' => $context, 'autosave' => false,
            'enable_filemanagement' => false]);
    };
    if (!$fila) {
        return '';
    }
    $accion = (new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => $pestana] + $extra))->out(false);
    $oculto = '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="id" value="'
        . (int) $fila->id . '"><input type="hidden" name="pestana" value="' . $pestana . '">';
    foreach ($extra as $k => $v) {
        $oculto .= '<input type="hidden" name="' . s($k) . '" value="' . (int) $v . '">';
    }
    $espera = s(get_string('nc_generando', 'local_chatbot'));
    $guardando = s(get_string('exante_saving', 'local_chatbot'));
    if (in_array($fila->generacion, [nucleo_asistente::PENDIENTE, nucleo_asistente::PROCESANDO], true)) {
        return $antes . '<div class="card shadow-sm border-0 mb-4" id="nucleo-generando" role="status" data-id="' . (int) $fila->id
            . '" data-estado="' . s($fila->generacion) . '" data-url="' . s((new moodle_url('/local/chatbot/nucleo.php',
            ['courseid' => $courseid]))->out(false)) . '" data-sesskey="' . sesskey() . '" data-volver="'
            . s((new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => $pestana] + $extra
                + ['g' => time()], 'producto'))->out(false))
            . '"><div class="card-body"><h5 class="mb-2"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
            . get_string('nc_generando', 'local_chatbot') . '</h5><p class="small text-muted mb-0">'
            . get_string('nc_generando_largo', 'local_chatbot') . '</p></div></div>' . $despues;
    }
    if ($fila->generacion === nucleo_asistente::ERROR || trim((string) $fila->contenido) === '') {
        return $antes . '<div class="alert alert-warning">' . get_string('nc_error_' . ($fila->error ?: 'servicio'), 'local_chatbot')
            . '<form method="post" action="' . $accion . '" class="mt-2">' . $oculto
            . '<input type="hidden" name="action" value="regenerar"><button class="btn btn-sm chatbot-gatebtn" type="submit" data-espera="'
            . $espera . '">' . get_string('nc_reintentar', 'local_chatbot') . '</button></form></div>' . $despues;
    }
    $ctx = (array) json_decode((string) $fila->contexto, true);
    $nota = '';
    foreach ((array) ($ctx['nota'] ?? []) as $par) {
        $nota .= ($nota ? ' · ' : '') . '<strong>' . s($par[0]) . ':</strong> ' . s($par[1]);
    }
    $esetapa = !empty($opciones['etapa']);
    $aceptada = $fila->estado === nucleo::ACEPTADO;
    $confirmar = $opciones['confirmar'] ?? true;
    $cerrada = !empty($opciones['cerrada']);
    // El producto va directamente en el editor (Arquitectura: «para que la persona facilitadora los revise, edite o pida
    // ajustes»), salvo las paginas que arma la plataforma o que esconden una respuesta hasta que la persona responde.
    $editable = !isset($opciones['cuerpo']) && empty($opciones['plegar']) && !$cerrada
        && nucleo_asistente::editable((string) $fila->tipo);

    $html = $antes . '<div id="producto">';
    // Encabezado del producto y su estado, como en los Modulos 2 y 3.
    if ($editable || $confirmar) {
        $html .= '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><h5 class="mb-0">'
            . get_string($esetapa ? 'nc_producto_etapa' : 'nc_producto_pagina', 'local_chatbot') . '</h5>';
        if ($confirmar) {
            $html .= $aceptada ? '<span class="badge text-bg-success">' . get_string('nc_estado_aceptada', 'local_chatbot',
                userdate((int) $fila->timeaccepted, get_string('strftimedatetimeshort', 'langconfig'))) . '</span>'
                : '<span class="badge text-bg-warning">' . get_string('nc_estado_borrador', 'local_chatbot') . '</span>';
        }
        $html .= '</div><p class="small text-muted mb-2">' . get_string($editable ? ($esetapa ? 'nc_producto_ayuda_etapa'
            : 'nc_producto_ayuda') : 'nc_producto_ayuda_lectura', 'local_chatbot') . '</p>';
    }
    if ($nota !== '') {
        $html .= '<p class="small text-muted mb-2">' . get_string('nc_nota_contexto', 'local_chatbot') . ' ' . $nota . '</p>';
    }
    if (!empty($ctx['regla'])) {
        // Especificacion TI, flujo 8: el asistente explico la regla que impide el ajuste pedido.
        $html .= '<div class="alert alert-info small">' . get_string('nc_ajuste_regla', 'local_chatbot', s((string) $ctx['regla']))
            . '</div>';
    }

    // Marcas [REVISAR]: confirmar el dato o corregirlo (fuera del formulario del producto: cada una tiene el suyo).
    $marcas = ($opciones['marcas'] ?? true) ? centro_recursos::extract_review_marks((string) $fila->contenido) : [];
    if ($marcas) {
        $html .= '<div class="card border-warning mb-3"><div class="card-body"><h6 class="mb-1">'
            . get_string('nc_marcas_titulo', 'local_chatbot', count($marcas)) . '</h6><p class="small text-muted">'
            . get_string('nc_marcas_ayuda', 'local_chatbot') . '</p>';
        foreach ($marcas as $i => $m) {
            $html .= '<form method="post" action="' . $accion . '" class="d-flex flex-wrap gap-2 align-items-center mb-2">' . $oculto
                . '<input type="hidden" name="action" value="marca"><input type="hidden" name="indice" value="' . $i . '">'
                . '<span class="badge bg-warning text-dark text-wrap text-start">' . s($m) . '</span>'
                . '<button class="btn btn-sm btn-outline-success" type="submit">' . get_string('nc_marca_confirmar', 'local_chatbot')
                . '</button><input type="text" class="form-control form-control-sm" style="max-width: 320px;" name="correccion" '
                . 'placeholder="' . s(get_string('nc_marca_correccion', 'local_chatbot')) . '" aria-label="'
                . s(get_string('nc_marca_correccion', 'local_chatbot')) . '"><button class="btn btn-sm btn-outline-primary" type="submit">'
                . get_string('nc_marca_corregir', 'local_chatbot') . '</button></form>';
        }
        $html .= '</div></div>';
    }

    // Un solo formulario: producto, seccion editable de la persona, botones y ajustes (lo escrito no se pierde al aceptar).
    $guardar = $editable || ($comentario !== '' && !$cerrada);
    $botones = $cerrada ? [] : (array) ($opciones['botones'] ?? []);
    $form = $editable || $guardar || $botones || ($confirmar && !$aceptada) || ($opciones['ajustes'] ?? true);
    if ($form) {
        $html .= '<form method="post" action="' . $accion . '" id="nucleo-form">' . $oculto;
    }
    // Revision automatica: lo que pide el formato de la etapa y no aparece en el producto.
    if ($editable && isset($opciones['avisos']) && is_array($opciones['avisos'])) {
        if ($opciones['avisos']) {
            $html .= '<div class="alert alert-warning small">' . get_string('nc_revision_falta', 'local_chatbot')
                . '<ul class="mb-2 mt-1">';
            foreach ($opciones['avisos'] as $a) {
                $html .= '<li>' . s($a) . '</li>';
            }
            $html .= '</ul><button type="submit" name="action" value="completar" class="btn btn-sm chatbot-gatebtn" data-espera="'
                . $espera . '"><i class="fa fa-plus-circle me-1"></i> ' . get_string('nc_revision_pedir', 'local_chatbot')
                . '</button></div>';
        } else {
            $html .= '<p class="small text-success mb-2"><i class="fa fa-check-circle me-1"></i>'
                . get_string('nc_revision_ok', 'local_chatbot') . '</p>';
        }
    }
    if ($editable) {
        $editor('nucleo-contenido');
        $html .= '<textarea id="nucleo-contenido" name="contenido" rows="24" class="form-control mb-3">'
            . s((string) $fila->contenido) . '</textarea>' . $despues;
    } else {
        $cuerpo = isset($opciones['cuerpo']) ? (string) $opciones['cuerpo']
            : centro_recursos::highlight_review_marks((string) $fila->contenido);
        if (!empty($opciones['plegar'])) {
            $cuerpo = nucleo_pdp::fold_answer($cuerpo, (string) $opciones['plegar'], (string) ($opciones['plegar_titulo']
                ?? 'Respuesta comentada'), !empty($opciones['plegar_abierto']));
        }
        $html .= '<div class="card shadow-sm border-0 mb-3"><div class="card-body"><div class="nucleo-producto">' . $cuerpo . '</div>'
            . $despues . '</div></div>';
    }

    // Seccion editable de la persona («Mi analisis», comentarios, su respuesta o su entrega).
    if ($comentario !== '') {
        if ($cerrada) {
            $html .= '<div class="card bg-light mb-3"><div class="card-body"><h6>' . s($comentario) . '</h6>'
                . '<div class="small">' . nucleo_form::user_text((string) $fila->respuesta) . '</div></div></div>';
        } else {
            // Un texto guardado antes (sin HTML) conserva sus saltos de linea.
            $editor('nucleo-respuesta');
            $valor = (string) $fila->respuesta;
            $valor = strpos($valor, '<') !== false || trim($valor) === '' ? $valor : nl2br(s($valor));
            $html .= '<label class="form-label fw-bold" for="nucleo-respuesta">' . s($comentario) . '</label>'
                . '<textarea class="form-control mb-3" rows="8" id="nucleo-respuesta" name="respuesta">' . s($valor) . '</textarea>';
        }
    }

    // Botones: «Aceptar» (si falta) y «Guardar cambios», como en los Modulos 2 y 3.
    if (($confirmar && !$aceptada) || $guardar || $botones) {
        $html .= '<div class="d-flex flex-wrap gap-2 mb-4">';
        if ($confirmar && !$aceptada) {
            $html .= '<button type="submit" name="action" value="aceptar" class="btn btn-success px-4" data-espera="' . $guardando
                . '"><i class="fa fa-check me-1"></i> ' . get_string($esetapa ? 'nc_aceptar_etapa' : 'nc_aceptar_pagina', 'local_chatbot')
                . '</button>';
        }
        foreach ($botones as $valor => $rotulo) {
            $html .= '<button type="submit" name="action" value="' . s($valor) . '" class="btn btn-primary px-4" data-espera="'
                . $espera . '">' . s($rotulo) . '</button>';
        }
        if ($guardar) {
            $html .= '<button type="submit" name="action" value="guardar" class="btn btn-outline-primary px-4" data-espera="'
                . $guardando . '"><i class="fa fa-save me-1"></i> ' . get_string('nc_guardar', 'local_chatbot') . '</button>';
        }
        $html .= '</div>';
    }

    // Ajustes iterativos antes de avanzar (modo de interaccion del prompt maestro), siempre a la vista.
    if ($opciones['ajustes'] ?? true) {
        $html .= '<div class="card border-0 bg-light mb-4"><div class="card-body"><label class="form-label fw-bold" for="nucleo-ajustes">'
            . get_string('nc_ajustar_titulo', 'local_chatbot') . '</label><p class="small text-muted mb-2">'
            . get_string('nc_ajustar_ayuda', 'local_chatbot') . '</p><textarea id="nucleo-ajustes" name="ajustes" rows="3" '
            . 'class="form-control mb-2" maxlength="4000"></textarea><button type="submit" name="action" value="ajustar" '
            . 'class="btn btn-outline-secondary" data-espera="' . $espera . '"><i class="fa fa-commenting-o me-1"></i> '
            . get_string('nc_ajustar', 'local_chatbot') . '</button></div></div>';
    }
    if ($form) {
        $html .= '</form>';
    }

    // Descarga en Word de la version guardada.
    if ($editable) {
        $html .= '<p class="mb-4"><a class="btn btn-outline-dark" href="' . s((new moodle_url('/local/chatbot/nucleo.php',
            ['courseid' => $courseid, 'pestana' => $pestana, 'action' => 'word', 'id' => (int) $fila->id]))->out(false)) . '">'
            . '<i class="fa fa-file-word-o me-1"></i> ' . get_string('nc_word', 'local_chatbot') . '</a><span class="small text-muted ms-2">'
            . get_string('nc_word_ayuda', 'local_chatbot') . '</span></p>';
    }
    return $html . '</div>';
}

// «Regresar al curso» lleva a la pestana del curso que corresponde a esta pantalla, como en los Modulos 2 y 3.
$secciones = [];
foreach (get_fast_modinfo($course)->get_section_info_all() as $seccion) {
    $secciones[(int) $seccion->section] = ['name' => get_section_name($course, $seccion), 'level' => 0];
}
$seccionpestana = \local_chatbot\nucleo_setup::tab_sections($secciones)[$pestana] ?? null;
$volver = (($seccionpestana !== null ? course_get_url($course, $seccionpestana) : null)
    ?: new moodle_url('/course/view.php', ['id' => $courseid]))->out(false);

echo $OUTPUT->header();
// El mismo marco de las etapas de los Modulos 2 y 3: titulo y subtitulo, la barra de la ruta y, en la pestana 3, las etapas.
echo '<div class="container-fluid" style="max-width: 980px;">';
echo '<h3 class="mb-1">' . get_string('nc_tab' . $pestana, 'local_chatbot') . '</h3><p class="text-muted mb-3">'
    . get_string('nc_subtitle' . $pestana, 'local_chatbot') . '</p>';
echo ruta_nucleo::render_model($courseid, $modelo);
echo '<style>.nucleo-falta{border-left:4px solid #d63333 !important;padding-left:8px;background:#fff5f5;}'
    . '.nucleo-producto{overflow-x:auto}.nucleo-producto table{width:100%;border-collapse:collapse;margin-bottom:1rem}'
    . '.nucleo-producto th,.nucleo-producto td{border:1px solid #dee2e6;padding:.35rem .5rem;vertical-align:top}'
    . '.nucleo-producto thead th,.nucleo-producto tbody th{background:#f1f3f5}</style>';

if ($modelo['pasos'][$pestana]['locked']) {
    [, , $spestana, $sunidad] = $modelo['siguiente'];
    echo '<div class="alert alert-info">' . get_string('nc_locked', 'local_chatbot', ruta_nucleo::next_text($modelo['siguiente']))
        . '<div class="mt-2"><a class="chatbot-gatebtn" href="' . $url((int) $spestana, $sunidad ? ['unidad' => (int) $sunidad] : [])
            ->out(false) . '">' . get_string('nc_ir_etapa_actual', 'local_chatbot') . '</a></div></div>';
} else if ($pestana === 1) {
    $perfil = nucleo_perfil::get($USER->id, $courseid);
    $datos = $perfil ? $perfil->data : [];
    $condiciones = $perfil && nucleo::conditions_current((int) $perfil->timeconditions, (string) $perfil->condiciones,
        profile::disclosure_version());
    $editar = (bool) optional_param('editar', 0, PARAM_BOOL) || !$estado['perfil'];
    if ($editar) {
        // Condiciones de uso responsable de la IA (Arquitectura, seccion 3.1, paso 2) y ficha de perfil (documento 3, seccion 2).
        echo '<form method="post" action="' . $url(1)->out(false) . '"><input type="hidden" name="sesskey" value="' . sesskey()
            . '"><input type="hidden" name="action" value="perfil">';
        echo '<div class="card mb-4"><div class="card-body"><h3 class="h5">' . get_string('nc_condiciones_titulo', 'local_chatbot')
            . '</h3><ul class="small">';
        foreach (['rol', 'paginas', 'decide', 'alcance', 'datos'] as $k) {
            echo '<li>' . get_string('nc_condiciones_' . $k, 'local_chatbot') . '</li>';
        }
        echo '</ul><p class="small fw-medium mb-1">' . get_string('nc_condiciones_tratamiento', 'local_chatbot') . '</p><ul class="small">';
        foreach (profile::data_disclosure() as $campo) {
            echo '<li><strong>' . s($campo['label']) . ':</strong> ' . s($campo['value']) . '</li>';
        }
        echo '</ul>';
        if ($condiciones) {
            echo '<p class="small text-success mb-0">' . get_string('nc_condiciones_aceptadas', 'local_chatbot',
                userdate((int) $perfil->timeconditions)) . '</p><input type="hidden" name="acepto" value="1">';
        } else {
            echo '<div class="form-check"><input class="form-check-input" type="checkbox" name="acepto" value="1" id="f_acepto">'
                . '<label class="form-check-label fw-medium" for="f_acepto">' . get_string('nc_condiciones_acepto', 'local_chatbot')
                . '</label></div>';
        }
        echo '</div></div>';
        echo '<h3 class="h5">' . get_string('nc_perfil_titulo', 'local_chatbot') . '</h3><p class="small text-muted">'
            . get_string('nc_perfil_ayuda', 'local_chatbot') . '</p>';
        echo nucleo_form::profile($datos, $perfil ? nucleo_perfil::missing($datos) : []);
        echo '<button class="btn btn-primary btn-lg mt-2 mb-4" type="submit">' . get_string('nc_perfil_guardar', 'local_chatbot')
            . '</button></form>';
    } else {
        $bienvenida = nucleo_asistente::get_page($USER->id, $courseid, 'bienvenida');
        if (!$bienvenida) {
            nucleo_asistente::request($USER->id, $courseid, 'bienvenida');
            $bienvenida = nucleo_asistente::get_page($USER->id, $courseid, 'bienvenida');
        }
        $ctx = $bienvenida ? (array) json_decode((string) $bienvenida->contexto, true) : [];
        if ($bienvenida && $bienvenida->generacion === nucleo_asistente::LISTO && (int) ($ctx['perfilversion'] ?? 0) < (int) $perfil->version) {
            echo '<div class="alert alert-info small"><form method="post" action="' . $url(1)->out(false) . '" class="d-inline">'
                . '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="id" value="'
                . (int) $bienvenida->id . '"><input type="hidden" name="action" value="regenerar">'
                . get_string('nc_perfil_cambio', 'local_chatbot') . ' <button class="btn btn-sm btn-outline-primary ms-1" type="submit">'
                . get_string('nc_regenerar', 'local_chatbot') . '</button></form></div>';
        }
        echo local_chatbot_nucleo_pagina($bienvenida, 1, '', nucleo_form::calendar(nucleo_perfil::calendar((string) ($datos['p12'] ?? ''))));
        echo '<p><a class="btn btn-sm btn-outline-secondary" href="' . $url(1, ['editar' => 1])->out() . '">'
            . get_string('nc_perfil_editar', 'local_chatbot') . '</a></p>';
    }
} else if ($pestana === 2) {
    $diag = nucleo_diagnostico::get($USER->id, $courseid);
    if (!$diag || $diag->estado !== nucleo::ENVIADO) {
        $datos = $diag ? $diag->data : [];
        echo '<form method="post" action="' . $url(2)->out(false) . '"><input type="hidden" name="sesskey" value="' . sesskey() . '">';
        echo nucleo_form::diagnostic($datos, $diag ? nucleo_diagnostico::missing($datos) : []);
        echo '<div class="d-flex flex-wrap gap-2 mt-3 mb-4"><button class="btn btn-outline-primary" type="submit" name="action" value="diagguardar">'
            . get_string('nc_diag_guardar', 'local_chatbot') . '</button><button class="btn btn-primary" type="submit" name="action" '
            . 'value="diagenviar" onclick="return confirm(' . s(json_encode(get_string('nc_diag_confirmar', 'local_chatbot'))) . ');">'
            . get_string('nc_diag_enviar', 'local_chatbot') . '</button></div></form>';
    } else {
        $pagina = nucleo_asistente::get_page($USER->id, $courseid, 'diagnostico');
        if (!$pagina) {
            nucleo_asistente::request($USER->id, $courseid, 'diagnostico');
            $pagina = nucleo_asistente::get_page($USER->id, $courseid, 'diagnostico');
        }
        $matriz = '<h3 class="h5">' . get_string('nc_matriz_titulo', 'local_chatbot') . '</h3>' . nucleo_form::gap_matrix($diag->result)
            . '<p class="small text-muted">' . get_string('nc_matriz_nota', 'local_chatbot') . '</p>';
        echo local_chatbot_nucleo_pagina($pagina, 2, $matriz, '', get_string('nc_comentario', 'local_chatbot'));
    }
} else if ($pestana === 3) {
    // Las cuatro unidades y las cuatro etapas de la unidad, con su estado, como las etapas de los Modulos 2 y 3: la persona sabe
    // donde esta y que falta (Arquitectura, seccion 5.2). Abre en la unidad y la etapa en curso.
    $chip = static function(string $clase, string $texto, ?moodle_url $enlace, bool $actual, string $titulo = ''): string {
        $t = $titulo !== '' ? ' title="' . s($titulo) . '"' : '';
        return '<li class="chatbot-diseno-etapa chatbot-diseno-' . $clase . '">' . ($enlace && !$actual
            ? '<a href="' . $enlace->out(false) . '"' . $t . '>' . $texto . '</a>'
            : '<span' . ($actual ? ' aria-current="step"' : '') . $t . '>' . $texto . '</span>') . '</li>';
    };
    echo '<ol class="chatbot-diseno-etapas list-unstyled d-flex flex-wrap gap-2 mb-2" aria-label="'
        . s(get_string('nc_tab3', 'local_chatbot')) . '">';
    foreach ($modelo['unidades'] as $u => $x) {
        $clase = $u === $unidad ? 'actual' : ($x['done'] ? 'hecha' : ($x['locked'] ? 'cerrada' : 'abierta'));
        echo $chip($clase, ($x['done'] ? '✔ ' : '') . get_string('nc_unit', 'local_chatbot', $u), $x['locked'] ? null
            : $url(3, ['unidad' => $u]), $u === $unidad, get_string('nc_unit' . $u . '_name', 'local_chatbot'));
    }
    echo '</ol>';
    $aceptadas = array_map('intval', (array) ($estado['etapas'][$unidad] ?? []));
    $unidadabierta = !$modelo['unidades'][$unidad]['locked'];
    if ($unidadabierta) {
        echo '<ol class="chatbot-diseno-etapas list-unstyled d-flex flex-wrap gap-2 mb-4">';
        foreach (nucleo::ETAPAS as $k => $clave) {
            $hecha = $k === 4 ? $modelo['unidades'][$unidad]['done'] : in_array($k, $aceptadas, true);
            $puede = $hecha || nucleo_asistente::stage_open($estado, $unidad, $k);
            $clase = $k === $etapa ? 'actual' : ($hecha ? 'hecha' : ($puede ? 'abierta' : 'cerrada'));
            echo $chip($clase, ($hecha ? '✔ ' : $k . '. ') . s(get_string('nc_stage' . $k, 'local_chatbot')),
                $puede ? $url(3, ['unidad' => $unidad, 'etapa' => $k]) : null, $k === $etapa);
        }
        echo '</ol>';
    }
    // La etapa en curso, para los avisos de unidad o etapa cerrada.
    [, , $spestana, $sunidad] = $modelo['siguiente'];
    $encurso = $url((int) $spestana, $sunidad ? ['unidad' => (int) $sunidad] : []);
    if (!$unidadabierta) {
        echo '<div class="alert alert-info">' . get_string('nc_unidad_bloqueada', 'local_chatbot', $unidad - 1)
            . '<div class="mt-2"><a class="chatbot-gatebtn" href="' . $encurso->out(false) . '">'
            . get_string('nc_ir_etapa_actual', 'local_chatbot') . '</a></div></div>';
    } else if (!nucleo_asistente::stage_open($estado, $unidad, $etapa)) {
        echo '<div class="alert alert-info">' . get_string('nc_etapa_bloqueada', 'local_chatbot', $etapa - 1)
            . '<div class="mt-2"><a class="chatbot-gatebtn" href="' . $url(3, ['unidad' => $unidad])->out(false) . '">'
            . get_string('nc_ir_etapa_actual', 'local_chatbot') . '</a></div></div>';
    } else {
        // Tarjeta de la etapa, como en los Modulos 2 y 3 («Etapa N: …», «Esta etapa incluye:»), con el aprendizaje esperado y
        // los criterios de la unidad, fijos (formato comun de las paginas).
        $info = \local_chatbot\nucleo_unidades::UNIDADES[$unidad];
        $encabezado = '<div class="card shadow-sm border-0 mb-3"><div class="card-body"><p class="small text-muted mb-1">'
            . get_string('nc_unit', 'local_chatbot', $unidad) . ' · ' . s($info['nombre']) . '</p><h4 class="mb-2">'
            . get_string('nc_etapa_n', 'local_chatbot', (object) ['n' => $etapa, 'nombre' => get_string('nc_stage' . $etapa, 'local_chatbot')])
            . '</h4><p class="small text-muted mb-1">' . get_string('nc_incluye', 'local_chatbot') . '</p><ul class="small mb-2">';
        foreach (nucleo_asistente::INCLUYE[$etapa] as $item) {
            $encabezado .= '<li>' . s($item) . '</li>';
        }
        $encabezado .= '</ul><p class="small mb-1"><strong>' . get_string('nc_ae', 'local_chatbot') . ':</strong> ' . s($info['ae'])
            . '</p><p class="small mb-0"><strong>' . get_string('nc_criterios', 'local_chatbot') . ':</strong></p><ul class="small mb-0">';
        foreach ($info['criterios'] as $codigo => $texto) {
            $encabezado .= '<li>' . s($codigo . ' ' . $texto) . '</li>';
        }
        $encabezado .= '</ul></div></div>';
        $extra = ['unidad' => $unidad, 'etapa' => $etapa];
        $tipo = nucleo::stage_type($unidad, $etapa);
        $fila = nucleo_asistente::get_page($USER->id, $courseid, $tipo);
        if (!$fila) {
            nucleo_asistente::request($USER->id, $courseid, $tipo);
            $fila = nucleo_asistente::get_page($USER->id, $courseid, $tipo);
        }
        if ($etapa === 4) {
            // Quiz interactivo (Especificacion TI, 7.1, opcion A): responder, ver la realimentacion y responder de nuevo.
            $avisos = (array) (((array) json_decode((string) ($fila->contexto ?? ''), true))['avisos'] ?? []);
            if ($avisos && $fila->generacion === nucleo_asistente::LISTO) {
                $encabezado .= '<div class="alert alert-warning small">' . get_string('nc_avisos_titulo', 'local_chatbot') . '<ul class="mb-0 mt-1">';
                foreach ($avisos as $a) {
                    $encabezado .= '<li>' . get_string('nc_aviso_' . $a, 'local_chatbot') . '</li>';
                }
                $encabezado .= '</ul></div>';
            }
            $cuerpo = null;
            $items = $fila->generacion === nucleo_asistente::LISTO ? nucleo_quiz::items($fila) : [];
            if (count($items) === nucleo_quiz::ITEMS) {
                $intentos = nucleo_quiz::attempts((int) $fila->id);
                $ultimo = $intentos ? end($intentos) : null;
                $ultimourl = (new moodle_url($url(3, $extra), null, 'resultado'))->out(false);
                if (!$ultimo || optional_param('nuevo', 0, PARAM_BOOL)) {
                    $cuerpo = nucleo_form::quiz_form($items, $url(3, $extra)->out(false), ['id' => (int) $fila->id],
                        $ultimo ? $ultimourl : '');
                } else {
                    $cuerpo = '<div id="resultado"></div>' . nucleo_form::quiz_result($items, $unidad, $ultimo, reset($intentos),
                        (int) ($ultimo->respuestasdata['version'] ?? 0) === (int) $fila->version, $url(3, $extra + ['nuevo' => 1])->out(false),
                        (new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'action' => 'gift', 'id' => (int) $fila->id]))->out(false));
                }
            }
            echo local_chatbot_nucleo_pagina($fila, 3, $encabezado, '', '', $extra, ['confirmar' => false, 'marcas' => false,
                'etapa' => true] + ($cuerpo !== null ? ['cuerpo' => $cuerpo] : []));
        } else {
            // Revision automatica del formato de la etapa (documento 2.9), sobre el producto vigente, como en los Modulos 2 y 3.
            $revision = [];
            if ($fila->generacion === nucleo_asistente::LISTO) {
                foreach (nucleo_asistente::stage_warnings($unidad, $etapa, (string) $fila->contenido) as $a) {
                    $revision[] = get_string('nc_aviso_' . $a, 'local_chatbot');
                }
            }
            $opciones = ['etapa' => true, 'avisos' => $revision];
            $comentario = $etapa === 2 ? get_string('nc_mi_analisis', 'local_chatbot') : '';
            $analisis = '';
            if ($etapa === 3) {
                $caso = nucleo_asistente::get_page($USER->id, $courseid, nucleo::stage_type($unidad, 2));
                $analisis = $caso && nucleo_asistente::plain_text((string) $caso->respuesta) !== '' ? (string) $caso->respuesta : '';
                // La propuesta responde un caso: si el caso cambio despues, se avisa y se ofrece generarla de nuevo.
                $base = (string) (((array) json_decode((string) $fila->contexto, true))['base'] ?? '');
                if ($caso && $fila->generacion === nucleo_asistente::LISTO && $base !== ''
                        && !nucleo_asistente::same_print($base, (string) $caso->contenido)) {
                    $encabezado .= '<div class="alert alert-info small"><form method="post" action="' . $url(3, $extra)->out(false)
                        . '" class="d-inline"><input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="id" value="'
                        . (int) $fila->id . '"><input type="hidden" name="action" value="regenerar"><input type="hidden" name="unidad" value="'
                        . $unidad . '"><input type="hidden" name="etapa" value="3">' . get_string('nc_caso_cambio', 'local_chatbot')
                        . ' <button class="btn btn-sm btn-outline-primary ms-1" type="submit" data-espera="'
                        . s(get_string('nc_generando', 'local_chatbot')) . '">' . get_string('nc_regenerar', 'local_chatbot')
                        . '</button></form></div>';
                }
            }
            if ($analisis !== '') {
                // Su analisis a la vista, para compararlo con la propuesta (documento 2.9, seccion 4.2).
                $encabezado .= '<details class="card border-0 bg-light mb-3" open><summary class="card-body py-2 fw-bold" '
                    . 'style="cursor: pointer;">' . get_string('nc_su_analisis', 'local_chatbot') . '</summary><div class="card-body pt-0 '
                    . 'small">' . nucleo_form::user_text($analisis) . '</div></details>';
            }
            echo local_chatbot_nucleo_pagina($fila, 3, $encabezado, '', $comentario, $extra, $opciones);
        }
    }
} else if ($pestana === 4) {
    // Proyecto integrador (documentos 4.1 a 4.4). El codigo contextualiza el problema y calcula puntaje, nivel de integracion,
    // contraste y brechas; el asistente asigna el nivel de cada criterio y redacta la realimentacion.
    $perfil = nucleo_perfil::get($USER->id, $courseid);
    $versiones = nucleo_proyecto::versions($USER->id, $courseid);
    $ultima = $versiones ? end($versiones) : null;
    $archivourl = static function(\stored_file $f): string {
        return moodle_url::make_pluginfile_url($f->get_contextid(), 'local_chatbot', nucleo_proyecto::FILEAREA, $f->get_itemid(), '/',
            $f->get_filename())->out(false);
    };
    $ejemplo = (new moodle_url('/course/view.php', ['id' => $courseid, 'section' => 3]))->out();
    // El problema propuesto, contextualizado con la ficha (documento 4.1); abierto mientras no hay una version enviada.
    echo '<details class="card mb-3"' . (!$ultima || ($ultima->estado === nucleo::BORRADOR && (int) $ultima->version === 1) ? ' open' : '')
        . '><summary class="card-header fw-medium">' . get_string('nc_proy_problema', 'local_chatbot') . '</summary><div class="card-body">'
        . nucleo_proyecto::problem_html($perfil ? $perfil->data : []) . '<p class="small mb-0"><a href="' . $ejemplo . '">'
        . get_string('nc_proy_ejemplo', 'local_chatbot') . '</a></p></div></details>';

    if (!$ultima || $ultima->estado === nucleo::BORRADOR) {
        // Formulario A a G (documento 4.2): guardar y volver, y enviar con la autoevaluacion completa.
        $datos = $ultima ? $ultima->data : nucleo_proyecto::prefill($perfil ? $perfil->data : []);
        $archivo = $ultima ? nucleo_proyecto::file((int) $ultima->id) : null;
        $palabras = nucleo_proyecto::word_count($datos);
        if ($ultima && (int) $ultima->version > 1) {
            echo $OUTPUT->notification(get_string('nc_proy_preparando_revision', 'local_chatbot'), 'info');
        }
        echo '<form method="post" action="' . $url(4)->out(false) . '" enctype="multipart/form-data"><input type="hidden" name="sesskey" value="'
            . sesskey() . '">' . \local_chatbot\nucleo_form::project($datos, optional_param('falta', 0, PARAM_BOOL)
                ? nucleo_proyecto::submit_issues($datos) : [], $archivo, $archivo ? $archivourl($archivo) : '')
            . '<p class="small ' . ($palabras && ($palabras < nucleo_proyecto::PALABRAS[0] || $palabras > nucleo_proyecto::PALABRAS[1])
                ? 'text-warning-emphasis' : 'text-muted') . '">' . get_string('nc_proy_palabras', 'local_chatbot', (object) ['n' => $palabras,
                'min' => nucleo_proyecto::PALABRAS[0], 'max' => nucleo_proyecto::PALABRAS[1]]) . '</p>'
            . '<div class="d-flex flex-wrap gap-2 mb-4"><button class="btn btn-outline-primary" type="submit" name="action" value="proyguardar">'
            . get_string('nc_proy_guardar', 'local_chatbot') . '</button><button class="btn btn-primary" type="submit" name="action" '
            . 'value="proyenviar" data-espera="' . s(get_string('nc_generando', 'local_chatbot')) . '" onclick="return confirm('
            . s(json_encode(get_string('nc_proy_enviar_confirmar', 'local_chatbot'))) . ');">' . get_string('nc_proy_enviar', 'local_chatbot')
            . '</button></div></form>';
    }
    // Realimentacion de cada version enviada, la mas reciente primero (la anterior, plegada).
    $pdpvalidado = $DB->record_exists('local_chatbot_nucleo_pdp', ['userid' => $USER->id, 'courseid' => $courseid,
        'estado' => nucleo::VALIDADO]);
    foreach (array_reverse($versiones) as $v) {
        if ($v->estado === nucleo::BORRADOR) {
            continue;
        }
        $pagina = nucleo_asistente::get_page($USER->id, $courseid, 'proyecto', (int) $v->id);
        if (!$pagina) {
            nucleo_asistente::request($USER->id, $courseid, 'proyecto', (int) $v->id);
            $pagina = nucleo_asistente::get_page($USER->id, $courseid, 'proyecto', (int) $v->id);
        }
        $titulo = get_string((int) $v->version > 1 ? 'nc_proy_realimentacion_v2' : 'nc_proy_realimentacion_v1', 'local_chatbot',
            userdate((int) $v->timesubmitted, get_string('strftimedate', 'core_langconfig')));
        $enviado = '<details class="mb-3"><summary class="small">' . get_string('nc_proy_ver_enviado', 'local_chatbot') . '</summary>'
            . '<div class="card card-body bg-light small mt-2" style="white-space: pre-wrap;">' . s(nucleo_proyecto::to_text($v->data) . "\n\n"
            . get_string('nc_proy_autoevaluacion', 'local_chatbot') . ":\n" . nucleo_proyecto::self_text($v->data)) . '</div>';
        if ($f = nucleo_proyecto::file((int) $v->id)) {
            $enviado .= '<p class="small mt-1">' . get_string('nc_proy_archivo_actual', 'local_chatbot') . ' <a href="' . s($archivourl($f)) . '">'
                . s($f->get_filename()) . '</a></p>';
        }
        $enviado .= '</details>';
        if ($v !== $ultima) {
            echo '<details class="mb-4"><summary class="fw-medium">' . $titulo . '</summary><div class="mt-2">' . $enviado
                . '<div class="nucleo-producto">' . centro_recursos::highlight_review_marks((string) $pagina->contenido) . '</div></div></details>';
            continue;
        }
        echo '<h3 class="h5 mt-3">' . $titulo . '</h3>' . local_chatbot_nucleo_pagina($pagina, 4, $enviado, '', '', [],
            ['confirmar' => false]);
        if ($v->estado === nucleo::EVALUADO && $pagina->generacion === nucleo_asistente::LISTO) {
            echo '<div class="d-flex flex-wrap gap-2 mb-4"><a class="btn btn-success" href="' . $url(5)->out() . '">'
                . get_string('nc_proy_ir_pdp', 'local_chatbot') . '</a>';
            if ((int) $v->version < nucleo_proyecto::MAX_VERSIONES && !$pdpvalidado) {
                echo '<form method="post" action="' . $url(4)->out(false) . '"><input type="hidden" name="sesskey" value="' . sesskey()
                    . '"><button class="btn btn-outline-primary" type="submit" name="action" value="proyrevisar" onclick="return confirm('
                    . s(json_encode(get_string('nc_proy_revisar_confirmar', 'local_chatbot'))) . ');">'
                    . get_string('nc_proy_revisar', 'local_chatbot') . '</button></form>';
            }
            echo '</div>';
        }
    }
} else if ($pestana === 5) {
    // PDP y apoyos adaptativos (documento 5). El codigo calcula evidencia, prioridades, metas y apoyos; el asistente redacta.
    $pdp = nucleo_pdp::get($USER->id, $courseid);
    $metaid = optional_param('meta', 0, PARAM_INT);
    $oculto = '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
    $estados = [nucleo_pdp::PENDIENTE, nucleo_pdp::EN_CURSO, nucleo_pdp::EVIDENCIA];
    $vigente = static function(\stdClass $m): bool {
        return !in_array($m->estado, [nucleo_pdp::ESPERA, nucleo_pdp::DESCARTADA], true);
    };
    if (!$pdp) {
        // Formulario de una pregunta: la preferencia de tipo de apoyo (documento 5, seccion 5, paso 1).
        echo '<div class="card mb-4"><div class="card-body"><h3 class="h5">' . get_string('nc_pdp_pref_titulo', 'local_chatbot')
            . '</h3><p class="small text-muted">' . get_string('nc_pdp_pref_ayuda', 'local_chatbot') . '</p><form method="post" action="'
            . $url(5)->out(false) . '">' . $oculto . '<input type="hidden" name="action" value="pdpcrear"><fieldset class="mb-3">'
            . '<legend class="fs-6 fw-medium">' . get_string('nc_pdp_pref_pregunta', 'local_chatbot') . '</legend>';
        foreach (nucleo_pdp::PREFERENCIAS as $k => $txt) {
            echo '<div class="form-check"><input class="form-check-input" type="radio" name="preferencia" value="' . $k . '" id="pref_'
                . $k . '" required><label class="form-check-label" for="pref_' . $k . '">' . s($txt) . '</label></div>';
        }
        echo '</fieldset><button class="btn btn-primary" type="submit" data-espera="' . s(get_string('nc_generando', 'local_chatbot'))
            . '">' . get_string('nc_pdp_pref_crear', 'local_chatbot') . '</button></form></div></div>';
    } else if ($metaid && isset($pdp->metas[$metaid]) && $pdp->metas[$metaid]->apoyo && $vigente($pdp->metas[$metaid])) {
        // Pagina del apoyo de una meta (documento 5, secciones 4.2 a 4.4).
        $m = $pdp->metas[$metaid];
        $n = array_search((int) $m->id, array_map(static function($x) {
            return (int) $x->id;
        }, nucleo_pdp::active_goals($pdp)), true) + 1;
        echo '<p><a class="btn btn-sm btn-outline-secondary" href="' . (new moodle_url($url(5), null, 'meta-' . $m->id))->out() . '">← '
            . get_string('nc_pdp_volver', 'local_chatbot') . '</a></p>';
        $encabezado = '<div class="card mb-3" style="border-left: 4px solid #20639b;"><div class="card-body small"><div class="fw-bold mb-1">'
            . get_string('nc_pdp_meta_n', 'local_chatbot', (object) ['n' => $n, 'dim' => $m->dimension . '. '
                . (\local_chatbot\nucleo_instrumento::DIMENSIONES[$m->dimension] ?? '')]) . ' — '
            . get_string('nc_pdp_apoyo_' . $m->apoyo, 'local_chatbot') . ' <span class="badge bg-secondary ms-1">'
            . get_string('nc_pdp_estado_' . $m->estado, 'local_chatbot') . '</span></div><div><strong>'
            . get_string('nc_pdp_meta', 'local_chatbot') . ':</strong> ' . s((string) $m->meta) . '</div><div><strong>'
            . get_string('nc_pdp_evidencia', 'local_chatbot') . ':</strong> ' . s(trim($m->evidencia . ' · ' . $m->plazo, ' ·'))
            . '</div></div></div>';
        if (trim((string) $m->meta) === '') {
            echo $encabezado . $OUTPUT->notification(get_string('nc_pdp_meta_redactando', 'local_chatbot'), 'info');
        } else {
            $extra = ['meta' => (int) $m->id];
            $fila = nucleo_asistente::get_page($USER->id, $courseid, (string) $m->apoyo, (int) $m->id);
            if (!$fila) {
                nucleo_asistente::request($USER->id, $courseid, (string) $m->apoyo, (int) $m->id);
                $fila = nucleo_asistente::get_page($USER->id, $courseid, (string) $m->apoyo, (int) $m->id);
            }
            // El apoyo responde a la meta: si la meta cambio despues, se avisa y se ofrece generarlo de nuevo.
            $base = (string) (((array) json_decode((string) $fila->contexto, true))['base'] ?? '');
            if ($fila->generacion === nucleo_asistente::LISTO && $base !== '' && $base !== sha1(trim((string) $m->meta))
                    && !($m->apoyo === nucleo_pdp::DESAFIO && $fila->estado === nucleo::ACEPTADO)) {
                $encabezado .= '<div class="alert alert-info small"><form method="post" action="' . $url(5, $extra)->out(false)
                    . '" class="d-inline">' . $oculto . '<input type="hidden" name="id" value="' . (int) $fila->id . '"><input type="hidden" '
                    . 'name="action" value="regenerar"><input type="hidden" name="meta" value="' . (int) $m->id . '">'
                    . get_string('nc_pdp_meta_cambio', 'local_chatbot') . ' <button class="btn btn-sm btn-outline-primary ms-1" type="submit">'
                    . get_string('nc_regenerar', 'local_chatbot') . '</button></form></div>';
            }
            if ($m->apoyo === nucleo_pdp::DESAFIO) {
                $fb = nucleo_asistente::get_page($USER->id, $courseid, 'desafiofb', (int) $m->id);
                $cerrada = $fb && $fb->generacion !== nucleo_asistente::ERROR;
                echo local_chatbot_nucleo_pagina($fila, 5, $encabezado, '', get_string('nc_pdp_mi_entrega', 'local_chatbot'), $extra,
                    ['confirmar' => false, 'cerrada' => $cerrada, 'ajustes' => !$cerrada && $fila->estado !== nucleo::ACEPTADO,
                    'botones' => $cerrada ? [] : ['entregar' => get_string('nc_pdp_entregar', 'local_chatbot')]]);
                if ($fb) {
                    echo '<h3 class="h5 mt-4">' . get_string('nc_pdp_realimentacion_titulo', 'local_chatbot') . '</h3>';
                    if ($fb->generacion === nucleo_asistente::LISTO) {
                        echo '<div class="alert ' . ($m->estado === nucleo_pdp::COMPLETADA ? 'alert-success' : 'alert-info') . ' small">'
                            . get_string($m->estado === nucleo_pdp::COMPLETADA ? 'nc_pdp_logro_si' : 'nc_pdp_logro_no', 'local_chatbot')
                            . '</div>';
                    }
                    echo local_chatbot_nucleo_pagina($fb, 5, '', '', '', $extra, ['confirmar' => false, 'ajustes' => false]);
                }
            } else if ($m->apoyo === nucleo_pdp::MICROCAPSULA) {
                // La pregunta de aplicacion se responde en la pagina; la respuesta y la realimentacion se ven al responder.
                $correcta = (string) (((array) json_decode((string) $fila->contexto, true))['correcta'] ?? '');
                $letra = trim((string) $fila->respuesta);
                $despues = '';
                if ($fila->generacion === nucleo_asistente::LISTO && $correcta !== '') {
                    if ($letra === '') {
                        $despues = '<form method="post" action="' . $url(5, $extra)->out(false) . '" class="border rounded p-2 mt-3 bg-light">'
                            . '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="action" value="microresp">'
                            . '<input type="hidden" name="id" value="' . (int) $fila->id . '"><input type="hidden" name="meta" value="'
                            . (int) $m->id . '"><fieldset><legend class="fs-6 fw-medium">' . get_string('nc_micro_responder', 'local_chatbot')
                            . '</legend><div class="d-flex flex-wrap gap-3 mb-2">';
                        foreach (nucleo_asistente::LETRAS as $l) {
                            $despues .= '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="letra" '
                                . 'value="' . $l . '" id="micro_' . $l . '" required><label class="form-check-label" for="micro_' . $l . '">'
                                . $l . ')</label></div>';
                        }
                        $despues .= '</div></fieldset><button class="btn btn-sm btn-primary" type="submit">'
                            . get_string('nc_micro_enviar', 'local_chatbot') . '</button></form>';
                    } else {
                        $despues = '<div class="alert ' . ($letra === $correcta ? 'alert-success' : 'alert-info') . ' small mt-3">'
                            . get_string($letra === $correcta ? 'nc_micro_correcta' : 'nc_micro_incorrecta', 'local_chatbot',
                                (object) ['tuya' => $letra, 'correcta' => $correcta]) . '</div>';
                    }
                }
                echo local_chatbot_nucleo_pagina($fila, 5, $encabezado, $despues, '', $extra, ['plegar' =>
                    get_string('nc_micro_ver_respuesta', 'local_chatbot'), 'plegar_titulo' => 'Respuesta y realimentación',
                    'plegar_abierto' => $letra !== '' || $correcta === '']);
            } else {
                $casobreve = $m->apoyo === nucleo_pdp::CASOBREVE;
                echo local_chatbot_nucleo_pagina($fila, 5, $encabezado, '', $casobreve ? get_string('nc_pdp_mi_respuesta', 'local_chatbot')
                    : '', $extra, $casobreve ? ['plegar' => get_string('nc_pdp_ver_respuesta', 'local_chatbot')] : []);
            }
        }
    } else {
        // La pagina del PDP (documento 5, seccion 3.1).
        $pagina = nucleo_asistente::get_page($USER->id, $courseid, 'pdp', (int) $pdp->id);
        if (!$pagina) {
            nucleo_asistente::request($USER->id, $courseid, 'pdp', (int) $pdp->id);
            $pagina = nucleo_asistente::get_page($USER->id, $courseid, 'pdp', (int) $pdp->id);
        }
        $sintesis = $pdp->sintesisdata;
        $plan = (array) ($sintesis['plan'] ?? []);
        $aceptadas = (array) ($sintesis['aceptadas'] ?? []);
        $validado = $pdp->estado === nucleo::VALIDADO;
        $generando = in_array($pagina->generacion, [nucleo_asistente::PENDIENTE, nucleo_asistente::PROCESANDO], true);
        $perfil = nucleo_perfil::get($USER->id, $courseid);
        if ($generando || $pagina->generacion === nucleo_asistente::ERROR) {
            echo local_chatbot_nucleo_pagina($pagina, 5);
        }

        // Encabezado.
        echo '<div class="card mb-3" style="border-left: 4px solid #20639b;"><div class="card-body small"><div class="fw-bold mb-1">'
            . get_string('nc_pdp_encabezado', 'local_chatbot', (object) ['persona' => fullname($USER), 'version' => (int) $pdp->version,
                'fecha' => userdate((int) $pdp->timemodified, get_string('strftimedate', 'core_langconfig'))]) . '</div>'
            . '<div><strong>' . get_string('nc_pdp_tiempo', 'local_chatbot') . ':</strong> '
            . s($perfil ? nucleo_perfil::answer_text($perfil->data, 'p12') : '') . '</div><div><strong>'
            . get_string('nc_pdp_preferencia', 'local_chatbot') . ':</strong> ' . s(nucleo_pdp::PREFERENCIAS[$pdp->preferencia] ?? '')
            . '</div><div><strong>' . get_string('nc_pdp_plazo', 'local_chatbot') . ':</strong> '
            . get_string('nc_pdp_semanas', 'local_chatbot', (int) ($plan['semanas'] ?? 0)) . '</div><div><strong>'
            . get_string('nc_pdp_estado', 'local_chatbot') . ':</strong> ' . ($validado ? get_string('nc_pdp_estado_validado', 'local_chatbot',
                userdate((int) $pdp->timevalidated)) : get_string('nc_pdp_estado_propuesta', 'local_chatbot')) . '</div></div></div>';

        // Si la evidencia cambio despues de crear el PDP (por ejemplo, una version revisada del proyecto), se avisa.
        if (!$validado && (string) $pdp->huella !== sha1(json_encode(nucleo_pdp::sources($USER->id, $courseid)))) {
            echo $OUTPUT->notification(get_string('nc_pdp_evidencia_cambio', 'local_chatbot'), 'info');
        }

        // Sintesis de evidencia y fortalezas.
        echo '<h3 class="h5">' . get_string('nc_pdp_sintesis_titulo', 'local_chatbot') . '</h3>'
            . \local_chatbot\nucleo_form::pdp_evidence((array) ($sintesis['evidencia'] ?? []))
            . '<p class="small text-muted">' . get_string('nc_pdp_sintesis_nota', 'local_chatbot') . '</p>';
        echo '<h3 class="h5">' . get_string('nc_pdp_fortalezas_titulo', 'local_chatbot') . '</h3>';
        if (!empty($plan['fortalezas'])) {
            echo '<ul class="small">';
            foreach ($plan['fortalezas'] as $d) {
                $frase = (string) ($sintesis['fortalezas'][$d] ?? '');
                echo '<li><strong>' . s($d . '. ' . (\local_chatbot\nucleo_instrumento::DIMENSIONES[$d] ?? '')) . '</strong>'
                    . ($frase !== '' ? ': ' . s($frase) : '') . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p class="small text-muted">' . get_string('nc_pdp_sin_fortalezas', 'local_chatbot') . '</p>';
        }

        // Metas (documento 5, seccion 3.2).
        echo '<h3 class="h5 mt-4">' . get_string('nc_pdp_metas_titulo', 'local_chatbot') . '</h3>';
        $activas = nucleo_pdp::active_goals($pdp);
        $issues = nucleo_pdp::validation_issues($activas, $aceptadas);
        foreach ($activas as $i => $m) {
            $origen = (array) json_decode((string) $m->fuentes, true);
            $aceptada = !empty($aceptadas[$m->id]);
            $completada = $m->estado === nucleo_pdp::COMPLETADA;
            echo '<div class="card mb-3" id="meta-' . (int) $m->id . '"><div class="card-body"><div class="d-flex flex-wrap gap-2 '
                . 'align-items-center mb-2"><h4 class="h6 mb-0">' . get_string('nc_pdp_meta_n', 'local_chatbot', (object) ['n' => $i + 1,
                'dim' => $m->dimension . '. ' . (\local_chatbot\nucleo_instrumento::DIMENSIONES[$m->dimension] ?? '')]) . '</h4>'
                . '<span class="badge ' . ($m->prioridad === nucleo_pdp::ALTA ? 'bg-danger' : 'bg-warning text-dark') . '">'
                . get_string('nc_pdp_prioridad_' . $m->prioridad, 'local_chatbot') . '</span><span class="badge bg-secondary">'
                . get_string('nc_pdp_estado_' . $m->estado, 'local_chatbot') . '</span>'
                . ($aceptada ? '<span class="badge bg-success">' . get_string('nc_pdp_meta_aceptada_badge', 'local_chatbot') . '</span>' : '')
                . '</div><p class="small text-muted mb-2"><strong>' . get_string('nc_pdp_origen', 'local_chatbot') . ':</strong> '
                . s((string) ($origen['origen'] ?? '')) . '</p>';
            if (trim((string) $m->meta) === '' && $generando) {
                echo '<p class="small text-muted">' . get_string('nc_pdp_meta_redactando', 'local_chatbot') . '</p></div></div>';
                continue;
            }
            if (in_array('revisar', $issues[(int) $m->id] ?? [], true)) {
                echo '<div class="alert alert-warning small py-2">' . get_string('nc_pdp_meta_revisar', 'local_chatbot') . '</div>';
            }
            $f = 'm' . (int) $m->id;
            echo '<form method="post" action="' . $url(5)->out(false) . '">' . $oculto . '<input type="hidden" name="metaid" value="'
                . (int) $m->id . '"><label class="form-label small fw-medium" for="' . $f . '_meta">' . get_string('nc_pdp_meta', 'local_chatbot')
                . '</label><textarea class="form-control mb-2" rows="3" id="' . $f . '_meta" name="meta" maxlength="1000">' . s((string) $m->meta)
                . '</textarea><div class="row g-2 mb-2"><div class="col-md-6"><label class="form-label small fw-medium" for="' . $f
                . '_evidencia">' . get_string('nc_pdp_evidencia', 'local_chatbot') . '</label><input type="text" class="form-control" id="'
                . $f . '_evidencia" name="evidencia" maxlength="1000" value="' . s((string) $m->evidencia) . '"></div><div class="col-md-3">'
                . '<label class="form-label small fw-medium" for="' . $f . '_plazo">' . get_string('nc_pdp_plazo_meta', 'local_chatbot')
                . '</label><input type="text" class="form-control" id="' . $f . '_plazo" name="plazo" maxlength="100" value="'
                . s((string) $m->plazo) . '"></div><div class="col-md-3"><label class="form-label small fw-medium" for="' . $f . '_estado">'
                . get_string('nc_pdp_estado', 'local_chatbot') . '</label>';
            if ($completada) {
                echo '<p class="form-control-plaintext">' . get_string('nc_pdp_estado_completada', 'local_chatbot') . '</p>';
            } else {
                echo '<select class="form-select" id="' . $f . '_estado" name="estado">';
                foreach ($estados as $e) {
                    echo '<option value="' . $e . '"' . ($m->estado === $e ? ' selected' : '') . '>'
                        . get_string('nc_pdp_estado_' . $e, 'local_chatbot') . '</option>';
                }
                echo '</select>';
            }
            echo '</div></div><div class="d-flex flex-wrap gap-2"><button class="btn btn-sm btn-outline-secondary" type="submit" name="action" '
                . 'value="metaguardar">' . get_string('nc_pdp_meta_guardar', 'local_chatbot') . '</button>';
            if (!$aceptada && !$completada) {
                echo '<button class="btn btn-sm btn-success" type="submit" name="action" value="metaaceptar">'
                    . get_string('nc_pdp_meta_aceptar', 'local_chatbot') . '</button>';
            }
            if (!$validado && !$completada) {
                echo '<button class="btn btn-sm btn-outline-danger" type="submit" name="action" value="metadescartar" onclick="return confirm('
                    . s(json_encode(get_string('nc_pdp_meta_descartar_confirmar', 'local_chatbot'))) . ');">'
                    . get_string('nc_pdp_meta_descartar', 'local_chatbot') . '</button>';
            }
            echo '</div></form>';
            // Apoyo adaptativo de la meta, en su propia pagina.
            if ($m->apoyo && trim((string) $m->meta) !== '') {
                $ap = nucleo_asistente::get_page($USER->id, $courseid, (string) $m->apoyo, (int) $m->id);
                if (!$ap) {
                    $st = 'porpreparar';
                } else if ($ap->generacion === nucleo_asistente::ERROR) {
                    $st = 'error';
                } else if ($ap->generacion !== nucleo_asistente::LISTO) {
                    $st = 'preparando';
                } else if ($m->apoyo === nucleo_pdp::DESAFIO && $ap->estado === nucleo::ACEPTADO) {
                    $st = nucleo_asistente::get_page($USER->id, $courseid, 'desafiofb', (int) $m->id) ? 'realimentado' : 'entregado';
                } else {
                    $st = $ap->estado === nucleo::ACEPTADO ? 'revisado' : 'listo';
                }
                echo '<div class="border-top mt-3 pt-2 small d-flex flex-wrap gap-2 align-items-center"><strong>'
                    . get_string('nc_pdp_apoyo', 'local_chatbot') . ':</strong> ' . get_string('nc_pdp_apoyo_' . $m->apoyo, 'local_chatbot')
                    . ' <span class="badge bg-light text-dark border">' . get_string('nc_pdp_apoyo_st_' . $st, 'local_chatbot') . '</span>'
                    . '<a class="btn btn-sm btn-primary ms-auto" href="' . $url(5, ['meta' => (int) $m->id])->out() . '">'
                    . get_string('nc_pdp_apoyo_abrir', 'local_chatbot') . '</a></div>';
            }
            echo '</div></div>';
        }

        // Brechas en espera y metas descartadas.
        $espera = array_filter($pdp->metas, static function($m) {
            return $m->estado === nucleo_pdp::ESPERA;
        });
        $descartadas = array_filter($pdp->metas, static function($m) {
            return $m->estado === nucleo_pdp::DESCARTADA;
        });
        echo '<h3 class="h5 mt-4">' . get_string('nc_pdp_espera_titulo', 'local_chatbot') . '</h3>';
        if ($espera) {
            echo '<ul class="small mb-1">';
            foreach ($espera as $m) {
                echo '<li>' . s($m->dimension . '. ' . (\local_chatbot\nucleo_instrumento::DIMENSIONES[$m->dimension] ?? '')) . ' — '
                    . get_string('nc_pdp_prioridad_' . $m->prioridad, 'local_chatbot') . '</li>';
            }
            echo '</ul><p class="small text-muted">' . get_string('nc_pdp_espera_nota', 'local_chatbot') . '</p>';
        } else {
            echo '<p class="small text-muted">' . get_string('nc_pdp_sin_espera', 'local_chatbot') . '</p>';
        }
        if ($descartadas) {
            echo '<p class="small"><strong>' . get_string('nc_pdp_descartadas_titulo', 'local_chatbot') . ':</strong> '
                . s(implode(', ', array_map(static function($m) {
                    return $m->dimension;
                }, $descartadas))) . '</p>';
        }

        // Solicitud de ajuste: que meta y por que (documento 5, seccion 5, paso 4).
        $ajustables = array_filter($activas, static function($m) {
            return $m->estado !== nucleo_pdp::COMPLETADA && trim((string) $m->meta) !== '';
        });
        if ($ajustables && !$generando) {
            // Siempre a la vista, como la tarjeta de ajustes de los Modulos 2 y 3.
            echo '<div class="card border-0 bg-light mb-4 mt-3"><div class="card-body"><h6 class="mb-1">'
                . get_string('nc_pdp_ajuste_card', 'local_chatbot') . '</h6>'
                . '<form method="post" action="' . $url(5)->out(false) . '">' . $oculto . '<input type="hidden" name="action" '
                . 'value="pdpajuste"><p class="small text-muted">' . get_string('nc_pdp_ajuste_ayuda', 'local_chatbot') . '</p>'
                . '<label class="form-label small fw-medium" for="pdp_elemento">' . get_string('nc_pdp_ajuste_elemento', 'local_chatbot')
                . '</label><select class="form-select mb-2" id="pdp_elemento" name="elemento" required>';
            foreach ($activas as $i => $m) {
                if (isset($ajustables[$i])) {
                    echo '<option value="' . s($m->dimension) . '">' . get_string('nc_pdp_meta_n', 'local_chatbot', (object) ['n' => $i + 1,
                        'dim' => $m->dimension . '. ' . (\local_chatbot\nucleo_instrumento::DIMENSIONES[$m->dimension] ?? '')]) . '</option>';
                }
            }
            echo '</select><label class="form-label small fw-medium" for="pdp_motivo">' . get_string('nc_pdp_ajuste_motivo', 'local_chatbot')
                . '</label><textarea class="form-control mb-2" rows="3" id="pdp_motivo" name="ajustes" maxlength="4000" required></textarea>'
                . '<button class="btn btn-outline-secondary" type="submit" data-espera="' . s(get_string('nc_generando', 'local_chatbot'))
                . '"><i class="fa fa-commenting-o me-1"></i> ' . get_string('nc_pdp_ajuste_enviar', 'local_chatbot') . '</button></form></div></div>';
        }

        // Validacion del PDP: cierra el Modulo 1 (documento 5, seccion 5, paso 5).
        echo '<div class="card mb-4 mt-3"><div class="card-body"><h3 class="h5">' . get_string('nc_pdp_validar_titulo', 'local_chatbot') . '</h3>';
        if ($validado) {
            echo '<div class="alert alert-success small mb-0">' . get_string('nc_pdp_validado_el', 'local_chatbot',
                userdate((int) $pdp->timevalidated)) . '</div>';
            // Encuesta breve de calidad del agente, una vez, al validar el PDP (propuesta de dashboard, seccion 6).
            if (\local_chatbot\ux::on('tableronucleo')
                    && !$DB->record_exists('local_chatbot_nucleo_encuesta', ['userid' => $USER->id, 'courseid' => $courseid])) {
                echo \local_chatbot\nucleo_form::survey($url(5)->out(false));
            }
        } else {
            echo '<p class="small text-muted">' . get_string('nc_pdp_validar_ayuda', 'local_chatbot') . '</p>';
            if ($issues) {
                echo '<ul class="small text-danger">';
                foreach ($issues as $mid => $faltan) {
                    $n = 0;
                    foreach ($activas as $i => $m) {
                        if ((int) $m->id === (int) $mid) {
                            $n = $i + 1;
                        }
                    }
                    echo '<li>' . ($n ? get_string('nc_pdp_meta_corta', 'local_chatbot', $n) . ': ' : '') . implode('; ',
                        array_map(static function($x) {
                            return get_string('nc_pdp_falta_' . $x, 'local_chatbot');
                        }, $faltan)) . '</li>';
                }
                echo '</ul>';
            }
            echo '<form method="post" action="' . $url(5)->out(false) . '">' . $oculto . '<input type="hidden" name="action" value="pdpvalidar">'
                . '<button class="btn btn-success" type="submit"' . ($issues || $generando ? ' disabled' : '') . ' onclick="return confirm('
                . s(json_encode(get_string('nc_pdp_validar_confirmar', 'local_chatbot'))) . ');">'
                . get_string('nc_pdp_validar', 'local_chatbot') . '</button></form>';
        }
        echo '</div></div>';

        // Registro de versiones.
        echo '<details class="mb-4"><summary class="fw-medium">' . get_string('nc_pdp_versiones_titulo', 'local_chatbot', count($pdp->versiones))
            . '</summary><div class="mt-2">' . \local_chatbot\nucleo_form::pdp_versions($pdp->versiones) . '</div></details>';
    }
} else if ($pestana === 6) {
    // Articulacion con los Modulos 2 y 3 (documento 5, seccion 6): acceso a los modulos, PDP vigente y propuestas de
    // actualizacion. Los resultados nuevos se revisan al abrir la pagina.
    nucleo_articulacion::scan($USER->id, $courseid);
    $pdp = nucleo_pdp::get($USER->id, $courseid);
    $dimnombre = static function(string $d): string {
        return $d . '. ' . (\local_chatbot\nucleo_instrumento::DIMENSIONES[$d] ?? '');
    };

    // 1. Acceso a los modulos.
    echo '<div class="card mb-4" style="border-left: 4px solid #20639b;"><div class="card-body"><h3 class="h5">'
        . get_string('nc_art_acceso_titulo', 'local_chatbot') . '</h3><p class="small">' . get_string('nc_art_acceso_ayuda', 'local_chatbot')
        . '</p><div class="d-flex flex-wrap gap-2">';
    foreach (['nucleom2curso' => 'nc_art_ir_m2', 'nucleom3curso' => 'nc_art_ir_m3'] as $ajuste => $rotulo) {
        $cid = (int) get_config('local_chatbot', $ajuste);
        if ($cid > 0 && $cid !== (int) SITEID && $DB->record_exists('course', ['id' => $cid])) {
            echo '<a class="btn btn-primary" href="' . (new moodle_url('/course/view.php', ['id' => $cid]))->out() . '">'
                . get_string($rotulo, 'local_chatbot') . '</a>';
        }
    }
    echo '<a class="btn btn-outline-secondary" href="' . (new moodle_url('/course/view.php', ['id' => $courseid, 'section' => 5]))->out()
        . '">' . get_string('nc_art_seccion', 'local_chatbot') . '</a></div></div></div>';

    // 2. PDP vigente.
    echo '<h3 class="h5">' . get_string('nc_art_pdp_titulo', 'local_chatbot') . '</h3>';
    $vigentes = $pdp ? nucleo_pdp::active_goals($pdp) : [];
    if ($vigentes) {
        echo '<div class="table-responsive"><table class="table table-sm table-bordered small align-top"><thead class="table-light"><tr><th>'
            . get_string('nc_pdp_col_dimension', 'local_chatbot') . '</th><th>' . get_string('nc_pdp_meta', 'local_chatbot') . '</th><th>'
            . get_string('nc_pdp_estado', 'local_chatbot') . '</th></tr></thead><tbody>';
        foreach ($vigentes as $m) {
            echo '<tr><td>' . s($dimnombre((string) $m->dimension)) . '<br><span class="text-muted">' . get_string('nc_pdp_prioridad_'
                . $m->prioridad, 'local_chatbot') . '</span></td><td>' . s((string) $m->meta) . '</td><td>' . get_string('nc_pdp_estado_'
                . $m->estado, 'local_chatbot') . '</td></tr>';
        }
        echo '</tbody></table></div>';
    } else {
        echo '<p class="small text-muted">' . get_string('nc_art_sin_metas', 'local_chatbot') . '</p>';
    }
    echo '<p><a class="btn btn-sm btn-outline-secondary" href="' . $url(5)->out() . '">' . get_string('nc_art_ir_pdp', 'local_chatbot')
        . '</a></p>';

    // 3. Propuestas de actualizacion: una a la vez, la mas antigua primero.
    $resultados = nucleo_articulacion::results($USER->id, $courseid);
    $pendientes = array_reverse(array_values(array_filter($resultados, static function($r) {
        return $r->estado === nucleo_articulacion::PENDIENTE;
    })));
    echo '<h3 class="h5 mt-4">' . get_string('nc_art_propuestas_titulo', 'local_chatbot') . '</h3>';
    if (!$pendientes) {
        echo '<p class="small text-muted">' . get_string('nc_art_sin_propuestas', 'local_chatbot') . '</p>';
    } else {
        $res = $pendientes[0];
        if (count($pendientes) > 1) {
            echo '<p class="small text-muted">' . get_string('nc_art_mas_propuestas', 'local_chatbot', count($pendientes) - 1) . '</p>';
        }
        $pag = nucleo_asistente::get_page($USER->id, $courseid, 'articulacion', (int) $res->id);
        $est = $pag ? (array) json_decode((string) $pag->estructurado, true) : [];
        $efectos = (array) ($est['efectos'] ?? []);
        $antes = '<div class="card mb-3 bg-light"><div class="card-body small"><div class="fw-bold mb-1">'
            . s(nucleo_articulacion::FUENTES[$res->fuente] ?? $res->fuente) . (trim((string) ($est['resultado']['titulo'] ?? '')) !== ''
            ? ' · ' . s($est['resultado']['titulo']) : '') . '</div><div><strong>' . get_string('nc_art_cambios', 'local_chatbot')
            . ':</strong></div><ul class="mb-0">';
        foreach ($efectos as $e) {
            $antes .= '<li>' . s(nucleo_articulacion::effect_text($e)) . '</li>';
        }
        $antes .= '</ul></div></div>';
        echo local_chatbot_nucleo_pagina($pag, 6, $antes, '', '', [], ['confirmar' => false]);
        if ($pag && $pag->generacion === nucleo_asistente::LISTO) {
            // Aceptar con lo que la persona edite, o descartar.
            $prop = (array) ($est['propuesta'] ?? []);
            echo '<form method="post" action="' . $url(6)->out(false) . '" class="card mb-3"><div class="card-body">'
                . '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="id" value="' . (int) $pag->id . '">'
                . '<h4 class="h6">' . get_string('nc_art_decidir', 'local_chatbot') . '</h4>';
            foreach ($efectos as $e) {
                $d = (string) $e['dim'];
                $k = strtolower($d);
                $conmeta = $e['tipo'] === nucleo_articulacion::NUEVA_META || $e['tipo'] === nucleo_articulacion::CONTRASTE;
                if (!$conmeta) {
                    continue;
                }
                $m = (array) ($prop['metas'][$d] ?? []);
                echo '<fieldset class="border rounded p-2 mb-2"><legend class="fs-6 fw-medium float-none w-auto px-1">' . s($dimnombre($d))
                    . '</legend>';
                if ($e['tipo'] === nucleo_articulacion::CONTRASTE) {
                    $validas = $e['metaid'] ? ['mantener', 'completar', 'reemplazar'] : ['mantener', 'nueva'];
                    echo '<label class="form-label small" for="p_' . $k . '_dec">' . get_string('nc_art_decision', 'local_chatbot')
                        . '</label><select class="form-select form-select-sm mb-2" id="p_' . $k . '_dec" name="' . $k . '_decision">';
                    foreach ($validas as $v) {
                        echo '<option value="' . $v . '"' . (($prop['fase4'][$d] ?? 'mantener') === $v ? ' selected' : '') . '>'
                            . get_string('nc_art_dec_' . $v, 'local_chatbot') . '</option>';
                    }
                    echo '</select>';
                }
                echo '<label class="form-label small" for="p_' . $k . '_meta">' . get_string('nc_pdp_meta', 'local_chatbot') . '</label>'
                    . '<textarea class="form-control form-control-sm mb-2" rows="2" id="p_' . $k . '_meta" name="' . $k . '_meta" maxlength="1000">'
                    . s((string) ($m['meta'] ?? '')) . '</textarea><div class="row g-2"><div class="col-md-8"><label class="form-label small" for="p_'
                    . $k . '_ev">' . get_string('nc_pdp_evidencia', 'local_chatbot') . '</label><input type="text" class="form-control '
                    . 'form-control-sm" id="p_' . $k . '_ev" name="' . $k . '_evidencia" maxlength="1000" value="' . s((string) ($m['evidencia']
                    ?? '')) . '"></div><div class="col-md-4"><label class="form-label small" for="p_' . $k . '_pl">'
                    . get_string('nc_pdp_plazo_meta', 'local_chatbot') . '</label><input type="text" class="form-control form-control-sm" id="p_'
                    . $k . '_pl" name="' . $k . '_plazo" maxlength="100" value="' . s((string) ($m['plazo'] ?? '')) . '"></div></div></fieldset>';
            }
            echo '<p class="small text-muted">' . get_string('nc_art_nota_sancion', 'local_chatbot') . '</p><div class="d-flex flex-wrap gap-2">'
                . '<button class="btn btn-success" type="submit" name="action" value="artaceptar">' . get_string('nc_art_aceptar', 'local_chatbot')
                . '</button><button class="btn btn-outline-danger" type="submit" name="action" value="artdescartar" onclick="return confirm('
                . s(json_encode(get_string('nc_art_descartar_confirmar', 'local_chatbot'))) . ');">'
                . get_string('nc_art_descartar', 'local_chatbot') . '</button></div></div></form>';
        }
    }

    // 4. Resultados revisados.
    $revisados = array_filter($resultados, static function($r) {
        return $r->estado !== nucleo_articulacion::PENDIENTE;
    });
    if ($revisados) {
        echo '<details class="mb-4"><summary class="fw-medium">' . get_string('nc_art_revisados_titulo', 'local_chatbot', count($revisados))
            . '</summary><div class="table-responsive mt-2"><table class="table table-sm table-bordered small"><thead class="table-light"><tr><th>'
            . get_string('nc_pdp_col_fecha', 'local_chatbot') . '</th><th>' . get_string('nc_art_col_fuente', 'local_chatbot') . '</th><th>'
            . get_string('nc_art_col_dimensiones', 'local_chatbot') . '</th><th>' . get_string('nc_pdp_estado', 'local_chatbot')
            . '</th></tr></thead><tbody>';
        foreach ($revisados as $r) {
            echo '<tr><td class="text-nowrap">' . userdate((int) $r->timemodified, get_string('strftimedatetimeshort', 'core_langconfig'))
                . '</td><td>' . s(nucleo_articulacion::FUENTES[$r->fuente] ?? $r->fuente) . '</td><td>' . s((string) $r->dimension)
                . '</td><td>' . get_string('nc_art_estado_' . $r->estado, 'local_chatbot') . '</td></tr>';
        }
        echo '</tbody></table></div></details>';
    }
} else {
    echo $OUTPUT->notification(get_string('nc_construccion', 'local_chatbot'), 'info');
}

// Pie, como al termino de cada pagina de los Modulos 2 y 3: regresar a la pestana del curso y avanzar a lo que sigue (la etapa,
// la unidad o la pestana siguiente), habilitado cuando ya esta abierto. Al tablero se entra con el boton flotante (fabnucleo).
echo '<div class="d-flex flex-wrap gap-2 mb-4 border-top pt-3"><a class="btn btn-outline-secondary" href="' . s($volver) . '">'
    . get_string('nc_regresar', 'local_chatbot') . '</a>';
$sigue = ruta_nucleo::next_screen($estado, $pestana, $unidad, $etapa);
if ($sigue && !($pestana === 5 && optional_param('meta', 0, PARAM_INT))) {
    $texto = get_string($sigue['clave'], 'local_chatbot', $sigue['a']);
    if ($sigue['abierto']) {
        echo '<a class="chatbot-backbtn chatbot-nextphase" href="' . $url($sigue['pestana'], array_filter(['unidad' => $sigue['unidad'],
            'etapa' => $sigue['etapa']]))->out(false) . '">' . s($texto) . ' <span class="chatbot-backbtn-arrow" aria-hidden="true">'
            . '&rarr;</span></a>';
    } else {
        echo '<span class="btn btn-secondary disabled" aria-disabled="true" title="' . s(get_string($sigue['bloqueo'], 'local_chatbot'))
            . '">' . s($texto) . '</span>';
    }
}
echo '</div></div>';
?>
<script>
(function() {
    var caja = document.getElementById('nucleo-generando');
    if (!caja) {
        return;
    }
    var id = caja.getAttribute('data-id');
    var url = caja.getAttribute('data-url');
    var terminar = function(datos) {
        if (datos && (datos.estado === 'listo' || datos.estado === 'error')) {
            window.location.replace(caja.getAttribute('data-volver'));
            return true;
        }
        return false;
    };
    var revisar;
    var ejecutar = function() {
        var cuerpo = new URLSearchParams();
        cuerpo.append('action', 'ejecutar');
        cuerpo.append('id', id);
        cuerpo.append('sesskey', caja.getAttribute('data-sesskey'));
        // Si el servidor corta esta llamada, la generacion sigue y la consulta de estado la recoge.
        fetch(url, {method: 'POST', credentials: 'same-origin', body: cuerpo})
            .then(function(r) { return r.json(); })
            .then(function(datos) { if (!terminar(datos)) { window.setTimeout(revisar, 4000); } })
            .catch(function() { window.setTimeout(revisar, 4000); });
    };
    revisar = function() {
        fetch(url + '&action=estado&id=' + encodeURIComponent(id), {credentials: 'same-origin'})
            .then(function(r) { return r.json(); })
            .then(function(datos) {
                if (terminar(datos)) {
                    return;
                }
                // Sigue pendiente: el pedido de ejecucion no llego (la pagina no se da por caida mientras no empiece).
                if (datos && datos.estado === 'pendiente') {
                    ejecutar();
                } else {
                    window.setTimeout(revisar, 4000);
                }
            })
            .catch(function() { window.setTimeout(revisar, 6000); });
    };
    if (caja.getAttribute('data-estado') === 'pendiente') {
        ejecutar();
    } else {
        window.setTimeout(revisar, 4000);
    }
})();
</script>
<?php
echo $OUTPUT->footer();
