<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: cola de llamadas al asistente en su rol de evaluacion de la calidad de la plataforma (0.8 §6 y §6.1; plan D-1).
 *
 * Toda llamada pasa por aqui: se encola con una clave de idempotencia (evento + persona + tarea + version: un mismo evento no
 * genera dos registros), se ejecuta con el prompt maestro del rol (m0/prompt_maestro.txt, producto 0.7, textual), sus
 * documentos de conocimiento (m0/conocimiento/, K1 a K6 en todas las tareas y K7 y K8 en la 7) y el paquete de entrada, se valida contra el esquema de su tarea (una salida invalida cuenta como falla), se reintenta dos veces y, si la
 * falla persiste, queda como error con aviso a la administracion. No se llama al asistente sin la aceptacion vigente de los
 * textos del grupo de la persona (0.8 §9), ni para una tarea que los parametros del piloto no habilitan.
 *
 * La verificacion de una ficha (tarea 1) la ejecuta ademas la propia pagina, porque la persona espera el resultado; el resto
 * lo procesa la tarea programada m0_cola_task. Lo puro (claves, tareas habilitadas, paquete, validacion) lo ejercita
 * cli/verificar_modulo0.php.
 */
class m0_cola {

    /** @var string Versiones que se registran (nota de envio, seccion 2). */
    const VERSION_PROMPT = 'M0-PM 1.0';
    const VERSION_CONOCIMIENTO = 'M0-C 1.0';

    /** @var string Estados de una llamada. */
    const PENDIENTE = 'pendiente';
    const PROCESANDO = 'procesando';
    const OK = 'ok';
    const ERROR = 'error';

    /** @var int Intentos por llamada: el primero y dos reintentos (0.8 §6.1). */
    const INTENTOS = 3;

    /**
     * @var int Segundos maximos de un intento. 150 cortaba intentos que iban a terminar: en la prueba del 15-12-2026 la
     * verificacion de una ficha ex ante tardo hasta 123 s sin fijar el pensamiento y un intento con «medium» se corto igual.
     */
    const MAX_SEGUNDOS = 240;

    /**
     * @var int Una llamada «procesando» sin movimiento por mas de esto vuelve a la cola (su proceso murio). Debe superar un
     * intento con holgura, porque cada intento renueva la marca de tiempo: si no, una llamada viva se ejecutaria dos veces.
     */
    const RECUPERAR_SEGUNDOS = 600;

    /** @var float Temperatura minima, para que la valoracion sea estable (0.8 §13). */
    const TEMPERATURA = 0.0;

    /**
     * @var array Nivel de pensamiento del modelo por tarea (solo Gemini 3; las demas tareas usan el del modelo). Medido el
     * 15-12-2026 en el VPS propio con la misma ficha ex ante: sin fijarlo, 27 a 123 s (hasta 19.000 tokens de pensamiento:
     * dos intentos agotaron los 150 s); «medium», 24 a 31 s con el mismo resultado; «low», 3 s pero una salida sin campos.
     */
    const PENSAMIENTO = [1 => 'medium', 2 => 'medium'];

    /** @var int[] Tareas que este plugin ya ejecuta; las demas esperan en la cola hasta que se construyan. */
    const IMPLEMENTADAS = [1, 2];

    /** @var string[] Motivos del catalogo de la tarea 1. */
    const MOTIVOS = ['M1', 'M2', 'M3', 'M4'];

    /**
     * @var array Documentos de conocimiento del rol (nota de envio §2; 0.8 §13): clave => [producto, titulo, tareas]. Sin
     * tareas, van en todas; K7 y K8 (Parte 1 y Parte 2), solo en la tarea 7. Los genera tools/modulo0/conocimiento_m0.py desde
     * el Word del cliente, sin editar, en m0/conocimiento/.
     */
    const CONOCIMIENTO = [
        'K1' => ['0.2', 'Escala, reglas de conversión y rúbrica de producto', []],
        'K2' => ['0.3', 'Matriz de articulación', []],
        'K3' => ['0.5', 'Escenario del caso simulado', []],
        'K4' => ['Parte 1, Anexo 1', 'Ficha ex ante: práctica de diseño', []],
        'K5' => ['Parte 1, Anexo 2', 'Ficha durante: registro de la implementación', []],
        'K6' => ['Parte 1, Anexo 3', 'Ficha ex post: evaluación del ciclo formativo', []],
        'K7' => ['Parte 1', 'Metodología del estudio comparado', [7]],
        'K8' => ['Parte 2', 'Vista 4 del dashboard', [7]],
    ];

