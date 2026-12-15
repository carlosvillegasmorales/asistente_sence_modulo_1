<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: motor de los formularios de las fichas del estudio (producto 0.4 §1). Todo es puro: recibe la definicion de la
 * ficha (m0_fichas) y las respuestas; lo ejercita cli/verificar_modulo0.php.
 *
 * Reglas que aplica: seleccion unica obligatoria; seleccion multiple con al menos una opcion y opciones de ausencia excluyentes
 * (al marcarlas se desmarcan las demas); «Otro» con texto obligatorio; preguntas que se muestran segun otra respuesta (si);
 * descripciones obligatorias solo en ciertas opciones (requerido_si); fechas no posteriores al envio; tablas de filas con
 * campos obligatorios por fila. La suficiencia de una descripcion no la juzga el formulario: la verifica el asistente (tarea 1).
 */
class m0_ficha {

    const T_UNA = 'una';
    const T_VARIAS = 'varias';
    const T_TEXTO = 'texto';
    const T_PARRAFO = 'parrafo';
    const T_DESCRIPCION = 'descripcion';
    const T_NUMERO = 'numero';
    const T_FECHA = 'fecha';
    const T_LISTA = 'lista';
    const T_ESCALA = 'escala';
    const T_TABLA = 'tabla';

    /** @var int Largo maximo de un texto breve y de una descripcion. */
    const LARGO_TEXTO = 255;
    const LARGO_DESCRIPCION = 4000;

    /** @var int Filas maximas de una tabla con filas agregables. */
    const FILAS_MAX = 12;

    /**
     * Todos los campos de la ficha, por id, con el numero de su seccion.
     *
     * @param array $def De m0_fichas::get().
     * @return array id => campo (+ 'seccion').
     */
    public static function fields(array $def): array {
        $salida = [];
        foreach ($def as $n => $s) {
            foreach ($s['campos'] as $c) {
                $c['seccion'] = (int) $n;
                $salida[$c['id']] = $c;
            }
        }
        return $salida;
    }

    /**
     * Si la respuesta tiene contenido.
     *
     * @param mixed $v
     * @return bool
     */
    public static function answered($v): bool {
        if (is_array($v)) {
            return count(array_filter($v, static function($x) {
                return is_array($x) ? (bool) array_filter($x, static function($y) {
                    return trim((string) $y) !== '';
                }) : trim((string) $x) !== '';
            })) > 0;
        }
        return trim((string) $v) !== '';
    }

    /**
     * Si el campo se muestra con las respuestas dadas (condicion «si»: otro campo con uno de esos valores).
     *
     * @param array $c
     * @param array $datos
     * @return bool
     */
    public static function visible(array $c, array $datos, array $campos = []): bool {
        if (empty($c['si'])) {
            return true;
        }
        if (!self::condition_met($c['si'], $datos)) {
            return false;
        }
        // La visibilidad se hereda: si la pregunta de la que depende esta oculta, esta tambien (una respuesta vieja no cuenta).
        $madre = $campos[$c['si']['campo']] ?? null;
        return $madre === null || $madre['id'] === $c['id'] || self::visible($madre, $datos, $campos);
    }

    /**
     * Si se cumple una condicion sobre otro campo: ['campo' => id, 'en' => [valores]] (tiene uno de esos valores) o
     * ['campo' => id, 'no_en' => [valores]] (esta respondido y no tiene ninguno de esos valores).
     *
     * @param array $cond
     * @param array $datos
     * @return bool
     */
    public static function condition_met(array $cond, array $datos): bool {
        $v = $datos[$cond['campo']] ?? null;
        $valores = is_array($v) ? array_map('strval', $v) : ((string) $v !== '' ? [(string) $v] : []);
        if (isset($cond['no_en'])) {
            return $valores !== [] && !array_intersect((array) $cond['no_en'], $valores);
        }
        return (bool) array_intersect((array) ($cond['en'] ?? []), $valores);
    }

    /**
     * Las filas con algo escrito de una tabla, con su indice original.
     *
     * @param array $filas
     * @return array indice => fila.
     */
    public static function answered_rows(array $filas): array {
        return array_filter($filas, static function($f) {
            return self::answered((array) $f);
        });
    }

