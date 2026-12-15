<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Modulo 0 «Calidad de la plataforma: estudio comparado y vista 4 del dashboard»: pagina de las pestanas del estudio.
 *
 * m0.php?courseid=ID[&pestana=N][&sec=S][&susdatos=1]. Solo funciona en los cursos de «m0cursos» con el interruptor «modulo0»
 * encendido. Pestana 1 (ingreso al estudio): presentacion, consentimiento del estudio, uso de IA en el estudio (control) o
 * declaracion de la plataforma (prueba), «Sus datos» y ficha de perfil. Pestana 2 (linea base): ficha ex ante, una seccion por
 * pagina. Pestana 3 (grupo de control): fichas durante y ex post. Cada ficha enviada la verifica el asistente (tarea 1) mientras
 * la persona espera; si la devuelve, se reabren solo los campos senalados con su motivo. Sin consentimiento no se registran
 * datos (0.1 §3.3). Ninguna pagina realimenta la practica de la persona.
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');

use local_chatbot\m0;
use local_chatbot\m0_cola;
use local_chatbot\m0_consent;
use local_chatbot\m0_envio;
use local_chatbot\m0_ficha;
use local_chatbot\m0_fichas;
use local_chatbot\m0_form;
use local_chatbot\m0_textos;
use local_chatbot\m0_textos_010;

