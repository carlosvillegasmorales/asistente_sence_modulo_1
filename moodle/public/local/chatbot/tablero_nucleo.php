<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Modulo 1 «Nucleo del Ecosistema»: tablero con las tres vistas de la Arquitectura (seccion 10).
 *
 * tablero_nucleo.php?courseid=ID[&vista=mio|programa|agente]. «Mi avance» es de la persona; «Programa» (capacidad
 * viewanalytics) y «Calidad del agente» (capacidad managekb) son agregados, sin nombres. Los calculos estan en
 * classes/tablero_nucleo.php (funciones puras).
 *
 * @package local_chatbot
 */

require_once(__DIR__ . '/../../config.php');

use local_chatbot\nucleo;
use local_chatbot\nucleo_instrumento;
use local_chatbot\nucleo_pdp;
use local_chatbot\nucleo_proyecto_doc;
use local_chatbot\ruta_nucleo;
use local_chatbot\tablero_nucleo;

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
$url = static function(string $v) use ($courseid): moodle_url {
    return new moodle_url('/local/chatbot/tablero_nucleo.php', ['courseid' => $courseid, 'vista' => $v]);
};
$PAGE->set_url($url($vista));
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('nc_tablero', 'local_chatbot'));
$PAGE->set_heading(format_string($course->fullname));

