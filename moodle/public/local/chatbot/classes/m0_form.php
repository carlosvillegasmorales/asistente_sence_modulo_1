<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: HTML de los formularios de las fichas (producto 0.4 §1) y lectura de lo que envian. Devuelve texto; la pagina
 * (m0.php) arma el <form>, los botones y la navegacion entre secciones. Orientacion neutra (0.4 §1.4): el formulario no
 * muestra ejemplos de respuesta; las descripciones llevan solo el texto guia.
 */
class m0_form {

    /**
     * Un campo (no tabla) en modo de edicion.
     *
     * @param array $c Campo.
     * @param string $nombre Nombre del control (id o id[i][col] en una tabla).
     * @param mixed $valor
     * @param string $otro Texto de «Otro».
     * @param string $domid
     * @return string
     */
    private static function control(array $c, string $nombre, $valor, string $otro, string $domid): string {
        $html = '';
        switch ($c['tipo']) {
            case m0_ficha::T_UNA:
            case m0_ficha::T_VARIAS:
            case m0_ficha::T_ESCALA:
                $varias = $c['tipo'] === m0_ficha::T_VARIAS;
                $elegidos = array_map('strval', (array) $valor);
                foreach ($c['opciones'] as $k => $texto) {
                    $oid = $domid . '_' . $k;
                    $html .= '<div class="form-check' . ($c['tipo'] === m0_ficha::T_ESCALA ? ' form-check-inline' : '') . '">'
                        . '<input class="form-check-input" type="' . ($varias ? 'checkbox' : 'radio') . '" name="' . s($nombre)
                        . ($varias ? '[]' : '') . '" id="' . s($oid) . '" value="' . s((string) $k) . '"'
                        . (in_array((string) $k, $elegidos, true) ? ' checked' : '')
                        . (in_array((string) $k, array_map('strval', (array) ($c['excluyentes'] ?? [])), true)
                            ? ' data-excluyente="1"' : '') . '>'
                        . '<label class="form-check-label small" for="' . s($oid) . '">' . s($texto) . '</label>';
                    if (!empty($c['otro']) && (string) $k === $c['otro']) {
                        $html .= '<input type="text" class="form-control form-control-sm mt-1" style="max-width: 520px;" name="'
                            . s($nombre) . '_otro" maxlength="' . m0_ficha::LARGO_TEXTO . '" aria-label="'
                            . s($c['otro_label'] ?? $texto) . '" placeholder="' . s($c['otro_label']
                            ?? get_string('m0_otro_placeholder', 'local_chatbot')) . '" value="' . s($otro) . '">';
                    }
                    $html .= '</div>';
                }
                return $html;
            case m0_ficha::T_LISTA:
                $html .= '<select class="form-select" style="max-width: 420px;" id="' . s($domid) . '" name="' . s($nombre) . '">'
                    . '<option value="">' . get_string('m0_elegir', 'local_chatbot') . '</option>';
                foreach ($c['opciones'] as $k => $texto) {
                    $html .= '<option value="' . s((string) $k) . '"' . ((string) $valor === (string) $k ? ' selected' : '') . '>'
                        . s($texto) . '</option>';
                }
                return $html . '</select>';
            case m0_ficha::T_NUMERO:
                return '<input type="number" min="0" step="1" class="form-control" style="max-width: 200px;" id="' . s($domid)
                    . '" name="' . s($nombre) . '" value="' . s((string) $valor) . '">';
            case m0_ficha::T_FECHA:
                return '<input type="date" class="form-control" style="max-width: 220px;" id="' . s($domid) . '" name="' . s($nombre)
                    . '" value="' . s((string) $valor) . '">';
            case m0_ficha::T_TEXTO:
                return '<input type="text" class="form-control" id="' . s($domid) . '" name="' . s($nombre) . '" maxlength="'
                    . m0_ficha::LARGO_TEXTO . '" value="' . s((string) $valor) . '">';
        }
        $guia = !empty($c['verificacion']) ? m0_fichas::GUIA_VERIFICACION : m0_fichas::GUIA_DESCRIPCION;
        return '<textarea class="form-control" id="' . s($domid) . '" name="' . s($nombre) . '" rows="3" maxlength="'
            . m0_ficha::LARGO_DESCRIPCION . '" placeholder="' . s($c['tipo'] === m0_ficha::T_DESCRIPCION ? $guia : '') . '">'
            . s((string) $valor) . '</textarea>';
    }

