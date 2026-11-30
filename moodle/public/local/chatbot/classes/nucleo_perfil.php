<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema», pestana 1: la ficha de perfil (P1 a P13) del documento 3, seccion 2, textual, y el
 * calendario estimado de la ruta que acompana la pagina de bienvenida.
 *
 * El nombre y el correo no se preguntan: los toma Moodle (y no viajan al asistente). La ficha se guarda en
 * local_chatbot_nucleo_perfil.datos; cada cambio sube su version. Todo aqui es puro salvo get()/save(); lo ejercita
 * cli/verificar_nucleo_fase1.php.
 */
class nucleo_perfil {

    const T_UNA = 'una';
    const T_VARIAS = 'varias';
    const T_TEXTO = 'texto';
    const T_PARRAFO = 'parrafo';
    const T_NUMERO = 'numero';

    /** @var int Largo maximo de un texto breve y de un parrafo. */
    const LARGO_TEXTO = 255;
    const LARGO_PARRAFO = 2000;

    /** @var string[] Opciones de modalidad (P5 y la modalidad del curso de aplicacion, P11). */
    const MODALIDADES = ['presencial' => 'Presencial', 'elearning' => 'E-learning asincrónico',
        'sincronica' => 'Virtual sincrónica', 'combinada' => 'Combinación de modalidades'];

    /** @var float[] Horas semanales que se usan para el calendario segun P12 (punto medio de cada tramo; menos de 1 hora: 0,75). */
    const HORAS_SEMANA = ['menos1' => 0.75, '1a2' => 1.5, '2a4' => 3.0, 'mas4' => 4.5];

    /** @var float[] Tiempos de referencia del prompt maestro (pestana 1), en horas. El PDP suma despues el tiempo de sus apoyos. */
    const TIEMPOS = [2 => 1 / 3, 3 => 8.0, 4 => 4.0, 5 => 1.0];

