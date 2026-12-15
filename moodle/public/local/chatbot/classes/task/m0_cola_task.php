<?php
namespace local_chatbot\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: procesa la cola de llamadas al asistente (0.8 §6.1). La verificacion de una ficha la ejecuta ademas la pagina
 * mientras la persona espera; esta tarea recoge lo que quedo pendiente (la persona cerro la pagina, un reintento) y las
 * tareas que corren sin nadie esperando. Solo trabaja con el interruptor «modulo0» encendido.
 */
class m0_cola_task extends \core\task\scheduled_task {

    /**
     * @return string
     */
    public function get_name(): string {
        return get_string('task_m0_cola', 'local_chatbot');
    }

    /**
     * @return void
     */
    public function execute(): void {
        if (!\local_chatbot\ux::on('modulo0')) {
            return;
        }
        $n = \local_chatbot\m0_cola::process(20);
        mtrace('  Modulo 0: ' . $n . ' llamada(s) procesada(s).');
    }
}
