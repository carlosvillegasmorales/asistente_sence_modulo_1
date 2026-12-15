<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0 «Calidad de la plataforma: estudio comparado y vista 4 del dashboard»: reglas comunes (plan: docs/PLAN_MODULO0.md).
 *
 * Activacion (interruptor «modulo0» y curso en «m0cursos»), grupo de la persona (el grupo de Moodle «Prueba» o «Control» del
 * curso: nunca se pregunta, 0.4 §1.2), piloto del curso, participante con su codigo seudonimo aleatorio y neutro (decision D-4:
 * no lleva la letra del grupo, para que el asistente valore sin conocerlo) y campos de perfil de usuario del piloto (0.8 §4).
 * Lo puro (codigos, estados, listas) lo ejercita cli/verificar_modulo0.php; lo demas lee la base.
 */
class m0 {

    /** @var string Grupos del piloto (nombre del grupo de Moodle, sin tildes ni mayusculas). */
    const PRUEBA = 'prueba';
    const CONTROL = 'control';

    /** @var string Estados de una ficha enviada (0.1 §8: pendiente, en curso, enviado, devuelto o aceptado). */
    const BORRADOR = 'borrador';
    const ENVIADA = 'enviada';
    const DEVUELTA = 'devuelta';
    const ACEPTADA = 'aceptada';

    /** @var string Estado del Modulo 0 (0.1 §2). */
    const PILOTO_ACTIVO = 'piloto_activo';
    const PRODUCCION = 'produccion';

    /** @var string[] Modalidades y composiciones del piloto (0.1 §2). */
    const MODALIDADES = ['caso_simulado', 'cursos_en_ejecucion'];
    const COMPOSICIONES = ['control_y_prueba', 'solo_control', 'solo_prueba'];

    /** @var int Tamano de referencia por defecto: bajo ese numero la comparacion es referencial (0.1 §2). */
    const TAMANO_REFERENCIA = 30;

    /** @var string Prefijo y alfabeto del codigo seudonimo (sin letras que se confunden: 0/O, 1/I/L). */
    const CODIGO_PREFIJO = 'M0-';
    const CODIGO_ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    const CODIGO_LARGO = 6;

    /** @var string[] Campos de perfil de usuario del piloto (0.8 §4), con su nombre corto en Moodle. */
    const CAMPOS_PERFIL = [
        'lineabase' => ['shortname' => 'm0lineabase', 'name' => 'Línea base enviada'],
        'durante' => ['shortname' => 'm0durante', 'name' => 'Ficha durante habilitada'],
        'expost' => ['shortname' => 'm0expost', 'name' => 'Ficha ex post habilitada'],
        'prueba' => ['shortname' => 'm0cuentaprueba', 'name' => 'Cuenta de prueba'],
    ];

    /**
     * Si el Modulo 0 funciona en el curso: interruptor «modulo0» encendido y curso en el ajuste «m0cursos».
     *
     * @param int $courseid
     * @return bool
     */
    public static function active(int $courseid): bool {
        return ux::on('modulo0') && nucleo::course_listed($courseid, (string) get_config('local_chatbot', 'm0cursos'));
    }

    /**
     * Grupo del piloto a partir de los nombres de los grupos de la persona en el curso. Una persona en los dos grupos (o en
     * ninguno) no tiene grupo valido: la pagina lo avisa y no registra datos.
     *
     * @param string[] $nombres Nombres de los grupos de Moodle de la persona en el curso.
     * @return string|null self::PRUEBA, self::CONTROL o null.
     */
    public static function group_from_names(array $nombres): ?string {
        $encontrados = [];
        foreach ($nombres as $n) {
            $n = nucleo_setup::normalize((string) $n);
            if ($n === self::PRUEBA || $n === 'grupo prueba' || $n === 'grupo de prueba') {
                $encontrados[self::PRUEBA] = true;
            } else if ($n === self::CONTROL || $n === 'grupo control' || $n === 'grupo de control') {
                $encontrados[self::CONTROL] = true;
            }
        }
        return count($encontrados) === 1 ? (string) array_key_first($encontrados) : null;
    }