    /**
     * La ficha, por bloque, con sus campos. Cada campo: id, tipo, num, label, opciones (en las de eleccion), otro (opcion
     * que pide precisar en texto) y opcional.
     *
     * @return array numero => ['titulo' => string, 'campos' => array].
     */
    public static function sections(): array {
        return [
            1 => ['titulo' => 'Contexto de desempeño', 'campos' => [
                ['id' => 'p1', 'num' => 'P1', 'tipo' => self::T_UNA, 'label' => 'Rol principal en la formación', 'otro' => 'otro',
                    'opciones' => ['facilitador' => 'Facilitador o relator', 'docente' => 'Docente de formación técnico-profesional',
                        'tutor' => 'Tutor o tutora e-learning', 'coordinacion' => 'Coordinación académica',
                        'diseno' => 'Diseño instruccional', 'otro' => 'Otro']],
                ['id' => 'p2', 'num' => 'P2', 'tipo' => self::T_UNA, 'otro' => 'otro',
                    'label' => 'Tipo de institución en que se desempeña con mayor frecuencia',
                    'opciones' => ['otec' => 'OTEC', 'empresa' => 'Empresa (capacitación interna)',
                        'liceo' => 'Liceo técnico-profesional, CFT o IP',
                        'fundacion' => 'Fundación u organismo de programas sociales', 'otro' => 'Otro']],
                ['id' => 'p3', 'num' => 'P3', 'tipo' => self::T_UNA, 'label' => 'Sector productivo', 'otro' => 'otro',
                    'opciones' => ['construccion' => 'Construcción', 'mineria' => 'Minería', 'comercio' => 'Comercio',
                        'logistica' => 'Logística y transporte', 'salud' => 'Salud y cuidados',
                        'gastronomia' => 'Gastronomía y turismo', 'agricola' => 'Agrícola', 'manufactura' => 'Manufactura',
                        'administrativos' => 'Servicios administrativos', 'ti' => 'Tecnologías de la información',
                        'energia' => 'Energía', 'otro' => 'Otro']],
                ['id' => 'p3_especialidad', 'num' => 'P3', 'tipo' => self::T_TEXTO, 'label' => 'Especialidad',
                    'ayuda' => 'En texto breve.'],
                ['id' => 'p4', 'num' => 'P4', 'tipo' => self::T_UNA, 'otro' => 'otro',
                    'label' => 'Tipo de programa en que participa con mayor frecuencia',
                    'opciones' => ['oficios' => 'Cursos de oficios', 'certificacion' => 'Programas conducentes a certificación',
                        'interna' => 'Capacitación interna o corporativa',
                        'sociales' => 'Programas sociales o territoriales', 'otro' => 'Otro']],
                ['id' => 'p5', 'num' => 'P5', 'tipo' => self::T_UNA, 'label' => 'Modalidad habitual',
                    'opciones' => self::MODALIDADES],
            ]],
            2 => ['titulo' => 'Participantes', 'campos' => [
                ['id' => 'p6', 'num' => 'P6', 'tipo' => self::T_UNA, 'label' => 'Tamaño habitual de los grupos',
                    'opciones' => ['1a10' => '1 a 10', '11a20' => '11 a 20', '21a30' => '21 a 30', '31a40' => '31 a 40',
                        'mas40' => 'Más de 40']],
                ['id' => 'p7', 'num' => 'P7', 'tipo' => self::T_VARIAS, 'otro' => 'otro',
                    'label' => 'Características de las personas participantes', 'ayuda' => 'Puede marcar varias.',
                    'opciones' => ['activos' => 'Trabajadoras y trabajadores en activo', 'desocupados' => 'Personas desocupadas',
                        'jovenes' => 'Jóvenes', 'mayores' => 'Personas mayores', 'migrantes' => 'Personas migrantes',
                        'discapacidad' => 'Personas con discapacidad', 'escolaridad' => 'Escolaridad heterogénea',
                        'otro' => 'Otro']],
            ]],
            3 => ['titulo' => 'Trayectoria', 'campos' => [
                ['id' => 'p8', 'num' => 'P8', 'tipo' => self::T_UNA, 'label' => 'Años de experiencia como persona facilitadora',
                    'opciones' => ['menos1' => 'Menos de 1', '1a3' => '1 a 3', '4a7' => '4 a 7', '8a12' => '8 a 12',
                        'mas12' => 'Más de 12']],
                ['id' => 'p9', 'num' => 'P9', 'tipo' => self::T_UNA, 'label' => 'Formación previa en el enfoque de competencias',
                    'opciones' => ['sistematica' => 'Sí, formación sistemática', 'breve' => 'Sí, formación breve', 'no' => 'No']],
                ['id' => 'p10', 'num' => 'P10', 'tipo' => self::T_UNA,
                    'label' => 'Familiaridad con perfiles ChileValora y planes formativos SENCE',
                    'opciones' => ['habitual' => 'Los uso habitualmente', 'poco' => 'Los conozco, pero los uso poco',
                        'no' => 'No los conozco']],
            ]],
            4 => ['titulo' => 'Aplicación', 'campos' => [
                ['id' => 'p11_curso', 'num' => 'P11', 'tipo' => self::T_TEXTO, 'label' => 'Curso en que aplicará lo aprendido',
                    'ayuda' => 'Nombre del curso, plan formativo o módulo.'],
                ['id' => 'p11_horas', 'num' => 'P11', 'tipo' => self::T_NUMERO, 'label' => 'Horas del curso'],
                ['id' => 'p11_modalidad', 'num' => 'P11', 'tipo' => self::T_UNA, 'label' => 'Modalidad del curso',
                    'opciones' => self::MODALIDADES],
                ['id' => 'p11_participantes', 'num' => 'P11', 'tipo' => self::T_NUMERO, 'label' => 'Número de participantes'],
                ['id' => 'p11_aprendizaje', 'num' => 'P11', 'tipo' => self::T_PARRAFO, 'label' => 'Un aprendizaje esperado del curso'],
                ['id' => 'p12', 'num' => 'P12', 'tipo' => self::T_UNA, 'label' => 'Tiempo semanal disponible para el módulo',
                    'opciones' => ['menos1' => 'Menos de 1 hora', '1a2' => '1 a 2 horas', '2a4' => '2 a 4 horas',
                        'mas4' => 'Más de 4 horas']],
                ['id' => 'p13', 'num' => 'P13', 'tipo' => self::T_PARRAFO, 'label' => 'Qué espera fortalecer en este módulo',
                    'opcional' => true],
            ]],
        ];
    }

    /**
     * Todos los campos, por id.
     *
     * @return array id => campo.
     */
    public static function fields(): array {
        $salida = [];
        foreach (self::sections() as $s) {
            foreach ($s['campos'] as $c) {
                $salida[$c['id']] = $c;
            }
        }
        return $salida;
    }

