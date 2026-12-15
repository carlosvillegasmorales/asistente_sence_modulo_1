<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: textos que la persona acepta y paginas informativas de la pestana 1.
 *
 * - «plataforma» y «ia_estudio»: textuales del documento «Consentimiento informado de la plataforma y uso de IA en el estudio»
 *   (3.3, secciones 2 y 3, «texto listo para Moodle»). Los datos entre corchetes los completa la administracion en los ajustes
 *   del plugin (m0institucion, m0correo, m0proveedor, m0region, m0vigente); mientras falten, el texto los muestra entre
 *   corchetes, como el original.
 * - «estudio» (consentimiento informado del estudio), la presentacion, «Sus datos» y el cierre: producto 0.10, redactado por TI
 *   con lo que exigen 0.4 §2, 0.1 §4.1 y 3.3 §5.1, y aprobado por Interfases (plan, decision D-5).
 *
 * La version de un texto es su version declarada mas una huella del texto completo: si cambia una palabra o un dato, la
 * aceptacion anterior deja de estar vigente y se pide de nuevo al ingresar (3.3 §4: «Nueva version del texto»). Todo es puro
 * salvo values(), que lee los ajustes.
 */
class m0_textos {

    /** @var string Textos aceptables. */
    const ESTUDIO = 'estudio';
    const IA_ESTUDIO = 'ia_estudio';
    const PLATAFORMA = 'plataforma';

    /** @var string[] Datos institucionales: ajuste => texto entre corchetes del original. */
    const DATOS = [
        'm0institucion' => '[Nombre de la institución responsable]',
        'm0correo' => '[correo institucional]',
        'm0correoequipo' => '[correo del equipo del estudio]',
        'm0proveedor' => '[proveedor tecnológico]',
        'm0region' => '[país o región]',
        'm0vigente' => '[dd/mm/aaaa]',
    ];

