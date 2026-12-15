<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Modulo 0: vista de seguimiento del piloto (Arquitectura 0.1 §8; Dashboard 0.9 §3). Espacio de trabajo del equipo del estudio
 * mientras el piloto esta activo.
 *
 * m0_seguimiento.php?courseid=ID[&grupo=prueba|control][&etapa=CLAVE][&pendiente=1][&exportar=1]. Avance y matricula por
 * codigo (grupo, etapa completada, estado de cada ficha, modulo en que corresponde matricular y dias sin actividad), composicion
 * y balance del perfil, y alertas. No muestra valoraciones ni niveles por persona, ni nombres: la persona se identifica con su
 * codigo. Para matricular sin mostrar la identidad, quien puede matricular en el curso de destino tiene el boton «Matricular»,
 * que inscribe a la cuenta vinculada al codigo.
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');
require_once($CFG->libdir . '/enrollib.php');

use local_chatbot\m0;
use local_chatbot\m0_consent;
use local_chatbot\m0_envio;
use local_chatbot\m0_fichas;

$courseid = required_param('courseid', PARAM_INT);
if ((int) $courseid === (int) SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
// Rol del equipo del estudio en el Modulo 0 (0.9 §5): ningun participante accede.
require_capability('moodle/grade:viewall', $context);

$filtro = ['grupo' => optional_param('grupo', '', PARAM_ALPHA), 'etapa' => optional_param('etapa', '', PARAM_ALPHANUMEXT),
    'pendiente' => optional_param('pendiente', 0, PARAM_BOOL)];
$url = new moodle_url('/local/chatbot/m0_seguimiento.php', ['courseid' => $courseid]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('m0_seg_titulo', 'local_chatbot'));
$PAGE->set_heading(format_string($course->fullname));

$piloto = m0::active($courseid) ? m0::pilot($courseid) : null;
if (!$piloto) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string(m0::active($courseid) ? 'm0_sin_piloto' : 'm0_disabled', 'local_chatbot'), 'info');
    echo $OUTPUT->footer();
    exit;
}

// Cursos de destino de la matricula secuencial del grupo de prueba (los mismos que usa el Nucleo para leer los Modulos 2 y 3).
$nucleos = array_values(array_filter(preg_split('/[\s,;]+/', trim((string) get_config('local_chatbot', 'nucleocursos'))),
    'ctype_digit'));
$destinos = ['m2' => (int) get_config('local_chatbot', 'nucleom2curso'), 'm3' => (int) get_config('local_chatbot', 'nucleom3curso'),
    'm1' => (int) ($nucleos[0] ?? 0)];

/**
 * Inscribe una cuenta como estudiante en un curso con la inscripcion manual.
 *
 * @param int $userid
 * @param int $cid
 * @return bool
 */
