<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema», pestana 6: articulacion con los Modulos 2 y 3 (documento 5, seccion 6; Especificacion TI,
 * seccion 6; prompt maestro, pestana 6).
 *
 * El codigo lee los resultados de la persona en los Modulos 2 y 3, los asocia a las dimensiones (seccion 6.1) y aplica las
 * reglas de actualizacion (seccion 6.2): nueva brecha (meta o espera), prioridad que sube o meta que se propone completar. Solo
 * si un resultado crea una brecha, cambia una prioridad o cierra una meta, pide al asistente una pagina de propuesta (una por
 * resultado). La persona la acepta, la edita o la descarta, y la version queda en el registro del PDP. Los resultados nunca se
 * usan para sancionar.
 *
 * Cada resultado queda en local_chatbot_nucleo_resultado con su huella: no se propone dos veces lo mismo. Todo aqui es puro
 * salvo lo que se indica; lo ejercita cli/verificar_nucleo_fase5.php.
 */
class nucleo_articulacion {

    // Fuentes (documento 5, seccion 6.1).
    const M2_ETAPA0 = 'm2_etapa0';
    const M2_ETAPA8 = 'm2_etapa8';
    const M3_FASE12 = 'm3_fase12';
    const M3_FASE4 = 'm3_fase4';

    /** @var string[] Nombre de cada fuente. */
    const FUENTES = [
        self::M2_ETAPA0 => 'Módulo 2 · Etapa 0 (validación de la ficha ex ante)',
        self::M2_ETAPA8 => 'Módulo 2 · Etapa 8 (rúbrica técnica del diseño)',
        self::M3_FASE12 => 'Módulo 3 · Fases 1 y 2 (registro de la implementación)',
        self::M3_FASE4 => 'Módulo 3 · Fase 4 (documento de reflexión)',
    ];

    /** @var string Dimension de los items criticos de la ficha ex ante (seccion 6.1). */
    const ETAPA0_DIM = 'D1';

    /** @var array Criterios de la rubrica tecnica (Etapa 8) y sus dimensiones (seccion 6.1). El criterio 9 no actualiza el PDP. */
    const RUBRICA_M2 = ['r1' => ['D1', 'D2'], 'r2' => ['D1', 'D2'], 'r3' => ['D3'], 'r4' => ['D2'], 'r5' => ['D3'],
        'r6' => ['D4', 'D5'], 'r7' => ['D4', 'D6'], 'r8' => ['D2', 'D3']];

    /**
     * @var array Modulo 3, Fases 1 y 2: elemento observado => dimension. El documento dice «D3 a D6, segun el elemento
     *      observado» sin detallar cada elemento: esta correspondencia es una PROPUESTA por confirmar con el cliente.
     *      val33: estrategias didacticas aplicadas (3.3); val34: plan de evaluacion aplicado (3.4); logro: logro por criterio
     *      de las personas participantes (seccion 4; las acciones de mejora durante el proceso); evidencias: items del
     *      checklist sobre evidencias y datos del desempeno.
     */
    const M3_ELEMENTOS = ['val33' => 'D3', 'val34' => 'D4', 'logro' => 'D5', 'evidencias' => 'D6'];

    /** @var string[] Items del checklist de la ficha de implementacion sobre evidencias y datos concretos del desempeno. */
    const M3_ITEMS_EVIDENCIA = ['c4_2', 'c4_5', 'c6_1'];

    /** @var string[] Dimensiones del documento de reflexion (Fase 4 del Modulo 3). */
    const FASE4_DIMS = ['D7', 'D8'];

    /** @var float Logro minimo de un criterio en el Modulo 3 (bajo el 60 % es brecha de criticidad media o alta). */
    const LOGRO_MINIMO = 60.0;

    // Efectos (seccion 6.2).
    const NUEVA_META = 'nueva_meta';
    const ESPERA = 'espera';
    const PRIORIDAD = 'prioridad';
    const COMPLETAR = 'completar';
    const CONTRASTE = 'contraste';

    /** @var string[] Decisiones sobre las metas de D7 y D8 ante el documento de reflexion. */
    const DECISIONES = ['mantener', 'completar', 'reemplazar', 'nueva'];

    // Estado de un resultado.
    const PENDIENTE = 'pendiente';
    const ACEPTADA = 'aceptada';
    const EDITADA = 'editada';
    const DESCARTADA = 'descartada';
    const SIN_EFECTO = 'sin_efecto';