    /**
     * Si el campo es obligatorio con las respuestas dadas.
     *
     * @param array $c
     * @param array $datos
     * @return bool
     */
    public static function required(array $c, array $datos, array $campos = []): bool {
        if (!self::visible($c, $datos, $campos) || !empty($c['opcional'])) {
            return false;
        }
        if (empty($c['requerido_si'])) {
            return true;
        }
        $madre = $campos[$c['requerido_si']['campo']] ?? null;
        return self::condition_met($c['requerido_si'], $datos) && ($madre === null || self::visible($madre, $datos, $campos));
    }

    /**
     * Si se eligio la opcion «Otro» del campo.
     *
     * @param array $c
     * @param mixed $v
     * @return bool
     */
    public static function chose_other(array $c, $v): bool {
        if (empty($c['otro'])) {
            return false;
        }
        return $c['tipo'] === self::T_VARIAS ? in_array($c['otro'], (array) $v, true) : (string) $v === $c['otro'];
    }

    /**
     * Normaliza una respuesta de un campo (no tabla).
     *
     * @param array $c
     * @param mixed $v
     * @return mixed
     */
    private static function clean_value(array $c, $v) {
        switch ($c['tipo']) {
            case self::T_UNA:
            case self::T_LISTA:
            case self::T_ESCALA:
                return is_scalar($v) && isset($c['opciones'][(string) $v]) ? (string) $v : '';
            case self::T_VARIAS:
                $v = array_values(array_intersect(array_map('strval', array_keys($c['opciones'])), array_map('strval', (array) $v)));
                // Una opcion de ausencia marcada desmarca las demas (0.4 §1.3).
                $ausencia = array_values(array_intersect($v, array_map('strval', (array) ($c['excluyentes'] ?? []))));
                return $ausencia ? [$ausencia[0]] : $v;
            case self::T_NUMERO:
                return is_numeric($v) && (int) $v >= 0 ? (string) (int) $v : '';
            case self::T_FECHA:
                $v = trim((string) $v);
                return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : '';
            case self::T_TEXTO:
                return \core_text::substr(trim((string) $v), 0, self::LARGO_TEXTO);
            default:
                return \core_text::substr(trim((string) $v), 0, self::LARGO_DESCRIPCION);
        }
    }

    /**
     * Normaliza lo que llega del formulario: solo campos y opciones conocidos, textos recortados, numeros enteros no negativos,
     * fechas validas, el texto de «Otro» solo si se eligio «Otro» y, en las tablas, solo columnas conocidas.
     *
     * @param array $def
     * @param array $raw
     * @return array
     */
    public static function clean(array $def, array $raw): array {
        $salida = [];
        foreach (self::fields($def) as $id => $c) {
            $v = $raw[$id] ?? null;
            if ($c['tipo'] === self::T_TABLA) {
                $filas = [];
                // Una fila por cada fila respondida de otra tabla (por ejemplo, una por criterio declarado).
                $max = !empty($c['filas_de']) ? count(self::answered_rows((array) ($salida[$c['filas_de']] ?? [])))
                    : (int) ($c['max'] ?? self::FILAS_MAX);
                foreach (array_values((array) $v) as $i => $fila) {
                    if ($i >= min($max, self::FILAS_MAX)) {
                        break;
                    }
                    $limpia = [];
                    foreach ($c['columnas'] as $col) {
                        $limpia[$col['id']] = self::clean_value($col, ((array) $fila)[$col['id']] ?? null);
                    }
                    $filas[] = $limpia;
                }
                // Con filas_de, cada fila de origen tiene la suya (vacia si no llego): asi falta lo que no se respondio.
                while (!empty($c['filas_de']) && count($filas) < $max) {
                    $filas[] = array_fill_keys(array_column($c['columnas'], 'id'), '');
                }
                $salida[$id] = $filas;
                continue;
            }
            $salida[$id] = self::clean_value($c, $v);
            if (!empty($c['otro'])) {
                $salida[$id . '_otro'] = self::chose_other($c, $salida[$id])
                    ? \core_text::substr(trim((string) ($raw[$id . '_otro'] ?? '')), 0, self::LARGO_TEXTO) : '';
            }
        }
        return $salida;
    }