echo $OUTPUT->header();
if (!nucleo::active($courseid) || !\local_chatbot\ux::on('tableronucleo')) {
    echo $OUTPUT->notification(get_string('nc_disabled', 'local_chatbot'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$tab = static function(array $cabecera, array $filas): string {
    $html = '<div class="table-responsive"><table class="table table-sm table-bordered small align-top"><thead class="table-light"><tr>';
    foreach ($cabecera as $c) {
        $html .= '<th scope="col">' . $c . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($filas as $f) {
        $html .= '<tr><td>' . implode('</td><td>', $f) . '</td></tr>';
    }
    return $html . '</tbody></table></div>';
};
$pct = static function(int $n, int $total): string {
    return $n . ($total > 0 ? ' (' . (int) round(100 * $n / $total) . ' %)' : '');
};
$dim = static function(string $d): string {
    return s($d . '. ' . (nucleo_instrumento::DIMENSIONES[$d] ?? ''));
};
$nivel = static function(string $n): string {
    return $n !== '' ? get_string('nc_nivel_' . $n, 'local_chatbot') : '—';
};

echo '<div class="chatbot-backtocourse"><a class="chatbot-backbtn" href="' . (new moodle_url('/local/chatbot/nucleo.php',
    ['courseid' => $courseid]))->out() . '"><span class="chatbot-backbtn-arrow" aria-hidden="true">←</span>'
    . get_string('nc_tablero_volver', 'local_chatbot') . '</a></div>';
echo $OUTPUT->heading(get_string('nc_tablero', 'local_chatbot'), 2);
echo '<ul class="nav nav-tabs mb-3">';
foreach (['mio' => true, 'programa' => $programa, 'agente' => $agente] as $v => $ok) {
    if ($ok) {
        echo '<li class="nav-item"><a class="nav-link' . ($v === $vista ? ' active' : '') . '" href="' . $url($v)->out() . '">'
            . get_string('nc_tablero_' . $v, 'local_chatbot') . '</a></li>';
    }
}
echo '</ul>';

if ($vista === 'mio') {
    $h = tablero_nucleo::load_facts($courseid, [(int) $USER->id])[(int) $USER->id] ?? null;
    if (!$h) {
        echo $OUTPUT->notification(get_string('nc_tablero_sin_datos', 'local_chatbot'), 'info');
    } else {
        // Avisos de pendientes.
        $avisos = tablero_nucleo::notices($h, time(), tablero_nucleo::plazos());
        if ($avisos) {
            echo '<div class="alert alert-warning"><strong>' . get_string('nc_tablero_avisos', 'local_chatbot') . '</strong><ul class="mb-0">';
            foreach ($avisos as $a) {
                echo '<li>' . s(tablero_nucleo::notice_text($a)) . '</li>';
            }
            echo '</ul></div>';
        }
        echo '<p>' . get_string('nc_tablero_siguiente', 'local_chatbot') . ' <strong>' . s(ruta_nucleo::next_text($h['siguiente']))
            . '</strong></p>';
        // Avance por pestana y etapa.
        echo '<h3 class="h5">' . get_string('nc_tablero_avance', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach (nucleo::PESTANAS as $n => $clave) {
            $estado = $n === 6 ? ($h['cerrado'] ? 'nc_tablero_abierta' : 'nc_tablero_pendiente')
                : ($h['pasos'][$n] ? 'nc_tablero_hecha' : 'nc_tablero_pendiente');
            $detalle = '';
            if ($n === 3) {
                $partes = [];
                for ($u = 1; $u <= nucleo::UNIDADES; $u++) {
                    $partes[] = get_string('nc_unit', 'local_chatbot', $u) . ': ' . count(array_unique($h['etapas'][$u] ?? [])) . '/3'
                        . (in_array($u, $h['unidades'], true) ? ' + quiz' : '');
                }
                $detalle = implode(' · ', $partes);
            }
            $filas[] = [s(get_string('nc_tab' . $n, 'local_chatbot')), get_string($estado, 'local_chatbot'), s($detalle)];
        }
        echo $tab([get_string('nc_tablero_pestana', 'local_chatbot'), get_string('nc_pdp_estado', 'local_chatbot'),
            get_string('nc_tablero_detalle', 'local_chatbot')], $filas);
        // Nivel por dimension.
        if ($h['niveles']) {
            echo '<h3 class="h5">' . get_string('nc_tablero_niveles', 'local_chatbot') . '</h3>';
            $filas = [];
            foreach ($h['niveles'] as $d => $n) {
                $filas[] = [$dim($d), $nivel($n), s(implode('; ', array_map(static function($a) {
                    return get_string('nc_alerta_' . $a, 'local_chatbot');
                }, $h['alertas'][$d] ?? [])) . (in_array($d, $h['prioridades'], true) ? ' · ' . get_string('nc_tablero_prioridad',
                    'local_chatbot') : ''))];
            }
            echo $tab([get_string('nc_pdp_col_dimension', 'local_chatbot'), get_string('nc_matriz_final', 'local_chatbot'),
                get_string('nc_matriz_alerta', 'local_chatbot')], $filas);
        }
        // Quizzes por criterio.
        if ($h['quiz']) {
            echo '<h3 class="h5">' . get_string('nc_tablero_quiz', 'local_chatbot') . '</h3>';
            $filas = [];
            foreach ($h['quiz'] as $c => $x) {
                $filas[] = [s($c), $x['brecha'] ? get_string('nc_tablero_brecha_si', 'local_chatbot', implode(', ', $x['incorrectas']))
                    : get_string('nc_tablero_brecha_no', 'local_chatbot')];
            }
            echo $tab([get_string('nc_criterios', 'local_chatbot'), get_string('nc_pdp_col_brecha', 'local_chatbot')], $filas);
        }
        // Proyecto integrador.
        echo '<h3 class="h5">' . get_string('nc_tab4', 'local_chatbot') . '</h3>';
        if ($h['proyecto']['evaluado']) {
            $filas = [];
            foreach ($h['proyecto']['niveles'] as $c => $n) {
                $filas[] = [s($c . '. ' . (nucleo_proyecto_doc::RUBRICA[$c]['nombre'] ?? '')), s(nucleo_pdp::NIVELES_RUBRICA[$n] ?? '')];
            }
            echo '<p class="small">' . get_string('nc_tablero_proyecto', 'local_chatbot', (object) ['total' => $h['proyecto']['total'],
                'banda' => s($h['proyecto']['banda']), 'versiones' => $h['proyecto']['versiones']]) . '</p>'
                . $tab([get_string('nc_criterios', 'local_chatbot'), get_string('nc_matriz_final', 'local_chatbot')], $filas);
        } else {
            echo '<p class="small text-muted">' . get_string('nc_tablero_sin_proyecto', 'local_chatbot') . '</p>';
        }
        // Metas del PDP.
        echo '<h3 class="h5">' . get_string('nc_tablero_metas', 'local_chatbot') . '</h3>';
        if ($h['pdp']['estado'] !== '') {
            echo '<p class="small">' . get_string('nc_tablero_metas_resumen', 'local_chatbot', (object) ($h['pdp'] + ['validado' =>
                get_string($h['pdp']['estado'] === nucleo::VALIDADO ? 'nc_tablero_pdp_validado' : 'nc_tablero_pdp_propuesta',
                'local_chatbot')])) . '</p>';
        } else {
            echo '<p class="small text-muted">' . get_string('nc_tablero_sin_pdp', 'local_chatbot') . '</p>';
        }
    }
} else {
    $hechos = array_values(tablero_nucleo::load_facts($courseid));
    echo '<p class="small text-muted">' . get_string('nc_tablero_anonimo', 'local_chatbot') . '</p>';
    if ($vista === 'programa') {
        $p = tablero_nucleo::program($hechos, count(\local_chatbot\tablero_m2::enrolled($courseid)));
        echo '<p>' . get_string('nc_tablero_personas', 'local_chatbot', (object) ['n' => $p['personas'], 'inscritos' => $p['inscritos']])
            . '</p>';
        echo '<h3 class="h5">' . get_string('nc_tablero_finalizacion', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach ($p['pestanas'] as $n => $k) {
            $filas[] = [s(get_string($n === 6 ? 'nc_tablero_cerrado' : 'nc_tab' . $n, 'local_chatbot')), $pct($k, $p['personas'])];
        }
        echo $tab([get_string('nc_tablero_pestana', 'local_chatbot'), get_string('nc_tablero_personas_col', 'local_chatbot')], $filas);
        echo '<h3 class="h5">' . get_string('nc_tablero_niveles', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach ($p['niveles'] as $d => $dist) {
            $als = [];
            foreach ($p['alertas'][$d] ?? [] as $a => $k) {
                $als[] = get_string('nc_alerta_' . $a, 'local_chatbot') . ': ' . $k;
            }
            $filas[] = [$dim($d), (int) ($dist['inicial'] ?? 0), (int) ($dist['intermedio'] ?? 0), (int) ($dist['avanzado'] ?? 0),
                s(implode('; ', $als))];
        }
        echo $tab([get_string('nc_pdp_col_dimension', 'local_chatbot'), get_string('nc_nivel_inicial', 'local_chatbot'),
            get_string('nc_nivel_intermedio', 'local_chatbot'), get_string('nc_nivel_avanzado', 'local_chatbot'),
            get_string('nc_matriz_alerta', 'local_chatbot')], $filas);
        echo '<h3 class="h5">' . get_string('nc_tablero_quiz_programa', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach ($p['quiz'] as $c => $x) {
            $filas[] = [s($c), $pct((int) $x['brecha'], (int) $x['respondieron'])];
        }
        echo $filas ? $tab([get_string('nc_criterios', 'local_chatbot'), get_string('nc_tablero_con_brecha', 'local_chatbot')], $filas)
            : '<p class="small text-muted">' . get_string('nc_tablero_sin_datos_aun', 'local_chatbot') . '</p>';
        echo '<h3 class="h5">' . get_string('nc_tablero_rubrica', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach ($p['rubrica'] as $c => $dist) {
            $filas[] = [s($c . '. ' . (nucleo_proyecto_doc::RUBRICA[$c]['nombre'] ?? '')), (int) ($dist[1] ?? 0), (int) ($dist[2] ?? 0),
                (int) ($dist[3] ?? 0), (int) ($dist[4] ?? 0), $p['medias'][$c] === null ? '—' : str_replace('.', ',', (string) $p['medias'][$c])];
        }
        if ($filas) {
            echo $tab([get_string('nc_criterios', 'local_chatbot'), nucleo_pdp::NIVELES_RUBRICA[1], nucleo_pdp::NIVELES_RUBRICA[2],
                nucleo_pdp::NIVELES_RUBRICA[3], nucleo_pdp::NIVELES_RUBRICA[4],
                get_string('nc_tablero_media', 'local_chatbot')], $filas);
            echo '<p class="small">' . s(implode(' · ', array_map(static function($b, $k) {
                return $b . ': ' . $k;
            }, array_keys($p['bandas']), $p['bandas']))) . ' · ' . get_string('nc_tablero_revisadas', 'local_chatbot', $p['revisadas']) . '</p>';
        } else {
            echo '<p class="small text-muted">' . get_string('nc_tablero_sin_datos_aun', 'local_chatbot') . '</p>';
        }
        echo '<h3 class="h5">' . get_string('nc_tablero_metas', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach ($p['metas'] as $k => $n) {
            $filas[] = [get_string('nc_tablero_metas_' . $k, 'local_chatbot'), (int) $n];
        }
        echo $tab([get_string('nc_pdp_estado', 'local_chatbot'), get_string('nc_tablero_cantidad', 'local_chatbot')], $filas);
    } else {
        $a = tablero_nucleo::agent($hechos);
        echo '<h3 class="h5">' . get_string('nc_tablero_ajustes', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach ($a['ajustes'] as $g => $n) {
            $filas[] = [get_string('nc_tablero_producto_' . $g, 'local_chatbot'), (int) $n];
        }
        echo $filas ? $tab([get_string('nc_tablero_producto', 'local_chatbot'), get_string('nc_tablero_cantidad', 'local_chatbot')], $filas)
            : '<p class="small text-muted">' . get_string('nc_tablero_sin_datos_aun', 'local_chatbot') . '</p>';
        echo '<h3 class="h5">' . get_string('nc_tablero_marcas', 'local_chatbot') . '</h3><p class="small">'
            . get_string('nc_tablero_marcas_resumen', 'local_chatbot', (object) ['confirmadas' => $a['marcas']['confirmadas'],
                'corregidas' => $a['marcas']['corregidas'], 'pendientes' => $a['marcas']['pendientes'],
                'pct' => $a['marcas']['pct_corregidas'] === null ? '—' : $a['marcas']['pct_corregidas'] . ' %']) . '</p>';
        echo '<h3 class="h5">' . get_string('nc_tablero_articulacion', 'local_chatbot') . '</h3>';
        $filas = [];
        foreach ($a['articulacion'] as $e => $n) {
            $filas[] = [get_string($e === 'pendiente' ? 'nc_tablero_pendiente' : 'nc_art_estado_' . $e, 'local_chatbot'), (int) $n];
        }
        echo $filas ? $tab([get_string('nc_pdp_estado', 'local_chatbot'), get_string('nc_tablero_cantidad', 'local_chatbot')], $filas)
            : '<p class="small text-muted">' . get_string('nc_tablero_sin_datos_aun', 'local_chatbot') . '</p>';
        echo '<h3 class="h5">' . get_string('nc_tablero_utilidad', 'local_chatbot') . '</h3><p class="small">'
            . get_string('nc_tablero_utilidad_resumen', 'local_chatbot', (object) ['n' => $a['utilidad']['n'],
                'media' => $a['utilidad']['media'] === null ? '—' : str_replace('.', ',', (string) $a['utilidad']['media'])]) . '</p>';
        if ($a['utilidad']['n']) {
            $filas = [];
            foreach ($a['utilidad']['distribucion'] as $u => $n) {
                $filas[] = [get_string('nc_encuesta_' . $u, 'local_chatbot'), (int) $n];
            }
            echo $tab([get_string('nc_tablero_utilidad', 'local_chatbot'), get_string('nc_tablero_cantidad', 'local_chatbot')], $filas);
            if ($a['utilidad']['comentarios']) {
                echo '<ul class="small">';
                foreach ($a['utilidad']['comentarios'] as $c) {
                    echo '<li>' . s($c) . '</li>';
                }
                echo '</ul>';
            }
        }
    }
}
echo $OUTPUT->footer();