    /**
     * Un campo: rotulo, ayuda, control (o la respuesta, si no se puede editar) y, si fue devuelto, el motivo.
     *
     * @param array $c
     * @param array $datos
     * @param bool $editable
     * @param array|null $devuelto ['motivo', 'relacionado'] si la verificacion lo devolvio.
     * @param bool $falta Si se marca como pendiente.
     * @param bool $precargado Si el valor viene de la precarga.
     * @return string
     */
    public static function field(array $c, array $datos, bool $editable, ?array $devuelto = null, bool $falta = false,
            bool $precargado = false): string {
        $id = $c['id'];
        $domid = 'm0_' . $id;
        $condicional = !empty($c['si']) ? ' data-si-campo="' . s($c['si']['campo']) . '" data-si-en="'
            . s(implode(',', (array) ($c['si']['en'] ?? []))) . '" data-si-no-en="' . s(implode(',', (array) ($c['si']['no_en'] ?? [])))
            . '"' : '';
        $clases = 'mb-3 pb-3 border-bottom' . ($falta || $devuelto ? ' m0-falta' : '');
        $html = '<div class="' . $clases . '" id="campo-' . s($id) . '"' . $condicional . '>';
        $opcional = !empty($c['opcional']) ? ' <span class="fw-normal text-muted">(' . get_string('m0_opcional', 'local_chatbot')
            . ')</span>' : '';
        $html .= '<div class="fw-medium mb-1">' . s($c['label']) . $opcional . '</div>';
        if (!empty($c['ayuda'])) {
            $html .= '<p class="small text-muted mb-2">' . s($c['ayuda']) . '</p>';
        }
        if ($devuelto) {
            $html .= '<div class="alert alert-warning py-1 px-2 small mb-2"><i class="fa fa-exclamation-circle me-1"></i>'
                . s(m0_textos_010::reason((string) $devuelto['motivo'], (string) ($devuelto['relacionado'] ?? ''))) . '</div>';
        }
        if ($precargado && $editable) {
            $html .= '<p class="small text-info mb-1"><i class="fa fa-info-circle me-1"></i>'
                . get_string('m0_precargado', 'local_chatbot') . '</p>';
        }
        if (!$editable) {
            $r = m0_ficha::answer_text($c, $datos);
            return $html . '<div class="small bg-light rounded p-2">' . ($r !== '' ? nl2br(s($r))
                : '<span class="text-muted">' . get_string('m0_sin_respuesta', 'local_chatbot') . '</span>') . '</div></div>';
        }
        if ($c['tipo'] === m0_ficha::T_TABLA) {
            return $html . self::table($c, $datos) . '</div>';
        }
        return $html . self::control($c, $id, $datos[$id] ?? '', (string) ($datos[$id . '_otro'] ?? ''), $domid) . '</div>';
    }

