<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema»: HTML de los formularios de las pestanas (ficha de perfil y diagnostico). Devuelve texto;
 * la pagina (nucleo.php) arma el <form> y los botones. Los textos de los campos vienen de nucleo_perfil y nucleo_instrumento
 * (textuales del documento 3); los rotulos de la interfaz, de las cadenas del plugin.
 */
class nucleo_form {

    /**
     * Un campo de la ficha de perfil.
     *
     * @param array $c Campo de nucleo_perfil::sections().
     * @param array $datos Ficha guardada.
     * @param bool $falta Si se marca como pendiente.
     * @return string
     */
    public static function field(array $c, array $datos, bool $falta = false): string {
        $id = $c['id'];
        $rotulo = $c['num'] . '. ' . $c['label'];
        $opcional = !empty($c['opcional']) ? ' <span class="fw-normal text-muted">(' . get_string('nc_optional', 'local_chatbot')
            . ')</span>' : '';
        $html = '<div class="mb-3 pb-3 border-bottom' . ($falta ? ' nucleo-falta' : '') . '" id="campo-' . s($id) . '">';
        if (in_array($c['tipo'], [nucleo_perfil::T_UNA, nucleo_perfil::T_VARIAS], true)) {
            $varias = $c['tipo'] === nucleo_perfil::T_VARIAS;
            $html .= '<fieldset><legend class="fs-6 fw-medium mb-1">' . s($rotulo) . $opcional . '</legend>';
            if (!empty($c['ayuda'])) {
                $html .= '<p class="small text-muted mb-2">' . s($c['ayuda']) . '</p>';
            }
            $elegidos = (array) ($datos[$id] ?? []);
            foreach ($c['opciones'] as $k => $texto) {
                $domid = 'f_' . $id . '_' . $k;
                $html .= '<div class="form-check"><input class="form-check-input" type="' . ($varias ? 'checkbox' : 'radio')
                    . '" name="' . $id . ($varias ? '[]' : '') . '" id="' . $domid . '" value="' . s($k) . '"'
                    . (in_array($k, $elegidos, true) ? ' checked' : '') . '>'
                    . '<label class="form-check-label small" for="' . $domid . '">' . s($texto) . '</label>';
                if (!empty($c['otro']) && $k === $c['otro']) {
                    $html .= '<input type="text" class="form-control form-control-sm mt-1" style="max-width: 420px;" name="'
                        . $id . '_otro" maxlength="' . nucleo_perfil::LARGO_TEXTO . '" aria-label="' . s($texto)
                        . '" placeholder="' . s(get_string('nc_other_placeholder', 'local_chatbot')) . '" value="'
                        . s($datos[$id . '_otro'] ?? '') . '">';
                }
                $html .= '</div>';
            }
            return $html . '</fieldset></div>';
        }
        $domid = 'f_' . $id;
        $html .= '<label class="form-label fw-medium mb-1" for="' . $domid . '">' . s($rotulo) . $opcional . '</label>';
        if (!empty($c['ayuda'])) {
            $html .= '<p class="small text-muted mb-2">' . s($c['ayuda']) . '</p>';
        }
        $valor = s((string) ($datos[$id] ?? ''));
        if ($c['tipo'] === nucleo_perfil::T_PARRAFO) {
            $html .= '<textarea class="form-control" id="' . $domid . '" name="' . $id . '" rows="3" maxlength="'
                . nucleo_perfil::LARGO_PARRAFO . '">' . $valor . '</textarea>';
        } else if ($c['tipo'] === nucleo_perfil::T_NUMERO) {
            $html .= '<input type="number" min="0" step="1" class="form-control" style="max-width: 200px;" id="' . $domid
                . '" name="' . $id . '" value="' . $valor . '">';
        } else {
            $html .= '<input type="text" class="form-control" id="' . $domid . '" name="' . $id . '" maxlength="'
                . nucleo_perfil::LARGO_TEXTO . '" value="' . $valor . '">';
        }
        return $html . '</div>';
    }