    /**
     * Normaliza lo que llega del formulario: solo campos y opciones conocidos, textos recortados, numeros enteros no
     * negativos y el texto de «Otro» solo si se eligio «Otro».
     *
     * @param array $raw
     * @return array
     */
    public static function clean(array $raw): array {
        $salida = [];
        foreach (self::fields() as $id => $c) {
            $v = $raw[$id] ?? null;
            if ($c['tipo'] === self::T_UNA) {
                $v = is_string($v) && isset($c['opciones'][$v]) ? $v : '';
            } else if ($c['tipo'] === self::T_VARIAS) {
                $v = array_values(array_intersect(array_keys($c['opciones']), array_map('strval', (array) $v)));
            } else if ($c['tipo'] === self::T_NUMERO) {
                $v = is_numeric($v) && (int) $v >= 0 ? (string) (int) $v : '';
            } else {
                $largo = $c['tipo'] === self::T_PARRAFO ? self::LARGO_PARRAFO : self::LARGO_TEXTO;
                $v = \core_text::substr(trim((string) $v), 0, $largo);
            }
            $salida[$id] = $v;
            if (!empty($c['otro'])) {
                $eligio = $c['tipo'] === self::T_VARIAS ? in_array($c['otro'], $v, true) : $v === $c['otro'];
                $salida[$id . '_otro'] = $eligio ? \core_text::substr(trim((string) ($raw[$id . '_otro'] ?? '')), 0,
                    self::LARGO_TEXTO) : '';
            }
        }
        return $salida;
    }

    /**
     * Campos obligatorios sin responder (P1 a P12, con su «Otro» precisado). P13 es opcional.
     *
     * @param array $datos Ficha (de clean()).
     * @return string[] ids de los campos que faltan, en orden.
     */
    public static function missing(array $datos): array {
        $faltan = [];
        foreach (self::fields() as $id => $c) {
            if (!empty($c['opcional'])) {
                continue;
            }
            $v = $datos[$id] ?? null;
            if (!nucleo::answered($v)) {
                $faltan[] = $id;
                continue;
            }
            if (!empty($c['otro'])) {
                $eligio = $c['tipo'] === self::T_VARIAS ? in_array($c['otro'], (array) $v, true) : $v === $c['otro'];
                if ($eligio && trim((string) ($datos[$id . '_otro'] ?? '')) === '') {
                    $faltan[] = $id . '_otro';
                }
            }
        }
        return $faltan;
    }

    /**
     * Texto legible de una respuesta (la etiqueta de la opcion, con lo precisado en «Otro»).
     *
     * @param array $datos
     * @param string $id
     * @return string
     */
    public static function answer_text(array $datos, string $id): string {
        $c = self::fields()[$id] ?? null;
        if (!$c) {
            return '';
        }
        $v = $datos[$id] ?? '';
        if (in_array($c['tipo'], [self::T_UNA, self::T_VARIAS], true)) {
            $partes = [];
            foreach ((array) $v as $k) {
                $texto = $c['opciones'][$k] ?? '';
                if (!empty($c['otro']) && $k === $c['otro'] && trim((string) ($datos[$id . '_otro'] ?? '')) !== '') {
                    $texto .= ': ' . trim((string) $datos[$id . '_otro']);
                }
                $partes[] = $texto;
            }
            return implode('; ', array_filter($partes));
        }
        return trim((string) $v);
    }

    /**
     * La ficha en texto para el asistente: cada campo con su numero y su rotulo. Sin nombre ni correo (no estan en la
     * ficha); el llamador la pasa ademas por pseudonymizer::scrub().
     *
     * @param array $datos
     * @return string
     */
    public static function to_text(array $datos): string {
        $lineas = [];
        foreach (self::sections() as $s) {
            $lineas[] = $s['titulo'] . ':';
            foreach ($s['campos'] as $c) {
                $r = self::answer_text($datos, $c['id']);
                $lineas[] = '- ' . $c['num'] . '. ' . $c['label'] . ': ' . ($r !== '' ? $r : '(sin respuesta)');
            }
        }
        return implode("\n", $lineas);
    }

