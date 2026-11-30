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
 * sintesis del asistente. Las pestanas 3 a 6 llegan en las fases siguientes del plan (docs/PLAN_MODULO1_NUEVO.md).
 * Toda pagina del asistente admite: confirmar o corregir cada marca [REVISAR], pedir un ajuste y confirmarla.
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');

use local_chatbot\centro_recursos;
use local_chatbot\nucleo;
use local_chatbot\nucleo_asistente;
use local_chatbot\nucleo_diagnostico;
use local_chatbot\nucleo_form;
use local_chatbot\nucleo_perfil;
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

// --- Acciones con formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '') {
    require_sesskey();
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
    $id = optional_param('id', 0, PARAM_INT);
    $propia = $id ? $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $USER->id, 'courseid' => $courseid]) : null;
    if ($propia) {
        $vuelta = $url($pestana ?: 1, array_filter(['unidad' => $unidad, 'etapa' => optional_param('etapa', 0, PARAM_INT)]));
        if ($action === 'aceptar') {
            nucleo_asistente::save($id, $USER->id, optional_param('respuesta', null, PARAM_TEXT), true);
            $modelo = ruta_nucleo::model(ruta_nucleo::state($USER->id, $courseid));
            [, , $sp, $su] = $modelo['siguiente'];
            redirect($url((int) $sp, $su ? ['unidad' => (int) $su] : []), get_string('nc_pagina_aceptada', 'local_chatbot'), null,
                \core\output\notification::NOTIFY_SUCCESS);
        }
        if ($action === 'comentar') {
            nucleo_asistente::save($id, $USER->id, optional_param('respuesta', '', PARAM_TEXT), false);
            redirect($vuelta, get_string('nc_comentario_guardado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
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
$estado = ruta_nucleo::state($USER->id, $courseid);
if ($pestana < 1 || $pestana > 6) {
    $pestana = (int) ruta_nucleo::model($estado)['siguiente'][2];
}
if ($unidad < 0 || $unidad > nucleo::UNIDADES) {
    $unidad = 0;
}
$modelo = ruta_nucleo::model($estado + ['pestana' => $pestana, 'unidad' => $unidad]);
$PAGE->set_url($url($pestana, $unidad ? ['unidad' => $unidad] : []));

/**
 * Una pagina del asistente con lo que la persona puede hacer en ella.
 *
 * @param \stdClass|null $fila
 * @param int $pestana
 * @param string $antes HTML que la plataforma pone antes del texto del asistente (calculado por el codigo).
 * @param string $despues HTML que la plataforma pone despues del texto del asistente.
 * @param string $comentario Rotulo de la seccion editable de la persona ('' si la pagina no la lleva).
 * @param array $extra Parametros de la pantalla que se conservan (unidad, etapa).
 * @return string
 */
function local_chatbot_nucleo_pagina(?\stdClass $fila, int $pestana, string $antes = '', string $despues = '',
        string $comentario = '', array $extra = []): string {
    global $courseid;
    if (!$fila) {
        return '';
    }
    $accion = (new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => $pestana] + $extra))->out(false);
    $oculto = '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="id" value="'
        . (int) $fila->id . '"><input type="hidden" name="pestana" value="' . $pestana . '">';
    foreach ($extra as $k => $v) {
        $oculto .= '<input type="hidden" name="' . s($k) . '" value="' . (int) $v . '">';
    }
    if (in_array($fila->generacion, [nucleo_asistente::PENDIENTE, nucleo_asistente::PROCESANDO], true)) {
        return $antes . '<div class="card shadow-sm border-0 mb-4" id="nucleo-generando" role="status" data-id="' . (int) $fila->id
            . '" data-estado="' . s($fila->generacion) . '" data-url="' . s((new moodle_url('/local/chatbot/nucleo.php',
            ['courseid' => $courseid]))->out(false)) . '" data-sesskey="' . sesskey() . '" data-volver="'
            . s((new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => $pestana] + $extra
                + ['g' => time()]))->out(false))
            . '"><div class="card-body"><h5 class="mb-2"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
            . get_string('nc_generando', 'local_chatbot') . '</h5><p class="small text-muted mb-0">'
            . get_string('nc_generando_largo', 'local_chatbot') . '</p></div></div>' . $despues;
    }
    if ($fila->generacion === nucleo_asistente::ERROR || trim((string) $fila->contenido) === '') {
        return $antes . '<div class="alert alert-warning">' . get_string('nc_error_' . ($fila->error ?: 'servicio'), 'local_chatbot')
            . '<form method="post" action="' . $accion . '" class="mt-2">' . $oculto
            . '<input type="hidden" name="action" value="regenerar"><button class="btn btn-sm btn-primary" type="submit" data-espera="'
            . s(get_string('nc_generando', 'local_chatbot')) . '">' . get_string('nc_reintentar', 'local_chatbot')
            . '</button></form></div>' . $despues;
    }
    $ctx = (array) json_decode((string) $fila->contexto, true);
    $nota = '';
    foreach ((array) ($ctx['nota'] ?? []) as $par) {
        $nota .= ($nota ? ' · ' : '') . '<strong>' . s($par[0]) . ':</strong> ' . s($par[1]);
    }
    $html = $antes . '<div class="card shadow-sm border-0 mb-3" id="producto"><div class="card-body">';
    if ($nota !== '') {
        $html .= '<p class="small text-muted border-bottom pb-2 mb-3">' . get_string('nc_nota_contexto', 'local_chatbot') . ' ' . $nota . '</p>';
    }
    $html .= '<div class="nucleo-producto">' . centro_recursos::highlight_review_marks((string) $fila->contenido) . '</div>'
        . $despues . '</div></div>';

    // Marcas [REVISAR]: confirmar el dato o corregirlo.
    $marcas = centro_recursos::extract_review_marks((string) $fila->contenido);
    if ($marcas) {
        $html .= '<div class="card border-warning mb-3"><div class="card-body"><h5 class="h6">'
            . get_string('nc_marcas_titulo', 'local_chatbot', count($marcas)) . '</h5><p class="small text-muted">'
            . get_string('nc_marcas_ayuda', 'local_chatbot') . '</p>';
        foreach ($marcas as $i => $m) {
            $html .= '<form method="post" action="' . $accion . '" class="d-flex flex-wrap gap-2 align-items-center mb-2">' . $oculto
                . '<input type="hidden" name="action" value="marca"><input type="hidden" name="indice" value="' . $i . '">'
                . '<span class="badge bg-warning text-dark">' . s($m) . '</span>'
                . '<button class="btn btn-sm btn-outline-success" type="submit">' . get_string('nc_marca_confirmar', 'local_chatbot')
                . '</button><input type="text" class="form-control form-control-sm" style="max-width: 320px;" name="correccion" '
                . 'placeholder="' . s(get_string('nc_marca_correccion', 'local_chatbot')) . '" aria-label="'
                . s(get_string('nc_marca_correccion', 'local_chatbot')) . '"><button class="btn btn-sm btn-outline-primary" type="submit">'
                . get_string('nc_marca_corregir', 'local_chatbot') . '</button></form>';
        }
        $html .= '</div></div>';
    }

    // Seccion editable de la persona y confirmacion, en un solo formulario: lo escrito no se pierde al confirmar.
    $aceptada = $fila->estado === nucleo::ACEPTADO;
    if ($comentario !== '' || !$aceptada) {
        $html .= '<form method="post" action="' . $accion . '" class="mb-3">' . $oculto;
        if ($comentario !== '') {
            $html .= '<label class="form-label fw-medium" for="nucleo-respuesta">' . s($comentario) . '</label>'
                . '<textarea class="form-control mb-2" rows="5" id="nucleo-respuesta" name="respuesta" maxlength="4000">'
                . s((string) $fila->respuesta) . '</textarea>';
        }
        $html .= '<div class="d-flex flex-wrap gap-2">';
        if ($comentario !== '') {
            $html .= '<button class="btn btn-outline-secondary" type="submit" name="action" value="comentar">'
                . get_string('nc_comentario_guardar', 'local_chatbot') . '</button>';
        }
        if (!$aceptada) {
            $html .= '<button class="btn btn-success" type="submit" name="action" value="aceptar">'
                . get_string('nc_confirmar_avanzar', 'local_chatbot') . '</button>';
        }
        $html .= '</div></form>';
    }
    if ($aceptada) {
        $html .= '<div class="alert alert-success small">' . get_string('nc_pagina_confirmada', 'local_chatbot', userdate((int) $fila->timeaccepted))
            . '</div>';
    }

    // Formulario de ajustes.
    $html .= '<details class="mb-4"><summary class="fw-medium">' . get_string('nc_ajustes_titulo', 'local_chatbot') . '</summary>'
        . '<form method="post" action="' . $accion . '" class="mt-2">' . $oculto . '<input type="hidden" name="action" value="ajustar">'
        . '<p class="small text-muted">' . get_string('nc_ajustes_ayuda', 'local_chatbot') . '</p>'
        . '<textarea class="form-control mb-2" rows="3" name="ajustes" maxlength="4000" aria-label="'
        . s(get_string('nc_ajustes_titulo', 'local_chatbot')) . '"></textarea><button class="btn btn-sm btn-primary" type="submit" data-espera="'
        . s(get_string('nc_generando', 'local_chatbot')) . '">' . get_string('nc_ajustes_enviar', 'local_chatbot') . '</button></form></details>';
    return $html;
}

