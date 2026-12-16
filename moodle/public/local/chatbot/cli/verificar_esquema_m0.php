<?php
/**
 * Verifica las tablas del Modulo 0 «Calidad de la plataforma» (Especificacion TI 0.8, seccion 12).
 *
 * Las define db/upgradelib.php (local_chatbot_m0_tablas()): db/upgrade.php las crea en el paso 2026121500 y db/install.xml las
 * trae para una instalacion nueva. Sin base de datos comprueba que las seis tablas son identicas en los dos lugares, que ningun
 * nombre es palabra reservada y las reglas del diseno: un envio por participante y ficha, una llamada por clave de
 * idempotencia, codigo seudonimo unico, el vinculo con la cuenta aparte y estados que nacen en su valor inicial.
 *
 * Uso:  php cli/verificar_esquema_m0.php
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

// --- Las siete tablas del Modulo 0 (la septima, el registro de valoracion, desde v1.50.0) ---
$esperadas = ['local_chatbot_m0_piloto', 'local_chatbot_m0_part', 'local_chatbot_m0_vinculo', 'local_chatbot_m0_acepta',
    'local_chatbot_m0_envio', 'local_chatbot_m0_llamada', 'local_chatbot_m0_valor'];
$definidas = [];
foreach (local_chatbot_m0_tablas() as $t) {
    $definidas[$t->getName()] = $t;
}
local_chatbot_verificar(array_keys($definidas) === $esperadas, 'upgradelib define las siete tablas del Módulo 0, en orden');
$enxml = array_values(array_filter(array_keys($instalacion), static function(string $n): bool {
    return strpos($n, 'local_chatbot_m0_') === 0;
}));
local_chatbot_verificar($enxml === $esperadas, 'install.xml trae las mismas seis tablas del Módulo 0, ni más ni menos');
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
local_chatbot_verificar($iguales, 'cada tabla es idéntica en install.xml y en upgradelib.php');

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
$unico = static function(string $tabla, array $campos) use ($definidas): bool {
    foreach ($definidas[$tabla]->getIndexes() as $i) {
        if ($i->getUnique() && $i->getFields() === $campos) {
            return true;
        }
    }
    return false;
};
local_chatbot_verificar($unico('local_chatbot_m0_envio', ['partid', 'ficha']), 'un envío por participante y ficha');
local_chatbot_verificar($unico('local_chatbot_m0_llamada', ['clave']),
    'una llamada por clave de idempotencia: un evento no genera dos registros (0.8 §6.1)');
local_chatbot_verificar($unico('local_chatbot_m0_part', ['codigo']) && $unico('local_chatbot_m0_piloto', ['codigo']),
    'códigos de participante y de piloto únicos');
local_chatbot_verificar($unico('local_chatbot_m0_vinculo', ['partid']) && !$definidas['local_chatbot_m0_part']->getField('userid')
    && !$definidas['local_chatbot_m0_envio']->getField('userid') && !$definidas['local_chatbot_m0_llamada']->getField('userid')
    && !$definidas['local_chatbot_m0_valor']->getField('userid'),
    'la cuenta solo está en la tabla de vínculo: participantes, envíos y llamadas usan el código (0.8 §4)');
local_chatbot_verificar($unico('local_chatbot_m0_valor', ['llamadaid', 'tendencia']),
    'registro de valoración: una fila por llamada y tendencia (una llamada no registra dos veces la misma tendencia)');
$defectos = ['local_chatbot_m0_piloto' => 'piloto_activo', 'local_chatbot_m0_acepta' => 'aceptada',
    'local_chatbot_m0_envio' => 'borrador', 'local_chatbot_m0_llamada' => 'pendiente'];
$bien = true;
foreach ($defectos as $tabla => $valor) {
    $f = $definidas[$tabla]->getField('estado');
    $bien = $bien && $f && $f->getNotNull() && $f->getDefault() === $valor;
}
local_chatbot_verificar($bien, 'cada estado nace en su valor inicial y nunca es nulo');

// --- upgrade.php y version.php ---
$upgrade = (string) file_get_contents(__DIR__ . '/../db/upgrade.php');
$version = 0;
if (preg_match('/\$plugin->version\s*=\s*(\d+)/', (string) file_get_contents(__DIR__ . '/../version.php'), $mv)) {
    $version = (int) $mv[1];
}
local_chatbot_verificar(preg_match('/if \(\$oldversion < 2026121500\) \{.*?local_chatbot_m0_tablas\(\).*?'
        . 'table_exists.*?create_table.*?upgrade_plugin_savepoint\(true, 2026121500,/s', $upgrade) === 1,
    'upgrade.php crea las tablas del Módulo 0 en el paso 2026121500, solo si no existen');
local_chatbot_verificar(preg_match('/if \(\$oldversion < 2026121505\) \{.*?local_chatbot_m0_tablas\(\).*?'
        . 'table_exists.*?create_table.*?upgrade_plugin_savepoint\(true, 2026121505,/s', $upgrade) === 1,
    'upgrade.php crea el registro de valoración en el paso 2026121505, solo si no existe');
local_chatbot_verificar($version >= 2026121505, 'version.php no queda por debajo de los pasos del Módulo 0');

printf("Casos verificados: %d | Fallidos: %d\n", $total, $fallidos);
if ($fallidos === 0) {
    echo "Esquema del Módulo 0 conforme: install.xml y la migración crean las mismas tablas.\n";
    exit(0);
}
echo "Esquema del Módulo 0 NO conforme: revisar db/upgradelib.php, db/install.xml y db/upgrade.php.\n";
exit(1);
