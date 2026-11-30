<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras»: constantes y reglas comunes.
 *
 * El Nucleo es el nuevo Modulo 1 (Arquitectura del Modulo 1 de Interfases, documentos en «Documentos Cliente/Especificaciones
 * Modulo 1/»): seis pestanas, un solo asistente sin chat que publica paginas por etapa, y tablas propias
 * (local_chatbot_nucleo_*, db/upgradelib.php). Convive con el Modulo 1 anterior: se activa solo en los cursos de la lista
 * «nucleocursos» y con el interruptor «nucleo» encendido (plan, decision D-3).
 *
 * Las funciones que no consultan la base son puras y las ejercita cli/verificar_nucleo.php.
 */
class nucleo {

    /** @var string[] Las seis pestanas, en orden (Arquitectura, seccion 2). */
    const PESTANAS = [1 => 'bienvenida', 2 => 'diagnostico', 3 => 'ruta', 4 => 'proyecto', 5 => 'pdp', 6 => 'articulacion'];

    /** @var int Unidades de la ruta formativa base. */
    const UNIDADES = 4;

    /** @var string[] Las cuatro etapas de cada unidad (Arquitectura, seccion 5.2). */
    const ETAPAS = [1 => 'lectura', 2 => 'caso', 3 => 'propuesta', 4 => 'quiz'];

    /** @var string[] Campos obligatorios de la ficha de perfil (documento 3, seccion 2.2: P1 a P12; P13 es opcional). */
    const REQUERIDOS = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8', 'p9', 'p10', 'p11', 'p12'];

    // Estados que se guardan en las tablas del Nucleo.
    const BORRADOR = 'borrador';
    const ACEPTADO = 'aceptado';
    const ENVIADO = 'enviado';
    const EVALUADO = 'evaluado';
    const PROPUESTA = 'propuesta';
    const VALIDADO = 'validado';

    /**
     * Si el Nucleo funciona en un curso: interruptor «nucleo» encendido y curso en la lista «nucleocursos».
     *
     * @param int $courseid
     * @return bool
     */
    public static function active(int $courseid): bool {
        return ux::on('nucleo') && self::course_listed($courseid, (string) get_config('local_chatbot', 'nucleocursos'));
    }

    /**
     * Si un curso esta en una lista de ids separados por coma, espacio o punto y coma. Funcion pura.
     *
     * @param int $courseid
     * @param string $lista
     * @return bool
     */
    public static function course_listed(int $courseid, string $lista): bool {
        return ux::is_listed($courseid, $lista);
    }

    /**
     * Agrega un curso a una lista de ids sin repetirlo ni tocar los demas. Funcion pura.
     *
     * @param string $lista Valor actual del ajuste.
     * @param int $courseid
     * @return string
     */
    public static function add_to_list(string $lista, int $courseid): string {
        if (self::course_listed($courseid, $lista)) {
            return trim($lista);
        }
        $ids = array_values(array_filter(preg_split('/[\s,;]+/', trim($lista)), static function($p) {
            return $p !== '';
        }));
        $ids[] = (string) $courseid;
        return implode(',', $ids);
    }

    /**
     * Si la persona acepto las condiciones de uso de la IA y su aceptacion sigue vigente. Misma regla que
     * profile::consent_is_current() del Modulo 1 anterior (RU-CONS-002, sin excepciones por rol): acepto si hay fecha de
     * aceptacion; vale si se sello sin version, si hoy falta declarar algun antecedente o si la version sellada es la vigente.
     * Funcion pura.
     *
     * @param int $fecha timeconditions (0 si no acepto).
     * @param string $sellada Version de los antecedentes al aceptar (condiciones).
     * @param string $vigente profile::disclosure_version() de hoy.
     * @return bool
     */
    public static function conditions_current(int $fecha, string $sellada, string $vigente): bool {
        if ($fecha <= 0) {
            return false;
        }
        $sellada = trim($sellada);
        return $sellada === '' || $vigente === '' || $vigente === $sellada;
    }

    /**
     * Si la ficha de perfil tiene los campos obligatorios P1 a P12 con respuesta. Funcion pura.
     *
     * Un campo cuenta si es texto no vacio o una lista (o un grupo de subcampos) con al menos un valor no vacio. Las reglas
     * finas de cada campo (subcampos de P3 y P11, opciones validas) las agrega la Fase 1 sobre esta misma funcion.
     *
     * @param array $datos Campos de la ficha (claves p1 a p13).
     * @return bool
     */
    public static function profile_complete(array $datos): bool {
        foreach (self::REQUERIDOS as $clave) {
            if (!self::answered($datos[$clave] ?? null)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Si un valor de formulario tiene respuesta. Funcion pura.
     *
     * @param mixed $valor
     * @return bool
     */
    public static function answered($valor): bool {
        if (is_array($valor)) {
            foreach ($valor as $v) {
                if (self::answered($v)) {
                    return true;
                }
            }
            return false;
        }
        return $valor !== null && trim((string) $valor) !== '';
    }

    /**
     * Tipo de pagina de una etapa de la ruta base (u1e1 a u4e4). Funcion pura.
     *
     * @param int $unidad 1 a 4.
     * @param int $etapa 1 a 4.
     * @return string
     */
    public static function stage_type(int $unidad, int $etapa): string {
        return 'u' . $unidad . 'e' . $etapa;
    }
}