    /**
     * Campos obligatorios sin responder, «Otro» sin precisar, fechas posteriores al envio y filas incompletas de una tabla.
     *
     * @param array $def
     * @param array $datos De clean().
     * @param string $hoy Fecha del envio (AAAA-MM-DD); '' no revisa fechas.
     * @return string[] ids pendientes (id, id_otro o id.fila.columna), en orden.
     */
    public static function missing(array $def, array $datos, string $hoy = ''): array {
        $faltan = [];
        $campos = self::fields($def);
        foreach ($campos as $id => $c) {
            if (!self::visible($c, $datos, $campos)) {
                continue;
            }
            $v = $datos[$id] ?? null;
            if ($c['tipo'] === self::T_TABLA) {
                $filas = (array) $v;
                // Obligatoria: al menos una fila con algo escrito (las filas vacias no cuentan).
                if (!self::answered_rows($filas) && self::required($c, $datos, $campos)) {
                    $faltan[] = $id;
                    continue;
                }
                foreach ($filas as $i => $fila) {
                    // Una fila agregable vacia no cuenta; una con algo escrito exige sus columnas obligatorias.
                    if (!empty($c['agregables']) && !self::answered($fila)) {
                        continue;
                    }
                    foreach ($c['columnas'] as $col) {
                        if (empty($col['opcional']) && !self::answered($fila[$col['id']] ?? '')) {
                            $faltan[] = $id . '.' . $i . '.' . $col['id'];
                        }
                    }
                }
                continue;
            }
            if (self::required($c, $datos, $campos) && !self::answered($v)) {
                $faltan[] = $id;
                continue;
            }
            if (self::chose_other($c, $v) && trim((string) ($datos[$id . '_otro'] ?? '')) === '') {
                $faltan[] = $id . '_otro';
            }
            if ($c['tipo'] === self::T_FECHA && $hoy !== '' && (string) $v !== '' && (string) $v > $hoy && empty($c['futura'])) {
                $faltan[] = $id;
            }
        }
        return $faltan;
    }

    /**
     * Texto legible de una respuesta (la etiqueta de cada opcion, con lo precisado en «Otro»).
     *
     * @param array $c
     * @param array $datos
     * @return string
     */
    public static function answer_text(array $c, array $datos): string {
        $v = $datos[$c['id']] ?? '';
        if ($c['tipo'] === self::T_TABLA) {
            $lineas = [];
            foreach ((array) $v as $i => $fila) {
                if (!self::answered($fila)) {
                    continue;
                }
                $partes = [];
                foreach ($c['columnas'] as $col) {
                    $r = self::answer_text($col, (array) $fila);
                    if ($r !== '') {
                        $partes[] = $col['label'] . ': ' . $r;
                    }
                }
                $lineas[] = 'Fila ' . ($i + 1) . ' — ' . implode('; ', $partes);
            }
            return implode("\n", $lineas);
        }
        if (in_array($c['tipo'], [self::T_UNA, self::T_VARIAS, self::T_LISTA, self::T_ESCALA], true)) {
            $partes = [];
            foreach ((array) $v as $k) {
                $texto = (string) ($c['opciones'][$k] ?? '');
                if (!empty($c['otro']) && (string) $k === $c['otro'] && trim((string) ($datos[$c['id'] . '_otro'] ?? '')) !== '') {
                    $texto .= ': ' . trim((string) $datos[$c['id'] . '_otro']);
                }
                $partes[] = $texto;
            }
            return implode('; ', array_filter($partes));
        }
        return trim((string) $v);
    }

    /**
     * Los items del envio para el asistente (0.4 §8): codigo, pregunta, respuesta y origen del dato. Sin los campos privados
     * (organismo ejecutor y similares: el asistente no los recibe) ni los que no se muestran.
     *
     * @param array $def
     * @param array $datos
     * @param array $origen id => 'precarga' si la persona confirmo un dato precargado sin cambiarlo.
     * @return array[] Lista de ['item', 'pregunta', 'respuesta', 'origen'].
     */
    public static function items(array $def, array $datos, array $origen = []): array {
        $salida = [];
        $campos = self::fields($def);
        foreach ($campos as $id => $c) {
            if (!empty($c['privado']) || !self::visible($c, $datos, $campos)) {
                continue;
            }
            $salida[] = ['item' => $c['cod'], 'pregunta' => $c['label'], 'respuesta' => self::answer_text($c, $datos),
                'origen' => ($origen[$id] ?? '') === 'precarga' ? 'precarga_confirmada' : 'persona'];
        }
        return $salida;
    }

