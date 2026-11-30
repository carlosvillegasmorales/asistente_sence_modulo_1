<?php
/**
 * Verifica las tablas del Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras».
 *
 * Las define db/upgradelib.php (local_chatbot_nucleo_tablas()): db/upgrade.php las crea en los sitios instalados y db/install.xml
 * las trae para una instalacion nueva. Este verificador, sin base de datos, comprueba con las clases XMLDB de Moodle que:
 * install.xml es valido contra el XSD oficial; las doce tablas del Nucleo son identicas en los dos lugares (campos, tipos,
 * largos, nulos, valores por defecto, claves, indices y comentarios); las tablas del Modulo 1 anterior siguen ahi; ningun
 * nombre es palabra reservada de un motor de base de datos; y el paso de upgrade.php y version.php estan al dia.
 *
 * Uso:  php cli/verificar_esquema_nucleo.php
 */

require_once(__DIR__ . '/_puro.php');

global $CFG;
if (!isset($CFG) || !is_object($CFG)) {
    $CFG = new stdClass();
}
$CFG->libdir = $CFG->libdir ?? realpath(__DIR__ . '/../../../lib');
$CFG->dirroot = $CFG->dirroot ?? realpath(__DIR__ . '/../../..');
$CFG->admin = $CFG->admin ?? 'admin';
require_once($CFG->libdir . '/xmlize.php');
require_once($CFG->libdir . '/classes/xml_parser.php');
foreach (['xmldb_constants', 'xmldb_object', 'xmldb_file', 'xmldb_structure', 'xmldb_table', 'xmldb_field', 'xmldb_key',
        'xmldb_index'] as $clase) {
    require_once($CFG->libdir . '/xmldb/' . $clase . '.php');
}
require_once(__DIR__ . '/../db/upgradelib.php');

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

/**
 * Lo que define una tabla, sin el orden interno de XMLDB: para comparar install.xml con upgradelib.
 */
function local_chatbot_firma_tabla(xmldb_table $t): array {
    $campos = [];
    foreach ($t->getFields() as $f) {
        $campos[] = [$f->getName(), $f->getType(), $f->getLength(), $f->getDecimals(), (bool) $f->getNotNull(),
            (bool) $f->getSequence(), $f->getDefault(), (string) $f->getComment()];
    }
    $claves = [];
    foreach ($t->getKeys() as $k) {
        $claves[] = [$k->getName(), $k->getType(), implode(',', $k->getFields())];
    }
    $indices = [];
    foreach ($t->getIndexes() as $i) {
        $indices[] = [$i->getName(), (bool) $i->getUnique(), implode(',', $i->getFields())];
    }
    return ['comentario' => (string) $t->getComment(), 'campos' => $campos, 'claves' => $claves, 'indices' => $indices];
}

// --- install.xml valido y cargable ---
$archivo = new xmldb_file(realpath(__DIR__ . '/../db/install.xml'));
local_chatbot_verificar($archivo->fileExists() && $archivo->validateXMLStructure() === true,
    'db/install.xml es válido contra el XSD oficial de Moodle');
local_chatbot_verificar($archivo->loadXMLStructure() === true, 'db/install.xml se carga con las clases XMLDB');
$instalacion = [];
foreach ($archivo->getStructure()->getTables() as $t) {
    $instalacion[$t->getName()] = $t;
}

// --- Las doce tablas del Nucleo (la encuesta desde la v1.42.0; la revision experta desde la v1.43.0) ---
$esperadas = ['local_chatbot_nucleo_perfil', 'local_chatbot_nucleo_diag', 'local_chatbot_nucleo_pagina',
    'local_chatbot_nucleo_intento', 'local_chatbot_nucleo_proyecto', 'local_chatbot_nucleo_pdp', 'local_chatbot_nucleo_meta',
    'local_chatbot_nucleo_pdp_ver', 'local_chatbot_nucleo_ajuste', 'local_chatbot_nucleo_resultado',
    'local_chatbot_nucleo_encuesta', 'local_chatbot_nucleo_revision'];