    /**
     * La ficha de perfil completa, por bloques.
     *
     * @param array $datos
     * @param string[] $faltan ids pendientes (se marcan).
     * @return string
     */
    public static function profile(array $datos, array $faltan = []): string {
        $html = '';
        foreach (nucleo_perfil::sections() as $s) {
            $html .= '<h4 class="h5 mt-4 mb-3">' . s($s['titulo']) . '</h4>';
            foreach ($s['campos'] as $c) {
                $html .= self::field($c, $datos, in_array($c['id'], $faltan, true) || in_array($c['id'] . '_otro', $faltan, true));
            }
        }
        return $html;
    }

    /**
     * El instrumento diagnostico: presentacion, partes A a D (escala 1 a 5) con sus preguntas opcionales, parte E, parte F y
     * pregunta final.
     *
     * @param array $datos Respuestas guardadas (nucleo_diagnostico::clean()).
     * @param string[] $faltan Claves pendientes (se marcan).
     * @return string
     */
    public static function diagnostic(array $datos, array $faltan = []): string {
        $html = '';
        foreach (nucleo_instrumento::PRESENTACION as $p) {
            $html .= '<p>' . s($p) . '</p>';
        }
        foreach (nucleo_instrumento::PARTES as $letra => $parte) {
            $html .= '<h4 class="h5 mt-4 mb-2">' . get_string('nc_diag_parte', 'local_chatbot', $letra) . ' · ' . s($parte['titulo'])
                . '</h4><div class="table-responsive"><table class="table table-sm align-middle nucleo-escala"><thead><tr>'
                . '<th scope="col">' . get_string('nc_diag_afirmacion', 'local_chatbot') . '</th>';
            foreach (nucleo_diagnostico::ESCALA as $v => $txt) {
                $html .= '<th scope="col" class="text-center small" style="width: 74px;">' . $v . '<br><span class="fw-normal">'
                    . s($txt) . '</span></th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach (nucleo_instrumento::ITEMS as $n => $it) {
                if ($it['parte'] !== $letra) {
                    continue;
                }
                $falta = in_array('i' . $n, $faltan, true);
                $html .= '<tr' . ($falta ? ' class="nucleo-falta"' : '') . ' id="item-' . $n . '"><td class="small">' . $n . '. '
                    . s($it['texto']) . '</td>';
                foreach (array_keys(nucleo_diagnostico::ESCALA) as $v) {
                    $html .= '<td class="text-center"><input class="form-check-input" type="radio" name="i' . $n . '" value="' . $v
                        . '" aria-label="' . s($n . '. ' . nucleo_diagnostico::ESCALA[$v]) . '"'
                        . ((int) ($datos['i' . $n] ?? 0) === $v ? ' checked' : '') . '></td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table></div>';
            if ($parte['pregunta'] !== '') {
                $k = 'abierta_' . strtolower($letra);
                $html .= '<label class="form-label small fw-medium" for="f_' . $k . '">' . get_string('nc_diag_opcional', 'local_chatbot')
                    . ' ' . s($parte['pregunta']) . '</label><textarea class="form-control mb-3" rows="2" id="f_' . $k . '" name="'
                    . $k . '" maxlength="' . nucleo_diagnostico::LARGO . '">' . s($datos[$k] ?? '') . '</textarea>';
            }
        }
        $html .= '<h4 class="h5 mt-4 mb-2">' . get_string('nc_diag_parte', 'local_chatbot', 'E') . ' · '
            . get_string('nc_diag_situaciones', 'local_chatbot') . '</h4><p class="small">' . s(nucleo_instrumento::INSTRUCCION_E) . '</p>';
        foreach (nucleo_instrumento::SITUACIONES as $sid => $sit) {
            $k = strtolower($sid);
            $falta = in_array($k, $faltan, true);
            $html .= '<fieldset class="mb-3 p-3 border rounded' . ($falta ? ' nucleo-falta' : '') . '" id="sit-' . $k . '">'
                . '<legend class="fs-6 fw-medium">' . $sid . '. ' . s($sit['enunciado']) . '</legend>';
            foreach ($sit['alternativas'] as $letra => $texto) {
                $domid = 'f_' . $k . '_' . $letra;
                $html .= '<div class="form-check mb-1"><input class="form-check-input" type="radio" name="' . $k . '" id="' . $domid
                    . '" value="' . $letra . '"' . (($datos[$k] ?? '') === $letra ? ' checked' : '') . '><label class="form-check-label small" for="'
                    . $domid . '">' . $letra . ') ' . s($texto) . '</label></div>';
            }
            $html .= '</fieldset>';
        }
        $html .= '<h4 class="h5 mt-4 mb-2">' . get_string('nc_diag_parte', 'local_chatbot', 'F') . ' · '
            . get_string('nc_diag_priorizacion', 'local_chatbot') . '</h4><fieldset' . (in_array('f_max', $faltan, true)
            ? ' class="nucleo-falta"' : '') . ' id="parte-f"><legend class="small">' . s(nucleo_instrumento::INSTRUCCION_F) . '</legend>';
        foreach (nucleo_instrumento::DIMENSIONES as $d => $nombre) {
            $html .= '<div class="form-check"><input class="form-check-input" type="checkbox" name="f[]" id="f_' . $d . '" value="' . $d
                . '"' . (in_array($d, (array) ($datos['f'] ?? []), true) ? ' checked' : '') . '><label class="form-check-label small" for="f_'
                . $d . '">' . $d . '. ' . s($nombre) . '</label></div>';
        }
        $html .= '</fieldset>';
        $html .= '<h4 class="h5 mt-4 mb-2' . (in_array('final', $faltan, true) ? ' nucleo-falta' : '') . '">'
            . get_string('nc_diag_final', 'local_chatbot') . '</h4><label class="form-label small" for="f_final">'
            . s(nucleo_instrumento::PREGUNTA_FINAL) . '</label><textarea class="form-control" rows="4" id="f_final" name="final" maxlength="'
            . nucleo_diagnostico::LARGO . '">' . s($datos['final'] ?? '') . '</textarea>';
        return $html;
    }

    /**
     * Matriz de brechas (calculada por el codigo) y fortalezas.
     *
     * @param array $resultado De nucleo_diagnostico::compute().
     * @return string
     */
    public static function gap_matrix(array $resultado): string {
        $html = '<div class="table-responsive"><table class="table table-sm table-bordered align-middle"><thead class="table-light"><tr>';
        foreach (['dimension', 'declarado', 'demostrado', 'final', 'alerta', 'prioridad'] as $col) {
            $html .= '<th scope="col" class="small">' . get_string('nc_matriz_' . $col, 'local_chatbot') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ((array) ($resultado['dimensiones'] ?? []) as $d => $x) {
            $alertas = array_map(static function($a) {
                return get_string('nc_alerta_' . $a, 'local_chatbot');
            }, (array) $x['alertas']);
            $html .= '<tr><td class="small">' . $d . '. ' . s($x['nombre']) . '</td>'
                . '<td class="small">' . get_string('nc_nivel_' . $x['declarado'], 'local_chatbot') . '</td>'
                . '<td class="small">' . get_string('nc_nivel_' . $x['demostrado'], 'local_chatbot') . '</td>'
                . '<td class="small fw-bold">' . get_string('nc_nivel_' . $x['final'], 'local_chatbot') . '</td>'
                . '<td class="small">' . s(implode('; ', $alertas)) . '</td>'
                . '<td class="small text-center">' . ($x['prioridad'] ? (int) $x['prioridad'] : '—') . '</td></tr>';
        }
        $html .= '</tbody></table></div>';
        $fortalezas = (array) ($resultado['fortalezas'] ?? []);
        $html .= '<p class="small"><strong>' . get_string('nc_fortalezas', 'local_chatbot') . ':</strong> ';
        if ($fortalezas) {
            $html .= s(implode('; ', array_map(static function($d) use ($resultado) {
                return $d . '. ' . $resultado['dimensiones'][$d]['nombre'];
            }, $fortalezas)));
        } else {
            $html .= get_string('nc_fortalezas_ninguna', 'local_chatbot');
        }
        return $html . '</p>';
    }

    /**
     * Calendario estimado (calculado por el codigo) en una tabla.
     *
     * @param array $cal De nucleo_perfil::calendar().
     * @return string
     */
    public static function calendar(array $cal): string {
        if (!$cal['filas']) {
            return '';
        }
        $html = '<h4 class="h6 mt-3">' . get_string('nc_calendario', 'local_chatbot', str_replace('.', ',', (string) $cal['horas_semana']))
            . '</h4><div class="table-responsive"><table class="table table-sm table-bordered"><thead class="table-light"><tr><th scope="col">'
            . get_string('nc_calendario_pestana', 'local_chatbot') . '</th><th scope="col">' . get_string('nc_calendario_tiempo', 'local_chatbot')
            . '</th><th scope="col">' . get_string('nc_calendario_semanas', 'local_chatbot') . '</th></tr></thead><tbody>';
        foreach ($cal['filas'] as $p => $f) {
            $html .= '<tr><td>' . get_string('nc_tab' . $p, 'local_chatbot') . '</td><td>' . s(nucleo_asistente::hours_text($f['horas']))
                . ($p === 5 ? ' ' . get_string('nc_calendario_apoyos', 'local_chatbot') : '') . '</td><td>'
                . ($f['desde'] === $f['hasta'] ? $f['desde'] : $f['desde'] . '–' . $f['hasta']) . '</td></tr>';
        }
        return $html . '</tbody></table></div><p class="small text-muted">' . get_string('nc_calendario_total', 'local_chatbot', $cal['semanas'])
            . '</p>';
    }

    /**
     * Sintesis de evidencia del PDP: las ocho dimensiones con el resultado de cada fuente y la brecha (documento 5, 3.1 y 7.1).
     *
     * @param array $evidencia De nucleo_pdp::evidence().
     * @return string
     */
    public static function pdp_evidence(array $evidencia): string {
        $html = '<div class="table-responsive"><table class="table table-sm table-bordered align-middle"><thead class="table-light"><tr>';
        foreach (['dimension', 'diag', 'quiz', 'proyecto', 'brecha'] as $col) {
            $html .= '<th scope="col" class="small">' . get_string('nc_pdp_col_' . $col, 'local_chatbot') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        $sin = '<span class="text-muted">' . get_string('nc_pdp_sin_datos', 'local_chatbot') . '</span>';
        foreach ($evidencia as $d => $e) {
            $c = nucleo_pdp::evidence_cells($e);
            $diag = $c['diag'] !== '' ? get_string('nc_nivel_' . $c['diag'], 'local_chatbot') : $sin;
            if ($c['prioridad']) {
                $diag .= ' <span class="text-muted">(' . get_string('nc_pdp_prioridad_marcada', 'local_chatbot') . ')</span>';
            }
            $html .= '<tr><td class="small">' . s($d . '. ' . (nucleo_instrumento::DIMENSIONES[$d] ?? '')) . '</td>'
                . '<td class="small">' . $diag . '</td>'
                . '<td class="small">' . ($c['quiz'] !== '' ? s($c['quiz']) : $sin) . '</td>'
                . '<td class="small">' . ($c['proyecto'] !== '' ? s($c['proyecto']) : $sin) . '</td>'
                . '<td class="small' . ($c['brecha'] !== '' ? ' fw-bold' : '') . '">' . ($c['brecha'] !== '' ? s($c['brecha']) : '—')
                . '</td></tr>';
        }
        return $html . '</tbody></table></div>';
    }

    /**
     * Registro de versiones del PDP: que cambio, por que y con que evidencia (documento 5, seccion 3.1).
     *
     * @param \stdClass[] $versiones Filas de local_chatbot_nucleo_pdp_ver.
     * @return string
     */
    public static function pdp_versions(array $versiones): string {
        $html = '<div class="table-responsive"><table class="table table-sm table-bordered align-middle"><thead class="table-light"><tr>';
        foreach (['version', 'fecha', 'cambio', 'motivo', 'evidencia', 'origen'] as $col) {
            $html .= '<th scope="col" class="small">' . get_string('nc_pdp_col_' . $col, 'local_chatbot') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach (array_reverse($versiones) as $v) {
            $origen = in_array($v->origen, ['persona', 'asistente', 'desafio', 'articulacion'], true)
                ? get_string('nc_pdp_origen_' . $v->origen, 'local_chatbot') : s((string) $v->origen);
            $html .= '<tr><td class="small text-center">' . (int) $v->version . '</td><td class="small text-nowrap">'
                . userdate((int) $v->timecreated, get_string('strftimedatetimeshort', 'core_langconfig')) . '</td><td class="small">'
                . s((string) $v->cambio) . '</td><td class="small">' . s((string) $v->motivo) . '</td><td class="small">'
                . s((string) $v->evidencia) . '</td><td class="small">' . $origen . '</td></tr>';
        }
        return $html . '</tbody></table></div>';
    }
}