echo $OUTPUT->header();
$volver = (new moodle_url('/course/view.php', ['id' => $courseid]))->out();
echo '<div class="chatbot-backtocourse"><a class="chatbot-backbtn" href="' . $volver . '">'
    . '<span class="chatbot-backbtn-arrow" aria-hidden="true">←</span>' . get_string('back_to_course_clear', 'local_chatbot')
    . '</a></div>';
echo ruta_nucleo::render_model($courseid, $modelo);
echo $OUTPUT->heading(get_string('nc_tab' . $pestana, 'local_chatbot'), 2);
echo '<style>.nucleo-falta{border-left:4px solid #d63333 !important;padding-left:8px;background:#fff5f5;}</style>';

if ($modelo['pasos'][$pestana]['locked']) {
    echo $OUTPUT->notification(get_string('nc_locked', 'local_chatbot', ruta_nucleo::next_text($modelo['siguiente'])), 'warning');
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
    // Las cuatro unidades, con su estado; una unidad abierta se trabaja por etapas (Arquitectura, seccion 5.2).
    echo '<div class="list-group mb-3">';
    foreach ($modelo['unidades'] as $u => $x) {
        $txt = $x['done'] ? get_string('nc_unit_done', 'local_chatbot')
            : ($x['locked'] ? get_string('nc_unit_locked', 'local_chatbot') : get_string('nc_unit_open', 'local_chatbot'));
        $rotulo = get_string('nc_unit', 'local_chatbot', $u) . ' · ' . s(get_string('nc_unit' . $u . '_name', 'local_chatbot'))
            . ' <span class="badge ' . ($x['done'] ? 'bg-success' : 'bg-secondary') . ' ms-2">' . s($txt) . '</span>';
        echo $x['locked'] ? '<span class="list-group-item text-muted">' . $rotulo . '</span>'
            : '<a class="list-group-item list-group-item-action' . ($u === $unidad ? ' active' : '') . '" href="'
                . $url(3, ['unidad' => $u])->out() . '">' . $rotulo . '</a>';
    }
    echo '</div>';
    if ($unidad < 1) {
        echo $OUTPUT->notification(get_string('nc_elegir_unidad', 'local_chatbot'), 'info');
    } else if ($modelo['unidades'][$unidad]['locked']) {
        echo $OUTPUT->notification(get_string('nc_unit_locked', 'local_chatbot'), 'warning');
    } else {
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
        // Las cuatro etapas de la unidad.
        echo '<ul class="nav nav-pills flex-wrap gap-1 mb-3">';
        foreach (nucleo::ETAPAS as $k => $clave) {
            $hecha = in_array($k, $aceptadas, true);
            $abierta = $k === 4 ? ($hecha || in_array(3, $aceptadas, true)) : ($hecha || nucleo_asistente::stage_open($estado, $unidad, $k));
            $rotulo = ($hecha ? '✓ ' : ($abierta ? '' : '🔒 ')) . $k . '. ' . get_string('nc_stage' . $k, 'local_chatbot');
            echo '<li class="nav-item">' . ($abierta ? '<a class="nav-link' . ($k === $etapa ? ' active' : '') . '" href="'
                . $url(3, ['unidad' => $unidad, 'etapa' => $k])->out() . '">' . $rotulo . '</a>'
                : '<span class="nav-link disabled">' . $rotulo . '</span>') . '</li>';
        }
        echo '</ul>';
        // Encabezado de la pagina (formato comun): unidad, etapa, aprendizaje esperado y criterios, fijos.
        $info = \local_chatbot\nucleo_unidades::UNIDADES[$unidad];
        $encabezado = '<div class="card mb-3" style="border-left: 4px solid #20639b;"><div class="card-body small">'
            . '<div class="fw-bold mb-1">' . get_string('nc_unit', 'local_chatbot', $unidad) . ' · ' . s($info['nombre']) . ' — '
            . get_string('nc_etapa_n', 'local_chatbot', (object) ['n' => $etapa, 'nombre' => get_string('nc_stage' . $etapa, 'local_chatbot')])
            . '</div><div><strong>' . get_string('nc_ae', 'local_chatbot') . ':</strong> ' . s($info['ae']) . '</div><div class="mt-1"><strong>'
            . get_string('nc_criterios', 'local_chatbot') . ':</strong></div><ul class="mb-0">';
        foreach ($info['criterios'] as $codigo => $texto) {
            $encabezado .= '<li>' . s($codigo . ' ' . $texto) . '</li>';
        }
        $encabezado .= '</ul></div></div>';
        $extra = ['unidad' => $unidad, 'etapa' => $etapa];
        if ($etapa === 4) {
            echo $encabezado . $OUTPUT->notification(get_string('nc_quiz_proximamente', 'local_chatbot'), 'info');
        } else if (!nucleo_asistente::stage_open($estado, $unidad, $etapa)) {
            echo $encabezado . $OUTPUT->notification(get_string('nc_etapa_previa', 'local_chatbot'), 'warning');
        } else {
            $tipo = nucleo::stage_type($unidad, $etapa);
            $fila = nucleo_asistente::get_page($USER->id, $courseid, $tipo);
            if (!$fila) {
                nucleo_asistente::request($USER->id, $courseid, $tipo);
                $fila = nucleo_asistente::get_page($USER->id, $courseid, $tipo);
            }
            $avisos = (array) (((array) json_decode((string) ($fila->contexto ?? ''), true))['avisos'] ?? []);
            if ($avisos && $fila->generacion === nucleo_asistente::LISTO) {
                $encabezado .= '<div class="alert alert-info small"><strong>' . get_string('nc_avisos_titulo', 'local_chatbot') . '</strong><ul class="mb-0">';
                foreach ($avisos as $a) {
                    $encabezado .= '<li>' . get_string('nc_aviso_' . $a, 'local_chatbot') . '</li>';
                }
                $encabezado .= '</ul></div>';
            }
            $comentario = $etapa === 2 ? get_string('nc_mi_analisis', 'local_chatbot') : '';
            $analisis = '';
            if ($etapa === 3) {
                $caso = nucleo_asistente::get_page($USER->id, $courseid, nucleo::stage_type($unidad, 2));
                $analisis = $caso ? trim((string) $caso->respuesta) : '';
                // La propuesta responde un caso: si el caso cambio despues, se avisa y se ofrece generarla de nuevo.
                $base = (string) (((array) json_decode((string) $fila->contexto, true))['base'] ?? '');
                if ($caso && $fila->generacion === nucleo_asistente::LISTO && $base !== '' && $base !== sha1((string) $caso->contenido)) {
                    $encabezado .= '<div class="alert alert-info small"><form method="post" action="' . $url(3, $extra)->out(false)
                        . '" class="d-inline"><input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="id" value="'
                        . (int) $fila->id . '"><input type="hidden" name="action" value="regenerar"><input type="hidden" name="unidad" value="'
                        . $unidad . '"><input type="hidden" name="etapa" value="3">' . get_string('nc_caso_cambio', 'local_chatbot')
                        . ' <button class="btn btn-sm btn-outline-primary ms-1" type="submit">' . get_string('nc_regenerar', 'local_chatbot')
                        . '</button></form></div>';
                }
            }
            if ($analisis !== '') {
                // La propuesta al lado del analisis de la persona, para que los compare (documento 2.9, seccion 4.2).
                echo $encabezado . '<div class="row"><div class="col-lg-4"><div class="card mb-3 bg-light"><div class="card-body">'
                    . '<h3 class="h6">' . get_string('nc_su_analisis', 'local_chatbot') . '</h3><div class="small" style="white-space: pre-wrap;">'
                    . s($analisis) . '</div></div></div></div><div class="col-lg-8">'
                    . local_chatbot_nucleo_pagina($fila, 3, '', '', '', $extra) . '</div></div>';
            } else {
                echo local_chatbot_nucleo_pagina($fila, 3, $encabezado, '', $comentario, $extra);
            }
        }
    }
} else {
    echo $OUTPUT->notification(get_string('nc_construccion', 'local_chatbot'), 'info');
}

