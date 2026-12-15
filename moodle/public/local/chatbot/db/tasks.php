<?php
/**
 * Scheduled tasks for local_chatbot.
 *
 * @package    local_chatbot
 * @copyright  2026 Carlos Villegas Morales
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'local_chatbot\task\purge_messages_task',
        'blocking' => 0,
        'minute' => '15',
        'hour' => '3',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    [
        // Recordatorios del asistente: una vez al dia, en horario de oficina.
        'classname' => 'local_chatbot\task\send_reminders',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '9',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    [
        // Avisos del tablero del Modulo 2: cada hora, para que un item CRITICO o un techo bajo se avisen el mismo dia;
        // cada aviso se envia una vez (los de plazo se repiten cada tantos dias como su plazo).
        'classname' => 'local_chatbot\task\send_m2_notices',
        'blocking' => 0,
        'minute' => '20',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    [
        // Avisos del tablero del Modulo 3: cada hora; cada aviso se envia una vez (los de plazo se repiten cada tantos dias
        // como su plazo).
        'classname' => 'local_chatbot\task\send_m3_notices',
        'blocking' => 0,
        'minute' => '40',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    [
        // Avisos de pendientes del Modulo 1 «Nucleo»: cada hora; cada aviso se envia una vez («PDP sin validar» y «Proceso
        // detenido» se repiten cada tantos dias como su plazo).
        'classname' => 'local_chatbot\task\send_nucleo_notices',
        'blocking' => 0,
        'minute' => '50',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    [
        // Modulo 0: cola de llamadas al asistente (verificacion y valoracion de las fichas), cada minuto.
        'classname' => 'local_chatbot\task\m0_cola_task',
        'blocking' => 0,
        'minute' => '*',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
];