    /**
     * Grupo de la persona en el curso del Modulo 0.
     *
     * @param int $userid
     * @param int $courseid
     * @return string|null
     */
    public static function group(int $userid, int $courseid): ?string {
        global $CFG;
        require_once($CFG->libdir . '/grouplib.php');
        $nombres = [];
        foreach (groups_get_all_groups($courseid, $userid) as $g) {
            $nombres[] = (string) $g->name;
        }
        return self::group_from_names($nombres);
    }

    /**
     * Un codigo seudonimo nuevo: aleatorio y no derivado de la cuenta (0.8 §4).
     *
     * @return string
     */
    public static function new_code(): string {
        $codigo = '';
        $n = strlen(self::CODIGO_ALFABETO);
        for ($i = 0; $i < self::CODIGO_LARGO; $i++) {
            $codigo .= self::CODIGO_ALFABETO[random_int(0, $n - 1)];
        }
        return self::CODIGO_PREFIJO . $codigo;
    }

    /**
     * Si un texto tiene la forma de un codigo seudonimo.
     *
     * @param string $codigo
     * @return bool
     */
    public static function valid_code(string $codigo): bool {
        return (bool) preg_match('/^' . preg_quote(self::CODIGO_PREFIJO, '/') . '[' . self::CODIGO_ALFABETO . ']{'
            . self::CODIGO_LARGO . '}$/', $codigo);
    }

    /**
     * Si la modalidad y la composicion son validas (0.1 §2).
     *
     * @param string $modalidad
     * @param string $composicion
     * @return bool
     */
    public static function valid_parameters(string $modalidad, string $composicion): bool {
        return in_array($modalidad, self::MODALIDADES, true) && in_array($composicion, self::COMPOSICIONES, true);
    }

    /**
     * Si el grupo participa en la composicion del piloto (0.1 §2.2: en un piloto de solo control no hay grupo de prueba).
     *
     * @param string $grupo
     * @param string $composicion
     * @return bool
     */
    public static function group_in_composition(string $grupo, string $composicion): bool {
        if ($composicion === 'solo_control') {
            return $grupo === self::CONTROL;
        }
        if ($composicion === 'solo_prueba') {
            return $grupo === self::PRUEBA;
        }
        return in_array($grupo, [self::PRUEBA, self::CONTROL], true);
    }

    /**
     * Piloto activo del curso (el ultimo abierto que no esta en produccion).
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function pilot(int $courseid): ?\stdClass {
        global $DB;
        $filas = $DB->get_records('local_chatbot_m0_piloto', ['courseid' => $courseid], 'timeopen DESC, id DESC', '*', 0, 1);
        return $filas ? reset($filas) : null;
    }

    /**
     * Participante de la persona en el piloto; lo crea con un codigo nuevo si no existe. El vinculo con la cuenta va en una
     * tabla aparte (0.8 §4), que la anonimizacion borra.
     *
     * @param \stdClass $piloto
     * @param int $userid
     * @param string $grupo
     * @param bool $crear
     * @return \stdClass|null Participante (con ->userid agregado) o null si no existe y no se pidio crearlo.
     */
    public static function participant(\stdClass $piloto, int $userid, string $grupo, bool $crear = true): ?\stdClass {
        global $DB;
        $fila = $DB->get_record_sql('SELECT p.* FROM {local_chatbot_m0_part} p
                                       JOIN {local_chatbot_m0_vinculo} v ON v.partid = p.id
                                      WHERE p.pilotoid = :piloto AND v.userid = :userid',
            ['piloto' => $piloto->id, 'userid' => $userid]);
        if ($fila) {
            if ($fila->grupo !== $grupo) {
                // El grupo lo asigna el equipo en Moodle: si lo corrige, el participante lo sigue.
                $DB->set_field('local_chatbot_m0_part', 'grupo', $grupo, ['id' => $fila->id]);
                $fila->grupo = $grupo;
            }
            $prueba = self::test_account($userid) ? 1 : 0;
            if ((int) $fila->prueba !== $prueba) {
                // «Cuenta de prueba» lo marca la administracion, tambien despues del primer ingreso.
                $DB->set_field('local_chatbot_m0_part', 'prueba', $prueba, ['id' => $fila->id]);
                $fila->prueba = $prueba;
            }
            $fila->userid = $userid;
            return $fila;
        }
        if (!$crear) {
            return null;
        }
        $ahora = time();
        do {
            $codigo = self::new_code();
        } while ($DB->record_exists('local_chatbot_m0_part', ['codigo' => $codigo]));
        $fila = (object) ['pilotoid' => $piloto->id, 'codigo' => $codigo, 'grupo' => $grupo,
            'prueba' => self::test_account($userid) ? 1 : 0, 'timecreated' => $ahora, 'timemodified' => $ahora];
        $fila->id = $DB->insert_record('local_chatbot_m0_part', $fila);
        $DB->insert_record('local_chatbot_m0_vinculo', (object) ['partid' => $fila->id, 'userid' => $userid,
            'timecreated' => $ahora]);
        $fila->userid = $userid;
        return $fila;
    }