echo '<div class="mt-4"><a class="chatbot-backbtn mb-4 me-2" href="' . $volver . '">'
    . '<span class="chatbot-backbtn-arrow" aria-hidden="true">←</span>' . get_string('back_to_course_clear', 'local_chatbot')
    . '</a></div>';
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
    var revisar = function() {
        fetch(url + '&action=estado&id=' + encodeURIComponent(id), {credentials: 'same-origin'})
            .then(function(r) { return r.json(); })
            .then(function(datos) { if (!terminar(datos)) { window.setTimeout(revisar, 4000); } })
            .catch(function() { window.setTimeout(revisar, 6000); });
    };
    if (caja.getAttribute('data-estado') === 'pendiente') {
        var cuerpo = new URLSearchParams();
        cuerpo.append('action', 'ejecutar');
        cuerpo.append('id', id);
        cuerpo.append('sesskey', caja.getAttribute('data-sesskey'));
        // Si el servidor corta esta llamada, la generacion sigue y la consulta de estado la recoge.
        fetch(url, {method: 'POST', credentials: 'same-origin', body: cuerpo})
            .then(function(r) { return r.json(); })
            .then(function(datos) { if (!terminar(datos)) { window.setTimeout(revisar, 4000); } })
            .catch(function() { window.setTimeout(revisar, 4000); });
    } else {
        window.setTimeout(revisar, 4000);
    }
})();
</script>
<?php
echo $OUTPUT->footer();
