<?php
namespace local_chatbot\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Envia los avisos de pendientes del Modulo 1 «Nucleo del Ecosistema» (classes/tablero_nucleo.php) a las personas de los
 * cursos del Nucleo activos. Respeta los interruptores «nucleo» y «avisosnucleo» y las preferencias de notificacion de Moodle.
 * Cada aviso se envia una vez; «PDP sin validar» y «Proceso detenido» se repiten cada tantos dias como su plazo mientras
 * sigan activos.
 */
class send_nucleo_notices extends \core\task\scheduled_task {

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
        if (!\local_chatbot\ux::on('nucleo') || !\local_chatbot\ux::on('avisosnucleo')) {
            mtrace('Avisos del Nucleo apagados en la configuracion del plugin.');
            return;
        }
        $ahora = time();
        $total = 0;
        $personas = 0;
        $cursos = array_filter(array_map('intval', preg_split('/[\s,;]+/', (string) get_config('local_chatbot', 'nucleocursos'))));
        foreach (array_unique($cursos) as $courseid) {
            $context = \context_course::instance($courseid, IGNORE_MISSING);
            if (!$context || !\local_chatbot\nucleo::active($courseid)) {
                continue;
            }
            foreach (\local_chatbot\tablero_nucleo::load_facts($courseid) as $userid => $h) {
                $user = \core_user::get_user($userid);
                if (!$user || $user->deleted || $user->suspended || !is_enrolled($context, $user->id, '', true)) {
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
        mtrace("Avisos del Nucleo: {$total} aviso(s) a {$personas} persona(s).");
    }
}