$definidas = [];
foreach (local_chatbot_nucleo_tablas() as $t) {
    $definidas[$t->getName()] = $t;
}
local_chatbot_verificar(array_keys($definidas) === $esperadas, 'upgradelib define las doce tablas del Núcleo, en orden');
$enxml = array_values(array_filter(array_keys($instalacion), static function(string $n): bool {
    return strpos($n, 'local_chatbot_nucleo_') === 0;
}));
local_chatbot_verificar($enxml === $esperadas, 'install.xml trae las mismas doce tablas del Núcleo, ni más ni menos');

$validas = true;
$iguales = true;
foreach ($definidas as $nombre => $t) {
    $error = $t->validateDefinition();
    if ($error !== null || strlen($nombre) > xmldb_table::NAME_MAX_LENGTH) {
        $validas = false;
        echo "  ({$nombre}: " . ($error ?? 'nombre demasiado largo') . ")\n";
    }
    if (!isset($instalacion[$nombre]) || local_chatbot_firma_tabla($instalacion[$nombre]) !== local_chatbot_firma_tabla($t)) {
        $iguales = false;
        echo "  ({$nombre} no es igual en install.xml y en upgradelib.php)\n";
    }
}
local_chatbot_verificar($validas, 'las definiciones pasan la validación de XMLDB (nombres y largos)');
local_chatbot_verificar($iguales, 'cada tabla es idéntica en install.xml y en upgradelib.php: campos, tipos, nulos, defectos, claves, índices y comentarios');

// --- Ningun nombre es palabra reservada de MySQL, PostgreSQL o SQL Server ---
$reservadas = [];
foreach (glob($CFG->libdir . '/ddl/*_sql_generator.php') ?: [] as $gen) {
    if (preg_match('/function getReservedWords\(\)\s*\{(.*?)return/s', (string) file_get_contents($gen), $m)
            && preg_match_all("/'([a-zA-Z_]+)'/", $m[1], $mm)) {
        foreach ($mm[1] as $w) {
            $reservadas[strtolower($w)] = true;
        }
    }
}
$choques = [];
foreach ($definidas as $nombre => $t) {
    foreach ($t->getFields() as $f) {
        if (isset($reservadas[strtolower($f->getName())])) {
            $choques[] = $nombre . '.' . $f->getName();
        }
    }
}
local_chatbot_verificar(count($reservadas) > 100 && $choques === [],
    'ningún campo es palabra reservada de un motor de base de datos' . ($choques ? ': ' . implode(', ', $choques) : ''));

// --- Reglas del diseno ---
$campo = static function(string $tabla, string $nombre) use ($definidas): ?xmldb_field {
    return $definidas[$tabla]->getField($nombre);
};
$unico = static function(string $tabla, array $campos) use ($definidas): bool {
    foreach ($definidas[$tabla]->getIndexes() as $i) {
        if ($i->getUnique() && $i->getFields() === $campos) {
            return true;
        }
    }
    return false;
};
local_chatbot_verificar($unico('local_chatbot_nucleo_perfil', ['userid', 'courseid'])
    && $unico('local_chatbot_nucleo_diag', ['userid', 'courseid']) && $unico('local_chatbot_nucleo_pdp', ['userid', 'courseid']),
    'una ficha de perfil, un diagnóstico y un PDP por persona y curso');
local_chatbot_verificar($unico('local_chatbot_nucleo_pagina', ['userid', 'courseid', 'tipo', 'ref']),
    'una página del asistente por persona, curso, tipo y referencia (no se duplica al regenerar)');
local_chatbot_verificar($unico('local_chatbot_nucleo_intento', ['paginaid', 'numero'])
    && $campo('local_chatbot_nucleo_intento', 'numero')->getDefault() === '1',
    'los intentos del quiz se numeran por página y el primero es el 1 (el que alimenta el PDP)');
local_chatbot_verificar($unico('local_chatbot_nucleo_proyecto', ['userid', 'courseid', 'version'])
    && $unico('local_chatbot_nucleo_pdp_ver', ['pdpid', 'version']),
    'las entregas del proyecto y las versiones del PDP se numeran sin repetir');
local_chatbot_verificar($unico('local_chatbot_nucleo_resultado', ['userid', 'courseid', 'fuente', 'refid', 'huella']),
    'un mismo resultado de los Módulos 2 o 3 no se procesa dos veces');
