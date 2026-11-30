<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema», pestana 2: el diagnostico autoaplicado y su interpretacion (documento 3, secciones 3 y 4).
 *
 * Los niveles los calcula el codigo, no el asistente (Especificacion TI, secciones 1 y 5): nivel declarado por el promedio de
 * los items de frecuencia de cada dimension (menos de 3,0 inicial; de 3,0 a menos de 4,0 intermedio; 4,0 o mas avanzado),
 * nivel demostrado por los puntos de su situacion de la parte E (0 inicial, 1 intermedio, 2 avanzado) y nivel final, el menor
 * de ambos. Alertas y hasta tres prioridades segun la seccion 4.5. El asistente recibe el resultado y escribe la sintesis.
 * El instrumento y su clave estan en nucleo_instrumento (generado desde el Word del cliente).
 *
 * Todo aqui es puro salvo get(), save() y submit(); lo ejercita cli/verificar_nucleo_fase1.php.
 */
class nucleo_diagnostico {

    const INICIAL = 'inicial';
    const INTERMEDIO = 'intermedio';
    const AVANZADO = 'avanzado';

    /** @var int[] Orden de los niveles. */
    const ORDEN = [self::INICIAL => 1, self::INTERMEDIO => 2, self::AVANZADO => 3];

    /** @var string[] Escala de las partes A a D. */
    const ESCALA = [1 => 'Nunca', 2 => 'Rara vez', 3 => 'Algunas veces', 4 => 'Frecuentemente', 5 => 'Siempre'];

    // Alertas de la seccion 4.5.
    const BRECHA_NO_PERCIBIDA = 'brecha_no_percibida';
    const FORTALEZA_NO_RECONOCIDA = 'fortaleza_no_reconocida';
    const PRIORIDAD_COINCIDENTE = 'prioridad_coincidente';
    const PRIORIDAD_NO_CONFIRMADA = 'prioridad_no_confirmada';

    /** @var int Maximo de ambitos en la parte F. */
    const MAX_F = 3;

    /** @var int Maximo de prioridades. */
    const MAX_PRIORIDADES = 3;

    /** @var array Dimensiones de cada unidad de la ruta base (documento 2.9, seccion 1.3). */
    const UNIDADES = [1 => ['D1', 'D2'], 2 => ['D3'], 3 => ['D4', 'D5', 'D6'], 4 => ['D7', 'D8']];

    /** @var int Largo maximo de las respuestas abiertas. */
    const LARGO = 2000;

    /**
     * Normaliza lo que llega del formulario: items i1..i35 de 1 a 5, situaciones s1..s8 de a a d, parte F (D1..D8, en el orden
     * del instrumento), las tres preguntas abiertas y la pregunta final.
     *
     * @param array $raw
     * @return array
     */
    public static function clean(array $raw): array {
        $salida = [];
        foreach (array_keys(nucleo_instrumento::ITEMS) as $n) {
            $v = $raw['i' . $n] ?? '';
            $salida['i' . $n] = (is_numeric($v) && (int) $v >= 1 && (int) $v <= 5) ? (int) $v : 0;
        }
        foreach (array_keys(nucleo_instrumento::SITUACIONES) as $s) {
            $v = strtolower((string) ($raw[strtolower($s)] ?? ''));
            $salida[strtolower($s)] = in_array($v, ['a', 'b', 'c', 'd'], true) ? $v : '';
        }
        $salida['f'] = array_values(array_intersect(array_keys(nucleo_instrumento::DIMENSIONES), array_map('strval', (array) ($raw['f'] ?? []))));
        foreach (['abierta_a', 'abierta_b', 'abierta_c', 'final'] as $k) {
            $salida[$k] = \core_text::substr(trim((string) ($raw[$k] ?? '')), 0, self::LARGO);
        }
        return $salida;
    }

