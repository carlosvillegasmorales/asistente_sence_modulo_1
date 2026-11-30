<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema»: condiciones de habilitacion de las pestanas del curso (Especificacion TI, seccion 2: «La
 * habilitacion se configura con las condiciones de finalizacion y las restricciones de acceso de Moodle»).
 *
 * Mismo mecanismo que course_bridge del Modulo 1 anterior: una actividad del curso por hito, reconocida por su codigo
 * (NC-PASO-*), con finalizacion manual y oculta en la portada (disponible, no visible). El plugin la marca cuando el hito esta
 * cumplido en el asistente y la desmarca si deja de estarlo; cada pestaña del curso se abre con la actividad del hito anterior
 * completada (restriccion de acceso de su seccion). La verdad vive en los datos del asistente; el curso la refleja.
 *
 * Sin actividades NC-PASO-* en el curso, sync() no hace nada. Las crea cli/configurar_nucleo.php.
 * Las funciones puras las ejercita cli/verificar_nucleo_condiciones.php.
 */
class nucleo_bridge {

    /**
     * @var array Hito => codigo de la actividad, pestana donde va la actividad y pestana que abre (Especificacion TI, seccion 2:
     *      pestana 2 con la ficha completa y las condiciones aceptadas; 3 con el diagnostico; 4 con el quiz de la unidad 4; 5 con la
     *      realimentacion del proyecto; 6 con el PDP validado).
     */
    const HITOS = [
        'perfil' => ['code' => 'NC-PASO-PERFIL', 'pestana' => 1, 'abre' => 2],
        'diagnostico' => ['code' => 'NC-PASO-DIAG', 'pestana' => 2, 'abre' => 3],
        'ruta' => ['code' => 'NC-PASO-RUTA', 'pestana' => 3, 'abre' => 4],
        'proyecto' => ['code' => 'NC-PASO-PROY', 'pestana' => 4, 'abre' => 5],
        'pdp' => ['code' => 'NC-PASO-PDP', 'pestana' => 5, 'abre' => 6],
    ];

    /**
     * Si cada hito esta cumplido, segun la ruta del Nucleo. Funcion pura.
     *
     * @param array $estado Entrada de ruta_nucleo::model() (ruta_nucleo::state()).
     * @return array hito => bool.
     */
    public static function milestones(array $estado): array {
        $pasos = ruta_nucleo::model($estado)['pasos'];
        $n = ['perfil' => 1, 'diagnostico' => 2, 'ruta' => 3, 'proyecto' => 4, 'pdp' => 5];
        $salida = [];
        foreach ($n as $hito => $pestana) {
            $salida[$hito] = !empty($pasos[$pestana]['done']);
        }
        return $salida;
    }

    /**
     * Hito de un codigo de actividad, o '' si no es del Nucleo. Funcion pura.
     *
     * @param string $codigo
     * @return string
     */
    public static function milestone_for_code(string $codigo): string {
        foreach (self::HITOS as $hito => $def) {
            if ($def['code'] === trim($codigo)) {
                return $hito;
            }
        }
        return '';
    }

    /**
     * La condicion «actividad completada» de una actividad. Funcion pura.
     *
     * @param int $cmid
     * @return array
     */
    public static function condition(int $cmid): array {
        return ['type' => 'completion', 'cm' => $cmid, 'e' => 1];
    }

    /**
     * La restriccion de acceso de una seccion con la condicion del hito, sin tocar las demas condiciones que tenga (las pudo
     * poner el cliente). Si ya la tiene, queda igual. Funcion pura.
     *
     * @param string|null $json Restriccion actual (course_sections.availability).
     * @param int $cmid Actividad del hito anterior.
     * @return string JSON.
     */
    public static function availability_with(?string $json, int $cmid): string {
        $arbol = json_decode((string) $json, true);
        if (!is_array($arbol) || !is_array($arbol['c'] ?? null)) {
            $arbol = ['op' => '&', 'c' => [], 'showc' => []];
        } else if (($arbol['op'] ?? '&') !== '&') {
            // Una «o» (|) del cliente: se conserva como subarbol (sin show, que solo va en la raiz) y se exige ademas el hito.
            unset($arbol['show'], $arbol['showc']);
            $arbol = $arbol['c'] ? ['op' => '&', 'c' => [$arbol], 'showc' => [true]] : ['op' => '&', 'c' => [], 'showc' => []];
        }
        foreach ($arbol['c'] as $c) {
            if (($c['type'] ?? '') === 'completion' && (int) ($c['cm'] ?? 0) === $cmid) {
                return (string) $json;
            }
        }
        $c = array_values($arbol['c']);
        $showc = array_pad(array_slice(array_values((array) ($arbol['showc'] ?? [])), 0, count($c)), count($c), true);
        $c[] = self::condition($cmid);
        $showc[] = true;
        return (string) json_encode(['op' => '&', 'c' => $c, 'showc' => $showc]);
    }

