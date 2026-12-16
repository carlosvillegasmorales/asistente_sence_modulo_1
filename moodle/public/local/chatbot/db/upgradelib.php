<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Definiciones de tablas que usa db/upgrade.php y que se comparan con db/install.xml.
 *
 * Las tablas del Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras» se definen aqui una
 * sola vez: db/upgrade.php las crea en los sitios ya instalados y cli/verificar_esquema_nucleo.php comprueba, campo por campo,
 * que sean las mismas de db/install.xml (las de una instalacion nueva). Asi no pueden desalinearse.
 *
 * Esta definicion es la de la version 2026113000. Si una version posterior cambia una tabla, el cambio va en su propio paso
 * de db/upgrade.php (add_field, add_index…) y aqui, para que install.xml y la migracion sigan iguales.
 *
 * @package local_chatbot
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Tablas del Modulo 1 «Nucleo del Ecosistema» (plan: docs/PLAN_MODULO1_NUEVO.md, decision D-7: tablas propias, sin tocar las
 * del Modulo 1 anterior).
 *
 * @return xmldb_table[]
 */
function local_chatbot_nucleo_tablas(): array {
    $tablas = [];

    // Pestana 1: ficha de perfil y aceptacion de las condiciones de uso de la IA.
    $t = new xmldb_table('local_chatbot_nucleo_perfil');
    $t->setComment('Modulo 1 Nucleo, pestana 1: ficha de perfil (P1 a P13) y aceptacion de las condiciones de uso de la IA; '
        . 'una por persona y curso');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('datos', XMLDB_TYPE_TEXT)->setComment('Campos P1 a P13 de la ficha, en JSON');
    $t->add_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')
        ->setComment('Version de la ficha: sube con cada cambio; cada producto registra con cual se genero');
    $t->add_field('condiciones', XMLDB_TYPE_CHAR, '40')
        ->setComment('Version de los antecedentes de transparencia al aceptar (profile::disclosure_version; vacia si faltaba '
            . 'declarar alguno). Acepto si timeconditions es mayor que cero');
    $t->add_field('timeconditions', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    // Pestana 2: diagnostico autoaplicado. Los niveles los calcula el codigo, no el asistente.
    $t = new xmldb_table('local_chatbot_nucleo_diag');
    $t->setComment('Modulo 1 Nucleo, pestana 2: respuestas al instrumento diagnostico y niveles calculados por el codigo; '
        . 'uno por persona y curso');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('respuestas', XMLDB_TYPE_TEXT)->setComment('Partes A a F y pregunta final, en JSON');
    $t->add_field('resultado', XMLDB_TYPE_TEXT)
        ->setComment('Por dimension D1 a D8: nivel declarado, demostrado y final, alerta y prioridad, en JSON (lo calcula el codigo)');
    $t->add_field('perfilversion', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('instrumento', XMLDB_TYPE_CHAR, '40')->setComment('Version del instrumento con que se respondio');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'borrador')->setComment('borrador o enviado');
    $t->add_field('timesubmitted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    // Toda pagina que genera el asistente: el mismo patron de los Modulos 2 y 3 (estado, generacion, ajustes, huella).
    $t = new xmldb_table('local_chatbot_nucleo_pagina');
    $t->setComment('Modulo 1 Nucleo: cada pagina que genera el asistente (bienvenida, resultados, etapas de la ruta base, '
        . 'problema, realimentacion, PDP, apoyos y propuestas); una por persona, curso, tipo y referencia');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('tipo', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('bienvenida, diagnostico, u1e1 a u4e4, '
        . 'problema, realimentacion, pdp, microcapsula, casobreve, desafio o articulacion');
    $t->add_field('ref', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')->setComment('Registro al que pertenece '
        . '(entrega del proyecto, meta o resultado de los Modulos 2 y 3); 0 si el tipo es unico');
    $t->add_field('contenido', XMLDB_TYPE_TEXT)->setComment('Producto en HTML, editable por la persona');
    $t->add_field('estructurado', XMLDB_TYPE_TEXT)->setComment('Datos estructurados del producto, en JSON (los items del quiz)');
    $t->add_field('respuesta', XMLDB_TYPE_TEXT)
        ->setComment('Seccion editable de la persona: Mi analisis, Mi respuesta o la entrega del desafio');
    $t->add_field('realimentacion', XMLDB_TYPE_TEXT)->setComment('Realimentacion del asistente sobre la respuesta (desafio)');
    $t->add_field('contexto', XMLDB_TYPE_TEXT)->setComment('Nota de contexto usada (sector, modalidad, curso de aplicacion, '
        . 'nivel y version de la ficha), en JSON');
    $t->add_field('nivel', XMLDB_TYPE_CHAR, '20')->setComment('inicial, intermedio o avanzado (ruta base)');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'borrador')->setComment('borrador o aceptado');
    $t->add_field('generacion', XMLDB_TYPE_CHAR, '20')->setComment('pendiente, procesando, listo o error');
    $t->add_field('error', XMLDB_TYPE_CHAR, '20');
    $t->add_field('ajustes', XMLDB_TYPE_TEXT)->setComment('Solicitud de ajuste de la ultima generacion');
    $t->add_field('rondas', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')
        ->setComment('Ajustes pedidos (indicador de calidad del agente)');
    $t->add_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')->setComment('Generaciones del producto');
    $t->add_field('huella', XMLDB_TYPE_CHAR, '40')->setComment('Huella de las entradas con que se genero');
    $t->add_field('modelo', XMLDB_TYPE_CHAR, '100');
    $t->add_field('promptversion', XMLDB_TYPE_CHAR, '40');
    $t->add_field('revisar', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')->setComment('Marcas [REVISAR] pendientes');
    $t->add_field('revisar_ok', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')
        ->setComment('Marcas [REVISAR] confirmadas por la persona');
    $t->add_field('revisar_mod', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')
        ->setComment('Marcas [REVISAR] corregidas por la persona');
    $t->add_field('timeaccepted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid_tipo_ref', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'tipo', 'ref']);
    $t->add_index('courseid_tipo', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'tipo']);
    $tablas[] = $t;

    // Pestana 3: intentos del quiz formativo. El primero alimenta el PDP y el tablero.
    $t = new xmldb_table('local_chatbot_nucleo_intento');
    $t->setComment('Modulo 1 Nucleo, pestana 3: intentos del quiz formativo de cada unidad; el primero alimenta el PDP y el '
        . 'tablero');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('paginaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Pagina del quiz (tipo u1e4 a u4e4)');
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('unidad', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL);
    $t->add_field('numero', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1')->setComment('1 = primer intento');
    $t->add_field('respuestas', XMLDB_TYPE_TEXT)->setComment('Alternativa elegida por item, en JSON');
    $t->add_field('correctas', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('porcriterio', XMLDB_TYPE_TEXT)
        ->setComment('Por criterio: items, incorrectos y brecha (la mitad o mas incorrectos), en JSON');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('paginaid_numero', XMLDB_INDEX_UNIQUE, ['paginaid', 'numero']);
    $t->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
    $tablas[] = $t;

    // Pestana 4: entregas del proyecto integrador. El archivo complementario va en la File API (area nucleo_proyecto,
    // itemid = id de la entrega).
    $t = new xmldb_table('local_chatbot_nucleo_proyecto');
    $t->setComment('Modulo 1 Nucleo, pestana 4: entregas del proyecto integrador (primera y revisadas) y su evaluacion con la '
        . 'rubrica; el archivo complementario va en la File API, area nucleo_proyecto');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('version', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1')
        ->setComment('1 primera entrega; 2 en adelante, versiones revisadas');
    $t->add_field('datos', XMLDB_TYPE_TEXT)->setComment('Componentes A a G del formulario, con la autoevaluacion, en JSON');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'borrador')
        ->setComment('borrador, enviado o evaluado');
    $t->add_field('evaluacion', XMLDB_TYPE_TEXT)->setComment('Nivel y justificacion por criterio de la rubrica, en JSON');
    $t->add_field('total', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0')
        ->setComment('Suma de los siete criterios (7 a 28), calculada por el codigo');
    $t->add_field('banda', XMLDB_TYPE_CHAR, '30')->setComment('Nivel de integracion');
    $t->add_field('perfilversion', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timesubmitted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid_version', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'version']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    // Pestana 5: PDP vigente; validarlo cierra el modulo.
    $t = new xmldb_table('local_chatbot_nucleo_pdp');
    $t->setComment('Modulo 1 Nucleo, pestana 5: plan de desarrollo profesional vigente; uno por persona y curso');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('preferencia', XMLDB_TYPE_CHAR, '30')->setComment('Tipo de apoyo preferido');
    $t->add_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'propuesta')
        ->setComment('propuesta o validado (validarlo cierra el modulo)');
    $t->add_field('sintesis', XMLDB_TYPE_TEXT)
        ->setComment('Sintesis de evidencia por dimension y fuente, en JSON (la calcula el codigo)');
    $t->add_field('huella', XMLDB_TYPE_CHAR, '40');
    $t->add_field('timevalidated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    // Metas del PDP y brechas en espera (estado «espera»).
    $t = new xmldb_table('local_chatbot_nucleo_meta');
    $t->setComment('Modulo 1 Nucleo, pestana 5: metas del PDP (hasta tres) y brechas en espera');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('pdpid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('orden', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('dimension', XMLDB_TYPE_CHAR, '4', null, XMLDB_NOTNULL)->setComment('D1 a D8');
    $t->add_field('fuentes', XMLDB_TYPE_TEXT)->setComment('Evidencia de origen (fuente y resultado), en JSON');
    $t->add_field('prioridad', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('alta, media o profundizacion');
    $t->add_field('meta', XMLDB_TYPE_TEXT)->setComment('Meta (editable)');
    $t->add_field('evidencia', XMLDB_TYPE_TEXT)->setComment('Evidencia de avance (editable)');
    $t->add_field('plazo', XMLDB_TYPE_CHAR, '100')->setComment('Plazo (editable)');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pendiente')
        ->setComment('pendiente, en_curso, evidencia, completada, espera o descartada');
    $t->add_field('apoyo', XMLDB_TYPE_CHAR, '20')->setComment('microcapsula, casobreve o desafio');
    $t->add_field('origen', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pdp')->setComment('pdp o articulacion');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('pdpid', XMLDB_INDEX_NOTUNIQUE, ['pdpid']);
    $t->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
    $tablas[] = $t;

    // Registro de versiones del PDP: que cambio, por que y con que evidencia (arquitectura, pestana 5).
    $t = new xmldb_table('local_chatbot_nucleo_pdp_ver');
    $t->setComment('Modulo 1 Nucleo, pestana 5: registro de versiones del PDP (que cambio, por que y con que evidencia)');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('pdpid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('cambio', XMLDB_TYPE_TEXT);
    $t->add_field('motivo', XMLDB_TYPE_TEXT);
    $t->add_field('evidencia', XMLDB_TYPE_TEXT);
    $t->add_field('origen', XMLDB_TYPE_CHAR, '20')->setComment('persona, asistente, desafio o articulacion');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('pdpid_version', XMLDB_INDEX_UNIQUE, ['pdpid', 'version']);
    $tablas[] = $t;

    // Formulario de ajustes (transversal): que elemento, por que y que paso.
    $t = new xmldb_table('local_chatbot_nucleo_ajuste');
    $t->setComment('Modulo 1 Nucleo: solicitudes del formulario de ajustes (elemento, motivo y resultado)');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('paginaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('metaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('elemento', XMLDB_TYPE_CHAR, '40')->setComment('Producto, seccion, meta o apoyo que se pide cambiar');
    $t->add_field('motivo', XMLDB_TYPE_TEXT);
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pendiente')
        ->setComment('pendiente, aplicado o rechazado');
    $t->add_field('respuesta', XMLDB_TYPE_TEXT)->setComment('Regla que impide el ajuste, si se rechaza');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid']);
    $t->add_index('paginaid', XMLDB_INDEX_NOTUNIQUE, ['paginaid']);
    $tablas[] = $t;

    // Pestana 6: resultados de los Modulos 2 y 3 ya revisados para el PDP (no se propone dos veces lo mismo).
    $t = new xmldb_table('local_chatbot_nucleo_resultado');
    $t->setComment('Modulo 1 Nucleo, pestana 6: resultados de los Modulos 2 y 3 ya revisados para el PDP; evita proponer dos '
        . 'veces lo mismo');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('fuente', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)
        ->setComment('m2_etapa0, m2_etapa8, m3_fase12 o m3_fase4');
    $t->add_field('refid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Registro de origen en el Modulo 2 o 3');
    $t->add_field('huella', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL)->setComment('Huella del resultado');
    $t->add_field('dimension', XMLDB_TYPE_CHAR, '40')->setComment('Dimensiones asociadas');
    $t->add_field('efecto', XMLDB_TYPE_CHAR, '20')->setComment('nueva_meta, espera, prioridad, completar o sin_efecto');
    $t->add_field('paginaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')
        ->setComment('Pagina de la propuesta, si hubo');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pendiente')
        ->setComment('pendiente, aceptada, editada, descartada o sin_efecto');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid_fuente_ref', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'fuente', 'refid', 'huella']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    // Tablero (propuesta de dashboard del Modulo 1, seccion 6): encuesta breve de calidad del agente al validar el PDP.
    $t = new xmldb_table('local_chatbot_nucleo_encuesta');
    $t->setComment('Modulo 1 Nucleo: encuesta breve de calidad del agente al validar el PDP (propuesta de dashboard, seccion 6); '
        . 'una por persona y curso');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    foreach (range(1, 6) as $n) {
        $t->add_field('p' . $n, XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0')
            ->setComment('Pregunta ' . $n . ': 1 (muy en desacuerdo) a 5 (muy de acuerdo); 0 sin respuesta');
    }
    $t->add_field('errores', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0')->setComment('Pregunta 7: 1 si detecto errores');
    $t->add_field('tipos', XMLDB_TYPE_CHAR, '100')->setComment('Tipos de error: perfil, contenido, regla u otro, separados por coma');
    $t->add_field('comentario', XMLDB_TYPE_TEXT)->setComment('Pregunta 8: comentario o sugerencia');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    // Calidad del agente: revision experta de una muestra de proyectos para calibrar la rubrica (indicador «Calibracion del
    // proyecto»).
    $t = new xmldb_table('local_chatbot_nucleo_revision');
    $t->setComment('Modulo 1 Nucleo: revision experta de un proyecto integrador por una persona del equipo, para calibrar la '
        . 'aplicacion de la rubrica por el asistente; una por version del proyecto');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('proyectoid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Version revisada del proyecto');
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Persona duena del proyecto');
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('revisorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Persona del equipo que revisa');
    $t->add_field('niveles', XMLDB_TYPE_TEXT)->setComment('Nivel de cada criterio segun la revision, en JSON');
    $t->add_field('comentario', XMLDB_TYPE_TEXT);
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('proyectoid', XMLDB_INDEX_UNIQUE, ['proyectoid']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    return $tablas;
}

/**
 * Tablas del Modulo 0 «Calidad de la plataforma» (plan: docs/PLAN_MODULO0.md; Especificacion TI 0.8, seccion 12), version
 * 2026121500. Mismo patron que las del Nucleo: db/upgrade.php las crea si no existen e install.xml trae las mismas
 * (cli/verificar_esquema_m0.php lo comprueba). Las valoraciones no van al libro de calificaciones de Moodle (0.1 §3.3).
 *
 * @return xmldb_table[]
 */
function local_chatbot_m0_tablas(): array {
    $tablas = [];

    // Pilotos y sus parametros (0.1 §2): fijos mientras el piloto esta activo.
    $t = new xmldb_table('local_chatbot_m0_piloto');
    $t->setComment('Modulo 0: pilotos del estudio y sus parametros (0.1 seccion 2)');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Curso del Modulo 0');
    $t->add_field('codigo', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL)->setComment('Codigo del piloto');
    $t->add_field('objetivo', XMLDB_TYPE_TEXT)->setComment('Objetivo declarado: orienta el informe de cierre');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'piloto_activo')
        ->setComment('piloto_activo o produccion');
    $t->add_field('modalidad', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'caso_simulado')
        ->setComment('caso_simulado o cursos_en_ejecucion');
    $t->add_field('composicion', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'control_y_prueba')
        ->setComment('control_y_prueba, solo_control o solo_prueba');
    $t->add_field('tamano', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '30')
        ->setComment('Tamano de referencia por grupo: bajo ese numero la comparacion es referencial');
    $t->add_field('timeopen', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timeclose', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')->setComment('0 mientras esta abierto');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('codigo', XMLDB_INDEX_UNIQUE, ['codigo']);
    $t->add_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
    $tablas[] = $t;

    // Participantes: codigo seudonimo aleatorio, grupo y cuenta de prueba. Sin la cuenta: el vinculo va aparte (0.8 §4).
    $t = new xmldb_table('local_chatbot_m0_part');
    $t->setComment('Modulo 0: participantes del piloto con su codigo seudonimo; el vinculo con la cuenta va en m0_vinculo');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('pilotoid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('codigo', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('Codigo seudonimo aleatorio y neutro');
    $t->add_field('grupo', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('prueba o control (grupo de Moodle)');
    $t->add_field('prueba', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0')
        ->setComment('Cuenta de prueba: excluida de la vista 4, las exportaciones y el analisis');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('codigo', XMLDB_INDEX_UNIQUE, ['codigo']);
    $t->add_index('pilotoid', XMLDB_INDEX_NOTUNIQUE, ['pilotoid']);
    $tablas[] = $t;

    // Vinculo codigo <-> cuenta, con acceso restringido: la anonimizacion lo borra (0.8 §10).
    $t = new xmldb_table('local_chatbot_m0_vinculo');
    $t->setComment('Modulo 0: vinculo entre el codigo seudonimo y la cuenta; se borra al anonimizar el piloto');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('partid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('partid', XMLDB_INDEX_UNIQUE, ['partid']);
    $t->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
    $tablas[] = $t;

    // Aceptaciones versionadas: cada aceptacion y cada retiro es una fila (constancia sin contenido, 3.3 §4.1).
    $t = new xmldb_table('local_chatbot_m0_acepta');
    $t->setComment('Modulo 0: aceptaciones y retiros de los textos, por persona, texto y version');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Curso donde se acepto');
    $t->add_field('texto', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL)->setComment('estudio, ia_estudio o plataforma');
    $t->add_field('version', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL)->setComment('Version declarada y huella del texto');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'aceptada')->setComment('aceptada o retirada');
    $t->add_field('modulo', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'm0')->setComment('Modulo de origen');
    $t->add_field('timeaccepted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timewithdrawn', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('userid_texto', XMLDB_INDEX_NOTUNIQUE, ['userid', 'texto']);
    $tablas[] = $t;

    // Envios de las fichas (0.8 §12, «Envio de ficha»): uno por participante y ficha.
    $t = new xmldb_table('local_chatbot_m0_envio');
    $t->setComment('Modulo 0: envios de las fichas del estudio (perfil, ex ante, durante y ex post) con su origen y devoluciones');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('partid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('ficha', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('perfil, ex_ante, durante o ex_post');
    $t->add_field('versionform', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('Version del formulario');
    $t->add_field('modalidad', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL)->setComment('Modalidad del piloto al responder');
    $t->add_field('datos', XMLDB_TYPE_TEXT)->setComment('Respuestas por item, en JSON (en el perfil, la version del ingreso)');
    $t->add_field('origen', XMLDB_TYPE_TEXT)->setComment('Origen de los datos precargados (precarga o persona), en JSON');
    $t->add_field('actualizaciones', XMLDB_TYPE_TEXT)->setComment('Perfil: actualizaciones fechadas despues del ingreso, en JSON');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'borrador')
        ->setComment('borrador, enviada, devuelta o aceptada');
    $t->add_field('devueltos', XMLDB_TYPE_TEXT)->setComment('Campos devueltos por la verificacion con su motivo, en JSON');
    $t->add_field('rondas', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')->setComment('Reenvios tras una devolucion');
    $t->add_field('timedraft', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timesubmitted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timeaccepted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('partid_ficha', XMLDB_INDEX_UNIQUE, ['partid', 'ficha']);
    $tablas[] = $t;

    // Cola de llamadas al asistente y registro de errores (0.8 §6.1 y §12, «Error»).
    $t = new xmldb_table('local_chatbot_m0_llamada');
    $t->setComment('Modulo 0: cola de llamadas al asistente, con su salida, sus reintentos y sus errores');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('partid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('evento', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL);
    $t->add_field('tarea', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL)->setComment('Tarea del prompt maestro, 1 a 7');
    $t->add_field('subtipo', XMLDB_TYPE_CHAR, '30')->setComment('Ficha, entrega o subtipo de la tarea');
    $t->add_field('ref', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')->setComment('Envio u objeto que se procesa');
    $t->add_field('clave', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL)
        ->setComment('Idempotencia: evento, persona, tarea y version (sha1)');
    $t->add_field('estado', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pendiente')
        ->setComment('pendiente, procesando, ok o error');
    $t->add_field('intentos', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('entrada', XMLDB_TYPE_TEXT)->setComment('Paquete de entrada enviado (seudonimizado)');
    $t->add_field('salida', XMLDB_TYPE_TEXT)->setComment('Registro devuelto por el asistente');
    $t->add_field('errorcod', XMLDB_TYPE_CHAR, '40');
    $t->add_field('errordet', XMLDB_TYPE_TEXT);
    $t->add_field('modelo', XMLDB_TYPE_CHAR, '100');
    $t->add_field('versionprompt', XMLDB_TYPE_CHAR, '40');
    $t->add_field('versionconoc', XMLDB_TYPE_CHAR, '40');
    $t->add_field('avisado', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0')->setComment('Aviso a la administracion');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('timedone', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('clave', XMLDB_INDEX_UNIQUE, ['clave']);
    $t->add_index('estado_tarea', XMLDB_INDEX_NOTUNIQUE, ['estado', 'tarea']);
    $t->add_index('partid', XMLDB_INDEX_NOTUNIQUE, ['partid']);
    $tablas[] = $t;

    // Registro de valoracion (0.8 §12; tarea 2): un nivel por participante, ficha y tendencia, con su evidencia. Fuera del libro
    // de calificaciones; no lo ven la persona ni el equipo (0.1 §3.3). Sin userid: se identifica por el participante (codigo).
    $t = new xmldb_table('local_chatbot_m0_valor');
    $t->setComment('Modulo 0: registro de valoracion por participante, ficha y tendencia (evaluacion de la plataforma)');
    $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $t->add_field('partid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $t->add_field('llamadaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL)->setComment('Llamada de la tarea 2 que lo produjo');
    $t->add_field('envioid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')->setComment('Ficha valorada');
    $t->add_field('ficha', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('ex_ante, durante o ex_post');
    $t->add_field('momento', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL)->setComment('linea_base, ex_ante, durante o ex_post');
    $t->add_field('tendencia', XMLDB_TYPE_CHAR, '4', null, XMLDB_NOTNULL)->setComment('T1 a T10');
    $t->add_field('nivelsistema', XMLDB_TYPE_INTEGER, '2')->setComment('Nivel de las opciones cerradas (conversion del codigo)');
    $t->add_field('declarado', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL)->setComment('Nivel declarado verificado');
    $t->add_field('demostrado', XMLDB_TYPE_INTEGER, '2')->setComment('Nivel demostrado (null sin items de practica)');
    $t->add_field('final', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL)->setComment('Nivel final segun la tabla de combinaciones');
    $t->add_field('marca', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'ninguna');
    $t->add_field('incoherencia', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'no_aplica');
    $t->add_field('casolimite', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
    $t->add_field('duda', XMLDB_TYPE_TEXT)->setComment('Por que es caso limite');
    $t->add_field('itemsdecl', XMLDB_TYPE_TEXT)->setComment('Items de declaracion usados (JSON)');
    $t->add_field('itemsdem', XMLDB_TYPE_TEXT)->setComment('Items de practica que sustentan el demostrado (JSON)');
    $t->add_field('fragmentos', XMLDB_TYPE_TEXT)->setComment('Fragmentos citados (JSON)');
    $t->add_field('alerta', XMLDB_TYPE_TEXT)->setComment('Diferencia entre lo informado por el asistente y la tabla de combinaciones');
    $t->add_field('versionprompt', XMLDB_TYPE_CHAR, '40');
    $t->add_field('versionconoc', XMLDB_TYPE_CHAR, '40');
    $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $t->add_index('llamada_tendencia', XMLDB_INDEX_UNIQUE, ['llamadaid', 'tendencia']);
    $t->add_index('partid_ficha', XMLDB_INDEX_NOTUNIQUE, ['partid', 'ficha']);
    $tablas[] = $t;

    return $tablas;
}