    /**
     * Lo que falta para enviar el diagnostico: los 35 items, las 8 situaciones y la pregunta final; la parte F admite de cero a
     * tres ambitos. Las preguntas abiertas son opcionales.
     *
     * @param array $datos De clean().
     * @return string[] Claves que faltan o 'f_max' si se marcaron mas de tres ambitos.
     */
    public static function missing(array $datos): array {
        $faltan = [];
        foreach (array_keys(nucleo_instrumento::ITEMS) as $n) {
            if (empty($datos['i' . $n])) {
                $faltan[] = 'i' . $n;
            }
        }
        foreach (array_keys(nucleo_instrumento::SITUACIONES) as $s) {
            if (($datos[strtolower($s)] ?? '') === '') {
                $faltan[] = strtolower($s);
            }
        }
        if (count((array) ($datos['f'] ?? [])) > self::MAX_F) {
            $faltan[] = 'f_max';
        }
        if (trim((string) ($datos['final'] ?? '')) === '') {
            $faltan[] = 'final';
        }
        return $faltan;
    }

    /**
     * Nivel declarado a partir del promedio de los items de frecuencia.
     *
     * @param float $promedio
     * @return string
     */
    public static function declared_level(float $promedio): string {
        if ($promedio < 3.0) {
            return self::INICIAL;
        }
        return $promedio < 4.0 ? self::INTERMEDIO : self::AVANZADO;
    }

    /**
     * Nivel demostrado a partir de los puntos de la situacion (0, 1 o 2).
     *
     * @param int $puntos
     * @return string
     */
    public static function demonstrated_level(int $puntos): string {
        return [0 => self::INICIAL, 1 => self::INTERMEDIO, 2 => self::AVANZADO][$puntos] ?? self::INICIAL;
    }

    /**
     * El menor de dos niveles.
     *
     * @param string $a
     * @param string $b
     * @return string
     */
    public static function lower(string $a, string $b): string {
        return (self::ORDEN[$a] ?? 1) <= (self::ORDEN[$b] ?? 1) ? $a : $b;
    }

    /**
     * Interpretacion del diagnostico (documento 3, seccion 4).
     *
     * @param array $datos De clean(), completo (missing() vacio).
     * @return array ['dimensiones' => [D => ['nombre', 'unidad', 'promedio', 'declarado', 'puntos', 'demostrado', 'final',
     *         'marcada', 'alertas' => string[], 'prioridad' => int|null]], 'prioridades' => D[], 'fortalezas' => D[],
     *         'instrumento' => huella].
     */
    public static function compute(array $datos): array {
        $marcadas = (array) ($datos['f'] ?? []);
        $dims = [];
        foreach (nucleo_instrumento::CORRESPONDENCIA as $d => $c) {
            $suma = 0;
            foreach ($c['items'] as $n) {
                $suma += (int) ($datos['i' . $n] ?? 0);
            }
            $promedio = round($suma / count($c['items']), 2);
            $respuesta = (string) ($datos[strtolower($c['situacion'])] ?? '');
            $puntos = (int) (nucleo_instrumento::CLAVE[$c['situacion']]['puntos'][$respuesta] ?? 0);
            $declarado = self::declared_level($promedio);
            $demostrado = self::demonstrated_level($puntos);
            $final = self::lower($declarado, $demostrado);
            $marcada = in_array($d, $marcadas, true);
            $alertas = [];
            if ($declarado === self::AVANZADO && $demostrado === self::INICIAL) {
                $alertas[] = self::BRECHA_NO_PERCIBIDA;
            }
            if (self::ORDEN[$demostrado] > self::ORDEN[$declarado]) {
                $alertas[] = self::FORTALEZA_NO_RECONOCIDA;
            }
            if ($final === self::INICIAL && $marcada) {
                $alertas[] = self::PRIORIDAD_COINCIDENTE;
            }
            if ($marcada && $final === self::AVANZADO) {
                $alertas[] = self::PRIORIDAD_NO_CONFIRMADA;
            }
            $dims[$d] = ['nombre' => nucleo_instrumento::DIMENSIONES[$d], 'unidad' => (int) $c['unidad'],
                'promedio' => $promedio, 'declarado' => $declarado, 'puntos' => $puntos, 'demostrado' => $demostrado,
                'final' => $final, 'marcada' => $marcada, 'alertas' => $alertas, 'prioridad' => null];
        }

        // Prioridades, en este orden: brecha no percibida; nivel final inicial con prioridad coincidente; nivel final
        // inicial; nivel intermedio marcado en la parte F. A igual categoria, en el orden de las dimensiones.
        $categorias = [
            static function($x) {
                return in_array(self::BRECHA_NO_PERCIBIDA, $x['alertas'], true);
            },
            static function($x) {
                return in_array(self::PRIORIDAD_COINCIDENTE, $x['alertas'], true);
            },
            static function($x) {
                return $x['final'] === self::INICIAL;
            },
            static function($x) {
                return $x['final'] === self::INTERMEDIO && $x['marcada'];
            },
        ];
        $prioridades = [];
        foreach ($categorias as $cumple) {
            foreach ($dims as $d => $x) {
                if (count($prioridades) < self::MAX_PRIORIDADES && !in_array($d, $prioridades, true) && $cumple($x)) {
                    $prioridades[] = $d;
                }
            }
        }
        foreach ($prioridades as $i => $d) {
            $dims[$d]['prioridad'] = $i + 1;
        }
        $fortalezas = array_keys(array_filter($dims, static function($x) {
            return $x['final'] === self::AVANZADO;
        }));
        return ['dimensiones' => $dims, 'prioridades' => $prioridades, 'fortalezas' => $fortalezas,
            'instrumento' => nucleo_instrumento::HUELLA];
    }