function local_chatbot_m0_matricular(int $userid, int $cid): bool {
    global $DB;
    $manual = enrol_get_plugin('manual');
    $inst = $DB->get_record('enrol', ['courseid' => $cid, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
    $rol = $DB->get_field('role', 'id', ['shortname' => 'student']);
    if (!$manual || !$inst || !$rol) {
        return false;
    }
    $manual->enrol_user($inst, $userid, (int) $rol);
    return true;
}

// --- Matricular sin mostrar la identidad (0.6 §3: matricula secuencial) ---
if (optional_param('action', '', PARAM_ALPHA) === 'matricular' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $partid = required_param('part', PARAM_INT);
    $modulo = required_param('modulo', PARAM_ALPHANUM);
    $part = $DB->get_record('local_chatbot_m0_part', ['id' => $partid, 'pilotoid' => $piloto->id], '*', MUST_EXIST);
    $userid = m0::user_of((int) $part->id);
    $cid = (int) ($destinos[$modulo] ?? 0);
    $ok = false;
    if ($userid && $cid > 1 && $DB->record_exists('course', ['id' => $cid])) {
        require_capability('enrol/manual:enrol', context_course::instance($cid));
        $ok = local_chatbot_m0_matricular($userid, $cid);
    }
    redirect(new moodle_url($url, $filtro), get_string($ok ? 'm0_seg_matriculado' : 'm0_seg_no_matriculado', 'local_chatbot',
        (object) ['codigo' => $part->codigo, 'modulo' => get_string('m0_modulo_' . $modulo, 'local_chatbot')]), null,
        $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_ERROR);
}

// --- Datos: una fila por participante (codigo), sin valoraciones ---
$filas = [];
$perfiles = [];
$n = [m0::PRUEBA => 0, m0::CONTROL => 0];
$fichas = [m0_fichas::PERFIL, m0_fichas::EXANTE, m0_fichas::DURANTE, m0_fichas::EXPOST];
$participantes = $DB->get_records('local_chatbot_m0_part', ['pilotoid' => $piloto->id], 'grupo, codigo');
$envios = [];
foreach ($participantes ? $DB->get_records_list('local_chatbot_m0_envio', 'partid', array_keys($participantes)) : [] as $e) {
    $envios[(int) $e->partid][(string) $e->ficha] = $e;
}
$conpart = [];
foreach ($participantes as $p) {
    // Las cuentas de prueba se recorren como un participante (0.6 §2.3: matricula secuencial incluida), pero no cuentan en la
    // composicion, el balance, las alertas ni la exportacion (0.8 §9).
    $deprueba = (int) $p->prueba === 1;
    $userid = m0::user_of((int) $p->id);
    $conpart[(int) $userid] = true;
    $estados = [];
    $ultima = (int) $p->timemodified;
    foreach ($fichas as $f) {
        $e = $envios[(int) $p->id][$f] ?? null;
        $estados[$f] = $e ? (string) $e->estado : '';
        $ultima = max($ultima, $e ? (int) $e->timemodified : 0);
    }
    $consentido = $userid && m0_consent::all_current($userid, (string) $p->grupo);
    $lineabase = $userid && m0::baseline_sent($userid);
    $hitos = $userid && $p->grupo === m0::PRUEBA && $lineabase ? m0::milestones($userid) : ['diseno' => false, 'fase4' => false];
    $etapa = m0::stage((string) $p->grupo, $consentido, $estados, $lineabase, $hitos['diseno'], $hitos['fase4']);
    $acceso = $userid ? (int) $DB->get_field('user', 'lastaccess', ['id' => $userid]) : 0;
    $ultima = max($ultima, $acceso);
    $cid = $etapa['modulo'] !== '' ? $destinos[$etapa['modulo']] : 0;
    $matriculada = $cid > 1 && $userid && $DB->record_exists('course', ['id' => $cid])
        && is_enrolled(context_course::instance($cid), $userid);
    if (!$deprueba) {
        $n[(string) $p->grupo] = ($n[(string) $p->grupo] ?? 0) + 1;
    }
    if (!$deprueba && isset($envios[(int) $p->id][m0_fichas::PERFIL])) {
        $perfiles[] = ['grupo' => (string) $p->grupo, 'datos' => m0_envio::current_profile(
            m0_envio::get((int) $p->id, m0_fichas::PERFIL))];
    }
    $filas[] = ['part' => (int) $p->id, 'codigo' => (string) $p->codigo, 'grupo' => (string) $p->grupo, 'etapa' => $etapa['etapa'],
        'estados' => $estados, 'modulo' => $etapa['modulo'], 'pendiente' => $etapa['modulo'] !== '' && !$matriculada,
        'cid' => $cid, 'dias' => $ultima ? (int) floor((time() - $ultima) / DAYSECS) : null, 'deprueba' => $deprueba];
}

// Consentimientos pendientes: personas en los grupos del curso sin todas sus aceptaciones vigentes (0.1 §8).
$pendientes = 0;
foreach ([m0::PRUEBA => 'Prueba', m0::CONTROL => 'Control'] as $g => $nombre) {
    $gid = $DB->get_field('groups', 'id', ['courseid' => $courseid, 'name' => $nombre]);
    foreach ($gid ? groups_get_members($gid, 'u.id') : [] as $u) {
        if (!m0::test_account((int) $u->id) && !m0_consent::all_current((int) $u->id, $g)) {
            $pendientes++;
        }
    }
}
$balance = m0::balance($perfiles);
$alertas = m0::alerts($n, (int) $piloto->tamano, $pendientes, $balance);

$visibles = array_values(array_filter($filas, static function(array $f) use ($filtro): bool {
    return ($filtro['grupo'] === '' || $f['grupo'] === $filtro['grupo']) && ($filtro['etapa'] === '' || $f['etapa'] === $filtro['etapa'])
        && (!$filtro['pendiente'] || $f['pendiente']);
}));
$texto = static function(string $clave, $a = null): string {
    return get_string($clave, 'local_chatbot', $a);
};
$estadotexto = static function(string $estado) use ($texto): string {
    return $texto('m0_estado_' . ($estado === '' ? 'pendiente' : $estado));
};

// --- Exportacion: avance y composicion en planilla (0.9 §3) ---
if (optional_param('exportar', 0, PARAM_BOOL)) {
    $csv = new csv_export_writer();
    $csv->set_filename('seguimiento_' . clean_filename((string) $piloto->codigo));
    $csv->add_data([$texto('m0_codigo'), $texto('m0_grupo'), $texto('m0_seg_etapa'), $texto('m0_ficha_perfil'),
        $texto('m0_ficha_ex_ante'), $texto('m0_ficha_durante'), $texto('m0_ficha_ex_post'), $texto('m0_seg_matricular'),
        $texto('m0_seg_dias')]);
    foreach ($visibles as $f) {
        if ($f['deprueba']) {
            continue;
        }
        $csv->add_data([$f['codigo'], $texto('m0_grupo_' . $f['grupo']), $texto('m0_etapa_' . $f['etapa']),
            $estadotexto($f['estados'][m0_fichas::PERFIL]), $estadotexto($f['estados'][m0_fichas::EXANTE]),
            $f['grupo'] === m0::CONTROL ? $estadotexto($f['estados'][m0_fichas::DURANTE]) : '',
            $f['grupo'] === m0::CONTROL ? $estadotexto($f['estados'][m0_fichas::EXPOST]) : '',
            $f['pendiente'] ? $texto('m0_modulo_' . $f['modulo']) : '', $f['dias'] ?? '']);
    }
    $csv->add_data([]);
    $csv->add_data([$texto('m0_seg_composicion'), $texto('m0_grupo_prueba') . ': ' . $n[m0::PRUEBA],
        $texto('m0_grupo_control') . ': ' . $n[m0::CONTROL], $texto('m0_seg_tamano', (int) $piloto->tamano)]);
    foreach ($balance as $campo => $b) {
        $csv->add_data([strtoupper($campo), $b['diferencia'] . ' pp', $b['balanceado'] ? $texto('m0_seg_balanceado')
            : $texto('m0_seg_desbalanceado')]);
    }
    $csv->download_file();
    exit;
}

echo $OUTPUT->header();
echo '<div class="container-fluid" style="max-width: 1100px;">';
echo '<h3 class="mb-1">' . $texto('m0_seg_titulo') . '</h3><p class="text-muted mb-3">' . $texto('m0_seg_subtitulo',
    (object) ['codigo' => s($piloto->codigo)]) . '</p>';

// Filtros y exportacion.
$opciones = static function(array $valores, string $actual): string {
    $html = '';
    foreach ($valores as $v => $t) {
        $html .= '<option value="' . s($v) . '"' . ((string) $v === $actual ? ' selected' : '') . '>' . s($t) . '</option>';
    }
    return $html;
};
$etapas = ['' => $texto('m0_seg_todas')];
foreach (['pendiente', 'ingreso', 'perfil', 'exante_enviada', 'devuelta', 'lineabase', 'diseno', 'fase4', 'durante',
        'expost_enviada', 'expost'] as $k) {
    $etapas[$k] = $texto('m0_etapa_' . $k);
}
echo '<form method="get" action="' . $url->out(false) . '" class="d-flex flex-wrap gap-2 align-items-end mb-3 p-2 bg-light rounded">'
    . '<input type="hidden" name="courseid" value="' . (int) $courseid . '">'
    . '<label class="small">' . $texto('m0_grupo') . '<select class="form-select form-select-sm" name="grupo">'
    . $opciones(['' => $texto('m0_seg_todos'), m0::PRUEBA => $texto('m0_grupo_prueba'), m0::CONTROL => $texto('m0_grupo_control')],
        $filtro['grupo']) . '</select></label>'
    . '<label class="small">' . $texto('m0_seg_etapa') . '<select class="form-select form-select-sm" name="etapa">'
    . $opciones($etapas, $filtro['etapa']) . '</select></label>'
    . '<div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="pendiente" value="1" id="m0-pend"'
    . ($filtro['pendiente'] ? ' checked' : '') . '><label class="form-check-label small" for="m0-pend">'
    . $texto('m0_seg_solo_pendiente') . '</label></div>'
    . '<button class="btn btn-sm btn-primary" type="submit">' . $texto('m0_seg_filtrar') . '</button>'
    . '<a class="btn btn-sm btn-outline-secondary" href="' . (new moodle_url($url, $filtro + ['exportar' => 1]))->out(false) . '">'
    . $texto('m0_seg_exportar') . '</a></form>';

// Alertas (sin alertas de plazo: el contacto ocurre en las sesiones).
if ($alertas) {
    $lineas = array_map(static function(array $a) use ($texto): string {
        return $texto('m0_seg_alerta_' . $a[0], $a[1]);
    }, $alertas);
    echo '<div class="alert alert-warning">' . $texto('m0_seg_alertas') . ' ' . s(implode(' · ', $lineas)) . '</div>';
}

// Avance y matricula.
echo '<div class="card mb-3"><div class="card-body"><h4 class="h5">' . $texto('m0_seg_avance') . '</h4>';
if (!$visibles) {
    echo '<p class="text-muted mb-0">' . $texto('m0_seg_sin_filas') . '</p>';
} else {
    echo '<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>' . $texto('m0_codigo') . '</th><th>'
        . $texto('m0_grupo') . '</th><th>' . $texto('m0_seg_etapa') . '</th><th>' . $texto('m0_seg_fichas') . '</th><th>'
        . $texto('m0_seg_matricular') . '</th><th class="text-end">' . $texto('m0_seg_dias') . '</th></tr></thead><tbody>';
    foreach ($visibles as $f) {
        $fichasfila = [m0_fichas::PERFIL => 'PF', m0_fichas::EXANTE => 'EA'];
        if ($f['grupo'] === m0::CONTROL) {
            $fichasfila += [m0_fichas::DURANTE => 'DU', m0_fichas::EXPOST => 'EP'];
        }
        $chips = '';
        foreach ($fichasfila as $ficha => $sigla) {
            $estado = $f['estados'][$ficha];
            $clase = ['' => 'secondary', m0::BORRADOR => 'secondary', m0::ENVIADA => 'info', m0::DEVUELTA => 'warning',
                m0::ACEPTADA => 'success'][$estado] ?? 'secondary';
            $chips .= '<span class="badge text-bg-' . $clase . ' me-1" title="' . s($texto('m0_ficha_' . $ficha) . ': '
                . $estadotexto($estado)) . '">' . $sigla . '</span>';
        }
        $matricula = '—';
        if ($f['modulo'] !== '') {
            $nombre = $texto('m0_modulo_' . $f['modulo']);
            if (!$f['pendiente']) {
                $matricula = '<span class="text-success small">' . $texto('m0_seg_ya_matriculada', $nombre) . '</span>';
            } else if ($f['cid'] > 1 && has_capability('enrol/manual:enrol', context_course::instance($f['cid']))) {
                $matricula = '<form method="post" action="' . $url->out(false) . '" class="d-inline">'
                    . '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="action" value="matricular">'
                    . '<input type="hidden" name="part" value="' . $f['part'] . '"><input type="hidden" name="modulo" value="'
                    . s($f['modulo']) . '"><button class="btn btn-sm btn-warning" type="submit">' . $texto('m0_seg_matricular_en', $nombre)
                    . '</button></form>';
            } else {
                $matricula = '<span class="fw-medium text-warning">' . s($nombre) . '</span>';
            }
        }
        echo '<tr><td>' . s($f['codigo']) . ($f['deprueba'] ? ' <span class="badge text-bg-light">' . $texto('m0_cuenta_prueba')
            . '</span>' : '') . '</td><td>' . $texto('m0_grupo_' . $f['grupo']) . '</td><td>'
            . $texto('m0_etapa_' . $f['etapa']) . '</td><td>' . $chips . '</td><td>' . $matricula . '</td><td class="text-end">'
            . ($f['dias'] ?? '—') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
if (min($destinos) <= 1) {
    // Sin el curso de destino configurado se indica el modulo, pero no se puede saber si ya esta matriculada.
    echo '<p class="small text-muted mb-0">' . $texto('m0_seg_sin_destino') . '</p>';
}
echo '</div></div>';

// Composicion y balance del perfil.
echo '<div class="row g-3"><div class="col-lg-7"><div class="card h-100"><div class="card-body"><h4 class="h5">'
    . $texto('m0_seg_composicion') . '</h4><p class="mb-2">' . $texto('m0_grupo_prueba') . ' n = ' . $n[m0::PRUEBA] . ' · '
    . $texto('m0_grupo_control') . ' n = ' . $n[m0::CONTROL] . ' · ' . $texto('m0_seg_tamano', (int) $piloto->tamano) . '</p>';
if (!$balance) {
    echo '<p class="small text-muted mb-0">' . $texto('m0_seg_sin_balance') . '</p>';
} else {
    echo '<table class="table table-sm mb-1"><thead><tr><th>' . $texto('m0_seg_campo') . '</th><th class="text-end">'
        . $texto('m0_seg_diferencia') . '</th><th></th></tr></thead><tbody>';
    foreach ($balance as $campo => $b) {
        echo '<tr><td>' . strtoupper($campo) . '</td><td class="text-end">' . $b['diferencia'] . ' pp</td><td>'
            . ($b['balanceado'] ? '<span class="text-success small">' . $texto('m0_seg_balanceado') . '</span>'
            : '<span class="text-warning small fw-medium">' . $texto('m0_seg_desbalanceado') . '</span>') . '</td></tr>';
    }
    echo '</tbody></table><p class="small text-muted mb-0">' . $texto('m0_seg_balance_nota') . '</p>';
}
echo '</div></div></div><div class="col-lg-5"><div class="card h-100"><div class="card-body"><h4 class="h5">'
    . $texto($piloto->modalidad === 'caso_simulado' ? 'm0_seg_propuestas' : 'm0_seg_calendario') . '</h4><p class="small text-muted mb-0">'
    . $texto($piloto->modalidad === 'caso_simulado' ? 'm0_seg_propuestas_pronto' : 'm0_seg_calendario_pronto') . '</p></div></div>'
    . '</div></div>';
echo '<p class="small text-muted mt-3">' . $texto('m0_seg_nota') . '</p>';
echo '<p><a class="btn btn-outline-secondary" href="' . (new moodle_url('/local/chatbot/m0.php', ['courseid' => $courseid]))->out(false)
    . '">' . $texto('m0_volver') . '</a></p></div>';
echo $OUTPUT->footer();