    /**
     * La restriccion de una seccion sin las condiciones de los hitos del Nucleo (para retroceder). Funcion pura.
     *
     * @param string|null $json
     * @param int[] $cmids Actividades de los hitos.
     * @return string|null JSON, o null si no queda ninguna condicion.
     */
    public static function availability_without(?string $json, array $cmids): ?string {
        $arbol = json_decode((string) $json, true);
        if (!is_array($arbol) || !is_array($arbol['c'] ?? null)) {
            return $json === null || $json === '' ? null : $json;
        }
        $c = [];
        $showc = [];
        foreach ($arbol['c'] as $i => $cond) {
            if (($cond['type'] ?? '') === 'completion' && in_array((int) ($cond['cm'] ?? 0), $cmids, true)) {
                continue;
            }
            $c[] = $cond;
            $showc[] = $arbol['showc'][$i] ?? true;
        }
        if (!$c) {
            return null;
        }
        return (string) json_encode(['op' => $arbol['op'] ?? '&', 'c' => $c] + (($arbol['op'] ?? '&') === '&' ? ['showc' => $showc]
            : ['show' => $arbol['show'] ?? true]));
    }

    /**
     * Estado de finalizacion que corresponde a cada actividad, solo las que difieren del actual. Funcion pura.
     *
     * @param array $hitos hito => bool (milestones()).
     * @param array $actual hito => estado de finalizacion actual (0 incompleta, 1 completa, 2 aprobada...).
     * @return array hito => 1 (completar) o 0 (desmarcar).
     */
    public static function pending_changes(array $hitos, array $actual): array {
        $cambios = [];
        foreach ($actual as $hito => $estado) {
            if (!array_key_exists($hito, $hitos)) {
                continue;
            }
            $hecho = in_array((int) $estado, [1, 2], true);
            if ($hitos[$hito] && !$hecho) {
                $cambios[$hito] = 1;
            } else if (!$hitos[$hito] && $hecho) {
                $cambios[$hito] = 0;
            }
        }
        return $cambios;
    }

    /**
     * Las actividades de los hitos en un curso.
     *
     * @param int $courseid
     * @return \cm_info[] hito => actividad.
     */
    public static function milestone_cms(int $courseid): array {
        $cms = [];
        foreach (get_fast_modinfo($courseid)->cms as $cm) {
            $hito = self::milestone_for_code((string) $cm->idnumber);
            if ($hito !== '' && !isset($cms[$hito])) {
                $cms[$hito] = $cm;
            }
        }
        return $cms;
    }

    /**
     * Deja las actividades de los hitos iguales al estado real de la persona en el asistente. Idempotente y barato; nunca
     * interrumpe la pagina.
     *
     * @param int $userid
     * @param int $courseid
     * @return array hito => estado aplicado.
     */
    public static function sync(int $userid, int $courseid): array {
        global $CFG, $DB;
        try {
            $cms = self::milestone_cms($courseid);
            if (!$cms || $userid <= 0) {
                return [];
            }
            require_once($CFG->dirroot . '/lib/completionlib.php');
            $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
            $completion = new \completion_info($course);
            if (!$completion->is_enabled()) {
                return [];
            }
            $actual = [];
            foreach ($cms as $hito => $cm) {
                if ($completion->is_enabled($cm) == COMPLETION_TRACKING_MANUAL) {
                    $actual[$hito] = (int) $completion->get_data($cm, false, $userid)->completionstate;
                }
            }
            $cambios = self::pending_changes(self::milestones(ruta_nucleo::state($userid, $courseid)), $actual);
            foreach ($cambios as $hito => $estado) {
                $completion->update_state($cms[$hito], $estado ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE, $userid);
            }
            return $cambios;
        } catch (\Throwable $e) {
            debugging('local_chatbot: no se pudo sincronizar el Nucleo con el curso: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }
    }
}