    /**
     * Los textos aceptables. Cada uno: titulo, version declarada, bloques (['p' => texto] o ['h' => titulo, 'li' => [..]]),
     * casilla (texto de la aceptacion) y pie. Los marcadores {m0institucion}… se reemplazan con los datos institucionales.
     *
     * @return array
     */
    public static function definitions(): array {
        return [
            self::PLATAFORMA => [
                'titulo' => 'Uso de sus datos y de la inteligencia artificial en la plataforma',
                'version' => 'v1.0',
                'bloques' => [
                    ['p' => 'Versión {version} · Vigente desde {m0vigente}'],
                    ['p' => 'En la plataforma trabajará con un asistente de inteligencia artificial. Antes de comenzar, le informamos '
                        . 'qué datos se usan, para qué y con qué resguardos.'],
                    ['h' => 'Responsable', 'li' => ['{m0institucion} es responsable del tratamiento de sus datos. Contacto: '
                        . '{m0correo}.']],
                    ['h' => 'Qué hace el asistente', 'li' => [
                        'Orienta, propone y realimenta sus productos en cada módulo, sin decidir por usted: usted acepta, edita o '
                            . 'descarta cada propuesta.',
                        'Aplica solo instrumentos, rúbricas y reglas explícitas, que usted puede ver. No certifica competencias ni '
                            . 'emite juicios psicológicos, laborales o personales.',
                        'Cita solo fuentes verificables y marca con [REVISAR] lo que no puede verificar.',
                        'En un rol separado, valora la calidad de sus productos para evaluar la plataforma. Esas valoraciones no se '
                            . 'usan en su trabajo ni para tomar decisiones sobre usted.']],
                    ['h' => 'Qué datos se usan y para qué', 'li' => [
                        'Su perfil, sus respuestas y los productos que elabora en cada módulo, para contextualizar y realimentar su '
                            . 'trabajo, y para evaluar y mejorar la plataforma.',
                        'Los resultados de la evaluación de la plataforma se informan solo de forma agregada y anonimizada.']],
                    ['h' => 'Cómo se resguardan', 'li' => [
                        'El asistente recibe sus datos con un código, sin su nombre, y solo lo necesario para cada tarea. Opera '
                            . 'mediante {m0proveedor}, con procesamiento en {m0region}.',
                        'Sus datos se conservan mientras su cuenta esté activa y se eliminan automáticamente a los 24 meses sin '
                            . 'ingresos a la plataforma. Los datos de cada piloto se anonimizan a los 90 días de su cierre.',
                        'El acceso a sus datos está restringido según rol, y no se comparten con organismos ejecutores, empleadores u '
                            . 'otras instituciones.']],
                    ['h' => 'Lo que le pedimos', 'li' => [
                        'No incluya datos personales de sus participantes. Si usa otras herramientas de IA como apoyo, sus productos '
                            . 'deben reflejar sus cursos y sus decisiones.']],
                    ['h' => 'Sus derechos', 'li' => [
                        'Puede actualizar su perfil cuando quiera. Desde su perfil, en «Privacidad y políticas», puede descargar sus '
                            . 'datos, solicitar su eliminación y retirar esta aceptación en cualquier momento. Si la retira, el '
                            . 'asistente deja de procesar sus datos desde ese momento.',
                        'Si retira su aceptación o elimina sus datos después del cierre de un piloto, los resultados agregados ya '
                            . 'calculados, que no lo identifican, no se modifican.']],
                ],
                'casilla' => 'Acepto el tratamiento de mis datos y el trabajo con el asistente de IA en las condiciones descritas.',
                'pie' => 'Su participación es voluntaria y no tiene consecuencias administrativas, laborales ni certificadoras. Esta '
                    . 'aceptación es necesaria para trabajar con el asistente en la plataforma.',
            ],
            self::IA_ESTUDIO => [
                'titulo' => 'Uso de inteligencia artificial en el estudio',
                'version' => 'v1.0',
                'bloques' => [
                    ['p' => 'En este estudio, un asistente de inteligencia artificial apoya la revisión de sus fichas.'],
                    ['h' => 'Qué hace el asistente', 'li' => [
                        'Verifica que sus fichas estén completas. Si falta información, le indica qué campos completar, sin opinar '
                            . 'sobre su práctica.',
                        'Valora sus respuestas con una escala y reglas explícitas, las mismas para todas las personas participantes.']],
                    ['h' => 'Cómo se resguardan sus datos', 'li' => [
                        'El asistente recibe sus respuestas con un código, sin su nombre, su organismo ejecutor ni otros datos que lo '
                            . 'identifiquen.',
                        'Las valoraciones se usan solo para los resultados agregados del estudio. No se usan para tomar decisiones '
                            . 'sobre usted ni se comparten con organismos ejecutores, empleadores u otras instituciones.',
                        'Las valoraciones pasan por los controles de calidad del estudio.',
                        'Sus datos se conservan hasta 90 días después del cierre del piloto; luego se anonimizan y su cuenta se '
                            . 'elimina.']],
                    ['h' => 'Sus derechos', 'li' => [
                        'Desde su perfil, en «Privacidad y políticas», puede descargar sus datos, solicitar su eliminación y retirar '
                            . 'esta aceptación en cualquier momento.',
                        'Si retira su aceptación o elimina sus datos después del cierre de un piloto, los resultados agregados ya '
                            . 'calculados, que no lo identifican, no se modifican.']],
                    ['h' => 'Lo que le pedimos', 'li' => [
                        'No incluya en sus descripciones nombres ni datos personales de las personas participantes de sus cursos.']],
                ],
                'casilla' => 'Acepto que mis respuestas sean verificadas y valoradas por un asistente de IA en las condiciones descritas.',
                'pie' => 'Esta aceptación es necesaria para participar, porque la valoración del estudio se realiza de esta forma.',
            ],
            self::ESTUDIO => m0_textos_010::ESTUDIO,
        ];
    }

