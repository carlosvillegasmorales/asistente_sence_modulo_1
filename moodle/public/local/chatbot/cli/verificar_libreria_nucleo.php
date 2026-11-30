<?php
/**
 * Verifica la libreria de conocimientos del Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas
 * Facilitadoras» (ambito nucleo): los diecisiete documentos de deploy/libreria_nucleo/ y su reparto por tarea.
 *
 * Los genera tools/libreria/generar_libreria_nucleo.py desde los Word del cliente (Arquitectura y documentos 1 a 5 de
 * «Documentos Cliente/Conocimiento», la lista de la Especificacion TI, §8.1). Cada tarea debe recibir su material dentro del
 * presupuesto y sin omitir secciones, sin marcas a la vista del modelo, y nunca la correspondencia de items ni la clave de
 * la parte E del diagnostico: esos niveles los calcula el codigo. La etapa del caso de cada unidad no ve la propuesta de
 * solucion de referencia, y cada unidad ve solo sus propios documentos.
 *
 * Uso:  php cli/verificar_libreria_nucleo.php
 */

require_once(__DIR__ . '/_puro.php');
require_once(__DIR__ . '/../classes/kb_router.php');
require_once(__DIR__ . '/../classes/kb_store.php');

use local_chatbot\kb_router;
use local_chatbot\kb_store;

$fallidos = 0;
$total = 0;

function local_chatbot_verificar(bool $condicion, string $descripcion): void {
    global $fallidos, $total;
    $total++;
    if (!$condicion) {
        echo "  FALLA  {$descripcion}\n";
        $fallidos++;
    }
}

// --- Las tareas y el ambito ---
$esperadas = ['n1', 'n2'];
for ($u = 1; $u <= 4; $u++) {
    for ($e = 1; $e <= 4; $e++) {
        $esperadas[] = "n3u{$u}e{$e}";
    }
}
$esperadas = array_merge($esperadas, ['n4', 'n5', 'n5u1', 'n5u2', 'n5u3', 'n5u4', 'n6']);
local_chatbot_verificar(kb_router::TAREAS_NUCLEO === $esperadas,
    'las tareas del Núcleo son n1, n2, n3u1e1…n3u4e4, n4, n5, n5u1…n5u4 y n6 (25)');
local_chatbot_verificar(count(array_intersect(kb_router::TAREAS_NUCLEO, kb_router::all_tasks())) === 25,
    'las 25 tareas del Núcleo están en all_tasks() (sin eso, sus marcas de ruta se descartarían)');
local_chatbot_verificar(kb_store::AMBITO_NUCLEO === 'nucleo' && in_array('nucleo', kb_store::ambitos(), true)
    && kb_store::normalize_ambito('nucleo') === 'nucleo' && kb_store::AMBITO_NUCLEO !== kb_store::AMBITO_M1,
    'la librería del Núcleo vive en su propio ámbito, separado del m1 del Tutor');
local_chatbot_verificar(strlen(kb_store::AMBITO_NUCLEO) <= 20, 'el nombre del ámbito cabe en el campo «ambito» (20 caracteres)');

