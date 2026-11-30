<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Modulo 1 «Nucleo del Ecosistema»: tablero segun la «Propuesta de dashboard del Modulo 1» del cliente (documento 9).
 *
 * tablero_nucleo.php?courseid=ID[&vista=mio|programa|agente]. «Mi avance» es la vista individual (la persona, con sus avisos);
 * «Programa» es la vista acumulada (capacidad viewanalytics; filtros de organismo ejecutor, cohorte, sector, modalidad y
 * periodo; sin datos si un filtro deja menos de cinco personas); «Calidad del agente» (capacidad managekb) trae los indicadores
 * del grupo G, las alertas de la seccion 5 y la revision experta de una muestra de proyectos (&revisar=ID). Los calculos estan en
 * classes/tablero_nucleo.php (funciones puras).
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');

use local_chatbot\nucleo;
use local_chatbot\nucleo_articulacion;
use local_chatbot\nucleo_instrumento;
use local_chatbot\nucleo_pdp;
use local_chatbot\nucleo_perfil;
use local_chatbot\nucleo_proyecto;
use local_chatbot\nucleo_proyecto_doc;
use local_chatbot\ruta_nucleo;
use local_chatbot\tablero_nucleo as T;

$courseid = required_param('courseid', PARAM_INT);
if ((int) $courseid === (int) SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/chatbot:use', $context);

$programa = has_capability('local/chatbot:viewanalytics', $context);
$agente = has_capability('local/chatbot:managekb', $context);
$vista = optional_param('vista', 'mio', PARAM_ALPHA);
if (($vista === 'programa' && !$programa) || ($vista === 'agente' && !$agente) || !in_array($vista, ['mio', 'programa', 'agente'], true)) {
    $vista = 'mio';
}
$filtros = ['grupo' => optional_param('grupo', 0, PARAM_INT), 'organismo' => trim(optional_param('organismo', '', PARAM_TEXT)),
    'sector' => optional_param('sector', '', PARAM_ALPHANUMEXT), 'modalidad' => optional_param('modalidad', '', PARAM_ALPHANUMEXT),
    'periodo' => optional_param('periodo', 'todo', PARAM_ALPHA)];
$url = static function(string $v, array $mas = []) use ($courseid): moodle_url {
    return new moodle_url('/local/chatbot/tablero_nucleo.php', ['courseid' => $courseid, 'vista' => $v] + $mas);
};
$PAGE->set_url($url($vista));
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('nc_tablero', 'local_chatbot'));
$PAGE->set_heading(format_string($course->fullname));

// Revision experta de un proyecto (calibracion de la rubrica).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && optional_param('action', '', PARAM_ALPHA) === 'revision' && $agente) {
    require_sesskey();
    $niveles = [];
    foreach (array_keys(nucleo_proyecto_doc::RUBRICA) as $c) {
        $niveles[$c] = optional_param('n' . $c, 0, PARAM_INT);
    }
    $ok = T::save_review(required_param('proyecto', PARAM_INT), (int) $USER->id, $niveles, optional_param('comentario', '', PARAM_TEXT));
    redirect($url('agente'), get_string($ok ? 'nc_tablero_revision_ok' : 'nc_tablero_revision_falta', 'local_chatbot'), null,
        $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING);
}