    /** @var string[] Orden de las prioridades, de menor a mayor (sube un paso). */
    const ESCALA = [nucleo_pdp::PROFUNDIZACION, nucleo_pdp::MEDIA, nucleo_pdp::ALTA];

    // ----------------------------------------------------------------------------------------------------------------------
    // Dimensiones de cada resultado (seccion 6.1). Funciones puras.
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Etapa 0 del Modulo 2: los items criticos observados (parcial o no cumple, salvo una diferencia de forma) son brecha en D1.
     *
     * @param array $items Informe de la validacion: id => ['estado' => cumple|parcial|no_cumple, 'forma' => bool].
     * @return array ['dims' => [D => brecha], 'detalle' => [id => estado]].
     */
    public static function dims_etapa0(array $items): array {
        $obs = [];
        foreach (exante::CRITICOS as $id) {
            $x = (array) ($items[$id] ?? []);
            $estado = (string) ($x['estado'] ?? '');
            if (in_array($estado, [exante::PARCIAL, exante::NO_CUMPLE], true) && empty($x['forma'])) {
                $obs[$id] = $estado;
            }
        }
        return ['dims' => $obs ? [self::ETAPA0_DIM => 'brecha'] : [], 'detalle' => $obs];
    }

    /**
     * Etapa 8 del Modulo 2: una dimension con algun criterio en 1 o 2 tiene brecha; con todos sus criterios en 3 o 4, logro.
     *
     * @param array $criterios Evaluacion vigente: r1..r9 => ['puntaje' => 1..4].
     * @return array ['dims' => [D => brecha|logro], 'detalle' => [D => [rX => puntaje]]].
     */
    public static function dims_etapa8(array $criterios): array {
        $detalle = [];
        foreach (self::RUBRICA_M2 as $r => $dims) {
            $p = (int) ($criterios[$r]['puntaje'] ?? 0);
            if ($p < 1) {
                continue;
            }
            foreach ($dims as $d) {
                $detalle[$d][$r] = $p;
            }
        }
        ksort($detalle);
        $salida = [];
        foreach ($detalle as $d => $ps) {
            $salida[$d] = min($ps) <= 2 ? 'brecha' : 'logro';
        }
        return ['dims' => $salida, 'detalle' => $detalle];
    }