$defectos = ['local_chatbot_nucleo_diag' => 'borrador', 'local_chatbot_nucleo_pagina' => 'borrador',
    'local_chatbot_nucleo_proyecto' => 'borrador', 'local_chatbot_nucleo_pdp' => 'propuesta',
    'local_chatbot_nucleo_meta' => 'pendiente', 'local_chatbot_nucleo_ajuste' => 'pendiente',
    'local_chatbot_nucleo_resultado' => 'pendiente'];
$bien = true;
foreach ($defectos as $tabla => $valor) {
    $f = $campo($tabla, 'estado');
    $bien = $bien && $f && $f->getNotNull() && $f->getDefault() === $valor;
}
local_chatbot_verificar($bien, 'cada estado nace en su valor inicial (borrador, propuesta o pendiente) y nunca es nulo');
$persona = true;
foreach ($definidas as $nombre => $t) {
    $persona = $persona && ($t->getField('userid') || $t->getField('pdpid'));
}
local_chatbot_verificar($persona, 'toda tabla se puede asociar a una persona (userid o pdpid), para borrar o exportar sus datos');
local_chatbot_verificar($campo('local_chatbot_nucleo_pagina', 'estructurado') !== null
    && $campo('local_chatbot_nucleo_pagina', 'estructurado')->getType() === XMLDB_TYPE_TEXT
    && $campo('local_chatbot_nucleo_proyecto', 'total')->getType() === XMLDB_TYPE_INTEGER,
    'los ítems del quiz van como JSON en la página y el puntaje del proyecto es un número que calcula el código');

// --- Las tablas del Modulo 1 anterior siguen en install.xml (no se tocan) ---
$anteriores = ['local_chatbot_profile', 'local_chatbot_dimension', 'local_chatbot_diag_item', 'local_chatbot_diag_response',
    'local_chatbot_pdp', 'local_chatbot_pdp_goal', 'local_chatbot_pdp_history', 'local_chatbot_project',
    'local_chatbot_project_fb', 'local_chatbot_kb_documents'];
local_chatbot_verificar(count(array_intersect($anteriores, array_keys($instalacion))) === count($anteriores),
    'las tablas del Módulo 1 anterior siguen en install.xml');

// --- upgrade.php y version.php ---
$upgrade = (string) file_get_contents(__DIR__ . '/../db/upgrade.php');
$version = 0;
if (preg_match('/\$plugin->version\s*=\s*(\d+)/', (string) file_get_contents(__DIR__ . '/../version.php'), $mv)) {
    $version = (int) $mv[1];
}
preg_match_all("/upgrade_plugin_savepoint\(true,\s*(\d+),\s*'local',\s*'chatbot'\)/", $upgrade, $ms);
$puntos = array_map('intval', $ms[1]);
local_chatbot_verificar(preg_match('/if \(\$oldversion < 2026113000\) \{.*?local_chatbot_nucleo_tablas\(\).*?'
        . 'table_exists.*?create_table.*?upgrade_plugin_savepoint\(true, 2026113000,/s', $upgrade) === 1,
    'upgrade.php crea las tablas del Núcleo en el paso 2026113000, solo si no existen');
local_chatbot_verificar(preg_match('/if \(\$oldversion < 2026113010\) \{.*?local_chatbot_nucleo_tablas\(\).*?'
        . 'table_exists.*?create_table.*?upgrade_plugin_savepoint\(true, 2026113010,/s', $upgrade) === 1,
    'upgrade.php crea la tabla de la encuesta (y cualquier tabla del Núcleo que falte) en el paso 2026113010');
local_chatbot_verificar(preg_match('/if \(\$oldversion < 2026113012\) \{.*?drop_field.*?local_chatbot_nucleo_tablas\(\).*?'
        . 'create_table.*?upgrade_plugin_savepoint\(true, 2026113012,/s', $upgrade) === 1,
    'upgrade.php ajusta la encuesta a ocho preguntas y crea la revisión experta en el paso 2026113012');
local_chatbot_verificar($puntos !== [] && max($puntos) <= $version && $version >= 2026113000,
    'version.php no queda por debajo del último paso de upgrade.php');

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Esquema del Núcleo conforme: install.xml y la migración crean las mismas tablas.\n";
    exit(0);
}
echo "Esquema del Núcleo NO conforme: revisar db/upgradelib.php, db/install.xml y db/upgrade.php.\n";
exit(1);
