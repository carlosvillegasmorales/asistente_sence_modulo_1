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
     * Formulario del proyecto integrador, componentes A a G (documento 4.2), con los rotulos, instrucciones, ayudas y apoyos
     * del documento. Va dentro de un <form> con enctype multipart (archivo complementario).
     *
     * @param array $datos Formulario (nucleo_proyecto::clean()).
     * @param string[] $faltan Campos por marcar (autoevaluacion incompleta).
     * @param \stored_file|null $archivo Archivo complementario guardado.
     * @param string $archivourl Enlace al archivo guardado.
     * @return string
     */
    public static function project(array $datos, array $faltan = [], ?\stored_file $archivo = null, string $archivourl = ''): string {
        $doc = nucleo_proyecto_doc::FORMULARIO['componentes'];
        $campos = nucleo_proyecto::fields();
        $v = static function(string $id) use ($datos): string {
            return s((string) ($datos[$id] ?? ''));
        };
        $entrada = static function(string $id, string $label, bool $visible = true, int $filas = 3) use ($campos, $v): string {
            $c = $campos[$id];
            $ph = $c['ayuda'] !== '' ? ' placeholder="' . s($c['ayuda']) . '"' : '';
            $lab = '<label class="form-label small fw-medium' . ($visible ? '' : ' visually-hidden') . '" for="p_' . $id . '">' . s($label)
                . '</label>';
            $largo = $c['parrafo'] ? nucleo_proyecto::LARGO_PARRAFO : nucleo_proyecto::LARGO_TEXTO;
            return $lab . ($c['parrafo'] ? '<textarea class="form-control form-control-sm" rows="' . $filas . '" id="p_' . $id . '" name="'
                . $id . '" maxlength="' . $largo . '"' . $ph . '>' . $v($id) . '</textarea>'
                : '<input type="text" class="form-control form-control-sm" id="p_' . $id . '" name="' . $id . '" maxlength="' . $largo
                . '" value="' . $v($id) . '"' . $ph . '>');
        };
        $abrir = static function(string $comp) use ($doc): string {
            return '<div class="card mb-3" id="comp-' . $comp . '"><div class="card-body"><h3 class="h5">' . $comp . '. ' . s($doc[$comp]['titulo'])
                . '</h3>' . ($doc[$comp]['instruccion'] !== '' ? '<p class="small text-muted">' . s($doc[$comp]['instruccion']) . '</p>' : '');
        };
        $cerrar = static function(string $comp) use ($doc): string {
            return ($doc[$comp]['apoyo'] !== '' ? '<p class="small text-muted mt-2 mb-0"><strong>Apoyo:</strong> ' . s($doc[$comp]['apoyo'])
                . '</p>' : '') . '</div></div>';
        };
        $html = '<p class="small">' . s(nucleo_proyecto_doc::FORMULARIO['intro']) . '</p>';

        // A y B: filas de rotulo y respuesta.
        $html .= $abrir('A');
        foreach (nucleo_proyecto::A as $id) {
            $html .= '<div class="mb-2">' . $entrada($id, $campos[$id]['label']) . '</div>';
        }
        $html .= $cerrar('A') . $abrir('B');
        foreach (nucleo_proyecto::B as $id) {
            $html .= '<div class="mb-2">' . $entrada($id, $campos[$id]['label']) . '</div>';
        }
        $html .= '<p class="small fw-medium mb-1 mt-3">' . s($doc['B']['tablas'][1][0][1]) . '</p>';
        foreach (nucleo_proyecto::CRITERIOS as $k) {
            $html .= '<div class="input-group input-group-sm mb-2"><span class="input-group-text">' . $k . '</span>'
                . str_replace('class="form-label small fw-medium visually-hidden"', 'class="visually-hidden"',
                    $entrada('b_crit_' . $k, $campos['b_crit_' . $k]['label'], false)) . '</div>';
        }
        $html .= $cerrar('B');

        // C: secuencia por filas.
        $cab = $doc['C']['tablas'][0][0];
        $html .= $abrir('C');
        for ($i = 1; $i <= nucleo_proyecto::FILAS_C; $i++) {
            $html .= '<div class="border rounded p-2 mb-2' . ($i > 4 ? ' bg-light' : '') . '"><div class="row g-2"><div class="col-md-2">'
                . '<label class="form-label small fw-medium" for="p_c' . $i . '_momento">' . s($cab[0]) . '</label><select class="form-select '
                . 'form-select-sm" id="p_c' . $i . '_momento" name="c' . $i . '_momento"><option value="">—</option>';
            foreach (nucleo_proyecto::MOMENTOS as $m => $txt) {
                $html .= '<option value="' . $m . '"' . (($datos['c' . $i . '_momento'] ?? '') === $m ? ' selected' : '') . '>' . $txt . '</option>';
            }
            $html .= '</select></div><div class="col-md-4">' . $entrada('c' . $i . '_actividad', $cab[1], true, 2) . '</div><div class="col-md-2">'
                . $entrada('c' . $i . '_recursos', $cab[2]) . '</div><div class="col-md-2">' . $entrada('c' . $i . '_tiempo', $cab[3])
                . '</div><div class="col-md-2">' . $entrada('c' . $i . '_criterio', $cab[4]) . '</div></div></div>';
        }
        $html .= '<div class="mt-2">' . $entrada('c_justificacion', $campos['c_justificacion']['label'], true, 5) . '</div>' . $cerrar('C');

        // D: estrategias y aporte.
        $cab = $doc['D']['tablas'][0][0];
        $html .= $abrir('D');
        for ($i = 1; $i <= nucleo_proyecto::FILAS_D; $i++) {
            $html .= '<div class="border rounded p-2 mb-2' . ($i > 2 ? ' bg-light' : '') . '"><div class="row g-2"><div class="col-md-3">'
                . $entrada('d' . $i . '_estrategia', $cab[0]) . '</div><div class="col-md-5">' . $entrada('d' . $i . '_condiciones', $cab[1], true, 2)
                . '</div><div class="col-md-4">' . $entrada('d' . $i . '_pertinencia', $cab[2], true, 2) . '</div></div></div>';
        }
        $html .= '<div class="row g-2 mt-1">';
        foreach (nucleo_proyecto::D_APORTE as $id) {
            $html .= '<div class="col-md-4">' . $entrada($id, $campos[$id]['label']) . '</div>';
        }
        $html .= '</div>' . $cerrar('D');

        // E: por criterio y elementos.
        $cab = $doc['E']['tablas'][0][0];
        $html .= $abrir('E');
        foreach (nucleo_proyecto::CRITERIOS as $k) {
            $html .= '<div class="border rounded p-2 mb-2' . ($k === 'd' ? ' bg-light' : '') . '"><div class="row g-2"><div class="col-md-1 '
                . 'fw-bold pt-md-4">' . s($cab[0]) . ' ' . $k . '</div><div class="col-md-5">' . $entrada('e_' . $k . '_evidencia', $cab[1], true, 2)
                . '</div><div class="col-md-3">' . $entrada('e_' . $k . '_instrumento', $cab[2]) . '</div><div class="col-md-3">'
                . $entrada('e_' . $k . '_momento', $cab[3]) . '</div></div></div>';
        }
        foreach (nucleo_proyecto::E as $id) {
            $html .= '<div class="mb-2 mt-2">' . $entrada($id, $campos[$id]['label']) . '</div>';
        }
        $html .= $cerrar('E') . $abrir('F');
        foreach (nucleo_proyecto::F as $id) {
            $html .= '<div class="mb-2">' . $entrada($id, $campos[$id]['label']) . '</div>';
        }
        $html .= $cerrar('F');

        // G: autoevaluacion con la rubrica y archivo complementario.
        $html .= $abrir('G');
        foreach (nucleo_proyecto_doc::RUBRICA as $c => $r) {
            $falta = in_array('g' . $c, $faltan, true);
            $html .= '<fieldset class="border rounded p-2 mb-2' . ($falta ? ' nucleo-falta' : '') . '"><legend class="fs-6 fw-medium mb-1 '
                . 'float-none w-auto px-1">' . $c . '. ' . s($r['nombre']) . '</legend><div class="d-flex flex-wrap gap-3 mb-1">';
            foreach ([4, 3, 2, 1] as $n) {
                $html .= '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="g' . $c . '" id="p_g' . $c
                    . '_' . $n . '" value="' . $n . '"' . ((int) ($datos['g' . $c] ?? 0) === $n ? ' checked' : '') . '><label class="form-check-label '
                    . 'small" for="p_g' . $c . '_' . $n . '">' . nucleo_pdp::NIVELES_RUBRICA[$n] . '</label></div>';
            }
            $html .= '</div><details class="small mb-1"><summary>' . get_string('nc_proy_descriptores', 'local_chatbot') . '</summary><ul class="mb-1">';
            foreach ([4, 3, 2, 1] as $n) {
                $html .= '<li><strong>' . nucleo_pdp::NIVELES_RUBRICA[$n] . ':</strong> ' . s($r['niveles'][$n]) . '</li>';
            }
            $html .= '</ul></details>' . $entrada('g' . $c . '_com', $campos['g' . $c . '_com']['label']) . '</fieldset>';
        }
        $html .= '<div class="border rounded p-2 mt-3"><p class="small fw-medium mb-1">' . s($campos['g_archivo']['label']) . '</p>';
        if ($archivo) {
            $html .= '<p class="small mb-1">' . get_string('nc_proy_archivo_actual', 'local_chatbot') . ' <a href="' . s($archivourl) . '">'
                . s($archivo->get_filename()) . '</a> <span class="form-check form-check-inline ms-2"><input class="form-check-input" '
                . 'type="checkbox" name="quitar_archivo" value="1" id="p_quitar"><label class="form-check-label" for="p_quitar">'
                . get_string('nc_proy_archivo_quitar', 'local_chatbot') . '</label></span></p>';
        }
        $html .= '<label class="form-label small" for="p_archivo">' . get_string('nc_proy_archivo_subir', 'local_chatbot') . '</label>'
            . '<input type="file" class="form-control form-control-sm mb-2" id="p_archivo" name="archivo" '
            . 'accept=".pdf,.docx,.xlsx,.png,.jpg,.jpeg,.webp">' . $entrada('g_archivo', get_string('nc_proy_archivo_desc', 'local_chatbot'))
            . '</div>' . $cerrar('G');
        return $html;
    }

    /**
     * Encuesta breve de calidad del agente (propuesta de dashboard, seccion 6), textual: preguntas 1 a 6 en escala de 1 a 5,
     * errores detectados con su tipo y un comentario. Anonima en la vista de calidad del agente.
     *
     * @param string $accion URL del formulario.
     * @return string
     */
    public static function survey(string $accion): string {
        $html = '<form method="post" action="' . s($accion) . '" class="card mt-3 border-info"><div class="card-body">'
            . '<input type="hidden" name="sesskey" value="' . sesskey() . '"><input type="hidden" name="action" value="encuesta">'
            . '<h4 class="h6">' . get_string('nc_encuesta_titulo', 'local_chatbot') . '</h4><p class="small text-muted">'
            . get_string('nc_encuesta_ayuda', 'local_chatbot') . '</p>';
        foreach (tablero_nucleo::ENCUESTA as $n => $p) {
            $html .= '<fieldset class="mb-2"><legend class="fs-6 mb-1">' . $n . '. ' . s($p[0]) . '</legend><div class="d-flex flex-wrap gap-2">';
            foreach ([1, 2, 3, 4, 5] as $v) {
                $html .= '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="p' . $n . '" value="' . $v
                    . '" id="enc_' . $n . '_' . $v . '" required><label class="form-check-label small" for="enc_' . $n . '_' . $v . '">' . $v
                    . ($v === 1 ? ' · ' . get_string('nc_encuesta_desacuerdo', 'local_chatbot') : ($v === 5 ? ' · '
                    . get_string('nc_encuesta_acuerdo', 'local_chatbot') : '')) . '</label></div>';
            }
            $html .= '</div></fieldset>';
        }
        $html .= '<fieldset class="mb-2"><legend class="fs-6 mb-1">7. ' . s(tablero_nucleo::PREGUNTA_ERRORES) . '</legend>'
            . '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="errores" value="no" id="enc_e_no" '
            . 'required><label class="form-check-label small" for="enc_e_no">' . get_string('no') . '</label></div><div class="form-check '
            . 'form-check-inline"><input class="form-check-input" type="radio" name="errores" value="si" id="enc_e_si"><label '
            . 'class="form-check-label small" for="enc_e_si">' . get_string('yes') . '</label></div><div class="small text-muted mt-1">'
            . get_string('nc_encuesta_tipos', 'local_chatbot') . '</div>';
        foreach (tablero_nucleo::ERRORES as $k => $txt) {
            $html .= '<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="tipos[]" value="' . $k
                . '" id="enc_t_' . $k . '"><label class="form-check-label small" for="enc_t_' . $k . '">' . s($txt) . '</label></div>';
        }
        return $html . '</fieldset><label class="form-label small" for="enc_com">8. ' . s(tablero_nucleo::PREGUNTA_COMENTARIO) . '</label>'
            . '<textarea class="form-control form-control-sm mb-2" rows="2" id="enc_com" name="comentario" maxlength="1000"></textarea>'
            . '<button class="btn btn-sm btn-primary" type="submit">' . get_string('nc_encuesta_enviar', 'local_chatbot')
            . '</button></div></form>';
    }

    /**
     * Una seccion editable de la persona para mostrarla: la guardada con el editor de Moodle va como HTML; un texto antiguo,
     * con sus saltos de linea.
     *
     * @param string $texto
     * @return string
     */
    public static function user_text(string $texto): string {
        if (strpos($texto, '<') !== false) {
            return format_text($texto, FORMAT_HTML, ['noclean' => false]);
        }
        return nl2br(s($texto));
    }

    /**
     * El quiz de una unidad para responder (documento 2.9, seccion 5): diez items con sus cuatro alternativas.
     *
     * @param array $items De nucleo_quiz::items().
     * @param string $accion URL del formulario.
     * @param array $ocultos Campos ocultos (id de la pagina, unidad, etapa).
     * @param string $ultimo URL del resultado del ultimo intento ('' si no hay intentos).
     * @return string
     */
    public static function quiz_form(array $items, string $accion, array $ocultos, string $ultimo = ''): string {
        $html = '<form method="post" action="' . s($accion) . '" id="nucleo-quiz"><input type="hidden" name="sesskey" value="'
            . sesskey() . '"><input type="hidden" name="action" value="quizresp">';
        foreach ($ocultos as $k => $v) {
            $html .= '<input type="hidden" name="' . s((string) $k) . '" value="' . s((string) $v) . '">';
        }
        $html .= '<p class="small text-muted">' . get_string('nc_quiz_ayuda', 'local_chatbot') . ($ultimo !== '' ? ' <a href="'
            . s($ultimo) . '">' . get_string('nc_quiz_ver_ultimo', 'local_chatbot') . '</a>' : '') . '</p>';
        foreach ($items as $it) {
            $n = (int) $it['n'];
            $html .= '<fieldset class="border rounded p-3 mb-3" id="item-' . $n . '"><legend class="fs-6 fw-medium float-none w-auto px-1 mb-1">'
                . get_string('nc_quiz_item', 'local_chatbot', $n) . ' <span class="text-muted small fw-normal">· '
                . get_string('nc_quiz_' . ($it['tipo'] === 'minicaso' ? 'minicaso' : 'conceptual'), 'local_chatbot') . ' · '
                . get_string('nc_quiz_criterio', 'local_chatbot', s((string) $it['criterio'])) . '</span></legend><p class="mb-2">'
                . centro_recursos::highlight_review_marks(s((string) $it['enunciado'])) . '</p>';
            foreach (nucleo_quiz::LETRAS as $l) {
                $id = 'q' . $n . $l;
                $html .= '<div class="form-check mb-1"><input class="form-check-input" type="radio" name="r' . $n . '" value="' . $l
                    . '" id="' . $id . '" required><label class="form-check-label" for="' . $id . '"><strong>' . $l . ')</strong> '
                    . s((string) $it['alternativas'][$l]) . '</label></div>';
            }
            $html .= '</fieldset>';
        }
        return $html . '<button class="btn btn-primary" type="submit">' . get_string('nc_quiz_enviar', 'local_chatbot') . '</button></form>';
    }

    /**
     * El resultado de un intento: correctas, el primer intento por criterio (el que cuenta para el PDP, documento 5, 2.1) y cada
     * item con la respuesta de la persona, la correcta y la realimentacion de cada alternativa.
     *
     * @param array $items Items vigentes.
     * @param int $unidad
     * @param \stdClass $intento Intento que se muestra (nucleo_quiz::attempts()).
     * @param \stdClass $primero Primer intento.
     * @param bool $vigente Si el intento corresponde a la version vigente del quiz.
     * @param string $otravez URL para responder de nuevo.
     * @param string $gift URL del archivo GIFT.
     * @return string
     */
    public static function quiz_result(array $items, int $unidad, \stdClass $intento, \stdClass $primero, bool $vigente, string $otravez,
            string $gift): string {
        $detalle = (array) ($intento->respuestasdata['items'] ?? []);
        $total = count($detalle) ?: nucleo_quiz::ITEMS;
        $html = '<div class="alert alert-' . ((int) $intento->correctas * 2 >= $total ? 'success' : 'warning') . '">'
            . get_string('nc_quiz_puntaje', 'local_chatbot', (object) ['correctas' => (int) $intento->correctas, 'total' => $total,
            'numero' => (int) $intento->numero]) . '</div>';
        $html .= '<h3 class="h6">' . get_string('nc_quiz_criterio_titulo', 'local_chatbot') . '</h3><div class="table-responsive">'
            . '<table class="table table-sm table-bordered align-middle"><thead class="table-light"><tr>';
        foreach (['criterio', 'items', 'correctas', 'resultado'] as $col) {
            $html .= '<th scope="col" class="small">' . get_string('nc_quiz_col_' . $col, 'local_chatbot') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($primero->porcriteriodata as $c => $x) {
            $mal = count((array) ($x['incorrectas'] ?? []));
            $brecha = !empty($x['brecha']);
            $html .= '<tr><td class="small">' . s($c . ' ' . (nucleo_unidades::UNIDADES[$unidad]['criterios'][$c] ?? '')) . '</td>'
                . '<td class="small text-center">' . (int) $x['total'] . '</td><td class="small text-center">' . ((int) $x['total'] - $mal)
                . '</td><td class="small' . ($brecha ? ' fw-bold' : '') . '">' . get_string($brecha ? 'nc_quiz_brecha' : 'nc_quiz_sin_brecha',
                'local_chatbot') . '</td></tr>';
        }
        $html .= '</tbody></table></div><p class="small text-muted">' . get_string('nc_quiz_primero_nota', 'local_chatbot') . '</p>';
        if (!$vigente) {
            $html .= '<div class="alert alert-info small">' . get_string('nc_quiz_version_cambio', 'local_chatbot') . '</div>';
        } else {
            foreach ($items as $it) {
                $n = (int) $it['n'];
                $elegida = (string) ($detalle[$n]['elegida'] ?? '');
                $bien = $elegida === $it['correcta'];
                $html .= '<div class="border rounded p-3 mb-3 ' . ($bien ? 'border-success' : 'border-danger') . '" id="item-' . $n . '">'
                    . '<div class="small text-muted mb-1">' . get_string('nc_quiz_item', 'local_chatbot', $n) . ' · '
                    . get_string('nc_quiz_criterio', 'local_chatbot', s((string) $it['criterio'])) . ' · <strong class="'
                    . ($bien ? 'text-success' : 'text-danger') . '">' . get_string($bien ? 'nc_quiz_bien' : 'nc_quiz_mal', 'local_chatbot')
                    . '</strong></div><p class="mb-2 fw-medium">' . centro_recursos::highlight_review_marks(s((string) $it['enunciado']))
                    . '</p><ul class="list-unstyled mb-0">';
                foreach (nucleo_quiz::LETRAS as $l) {
                    $correcta = $l === $it['correcta'];
                    $suya = $l === $elegida;
                    $html .= '<li class="mb-2 ps-2" style="border-left: 3px solid ' . ($correcta ? '#198754' : ($suya ? '#dc3545' : '#dee2e6'))
                        . ';"><div>' . ($correcta ? '✓ ' : ($suya ? '✗ ' : '')) . '<strong>' . $l . ')</strong> '
                        . s((string) $it['alternativas'][$l]) . ($suya ? ' <span class="badge bg-secondary">'
                        . get_string('nc_quiz_su_respuesta', 'local_chatbot') . '</span>' : '') . '</div><div class="small text-muted">'
                        . s((string) $it['realimentacion'][$l]) . '</div></li>';
                }
                $html .= '</ul></div>';
            }
        }
        return $html . '<div class="d-flex flex-wrap gap-2 mb-2"><a class="btn btn-outline-primary" href="' . s($otravez) . '">'
            . get_string('nc_quiz_otra_vez', 'local_chatbot') . '</a><a class="btn btn-outline-secondary" href="' . s($gift) . '">'
            . get_string('nc_quiz_gift', 'local_chatbot') . '</a></div>';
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
