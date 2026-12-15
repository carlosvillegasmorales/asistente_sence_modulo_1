<?php
/**
 * Modulo 0: cola de llamadas al asistente desde la consola (administracion).
 *
 * Uso:
 *   php cli/m0_cola.php --estado            resumen de la cola por tarea y estado, y las llamadas con error
 *   php cli/m0_cola.php --procesar          procesa ahora las llamadas pendientes (lo mismo que la tarea programada)
 *   php cli/m0_cola.php --reintentar=ID     vuelve a poner en cola una llamada con error
 *
 * @package local_chatbot
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_chatbot\m0_cola;

[$options] = cli_get_params(['estado' => false, 'procesar' => false, 'reintentar' => 0, 'help' => false], ['h' => 'help']);
if ($options['help'] || (!$options['estado'] && !$options['procesar'] && !$options['reintentar'])) {
    echo "Cola del Modulo 0: --estado | --procesar | --reintentar=ID\n";
    exit(0);
}
\core\session\manager::set_user(get_admin());
if ($options['reintentar']) {
    echo m0_cola::retry((int) $options['reintentar']) ? "Llamada {$options['reintentar']}: vuelve a la cola.\n"
        : "Llamada {$options['reintentar']}: no existe o no tiene error.\n";
}
if ($options['procesar']) {
    echo 'Procesadas: ' . m0_cola::process(50) . "\n";
}
if ($options['estado'] || $options['reintentar'] || $options['procesar']) {
    foreach ($DB->get_recordset_sql('SELECT tarea, estado, COUNT(1) AS n FROM {local_chatbot_m0_llamada} GROUP BY tarea, estado
                                    ORDER BY tarea, estado') as $f) {
        echo "  tarea {$f->tarea}  {$f->estado}: {$f->n}\n";
    }
    foreach ($DB->get_records('local_chatbot_m0_llamada', ['estado' => m0_cola::ERROR], 'id DESC', '*', 0, 20) as $ll) {
        echo "  ERROR {$ll->id}  tarea {$ll->tarea} ({$ll->subtipo})  {$ll->errorcod}: "
            . core_text::substr((string) $ll->errordet, 0, 400) . "\n";
    }
    // Las que resultaron despues de reintentar: por que fallaron los intentos anteriores.
    foreach ($DB->get_records_select('local_chatbot_m0_llamada', 'estado = :ok AND intentos > 1', ['ok' => m0_cola::OK],
            'id DESC', '*', 0, 20) as $ll) {
        echo "  REINTENTADA {$ll->id}  tarea {$ll->tarea} ({$ll->subtipo})  {$ll->intentos} intentos: "
            . core_text::substr((string) $ll->errordet, 0, 400) . "\n";
    }
}