// --- Los dieciocho archivos de deploy/libreria_nucleo (si la carpeta esta en este arbol) ---
$dirlib = __DIR__ . '/../../../../../deploy/libreria_nucleo';
$archivos = is_dir($dirlib) ? (glob($dirlib . '/*.md') ?: []) : [];
sort($archivos);
if (!$archivos) {
    echo "  (deploy/libreria_nucleo no está en este árbol: se omiten las pruebas de los archivos)\n";
} else {
    $nombres = [
        'Arquitectura del Módulo 1 - Interfases',
        '1. Matriz de Consistencia de las Cuatro Unidades - Módulo 1 - Interfases',
        '2.1. Unidad 1 - Lectura - Módulo 1 - Interfases',
        '2.2. Unidad 1 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases',
        '2.3. Unidad 2 - Lectura - Módulo 1 - Interfases',
        '2.4. Unidad 2 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases',
        '2.5. Unidad 3 - Lectura - Módulo 1 - Interfases',
        '2.6. Unidad 3 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases',
        '2.7. Unidad 4 - Lectura - Módulo 1 - Interfases',
        '2.8. Unidad 4 - Caso, Propuesta de Solución y Quiz - Módulo 1 - Interfases',
        '2.9. Formatos de los Productos de la Ruta Base - Módulo 1 - Interfases',
        '3. Ficha de Perfil e Instrumento Diagnóstico - Módulo 1 - Interfases',
        '4.1. Proyecto Integrador - Problema Propuesto - Módulo 1 - Interfases',
        '4.2. Proyecto Integrador - Formulario - Módulo 1 - Interfases',
        '4.3. Proyecto Integrador - Rúbrica y Pauta de Aplicación - Módulo 1 - Interfases',
        '4.4. Proyecto Integrador - Ejemplo y Realimentación - Módulo 1 - Interfases',
        '5. PDP, Apoyos Adaptativos y Articulación - Módulo 1 - Interfases',
        '17. Perfil Facilitador(a) Aprendizajes - ChileValora',
    ];
    local_chatbot_verificar(count($archivos) === 18, 'deploy/libreria_nucleo contiene los 18 documentos Markdown (el 17 es el perfil ChileValora)');

    $docs = [];
    $leidos = [];
    $sinclaves = true;
    foreach ($archivos as $ruta) {
        $par = kb_store::library_file((string) file_get_contents($ruta));
        if ($par === null) {
            local_chatbot_verificar(false, basename($ruta) . ' empieza con un título «# ...»');
            continue;
        }
        $leidos[] = $par[0];
        // RU-KB-001: kb_store::add_document rechaza un documento con marcas de clave de evaluacion; la carga fallaria.
        if (kb_store::answer_key_markers($par[1]) !== []) {
            $sinclaves = false;
            echo '  (marcas de clave en ' . basename($ruta) . ': ' . implode(', ', kb_store::answer_key_markers($par[1])) . ")\n";
        }
        $docs[] = ['nombre' => $par[0], 'contenido' => $par[1], 'version' => 1];
    }
    local_chatbot_verificar($leidos === $nombres, 'los documentos se llaman como los del cliente y van en el orden 00…17');
    local_chatbot_verificar($sinclaves, 'ningún archivo trae marcas de clave de evaluación (la carga los rechazaría, RU-KB-001)');

    // Cada tarea: con material, dentro del presupuesto, sin secciones omitidas ni marcas a la vista.
    $textos = [];
    $tamanos = [];
    foreach (kb_router::TAREAS_NUCLEO as $tarea) {
        $sel = kb_router::select($docs, $tarea, null);
        $textos[$tarea] = $sel['texto'];
        $tamanos[$tarea] = $sel['caracteres'];
        local_chatbot_verificar($sel['secciones'] > 0 && $sel['omitidas'] === 0 && $sel['caracteres'] <= kb_router::PRESUPUESTO,
            "la tarea {$tarea} recibe su material completo dentro del presupuesto ({$sel['caracteres']} caracteres)");
        local_chatbot_verificar(!preg_match('/\{\s*(?:ruta|nivel)\s*:/iu', $sel['texto']), "la tarea {$tarea} no ve marcas de ruta");
    }
    $doc = static function(string $tarea, string $nombre) use ($textos): bool {
        return strpos($textos[$tarea], "=== DOCUMENTO: {$nombre} (v1) ===") !== false;
    };

    // Lo que el codigo calcula no llega a ninguna tarea.
    $prohibidos = ['Clave de la parte E', 'Correspondencia de ítems y dimensiones', 'Condición que define la mejor alternativa',
        'Reglas de construcción de las situaciones', 'SECCIÓN 4. Dimensiones del diagnóstico'];
    $limpio = true;
    foreach ($textos as $tarea => $texto) {
        foreach ($prohibidos as $p) {
            if (strpos($texto, $p) !== false) {
                $limpio = false;
                echo "  (la tarea {$tarea} ve «{$p}»)\n";
            }
        }
    }
    local_chatbot_verificar($limpio, 'ninguna tarea ve la clave de la parte E, la correspondencia de ítems ni las reglas de las situaciones');
    $tablero = true;
    foreach ($textos as $texto) {
        $tablero = $tablero && strpos($texto, 'SECCIÓN 10. Datos, dashboard') === false;
    }
    local_chatbot_verificar($tablero, 'la sección del dashboard de la arquitectura no se manda al modelo');

    // Cada unidad ve solo sus documentos; la etapa del caso no ve la propuesta de referencia.
    $lecturas = [1 => '2.1. Unidad 1 - Lectura', 2 => '2.3. Unidad 2 - Lectura', 3 => '2.5. Unidad 3 - Lectura',
        4 => '2.7. Unidad 4 - Lectura'];
    $casos = [1 => '2.2. Unidad 1 - Caso', 2 => '2.4. Unidad 2 - Caso', 3 => '2.6. Unidad 3 - Caso', 4 => '2.8. Unidad 4 - Caso'];
    $porunidad = true;
    $sinpropuesta = true;
    $conpropuesta = true;
    $conquiz = true;
    for ($u = 1; $u <= 4; $u++) {
        foreach ([1, 2, 3, 4] as $e) {
            $t = $textos["n3u{$u}e{$e}"];
            foreach ($lecturas as $v => $l) {
                $porunidad = $porunidad && (strpos($t, '=== DOCUMENTO: ' . $l) !== false) === ($v === $u);
            }
            foreach ($casos as $v => $c) {
                if ($v !== $u) {
                    $porunidad = $porunidad && strpos($t, '=== DOCUMENTO: ' . $c) === false;
                }
            }
        }
        $sinpropuesta = $sinpropuesta && strpos($textos["n3u{$u}e2"], '## 2. Propuesta de solución') === false
            && strpos($textos["n3u{$u}e2"], '## 1. Caso de estudio') !== false;
        $conpropuesta = $conpropuesta && strpos($textos["n3u{$u}e3"], '## 2. Propuesta de solución') !== false
            && strpos($textos["n3u{$u}e3"], '## 1. Caso de estudio') !== false;
        $conquiz = $conquiz && strpos($textos["n3u{$u}e4"], '## 3. Quiz formativo') !== false
            && strpos($textos["n3u{$u}e4"], '## SECCIÓN 5. Formato del quiz formativo') !== false;
    }
    local_chatbot_verificar($porunidad, 'cada unidad de la ruta base ve solo su lectura y su caso de referencia');
    local_chatbot_verificar($sinpropuesta, 'la etapa del caso ve el caso de referencia, pero no su propuesta de solución');
    local_chatbot_verificar($conpropuesta, 'la etapa de la propuesta de solución ve el caso y la propuesta de referencia');
    local_chatbot_verificar($conquiz, 'la etapa del quiz ve el quiz de referencia y el formato del quiz');
    local_chatbot_verificar(strpos($textos['n3u1e1'], '## SECCIÓN 2. Formato de la lectura') !== false
        && strpos($textos['n3u1e1'], '## SECCIÓN 5. Formato del quiz formativo') === false
        && strpos($textos['n3u1e1'], '## SECCIÓN 7. Control de calidad antes de publicar') !== false,
        'la etapa de la lectura ve el formato de la lectura y el control de calidad, no el del quiz');
    local_chatbot_verificar(strpos($textos['n3u2e1'], '### 3.2 Unidad 2') !== false && strpos($textos['n3u2e1'], '### 3.1 Unidad 1') === false,
        'cada unidad ve su aprendizaje esperado y sus criterios de la matriz, no los de otra unidad');

    // Pestanas 1, 2, 4, 5 y 6.
    local_chatbot_verificar(strpos($textos['n1'], '## SECCIÓN 3. Pestaña 1') !== false && strpos($textos['n1'], 'P12') !== false
        && !$doc('n1', '2.1. Unidad 1 - Lectura - Módulo 1 - Interfases'),
        'la bienvenida ve la pestaña 1 y la ficha de perfil, sin documentos de unidades');
    local_chatbot_verificar(strpos($textos['n2'], '### 3.6 Parte E · Situaciones de aplicación') !== false
        && strpos($textos['n2'], '### 4.5 Alertas y prioridades') !== false && strpos($textos['n2'], '### 4.2 Niveles por dimensión') !== false,
        'los resultados del diagnóstico ven el instrumento, los niveles y las alertas (no la clave)');
    local_chatbot_verificar(strpos($textos['n4'], '## SECCIÓN 3. Reglas de aplicación para el asistente') !== false
        && strpos($textos['n4'], '## PARTE 3. Página de realimentación del asistente') !== false
        && strpos($textos['n4'], '## 6. Contextualización del problema (insumo del asistente)') !== false
        && $doc('n4', '4.2. Proyecto Integrador - Formulario - Módulo 1 - Interfases'),
        'el proyecto ve el problema, el formulario, la rúbrica con su pauta y el ejemplo de calibración');
    local_chatbot_verificar(strpos($textos['n5'], '### 2.3 Prioridad de las metas') !== false
        && strpos($textos['n5'], '### 4.2 Microcápsula') === false && !$doc('n5', '2.1. Unidad 1 - Lectura - Módulo 1 - Interfases'),
        'el PDP ve la priorización y el formato del PDP, sin los formatos de apoyo ni las lecturas');
    local_chatbot_verificar(strpos($textos['n5u2'], '### 4.2 Microcápsula') !== false && strpos($textos['n5u2'], '### 4.4 Desafío') !== false
        && $doc('n5u2', '2.3. Unidad 2 - Lectura - Módulo 1 - Interfases') && !$doc('n5u2', '2.1. Unidad 1 - Lectura - Módulo 1 - Interfases')
        && strpos($textos['n5u2'], '## SECCIÓN 1. Rúbrica') !== false,
        'el apoyo de una meta ve los formatos de apoyo, la rúbrica y los documentos de su unidad, no los de otra');
    local_chatbot_verificar(strpos($textos['n6'], '### 6.2 Reglas de actualización') !== false
        && strpos($textos['n6'], '## SECCIÓN 8. Pestaña 6') !== false && !$doc('n6', '4.4. Proyecto Integrador - Ejemplo y Realimentación - Módulo 1 - Interfases'),
        'la articulación ve la correspondencia y las reglas de actualización con los Módulos 2 y 3');
    // Una tarea mal escrita no abre la libreria: select() la entregaria completa (con la clave); select_known() no.
    $mal = kb_router::select_known($docs, 'n3u1e5', null);
    local_chatbot_verificar($mal['texto'] === '' && $mal['caracteres'] === 0
        && strpos(kb_router::select($docs, 'n3u1e5', null)['texto'], 'Clave de la parte E') !== false,
        'select_known() no entrega nada ante una tarea desconocida (select() entregaría la librería completa, clave incluida)');
    local_chatbot_verificar(kb_router::select_known($docs, 'n2', null)['texto'] === $textos['n2']
        && kb_router::select_known($docs, ' N2 ', null)['texto'] === $textos['n2'],
        'select_known() entrega lo mismo que select() ante una tarea válida');
    $rol = true;
    foreach ($textos as $texto) {
        $rol = $rol && strpos($texto, '## SECCIÓN 9. El asistente: un solo rol transversal') !== false;
    }
    local_chatbot_verificar($rol, 'todas las tareas ven el rol del asistente y sus reglas (arquitectura, sección 9)');

    echo '  Caracteres por tarea: ';
    $partes = [];
    foreach ($tamanos as $t => $n) {
        $partes[] = $t . ' ' . round($n / 1000) . 'k';
    }
    echo implode(' · ', $partes) . "\n";
}

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Librería del Núcleo conforme: cada tarea recibe lo suyo y nunca la clave del diagnóstico.\n";
    exit(0);
}
echo "Librería del Núcleo NO conforme: revisar tools/libreria/generar_libreria_nucleo.py y classes/kb_router.php.\n";
exit(1);
