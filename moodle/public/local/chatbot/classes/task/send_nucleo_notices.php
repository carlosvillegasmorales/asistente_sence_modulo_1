<?php
namespace local_chatbot\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Tarea de cada hora del Modulo 1 «Nucleo del Ecosistema», en los cursos del Nucleo activos:
 *
 * 1. Articulacion con los Modulos 2 y 3 (Especificacion TI, seccion 4, flujo 9, y seccion 6: el resultado se procesa «al
 *    validarse la ficha», «al validarse el diseno», «al consolidarse el documento de reflexion»). Revisa los resultados nuevos de
 *    las personas con el PDP validado (nucleo_articulacion::scan()) y el asistente publica la propuesta de actualizacion de cada uno
 *    que crea, cambia de prioridad o cierra una meta. Asi la propuesta no espera a que la persona vuelva a la pestana 6. Depende
 *    solo del interruptor «nucleo».
 * 2. Avisos de pendientes (classes/tablero_nucleo.php), con el interruptor «avisosnucleo» y las preferencias de notificacion de
 *    Moodle. Cada aviso se envia una vez; los repetibles, cada tantos dias como su plazo mientras sigan activos.
 */
class send_nucleo_notices extends \core\task\scheduled_task {

    /** @var int Propuestas que el asistente redacta como maximo en una pasada (las demas quedan para la siguiente). */
    const MAX_PROPUESTAS = 10;

    /**
     * @return string
     */
    public function get_name() {
        return get_string('task_send_nucleo_notices', 'local_chatbot');
    }

    /**
     * @return void
     */
    public function execute() {
        global $DB;
        if (!\local_chatbot\ux::on('nucleo')) {
            mtrace('Nucleo apagado en la configuracion del plugin.');
            return;
        }
        $avisos = \local_chatbot\ux::on('avisosnucleo');
        $ahora = time();
        $total = 0;
        $personas = 0;
        $resultados = 0;
        $propuestas = 0;
        $cursos = array_filter(array_map('intval', preg_split('/[\s,;]+/', (string) get_config('local_chatbot', 'nucleocursos'))));
        foreach (array_unique($cursos) as $courseid) {
            $context = \context_course::instance($courseid, IGNORE_MISSING);
            if (!$context || !\local_chatbot\nucleo::active($courseid)) {
                continue;
            }
            $activa = static function(int $userid) use ($context): ?\stdClass {
                $user = \core_user::get_user($userid);
                return $user && !$user->deleted && !$user->suspended && is_enrolled($context, $user->id, '', true) ? $user : null;
            };

            // 1. Resultados nuevos de los Modulos 2 y 3 y sus propuestas de actualizacion del PDP.
            $validados = $DB->get_fieldset_select('local_chatbot_nucleo_pdp', 'userid', 'courseid = ? AND estado = ?',
                [$courseid, \local_chatbot\nucleo::VALIDADO]);
            foreach (array_unique(array_map('intval', $validados)) as $userid) {
                if (!$activa($userid)) {
                    continue;
                }
                try {
                    $resultados += \local_chatbot\nucleo_articulacion::scan($userid, $courseid);
                    $pendientes = $DB->get_records('local_chatbot_nucleo_pagina', ['userid' => $userid, 'courseid' => $courseid,
                        'tipo' => 'articulacion', 'generacion' => \local_chatbot\nucleo_asistente::PENDIENTE], 'id', 'id');
                    foreach ($pendientes as $p) {
                        if ($propuestas >= self::MAX_PROPUESTAS) {
                            break 2;
                        }
                        \core_php_time_limit::raise(\local_chatbot\nucleo_asistente::MAX_SEGUNDOS);
                        \local_chatbot\nucleo_asistente::run((int) $p->id, $userid);
                        $propuestas++;
                    }
                } catch (\Throwable $e) {
                    mtrace('No se pudieron revisar los resultados de ' . $userid . ': ' . $e->getMessage());
                }
            }

            // 2. Avisos de pendientes.
            if (!$avisos) {
                continue;
            }
            foreach (\local_chatbot\tablero_nucleo::load_facts($courseid) as $userid => $h) {
                $user = $activa((int) $userid);
                if (!$user) {
                    continue;
                }
                try {
                    $n = \local_chatbot\tablero_nucleo::send_notices($user, $courseid, $h, $ahora);
                } catch (\Throwable $e) {
                    mtrace('No se pudo enviar el aviso a ' . $user->id . ': ' . $e->getMessage());
                    continue;
                }
                if ($n > 0) {
                    $total += $n;
                    $personas++;
                }
            }
        }
        mtrace("Articulacion del Nucleo: {$resultados} resultado(s) nuevo(s) de los Modulos 2 y 3, {$propuestas} propuesta(s) redactada(s).");
        mtrace($avisos ? "Avisos del Nucleo: {$total} aviso(s) a {$personas} persona(s)." : 'Avisos del Nucleo apagados en la configuracion del plugin.');
    }
}