    /**
     * Nota de contexto de las paginas (formato comun del prompt maestro): sector, modalidad y curso de aplicacion.
     *
     * @param array $datos
     * @param string $nivel Nivel de la pagina, si corresponde ('' en las de la pestana 1 y 2).
     * @return array Lista de [rotulo, valor] sin los vacios.
     */
    public static function context_note(array $datos, string $nivel = ''): array {
        $sector = self::answer_text($datos, 'p3');
        $esp = trim((string) ($datos['p3_especialidad'] ?? ''));
        $curso = trim((string) ($datos['p11_curso'] ?? ''));
        return array_values(array_filter([
            ['Sector', $sector . ($esp !== '' ? ' · ' . $esp : '')],
            ['Modalidad', self::answer_text($datos, 'p5')],
            ['Curso de aplicación', $curso],
            ['Nivel', $nivel],
        ], static function($par) {
            return trim($par[1]) !== '' && trim($par[1]) !== '·';
        }));
    }

    /**
     * Calendario estimado de la ruta (prompt maestro, pestana 1): horas de cada pestana segun los tiempos de referencia y
     * semanas segun el tiempo semanal disponible (P12). El PDP suma despues el tiempo de sus apoyos. Funcion pura.
     *
     * @param string $p12 Opcion de P12.
     * @return array ['horas_semana' => float, 'filas' => [pestana => ['horas' => float, 'desde' => int, 'hasta' => int]],
     *         'semanas' => int]; filas vacias si P12 no tiene una opcion valida.
     */
    public static function calendar(string $p12): array {
        $porsemana = self::HORAS_SEMANA[$p12] ?? 0.0;
        if ($porsemana <= 0) {
            return ['horas_semana' => 0.0, 'filas' => [], 'semanas' => 0];
        }
        $filas = [];
        $acumulado = 0.0;
        foreach (self::TIEMPOS as $pestana => $horas) {
            $desde = (int) floor($acumulado / $porsemana + 1e-9) + 1;
            $acumulado += $horas;
            $hasta = max($desde, (int) ceil($acumulado / $porsemana - 1e-9));
            $filas[$pestana] = ['horas' => $horas, 'desde' => $desde, 'hasta' => $hasta];
        }
        return ['horas_semana' => $porsemana, 'filas' => $filas, 'semanas' => end($filas)['hasta']];
    }

    /**
     * Ficha guardada de la persona en el curso.
     *
     * @param int $userid
     * @param int $courseid
     * @return \stdClass|null Fila con ->data (array) agregado.
     */
    public static function get(int $userid, int $courseid): ?\stdClass {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_perfil', ['userid' => $userid, 'courseid' => $courseid]);
        if (!$fila) {
            return null;
        }
        $fila->data = self::clean((array) json_decode((string) $fila->datos, true));
        return $fila;
    }

    /**
     * Guarda la ficha (y la aceptacion de las condiciones, si se da). La version sube solo si cambian los datos.
     *
     * @param int $userid
     * @param int $courseid
     * @param array $datos De clean().
     * @param bool $acepta Si marco la aceptacion de las condiciones de uso de la IA.
     * @return \stdClass La fila guardada.
     */
    public static function save(int $userid, int $courseid, array $datos, bool $acepta): \stdClass {
        global $DB;
        $ahora = time();
        $json = json_encode($datos, JSON_UNESCAPED_UNICODE);
        $fila = $DB->get_record('local_chatbot_nucleo_perfil', ['userid' => $userid, 'courseid' => $courseid]);
        if (!$fila) {
            $fila = (object) ['userid' => $userid, 'courseid' => $courseid, 'datos' => $json, 'version' => 1,
                'condiciones' => null, 'timeconditions' => 0, 'timecreated' => $ahora, 'timemodified' => $ahora];
            $fila->id = $DB->insert_record('local_chatbot_nucleo_perfil', $fila);
        } else if ($fila->datos !== $json) {
            $fila->datos = $json;
            $fila->version = (int) $fila->version + 1;
            $fila->timemodified = $ahora;
            $DB->update_record('local_chatbot_nucleo_perfil', $fila);
        }
        $vigente = profile::disclosure_version();
        if ($acepta && !nucleo::conditions_current((int) $fila->timeconditions, (string) $fila->condiciones, $vigente)) {
            $fila->condiciones = $vigente;
            $fila->timeconditions = $ahora;
            $DB->update_record('local_chatbot_nucleo_perfil', $fila);
        }
        return $fila;
    }
}