    /**
     * Tabla de filas: filas fijas (una por fila de otra tabla) o agregables hasta su maximo.
     *
     * @param array $c
     * @param array $datos
     * @return string
     */
    private static function table(array $c, array $datos): string {
        $filas = array_values((array) ($datos[$c['id']] ?? []));
        if (!empty($c['filas_de'])) {
            $origen = array_values(m0_ficha::answered_rows((array) ($datos[$c['filas_de']] ?? [])));
            $n = count($origen);
            if ($n === 0) {
                return '<p class="small text-muted">' . get_string('m0_tabla_sin_filas', 'local_chatbot') . '</p>';
            }
        } else {
            $origen = [];
            $n = max(count(m0_ficha::answered_rows($filas)) + 1, empty($c['agregables']) ? 1 : 2);
            $n = min($n, (int) ($c['max'] ?? m0_ficha::FILAS_MAX), m0_ficha::FILAS_MAX);
        }
        $html = '<div class="table-responsive"><table class="table table-sm align-top"><thead><tr><th scope="col">#</th>';
        foreach ($c['columnas'] as $col) {
            $html .= '<th scope="col" class="small">' . s($col['label']) . (!empty($col['opcional']) ? ' <span class="fw-normal '
                . 'text-muted">(' . get_string('m0_opcional', 'local_chatbot') . ')</span>' : '') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        for ($i = 0; $i < $n; $i++) {
            $fila = (array) ($filas[$i] ?? []);
            $rotulo = $origen ? s(implode(' · ', array_filter(array_map('strval', (array) $origen[$i])))) : (string) ($i + 1);
            $html .= '<tr><th scope="row" class="small">' . $rotulo . '</th>';
            foreach ($c['columnas'] as $col) {
                $html .= '<td>' . self::control($col, $c['id'] . '[' . $i . '][' . $col['id'] . ']', $fila[$col['id']] ?? '', '',
                    'm0_' . $c['id'] . '_' . $i . '_' . $col['id']) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        if (empty($c['filas_de']) && $n < (int) ($c['max'] ?? m0_ficha::FILAS_MAX)) {
            $html .= '<p class="small text-muted mb-0">' . get_string('m0_tabla_mas', 'local_chatbot') . '</p>';
        }
        return $html;
    }

    /**
     * Los campos de una seccion.
     *
     * @param array $seccion
     * @param array $datos
     * @param callable $editable fn(string $id): bool.
     * @param array $devueltos id => ['motivo', 'relacionado'].
     * @param string[] $faltan
     * @param array $precarga id => valor precargado.
     * @return string
     */
    public static function section(array $seccion, array $datos, callable $editable, array $devueltos = [], array $faltan = [],
            array $precarga = []): string {
        $html = '';
        if (!empty($seccion['intro'])) {
            $html .= '<p class="small">' . s($seccion['intro']) . '</p>';
        }
        foreach ($seccion['campos'] as $c) {
            $id = $c['id'];
            $falta = false;
            foreach ($faltan as $f) {
                $falta = $falta || $f === $id || $f === $id . '_otro' || strpos($f, $id . '.') === 0;
            }
            $html .= self::field($c, $datos, $editable($id), $devueltos[$id] ?? null, $falta,
                array_key_exists($id, $precarga) && (string) ($datos[$id] ?? '') === (string) $precarga[$id]);
        }
        return $html;
    }

    /**
     * Lee del formulario los campos de las secciones indicadas (los no marcados quedan vacios).
     *
     * @param array $def
     * @param int[] $secciones
     * @return array Respuestas sin normalizar (pasar por m0_ficha::clean()).
     */
    public static function read_post(array $def, array $secciones): array {
        $raw = [];
        foreach (m0_ficha::fields($def) as $id => $c) {
            if (!in_array($c['seccion'], $secciones, true)) {
                continue;
            }
            if ($c['tipo'] === m0_ficha::T_TABLA) {
                $filas = [];
                foreach ((array) ($_POST[$id] ?? []) as $i => $fila) {
                    $limpia = [];
                    foreach ((array) $fila as $col => $v) {
                        $limpia[clean_param((string) $col, PARAM_ALPHANUMEXT)] = clean_param(is_array($v) ? '' : (string) $v,
                            PARAM_TEXT);
                    }
                    $filas[(int) $i] = $limpia;
                }
                ksort($filas);
                $raw[$id] = array_values($filas);
            } else if ($c['tipo'] === m0_ficha::T_VARIAS) {
                $raw[$id] = optional_param_array($id, [], PARAM_ALPHANUMEXT);
            } else {
                $raw[$id] = optional_param($id, '', PARAM_TEXT);
            }
            if (!empty($c['otro'])) {
                $raw[$id . '_otro'] = optional_param($id . '_otro', '', PARAM_TEXT);
            }
        }
        return $raw;
    }

    /**
     * Chips de las secciones de una ficha con su estado, como las etapas de los Modulos 2 y 3.
     *
     * @param array $def
     * @param array $avance numero => completa.
     * @param int $actual
     * @param callable $url fn(int $seccion): string.
     * @return string
     */
    public static function chips(array $def, array $avance, int $actual, callable $url): string {
        $html = '<ol class="chatbot-diseno-etapas list-unstyled d-flex flex-wrap gap-2 mb-3">';
        foreach ($def as $n => $s) {
            $clase = $n === $actual ? 'actual' : (!empty($avance[$n]) ? 'hecha' : 'abierta');
            $texto = (!empty($avance[$n]) ? '✔ ' : $n . '. ') . s(preg_replace('/^[A-Z0-9.]+ · /u', '', $s['titulo']));
            $html .= '<li class="chatbot-diseno-etapa chatbot-diseno-' . $clase . '">' . ($n === $actual
                ? '<span aria-current="step">' . $texto . '</span>' : '<a href="' . s($url((int) $n)) . '">' . $texto . '</a>') . '</li>';
        }
        return $html . '</ol>';
    }

    /**
     * Comportamiento en el navegador: preguntas condicionales que se muestran u ocultan al responder y opciones de ausencia
     * excluyentes (al marcarlas se desmarcan las demas).
     *
     * @return string
     */
    public static function script(): string {
        return <<<'JS'
<script>
(function() {
    var form = document.getElementById('m0-ficha');
    if (!form) { return; }
    var valores = function(nombre) {
        var out = [];
        form.querySelectorAll('[name="' + nombre + '"], [name="' + nombre + '[]"]').forEach(function(el) {
            if ((el.type === 'radio' || el.type === 'checkbox') ? el.checked : el.value !== '') { out.push(el.value); }
        });
        return out;
    };
    var actualizar = function() {
        form.querySelectorAll('[data-si-campo]').forEach(function(caja) {
            var v = valores(caja.getAttribute('data-si-campo'));
            var en = (caja.getAttribute('data-si-en') || '').split(',').filter(Boolean);
            var noen = (caja.getAttribute('data-si-no-en') || '').split(',').filter(Boolean);
            var madre = document.getElementById('campo-' + caja.getAttribute('data-si-campo'));
            var ok = noen.length ? (v.length > 0 && !v.some(function(x) { return noen.indexOf(x) >= 0; }))
                : v.some(function(x) { return en.indexOf(x) >= 0; });
            if (madre && madre.hidden) { ok = false; }
            caja.hidden = !ok;
        });
    };
    form.addEventListener('change', function(e) {
        var el = e.target;
        if (el.type === 'checkbox' && el.checked) {
            var grupo = form.querySelectorAll('input[type="checkbox"][name="' + el.name + '"]');
            grupo.forEach(function(otro) {
                if (otro !== el && (el.dataset.excluyente === '1' || otro.dataset.excluyente === '1')) { otro.checked = false; }
            });
        }
        actualizar();
    });
    actualizar();
})();
</script>
JS;
    }
}
