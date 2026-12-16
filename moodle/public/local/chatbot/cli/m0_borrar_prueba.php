<?php
/**
 * Modulo 0: borra los registros de las cuentas de prueba de un piloto (Protocolo 0.6 §2.3: «los registros de las cuentas de
 * prueba se eliminan antes de abrir»; tambien despues de cada prueba tras una actualizacion).
 *
 * Solo toca a las cuentas con el campo de perfil «Cuenta de prueba» marcado HOY: sus llamadas al asistente, envios de fichas,
 * aceptaciones hechas en el curso del piloto, el vinculo con su codigo y el participante, y les desmarca «Linea base enviada».
 * Las cuentas, su matricula y sus grupos quedan: al volver a entrar reciben un codigo nuevo y empiezan de cero.
 *
 * Uso:
 *   php cli/m0_borrar_prueba.php --curso=ID              muestra lo que borraria (no borra nada)
 *   php cli/m0_borrar_prueba.php --piloto=CODIGO         lo mismo, por codigo del piloto
 *   php cli/m0_borrar_prueba.php --curso=ID --ejecutar   borra
 *
 * @package local_chatbot
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_chatbot\m0;

[$options] = cli_get_params(['curso' => 0, 'piloto' => '', 'ejecutar' => false, 'help' => false], ['h' => 'help']);
if ($options['help'] || (!$options['curso'] && $options['piloto'] === '')) {
    echo "Borra los registros del Modulo 0 de las cuentas de prueba: --curso=ID | --piloto=CODIGO [--ejecutar]\n";
    exit(0);
}
$piloto = $options['piloto'] !== ''
    ? $DB->get_record('local_chatbot_m0_piloto', ['codigo' => (string) $options['piloto']])
    : m0::pilot((int) $options['curso']);
if (!$piloto) {
    cli_error('No hay un piloto del Modulo 0 con ese curso o codigo.');
}
\core\session\manager::set_user(get_admin());

$ejecutar = (bool) $options['ejecutar'];
$r = m0::purge_test_accounts($piloto, $ejecutar);
echo "Piloto {$piloto->codigo} (curso {$piloto->courseid})\n";
echo ($ejecutar ? 'Borrado' : 'Se borraria') . ": {$r['participantes']} participantes de prueba, {$r['envios']} envios, "
    . "{$r['llamadas']} llamadas, {$r['valoraciones']} valoraciones, {$r['aceptaciones']} aceptaciones.\n";
if ($r['codigos']) {
    echo '  Codigos: ' . implode(', ', $r['codigos']) . "\n";
}
if ($r['revisar']) {
    echo '  No se tocan (registrados como prueba, pero la cuenta ya no esta marcada o no tiene vinculo): '
        . implode(', ', $r['revisar']) . "\n";
}
if (!$ejecutar && $r['participantes']) {
    echo "Nada se borro. Para borrar, repetir con --ejecutar.\n";
}