    /**
     * @var string Huella (sha1) de K1 a K8 juntos, en orden y con saltos LF: la imprime tools/modulo0/conocimiento_m0.py.
     * Cambiar un documento exige subir VERSION_CONOCIMIENTO y esta huella (lo comprueba el verificador).
     */
    const HUELLA_CONOCIMIENTO = '43f25786059c796fa53394b05440c9d39de8e569';

    /**
     * Clave de idempotencia de una llamada. Funcion pura.
     *
     * @param string $evento
     * @param int $partid
     * @param int $tarea
     * @param string $subtipo
     * @param int $ref
     * @param int $ronda Version del envio (sube con cada reenvio de una ficha devuelta).
     * @return string
     */
    public static function key(string $evento, int $partid, int $tarea, string $subtipo, int $ref, int $ronda): string {
        return sha1(implode('|', [$evento, $partid, $tarea, $subtipo, $ref, $ronda, self::VERSION_PROMPT]));
    }

    /**
     * Si una tarea esta habilitada para los parametros del piloto (prompt maestro, «Configuracion y tareas habilitadas»).
     * Funcion pura.
     *
     * @param int $tarea 1 a 7.
     * @param string $estado m0::PILOTO_ACTIVO o m0::PRODUCCION.
     * @param string $modalidad
     * @param string $composicion
     * @param string $subtipo En la tarea 1, la ficha; en la 2, la ficha valorada.
     * @param bool $cerrado Si el piloto ya cerro (tarea 7).
     * @return bool
     */
    public static function enabled(int $tarea, string $estado, string $modalidad, string $composicion, string $subtipo = '',
            bool $cerrado = false): bool {
        if ($estado === m0::PRODUCCION) {
            return in_array($tarea, [3, 4], true);
        }
        if ($tarea === 7) {
            return $cerrado;
        }
        $porcomposicion = ['solo_control' => [1, 2, 4], 'solo_prueba' => [1, 2, 3, 4], 'control_y_prueba' => [1, 2, 3, 4, 5, 6]];
        $pormodalidad = ['caso_simulado' => [1, 2, 3, 4, 5, 6], 'cursos_en_ejecucion' => [1, 2, 3, 4]];
        if (!in_array($tarea, $porcomposicion[$composicion] ?? [], true) || !in_array($tarea, $pormodalidad[$modalidad] ?? [], true)) {
            return false;
        }
        if ($composicion === 'solo_prueba' && $tarea === 1) {
            return in_array($subtipo, [m0_fichas::PERFIL, m0_fichas::EXANTE], true);
        }
        if ($composicion === 'solo_prueba' && $tarea === 2) {
            return $subtipo === m0_fichas::EXANTE;
        }
        return true;
    }