    /**
     * Textos que acepta cada grupo, en orden (3.3 §1): el consentimiento del estudio y, despues, el uso de IA en el estudio
     * (control) o la declaracion de la plataforma (prueba).
     *
     * @param string $grupo
     * @return string[]
     */
    public static function required(string $grupo): array {
        return [self::ESTUDIO, $grupo === m0::CONTROL ? self::IA_ESTUDIO : self::PLATAFORMA];
    }

    /**
     * Reemplaza los marcadores de los datos institucionales (los vacios quedan entre corchetes, como en el original).
     *
     * @param string $texto
     * @param array $valores ajuste => valor.
     * @param string $version
     * @return string
     */
    public static function fill(string $texto, array $valores, string $version = ''): string {
        $reemplazos = ['{version}' => $version];
        foreach (self::DATOS as $ajuste => $corchetes) {
            $v = trim((string) ($valores[$ajuste] ?? ''));
            $reemplazos['{' . $ajuste . '}'] = $v !== '' ? $v : $corchetes;
        }
        return strtr($texto, $reemplazos);
    }

    /**
     * Datos institucionales que faltan (para el aviso a la administracion).
     *
     * @param array $valores
     * @return string[] Textos entre corchetes que siguen sin completar.
     */
    public static function missing_data(array $valores): array {
        $faltan = [];
        foreach (self::DATOS as $ajuste => $corchetes) {
            if (trim((string) ($valores[$ajuste] ?? '')) === '') {
                $faltan[] = $corchetes;
            }
        }
        return $faltan;
    }

    /**
     * El texto completo en texto plano (para la huella y para la constancia).
     *
     * @param string $clave
     * @param array $valores
     * @return string
     */
    public static function plain(string $clave, array $valores): string {
        $d = self::definitions()[$clave] ?? null;
        if (!$d) {
            return '';
        }
        $lineas = [$d['titulo']];
        foreach ($d['bloques'] as $b) {
            if (isset($b['p'])) {
                $lineas[] = $b['p'];
            } else {
                $lineas[] = $b['h'];
                foreach ($b['li'] as $li) {
                    $lineas[] = '• ' . $li;
                }
            }
        }
        $lineas[] = '☐ ' . $d['casilla'];
        $lineas[] = $d['pie'];
        // La version declarada no entra en la huella (se calcula con ella).
        return self::fill(implode("\n", $lineas), $valores, $d['version']);
    }

    /**
     * Version vigente de un texto: la declarada mas los seis primeros caracteres de la huella del texto completo.
     *
     * @param string $clave
     * @param array $valores
     * @return string
     */
    public static function version(string $clave, array $valores): string {
        $d = self::definitions()[$clave] ?? null;
        return $d ? $d['version'] . '-' . substr(sha1(self::plain($clave, $valores)), 0, 6) : '';
    }

    /**
     * El texto en HTML, sin la casilla (la pagina la arma dentro del formulario).
     *
     * @param string $clave
     * @param array $valores
     * @return string
     */
    public static function html(string $clave, array $valores): string {
        $d = self::definitions()[$clave] ?? null;
        if (!$d) {
            return '';
        }
        $f = static function(string $t) use ($valores, $d): string {
            return s(self::fill($t, $valores, $d['version']));
        };
        $html = '<h4 class="h5 mb-3">' . s($d['titulo']) . '</h4>';
        foreach ($d['bloques'] as $b) {
            if (isset($b['p'])) {
                $html .= '<p>' . $f($b['p']) . '</p>';
                continue;
            }
            $html .= '<h5 class="h6 mt-3 mb-1">' . s($b['h']) . '</h5><ul class="mb-2">';
            foreach ($b['li'] as $li) {
                $html .= '<li>' . $f($li) . '</li>';
            }
            $html .= '</ul>';
        }
        return $html;
    }

    /**
     * Datos institucionales guardados en los ajustes del plugin.
     *
     * @return array ajuste => valor.
     */
    public static function values(): array {
        $salida = [];
        foreach (array_keys(self::DATOS) as $ajuste) {
            $salida[$ajuste] = (string) get_config('local_chatbot', $ajuste);
        }
        return $salida;
    }
}