    /**
     * Fases 1 y 2 del Modulo 3 (ficha de registro validada): valoraciones 3.3 y 3.4 (1 o 2, brecha; 3 o 4, logro), logro por
     * criterio (alguno bajo el 60 %, brecha; todos sobre, logro) e items de evidencias del checklist (alguno observado,
     * brecha; todos cumplidos, logro).
     *
     * @param array $data Ficha validada (implementacion::clean()).
     * @param array $items Informe de la validacion: id => ['estado'].
     * @return array ['dims' => [D => brecha|logro], 'detalle' => [elemento => valor]].
     */
    public static function dims_fase12(array $data, array $items): array {
        $dims = [];
        $detalle = [];
        foreach (['val33', 'val34'] as $k) {
            $v = (string) ($data[$k] ?? '');
            if ($v !== '' && is_numeric($v)) {
                $detalle[$k] = (int) $v;
                $dims[self::M3_ELEMENTOS[$k]] = (int) $v <= 2 ? 'brecha' : 'logro';
            }
        }
        $logros = [];
        foreach (implementacion::performance($data) as $p) {
            if ((int) $p['presentes'] > 0) {
                $logros[(string) $p['criterio']] = (float) $p['logro'];
            }
        }
        if ($logros) {
            $detalle['logro'] = $logros;
            $dims[self::M3_ELEMENTOS['logro']] = min($logros) < self::LOGRO_MINIMO ? 'brecha' : 'logro';
        }
        $ev = [];
        foreach (self::M3_ITEMS_EVIDENCIA as $id) {
            if (isset($items[$id]['estado'])) {
                $ev[$id] = (string) $items[$id]['estado'];
            }
        }
        if ($ev) {
            $detalle['evidencias'] = $ev;
            $dims[self::M3_ELEMENTOS['evidencias']] = array_diff($ev, [implementacion::CUMPLE]) ? 'brecha' : 'logro';
        }
        ksort($dims);
        return ['dims' => $dims, 'detalle' => $detalle];
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Reglas de actualizacion (seccion 6.2). Funciones puras.
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Efectos de un resultado en el PDP vigente.
     *
     * - Brecha en una dimension sin meta: nueva meta si hay menos de tres; si no, queda en espera (si ya estaba en espera y
     *   hay lugar, pasa a meta).
     * - Brecha en una dimension con meta: sube un paso su prioridad, si no es alta.
     * - Logro (nivel 3 o 4 en todos sus criterios) en una dimension con meta: se propone marcarla como completada.
     * - Documento de reflexion (Fase 4): se contrasta con las metas de D7 y D8.
     *
     * @param string $fuente
     * @param array $dims D => brecha|logro (de dims_*; vacio en la Fase 4).
     * @param \stdClass[] $metas Metas del PDP (id, dimension, prioridad, estado).
     * @return array Lista de efectos: ['tipo', 'dim', 'metaid', 'de', 'a'].
     */
    public static function effects(string $fuente, array $dims, array $metas): array {
        $activas = [];
        $espera = [];
        foreach ($metas as $m) {
            if ($m->estado === nucleo_pdp::ESPERA) {
                $espera[(string) $m->dimension] = $m;
            } else if (!in_array($m->estado, [nucleo_pdp::DESCARTADA, nucleo_pdp::COMPLETADA], true)) {
                $activas[(string) $m->dimension] = $m;
            }
        }
        if ($fuente === self::M3_FASE4) {
            $salida = [];
            foreach (self::FASE4_DIMS as $d) {
                $salida[] = ['tipo' => self::CONTRASTE, 'dim' => $d, 'metaid' => isset($activas[$d]) ? (int) $activas[$d]->id : 0,
                    'de' => '', 'a' => ''];
            }
            return $salida;
        }
        $salida = [];
        $lugares = nucleo_pdp::MAX_METAS - count($activas);
        foreach ($dims as $d => $tipo) {
            if ($tipo === 'brecha' && isset($activas[$d])) {
                $i = array_search((string) $activas[$d]->prioridad, self::ESCALA, true);
                if ($i !== false && $i < count(self::ESCALA) - 1) {
                    $salida[] = ['tipo' => self::PRIORIDAD, 'dim' => $d, 'metaid' => (int) $activas[$d]->id,
                        'de' => self::ESCALA[$i], 'a' => self::ESCALA[$i + 1]];
                }
            } else if ($tipo === 'brecha') {
                if ($lugares > 0) {
                    $lugares--;
                    $salida[] = ['tipo' => self::NUEVA_META, 'dim' => $d, 'metaid' => isset($espera[$d]) ? (int) $espera[$d]->id : 0,
                        'de' => '', 'a' => nucleo_pdp::MEDIA];
                } else if (!isset($espera[$d])) {
                    $salida[] = ['tipo' => self::ESPERA, 'dim' => $d, 'metaid' => 0, 'de' => '', 'a' => nucleo_pdp::MEDIA];
                }
            } else if ($tipo === 'logro' && isset($activas[$d])) {
                $salida[] = ['tipo' => self::COMPLETAR, 'dim' => $d, 'metaid' => (int) $activas[$d]->id, 'de' => '', 'a' => ''];
            }
        }
        return $salida;
    }

    /**
     * El efecto en una frase, para la pagina y para el asistente.
     *
     * @param array $e
     * @return string
     */
    public static function effect_text(array $e): string {
        $nombre = $e['dim'] . '. ' . (nucleo_instrumento::DIMENSIONES[$e['dim']] ?? '');
        switch ($e['tipo']) {
            case self::NUEVA_META:
                return 'Nueva meta en ' . $nombre . ($e['metaid'] ? ' (la brecha estaba en espera)' : '') . ', con prioridad media.';
            case self::ESPERA:
                return 'Nueva brecha en ' . $nombre . ': queda en espera, porque su PDP ya tiene tres metas.';
            case self::PRIORIDAD:
                return 'Sube la prioridad de la meta de ' . $nombre . ' de ' . $e['de'] . ' a ' . $e['a'] . '.';
            case self::COMPLETAR:
                return 'Marcar como completada la meta de ' . $nombre . '.';
            default:
                return 'Contrastar ' . ($e['metaid'] ? 'la meta de ' : 'su PDP (sin meta en ') . $nombre . ($e['metaid'] ? '' : ')')
                    . ' con el documento de reflexión.';
        }
    }

    /**
     * El resultado en texto (para el asistente y la pagina). Funcion pura.
     *
     * @param array $r Resultado (collect()): fuente, titulo, detalle, texto (Fase 4).
     * @return string
     */
    public static function result_text(array $r): string {
        $lineas = [self::FUENTES[$r['fuente']] . (trim((string) ($r['titulo'] ?? '')) !== '' ? ' · ' . $r['titulo'] : '')];
        $d = (array) ($r['detalle'] ?? []);
        if ($r['fuente'] === self::M2_ETAPA0) {
            $textos = exante::checklist_texts();
            foreach ($d as $id => $estado) {
                $lineas[] = '- Ítem crítico observado: ' . ($textos[$id] ?? $id) . ' (' . ($estado === exante::NO_CUMPLE ? 'no cumple'
                    : 'cumple parcialmente') . ')';
            }
        } else if ($r['fuente'] === self::M2_ETAPA8) {
            $rub = diseno::rubrica();
            foreach ($d as $dim => $ps) {
                $partes = [];
                foreach ($ps as $rid => $p) {
                    $partes[] = 'criterio ' . substr($rid, 1) . ' «' . ($rub[$rid]['nombre'] ?? $rid) . '»: ' . $p;
                }
                $lineas[] = '- ' . $dim . ': ' . implode('; ', $partes);
            }
        } else if ($r['fuente'] === self::M3_FASE12) {
            foreach (['val33' => 'Valoración 3.3 (se aplicaron las estrategias didácticas planificadas)',
                    'val34' => 'Valoración 3.4 (se aplicó el plan de evaluación diseñado)'] as $k => $rotulo) {
                if (isset($d[$k])) {
                    $lineas[] = '- ' . $rotulo . ': ' . $d[$k] . ' de 4';
                }
            }
            foreach ((array) ($d['logro'] ?? []) as $criterio => $l) {
                $lineas[] = '- Logro del criterio «' . $criterio . '»: ' . str_replace('.', ',', (string) $l) . ' %';
            }
            $textos = implementacion::checklist_texts();
            foreach ((array) ($d['evidencias'] ?? []) as $id => $estado) {
                $lineas[] = '- ' . ($textos[$id] ?? $id) . ': ' . str_replace('_', ' ', $estado);
            }
            if (trim((string) ($r['ajuste'] ?? '')) !== '') {
                $lineas[] = '- Tipo de ajuste decidido (Fase 2): ' . $r['ajuste'];
            }
        } else {
            $lineas[] = (string) ($r['texto'] ?? '');
        }
        return implode("\n", $lineas);
    }

    /**
     * Lee la propuesta del asistente: {"texto": Markdown, "metas": {D: {meta, evidencia, plazo}}, "fase4": {D7: decision,
     * D8: decision}}. Las metas son obligatorias en las dimensiones con nueva meta; en la Fase 4, una decision invalida queda
     * en «mantener» y la meta, obligatoria si la decision es «reemplazar» o «nueva». Funcion pura.
     *
     * @param string|null $texto
     * @param array $efectos
     * @return array|null ['texto' => string, 'metas' => [D => [meta, evidencia, plazo]], 'fase4' => [D => decision]].
     */
    public static function parse_proposal(?string $texto, array $efectos): ?array {
        $json = exante::decode_json($texto);
        if (!is_array($json) || trim((string) ($json['texto'] ?? '')) === '') {
            return null;
        }
        $corto = static function($v, int $n): string {
            return \core_text::substr(trim((string) (is_scalar($v) ? $v : '')), 0, $n);
        };
        $metas = [];
        $fase4 = [];
        foreach ($efectos as $e) {
            $d = $e['dim'];
            $necesita = $e['tipo'] === self::NUEVA_META;
            if ($e['tipo'] === self::CONTRASTE) {
                $dec = strtolower(trim((string) ($json['fase4'][$d] ?? 'mantener')));
                $validas = $e['metaid'] ? ['mantener', 'completar', 'reemplazar'] : ['mantener', 'nueva'];
                $fase4[$d] = in_array($dec, $validas, true) ? $dec : 'mantener';
                $necesita = in_array($fase4[$d], ['reemplazar', 'nueva'], true);
                if ($necesita && trim((string) ($json['metas'][$d]['meta'] ?? '')) === '') {
                    $fase4[$d] = 'mantener';
                    $necesita = false;
                }
            }
            if ($necesita) {
                $m = (array) ($json['metas'][$d] ?? []);
                if (trim((string) ($m['meta'] ?? '')) === '') {
                    return null;
                }
                $metas[$d] = ['meta' => $corto($m['meta'], 1000), 'evidencia' => $corto($m['evidencia'] ?? '', 1000),
                    'plazo' => $corto($m['plazo'] ?? '', 100)];
            }
        }
        return ['texto' => \core_text::substr(trim((string) $json['texto']), 0, 12000), 'metas' => $metas, 'fase4' => $fase4];
    }

    /**
     * Huella de un resultado: cambia solo si cambia lo que el resultado dice del PDP. Funcion pura.
     *
     * @param string $fuente
     * @param int $refid
     * @param array $dims
     * @param array $detalle
     * @return string
     */
    public static function fingerprint(string $fuente, int $refid, array $dims, array $detalle): string {
        return sha1($fuente . '|' . $refid . '|' . json_encode([$dims, $detalle]));
    }

    /**
     * Las dimensiones de los efectos, para la columna de la tabla (texto corto). Funcion pura.
     *
     * @param array $efectos
     * @param array $dims
     * @return string
     */
    public static function dims_text(array $efectos, array $dims): string {
        $ds = array_unique(array_merge(array_column($efectos, 'dim'), array_keys($dims)));
        sort($ds);
        return \core_text::substr(implode(',', $ds), 0, 40);
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Base de datos
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Resultados de la persona en los Modulos 2 y 3, en cualquier curso, en el momento que fija la Especificacion TI (seccion
     * 6): ficha ex ante validada, diseno validado (Etapa 8 vigente), ficha de registro validada y documento de reflexion
     * consolidado.
     *
     * @param int $userid
     * @return array Lista de resultados: fuente, refid, titulo, dims, detalle, huella, fecha, texto (Fase 4), ajuste (Fase 2).
     */
    public static function collect(int $userid): array {
        global $DB;
        $salida = [];
        foreach ($DB->get_records('local_chatbot_exante', ['userid' => $userid], 'id') as $f) {
            $fd = (array) json_decode((string) $f->data, true);
            $titulo = trim(trim((string) ($fd['plan'] ?? '')) . ' · ' . trim((string) ($fd['modulo'] ?? '')), ' ·');
            $val = exante::latest_validation_for((int) $f->id);
            if ($val && $val->estado === exante::LISTO && is_array($val->informe)) {
                $x = self::dims_etapa0((array) ($val->informe['items'] ?? []));
                $salida[] = ['fuente' => self::M2_ETAPA0, 'refid' => (int) $f->id, 'titulo' => $titulo, 'fecha' => (int) $val->timemodified]
                    + $x + ['huella' => self::fingerprint(self::M2_ETAPA0, (int) $f->id, $x['dims'], $x['detalle'])];
            }
            $ev = diseno::current_evaluation(diseno::get_by_ficha((int) $f->id));
            if ($ev) {
                $x = self::dims_etapa8((array) ($ev['criterios'] ?? []));
                $salida[] = ['fuente' => self::M2_ETAPA8, 'refid' => (int) $f->id, 'titulo' => $titulo, 'fecha' => (int) ($ev['fecha'] ?? 0)]
                    + $x + ['huella' => self::fingerprint(self::M2_ETAPA8, (int) $f->id, $x['dims'], $x['detalle'])];
            }
        }
        foreach ($DB->get_records('local_chatbot_impl', ['userid' => $userid], 'id') as $f) {
            $val = implementacion::latest_validation_for((int) $f->id);
            if ($val && $val->estado === implementacion::LISTO && is_array($val->informe)) {
                $data = implementacion::clean((array) json_decode((string) $val->snapshot, true));
                $x = self::dims_fase12($data, (array) ($val->informe['items'] ?? []));
                $filas = calidad::get_by_impl((int) $f->id);
                $ajuste = calidad::decided_adjustment($filas);
                $titulo = trim(trim((string) ($data['modulo'] ?? '')) . ' · ' . trim((string) ($data['experiencia'] ?? '')), ' ·');
                $salida[] = ['fuente' => self::M3_FASE12, 'refid' => (int) $f->id, 'titulo' => $titulo, 'fecha' => (int) $val->timemodified,
                    'ajuste' => $ajuste ? calidad::adjustment_name($ajuste) : ''] + $x
                    + ['huella' => self::fingerprint(self::M3_FASE12, (int) $f->id, $x['dims'], $x['detalle'])];
                // Fase 4: el documento de reflexion consolidado (etapa 15 vigente).
                $row = expost::get_row((int) $f->id);
                $v4 = $row ? expost::latest_validation_for((int) $row->id) : null;
                if ($v4 && in_array(expost::CONSOLIDACION, expost::accepted($filas, (string) $v4->huella), true)) {
                    $c = $filas[expost::CONSOLIDACION];
                    $texto = isset($filas[12]) ? html_to_text((string) $filas[12]->contenido, 0, false) : '';
                    $salida[] = ['fuente' => self::M3_FASE4, 'refid' => (int) $f->id, 'titulo' => $titulo, 'fecha' => (int) $c->timeaccepted,
                        'dims' => [], 'detalle' => [], 'texto' => 'ANÁLISIS METACOGNITIVO Y LECCIONES APRENDIDAS (etapa 12):' . "\n"
                        . \core_text::substr(pseudonymizer::scrub($texto), 0, 15000),
                        'huella' => self::fingerprint(self::M3_FASE4, (int) $f->id, [], [(string) $c->huella])];
                }
            }
        }
        return $salida;
    }

    /**
     * Revisa los resultados nuevos (con el PDP validado): registra cada uno con su efecto y, si tiene efecto, pide su pagina de
     * propuesta al asistente. Se llama al abrir la pestana 6 y cada hora desde la tarea send_nucleo_notices (Especificacion TI,
     * seccion 6: el resultado se procesa al validarse en el Modulo 2 o 3, sin esperar a que la persona vuelva).
     *
     * @param int $userid
     * @param int $courseid Curso del Nucleo.
     * @return int Resultados nuevos.
     */
    public static function scan(int $userid, int $courseid): int {
        global $DB;
        $pdp = nucleo_pdp::get($userid, $courseid);
        if (!$pdp || $pdp->estado !== nucleo::VALIDADO) {
            return 0;
        }
        $nuevos = 0;
        foreach (self::collect($userid) as $r) {
            $donde = ['userid' => $userid, 'courseid' => $courseid, 'fuente' => $r['fuente'], 'refid' => $r['refid'],
                'huella' => $r['huella']];
            if ($DB->record_exists('local_chatbot_nucleo_resultado', $donde)) {
                continue;
            }
            $efectos = self::effects($r['fuente'], $r['dims'], array_values($pdp->metas));
            $id = (int) $DB->insert_record('local_chatbot_nucleo_resultado', (object) ($donde + [
                'dimension' => self::dims_text($efectos, $r['dims']), 'efecto' => $efectos ? $efectos[0]['tipo'] : self::SIN_EFECTO,
                'estado' => $efectos ? self::PENDIENTE : self::SIN_EFECTO, 'timecreated' => time(), 'timemodified' => time()]));
            if ($efectos) {
                $pagina = nucleo_asistente::request($userid, $courseid, 'articulacion', $id);
                $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $pagina,
                    'estructurado' => json_encode(['resultado' => $r, 'efectos' => $efectos], JSON_UNESCAPED_UNICODE)]);
                $DB->set_field('local_chatbot_nucleo_resultado', 'paginaid', $pagina, ['id' => $id]);
            }
            $nuevos++;
        }
        return $nuevos;
    }