    /**
     * Nivel de una unidad de la ruta base: el menor nivel final entre sus dimensiones; una dimension con alerta de brecha no
     * percibida se trata en el nivel inicial (documento 2.9, seccion 1.3).
     *
     * @param array $resultado De compute().
     * @param int $unidad 1 a 4.
     * @return string
     */
    public static function unit_level(array $resultado, int $unidad): string {
        $nivel = self::AVANZADO;
        foreach (self::UNIDADES[$unidad] ?? [] as $d) {
            $x = $resultado['dimensiones'][$d] ?? null;
            if (!$x) {
                return self::INICIAL;
            }
            $propio = in_array(self::BRECHA_NO_PERCIBIDA, $x['alertas'], true) ? self::INICIAL : $x['final'];
            $nivel = self::lower($nivel, $propio);
        }
        return $nivel;
    }

    /**
     * Resultado en texto para el asistente: por dimension, los niveles, las alertas y la prioridad (sin items ni clave), mas
     * la parte F, las respuestas abiertas y la pregunta final.
     *
     * @param array $resultado De compute().
     * @param array $datos De clean().
     * @return string
     */
    public static function to_text(array $resultado, array $datos): string {
        $nombres = [self::BRECHA_NO_PERCIBIDA => 'brecha no percibida', self::FORTALEZA_NO_RECONOCIDA => 'fortaleza no reconocida',
            self::PRIORIDAD_COINCIDENTE => 'prioridad coincidente', self::PRIORIDAD_NO_CONFIRMADA => 'prioridad no confirmada'];
        $lineas = ['MATRIZ DE BRECHAS (calculada por la plataforma; no la recalcule):'];
        foreach ($resultado['dimensiones'] as $d => $x) {
            $alertas = array_map(static function($a) use ($nombres) {
                return $nombres[$a] ?? $a;
            }, $x['alertas']);
            $lineas[] = '- ' . $d . '. ' . $x['nombre'] . ' (unidad ' . $x['unidad'] . '): declarado ' . $x['declarado']
                . ' (promedio ' . str_replace('.', ',', sprintf('%.1f', $x['promedio'])) . '), demostrado ' . $x['demostrado']
                . ', final ' . $x['final'] . '; alertas: ' . ($alertas ? implode(', ', $alertas) : 'ninguna')
                . '; prioridad: ' . ($x['prioridad'] ? $x['prioridad'] : 'no') . ($x['marcada'] ? '; marcada en la parte F' : '');
        }
        $lineas[] = 'Prioridades, en orden: ' . ($resultado['prioridades'] ? implode(', ', $resultado['prioridades']) : 'ninguna');
        $lineas[] = 'Fortalezas (nivel final avanzado): ' . ($resultado['fortalezas'] ? implode(', ', $resultado['fortalezas']) : 'ninguna');
        $lineas[] = '';
        foreach (['A', 'B', 'C'] as $letra) {
            $r = trim((string) ($datos['abierta_' . strtolower($letra)] ?? ''));
            if ($r !== '') {
                $lineas[] = 'Respuesta abierta de la parte ' . $letra . ': ' . $r;
            }
        }
        $lineas[] = 'Pregunta final de autoanálisis: ' . trim((string) ($datos['final'] ?? ''));
        return implode("\n", $lineas);
    }