echo $OUTPUT->header();
if (!nucleo::active($courseid) || !\local_chatbot\ux::on('tableronucleo')) {
    echo $OUTPUT->notification(get_string('nc_disabled', 'local_chatbot'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$tab = static function(array $cabecera, array $filas): string {
    if (!$filas) {
        return '<p class="small text-muted">' . get_string('nc_tablero_sin_datos_aun', 'local_chatbot') . '</p>';
    }
    $html = '<div class="table-responsive"><table class="table table-sm table-bordered small align-top"><thead class="table-light"><tr>';
    foreach ($cabecera as $c) {
        $html .= '<th scope="col">' . $c . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($filas as $f) {
        $html .= '<tr><td>' . implode('</td><td>', array_map('strval', $f)) . '</td></tr>';
    }
    return $html . '</tbody></table></div>';
};
$p100 = static function(?int $p): string {
    return $p === null ? '—' : $p . ' %';
};
$num = static function(?float $v): string {
    return $v === null ? '—' : str_replace('.', ',', (string) $v);
};
$dim = static function(string $d): string {
    return s($d . '. ' . (nucleo_instrumento::DIMENSIONES[$d] ?? ''));
};
$nivel = static function(string $n): string {
    return $n !== '' ? get_string('nc_nivel_' . $n, 'local_chatbot') : '—';
};
$opcion = static function(string $campo, string $v): string {
    return s(nucleo_perfil::fields()[$campo]['opciones'][$v] ?? $v);
};
$g = static function(string $clave, $a = null): string {
    return get_string($clave, 'local_chatbot', $a);
};
$h3 = static function(string $txt): string {
    return '<h3 class="h5 mt-4">' . $txt . '</h3>';
};

echo '<div class="chatbot-backtocourse"><a class="chatbot-backbtn" href="' . (new moodle_url('/local/chatbot/nucleo.php',
    ['courseid' => $courseid]))->out() . '"><span class="chatbot-backbtn-arrow" aria-hidden="true">←</span>'
    . $g('nc_tablero_volver') . '</a></div>';
echo $OUTPUT->heading($g('nc_tablero'), 2);
echo '<ul class="nav nav-tabs mb-3">';
foreach (['mio' => true, 'programa' => $programa, 'agente' => $agente] as $v => $ok) {
    if ($ok) {
        echo '<li class="nav-item"><a class="nav-link' . ($v === $vista ? ' active' : '') . '" href="' . $url($v)->out() . '">'
            . $g('nc_tablero_' . $v) . '</a></li>';
    }
}
echo '</ul>';

if ($vista === 'mio') {
    // ---------------------------------------------------------------------------------------------------------------------
    // Vista individual (seccion 2): solo la informacion de la persona, con sus avisos.
    // ---------------------------------------------------------------------------------------------------------------------
    $h = T::load_facts($courseid, [(int) $USER->id])[(int) $USER->id] ?? null;
    if (!$h) {
        echo $OUTPUT->notification($g('nc_tablero_sin_datos'), 'info');
        echo $OUTPUT->footer();
        exit;
    }
    $avisos = T::notices($h, time(), T::plazos());
    if ($avisos) {
        echo '<div class="alert alert-warning"><strong>' . $g('nc_tablero_avisos') . '</strong><ul class="mb-0">';
        foreach ($avisos as $a) {
            echo '<li>' . s(T::notice_text($a)) . '</li>';
        }
        echo '</ul></div>';
    }
    echo '<p>' . $g('nc_tablero_siguiente') . ' <strong>' . s(ruta_nucleo::next_text($h['siguiente'])) . '</strong></p>';

    // A. Avance y tiempo por pestana, comparado con el calendario de la bienvenida.
    echo $h3($g('nc_tablero_a'));
    $filas = [];
    foreach (nucleo::PESTANAS as $n => $clave) {
        $estado = $n === 6 ? ($h['cerrado'] ? 'nc_tablero_abierta' : 'nc_tablero_pendiente') : ($h['pasos'][$n] ? 'nc_tablero_hecha'
            : 'nc_tablero_pendiente');
        $detalle = '';
        if ($n === 3) {
            $partes = [];
            for ($u = 1; $u <= nucleo::UNIDADES; $u++) {
                $partes[] = get_string('nc_unit', 'local_chatbot', $u) . ': ' . count(array_unique($h['etapas'][$u] ?? [])) . '/3'
                    . (in_array($u, $h['unidades'], true) ? ' + quiz' : '');
            }
            $detalle = implode(' · ', $partes);
        }
        $t = $h['tiempos'][$n] ?? null;
        $cal = $h['calendario'][$n] ?? null;
        $filas[] = [s($g('nc_tab' . $n)), $g($estado), $t && $t['dias'] !== null ? $num($t['dias']) : '—',
            $cal ? $g('nc_tablero_semanas', (object) $cal) : '—', s($detalle)];
    }
    echo $tab([$g('nc_tablero_pestana'), $g('nc_pdp_estado'), $g('nc_tablero_dias'), $g('nc_tablero_calendario'),
        $g('nc_tablero_detalle')], $filas);

    // B. Niveles declarado, demostrado y final por dimension, con sus alertas.
    if ($h['niveles']) {
        echo $h3($g('nc_tablero_b'));
        $filas = [];
        foreach ($h['niveles'] as $d => $x) {
            $filas[] = [$dim($d), $nivel($x['declarado']), $nivel($x['demostrado']), '<strong>' . $nivel($x['final']) . '</strong>',
                s(implode('; ', array_map(static function($a) {
                    return get_string('nc_alerta_' . $a, 'local_chatbot');
                }, $h['alertas'][$d] ?? [])))];
        }
        echo $tab([$g('nc_pdp_col_dimension'), $g('nc_matriz_declarado'), $g('nc_matriz_demostrado'), $g('nc_matriz_final'),
            $g('nc_matriz_alerta')], $filas);
    }

    // C. Quizzes por criterio y «Mi analisis».
    echo $h3($g('nc_tablero_c'));
    $filas = [];
    foreach ($h['quiz'] as $c => $x) {
        $filas[] = [s($c), $x['brecha'] ? $g('nc_tablero_brecha_si', implode(', ', $x['incorrectas'])) : $g('nc_tablero_brecha_no')];
    }
    echo $tab([$g('nc_criterios'), $g('nc_pdp_col_brecha')], $filas);
    if ($h['mi_analisis']['casos']) {
        echo '<p class="small">' . $g('nc_tablero_mi_analisis', (object) $h['mi_analisis']) . '</p>';
    }

    // D. Proyecto integrador.
    echo $h3($g('nc_tablero_d'));
    if ($h['proyecto']['evaluado']) {
        $filas = [];
        foreach ($h['proyecto']['niveles'] as $c => $nv) {
            $propio = (int) ($h['proyecto']['propio'][$c] ?? 0);
            $filas[] = [s($c . '. ' . (nucleo_proyecto_doc::RUBRICA[$c]['nombre'] ?? '')), s(nucleo_pdp::NIVELES_RUBRICA[$nv] ?? ''),
                $propio ? s(nucleo_pdp::NIVELES_RUBRICA[$propio] ?? '') . ($propio !== $nv ? ' ⚠' : '') : '—'];
        }
        echo '<p class="small">' . $g('nc_tablero_proyecto', (object) ['total' => $h['proyecto']['total'], 'banda' => s($h['proyecto']['banda']),
            'versiones' => $h['proyecto']['versiones']]) . ($h['proyecto']['diferencia'] !== null ? ' ' . $g('nc_tablero_revision_efecto',
            ($h['proyecto']['diferencia'] >= 0 ? '+' : '') . $h['proyecto']['diferencia']) : '') . '</p>'
            . $tab([$g('nc_criterios'), $g('nc_tablero_nivel_asignado'), $g('nc_tablero_su_autoevaluacion')], $filas);
    } else {
        echo '<p class="small text-muted">' . $g('nc_tablero_sin_proyecto') . '</p>';
    }

    // E. Metas del PDP: dimension, prioridad, estado y plazo.
    echo $h3($g('nc_tablero_e'));
    if ($h['metas']) {
        $filas = [];
        foreach ($h['metas'] as $m) {
            $filas[] = [$dim($m['dimension']), $g('nc_pdp_prioridad_' . $m['prioridad']), $g('nc_pdp_estado_' . $m['estado']),
                $m['limite'] ? userdate($m['limite'], get_string('strftimedate', 'core_langconfig')) . ($m['vencida'] && $m['pendiente']
                ? ' · <strong>' . $g('nc_tablero_atrasada') . '</strong>' : '') : '—'];
        }
        echo $tab([$g('nc_pdp_col_dimension'), $g('nc_tablero_prioridad_col'), $g('nc_pdp_estado'), $g('nc_pdp_plazo_meta')], $filas);
        $pend = 0;
        foreach ($h['apoyos'] as $x) {
            $pend += max(0, $x['publicados'] - $x['abiertos']);
        }
        if ($pend) {
            echo '<p class="small">' . $g('nc_tablero_apoyos_pendientes', $pend) . '</p>';
        }
    } else {
        echo '<p class="small text-muted">' . $g('nc_tablero_sin_pdp') . '</p>';
    }

    // F. Propuestas de actualizacion del PDP.
    if ($h['articulacion_pendientes']) {
        echo $h3($g('nc_tablero_f')) . '<p class="small">' . $g('nc_av_propuesta', (object) ['dias' => 0]) . ' <a href="'
            . (new moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => 6]))->out() . '">'
            . $g('nc_tablero_ir_articulacion') . '</a></p>';
    }
} else if ($vista === 'programa') {
    // ---------------------------------------------------------------------------------------------------------------------
    // Vista acumulada (seccion 2): coordinacion, sin nombres, con filtros.
    // ---------------------------------------------------------------------------------------------------------------------
    $todos = array_values(T::load_facts($courseid));
    $organismos = array_values(array_unique(array_filter(array_column($todos, 'organismo'))));
    sort($organismos);
    echo '<form method="get" action="' . $url('programa')->out_omit_querystring() . '" class="row g-2 align-items-end mb-3">'
        . '<input type="hidden" name="courseid" value="' . $courseid . '"><input type="hidden" name="vista" value="programa">';
    $select = static function(string $nombre, string $rotulo, array $ops, $actual) {
        $html = '<div class="col-sm-6 col-md-auto"><label class="form-label small mb-0" for="f_' . $nombre . '">' . $rotulo . '</label>'
            . '<select class="form-select form-select-sm" id="f_' . $nombre . '" name="' . $nombre . '"><option value="">'
            . get_string('nc_tablero_todos', 'local_chatbot') . '</option>';
        foreach ($ops as $v => $txt) {
            $html .= '<option value="' . s((string) $v) . '"' . ((string) $actual === (string) $v ? ' selected' : '') . '>' . s($txt) . '</option>';
        }
        return $html . '</select></div>';
    };
    echo $select('organismo', $g('nc_tablero_f_organismo'), array_combine($organismos, $organismos) ?: [], $filtros['organismo']);
    $grupos = [];
    foreach (groups_get_all_groups($courseid) as $gr) {
        $grupos[(int) $gr->id] = format_string($gr->name);
    }
    echo $select('grupo', $g('nc_tablero_f_cohorte'), $grupos, $filtros['grupo'] ?: '');
    echo $select('sector', $g('nc_tablero_f_sector'), nucleo_perfil::fields()['p3']['opciones'], $filtros['sector']);
    echo $select('modalidad', $g('nc_tablero_f_modalidad'), nucleo_perfil::fields()['p5']['opciones'], $filtros['modalidad']);
    $periodos = [];
    foreach (array_keys(T::PERIODOS) as $p) {
        $periodos[$p] = $g('nc_tablero_periodo_' . $p);
    }
    echo $select('periodo', $g('nc_tablero_f_periodo'), $periodos, $filtros['periodo'] === 'todo' ? '' : $filtros['periodo']);
    echo '<div class="col-auto"><button class="btn btn-sm btn-primary" type="submit">' . $g('nc_tablero_filtrar') . '</button></div></form>';

    $f = $filtros + ['desde' => T::period_start($filtros['periodo'], time())];
    $hechos = T::filter($todos, $f);
    echo '<p class="small text-muted">' . $g('nc_tablero_anonimo') . '</p>';
    if (!T::visible(count($hechos), $f)) {
        echo $OUTPUT->notification($g('nc_tablero_minimo', T::MINIMO), 'info');
        echo $OUTPUT->footer();
        exit;
    }
    $filtrado = $f['grupo'] || $f['organismo'] !== '' || $f['sector'] !== '' || $f['modalidad'] !== '' || $f['desde'];
    $p = T::program($hechos, $filtrado ? count($hechos) : count(\local_chatbot\tablero_m2::enrolled($courseid)));
    echo '<p>' . $g('nc_tablero_personas', (object) ['n' => $p['personas'], 'inscritos' => $p['inscritos']]) . '</p>';

    // A. Uso y avance.
    echo $h3($g('nc_tablero_a'));
    echo '<p class="small">' . $g('nc_tablero_tasas', (object) ['inicio' => $p100($p['a']['tasa_inicio']),
        'cierre' => $p100($p['a']['tasa_cierre'])]) . '</p>';
    $filas = [];
    foreach ($p['a']['avance'] as $n => $x) {
        $filas[] = [s($g('nc_tab' . $n)), $x['inician'], $x['completan'], $p100($x['pct']), $num($p['a']['tiempos'][$n]['mediana'])];
    }
    echo $tab([$g('nc_tablero_pestana'), $g('nc_tablero_inician'), $g('nc_tablero_completan'), '%', $g('nc_tablero_mediana_dias')], $filas);

    // B. Perfil y diagnostico.
    echo $h3($g('nc_tablero_b_programa'));
    $filas = [];
    foreach ($p['b']['perfil'] as $campo => $dist) {
        $filas[] = [s(nucleo_perfil::fields()[$campo]['num'] . '. ' . nucleo_perfil::fields()[$campo]['label']), s(implode(' · ',
            array_map(static function($v, $k) use ($opcion, $campo) {
                return html_entity_decode($opcion($campo, (string) $v)) . ': ' . $k;
            }, array_keys($dist), $dist)))];
    }
    echo $tab([$g('nc_tablero_campo'), $g('nc_tablero_distribucion')], $filas);
    $nd = $p['b']['con_diagnostico'];
    $filas = [];
    foreach ($p['b']['niveles'] as $d => $dist) {
        $als = [];
        foreach ($p['b']['alertas'][$d] ?? [] as $a => $k) {
            $als[] = get_string('nc_alerta_' . $a, 'local_chatbot') . ': ' . $p100(T::pct($k, $nd));
        }
        $filas[] = [$dim($d), $p100(T::pct($dist['inicial'] ?? 0, $nd)), $p100(T::pct($dist['intermedio'] ?? 0, $nd)),
            $p100(T::pct($dist['avanzado'] ?? 0, $nd)), $p100(T::pct($p['b']['partef'][$d] ?? 0, $nd)), s(implode('; ', $als))];
    }
    echo $tab([$g('nc_pdp_col_dimension'), $g('nc_nivel_inicial'), $g('nc_nivel_intermedio'), $g('nc_nivel_avanzado'),
        $g('nc_tablero_partef'), $g('nc_matriz_alerta')], $filas);
    echo '<p class="small">' . $g('nc_tablero_revision_diag', $p100($p['b']['revision'])) . '</p>';

    // C. Ruta formativa base.
    echo $h3($g('nc_tablero_c_programa'));
    $filas = [];
    foreach ($p['c']['quiz'] as $c => $x) {
        $filas[] = [s($c), $p100(T::pct($x['correctas'], $x['items'])), $p100(T::pct($x['brecha'], $x['respondieron'])), $x['respondieron']];
    }
    echo $tab([$g('nc_criterios'), $g('nc_tablero_correctas'), $g('nc_tablero_con_brecha'), $g('nc_tablero_respondieron')], $filas);
    // Errores recurrentes por item (propuesta de dashboard, grupo C), por unidad y posicion.
    if ($p['c']['items']) {
        echo '<p class="small fw-medium mb-1">' . $g('nc_tablero_items_titulo') . '</p><p class="small text-muted mb-1">'
            . $g('nc_tablero_items_nota') . '</p>';
        $filas = [];
        foreach ($p['c']['items'] as $u => $items) {
            foreach ($items as $n => $x) {
                $filas[] = [get_string('nc_unit', 'local_chatbot', $u), $n, s($x['criterio']), ($x['pct'] !== null && $x['pct'] >= 50
                    ? '<strong>' . $p100($x['pct']) . '</strong>' : $p100($x['pct'])), $x['respondieron']];
            }
        }
        echo $tab([$g('nc_tablero_unidad_col'), $g('nc_tablero_item'), $g('nc_criterios'), $g('nc_tablero_incorrectas'),
            $g('nc_tablero_respondieron')], $filas);
    }
    echo '<p class="small">' . $g('nc_tablero_mi_analisis_programa', $p100($p['c']['mi_analisis']['pct'])) . '</p>';
    $filas = [];
    foreach ($p['c']['coherencia'] as $d => $x) {
        $filas[] = [$dim($d), $x['avanzado'], $p100(T::pct($x['brecha'], $x['avanzado']))];
    }
    if ($filas) {
        echo '<p class="small fw-medium mb-1">' . $g('nc_tablero_coherencia') . '</p>'
            . $tab([$g('nc_pdp_col_dimension'), $g('nc_nivel_avanzado'), $g('nc_tablero_con_brecha')], $filas);
    }

    // D. Proyecto integrador.
    echo $h3($g('nc_tablero_d'));
    echo '<p class="small">' . $g('nc_tablero_d_resumen', (object) ['n' => $p['d']['proyectos'], 'promedio' => $num($p['d']['promedio']),
        'auto' => $p100($p['d']['auto']['pct']), 'sobre' => $p['d']['auto']['sobre'], 'sub' => $p['d']['auto']['sub'],
        'revisadas' => $p100($p['d']['pct_revisadas']), 'diferencia' => $num($p['d']['diferencia'])]) . '</p>';
    echo '<p class="small">' . s(implode(' · ', array_map(static function($b, $k) {
        return $b . ': ' . $k;
    }, array_keys($p['d']['bandas']), $p['d']['bandas']))) . '</p>';
    $filas = [];
    foreach ($p['d']['rubrica'] as $c => $dist) {
        $n = array_sum($dist);
        $filas[] = [s($c . '. ' . (nucleo_proyecto_doc::RUBRICA[$c]['nombre'] ?? '')), $p100(T::pct($dist[1] ?? 0, $n)),
            $p100(T::pct($dist[2] ?? 0, $n)), $p100(T::pct($dist[3] ?? 0, $n)), $p100(T::pct($dist[4] ?? 0, $n))];
    }
    echo $tab([$g('nc_criterios'), nucleo_pdp::NIVELES_RUBRICA[1], nucleo_pdp::NIVELES_RUBRICA[2], nucleo_pdp::NIVELES_RUBRICA[3],
        nucleo_pdp::NIVELES_RUBRICA[4]], $filas);

    // E. PDP y apoyos.
    echo $h3($g('nc_tablero_e'));
    $filas = [];
    foreach ($p['e']['metas'] as $d => $prio) {
        $filas[] = [$dim($d), (int) ($prio['alta'] ?? 0), (int) ($prio['media'] ?? 0), (int) ($prio['profundizacion'] ?? 0)];
    }
    echo $tab([$g('nc_pdp_col_dimension'), $g('nc_pdp_prioridad_alta'), $g('nc_pdp_prioridad_media'), $g('nc_pdp_prioridad_profundizacion')],
        $filas);
    $totalest = array_sum($p['e']['estados']);
    echo '<p class="small">' . s(implode(' · ', array_map(static function($e, $k) use ($totalest, $p100) {
        return get_string('nc_pdp_estado_' . $e, 'local_chatbot') . ': ' . $p100(T::pct($k, $totalest));
    }, array_keys($p['e']['estados']), $p['e']['estados']))) . '</p>';
    echo '<p class="small">' . $g('nc_tablero_plazos', (object) ['pct' => $p100($p['e']['plazos']['pct']), 'vencidas' => $p['e']['plazos']['vencidas']])
        . '</p>';
    $filas = [];
    foreach ($p['e']['apoyos'] as $t => $x) {
        $extra = $t === 'microcapsula' ? $g('nc_tablero_micro', $p100(T::pct($p['e']['micro']['correctas'], $p['e']['micro']['respuestas'])))
            : ($t === 'desafio' ? $g('nc_tablero_desafios', $p100(T::pct($p['e']['desafios']['logrados'], $p['e']['desafios']['publicados']))) : '');
        $filas[] = [$g('nc_pdp_apoyo_' . $t), $x['publicados'], $p100(T::pct($x['abiertos'], $x['publicados'])), $extra];
    }
    echo $tab([$g('nc_pdp_apoyo'), $g('nc_tablero_publicados'), $g('nc_tablero_abiertos'), ''], $filas);
    echo '<p class="small">' . $g('nc_tablero_preferencias') . ' ' . s(implode(' · ', array_map(static function($k, $n) use ($p) {
        return (nucleo_pdp::PREFERENCIAS[$k] ?? $k) . ': ' . T::pct($n, $p['e']['con_pdp']) . ' %';
    }, array_keys($p['e']['preferencias']), $p['e']['preferencias']))) . '</p>';

    // F. Articulacion con los Modulos 2 y 3.
    echo $h3($g('nc_tablero_f'));
    echo '<p class="small">' . $g('nc_tablero_paso_m2', (object) ['pct' => $p100($p['f']['pct_paso_m2']), 'dias' => $num($p['f']['dias_m2']),
        'confirmadas' => $p100($p['f']['pct_confirmadas'])]) . '</p>';
    $filas = [];
    foreach ($p['f']['actualizaciones'] as $fuente => $es) {
        $total = array_sum($es);
        $partes = [];
        foreach ($es as $e => $k) {
            $partes[] = get_string($e === 'pendiente' ? 'nc_tablero_pendiente' : 'nc_art_estado_' . $e, 'local_chatbot') . ': ' . $p100(T::pct($k, $total));
        }
        $filas[] = [s(nucleo_articulacion::FUENTES[$fuente] ?? $fuente), $total, s(implode(' · ', $partes))];
    }
    echo $tab([$g('nc_art_col_fuente'), $g('nc_tablero_cantidad'), $g('nc_tablero_resultado')], $filas);
    $filas = [];
    foreach ($p['f']['diseno'] as $k => $prom) {
        $filas[] = [$k >= 3 ? '3 o más' : $k, $p['f']['diseno_n'][$k], $num($prom)];
    }
    if ($filas) {
        echo '<p class="small fw-medium mb-1">' . $g('nc_tablero_diseno') . '</p>'
            . $tab([$g('nc_tablero_d_inicial'), $g('nc_tablero_personas_col'), $g('nc_tablero_puntaje_etapa8')], $filas);
    }
} else {
    // ---------------------------------------------------------------------------------------------------------------------
    // Calidad del agente (grupo G y alertas de la seccion 5), con la revision experta de una muestra de proyectos.
    // ---------------------------------------------------------------------------------------------------------------------
    $revisar = optional_param('revisar', 0, PARAM_INT);
    if ($revisar) {
        $pr = $DB->get_record('local_chatbot_nucleo_proyecto', ['id' => $revisar, 'courseid' => $courseid, 'estado' => nucleo::EVALUADO]);
        if (!$pr) {
            echo $OUTPUT->notification($g('nc_tablero_revision_falta'), 'warning');
        } else {
            // Revision a ciegas: la persona del equipo no ve los niveles del asistente ni el nombre de la persona.
            echo '<p><a class="btn btn-sm btn-outline-secondary" href="' . $url('agente')->out() . '">← ' . $g('nc_tablero_agente') . '</a></p>'
                . '<h3 class="h5">' . $g('nc_tablero_revisar_titulo', (int) $pr->id) . '</h3><p class="small text-muted">'
                . $g('nc_tablero_revisar_ayuda') . '</p><div class="card card-body bg-light small mb-3" style="white-space: pre-wrap;">'
                . s(nucleo_proyecto::to_text((array) json_decode((string) $pr->datos, true))) . '</div>';
            echo '<form method="post" action="' . $url('agente')->out(false) . '"><input type="hidden" name="sesskey" value="' . sesskey()
                . '"><input type="hidden" name="action" value="revision"><input type="hidden" name="proyecto" value="' . (int) $pr->id . '">';
            foreach (nucleo_proyecto_doc::RUBRICA as $c => $r) {
                echo '<fieldset class="border rounded p-2 mb-2"><legend class="fs-6 fw-medium float-none w-auto px-1">' . $c . '. '
                    . s($r['nombre']) . '</legend>';
                foreach ([4, 3, 2, 1] as $nv) {
                    echo '<div class="form-check"><input class="form-check-input" type="radio" name="n' . $c . '" value="' . $nv . '" id="r' . $c
                        . '_' . $nv . '" required><label class="form-check-label small" for="r' . $c . '_' . $nv . '"><strong>'
                        . nucleo_pdp::NIVELES_RUBRICA[$nv] . ':</strong> ' . s($r['niveles'][$nv]) . '</label></div>';
                }
                echo '</fieldset>';
            }
            echo '<label class="form-label small" for="rev_com">' . $g('nc_tablero_revisar_comentario') . '</label><textarea '
                . 'class="form-control form-control-sm mb-2" rows="2" id="rev_com" name="comentario"></textarea><button class="btn btn-primary" '
                . 'type="submit">' . $g('nc_tablero_revisar_guardar') . '</button></form>';
        }
        echo $OUTPUT->footer();
        exit;
    }

    $ahora = time();
    $periodo = $filtros['periodo'];
    $desde = T::period_start($periodo, $ahora);
    echo '<form method="get" action="' . $url('agente')->out_omit_querystring() . '" class="row g-2 align-items-end mb-3"><input type="hidden" '
        . 'name="courseid" value="' . $courseid . '"><input type="hidden" name="vista" value="agente"><div class="col-auto"><label '
        . 'class="form-label small mb-0" for="f_periodo">' . $g('nc_tablero_f_periodo') . '</label><select class="form-select form-select-sm" '
        . 'id="f_periodo" name="periodo"><option value="todo">' . $g('nc_tablero_todos') . '</option>';
    foreach (array_keys(T::PERIODOS) as $pp) {
        echo '<option value="' . $pp . '"' . ($periodo === $pp ? ' selected' : '') . '>' . $g('nc_tablero_periodo_' . $pp) . '</option>';
    }
    echo '</select></div><div class="col-auto"><button class="btn btn-sm btn-primary" type="submit">' . $g('nc_tablero_filtrar')
        . '</button></div></form>';
    $hechos = array_values(array_filter(T::load_facts($courseid), static function($h) use ($desde) {
        return $desde === 0 || $h['actividad'] >= $desde;
    }));
    $a = T::agent($hechos, T::reviews($courseid, $desde), T::surveys($courseid, $desde, $ahora + 1));
    $previo = null;
    if ($desde > 0) {
        $previo = T::survey_stats(T::surveys($courseid, $desde - ($ahora - $desde), $desde), 0)['indice'];
    }
    echo '<p class="small text-muted">' . $g('nc_tablero_anonimo') . '</p>';

    // Alertas (seccion 5).
    $alertas = T::alerts($a, $previo);
    if ($alertas) {
        echo '<div class="alert alert-danger"><strong>' . $g('nc_tablero_alertas') . '</strong><ul class="mb-0">';
        foreach ($alertas as $al) {
            $x = $al['a'] + ['producto' => '', 'tipos' => []];
            echo '<li>' . s(get_string('nc_tal_' . $al['tipo'], 'local_chatbot', (object) [
                'indice' => $num($x['indice'] ?? null), 'previo' => $num($x['previo'] ?? null), 'n' => (int) ($x['n'] ?? 0),
                'promedio' => $num($x['promedio'] ?? null), 'pct' => (int) ($x['pct'] ?? 0),
                'producto' => $x['producto'] !== '' ? get_string('nc_tablero_producto_' . $x['producto'], 'local_chatbot') : '',
                'tipos' => implode(', ', array_map(static function($t) {
                    return T::ERRORES[$t] ?? $t;
                }, (array) $x['tipos']))])) . '</li>';
        }
        echo '</ul></div>';
    }

    // G1. Solicitudes de ajuste por producto.
    echo $h3($g('nc_tablero_ajustes'));
    $filas = [];
    foreach ($a['ajustes'] as $prod => $x) {
        $filas[] = [$g('nc_tablero_producto_' . $prod), $x['solicitudes'], $x['paginas'], $p100($x['pct']), $p100($x['pct_regla'])];
    }
    echo $tab([$g('nc_tablero_producto'), $g('nc_tablero_solicitudes'), $g('nc_tablero_paginas'), '%', $g('nc_tablero_regla')], $filas);
    if ($a['motivos']) {
        echo '<details class="small mb-2"><summary>' . $g('nc_tablero_motivos') . '</summary><ul class="mb-0">';
        foreach ($a['motivos'] as $mo) {
            echo '<li><strong>' . $g('nc_tablero_producto_' . $mo['producto']) . ':</strong> ' . s(\core_text::substr($mo['motivo'], 0, 200))
                . ($mo['regla'] ? ' <em>(' . $g('nc_tablero_regla') . ')</em>' : '') . '</li>';
        }
        echo '</ul></details>';
    }

    // G2. Marcas [REVISAR] corregidas por producto.
    echo $h3($g('nc_tablero_marcas'));
    $filas = [];
    foreach ($a['marcas'] as $prod => $x) {
        if ($x['publicadas']) {
            $filas[] = [$g('nc_tablero_producto_' . $prod), $x['publicadas'], $x['confirmadas'], $x['corregidas'], $p100($x['pct'])];
        }
    }
    echo $tab([$g('nc_tablero_producto'), $g('nc_tablero_publicadas'), $g('nc_tablero_confirmadas'), $g('nc_tablero_corregidas'),
        $g('nc_tablero_pct_corregidas')], $filas);

    // G3. Propuestas aceptadas sin cambios.
    echo $h3($g('nc_tablero_aceptadas'));
    echo '<p class="small">' . $g('nc_tablero_aceptadas_resumen', (object) ['pct' => $p100($a['aceptadas']['pct']),
        'metas' => $p100($a['aceptadas']['metas']['pct']), 'articulacion' => $p100($a['aceptadas']['articulacion']['pct'])]) . '</p>';

    // G4. Calibracion del proyecto (revision experta de una muestra).
    echo $h3($g('nc_tablero_calibracion'));
    echo '<p class="small">' . $g('nc_tablero_calibracion_resumen', (object) ['revisados' => $a['calibracion']['revisados'],
        'pct' => $p100($a['calibracion']['pct'])]) . '</p>';
    $muestra = T::review_sample($courseid, 10);
    if ($muestra) {
        echo '<ul class="small">';
        foreach ($muestra as $m) {
            echo '<li>' . $g('nc_tablero_revisar_titulo', (int) $m->id) . ' · ' . userdate((int) $m->timemodified,
                get_string('strftimedate', 'core_langconfig')) . ' · <a href="' . $url('agente', ['revisar' => (int) $m->id])->out() . '">'
                . $g('nc_tablero_revisar') . '</a></li>';
        }
        echo '</ul>';
    }

    // G5. Encuesta breve.
    $e = $a['encuesta'];
    echo $h3($g('nc_tablero_encuesta'));
    echo '<p class="small">' . $g('nc_tablero_encuesta_resumen', (object) ['n' => $e['n'], 'tasa' => $p100($e['tasa']),
        'indice' => $num($e['indice']), 'errores' => $p100($e['pct_errores'])]) . '</p>';
    $filas = [];
    foreach (T::ENCUESTA as $n => $q) {
        $filas[] = [$n . '. ' . s($q[1]), $num($e['promedios'][$n])];
    }
    echo $tab([$g('nc_tablero_pregunta'), $g('nc_tablero_media')], $filas);
    if ($e['errores']) {
        echo '<p class="small">' . s(implode(' · ', array_map(static function($t, $k) {
            return T::ERRORES[$t] . ': ' . $k;
        }, array_keys($e['tipos']), $e['tipos']))) . '</p>';
    }
    if ($e['comentarios']) {
        echo '<ul class="small">';
        foreach ($e['comentarios'] as $c) {
            echo '<li>' . s($c) . '</li>';
        }
        echo '</ul>';
    }
}
echo $OUTPUT->footer();