    /**
     * Resultados registrados de la persona, del mas reciente al mas antiguo.
     *
     * @param int $userid
     * @param int $courseid
     * @return \stdClass[]
     */
    public static function results(int $userid, int $courseid): array {
        global $DB;
        return array_values($DB->get_records('local_chatbot_nucleo_resultado', ['userid' => $userid, 'courseid' => $courseid],
            'id DESC'));
    }

    /**
     * La persona acepta (o edita y acepta) la propuesta: se aplican los efectos al PDP vigente y se registra la version. Una
     * nueva meta respeta el tope de tres al momento de aceptar (si no cabe, queda en espera).
     *
     * @param int $paginaid
     * @param int $userid
     * @param array $metas D => [meta, evidencia, plazo] editados por la persona.
     * @param array $fase4 D => decision elegida por la persona (Fase 4).
     * @return bool
     */
    public static function accept(int $paginaid, int $userid, array $metas, array $fase4): bool {
        global $DB;
        $p = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $paginaid, 'userid' => $userid, 'tipo' => 'articulacion']);
        $res = $p ? $DB->get_record('local_chatbot_nucleo_resultado', ['id' => (int) $p->ref, 'userid' => $userid]) : null;
        $est = $p ? (array) json_decode((string) $p->estructurado, true) : [];
        $pdp = $p ? nucleo_pdp::get($userid, (int) $p->courseid) : null;
        if (!$p || !$res || $res->estado !== self::PENDIENTE || $p->generacion !== nucleo_asistente::LISTO || !$pdp) {
            return false;
        }
        $propuesta = (array) ($est['propuesta'] ?? []);
        $titulo = trim((string) ($est['resultado']['titulo'] ?? ''));
        $origen = 'articulación: ' . (self::FUENTES[$res->fuente] ?? $res->fuente) . ($titulo !== '' ? ' · ' . $titulo : '');
        $editada = false;
        $cambios = [];
        foreach ((array) ($est['efectos'] ?? []) as $e) {
            $d = (string) $e['dim'];
            $tipo = (string) $e['tipo'];
            $texto = (array) ($metas[$d] ?? $propuesta['metas'][$d] ?? []);
            $texto = ['meta' => \core_text::substr(trim((string) ($texto['meta'] ?? '')), 0, 1000),
                'evidencia' => \core_text::substr(trim((string) ($texto['evidencia'] ?? '')), 0, 1000),
                'plazo' => \core_text::substr(trim((string) ($texto['plazo'] ?? '')), 0, 100)];
            if (isset($propuesta['metas'][$d]) && $texto !== $propuesta['metas'][$d]) {
                $editada = true;
            }
            if ($tipo === self::CONTRASTE) {
                $dec = (string) ($fase4[$d] ?? $propuesta['fase4'][$d] ?? 'mantener');
                $validas = $e['metaid'] ? ['mantener', 'completar', 'reemplazar'] : ['mantener', 'nueva'];
                $dec = in_array($dec, $validas, true) ? $dec : 'mantener';
                if ($dec !== ($propuesta['fase4'][$d] ?? 'mantener')) {
                    $editada = true;
                }
                $tipo = ['completar' => self::COMPLETAR, 'nueva' => self::NUEVA_META, 'reemplazar' => 'reemplazar'][$dec] ?? '';
            }
            $hecho = self::apply_effect($pdp, $tipo, $d, (int) $e['metaid'], (string) ($e['a'] ?? ''), $texto, $origen);
            if ($hecho !== '') {
                $cambios[] = $hecho;
                $pdp = nucleo_pdp::get($userid, (int) $p->courseid);
            }
        }
        $estado = $editada ? self::EDITADA : self::ACEPTADA;
        nucleo_pdp::add_version((int) $pdp->id, $cambios ? implode(' ', $cambios) : 'Propuesta aceptada sin cambios en el PDP.',
            'Propuesta de articulación ' . ($editada ? 'editada y aceptada' : 'aceptada') . ' por la persona facilitadora.',
            self::FUENTES[$res->fuente] ?? $res->fuente, 'articulacion');
        $DB->update_record('local_chatbot_nucleo_resultado', (object) ['id' => $res->id, 'estado' => $estado, 'timemodified' => time()]);
        $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $p->id, 'estado' => nucleo::ACEPTADO,
            'timeaccepted' => time(), 'timemodified' => time()]);
        return true;
    }

    /**
     * Aplica un efecto al PDP.
     *
     * @param \stdClass $pdp
     * @param string $tipo
     * @param string $d
     * @param int $metaid
     * @param string $prioridad Prioridad nueva (efecto «prioridad») o de la meta nueva.
     * @param array $texto meta, evidencia, plazo.
     * @param string $origen Evidencia de origen de una meta nueva (fuente y titulo del resultado).
     * @return string Lo que cambio, en una frase ('' si nada).
     */
    private static function apply_effect(\stdClass $pdp, string $tipo, string $d, int $metaid, string $prioridad, array $texto,
            string $origen): string {
        global $DB;
        $ahora = time();
        $activas = nucleo_pdp::active_goals($pdp);
        $vigentes = array_filter($activas, static function($m) {
            return $m->estado !== nucleo_pdp::COMPLETADA;
        });
        $meta = $metaid ? ($pdp->metas[$metaid] ?? null) : null;
        $existente = null;
        foreach ($pdp->metas as $m) {
            if ((string) $m->dimension === $d && !in_array($m->estado, [nucleo_pdp::DESCARTADA, nucleo_pdp::COMPLETADA], true)) {
                $existente = $m;
            }
        }
        $fuentes = json_encode(['fuentes' => ['articulacion'], 'origen' => \core_text::substr($origen, 0, 300)], JSON_UNESCAPED_UNICODE);
        if ($tipo === self::NUEVA_META || $tipo === self::ESPERA) {
            if ($existente && $existente->estado !== nucleo_pdp::ESPERA) {
                return '';
            }
            $cabe = $tipo === self::NUEVA_META && count($vigentes) < nucleo_pdp::MAX_METAS && $texto['meta'] !== '';
            $campos = ['estado' => $cabe ? nucleo_pdp::PENDIENTE : nucleo_pdp::ESPERA, 'prioridad' => $prioridad ?: nucleo_pdp::MEDIA,
                'timemodified' => $ahora] + ($cabe ? $texto : []);
            if ($existente) {
                $DB->update_record('local_chatbot_nucleo_meta', (object) (['id' => $existente->id] + $campos));
                $id = (int) $existente->id;
            } else {
                $id = (int) $DB->insert_record('local_chatbot_nucleo_meta', (object) ($campos + ['pdpid' => $pdp->id,
                    'userid' => $pdp->userid, 'orden' => count($pdp->metas) + 1, 'dimension' => $d, 'fuentes' => $fuentes,
                    'origen' => 'articulacion', 'timecreated' => $ahora]));
            }
            if ($cabe) {
                self::mark_accepted((int) $pdp->id, $id);
                return 'Nueva meta en ' . $d . '.';
            }
            return 'Nueva brecha en ' . $d . ', en espera.';
        }
        if ($tipo === self::PRIORIDAD && $meta && $prioridad !== '') {
            $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $meta->id, 'prioridad' => $prioridad, 'timemodified' => $ahora]);
            return 'La meta ' . $d . ' sube a prioridad ' . $prioridad . '.';
        }
        if ($tipo === self::COMPLETAR && $meta && !in_array($meta->estado, [nucleo_pdp::COMPLETADA, nucleo_pdp::ESPERA,
                nucleo_pdp::DESCARTADA], true)) {
            $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $meta->id, 'estado' => nucleo_pdp::COMPLETADA,
                'timemodified' => $ahora]);
            // Tablero: «metas confirmadas en la practica» (completadas por un resultado de los Modulos 2 o 3).
            nucleo_pdp::mark((int) $pdp->id, 'completadas_por', (int) $meta->id, 'articulacion');
            $entra = nucleo_pdp::promote_waiting((int) $pdp->id);
            return 'Meta ' . $d . ' completada' . ($entra !== '' ? '; entra la brecha en espera ' . $entra : '') . '.';
        }
        if ($tipo === 'reemplazar' && $meta && $texto['meta'] !== '') {
            $DB->update_record('local_chatbot_nucleo_meta', (object) (['id' => $meta->id, 'estado' => nucleo_pdp::PENDIENTE,
                'origen' => 'articulacion', 'timemodified' => $ahora] + $texto));
            self::mark_accepted((int) $pdp->id, (int) $meta->id);
            return 'La meta ' . $d . ' se reemplaza por la del documento de reflexión.';
        }
        return '';
    }

    /**
     * Marca una meta como aceptada en la sintesis del PDP (la persona acepto la propuesta que la crea o la reemplaza).
     *
     * @param int $pdpid
     * @param int $metaid
     * @return void
     */
    private static function mark_accepted(int $pdpid, int $metaid): void {
        nucleo_pdp::mark($pdpid, 'aceptadas', $metaid, time());
    }

    /**
     * La persona descarta la propuesta: el PDP no cambia y queda en el registro.
     *
     * @param int $paginaid
     * @param int $userid
     * @return bool
     */
    public static function discard(int $paginaid, int $userid): bool {
        global $DB;
        $p = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $paginaid, 'userid' => $userid, 'tipo' => 'articulacion']);
        $res = $p ? $DB->get_record('local_chatbot_nucleo_resultado', ['id' => (int) $p->ref, 'userid' => $userid]) : null;
        $pdp = $p ? nucleo_pdp::get($userid, (int) $p->courseid) : null;
        if (!$res || $res->estado !== self::PENDIENTE || !$pdp) {
            return false;
        }
        $DB->update_record('local_chatbot_nucleo_resultado', (object) ['id' => $res->id, 'estado' => self::DESCARTADA,
            'timemodified' => time()]);
        nucleo_pdp::add_version((int) $pdp->id, 'Propuesta de articulación descartada: el PDP no cambia.',
            'Decisión de la persona facilitadora.', self::FUENTES[$res->fuente] ?? $res->fuente, 'articulacion');
        return true;
    }
}