    /**
     * Diagnostico de la persona en el curso.
     *
     * @param int $userid
     * @param int $courseid
     * @return \stdClass|null Fila con ->data y ->result (arrays) agregados.
     */
    public static function get(int $userid, int $courseid): ?\stdClass {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_diag', ['userid' => $userid, 'courseid' => $courseid]);
        if (!$fila) {
            return null;
        }
        $fila->data = self::clean((array) json_decode((string) $fila->respuestas, true));
        $fila->result = (array) json_decode((string) $fila->resultado, true);
        return $fila;
    }

    /**
     * Guarda el borrador (sin enviar). Un diagnostico enviado no se cambia.
     *
     * @param int $userid
     * @param int $courseid
     * @param array $datos De clean().
     * @return bool false si ya estaba enviado.
     */
    public static function save(int $userid, int $courseid, array $datos): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_diag', ['userid' => $userid, 'courseid' => $courseid]);
        $json = json_encode($datos, JSON_UNESCAPED_UNICODE);
        if ($fila && $fila->estado === nucleo::ENVIADO) {
            return false;
        }
        if ($fila) {
            $DB->update_record('local_chatbot_nucleo_diag', (object) ['id' => $fila->id, 'respuestas' => $json,
                'timemodified' => time()]);
        } else {
            $DB->insert_record('local_chatbot_nucleo_diag', (object) ['userid' => $userid, 'courseid' => $courseid,
                'respuestas' => $json, 'estado' => nucleo::BORRADOR, 'timecreated' => time(), 'timemodified' => time()]);
        }
        return true;
    }

    /**
     * Envia el diagnostico completo: calcula el resultado y lo deja enviado (un solo envio).
     *
     * @param int $userid
     * @param int $courseid
     * @param array $datos De clean(), completo.
     * @param int $perfilversion Version de la ficha de perfil vigente.
     * @return array|null El resultado, o null si falta algo o ya estaba enviado.
     */
    public static function submit(int $userid, int $courseid, array $datos, int $perfilversion): ?array {
        global $DB;
        if (self::missing($datos) !== [] || !self::save($userid, $courseid, $datos)) {
            return null;
        }
        $resultado = self::compute($datos);
        $fila = $DB->get_record('local_chatbot_nucleo_diag', ['userid' => $userid, 'courseid' => $courseid], '*', MUST_EXIST);
        $DB->update_record('local_chatbot_nucleo_diag', (object) ['id' => $fila->id,
            'resultado' => json_encode($resultado, JSON_UNESCAPED_UNICODE), 'perfilversion' => $perfilversion,
            'instrumento' => nucleo_instrumento::HUELLA, 'estado' => nucleo::ENVIADO, 'timesubmitted' => time(),
            'timemodified' => time()]);
        return $resultado;
    }
}