$courseid = required_param('courseid', PARAM_INT);
if ((int) $courseid === (int) SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/chatbot:use', $context);

$pestana = optional_param('pestana', 1, PARAM_INT);
$pestana = in_array($pestana, [1, 2, 3], true) ? $pestana : 1;
$url = static function(int $p, array $mas = []) use ($courseid): moodle_url {
    return new moodle_url('/local/chatbot/m0.php', ['courseid' => $courseid, 'pestana' => $p] + $mas);
};
$PAGE->set_url($url($pestana));
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('m0_title', 'local_chatbot'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->requires->js(new moodle_url('/local/chatbot/js/espera.js'), true);

if (!m0::active($courseid)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('m0_disabled', 'local_chatbot'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$piloto = m0::pilot($courseid);
$grupo = m0::group($USER->id, $courseid);
$part = $piloto && $grupo ? m0::participant($piloto, $USER->id, $grupo, false) : null;
$equipo = has_capability('moodle/grade:viewall', $context);
$action = optional_param('action', '', PARAM_ALPHA);

// --- Llamadas de la propia pagina mientras el asistente verifica una ficha ---
if ($action === 'ejecutar' || $action === 'estado') {
    $id = required_param('id', PARAM_INT);
    $ll = $part ? $DB->get_record('local_chatbot_m0_llamada', ['id' => $id, 'partid' => $part->id]) : null;
    $estado = m0_cola::ERROR;
    if ($ll) {
        if ($action === 'ejecutar') {
            require_sesskey();
            \core\session\manager::write_close();
            ignore_user_abort(true);
            core_php_time_limit::raise(m0_cola::MAX_SEGUNDOS * m0_cola::INTENTOS + 60);
            $estado = m0_cola::run($id);
        } else {
            $estado = (string) $DB->get_field('local_chatbot_m0_llamada', 'estado', ['id' => $id]);
        }
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['estado' => $estado]);
    exit;
}

$valores = m0_textos::values() + ['expira' => format_time((int) (get_config('tool_dataprivacy', 'privacyrequestexpiry')
    ?: WEEKSECS))];
$modalidad = $piloto ? (string) $piloto->modalidad : 'caso_simulado';
$consentido = $part && m0_consent::all_current($USER->id, (string) $grupo);
$perfil = $part ? m0_envio::get((int) $part->id, m0_fichas::PERFIL) : null;
$exante = $part ? m0_envio::get((int) $part->id, m0_fichas::EXANTE) : null;
$durante = $part ? m0_envio::get((int) $part->id, m0_fichas::DURANTE) : null;
$expost = $part ? m0_envio::get((int) $part->id, m0_fichas::EXPOST) : null;
$envios = [m0_fichas::PERFIL => $perfil, m0_fichas::EXANTE => $exante, m0_fichas::DURANTE => $durante,
    m0_fichas::EXPOST => $expost];
$estados = array_map(static function($e) {
    return $e ? (string) $e->estado : '';
}, $envios);
// Calendario del curso (solo con cursos en ejecucion): campos de perfil que marca la integracion (0.8 §4).
$habilitadas = ['durante' => m0::profile_field((int) $USER->id, 'durante') === '1',
    'expost' => m0::profile_field((int) $USER->id, 'expost') === '1'];
$perfilenviado = $perfil && $perfil->estado !== m0::BORRADOR;
$hoy = date('Y-m-d');

// --- Acciones con formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '') {
    require_sesskey();
    if (!$piloto || !$grupo || !m0::group_in_composition($grupo, (string) $piloto->composicion)) {
        redirect($url(1));
    }
    // Aceptacion de un texto, en el orden de su grupo (3.3 §1). El participante (codigo seudonimo) nace con el primer
    // consentimiento: antes no se registra ningun dato.
    if ($action === 'aceptar') {
        $texto = required_param('texto', PARAM_ALPHANUMEXT);
        $siguiente = null;
        foreach (m0_textos::required($grupo) as $t) {
            if (!m0_consent::current($USER->id, $t)) {
                $siguiente = $t;
                break;
            }
        }
        if ($texto !== $siguiente || !optional_param('acepto', 0, PARAM_BOOL)) {
            redirect($url(1), get_string('m0_marque_casilla', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
        }
        m0_consent::accept($USER->id, $courseid, $texto);
        m0::participant($piloto, $USER->id, $grupo, true);
        if ($texto === m0_textos::PLATAFORMA) {
            // Traspaso al Nucleo de la aceptacion de la declaracion de la plataforma (0.8 §9).
            m0::transfer_to_nucleo((int) $USER->id);
        }
        redirect($url(1), get_string('m0_aceptado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    if (!$part || !$consentido) {
        redirect($url(1), get_string('m0_sin_consentimiento', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
    }
    // Ficha de perfil: borrador, envio y, despues de aceptada, actualizaciones fechadas (0.4 §3).
    if ($action === 'perfilguardar' || $action === 'perfilenviar') {
        $def = m0_fichas::perfil($grupo, $modalidad);
        $datos = m0_ficha::clean($def, m0_form::read_post($def, array_keys($def)));
        if ($perfil && in_array($perfil->estado, [m0::ACEPTADA, m0::ENVIADA], true)) {
            if (m0_ficha::missing($def, $datos)) {
                redirect($url(1, ['editarperfil' => 1]), get_string('m0_incompleta', 'local_chatbot'), null,
                    \core\output\notification::NOTIFY_WARNING);
            }
            m0_envio::update_profile($perfil, $datos);
            redirect($url(1), get_string('m0_perfil_actualizado', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        $envio = m0_envio::save_draft($part, m0_fichas::PERFIL, $modalidad, $datos);
        if ($action === 'perfilguardar' || !$envio) {
            redirect($url(1), get_string('m0_borrador', 'local_chatbot'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        if (m0_ficha::missing($def, $envio->data, $hoy)) {
            redirect($url(1), get_string('m0_incompleta', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
        }
        m0_envio::submit($envio);
        redirect($url(1));
    }
    // Fichas del estudio (ex ante en la pestana 2; durante y ex post en la 3, grupo de control): una seccion por pagina; el
    // envio se confirma en la ultima.
    if ($action === 'fichaguardar' || $action === 'fichaenviar') {
        $ficha = optional_param('ficha', m0_fichas::EXANTE, PARAM_ALPHAEXT);
        if (!in_array($ficha, [m0_fichas::EXANTE, m0_fichas::DURANTE, m0_fichas::EXPOST], true)
                || !m0::form_open($ficha, $grupo, $modalidad, $estados, $habilitadas)) {
            redirect($url(1));
        }
        $pf = $ficha === m0_fichas::EXANTE ? 2 : 3;
        $ir = static function(array $mas = []) use ($url, $pf, $ficha): moodle_url {
            return $url($pf, ['ficha' => $ficha] + $mas);
        };
        $def = m0_fichas::get($ficha, $grupo, $modalidad);
        $actual = $envios[$ficha];
        $sec = optional_param('sec', 1, PARAM_INT);
        $sec = isset($def[$sec]) ? $sec : 1;
        $previos = $actual ? $actual->data : [];
        $datos = m0_ficha::clean($def, array_merge($previos, m0_form::read_post($def, [$sec])));
        if ($ficha === m0_fichas::EXANTE) {
            $precarga = (array) (($actual ? $actual->origenes : [])['_valores'] ?? []);
            if ($sec === 1 && ($datos['a_mismo'] ?? '') === 'si') {
                // Mismo curso del perfil: se completan los datos coincidentes, que la persona confirma o corrige (0.4 §4, A).
                $fuente = m0_envio::current_profile($perfil);
                foreach (m0_fichas::exante_preload($fuente) as $id => $v) {
                    if (!m0_ficha::answered($datos[$id] ?? '')) {
                        $datos[$id] = $v;
                        $precarga[$id] = $v;
                    }
                }
            }
        } else {
            // Durante desde la ex ante; ex post desde la durante (0.4 §5 y §6).
            $fuente = $ficha === m0_fichas::DURANTE ? ($exante ? $exante->data : []) : ($durante ? $durante->data : []);
            $precarga = m0_fichas::preload($def, $fuente);
        }
        $envio = m0_envio::save_draft($part, $ficha, $modalidad, $datos, ['_valores' => $precarga]);
        if (!$envio) {
            redirect($ir());
        }
        if ($action === 'fichaguardar') {
            $irsec = optional_param('ir', $sec, PARAM_INT);
            redirect($ir(['sec' => isset($def[$irsec]) ? $irsec : $sec]), get_string('m0_borrador', 'local_chatbot'), null,
                \core\output\notification::NOTIFY_SUCCESS);
        }
        $faltan = m0_ficha::missing($def, $envio->data, $hoy);
        if ($faltan) {
            $campos = m0_ficha::fields($def);
            $primero = preg_replace('/(_otro|\..*)$/', '', $faltan[0]);
            redirect($ir(['sec' => (int) ($campos[$primero]['seccion'] ?? 1), 'faltan' => 1]),
                get_string('m0_incompleta', 'local_chatbot'), null, \core\output\notification::NOTIFY_WARNING);
        }
        if (!optional_param('confirmo', 0, PARAM_BOOL)) {
            redirect($ir(['sec' => max(array_keys($def))]), get_string('m0_confirme', 'local_chatbot'), null,
                \core\output\notification::NOTIFY_WARNING);
        }
        // Origen de cada dato precargado: la persona lo confirmo tal cual o lo cambio (0.4 §8).
        $origenes = m0_ficha::origins($precarga, $envio->data);
        $DB->set_field('local_chatbot_m0_envio', 'origen', json_encode($origenes + ['_valores' => $precarga],
            JSON_UNESCAPED_UNICODE), ['id' => $envio->id]);
        m0_envio::submit(m0_envio::get((int) $part->id, $ficha));
        redirect($ir());
    }
    redirect($url($pestana));
}

/**
 * Caja de espera mientras el asistente verifica una ficha (la pagina ejecuta la llamada y se recarga al terminar).
 *
 * @param \stdClass $envio
 * @param moodle_url $volver
 * @return string
 */
function local_chatbot_m0_espera(\stdClass $envio, moodle_url $volver): string {
    $ll = m0_cola::latest_verification((int) $envio->id);
    if (!$ll) {
        return '';
    }
    if ($ll->estado === m0_cola::ERROR) {
        return '<div class="alert alert-info">' . get_string('m0_verificacion_pendiente', 'local_chatbot') . '</div>';
    }
    $accion = new moodle_url('/local/chatbot/m0.php', ['courseid' => $volver->get_param('courseid')]);
    return '<div class="alert alert-info d-flex align-items-center gap-2" id="m0-verificando" data-id="' . (int) $ll->id
        . '" data-estado="' . s($ll->estado) . '" data-url="' . s($accion->out(false)) . '" data-sesskey="' . sesskey()
        . '" data-volver="' . s($volver->out(false)) . '"><span class="spinner-border spinner-border-sm" role="status" '
        . 'aria-hidden="true"></span><span>' . get_string('m0_verificando', 'local_chatbot') . '</span></div>';
}

/**
 * Una ficha del estudio, una seccion por pagina: formulario mientras es borrador o devuelta (solo los campos devueltos), y
 * consulta despues del envio (0.4 §1). Sirve a la ex ante (pestana 2) y a la durante y la ex post (pestana 3).
 *
 * @param string $ficha
 * @param array $def
 * @param \stdClass|null $envio
 * @param int $pestana
 * @param callable $url fn(int $pestana, array $mas): moodle_url.
 * @param array $valores Datos institucionales de los textos.
 * @param string $grupo
 * @param string $hoy
 * @param array $precarga id => valor propuesto (se muestra en los campos aun vacios, con su marca).
 * @return string
 */
function local_chatbot_m0_ficha(string $ficha, array $def, ?\stdClass $envio, int $pestana, callable $url, array $valores,
        string $grupo, string $hoy, array $precarga): string {
    $estado = $envio ? (string) $envio->estado : m0::BORRADOR;
    $datos = $envio ? $envio->data : [];
    $html = '';
    if ($estado === m0::ENVIADA) {
        $html .= local_chatbot_m0_espera($envio, $url($pestana, ['ficha' => $ficha]));
    }
    if (in_array($estado, [m0::ENVIADA, m0::ACEPTADA], true)) {
        if ($estado === m0::ACEPTADA) {
            $html .= '<p class="small text-success">' . get_string('m0_aceptada_ficha', 'local_chatbot') . '</p>';
        }
        foreach ($def as $s) {
            $html .= '<h5 class="h6 mt-3">' . s($s['titulo']) . '</h5>' . m0_form::section($s, $datos, static function() {
                return false;
            });
        }
        return $html;
    }
    $devueltos = [];
    foreach ($estado === m0::DEVUELTA ? (array) $envio->devueltosdata : [] as $dv) {
        $devueltos[(string) $dv['id']] = $dv;
    }
    $campos = m0_ficha::fields($def);
    $sec = optional_param('sec', 0, PARAM_INT);
    if (!isset($def[$sec])) {
        $sec = 1;
        foreach ($devueltos as $id => $dv) {
            $sec = (int) ($campos[$id]['seccion'] ?? 1);
            break;
        }
    }
    if ($devueltos) {
        $html .= '<div class="alert alert-warning">' . get_string('m0_devuelta', 'local_chatbot') . '</div>';
    } else if ($sec === 1 && !$envio) {
        $html .= '<div class="card mb-3"><div class="card-body small">' . m0_textos_010::html(
            m0_textos_010::instructions($ficha, $grupo), $valores) . '</div></div>';
    }
    // Lo precargado llena los campos aun vacios; la persona lo confirma o lo corrige.
    $vista = $datos;
    if ($estado === m0::BORRADOR) {
        foreach ($precarga as $id => $v) {
            if (!m0_ficha::answered($vista[$id] ?? '')) {
                $vista[$id] = $v;
            }
        }
    }
    $html .= m0_form::chips($def, m0_ficha::progress($def, $datos), $sec, static function(int $n) use ($url, $pestana, $ficha): string {
        return $url($pestana, ['ficha' => $ficha, 'sec' => $n])->out(false);
    });
    $editable = static function(string $id) use ($estado, $devueltos): bool {
        return m0_ficha::editable($id, $estado, array_keys($devueltos));
    };
    $faltan = optional_param('faltan', 0, PARAM_BOOL) ? m0_ficha::missing($def, $datos, $hoy) : [];
    $html .= '<form method="post" action="' . $url($pestana, [])->out(false) . '" id="m0-ficha"><input type="hidden" name="sesskey" '
        . 'value="' . sesskey() . '"><input type="hidden" name="sec" value="' . $sec . '"><input type="hidden" name="ficha" value="'
        . s($ficha) . '">';
    $html .= '<h5 class="mt-2">' . s($def[$sec]['titulo']) . '</h5>' . m0_form::section($def[$sec], $vista, $editable, $devueltos,
        $faltan, $precarga);
    $ultima = $sec === max(array_keys($def));
    if ($ultima) {
        $html .= '<div class="form-check my-3"><input class="form-check-input" type="checkbox" name="confirmo" value="1" '
            . 'id="m0-confirmo"><label class="form-check-label fw-medium" for="m0-confirmo">' . s(m0_fichas::CONFIRMACION)
            . '</label></div>';
    }
    $html .= '<div class="d-flex flex-wrap gap-2 mb-4">';
    if ($sec > 1) {
        $html .= '<button class="btn btn-outline-secondary" type="submit" name="action" value="fichaguardar" onclick="this.form.ir.value='
            . ($sec - 1) . '">' . get_string('m0_anterior', 'local_chatbot') . '</button>';
    }
    $html .= '<input type="hidden" name="ir" value="' . ($ultima ? $sec : $sec + 1) . '">';
    $html .= '<button class="btn btn-outline-primary" type="submit" name="action" value="fichaguardar">'
        . get_string($ultima ? 'm0_guardar_borrador' : 'm0_guardar_seguir', 'local_chatbot') . '</button>';
    if ($ultima) {
        $html .= '<button class="btn btn-primary" type="submit" name="action" value="fichaenviar" data-espera="'
            . s(get_string('m0_enviando', 'local_chatbot')) . '" onclick="return confirm('
            . s(json_encode(get_string('m0_confirmar_envio', 'local_chatbot'))) . ');">' . get_string('m0_enviar', 'local_chatbot')
            . '</button>';
    }
    return $html . '</div></form>' . m0_form::script();
}

/**
 * Estado de una ficha, como lo ve la persona.
 *
 * @param \stdClass|null $envio
 * @return string
 */
function local_chatbot_m0_badge(?\stdClass $envio): string {
    $estado = $envio ? (string) $envio->estado : 'pendiente';
    $clase = ['pendiente' => 'secondary', m0::BORRADOR => 'secondary', m0::ENVIADA => 'info', m0::DEVUELTA => 'warning',
        m0::ACEPTADA => 'success'][$estado] ?? 'secondary';
    return '<span class="badge text-bg-' . $clase . '">' . get_string('m0_estado_' . $estado, 'local_chatbot') . '</span>';
}

echo $OUTPUT->header();
echo '<style>.m0-falta{border-left:4px solid #d63333 !important;padding-left:8px;background:#fff5f5;}</style>';
echo '<div class="container-fluid" style="max-width: 980px;">';
echo '<h3 class="mb-1">' . get_string('m0_tab' . $pestana, 'local_chatbot') . '</h3><p class="text-muted mb-3">'
    . get_string('m0_subtitle' . $pestana, 'local_chatbot') . '</p>';

// «Sus datos: como gestionarlos» como pagina propia (enlace fijo de la seccion general, 3.3 §5.1).
if (optional_param('susdatos', 0, PARAM_BOOL)) {
    $grupos = $grupo ? [$grupo] : ($equipo ? [m0::CONTROL, m0::PRUEBA] : []);
    foreach ($grupos as $g) {
        if (count($grupos) > 1) {
            echo '<p class="badge text-bg-light">' . get_string('m0_grupo_' . $g, 'local_chatbot') . '</p>';
        }
        echo '<div class="card mb-4"><div class="card-body">' . m0_textos_010::html(m0_textos_010::your_data($g), $valores)
            . '</div></div>';
    }
    echo '<p><a class="btn btn-outline-secondary" href="' . $url(1)->out(false) . '">' . get_string('m0_volver', 'local_chatbot')
        . '</a></p></div>';
    echo $OUTPUT->footer();
    exit;
}

// --- Vista del equipo y de la administracion: el estado del piloto, sin valoraciones (0.1 §8) ---
if (!$grupo && $equipo) {
    if (!$piloto) {
        echo $OUTPUT->notification(get_string('m0_sin_piloto', 'local_chatbot'), 'warning');
    } else {
        echo '<p><a class="btn btn-primary" href="' . (new moodle_url('/local/chatbot/m0_seguimiento.php', ['courseid' => $courseid]))
            ->out(false) . '">' . get_string('m0_seg_titulo', 'local_chatbot') . '</a></p>';
        echo '<p class="small">' . get_string('m0_piloto_resumen', 'local_chatbot', (object) ['codigo' => s($piloto->codigo),
            'modalidad' => get_string('m0_modalidad_' . $piloto->modalidad, 'local_chatbot'),
            'composicion' => get_string('m0_composicion_' . $piloto->composicion, 'local_chatbot')]) . '</p>';
        $faltan = m0_textos::missing_data(m0_textos::values());
        if ($faltan && is_siteadmin()) {
            echo $OUTPUT->notification(get_string('m0_datos_faltan', 'local_chatbot', implode(', ', $faltan)), 'warning');
        }
        $filas = $DB->get_records('local_chatbot_m0_part', ['pilotoid' => $piloto->id], 'grupo, codigo');
        $envios = [];
        foreach ($filas ? $DB->get_records_list('local_chatbot_m0_envio', 'partid', array_keys($filas)) : [] as $e) {
            $envios[(int) $e->partid][(string) $e->ficha] = $e;
        }
        $errores = $DB->count_records('local_chatbot_m0_llamada', ['estado' => m0_cola::ERROR]);
        if ($errores) {
            echo $OUTPUT->notification(get_string('m0_llamadas_error', 'local_chatbot', $errores), 'warning');
        }
        echo '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>' . get_string('m0_codigo', 'local_chatbot')
            . '</th><th>' . get_string('m0_grupo', 'local_chatbot') . '</th><th>' . get_string('m0_ficha_perfil', 'local_chatbot')
            . '</th><th>' . get_string('m0_ficha_ex_ante', 'local_chatbot') . '</th><th>' . get_string('m0_ultima_actividad', 'local_chatbot')
            . '</th></tr></thead><tbody>';
        foreach ($filas as $p) {
            $ultima = max((int) $p->timemodified, (int) max(array_map(static function($e) {
                return (int) $e->timemodified;
            }, $envios[(int) $p->id] ?? [(object) ['timemodified' => 0]])));
            echo '<tr><td>' . s($p->codigo) . ((int) $p->prueba ? ' <span class="badge text-bg-light">'
                . get_string('m0_cuenta_prueba', 'local_chatbot') . '</span>' : '') . '</td><td>'
                . get_string('m0_grupo_' . $p->grupo, 'local_chatbot') . '</td><td>'
                . local_chatbot_m0_badge($envios[(int) $p->id][m0_fichas::PERFIL] ?? null) . '</td><td>'
                . local_chatbot_m0_badge($envios[(int) $p->id][m0_fichas::EXANTE] ?? null) . '</td><td>'
                . get_string('m0_dias', 'local_chatbot', (int) floor((time() - $ultima) / DAYSECS)) . '</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<p class="small text-muted">' . get_string('m0_equipo_nota', 'local_chatbot') . '</p>';
    }
    echo '<p><a href="' . $url(1, ['susdatos' => 1])->out(false) . '">' . get_string('m0_susdatos_ver', 'local_chatbot') . '</a></p>';
    echo '</div>';
    echo $OUTPUT->footer();
    exit;
}

if (!$piloto || !$grupo || !m0::group_in_composition($grupo, (string) $piloto->composicion)) {
    echo $OUTPUT->notification(get_string(!$piloto ? 'm0_sin_piloto_persona' : 'm0_sin_grupo', 'local_chatbot'), 'info');
    echo '</div>';
    echo $OUTPUT->footer();
    exit;
}

// Barra de las pestanas: la 2 se abre con el consentimiento y el perfil enviados; la 3 es solo del grupo de control.
$pestanas = [1 => true, 2 => $consentido && $perfilenviado];
if ($grupo === m0::CONTROL) {
    $pestanas[3] = $consentido && $exante && $exante->estado !== m0::BORRADOR;
}
echo '<ol class="chatbot-diseno-etapas list-unstyled d-flex flex-wrap gap-2 mb-4" aria-label="'
    . s(get_string('m0_title', 'local_chatbot')) . '">';
foreach ($pestanas as $n => $abierta) {
    $clase = $n === $pestana ? 'actual' : ($abierta ? 'abierta' : 'cerrada');
    $texto = s(get_string('m0_tab' . $n, 'local_chatbot'));
    echo '<li class="chatbot-diseno-etapa chatbot-diseno-' . $clase . '">' . ($abierta && $n !== $pestana
        ? '<a href="' . $url($n)->out(false) . '">' . $texto . '</a>' : '<span' . ($n === $pestana ? ' aria-current="step"' : '')
        . '>' . $texto . '</span>') . '</li>';
}
echo '</ol>';

if (empty($pestanas[$pestana])) {
    echo '<div class="alert alert-info">' . get_string(isset($pestanas[$pestana]) ? 'm0_pestana_cerrada' . $pestana
        : 'm0_pestana_no', 'local_chatbot') . '<div class="mt-2"><a class="chatbot-gatebtn" href="' . $url(1)->out(false) . '">'
        . get_string('m0_ir_ingreso', 'local_chatbot') . '</a></div></div>';
} else if ($pestana === 1) {
    // Presentacion (plegada una vez aceptados los textos).
    echo '<details class="card mb-3"' . ($consentido ? '' : ' open') . '><summary class="card-header fw-medium">'
        . get_string('m0_presentacion', 'local_chatbot') . '</summary><div class="card-body">'
        . m0_textos_010::html(m0_textos_010::PRESENTACION, $valores) . '</div></details>';
    // Textos que se aceptan, en orden: se muestra el primero que falta.
    $siguiente = null;
    foreach (m0_textos::required($grupo) as $t) {
        if (!m0_consent::current($USER->id, $t)) {
            $siguiente = $t;
            break;
        }
    }
    if ($siguiente !== null) {
        $d = m0_textos::definitions()[$siguiente];
        $previa = m0_consent::latest($USER->id, $siguiente);
        if ($previa && $previa->estado === m0_consent::ACEPTADA) {
            echo $OUTPUT->notification(get_string('m0_nueva_version', 'local_chatbot'), 'info');
        }
        echo '<form method="post" action="' . $url(1)->out(false) . '" class="card mb-4"><div class="card-body">'
            . '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="action" value="aceptar">'
            . '<input type="hidden" name="texto" value="' . s($siguiente) . '">' . m0_textos::html($siguiente, $valores)
            . '<div class="form-check my-3"><input class="form-check-input" type="checkbox" name="acepto" value="1" id="m0-acepto">'
            . '<label class="form-check-label fw-medium" for="m0-acepto">' . s(m0_textos::fill($d['casilla'], $valores)) . '</label>'
            . '</div><p class="small text-muted">' . s(m0_textos::fill($d['pie'], $valores)) . '</p><button class="btn btn-primary" '
            . 'type="submit">' . get_string('m0_aceptar', 'local_chatbot') . '</button></div></form>';
    } else {
        // Sus datos (version del grupo) y la ficha de perfil.
        echo '<details class="card mb-3"><summary class="card-header fw-medium">' . get_string('m0_susdatos', 'local_chatbot')
            . '</summary><div class="card-body">' . m0_textos_010::html(m0_textos_010::your_data($grupo), $valores)
            . '</div></details>';
        $def = m0_fichas::perfil($grupo, $modalidad);
        echo '<h4 class="h5 mt-4">' . get_string('m0_ficha_perfil', 'local_chatbot') . ' ' . local_chatbot_m0_badge($perfil) . '</h4>';
        $editar = (bool) optional_param('editarperfil', 0, PARAM_BOOL);
        if ($perfil && $perfil->estado === m0::ENVIADA) {
            echo local_chatbot_m0_espera($perfil, $url(1));
        }
        if ($perfil && $perfil->estado === m0::ACEPTADA && !$editar) {
            echo '<p class="small text-success">' . get_string('m0_aceptada_perfil', 'local_chatbot') . '</p>';
            $datos = m0_envio::current_profile($perfil);
            foreach ($def as $s) {
                echo '<h5 class="h6 mt-3">' . s($s['titulo']) . '</h5>' . m0_form::section($s, $datos, static function() {
                    return false;
                });
            }
            echo '<p><a class="btn btn-outline-secondary" href="' . $url(1, ['editarperfil' => 1])->out(false) . '">'
                . get_string('m0_perfil_editar', 'local_chatbot') . '</a></p>';
        } else if ($perfil && $perfil->estado === m0::ENVIADA && !$editar) {
            foreach ($def as $s) {
                echo '<h5 class="h6 mt-3">' . s($s['titulo']) . '</h5>' . m0_form::section($s, $perfil->data, static function() {
                    return false;
                });
            }
        } else {
            $actualizar = $perfil && in_array($perfil->estado, [m0::ACEPTADA, m0::ENVIADA], true);
            $datos = $perfil ? ($actualizar ? m0_envio::current_profile($perfil) : $perfil->data) : [];
            $devueltos = [];
            foreach ($perfil && $perfil->estado === m0::DEVUELTA ? (array) $perfil->devueltosdata : [] as $dv) {
                $devueltos[(string) $dv['id']] = $dv;
            }
            if ($devueltos) {
                echo '<div class="alert alert-warning">' . get_string('m0_devuelta', 'local_chatbot') . '</div>';
            } else if (!$actualizar) {
                echo '<div class="card mb-3"><div class="card-body small">' . m0_textos_010::html(
                    m0_textos_010::instructions(m0_fichas::PERFIL, $grupo), $valores) . '</div></div>';
            }
            $estado = $perfil ? (string) $perfil->estado : m0::BORRADOR;
            $editable = static function(string $id) use ($estado, $devueltos, $actualizar): bool {
                return $actualizar || m0_ficha::editable($id, $estado, array_keys($devueltos));
            };
            echo '<form method="post" action="' . $url(1)->out(false) . '" id="m0-ficha"><input type="hidden" name="sesskey" value="'
                . sesskey() . '">';
            foreach ($def as $s) {
                echo '<h5 class="h6 mt-3">' . s($s['titulo']) . '</h5>' . m0_form::section($s, $datos, $editable, $devueltos,
                    $perfil ? m0_ficha::missing($def, $datos) : []);
            }
            echo '<div class="d-flex flex-wrap gap-2 mb-4">';
            if ($actualizar) {
                echo '<button class="btn btn-primary" type="submit" name="action" value="perfilguardar">'
                    . get_string('m0_perfil_guardar_cambios', 'local_chatbot') . '</button>';
            } else {
                echo '<button class="btn btn-outline-primary" type="submit" name="action" value="perfilguardar">'
                    . get_string('m0_guardar_borrador', 'local_chatbot') . '</button><button class="btn btn-primary" type="submit" '
                    . 'name="action" value="perfilenviar" data-espera="' . s(get_string('m0_enviando', 'local_chatbot')) . '">'
                    . get_string('m0_enviar', 'local_chatbot') . '</button>';
            }
            echo '</div></form>' . m0_form::script();
        }
        if ($perfilenviado) {
            echo '<p><a class="btn btn-primary" href="' . $url(2)->out(false) . '">' . get_string('m0_ir_linea_base', 'local_chatbot')
                . '</a></p>';
        }
    }
} else if ($pestana === 2) {
    echo '<h4 class="h5">' . get_string('m0_ficha_ex_ante', 'local_chatbot') . ' ' . local_chatbot_m0_badge($exante) . '</h4>';
    echo local_chatbot_m0_ficha(m0_fichas::EXANTE, m0_fichas::exante(), $exante, 2, $url, $valores, $grupo, $hoy,
        (array) ($exante ? ($exante->origenes['_valores'] ?? []) : []));
} else {
    // Pestana 3 (grupo de control): ficha durante y ficha ex post de su curso de referencia (0.1 §6).
    $ficha = optional_param('ficha', '', PARAM_ALPHAEXT);
    if (in_array($ficha, [m0_fichas::DURANTE, m0_fichas::EXPOST], true)
            && m0::form_open($ficha, $grupo, $modalidad, $estados, $habilitadas)) {
        $def = m0_fichas::get($ficha, $grupo, $modalidad);
        $fuente = $ficha === m0_fichas::DURANTE ? ($exante ? $exante->data : []) : ($durante ? $durante->data : []);
        echo '<p><a href="' . $url(3)->out(false) . '">&larr; ' . get_string('m0_volver_fichas', 'local_chatbot') . '</a></p>';
        echo '<h4 class="h5">' . get_string('m0_ficha_' . $ficha, 'local_chatbot') . ' ' . local_chatbot_m0_badge($envios[$ficha])
            . '</h4>';
        echo local_chatbot_m0_ficha($ficha, $def, $envios[$ficha], 3, $url, $valores, $grupo, $hoy,
            m0_fichas::preload($def, $fuente));
    } else {
        foreach ([m0_fichas::DURANTE, m0_fichas::EXPOST] as $f) {
            $env = $envios[$f];
            echo '<div class="card mb-3"><div class="card-body"><h4 class="h6 mb-2">' . get_string('m0_ficha_' . $f, 'local_chatbot')
                . ' ' . local_chatbot_m0_badge($env) . '</h4>';
            if (m0::form_open($f, $grupo, $modalidad, $estados, $habilitadas)) {
                $boton = !$env ? 'm0_responder' : (in_array($env->estado, [m0::ENVIADA, m0::ACEPTADA], true) ? 'm0_ver_ficha'
                    : 'm0_continuar');
                echo '<a class="btn ' . ($boton === 'm0_ver_ficha' ? 'btn-outline-secondary' : 'btn-primary') . '" href="'
                    . $url(3, ['ficha' => $f])->out(false) . '">' . get_string($boton, 'local_chatbot') . '</a>';
            } else {
                // Cerrada: la ex post espera la durante; con cursos en ejecucion, ademas, el calendario.
                $porprevia = $f === m0_fichas::EXPOST && in_array($estados[m0_fichas::DURANTE], ['', m0::BORRADOR], true);
                echo '<p class="small text-muted mb-0">' . get_string($porprevia ? 'm0_ficha_cerrada_ex_post' : 'm0_ficha_calendario',
                    'local_chatbot') . '</p>';
            }
            echo '</div></div>';
        }
        if ($expost && $expost->estado === m0::ACEPTADA) {
            echo '<div class="card mb-3 border-success"><div class="card-body">' . m0_textos_010::html(m0_textos_010::CIERRE, $valores)
                . '</div></div>';
        }
    }
}
echo '</div>';
?>
<script>
(function() {
    var caja = document.getElementById('m0-verificando');
    if (!caja) {
        return;
    }
    var id = caja.getAttribute('data-id');
    var url = caja.getAttribute('data-url');
    var terminar = function(datos) {
        if (datos && (datos.estado === 'ok' || datos.estado === 'error')) {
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