    /**
     * Los items en texto para el paquete de entrada.
     *
     * @param array[] $items De items().
     * @return string
     */
    public static function items_text(array $items): string {
        $lineas = [];
        foreach ($items as $it) {
            $r = $it['respuesta'] !== '' ? $it['respuesta'] : '(sin respuesta)';
            $lineas[] = '[' . $it['item'] . '] ' . $it['pregunta'] . "\n    Respuesta: " . str_replace("\n", "\n    ", $r)
                . ($it['origen'] !== 'persona' ? "\n    Origen: " . $it['origen'] : '');
        }
        return implode("\n", $lineas);
    }

    /**
     * El campo de un codigo de item (para reabrir lo que devuelve la tarea 1).
     *
     * @param array $def
     * @param string $cod
     * @return string|null id del campo.
     */
    public static function field_of_code(array $def, string $cod): ?string {
        foreach (self::fields($def) as $id => $c) {
            if (strcasecmp($c['cod'], trim($cod)) === 0) {
                return $id;
            }
        }
        return null;
    }

    /**
     * Si un campo se puede editar: todos en borrador; en una ficha devuelta, solo los campos senalados (0.4 §1.6); ninguno
     * en una ficha enviada o aceptada.
     *
     * @param string $id
     * @param string $estado m0::BORRADOR, m0::ENVIADA, m0::DEVUELTA o m0::ACEPTADA.
     * @param string[] $devueltos ids de los campos devueltos.
     * @return bool
     */
    public static function editable(string $id, string $estado, array $devueltos): bool {
        if ($estado === m0::BORRADOR) {
            return true;
        }
        return $estado === m0::DEVUELTA && in_array($id, $devueltos, true);
    }

    /**
     * Al reenviar una ficha devuelta solo cambian los campos devueltos: el resto queda como se envio (no se puede reescribir
     * la ficha por el formulario).
     *
     * @param array $enviada Respuestas del envio anterior.
     * @param array $nuevas Respuestas del formulario (de clean()).
     * @param string[] $devueltos
     * @return array
     */
    public static function merge_returned(array $enviada, array $nuevas, array $devueltos): array {
        $salida = $enviada;
        foreach ($devueltos as $id) {
            if (array_key_exists($id, $nuevas)) {
                $salida[$id] = $nuevas[$id];
            }
            if (array_key_exists($id . '_otro', $nuevas)) {
                $salida[$id . '_otro'] = $nuevas[$id . '_otro'];
            }
        }
        return $salida;
    }

    /**
     * Origen de cada dato precargado: 'precarga' si la persona lo dejo igual, 'persona' si lo cambio.
     *
     * @param array $precarga id => valor propuesto.
     * @param array $datos Respuestas enviadas.
     * @return array id => origen.
     */
    public static function origins(array $precarga, array $datos): array {
        $salida = [];
        foreach ($precarga as $id => $valor) {
            $actual = $datos[$id] ?? '';
            $igual = is_array($valor) || is_array($actual) ? json_encode($actual) === json_encode($valor)
                : (string) $actual === (string) $valor;
            $salida[$id] = $igual ? 'precarga' : 'persona';
        }
        return $salida;
    }

    /**
     * Avance del formulario: secciones con todo lo obligatorio respondido.
     *
     * @param array $def
     * @param array $datos
     * @return array numero de seccion => bool completa.
     */
    public static function progress(array $def, array $datos): array {
        $faltan = self::missing($def, $datos);
        $porseccion = [];
        foreach (self::fields($def) as $id => $c) {
            $porseccion[$c['seccion']] = $porseccion[$c['seccion']] ?? true;
            foreach ($faltan as $f) {
                if ($f === $id || strpos($f, $id . '_otro') === 0 || strpos($f, $id . '.') === 0) {
                    $porseccion[$c['seccion']] = false;
                }
            }
        }
        return $porseccion;
    }
}
