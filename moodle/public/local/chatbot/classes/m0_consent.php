<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: aceptaciones de los textos (3.3 §4 y 0.8 §10). Registro versionado por persona y texto: cada aceptacion y cada
 * retiro es una fila (la constancia, sin contenido). Una aceptacion es vigente si su version es la del texto actual y no fue
 * retirada; una nueva version exige aceptar de nuevo al ingresar. El retiro detiene de inmediato las llamadas al asistente
 * (m0_cola no llama sin aceptacion vigente).
 *
 * El gestor de politicas de Moodle no permite textos distintos segun el grupo (3.3 §4.1): por eso las aceptaciones las
 * gestiona el plugin, con el enlace «Mis consentimientos» en «Privacidad y politicas» del perfil (lib.php).
 */
class m0_consent {

    /** @var string Estados de una aceptacion. */
    const ACEPTADA = 'aceptada';
    const RETIRADA = 'retirada';

    /**
     * Si una fila es la aceptacion vigente de un texto. Funcion pura.
     *
     * @param \stdClass|null $fila Ultima fila de la persona para ese texto.
     * @param string $vigente Version actual del texto.
     * @return bool
     */
    public static function is_current(?\stdClass $fila, string $vigente): bool {
        return $fila !== null && $fila->estado === self::ACEPTADA && (string) $fila->version === $vigente && $vigente !== '';
    }

    /**
     * Ultima fila de la persona para un texto.
     *
     * @param int $userid
     * @param string $texto
     * @return \stdClass|null
     */
    public static function latest(int $userid, string $texto): ?\stdClass {
        global $DB;
        $filas = $DB->get_records('local_chatbot_m0_acepta', ['userid' => $userid, 'texto' => $texto], 'id DESC', '*', 0, 1);
        return $filas ? reset($filas) : null;
    }

    /**
     * Si la persona tiene aceptada la version vigente de un texto.
     *
     * @param int $userid
     * @param string $texto
     * @return bool
     */
    public static function current(int $userid, string $texto): bool {
        return self::is_current(self::latest($userid, $texto), m0_textos::version($texto, m0_textos::values()));
    }

    /**
     * Si la persona tiene vigentes todos los textos de su grupo (condicion para registrar datos y llamar al asistente).
     *
     * @param int $userid
     * @param string $grupo
     * @return bool
     */
    public static function all_current(int $userid, string $grupo): bool {
        foreach (m0_textos::required($grupo) as $texto) {
            if (!self::current($userid, $texto)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Registra la aceptacion de la version vigente de un texto (si ya estaba vigente, no hace nada).
     *
     * @param int $userid
     * @param int $courseid
     * @param string $texto
     * @param string $modulo Modulo de origen (m0 o m1).
     * @return bool Si quedo vigente.
     */
    public static function accept(int $userid, int $courseid, string $texto, string $modulo = 'm0'): bool {
        global $DB;
        if (!isset(m0_textos::definitions()[$texto])) {
            return false;
        }
        $vigente = m0_textos::version($texto, m0_textos::values());
        if (self::is_current(self::latest($userid, $texto), $vigente)) {
            return true;
        }
        $ahora = time();
        $DB->insert_record('local_chatbot_m0_acepta', (object) ['userid' => $userid, 'courseid' => $courseid, 'texto' => $texto,
            'version' => $vigente, 'estado' => self::ACEPTADA, 'modulo' => $modulo, 'timeaccepted' => $ahora,
            'timewithdrawn' => 0, 'timecreated' => $ahora, 'timemodified' => $ahora]);
        return true;
    }

    /**
     * Retira la aceptacion de un texto (por autoservicio). Queda registrada; el asistente deja de procesar los datos.
     *
     * @param int $userid
     * @param string $texto
     * @return bool Si habia una aceptacion que retirar.
     */
    public static function withdraw(int $userid, string $texto): bool {
        global $DB;
        $fila = self::latest($userid, $texto);
        if (!$fila || $fila->estado !== self::ACEPTADA) {
            return false;
        }
        $ahora = time();
        $DB->insert_record('local_chatbot_m0_acepta', (object) ['userid' => $userid, 'courseid' => (int) $fila->courseid,
            'texto' => $texto, 'version' => (string) $fila->version, 'estado' => self::RETIRADA, 'modulo' => (string) $fila->modulo,
            'timeaccepted' => (int) $fila->timeaccepted, 'timewithdrawn' => $ahora, 'timecreated' => $ahora,
            'timemodified' => $ahora]);
        return true;
    }

    /**
     * Historial de aceptaciones y retiros de la persona, del mas reciente al mas antiguo.
     *
     * @param int $userid
     * @return \stdClass[]
     */
    public static function history(int $userid): array {
        global $DB;
        return array_values($DB->get_records('local_chatbot_m0_acepta', ['userid' => $userid], 'id DESC'));
    }
}
