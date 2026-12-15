<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: envios de las fichas del estudio (0.8 §5 y §12, «Envio de ficha»). Uno por participante y ficha, con el codigo,
 * la version del formulario, la modalidad, los items con su origen, las fechas y las devoluciones. Los envios se asocian al
 * participante (codigo seudonimo), no a la cuenta: el vinculo esta en local_chatbot_m0_vinculo.
 *
 * Estados: borrador -> enviada (en verificacion) -> aceptada, o devuelta (solo los campos senalados) -> enviada... La ficha de
 * perfil se puede actualizar siempre: el estudio usa la version del ingreso (datos) y cada actualizacion queda fechada en
 * «actualizaciones» (0.4 §3).
 */
class m0_envio {

    /**
     * Envio de un participante para una ficha.
     *
     * @param int $partid
     * @param string $ficha
     * @return \stdClass|null Con ->data, ->origenes y ->devueltosdata decodificados.
     */
    public static function get(int $partid, string $ficha): ?\stdClass {
        global $DB;
        $fila = $DB->get_record('local_chatbot_m0_envio', ['partid' => $partid, 'ficha' => $ficha]);
        return $fila ? self::decode($fila) : null;
    }

    /**
     * Decodifica los campos JSON de una fila.
     *
     * @param \stdClass $fila
     * @return \stdClass
     */
    public static function decode(\stdClass $fila): \stdClass {
        $fila->data = (array) json_decode((string) $fila->datos, true);
        $fila->origenes = (array) json_decode((string) $fila->origen, true);
        $fila->devueltosdata = (array) json_decode((string) $fila->devueltos, true);
        return $fila;
    }

    /**
     * ids de los campos devueltos de un envio.
     *
     * @param \stdClass $envio
     * @return string[]
     */
    public static function returned_ids(\stdClass $envio): array {
        return array_values(array_filter(array_map(static function($d) {
            return (string) ($d['id'] ?? '');
        }, (array) $envio->devueltosdata)));
    }

    /**
     * Guarda el borrador (crea el envio si no existe). Solo en borrador o, en una ficha devuelta, en los campos devueltos.
     *
     * @param \stdClass $part Participante.
     * @param string $ficha
     * @param string $modalidad
     * @param array $datos Respuestas (m0_ficha::clean()).
     * @param array $origenes id => origen de los datos precargados.
     * @return \stdClass|null El envio o null si ya no se puede editar.
     */
    public static function save_draft(\stdClass $part, string $ficha, string $modalidad, array $datos, array $origenes = []): ?\stdClass {
        global $DB;
        $ahora = time();
        $envio = self::get((int) $part->id, $ficha);
        if (!$envio) {
            $fila = (object) ['partid' => $part->id, 'ficha' => $ficha, 'versionform' => m0_fichas::VERSIONES[$ficha] ?? '',
                'modalidad' => $modalidad, 'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
                'origen' => json_encode($origenes, JSON_UNESCAPED_UNICODE), 'estado' => m0::BORRADOR, 'devueltos' => '[]',
                'rondas' => 0, 'timedraft' => $ahora, 'timesubmitted' => 0, 'timeaccepted' => 0, 'timecreated' => $ahora,
                'timemodified' => $ahora];
            $fila->id = $DB->insert_record('local_chatbot_m0_envio', $fila);
            return self::decode($fila);
        }
        if ($envio->estado === m0::DEVUELTA) {
            $datos = m0_ficha::merge_returned($envio->data, $datos, self::returned_ids($envio));
        } else if ($envio->estado !== m0::BORRADOR) {
            return null;
        }
        $DB->update_record('local_chatbot_m0_envio', (object) ['id' => $envio->id,
            'datos' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            'origen' => json_encode($origenes + $envio->origenes, JSON_UNESCAPED_UNICODE), 'timedraft' => $ahora,
            'timemodified' => $ahora]);
        return self::get((int) $part->id, $ficha);
    }

    /**
     * Envio definitivo (o reenvio de una ficha devuelta): queda en verificacion y se encola la tarea 1.
     *
     * @param \stdClass $envio
     * @return int|null id de la llamada encolada, o null si el envio no estaba en borrador ni devuelto.
     */
    public static function submit(\stdClass $envio): ?int {
        global $DB;
        if (!in_array($envio->estado, [m0::BORRADOR, m0::DEVUELTA], true)) {
            return null;
        }
        $ahora = time();
        $ronda = (int) $envio->rondas + ($envio->estado === m0::DEVUELTA ? 1 : 0);
        $DB->update_record('local_chatbot_m0_envio', (object) ['id' => $envio->id, 'estado' => m0::ENVIADA, 'rondas' => $ronda,
            'timesubmitted' => $ahora, 'timemodified' => $ahora]);
        return m0_cola::enqueue('envio_ficha', (int) $envio->partid, 1, (string) $envio->ficha, (int) $envio->id, $ronda);
    }

    /**
     * Aplica el resultado de la verificacion (tarea 1): aceptada o devuelta en los campos senalados.
     *
     * @param \stdClass $envio
     * @param string $resultado m0::ACEPTADA o m0::DEVUELTA.
     * @param array $devueltos Lista de ['item', 'id', 'motivo', 'relacionado'].
     * @return void
     */
    public static function apply_verification(\stdClass $envio, string $resultado, array $devueltos): void {
        global $DB;
        $ahora = time();
        if ($resultado === m0::ACEPTADA) {
            $DB->update_record('local_chatbot_m0_envio', (object) ['id' => $envio->id, 'estado' => m0::ACEPTADA, 'devueltos' => '[]',
                'timeaccepted' => $ahora, 'timemodified' => $ahora]);
            return;
        }
        $DB->update_record('local_chatbot_m0_envio', (object) ['id' => $envio->id, 'estado' => m0::DEVUELTA,
            'devueltos' => json_encode(array_values($devueltos), JSON_UNESCAPED_UNICODE), 'timemodified' => $ahora]);
    }

    /**
     * Actualizacion de la ficha de perfil despues del ingreso: queda fechada; el estudio sigue usando la version del ingreso.
     *
     * @param \stdClass $envio
     * @param array $datos
     * @return void
     */
    public static function update_profile(\stdClass $envio, array $datos): void {
        global $DB;
        $historial = (array) json_decode((string) ($envio->actualizaciones ?? ''), true);
        $ultima = $historial ? end($historial)['datos'] : $envio->data;
        if ($ultima == $datos) {
            return;
        }
        $historial[] = ['fecha' => time(), 'datos' => $datos];
        $DB->update_record('local_chatbot_m0_envio', (object) ['id' => $envio->id,
            'actualizaciones' => json_encode($historial, JSON_UNESCAPED_UNICODE), 'timemodified' => time()]);
    }

    /**
     * Version vigente del perfil (la ultima actualizacion o la del ingreso).
     *
     * @param \stdClass $envio
     * @return array
     */
    public static function current_profile(\stdClass $envio): array {
        $historial = (array) json_decode((string) ($envio->actualizaciones ?? ''), true);
        return $historial ? (array) end($historial)['datos'] : $envio->data;
    }
}
