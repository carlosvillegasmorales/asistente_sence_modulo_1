<?php
/**
 * Upgrade steps for local_chatbot.
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for local_chatbot.
 *
 * @param int $oldversion the version the site is upgrading from.
 * @return bool always true.
 */
function xmldb_local_chatbot_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026082210) {
        // New table backing the per-document knowledge base (replaces the
        // old single append-only knowledge_base.txt file).
        $table = new xmldb_table('local_chatbot_kb_documents');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('filename', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('content', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('sizebytes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026082210, 'local', 'chatbot');
    }

    if ($oldversion < 2026082400) {
        // A file attached to a chat message used to be sent to the AI once
        // and then discarded. These two columns let ajax.php re-attach the
        // stored file when it rebuilds history for later turns.
        $table = new xmldb_table('local_chatbot_messages');

        $field = new xmldb_field('attachment_filename', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'is_bot');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('attachment_mimetype', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'attachment_filename');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026082400, 'local', 'chatbot');
    }

    if ($oldversion < 2026090900) {
        // Reenfoque completo del plugin hacia el Modulo 1 (Producto 4): el
        // asistente pasa a tener tres modos funcionales (tutor, coach,
        // evaluador) y el plugin pasa a sostener el diagnostico de brechas,
        // el PDP y el proyecto integrador. Lo que no aparece en el documento
        // de arquitectura se retira aqui.

        // 1. Retiro del checklist de cumplimiento documental: era un proceso
        // administrativo distinto (Inscripcion/Asistencia/Certificacion) que
        // el Modulo 1 no contempla.
        foreach (['local_chatbot_checklist_submission', 'local_chatbot_checklist_stage'] as $oldtablename) {
            $oldtable = new xmldb_table($oldtablename);
            if ($dbman->table_exists($oldtable)) {
                $dbman->drop_table($oldtable);
            }
        }

        // 2. Retiro de las alertas de sentimiento: etiquetaban a una persona
        // como "Frustracion/Desercion detectada", justo el tipo de
        // clasificacion estigmatizante y de diagnostico personal que las
        // reglas de gobernanza del Modulo 1 prohiben explicitamente.
        $oldtable = new xmldb_table('local_chatbot_alerts');
        if ($dbman->table_exists($oldtable)) {
            $dbman->drop_table($oldtable);
        }

        // 3. El historial de conversacion ahora registra en que modo ocurrio.
        $table = new xmldb_table('local_chatbot_messages');
        $field = new xmldb_field('mode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'tutor', 'is_bot');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // 4. Tablas nuevas del Modulo 1. Se crean desde la definicion de
        // install.xml para no duplicar el esquema en dos lugares.
        $newtables = [
            'local_chatbot_profile',
            'local_chatbot_dimension',
            'local_chatbot_diag_item',
            'local_chatbot_diag_response',
            'local_chatbot_pdp',
            'local_chatbot_pdp_goal',
            'local_chatbot_pdp_history',
            'local_chatbot_criterion',
            'local_chatbot_project',
            'local_chatbot_project_fb',
            'local_chatbot_interaction',
            'local_chatbot_prompt',
        ];
        foreach ($newtables as $newtablename) {
            $newtable = new xmldb_table($newtablename);
            if (!$dbman->table_exists($newtable)) {
                $dbman->install_one_table_from_xmldb_file(
                    __DIR__ . '/install.xml', $newtablename);
            }
        }

        // 5. Instrumento base: dimensiones, items, rubrica y prompts por modo.
        \local_chatbot\seeder::seed_defaults();

        upgrade_plugin_savepoint(true, 2026090900, 'local', 'chatbot');
    }

    if ($oldversion < 2026090901) {
        // Cierre de brechas detectadas al cruzar la implementacion contra el
        // documento de arquitectura: faltaba el componente 5 completo y el
        // versionado de las bases documentales que exige la gobernanza.

        // Componente 5: seguimiento y cierre.
        $table = new xmldb_table('local_chatbot_closure');
        if (!$dbman->table_exists($table)) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_chatbot_closure');
        }

        // Versionado de los recursos internos del modulo.
        $table = new xmldb_table('local_chatbot_kb_documents');

        $field = new xmldb_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'sizebytes');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'version');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('active', XMLDB_INDEX_NOTUNIQUE, ['active']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026090901, 'local', 'chatbot');
    }

    if ($oldversion < 2026090903) {
        // RF-GRD-02: toda activacion de guardrail debe quedar registrada con el
        // identificador de la regla. Sin esta columna no se puede calibrar los
        // falsos positivos que pide RF-GRD-03.
        $table = new xmldb_table('local_chatbot_interaction');
        $field = new xmldb_field('guardrail', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'useraccepted');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026090903, 'local', 'chatbot');
    }

    if ($oldversion < 2026090905) {
        // Telemetria de hardware, consumo de tokens, latencia, modelo y pseudoid (ERTF v3.0).
        $table = new xmldb_table('local_chatbot_interaction');

        $field = new xmldb_field('pseudoid', XMLDB_TYPE_CHAR, '30', null, null, null, null, 'guardrail');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('model', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'pseudoid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('input_tokens', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'model');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('output_tokens', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'input_tokens');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('latency_ms', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'output_tokens');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'ok', 'latency_ms');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026090905, 'local', 'chatbot');
    }


    if ($oldversion < 2026091001) {
        // Items situacionales y puntaje compuesto de orientacion (RU-CALC-001).
        $table = new xmldb_table('local_chatbot_diag_item');

        $field = new xmldb_field('kind', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'declarativa', 'statement');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('options', XMLDB_TYPE_TEXT, null, null, null, null, null, 'kind');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('correctoption', XMLDB_TYPE_INTEGER, '4', null, null, null, null, 'options');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_chatbot_diag_response');

        $field = new xmldb_field('kind', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'declarativa', 'score');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('chosenoption', XMLDB_TYPE_INTEGER, '4', null, null, null, null, 'kind');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('iscorrect', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '-1', 'chosenoption');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('scalemax', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '5', 'iscorrect');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);

            // Las respuestas anteriores se dieron en escala 1 a 4. Se reescalan
            // linealmente a 1 a 5 para que el promedio por dimension siga
            // significando lo mismo frente a los cortes de nivel, que tambien
            // son proporcionales. El redondeo a entero pierde los valores
            // intermedios exactos; por eso, de aqui en adelante, cada respuesta
            // deja registrado con que tope de escala se dio.
            $legacy = $DB->get_records_select('local_chatbot_diag_response', 'score > 0', null, '', 'id, score');
            foreach ($legacy as $row) {
                $rescaled = (int) round(1 + (((int) $row->score - 1) * 4 / 3));
                $DB->set_field('local_chatbot_diag_response', 'score', min(5, max(1, $rescaled)), ['id' => $row->id]);
            }
            if (!empty($legacy)) {
                upgrade_set_timeout(120);
                mtrace('local_chatbot: ' . count($legacy) . ' respuestas del diagnostico reescaladas de 1-4 a 1-5.');
            }
        }

        // Los cinco vinculos de cada prioridad del PDP (RU-COA-003).
        $table = new xmldb_table('local_chatbot_pdp_goal');

        $field = new xmldb_field('unidad', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'evidencia');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('recurso', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'unidad');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('microcapsula', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'recurso');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('actividad', XMLDB_TYPE_TEXT, null, null, null, null, null, 'microcapsula');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Prompt de la fase de diagnostico y items situacionales base.
        \local_chatbot\seeder::seed_defaults();

        upgrade_plugin_savepoint(true, 2026091001, 'local', 'chatbot');
    }


    if ($oldversion < 2026091101) {
        // Matriz RU/RS/EARS v4 (Doc 3 y Doc 5).

        // Tiempo disponible en el perfil (RU-COA-001, RU-COA-PRIOR-002).
        $table = new xmldb_table('local_chatbot_profile');
        $field = new xmldb_field('tiempo', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'necesidad');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Criterios formativos por dimension (RU-ADAPT-004).
        $table = new xmldb_table('local_chatbot_dimension');
        $field = new xmldb_field('criterios', XMLDB_TYPE_TEXT, null, null, null, null, null, 'description');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Plazo de cada meta (RU-COA-PDP-FLOW-001). Las metas existentes quedan
        // sin plazo: no se inventa una fecha por la persona. Un plan que ya
        // estaba validado sigue activo; uno nuevo no se activa sin plazos.
        $table = new xmldb_table('local_chatbot_pdp_goal');
        $field = new xmldb_field('plazo', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'actividad');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Matriz de desarrollo del Coach y motor de apoyos adaptativos.
        foreach (['local_chatbot_coach_report', 'local_chatbot_adapt', 'local_chatbot_adapt_review'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }

        // Criterios base de las dimensiones y lo que falte del instrumento.
        \local_chatbot\seeder::seed_defaults();

        // Prompts alineados a v4: solo los que ninguna persona edito. Los
        // editados se respetan; las reglas que no pueden depender del prompt
        // (derivacion, autoria, alcance) ya se inyectan por codigo.
        $updated = \local_chatbot\seeder::refresh_system_prompts();
        if (!empty($updated)) {
            mtrace('local_chatbot: prompts actualizados a v4: ' . implode(', ', $updated) . '.');
        }

        upgrade_plugin_savepoint(true, 2026091101, 'local', 'chatbot');
    }

    if ($oldversion < 2026092103) {
        // Cinco componentes del feedback de evidencias (RU-GEN-003 y RU-ADAPT-007 del SPEC v5).
        // Las revisiones anteriores quedan con estos campos vacios: no se reconstruyen.
        $table = new xmldb_table('local_chatbot_adapt_review');
        $fields = [
            new xmldb_field('strength', XMLDB_TYPE_TEXT, null, null, null, null, null, 'feedbacksynthesis'),
            new xmldb_field('aspecttodeepen', XMLDB_TYPE_TEXT, null, null, null, null, null, 'strength'),
            new xmldb_field('whyitmatters', XMLDB_TYPE_TEXT, null, null, null, null, null, 'aspecttodeepen'),
            new xmldb_field('updateproposal', XMLDB_TYPE_CHAR, '30', null, null, null, null, 'whyitmatters'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 2026092103, 'local', 'chatbot');
    }

    if ($oldversion < 2026092104) {
        // Prompts operativos de los Anexos E (Tutor) y F (Coach). Solo reemplaza los prompts
        // que nadie edito desde la interfaz, y como version nueva (RU-PRIV-006).
        $updated = \local_chatbot\seeder::refresh_system_prompts();
        if (!empty($updated)) {
            mtrace('local_chatbot: prompts operativos de los Anexos E y F cargados en: ' . implode(', ', $updated) . '.');
        }
        upgrade_plugin_savepoint(true, 2026092104, 'local', 'chatbot');
    }

    if ($oldversion < 2026092105) {
        // Trazabilidad del Anexo G: registro del Tutor en la interaccion (Anexo E §11), catalogo
        // de eventos (§7) y patrones del quiz (§8.3).
        $table = new xmldb_table('local_chatbot_interaction');
        $fields = [
            new xmldb_field('interactioncode', XMLDB_TYPE_CHAR, '40', null, null, null, null, 'promptversion'),
            new xmldb_field('sourceresource', XMLDB_TYPE_CHAR, '60', null, null, null, null, 'interactioncode'),
            new xmldb_field('concepttags', XMLDB_TYPE_TEXT, null, null, null, null, null, 'sourceresource'),
            new xmldb_field('sourcesreferred', XMLDB_TYPE_TEXT, null, null, null, null, null, 'concepttags'),
            new xmldb_field('quizguard', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'sourcesreferred'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        foreach (['local_chatbot_trace', 'local_chatbot_quiz_pattern'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        upgrade_plugin_savepoint(true, 2026092105, 'local', 'chatbot');
    }

    if ($oldversion < 2026092602) {
        // RU-CONS-002: cada aceptacion queda sellada con la version de lo que se
        // declaro. Las anteriores quedan sin version y se respetan como vigentes:
        // invalidar lo que ya aceptaron, sin que nadie cambiara la declaracion,
        // seria un perjuicio sin fundamento.
        $table = new xmldb_table('local_chatbot_profile');
        $field = new xmldb_field('consentversion', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'consenttime');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // RU-PRIV-006: la version del recurso citado queda en la interaccion, para
        // poder reconstruir con que texto se respondio.
        $table = new xmldb_table('local_chatbot_interaction');
        $field = new xmldb_field('sourceversion', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'sourceresource');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('kbversion', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'sourceversion');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // RU-ADAPT-007: registro estructurado de la intervencion del Coach sobre
        // una meta, con el contrato del Anexo F §10.
        $table = new xmldb_table('local_chatbot_adapt_review');
        $field = new xmldb_field('record', XMLDB_TYPE_TEXT, null, null, null, null, null, 'timeconfirmed');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026092602, 'local', 'chatbot');
    }

    if ($oldversion < 2026092803) {

        // La extraccion del PDF pasa a hacerse en una tarea, fuera del request
        // web: un documento largo tarda minutos y el servidor web cortaba antes.
        // Mientras esta en cola el documento existe pero no esta activo, de modo
        // que no alimenta al asistente hasta que la extraccion termina bien.
        $table = new xmldb_table('local_chatbot_kb_documents');

        $field = new xmldb_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'timecreated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('statusmsg', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'status');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026092803, 'local', 'chatbot');
    }

    if ($oldversion < 2026100700) {

        // Valoracion de las respuestas (indicadores de calidad, Anexo G 11.4): solo el voto y
        // un motivo codificado, nunca texto de la persona.
        $table = new xmldb_table('local_chatbot_feedback');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('interactionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('vote', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, null);
        $table->add_field('reason', XMLDB_TYPE_CHAR, '30', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('interactionid_userid', XMLDB_INDEX_UNIQUE, ['interactionid', 'userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026100700, 'local', 'chatbot');
    }

    if ($oldversion < 2026100800) {

        // Conversacion por meta: cada mensaje puede pertenecer al hilo de una meta del PDP.
        $table = new xmldb_table('local_chatbot_messages');
        $field = new xmldb_field('goalid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'timecreated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('goalid', XMLDB_INDEX_NOTUNIQUE, ['goalid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Tildes en los nombres del instrumento y la rubrica por defecto, que se cargaron sin
        // ellas. Solo se corrige el texto exacto sembrado: lo que alguien haya editado no se toca.
        foreach (\local_chatbot\seeder::accent_fixes() as $tabla => $cambios) {
            foreach ($cambios as $antes => $despues) {
                $DB->set_field($tabla, 'name', $despues, ['name' => $antes]);
            }
        }

        upgrade_plugin_savepoint(true, 2026100800, 'local', 'chatbot');
    }

    if ($oldversion < 2026100900) {

        // Ajustes del cliente del 08-10-2026: la persona no conversa con el Coach, asi que la
        // descripcion de la actividad del PDP en el curso deja de nombrarlo. Se corrige solo la frase
        // sembrada por cli/preparar_curso.php; lo que alguien haya editado a mano no se toca.
        $cmids = $DB->get_fieldset_select('course_modules', 'instance',
            "idnumber = 'M1-PASO-PDP' AND module = (SELECT id FROM {modules} WHERE name = 'url')");
        foreach ($cmids as $urlid) {
            $intro = (string) $DB->get_field('url', 'intro', ['id' => $urlid]);
            $nuevo = str_replace(['El Coach te propone y tú decides.', 'The Coach proposes and you decide.'],
                ['El asistente te propone y tú decides.', 'The assistant proposes and you decide.'], $intro);
            if ($nuevo !== $intro) {
                $DB->set_field('url', 'intro', $nuevo, ['id' => $urlid]);
            }
        }

        upgrade_plugin_savepoint(true, 2026100900, 'local', 'chatbot');
    }

    if ($oldversion < 2026101400) {

        // Versiones del plan: las metas que vienen del diagnostico se agrupan por version, para
        // reemplazarlas cuando cambia el diagnostico y poder volver a una version anterior.
        $table = new xmldb_table('local_chatbot_pdp');
        foreach (['ronda', 'rondamax'] as $nombre) {
            $field = new xmldb_field($nombre, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $table = new xmldb_table('local_chatbot_pdp_goal');
        $field = new xmldb_field('ronda', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'timemodified');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026101400, 'local', 'chatbot');
    }

    if ($oldversion < 2026101600) {

        // Perfilamiento segun el acta de la reunion con Interfases del 13-10-2026: preguntas nuevas
        // y alternativas distintas. Las respuestas anteriores pasan a la alternativa vigente mas proxima.
        $table = new xmldb_table('local_chatbot_profile');
        $campos = [
            ['rolotro', XMLDB_TYPE_CHAR, '255'], ['programa', XMLDB_TYPE_CHAR, '30'],
            ['programaotro', XMLDB_TYPE_CHAR, '255'], ['familiaridad', XMLDB_TYPE_CHAR, '20'],
            ['aplicacion', XMLDB_TYPE_TEXT, null], ['fortalecer', XMLDB_TYPE_CHAR, '255'],
            ['fortalecerotro', XMLDB_TYPE_CHAR, '255'],
        ];
        foreach ($campos as [$nombre, $tipo, $largo]) {
            $field = new xmldb_field($nombre, $tipo, $largo, null, null, null, null);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $perfiles = $DB->get_recordset('local_chatbot_profile', null, '', 'id, rol, experiencia, modalidad, tiempo');
        foreach ($perfiles as $perfil) {
            $cambios = [];
            foreach (['rol', 'experiencia', 'modalidad', 'tiempo'] as $campo) {
                $nuevo = \local_chatbot\profile::legacy_map($campo, (string) $perfil->$campo);
                if ($nuevo !== (string) $perfil->$campo) {
                    $cambios[$campo] = $nuevo;
                }
            }
            if ($cambios) {
                $DB->update_record('local_chatbot_profile', (object) (['id' => $perfil->id] + $cambios));
            }
        }
        $perfiles->close();

        upgrade_plugin_savepoint(true, 2026101600, 'local', 'chatbot');
    }

    if ($oldversion < 2026102100) {

        // Modulo 2, Fase 1: ficha de diagnostico ex-ante y su validacion con el checklist (pedido de
        // Interfases del 21-10-2026).
        $table = new xmldb_table('local_chatbot_exante');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('data', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_exante_val');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('condicion', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('huella', XMLDB_TYPE_CHAR, '40', null, null, null, null);
        $table->add_field('snapshot', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('informe', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('modelo', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('promptversion', XMLDB_TYPE_CHAR, '40', null, null, null, null);
        $table->add_field('error', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('fichaid', XMLDB_INDEX_NOTUNIQUE, ['fichaid']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026102100, 'local', 'chatbot');
    }

    if ($oldversion < 2026102101) {

        // Modulo 2, Fase 2: producto de cada etapa del diseno (Prompt Maestro, etapas 1 a 6).
        $table = new xmldb_table('local_chatbot_diseno');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('etapa', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, null);
        $table->add_field('contenido', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'borrador');
        $table->add_field('generacion', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('ajustes', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('validacionid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('modelo', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('promptversion', XMLDB_TYPE_CHAR, '40', null, null, null, null);
        $table->add_field('error', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('timeaccepted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('userid_courseid_etapa', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'etapa']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026102101, 'local', 'chatbot');
    }

    if ($oldversion < 2026102102) {

        // Modulo 2, Fase 3: la evaluacion con la rubrica (etapa 8) y la huella de lo consolidado (etapas 7 y 8).
        $table = new xmldb_table('local_chatbot_diseno');
        $campos = [
            new xmldb_field('informe', XMLDB_TYPE_TEXT, null, null, null, null, null, 'error'),
            new xmldb_field('huella', XMLDB_TYPE_CHAR, '40', null, null, null, null, 'informe'),
        ];
        foreach ($campos as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_plugin_savepoint(true, 2026102102, 'local', 'chatbot');
    }

    if ($oldversion < 2026102600) {

        // Modulo 2: varios disenos por persona y curso (Interfases, 26-10-2026: el modulo se usa repetidamente para
        // distintas experiencias). Cada ficha es un diseno; una esta en uso. Las etapas pasan a ser de la ficha.
        $table = new xmldb_table('local_chatbot_exante');
        $field = new xmldb_field('activa', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'data');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $unico = new xmldb_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        if ($dbman->index_exists($table, $unico)) {
            $dbman->drop_index($table, $unico);
        }
        $indice = new xmldb_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->index_exists($table, $indice)) {
            $dbman->add_index($table, $indice);
        }

        $table = new xmldb_table('local_chatbot_diseno');
        $field = new xmldb_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'id');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Hasta ahora habia una sola ficha por persona y curso: cada etapa es de esa ficha.
        $fichas = $DB->get_records_menu('local_chatbot_exante', null, '', "id, " . $DB->sql_concat('userid', "'-'", 'courseid'));
        $porpersona = array_flip($fichas);
        $filas = $DB->get_recordset('local_chatbot_diseno', ['fichaid' => 0], '', 'id, userid, courseid');
        foreach ($filas as $fila) {
            $clave = $fila->userid . '-' . $fila->courseid;
            if (isset($porpersona[$clave])) {
                $DB->set_field('local_chatbot_diseno', 'fichaid', $porpersona[$clave], ['id' => $fila->id]);
            }
        }
        $filas->close();
        $unico = new xmldb_index('userid_courseid_etapa', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'etapa']);
        if ($dbman->index_exists($table, $unico)) {
            $dbman->drop_index($table, $unico);
        }
        foreach ([new xmldb_index('fichaid_etapa', XMLDB_INDEX_UNIQUE, ['fichaid', 'etapa']),
                new xmldb_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid'])] as $indice) {
            if (!$dbman->index_exists($table, $indice)) {
                $dbman->add_index($table, $indice);
            }
        }

        upgrade_plugin_savepoint(true, 2026102600, 'local', 'chatbot');
    }

    if ($oldversion < 2026102601) {

        // La ficha ex-ante ya no tiene la seccion 9 (Validacion): sin sus celdas cambia la huella de toda ficha, aunque
        // nadie la haya tocado. Las validaciones hechas sobre la ficha tal como esta se ponen al dia, para que no queden
        // desactualizadas ni cierren la Fase 2. Los datos guardados no se tocan: las celdas viejas se ignoran al leer.
        $fichas = $DB->get_recordset('local_chatbot_exante', null, '', 'id, data');
        foreach ($fichas as $ficha) {
            $huellas = [];
            foreach (\local_chatbot\exante::attachments((int) $ficha->id) as $area => $archivo) {
                $huellas[$area] = $archivo->get_contenthash();
            }
            [$antes, $ahora] = \local_chatbot\exante::schema_fingerprints(
                (array) json_decode((string) $ficha->data, true), $huellas);
            if ($antes !== $ahora) {
                $DB->set_field('local_chatbot_exante_val', 'huella', $ahora, ['fichaid' => $ficha->id, 'huella' => $antes]);
            }
        }
        $fichas->close();

        upgrade_plugin_savepoint(true, 2026102601, 'local', 'chatbot');
    }

    if ($oldversion < 2026103002) {

        // Cada documento de la base de conocimiento alimenta a un rol: los que ya estan son del Tutor del Modulo 1 (m1);
        // la libreria del Asistente de Diseño Instruccional (Modulo 2) se carga con ambito m2.
        $table = new xmldb_table('local_chatbot_kb_documents');
        $field = new xmldb_field('ambito', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'm1', 'statusmsg');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026103002, 'local', 'chatbot');
    }

    if ($oldversion < 2026103009) {

        // Tablero del Modulo 2 (propuesta de Interfases v3): rondas de ajuste por etapa, envios al control de entrada,
        // revision experta de una muestra y encuesta de cierre.
        $table = new xmldb_table('local_chatbot_diseno');
        $field = new xmldb_field('rondas', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timeaccepted');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_chatbot_m2_envio');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('completo', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('faltantes', XMLDB_TYPE_TEXT);
        $table->add_field('plan', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('perfil', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('fichaid', XMLDB_INDEX_NOTUNIQUE, ['fichaid']);
        $table->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_m2_revision');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('tipo', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL);
        $table->add_field('refid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('revisorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('agente', XMLDB_TYPE_TEXT);
        $table->add_field('experto', XMLDB_TYPE_TEXT);
        $table->add_field('incidencias', XMLDB_TYPE_TEXT);
        $table->add_field('comentario', XMLDB_TYPE_TEXT);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('tipo_refid', XMLDB_INDEX_UNIQUE, ['tipo', 'refid']);
        $table->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_m2_encuesta');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('respuestas', XMLDB_TYPE_TEXT);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('fichaid', XMLDB_INDEX_UNIQUE, ['fichaid']);
        $table->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026103009, 'local', 'chatbot');
    }

    if ($oldversion < 2026110600) {

        // Modulo 3 (Asistente de Aseguramiento de la Calidad de los Aprendizajes): la ficha de registro de la implementacion
        // (Fase 1), sus validaciones con el checklist y el producto de cada etapa de las Fases 2 y 3. La libreria del rol se
        // carga con ambito m3 (kb_store::AMBITO_M3): el campo «ambito» ya existe desde la version 2026103002.
        $table = new xmldb_table('local_chatbot_impl');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('disenoid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('data', XMLDB_TYPE_TEXT);
        $table->add_field('activa', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_impl_val');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('disenoid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
        $table->add_field('condicion', XMLDB_TYPE_CHAR, '20');
        $table->add_field('huella', XMLDB_TYPE_CHAR, '40');
        $table->add_field('snapshot', XMLDB_TYPE_TEXT);
        $table->add_field('informe', XMLDB_TYPE_TEXT);
        $table->add_field('modelo', XMLDB_TYPE_CHAR, '100');
        $table->add_field('promptversion', XMLDB_TYPE_CHAR, '40');
        $table->add_field('error', XMLDB_TYPE_CHAR, '20');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('fichaid', XMLDB_INDEX_NOTUNIQUE, ['fichaid']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_calidad');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('implid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('etapa', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL);
        $table->add_field('contenido', XMLDB_TYPE_TEXT);
        $table->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'borrador');
        $table->add_field('generacion', XMLDB_TYPE_CHAR, '20');
        $table->add_field('ajustes', XMLDB_TYPE_TEXT);
        $table->add_field('validacionid', XMLDB_TYPE_INTEGER, '10');
        $table->add_field('modelo', XMLDB_TYPE_CHAR, '100');
        $table->add_field('promptversion', XMLDB_TYPE_CHAR, '40');
        $table->add_field('error', XMLDB_TYPE_CHAR, '20');
        $table->add_field('informe', XMLDB_TYPE_TEXT);
        $table->add_field('huella', XMLDB_TYPE_CHAR, '40');
        $table->add_field('timeaccepted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('rondas', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('implid_etapa', XMLDB_INDEX_UNIQUE, ['implid', 'etapa']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026110600, 'local', 'chatbot');
    }

    if ($oldversion < 2026110900) {

        // Modulo 3, Fase 4 (evaluacion ex post): la ficha ex post de cada evaluacion y sus validaciones con el checklist. Las
        // etapas 11 a 15 se guardan en local_chatbot_calidad (el campo «etapa» ya admite esos numeros). Los documentos de la
        // Fase 4 se cargan en la libreria con ambito m3 (cli/cargar_libreria.php).
        $table = new xmldb_table('local_chatbot_expost');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('implid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('data', XMLDB_TYPE_TEXT);
        $table->add_field('precarga', XMLDB_TYPE_TEXT);
        $table->add_field('huella', XMLDB_TYPE_CHAR, '40');
        $table->add_field('etiquetas', XMLDB_TYPE_TEXT);
        $table->add_field('etiq_estado', XMLDB_TYPE_CHAR, '20');
        $table->add_field('etiq_error', XMLDB_TYPE_CHAR, '20');
        $table->add_field('continuidad', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecontinuidad', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('implid', XMLDB_INDEX_UNIQUE, ['implid']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_expost_val');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('expostid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
        $table->add_field('condicion', XMLDB_TYPE_CHAR, '20');
        $table->add_field('huella', XMLDB_TYPE_CHAR, '40');
        $table->add_field('snapshot', XMLDB_TYPE_TEXT);
        $table->add_field('informe', XMLDB_TYPE_TEXT);
        $table->add_field('modelo', XMLDB_TYPE_CHAR, '100');
        $table->add_field('promptversion', XMLDB_TYPE_CHAR, '40');
        $table->add_field('error', XMLDB_TYPE_CHAR, '20');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('expostid', XMLDB_INDEX_NOTUNIQUE, ['expostid']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026110900, 'local', 'chatbot');
    }

    if ($oldversion < 2026111902) {
        // Modulo 2: Centro de produccion de recursos de aprendizaje (Etapas 9 a 12, v1.25.0).
        $table = new xmldb_table('local_chatbot_recurso_plan');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('huella', XMLDB_TYPE_CHAR, '40');
        $table->add_field('datos', XMLDB_TYPE_TEXT);
        $table->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'sin_iniciar');
        $table->add_field('generacion', XMLDB_TYPE_CHAR, '20');
        $table->add_field('error', XMLDB_TYPE_CHAR, '20');
        $table->add_field('modelo', XMLDB_TYPE_CHAR, '100');
        $table->add_field('promptversion', XMLDB_TYPE_CHAR, '40');
        $table->add_field('timeclosed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('fichaid', XMLDB_INDEX_UNIQUE, ['fichaid']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_recurso');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('planid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('orden', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('codigo', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
        $table->add_field('nombre', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('fase', XMLDB_TYPE_CHAR, '200');
        $table->add_field('modo', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'B');
        $table->add_field('formato', XMLDB_TYPE_CHAR, '200');
        $table->add_field('especificacion', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'completa');
        $table->add_field('espec_detalle', XMLDB_TYPE_TEXT);
        $table->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pendiente');
        $table->add_field('version', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('estructura', XMLDB_TYPE_TEXT);
        $table->add_field('contenido', XMLDB_TYPE_TEXT);
        $table->add_field('estructurado', XMLDB_TYPE_TEXT);
        $table->add_field('html_moodle', XMLDB_TYPE_TEXT);
        $table->add_field('seleccionados', XMLDB_TYPE_TEXT);
        $table->add_field('refs_usadas', XMLDB_TYPE_TEXT);
        $table->add_field('revisar_count', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('plataforma_quiz', XMLDB_TYPE_CHAR, '20');
        $table->add_field('generacion', XMLDB_TYPE_CHAR, '20');
        $table->add_field('fase_gen', XMLDB_TYPE_CHAR, '20');
        $table->add_field('ajustes', XMLDB_TYPE_TEXT);
        $table->add_field('modelo', XMLDB_TYPE_CHAR, '100');
        $table->add_field('promptversion', XMLDB_TYPE_CHAR, '40');
        $table->add_field('error', XMLDB_TYPE_CHAR, '20');
        $table->add_field('fecha_verificacion', XMLDB_TYPE_CHAR, '20');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('planid', XMLDB_INDEX_NOTUNIQUE, ['planid']);
        $table->add_index('fichaid', XMLDB_INDEX_NOTUNIQUE, ['fichaid']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_recurso_ref');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('fichaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('filename', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('mimetype', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL);
        $table->add_field('sizebytes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('secciones', XMLDB_TYPE_CHAR, '255');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('fichaid', XMLDB_INDEX_NOTUNIQUE, ['fichaid']);
        $table->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026111902, 'local', 'chatbot');
    }

    if ($oldversion < 2026112400) {
        // Modulo 3: tablero (envios de las fichas al control de entrada y encuesta breve de calidad del agente).
        $table = new xmldb_table('local_chatbot_m3_envio');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('implid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('tipo', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'impl');
        $table->add_field('completo', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('faltantes', XMLDB_TYPE_TEXT);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('implid', XMLDB_INDEX_NOTUNIQUE, ['implid']);
        $table->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_chatbot_m3_encuesta');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('implid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('fase', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '3');
        $table->add_field('respuestas', XMLDB_TYPE_TEXT);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('implid_fase', XMLDB_INDEX_UNIQUE, ['implid', 'fase']);
        $table->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026112400, 'local', 'chatbot');
    }

    if ($oldversion < 2026112700) {
        // Modulo 2, Centro de produccion (ajuste de Interfases del 26-11, bloque 6): el repertorio conserva el contenido de
        // la version final de cada material entregado, para que el Modulo 3 lo lea. Modulo 3: produccion de los materiales
        // de la experiencia de continuidad (Etapas P1 a P4) en las mismas tablas, con su categoria y su origen.
        $table = new xmldb_table('local_chatbot_recurso');
        foreach ([
            new xmldb_field('entregado', XMLDB_TYPE_TEXT, null, null, null, null, null, 'fecha_verificacion'),
            new xmldb_field('categoria', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'entregado'),
            new xmldb_field('origen', XMLDB_TYPE_TEXT, null, null, null, null, null, 'categoria'),
        ] as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        // Los materiales ya entregados guardan como version final lo que tienen hoy (un material entregado que cambia
        // vuelve a borrador, asi que su contenido actual es el entregado).
        $rs = $DB->get_recordset_select('local_chatbot_recurso', "estado IN ('entregado', 'entregado_parcial') AND version > 0",
            null, '', 'id, estado, version, contenido, estructurado, html_moodle, seleccionados, fecha_verificacion, refs_usadas, '
                . 'revisar_count, modo, formato, timemodified');
        foreach ($rs as $r) {
            $DB->set_field('local_chatbot_recurso', 'entregado',
                \local_chatbot\centro_recursos::delivered_snapshot($r, (int) $r->timemodified), ['id' => $r->id]);
        }
        $rs->close();

        upgrade_plugin_savepoint(true, 2026112700, 'local', 'chatbot');
    }

    if ($oldversion < 2026113000) {
        // Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras» (docs/PLAN_MODULO1_NUEVO.md):
        // diez tablas propias (perfil, diagnostico, paginas del asistente, intentos del quiz, proyecto, PDP, metas, versiones
        // del PDP, ajustes y resultados de los Modulos 2 y 3). Las del Modulo 1 anterior no se tocan. Las definiciones estan en
        // db/upgradelib.php y verificar_esquema_nucleo.php comprueba que coincidan con install.xml.
        require_once(__DIR__ . '/upgradelib.php');
        foreach (local_chatbot_nucleo_tablas() as $table) {
            if (!$dbman->table_exists($table)) {
                $dbman->create_table($table);
            }
        }

        upgrade_plugin_savepoint(true, 2026113000, 'local', 'chatbot');
    }

    if ($oldversion < 2026113010) {
        // Modulo 1 «Nucleo», Fase 6 (tablero): tabla de la encuesta de utilidad del asistente al cerrar el modulo. Se crean las
        // tablas del Nucleo que falten (definidas una sola vez en db/upgradelib.php).
        require_once(__DIR__ . '/upgradelib.php');
        foreach (local_chatbot_nucleo_tablas() as $table) {
            if (!$dbman->table_exists($table)) {
                $dbman->create_table($table);
            }
        }

        upgrade_plugin_savepoint(true, 2026113010, 'local', 'chatbot');
    }

    if ($oldversion < 2026113012) {
        // Modulo 1 «Nucleo»: tablero segun la propuesta de dashboard del cliente (documento 9). La encuesta pasa de una pregunta
        // a las ocho de la seccion 6 (la tabla de la v1.42.0 solo existia en el VPS propio) y se crea la tabla de revision
        // experta de los proyectos (calibracion). El plazo «Proceso detenido» se reemplaza por los plazos de cada aviso.
        require_once(__DIR__ . '/upgradelib.php');
        $t = new xmldb_table('local_chatbot_nucleo_encuesta');
        if ($dbman->table_exists($t)) {
            $previo = 'courseid';
            foreach (range(1, 6) as $n) {
                $f = new xmldb_field('p' . $n, XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', $previo);
                if (!$dbman->field_exists($t, $f)) {
                    $dbman->add_field($t, $f);
                }
                $previo = 'p' . $n;
            }
            $f = new xmldb_field('errores', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'p6');
            if (!$dbman->field_exists($t, $f)) {
                $dbman->add_field($t, $f);
            }
            $f = new xmldb_field('tipos', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'errores');
            if (!$dbman->field_exists($t, $f)) {
                $dbman->add_field($t, $f);
            }
            $f = new xmldb_field('utilidad');
            if ($dbman->field_exists($t, $f)) {
                $dbman->drop_field($t, $f);
            }
        }
        foreach (local_chatbot_nucleo_tablas() as $table) {
            if (!$dbman->table_exists($table)) {
                $dbman->create_table($table);
            }
        }
        unset_config('nucleoplazodetenido', 'local_chatbot');

        upgrade_plugin_savepoint(true, 2026113012, 'local', 'chatbot');
    }

    if ($oldversion < 2026121600) {
        // El Modulo 0 «Calidad de la plataforma» se quito (el cliente desistio el 16-12-2026; el codigo queda en la etiqueta git
        // «modulo0-archivado»). Se borra lo que instalaron las v1.48.0 a v1.50.0: sus siete tablas (con sus datos), los campos de
        // perfil de usuario del piloto y su categoria, y sus ajustes. En un sitio que nunca lo tuvo no hay nada que borrar.
        foreach (['local_chatbot_m0_valor', 'local_chatbot_m0_llamada', 'local_chatbot_m0_envio', 'local_chatbot_m0_acepta',
                'local_chatbot_m0_vinculo', 'local_chatbot_m0_part', 'local_chatbot_m0_piloto'] as $nombre) {
            $tabla = new xmldb_table($nombre);
            if ($dbman->table_exists($tabla)) {
                $dbman->drop_table($tabla);
            }
        }
        $categorias = [];
        foreach (['m0lineabase', 'm0durante', 'm0expost', 'm0cuentaprueba'] as $campo) {
            $f = $DB->get_record('user_info_field', ['shortname' => $campo]);
            if ($f) {
                $DB->delete_records('user_info_data', ['fieldid' => $f->id]);
                $DB->delete_records('user_info_field', ['id' => $f->id]);
                $categorias[(int) $f->categoryid] = true;
            }
        }
        foreach (array_keys($categorias) as $catid) {
            if (!$DB->record_exists('user_info_field', ['categoryid' => $catid])) {
                $DB->delete_records('user_info_category', ['id' => $catid]);
            }
        }
        foreach (['ux_modulo0', 'm0cursos', 'm0institucion', 'm0correo', 'm0correoequipo', 'm0proveedor', 'm0region',
                'm0vigente'] as $ajuste) {
            unset_config($ajuste, 'local_chatbot');
        }
        upgrade_plugin_savepoint(true, 2026121600, 'local', 'chatbot');
    }

    return true;
}