    /**
     * Cuenta de la persona de un participante (null si el vinculo ya se rompio por la anonimizacion).
     *
     * @param int $partid
     * @return int|null
     */
    public static function user_of(int $partid): ?int {
        global $DB;
        $userid = $DB->get_field('local_chatbot_m0_vinculo', 'userid', ['partid' => $partid]);
        return $userid ? (int) $userid : null;
    }

    /**
     * Valor de un campo de perfil de usuario del piloto.
     *
     * @param int $userid
     * @param string $clave Clave de CAMPOS_PERFIL.
     * @return string
     */
    public static function profile_field(int $userid, string $clave): string {
        global $DB;
        $campo = self::CAMPOS_PERFIL[$clave]['shortname'] ?? '';
        if ($campo === '') {
            return '';
        }
        $valor = $DB->get_field_sql('SELECT d.data FROM {user_info_data} d JOIN {user_info_field} f ON f.id = d.fieldid
                                      WHERE f.shortname = :campo AND d.userid = :userid', ['campo' => $campo, 'userid' => $userid]);
        return $valor === false ? '' : (string) $valor;
    }

    /**
     * Marca un campo de perfil de usuario del piloto (lo marca la integracion: 0.8 §4).
     *
     * @param int $userid
     * @param string $clave
     * @param string $valor
     * @return bool Si el campo existe.
     */
    public static function set_profile_field(int $userid, string $clave, string $valor): bool {
        global $DB;
        $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => self::CAMPOS_PERFIL[$clave]['shortname'] ?? '']);
        if (!$fieldid) {
            return false;
        }
        $fila = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $fieldid]);
        if ($fila) {
            if ((string) $fila->data !== $valor) {
                $DB->set_field('user_info_data', 'data', $valor, ['id' => $fila->id]);
            }
        } else {
            $DB->insert_record('user_info_data', (object) ['userid' => $userid, 'fieldid' => $fieldid, 'data' => $valor,
                'dataformat' => 0]);
        }
        return true;
    }

    /**
     * Si la cuenta esta marcada como «Cuenta de prueba» (la excluye de la vista 4, las exportaciones y el analisis).
     *
     * @param int $userid
     * @return bool
     */
    public static function test_account(int $userid): bool {
        return self::profile_field($userid, 'prueba') === '1';
    }

    /**
     * Si la persona ya envio la linea base (campo «Linea base enviada»: condicion de inicio del Modulo 2 en el piloto).
     *
     * @param int $userid
     * @return bool
     */
    public static function baseline_sent(int $userid): bool {
        return self::profile_field($userid, 'lineabase') === '1';
    }

    /**
     * Que participantes del piloto se borran al limpiar las cuentas de prueba (0.6 §2.3: «los registros de las cuentas de
     * prueba se eliminan antes de abrir»). Funcion pura.
     *
     * Manda la marca actual «Cuenta de prueba» de la cuenta, no la que se copio al participante al crearlo: un registro se
     * borra solo si su cuenta sigue marcada. Un participante copiado como prueba cuya cuenta ya no lo esta, o sin vinculo
     * con una cuenta (anonimizado), no se toca: queda para revisar.
     *
     * @param array $filas Cada una: ['partid' => int, 'prueba' => 0|1 (copiado), 'userid' => int|null, 'marcada' => bool]
     * @return array ['borrar' => partid[], 'revisar' => partid[]]
     */
    public static function test_purge_plan(array $filas): array {
        $plan = ['borrar' => [], 'revisar' => []];
        foreach ($filas as $f) {
            $partid = (int) $f['partid'];
            if (!empty($f['userid']) && !empty($f['marcada'])) {
                $plan['borrar'][] = $partid;
            } else if ((int) ($f['prueba'] ?? 0) === 1) {
                $plan['revisar'][] = $partid;
            }
        }
        return $plan;
    }

    /**
     * Borra los registros del Modulo 0 de las cuentas marcadas como «Cuenta de prueba» en un piloto: llamadas, envios,
     * aceptaciones hechas en el curso del piloto, vinculo y participante, y la marca «Linea base enviada» (para repetir la
     * prueba desde cero). No toca las cuentas, su matricula, sus grupos ni a nadie que no este marcado.
     *
     * @param \stdClass $piloto
     * @param bool $ejecutar Sin esto solo cuenta lo que borraria.
     * @return array Conteos: participantes, llamadas, envios, aceptaciones, revisar, y codigos.
     */
    public static function purge_test_accounts(\stdClass $piloto, bool $ejecutar): array {
        global $DB;
        $filas = [];
        $usuarios = [];
        $codigos = [];
        $sql = 'SELECT p.id, p.codigo, p.prueba, v.userid FROM {local_chatbot_m0_part} p
             LEFT JOIN {local_chatbot_m0_vinculo} v ON v.partid = p.id WHERE p.pilotoid = :piloto';
        foreach ($DB->get_records_sql($sql, ['piloto' => $piloto->id]) as $p) {
            $userid = $p->userid ? (int) $p->userid : null;
            $filas[] = ['partid' => (int) $p->id, 'prueba' => (int) $p->prueba, 'userid' => $userid,
                'marcada' => $userid !== null && self::test_account($userid)];
            $usuarios[(int) $p->id] = $userid;
            $codigos[(int) $p->id] = (string) $p->codigo;
        }
        $plan = self::test_purge_plan($filas);
        $borrar = $plan['borrar'];
        $userids = array_values(array_unique(array_map(fn($id) => $usuarios[$id], $borrar)));
        $res = ['participantes' => count($borrar), 'llamadas' => 0, 'envios' => 0, 'aceptaciones' => 0,
            'revisar' => array_map(fn($id) => $codigos[$id], $plan['revisar']),
            'codigos' => array_map(fn($id) => $codigos[$id], $borrar)];
        if (!$borrar) {
            return $res;
        }
        [$enpart, $ppart] = $DB->get_in_or_equal($borrar, SQL_PARAMS_NAMED, 'pt');
        [$enuser, $puser] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'us');
        $acepta = "userid {$enuser} AND courseid = :curso";
        $pacepta = $puser + ['curso' => $piloto->courseid];
        $res['llamadas'] = $DB->count_records_select('local_chatbot_m0_llamada', "partid {$enpart}", $ppart);
        $res['envios'] = $DB->count_records_select('local_chatbot_m0_envio', "partid {$enpart}", $ppart);
        $res['aceptaciones'] = $DB->count_records_select('local_chatbot_m0_acepta', $acepta, $pacepta);
        if (!$ejecutar) {
            return $res;
        }
        $tx = $DB->start_delegated_transaction();
        $DB->delete_records_select('local_chatbot_m0_llamada', "partid {$enpart}", $ppart);
        $DB->delete_records_select('local_chatbot_m0_envio', "partid {$enpart}", $ppart);
        $DB->delete_records_select('local_chatbot_m0_acepta', $acepta, $pacepta);
        $DB->delete_records_select('local_chatbot_m0_vinculo', "partid {$enpart}", $ppart);
        $DB->delete_records_select('local_chatbot_m0_part', "id {$enpart}", $ppart);
        foreach ($userids as $userid) {
            self::set_profile_field((int) $userid, 'lineabase', '0');
        }
        $tx->allow_commit();
        return $res;
    }
}