    /**
     * Paquete de entrada de una llamada (prompt maestro, «Paquete de entrada»), en JSON. Funcion pura.
     *
     * @param \stdClass $piloto
     * @param int $tarea
     * @param string $subtipo
     * @param string $codigo Codigo seudonimo (nunca el nombre, el organismo ejecutor ni el grupo).
     * @param array $material
     * @param array $calculados
     * @param array $contexto
     * @return string
     */
    public static function package(\stdClass $piloto, int $tarea, string $subtipo, string $codigo, array $material,
            array $calculados = [], array $contexto = []): string {
        return (string) json_encode([
            'versiones' => ['conocimiento' => self::VERSION_CONOCIMIENTO],
            'parametros' => ['estado' => (string) $piloto->estado, 'codigo_piloto' => (string) $piloto->codigo,
                'modalidad' => (string) $piloto->modalidad, 'composicion' => (string) $piloto->composicion],
            'tarea' => (string) $tarea,
            'subtipo' => $subtipo,
            'codigo_persona' => $codigo,
            'material' => $material,
            'datos_calculados' => (object) $calculados,
            'contexto_tarea' => (object) $contexto,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Documentos de conocimiento que lleva una tarea: K1 a K6 en todas; K7 y K8 ademas en la tarea 7. Funcion pura.
     *
     * @param int $tarea
     * @return string[]
     */
    public static function knowledge_keys(int $tarea): array {
        $claves = [];
        foreach (self::CONOCIMIENTO as $clave => [, , $tareas]) {
            if ($tareas === [] || in_array($tarea, $tareas, true)) {
                $claves[] = $clave;
            }
        }
        return $claves;
    }

    /**
     * Huella de un conjunto de documentos de conocimiento (en el orden de CONOCIMIENTO, saltos LF). Funcion pura.
     *
     * @param array $docs clave => texto
     * @return string
     */
    public static function knowledge_fingerprint(array $docs): string {
        $todo = '';
        foreach (array_keys(self::CONOCIMIENTO) as $clave) {
            $todo .= str_replace("\r\n", "\n", (string) ($docs[$clave] ?? ''));
        }
        return sha1($todo);
    }

    /**
     * Bloque de conocimiento del prompt: cada documento con su clave, producto y titulo, sin cambios. Funcion pura.
     *
     * @param array $docs clave => texto, solo los de la tarea
     * @return string
     */
    public static function knowledge_block(array $docs): string {
        $bloque = "━━━━━\n#DOCUMENTOS DE CONOCIMIENTO (" . self::VERSION_CONOCIMIENTO . ")\n━━━━━\n";
        foreach (self::CONOCIMIENTO as $clave => [$producto, $titulo]) {
            if (!isset($docs[$clave])) {
                continue;
            }
            $bloque .= "\n===== {$clave} · {$producto} · {$titulo} =====\n\n" . trim(str_replace("\r\n", "\n", (string) $docs[$clave]))
                . "\n\n===== FIN DE {$clave} =====\n";
        }
        return $bloque;
    }

    /**
     * Prompt completo de una llamada: prompt maestro, conocimiento y paquete, en ese orden (lo fijo primero, para que el
     * proveedor pueda reutilizarlo en cache entre llamadas: 0.8 §13). Funcion pura.
     *
     * @param string $maestro
     * @param string $conocimiento
     * @param string $paquete
     * @return string
     */
    public static function prompt(string $maestro, string $conocimiento, string $paquete): string {
        return rtrim($maestro) . "\n\n" . $conocimiento . "\n━━━━━\n#PAQUETE DE ENTRADA DE ESTA LLAMADA\n━━━━━\n" . $paquete;
    }

    /**
     * Lee los documentos de conocimiento de una tarea desde m0/conocimiento/.
     *
     * @param int $tarea
     * @return array|null clave => texto; null si falta alguno.
     */
    public static function knowledge(int $tarea): ?array {
        $docs = [];
        foreach (self::knowledge_keys($tarea) as $clave) {
            $ruta = __DIR__ . '/../m0/conocimiento/' . $clave . '.md';
            $texto = is_readable($ruta) ? (string) file_get_contents($ruta) : '';
            if (trim($texto) === '') {
                return null;
            }
            $docs[$clave] = $texto;
        }
        return $docs;
    }

    /**
     * Nota de un intento fallido: numero, duracion y motivo. Funcion pura.
     *
     * @param int $intento
     * @param float $segundos
     * @param string $motivo
     * @return string
     */
    public static function attempt_note(int $intento, float $segundos, string $motivo): string {
        return 'intento ' . $intento . ' (' . (int) round($segundos) . ' s): ' . trim($motivo);
    }

    /**
     * Registro de los intentos fallidos de una llamada, para errordet: se guarda tambien cuando un intento posterior
     * resulta, para poder ver por que se reintento. Funcion pura.
     *
     * @param string[] $notas Notas de attempt_note(), en orden.
     * @return string|null null si no hubo fallas.
     */
    public static function attempt_log(array $notas): ?string {
        return $notas ? \core_text::substr(implode(' | ', $notas), 0, 2000) : null;
    }

    /**
     * El objeto JSON de la respuesta del modelo (tolera texto o cercas de codigo alrededor). Funcion pura.
     *
     * @param string|null $texto
     * @return array|null
     */
    public static function parse(?string $texto): ?array {
        $texto = trim((string) $texto);
        $inicio = strpos($texto, '{');
        $fin = strrpos($texto, '}');
        if ($inicio === false || $fin === false || $fin < $inicio) {
            return null;
        }
        $json = json_decode(substr($texto, $inicio, $fin - $inicio + 1), true);
        return is_array($json) ? $json : null;
    }

    /**
     * Valida el encabezado comun del registro. Funcion pura.
     *
     * @param array $r
     * @param int $tarea
     * @param string $codigo
     * @return string|null Motivo del rechazo o null si es valido.
     */
    public static function header_error(array $r, int $tarea, string $codigo): ?string {
        if ((string) ($r['tarea'] ?? '') !== (string) $tarea) {
            return 'tarea distinta';
        }
        if ((string) ($r['codigo_persona'] ?? '') !== $codigo) {
            return 'código de persona distinto';
        }
        if (!in_array($r['estado_registro'] ?? null, ['ok', 'error'], true)) {
            return 'estado_registro inválido';
        }
        if (isset($r['alertas']) && !is_array($r['alertas'])) {
            return 'alertas no es una lista';
        }
        if (($r['estado_registro'] ?? '') === 'error'
                && !in_array($r['error']['codigo'] ?? null, ['tarea_no_habilitada', 'entrada_incompleta'], true)) {
            return 'registro de error sin código válido';
        }
        return null;
    }

    /**
     * Valida la salida de la tarea 1 (verificar una ficha) contra su esquema y la ficha enviada. Funcion pura.
     *
     * @param array $r Registro del modelo (encabezado ya validado, estado_registro ok).
     * @param string $ficha
     * @param array $def Definicion de la ficha.
     * @param array $datos Respuestas enviadas.
     * @return array ['error' => motivo] o ['resultado' => m0::ACEPTADA|m0::DEVUELTA, 'devueltos' => [['item','id','motivo',
     *         'relacionado']]].
     */
    public static function validate_t1(array $r, string $ficha, array $def, array $datos): array {
        if ((string) ($r['ficha'] ?? '') !== $ficha) {
            return ['error' => 'ficha distinta'];
        }
        $resultado = (string) ($r['resultado'] ?? '');
        if (!in_array($resultado, [m0::ACEPTADA, m0::DEVUELTA], true)) {
            return ['error' => 'resultado inválido'];
        }
        $campos = $r['campos_devueltos'] ?? [];
        if (!is_array($campos)) {
            return ['error' => 'campos_devueltos no es una lista'];
        }
        // Items que la persona ve y que el asistente recibio: no se puede devolver uno oculto o privado.
        $permitidos = [];
        foreach (m0_ficha::items($def, $datos) as $it) {
            $permitidos[strtoupper($it['item'])] = true;
        }
        $devueltos = [];
        foreach ($campos as $c) {
            $item = trim((string) ($c['item'] ?? ''));
            $motivo = strtoupper(trim((string) ($c['motivo'] ?? '')));
            if (!isset($permitidos[strtoupper($item)])) {
                return ['error' => 'ítem desconocido: ' . $item];
            }
            if (!in_array($motivo, self::MOTIVOS, true)) {
                return ['error' => 'motivo fuera del catálogo: ' . $motivo];
            }
            $id = m0_ficha::field_of_code($def, $item);
            $devueltos[$id] = ['item' => $item, 'id' => $id, 'motivo' => $motivo,
                'relacionado' => \core_text::substr(trim((string) ($c['item_relacionado'] ?? '')), 0, 40)];
        }
        if ($resultado === m0::DEVUELTA && !$devueltos) {
            return ['error' => 'devuelta sin campos'];
        }
        if ($resultado === m0::ACEPTADA && $devueltos) {
            return ['error' => 'aceptada con campos devueltos'];
        }
        return ['resultado' => $resultado, 'devueltos' => array_values($devueltos)];
    }

    /**
     * Encola una llamada (si la misma clave ya existe, devuelve esa).
     *
     * @param string $evento
     * @param int $partid
     * @param int $tarea
     * @param string $subtipo
     * @param int $ref
     * @param int $ronda
     * @return int id de la llamada.
     */
    public static function enqueue(string $evento, int $partid, int $tarea, string $subtipo, int $ref, int $ronda = 0): int {
        global $DB;
        $clave = self::key($evento, $partid, $tarea, $subtipo, $ref, $ronda);
        $id = $DB->get_field('local_chatbot_m0_llamada', 'id', ['clave' => $clave]);
        if ($id) {
            return (int) $id;
        }
        $ahora = time();
        try {
            return (int) $DB->insert_record('local_chatbot_m0_llamada', (object) ['partid' => $partid, 'evento' => $evento,
                'tarea' => $tarea, 'subtipo' => $subtipo, 'ref' => $ref, 'clave' => $clave, 'estado' => self::PENDIENTE,
                'intentos' => 0, 'avisado' => 0, 'timecreated' => $ahora, 'timemodified' => $ahora, 'timedone' => 0]);
        } catch (\dml_write_exception $e) {
            // Dos pedidos simultaneos del mismo evento: gana el primero (indice unico de la clave).
            return (int) $DB->get_field('local_chatbot_m0_llamada', 'id', ['clave' => $clave], MUST_EXIST);
        }
    }

    /**
     * Ejecuta una llamada pendiente (con candado: una ejecucion a la vez por llamada).
     *
     * @param int $id
     * @return string Estado de la llamada.
     */
    public static function run(int $id): string {
        global $DB;
        $candado = \core\lock\lock_config::get_lock_factory('local_chatbot_m0')->get_lock('llamada' . $id, 0);
        if (!$candado) {
            return self::PROCESANDO;
        }
        try {
            $ll = $DB->get_record('local_chatbot_m0_llamada', ['id' => $id]);
            if (!$ll || $ll->estado !== self::PENDIENTE) {
                return $ll ? (string) $ll->estado : self::ERROR;
            }
            if (!in_array((int) $ll->tarea, self::IMPLEMENTADAS, true)) {
                return self::PENDIENTE;
            }
            $DB->update_record('local_chatbot_m0_llamada', (object) ['id' => $id, 'estado' => self::PROCESANDO,
                'timemodified' => time()]);
            [$estado, $campos] = self::execute($ll);
            $DB->update_record('local_chatbot_m0_llamada', (object) (['id' => $id, 'estado' => $estado, 'timemodified' => time(),
                'timedone' => in_array($estado, [self::OK, self::ERROR], true) ? time() : 0] + $campos));
            if ($estado === self::ERROR) {
                self::notify_admin($DB->get_record('local_chatbot_m0_llamada', ['id' => $id]));
            }
            return $estado;
        } finally {
            $candado->release();
        }
    }

    /**
     * Procesa las llamadas pendientes de las tareas ya construidas (tarea programada). Una llamada que quedo «procesando» mas
     * de diez minutos (proceso cortado) vuelve a pendiente.
     *
     * @param int $max
     * @return int Llamadas procesadas.
     */
    public static function process(int $max = 20): int {
        global $DB;
        [$en, $params] = $DB->get_in_or_equal(self::IMPLEMENTADAS, SQL_PARAMS_NAMED);
        $DB->execute("UPDATE {local_chatbot_m0_llamada} SET estado = :pend WHERE estado = :proc AND timemodified < :limite",
            ['pend' => self::PENDIENTE, 'proc' => self::PROCESANDO, 'limite' => time() - self::RECUPERAR_SEGUNDOS]);
        $ids = $DB->get_fieldset_select('local_chatbot_m0_llamada', 'id', "estado = :pend AND tarea $en",
            ['pend' => self::PENDIENTE] + $params, 'id ASC', 0, $max);
        $n = 0;
        foreach (array_slice($ids, 0, $max) as $id) {
            self::run((int) $id);
            $n++;
        }
        return $n;
    }

    /**
     * Arma el paquete, llama al modelo (con dos reintentos ante una salida invalida o un fallo del servicio) y aplica el
     * resultado.
     *
     * @param \stdClass $ll
     * @return array [estado, campos a guardar].
     */
    private static function execute(\stdClass $ll): array {
        global $DB;
        $part = $DB->get_record('local_chatbot_m0_part', ['id' => $ll->partid]);
        $userid = $part ? m0::user_of((int) $part->id) : null;
        $piloto = $part ? $DB->get_record('local_chatbot_m0_piloto', ['id' => $part->pilotoid]) : null;
        if (!$part || !$userid || !$piloto) {
            return [self::ERROR, ['errorcod' => 'sin_participante']];
        }
        if (!m0_consent::all_current($userid, (string) $part->grupo)) {
            // Sin aceptacion vigente no se llama al asistente (0.8 §9): no es una falla del servicio, no se avisa.
            return [self::ERROR, ['errorcod' => 'sin_consentimiento', 'avisado' => 1]];
        }
        if (!self::enabled((int) $ll->tarea, (string) $piloto->estado, (string) $piloto->modalidad, (string) $piloto->composicion,
                (string) $ll->subtipo)) {
            return [self::ERROR, ['errorcod' => 'tarea_no_habilitada']];
        }
        if (!ai\provider_factory::is_configured()) {
            return [self::PENDIENTE, ['errorcod' => 'sinclave', 'errordet' => 'El proveedor de IA no está configurado.']];
        }
        $envio = $DB->get_record('local_chatbot_m0_envio', ['id' => $ll->ref, 'partid' => $part->id]);
        if (!$envio) {
            return [self::ERROR, ['errorcod' => 'sin_envio']];
        }
        $envio = m0_envio::decode($envio);
        $tarea = (int) $ll->tarea;
        $ficha = (string) $envio->ficha;
        $def = m0_fichas::get($ficha, (string) $part->grupo, (string) $piloto->modalidad);
        $items = m0_ficha::items($def, $envio->data, $envio->origenes);
        foreach ($items as $i => $it) {
            $items[$i]['respuesta'] = pseudonymizer::scrub((string) $it['respuesta']);
        }
        $material = ['ficha' => $ficha, 'items' => $items];
        if ($tarea === 2) {
            // Tarea 2: valorar la ficha aceptada (0.8 §6). El codigo entrega la conversion de las opciones cerradas y los items
            // de practica de cada tendencia; el asistente verifica y determina el demostrado; la combinacion la aplica el codigo.
            if ($envio->estado !== m0::ACEPTADA || !isset(m0_valoracion::MOMENTOS[$ficha])) {
                return [self::ERROR, ['errorcod' => 'ficha_no_aceptada']];
            }
            $calculados = m0_valoracion::calculated($ficha, $def, $envio->data, $items);
            $paquete = self::package($piloto, 2, $ficha, (string) $part->codigo, $material, $calculados,
                ['momento' => $calculados['momento']]);
            $validar = static function(array $r) use ($ficha, $calculados): array {
                return m0_valoracion::validate_t2($r, $ficha, $calculados);
            };
        } else {
            // Tarea 1: verificar una ficha.
            $paquete = self::package($piloto, 1, $ficha, (string) $part->codigo, $material, [],
                ['nota' => 'Si usas el motivo M3, agrega en el campo «item_relacionado» el código del ítem con que la respuesta '
                    . 'no es consistente.']);
            $validar = static function(array $r) use ($ficha, $def, $envio): array {
                return self::validate_t1($r, $ficha, $def, $envio->data);
            };
        }
        $docs = self::knowledge($tarea);
        if ($docs === null) {
            // Sin sus documentos el asistente no puede aplicar la escala ni las fichas (prompt maestro: «OBLIGATORIOS»).
            return [self::ERROR, ['errorcod' => 'sin_conocimiento',
                'errordet' => 'Falta un documento de conocimiento en local/chatbot/m0/conocimiento/.']];
        }
        $prompt = self::prompt((string) file_get_contents(__DIR__ . '/../m0/prompt_maestro.txt'),
            self::knowledge_block($docs), $paquete);

        $modelo = (string) ai\provider_factory::get_configured_model();
        $intentos = (int) $ll->intentos;
        $fallas = [];
        $salida = '';
        while ($intentos < self::INTENTOS) {
            $intentos++;
            \core_php_time_limit::raise(self::MAX_SEGUNDOS + 30);
            $DB->set_field('local_chatbot_m0_llamada', 'timemodified', time(), ['id' => $ll->id]);
            $inicio = microtime(true);
            $resp = self::generate($prompt, $modelo, self::PENSAMIENTO[$tarea] ?? null);
            if (isset($resp['error'])) {
                $fallas[] = self::attempt_note($intentos, microtime(true) - $inicio,
                    'servicio: ' . \core_text::substr((string) json_encode($resp['error'], JSON_UNESCAPED_UNICODE), 0, 300));
                continue;
            }
            $salida = (string) gemini_client::extract_text($resp);
            $r = self::parse($salida);
            if ($r === null) {
                $fallas[] = self::attempt_note($intentos, microtime(true) - $inicio, 'la salida no es un JSON válido');
                continue;
            }
            $error = self::header_error($r, $tarea, (string) $part->codigo);
            if ($error !== null) {
                $fallas[] = self::attempt_note($intentos, microtime(true) - $inicio, $error);
                continue;
            }
            $base = ['intentos' => $intentos, 'salida' => \core_text::substr($salida, 0, 60000), 'modelo' => $modelo,
                'versionprompt' => \core_text::substr((string) ($r['version_prompt'] ?? self::VERSION_PROMPT), 0, 40),
                'versionconoc' => self::VERSION_CONOCIMIENTO, 'entrada' => $paquete];
            if ($r['estado_registro'] === 'error') {
                // El asistente rechazo la tarea: se registra y se avisa (0.8 §6.1).
                return [self::ERROR, $base + ['errorcod' => (string) $r['error']['codigo'],
                    'errordet' => \core_text::substr(trim((string) ($r['error']['detalle'] ?? '') . ' '
                        . (self::attempt_log($fallas) ?? '')), 0, 2000)]];
            }
            $v = $validar($r);
            if (isset($v['error'])) {
                $fallas[] = self::attempt_note($intentos, microtime(true) - $inicio, $v['error']);
                continue;
            }
            if ($tarea === 2) {
                self::store_valuations($ll, $envio, $v['filas'], (string) $base['versionprompt']);
            } else {
                m0_envio::apply_verification($envio, $v['resultado'], $v['devueltos']);
                if ($v['resultado'] === m0::ACEPTADA) {
                    self::after_acceptance($envio, $part, (int) $userid);
                }
            }
            // Si hubo intentos fallidos antes, quedan registrados aunque este haya resultado; en la tarea 2, tambien las
            // diferencias con la tabla de combinaciones.
            $notas = array_merge($fallas, $v['alertas'] ?? []);
            return [self::OK, $base + ['errorcod' => null, 'errordet' => self::attempt_log($notas)]];
        }
        return [self::ERROR, ['intentos' => $intentos, 'errorcod' => 'salida_invalida', 'errordet' => self::attempt_log($fallas),
            'salida' => \core_text::substr($salida, 0, 60000), 'modelo' => $modelo, 'entrada' => $paquete]];
    }

    /**
     * Guarda el registro de valoracion de una llamada de la tarea 2: una fila por tendencia (0.8 §12). Si la llamada se repite,
     * reemplaza sus filas (una fila por llamada y tendencia).
     *
     * @param \stdClass $ll
     * @param \stdClass $envio
     * @param array $filas De m0_valoracion::validate_t2().
     * @param string $versionprompt
     * @return void
     */
    private static function store_valuations(\stdClass $ll, \stdClass $envio, array $filas, string $versionprompt): void {
        global $DB;
        $ahora = time();
        $tx = $DB->start_delegated_transaction();
        $DB->delete_records('local_chatbot_m0_valor', ['llamadaid' => $ll->id]);
        foreach ($filas as $f) {
            $DB->insert_record('local_chatbot_m0_valor', (object) ['partid' => $ll->partid, 'llamadaid' => $ll->id,
                'envioid' => $envio->id, 'ficha' => (string) $envio->ficha,
                'momento' => m0_valoracion::MOMENTOS[(string) $envio->ficha], 'tendencia' => $f['tendencia'],
                'nivelsistema' => $f['nivelsistema'], 'declarado' => $f['declarado'], 'demostrado' => $f['demostrado'],
                'final' => $f['final'], 'marca' => $f['marca'], 'incoherencia' => $f['incoherencia'], 'casolimite' => $f['casolimite'],
                'duda' => $f['duda'], 'itemsdecl' => json_encode($f['itemsdecl'], JSON_UNESCAPED_UNICODE),
                'itemsdem' => json_encode($f['itemsdem'], JSON_UNESCAPED_UNICODE),
                'fragmentos' => json_encode($f['fragmentos'], JSON_UNESCAPED_UNICODE), 'alerta' => $f['alerta'] ?? null,
                'versionprompt' => $versionprompt,
                'versionconoc' => self::VERSION_CONOCIMIENTO, 'timecreated' => $ahora]);
        }
        $tx->allow_commit();
    }

    /**
     * Efectos de una ficha aceptada (0.8 §6): la de ex ante, durante o ex post encola la valoracion (tarea 2); la ex ante del
     * grupo de prueba marca «Linea base enviada», condicion de inicio del Modulo 2.
     *
     * @param \stdClass $envio
     * @param \stdClass $part
     * @param int $userid
     * @return void
     */
    private static function after_acceptance(\stdClass $envio, \stdClass $part, int $userid): void {
        if (in_array($envio->ficha, [m0_fichas::EXANTE, m0_fichas::DURANTE, m0_fichas::EXPOST], true)) {
            self::enqueue('ficha_aceptada', (int) $part->id, 2, (string) $envio->ficha, (int) $envio->id, (int) $envio->rondas);
        }
        if ($envio->ficha === m0_fichas::EXANTE && $part->grupo === m0::PRUEBA) {
            m0::set_profile_field($userid, 'lineabase', '1');
        }
        if ($envio->ficha === m0_fichas::PERFIL && $part->grupo === m0::PRUEBA) {
            // Traspaso al Nucleo: el Modulo 1 no vuelve a pedir el perfil (0.8 §9).
            m0::transfer_to_nucleo($userid);
        }
    }

    /**
     * Llamada al modelo configurado, con temperatura minima y el nivel de pensamiento de la tarea (si el modelo no acepta
     * alguno de los dos, sin el).
     *
     * @param string $prompt
     * @param string $modelo
     * @param string|null $pensamiento Nivel de pensamiento (PENSAMIENTO); null deja el del modelo.
     * @return array Respuesta con forma de Gemini o ['error' => ...].
     */
    private static function generate(string $prompt, string $modelo, ?string $pensamiento = null): array {
        $proveedor = ai\provider_factory::get();
        $contenido = [['role' => 'user', 'parts' => [['text' => $prompt]]]];
        // El nivel de pensamiento solo lo entiende Gemini 3: a otro proveedor no se le pasa.
        $pensamiento = $proveedor instanceof ai\gemini_provider ? $pensamiento : null;
        $r = $proveedor->generate_content($contenido, self::MAX_SEGUNDOS, 2, $modelo, false, self::TEMPERATURA, $pensamiento);
        if ($pensamiento !== null && isset($r['error']) && stripos((string) json_encode($r['error']), 'thinking') !== false) {
            // Un modelo sin niveles de pensamiento (Gemini 2.5) rechaza el parametro: se repite sin el.
            $pensamiento = null;
            $r = $proveedor->generate_content($contenido, self::MAX_SEGUNDOS, 2, $modelo, false, self::TEMPERATURA);
        }
        if (isset($r['error']) && stripos((string) json_encode($r['error']), 'temperature') !== false) {
            $r = $proveedor->generate_content($contenido, self::MAX_SEGUNDOS, 2, $modelo, false, null, $pensamiento);
        }
        return $r;
    }

    /**
     * Aviso a la administracion de una llamada que fallo (una vez por llamada).
     *
     * @param \stdClass|false $ll
     * @return void
     */
    private static function notify_admin($ll): void {
        global $DB;
        if (!$ll || (int) $ll->avisado === 1) {
            return;
        }
        $DB->set_field('local_chatbot_m0_llamada', 'avisado', 1, ['id' => $ll->id]);
        $admin = get_admin();
        if (!$admin) {
            return;
        }
        $texto = "Módulo 0: una llamada al asistente falló.\n\nLlamada: {$ll->id}\nEvento: {$ll->evento}\nTarea: {$ll->tarea} "
            . "({$ll->subtipo})\nIntentos: {$ll->intentos}\nError: {$ll->errorcod}\nDetalle: {$ll->errordet}\n\n"
            . "Para reintentar: php local/chatbot/cli/m0_cola.php --reintentar={$ll->id}";
        try {
            email_to_user($admin, \core_user::get_noreply_user(), 'Módulo 0: falla de una llamada al asistente', $texto);
        } catch (\Throwable $e) {
            debugging('local_chatbot m0: no se pudo avisar: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Vuelve a poner en cola una llamada con error (la administracion, desde la CLI).
     *
     * @param int $id
     * @return bool
     */
    public static function retry(int $id): bool {
        global $DB;
        $ll = $DB->get_record('local_chatbot_m0_llamada', ['id' => $id]);
        if (!$ll || $ll->estado !== self::ERROR) {
            return false;
        }
        $DB->update_record('local_chatbot_m0_llamada', (object) ['id' => $id, 'estado' => self::PENDIENTE, 'intentos' => 0,
            'avisado' => 0, 'errorcod' => null, 'errordet' => null, 'timemodified' => time()]);
        return true;
    }

    /**
     * Ultima llamada de verificacion de un envio (para la espera de la pagina).
     *
     * @param int $envioid
     * @return \stdClass|null
     */
    public static function latest_verification(int $envioid): ?\stdClass {
        global $DB;
        $filas = $DB->get_records('local_chatbot_m0_llamada', ['tarea' => 1, 'ref' => $envioid], 'id DESC', '*', 0, 1);
        return $filas ? reset($filas) : null;
    }
}
