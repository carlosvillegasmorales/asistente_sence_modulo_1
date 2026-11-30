<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema», pestana 4: el proyecto integrador (documentos 4.1 a 4.4).
 *
 * El codigo hace lo que es regla fija (Especificacion TI, secciones 1 y 5): completa los espacios del problema propuesto con
 * la ficha de perfil (documento 4.1, seccion 6), arma y limpia el formulario A a G (4.2), aplica la regla 2 de la pauta (un
 * componente que falta deja su criterio en el nivel inicial), suma el puntaje (7 a 28), fija el nivel de integracion, arma
 * el contraste con la autoevaluacion, los cambios de una version revisada y las brechas para el PDP (4.3, seccion 4.3), y
 * compone la pagina de realimentacion. El asistente asigna el nivel de cada criterio y redacta la realimentacion.
 *
 * Los textos del cliente estan en nucleo_proyecto_doc (generado). Todo aqui es puro salvo lo que se indica; lo ejercita
 * cli/verificar_nucleo_fase3.php con el ejemplo de Marcela Rojas (documento 4.4).
 */
class nucleo_proyecto {

    /** @var int Versiones del proyecto: la primera entrega y una revisada (Especificacion TI: «reabrir una vez»). */
    const MAX_VERSIONES = 2;

    /** @var int[] Extension orientadora del formulario, en palabras (documento 4.1, seccion 4). */
    const PALABRAS = [1500, 2500];

    /**
     * @var array Nivel de integracion por puntaje minimo (decision D-5 del plan, PROPUESTA pendiente de confirmacion del
     *      cliente: ningun documento define los tramos; el ejemplo 4.4 fija 20 = «Integracion parcial»).
     */
    const BANDAS = [21 => 'Integración lograda', 14 => 'Integración parcial', 7 => 'Integración inicial'];

    /** @var string[] Campos del componente A (filas de su tabla, en orden). */
    const A = ['a_curso', 'a_especialidad', 'a_modalidad', 'a_grupo', 'a_recursos', 'a_referente', 'a_desempeno'];

    /** @var string[] Campos del aprendizaje esperado (componente B, primera tabla). */
    const B = ['b_verbo', 'b_objeto', 'b_condicion', 'b_completo', 'b_relacion'];

    /** @var string[] Criterios de evaluacion del proyecto (componente B, segunda tabla; el ultimo es opcional). */
    const CRITERIOS = ['a', 'b', 'c', 'd'];

    /** @var int Filas de la situacion de aprendizaje (las cuatro del formulario y dos mas, opcionales). */
    const FILAS_C = 6;

    /** @var string[] Momento por defecto de cada fila de la situacion de aprendizaje (las del formulario). */
    const MOMENTOS_FILA = [1 => 'inicio', 2 => 'desarrollo', 3 => 'desarrollo', 4 => 'cierre'];

    /** @var string[] Momentos de la secuencia. */
    const MOMENTOS = ['inicio' => 'Inicio', 'desarrollo' => 'Desarrollo', 'cierre' => 'Cierre'];

    /** @var int Filas de estrategias (las dos del formulario y una mas, opcional). */
    const FILAS_D = 3;

    /** @var string[] Aporte de la estrategia (componente D, segunda tabla). */
    const D_APORTE = ['d_conocimientos', 'd_tecnicas', 'd_socioemocionales'];

    /** @var string[] Evaluacion y realimentacion (componente E, segunda tabla). */
    const E = ['e_diagnostica', 'e_formativa', 'e_realimentacion'];

    /** @var string[] Reflexion y ajustes (componente F). */
    const F = ['f_decisiones', 'f_evidencia', 'f_ajustes'];

    /** @var int Largo maximo de un campo breve y de un parrafo. */
    const LARGO_TEXTO = 400;
    const LARGO_PARRAFO = 3000;

    /** @var string[] Modalidad en la frase del contexto («se imparte en modalidad …»). */
    const MODALIDAD_PROBLEMA = ['presencial' => 'presencial', 'elearning' => 'e-learning asincrónica',
        'sincronica' => 'virtual sincrónica', 'combinada' => 'combinada'];

    /** @var string[] Tipo de institucion en la frase del contexto («en …»), segun P2. */
    const INSTITUCION_PROBLEMA = ['otec' => 'un OTEC', 'empresa' => 'una empresa', 'liceo' => 'un liceo técnico-profesional, CFT o IP',
        'fundacion' => 'una fundación u organismo de programas sociales'];

    // ----------------------------------------------------------------------------------------------------------------------
    // Problema propuesto (documento 4.1)
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Los seis espacios del contexto, completados con la ficha de perfil (documento 4.1, seccion 6). Funcion pura.
     *
     * @param array $perfil Datos de la ficha (nucleo_perfil::clean()).
     * @return array espacio => texto (los espacios del documento) y 'revisar' => bool (falta la especialidad).
     */
    public static function context_slots(array $perfil): array {
        $minus = static function(string $t): string {
            // Primera letra en minuscula, salvo siglas («TI», «OTEC»).
            return preg_match('/^\p{Lu}\p{Ll}/u', $t) ? mb_strtolower(mb_substr($t, 0, 1)) . mb_substr($t, 1) : $t;
        };
        $mod = (string) ($perfil['p11_modalidad'] ?? '') ?: (string) ($perfil['p5'] ?? '');
        $n = (int) ($perfil['p11_participantes'] ?? 0);
        $grupo = $n > 0 ? $n . ($n === 1 ? ' persona participante' : ' personas participantes')
            : 'grupos de ' . nucleo_perfil::answer_text($perfil, 'p6') . ' personas';
        $rasgos = array_map($minus, array_filter(array_map('trim', explode(';', nucleo_perfil::answer_text($perfil, 'p7')))));
        if ($rasgos) {
            $ultimo = array_pop($rasgos);
            $grupo .= ' (' . ($rasgos ? implode(', ', $rasgos) . ' y ' : '') . $ultimo . ')';
        }
        $p2 = (string) ($perfil['p2'] ?? '');
        $sector = $minus(nucleo_perfil::answer_text($perfil, 'p3'));
        $sector = preg_replace('/^otro: /u', '', $sector);
        $esp = trim((string) ($perfil['p3_especialidad'] ?? ''));
        if ($p2 === 'empresa' || ($perfil['p4'] ?? '') === 'interna') {
            $solicita = 'La empresa';
        } else {
            $solicita = $p2 === 'otec' ? 'El OTEC' : 'La institución';
        }
        return [
            'nombre del curso de aplicación' => trim((string) ($perfil['p11_curso'] ?? '')),
            'modalidad' => self::MODALIDAD_PROBLEMA[$mod] ?? 'habitual',
            'descripción del grupo participante' => $grupo,
            'tipo de institución' => self::INSTITUCION_PROBLEMA[$p2] ?? 'la institución',
            'sector y especialidad' => $sector . ', especialidad ' . ($esp !== '' ? $minus($esp) : '[REVISAR: especialidad]'),
            'institución o empresa' => $solicita,
            'revisar' => $esp === '',
        ];
    }

    /**
     * Contexto y encargo del problema con los espacios completados (en negrita, como en el ejemplo del documento 4.4).
     * Funcion pura.
     *
     * @param array $perfil
     * @return string[] [contexto, encargo] en HTML.
     */
    public static function context_html(array $perfil): array {
        $e = self::context_slots($perfil);
        $llenar = static function(string $plantilla) use ($e): string {
            $html = htmlspecialchars($plantilla, ENT_QUOTES, 'UTF-8');
            // «La [institución o empresa]»: el articulo va con el espacio («El OTEC ha decidido…»).
            $html = str_replace('La [institución o empresa]', '<strong>' . htmlspecialchars($e['institución o empresa'], ENT_QUOTES,
                'UTF-8') . '</strong>', $html);
            return preg_replace_callback('/\[([^\]]+)\]/u', static function($m) use ($e) {
                return isset($e[$m[1]]) ? '<strong>' . htmlspecialchars($e[$m[1]], ENT_QUOTES, 'UTF-8') . '</strong>' : $m[0];
            }, $html);
        };
        return [$llenar(nucleo_proyecto_doc::PROBLEMA['contexto']), $llenar(nucleo_proyecto_doc::PROBLEMA['encargo'])];
    }

    /**
     * El problema propuesto contextualizado, completo (documento 4.1, secciones 1 a 5): solo cambian los espacios del contexto.
     * Funcion pura.
     *
     * @param array $perfil
     * @return string HTML.
     */
    public static function problem_html(array $perfil): string {
        $h = static function(string $t): string {
            return htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        };
        $p = nucleo_proyecto_doc::PROBLEMA;
        [$contexto, $encargo] = self::context_html($perfil);
        $html = '<p class="lead">' . $h($p['titulo']) . '</p><h4 class="h6 mt-3">1. Contexto</h4><p>' . $contexto . '</p><p>' . $encargo
            . '</p><p>' . $h($p['intro']) . '</p><ul>';
        foreach ($p['vinetas'] as $v) {
            $html .= '<li>' . $h($v) . '</li>';
        }
        $html .= '</ul><h4 class="h6 mt-3">2. Objetivo</h4><p>' . $h($p['objetivo']) . '</p><h4 class="h6 mt-3">3. Actividades por desarrollar</h4>'
            . '<p>' . $h($p['actividades_intro']) . '</p>';
        foreach ($p['actividades'] as $letra => $a) {
            $html .= '<p class="mb-1"><strong>' . $letra . '. ' . $h($a['titulo']) . '</strong></p><ul class="mb-2">';
            foreach ($a['items'] as $k => $t) {
                $html .= '<li><strong>' . $k . ')</strong> ' . $h($t) . '</li>';
            }
            $html .= '</ul>';
        }
        $html .= '<h4 class="h6 mt-3">4. Entrega y desarrollo</h4><ol>';
        foreach ($p['entrega'] as $t) {
            $html .= '<li>' . $h($t) . '</li>';
        }
        return $html . '</ol><h4 class="h6 mt-3">5. Rúbrica de evaluación</h4>' . self::rubric_html();
    }

    /**
     * La rubrica de siete criterios y cuatro niveles (documento 4.3, seccion 1), visible desde el inicio. Funcion pura.
     *
     * @return string
     */
    public static function rubric_html(): string {
        $html = '<div class="table-responsive"><table class="table table-sm table-bordered small align-top"><thead class="table-light"><tr>'
            . '<th scope="col">Criterio</th>';
        foreach ([4, 3, 2, 1] as $n) {
            $html .= '<th scope="col">' . nucleo_pdp::NIVELES_RUBRICA[$n] . ' (' . $n . ')</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach (nucleo_proyecto_doc::RUBRICA as $c => $r) {
            $html .= '<tr><th scope="row">' . $c . '. ' . htmlspecialchars($r['nombre'], ENT_QUOTES, 'UTF-8') . '<br><span class="fw-normal '
                . 'text-muted">(' . htmlspecialchars($r['ubicacion'], ENT_QUOTES, 'UTF-8') . ')</span></th>';
            foreach ([4, 3, 2, 1] as $n) {
                $html .= '<td>' . htmlspecialchars($r['niveles'][$n], ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $html .= '</tr>';
        }
        return $html . '</tbody></table></div>';
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Formulario (documento 4.2)
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Los campos del formulario, con su rotulo y su ayuda tomados del documento 4.2. Funcion pura.
     *
     * @return array id => ['comp' => A..G, 'label' => string, 'ayuda' => string, 'parrafo' => bool].
     */
    public static function fields(): array {
        $f = nucleo_proyecto_doc::FORMULARIO['componentes'];
        $campos = [];
        $add = static function(string $id, string $comp, string $label, string $ayuda, bool $parrafo) use (&$campos) {
            $campos[$id] = ['comp' => $comp, 'label' => $label, 'ayuda' => $ayuda, 'parrafo' => $parrafo];
        };
        foreach (self::A as $i => $id) {
            $add($id, 'A', $f['A']['tablas'][0][$i + 1][0], $f['A']['tablas'][0][$i + 1][1], in_array($id, ['a_grupo', 'a_recursos',
                'a_referente', 'a_desempeno'], true));
        }
        foreach (self::B as $i => $id) {
            $add($id, 'B', $f['B']['tablas'][0][$i + 1][0], $f['B']['tablas'][0][$i + 1][1], $id === 'b_relacion');
        }
        foreach (self::CRITERIOS as $i => $k) {
            $add('b_crit_' . $k, 'B', $f['B']['tablas'][1][0][1] . ' ' . $k, $f['B']['tablas'][1][$i + 1][1], false);
        }
        $cab = $f['C']['tablas'][0][0];
        for ($i = 1; $i <= self::FILAS_C; $i++) {
            $add('c' . $i . '_momento', 'C', $cab[0], '', false);
            $add('c' . $i . '_actividad', 'C', $cab[1], '', true);
            $add('c' . $i . '_recursos', 'C', $cab[2], '', false);
            $add('c' . $i . '_tiempo', 'C', $cab[3], '', false);
            $add('c' . $i . '_criterio', 'C', $cab[4], '', false);
        }
        $add('c_justificacion', 'C', $f['C']['parrafos'][0], $f['C']['parrafos'][1], true);
        $cab = $f['D']['tablas'][0][0];
        for ($i = 1; $i <= self::FILAS_D; $i++) {
            $add('d' . $i . '_estrategia', 'D', $cab[0], '', false);
            $add('d' . $i . '_condiciones', 'D', $cab[1], $f['D']['tablas'][0][1][1], true);
            $add('d' . $i . '_pertinencia', 'D', $cab[2], '', true);
        }
        foreach (self::D_APORTE as $i => $id) {
            $add($id, 'D', $f['D']['tablas'][1][0][$i], '', true);
        }
        $cab = $f['E']['tablas'][0][0];
        foreach (self::CRITERIOS as $k) {
            $add('e_' . $k . '_evidencia', 'E', $cab[1], '', true);
            $add('e_' . $k . '_instrumento', 'E', $cab[2], $f['E']['tablas'][0][1][2], false);
            $add('e_' . $k . '_momento', 'E', $cab[3], $f['E']['tablas'][0][1][3], false);
        }
        foreach (self::E as $i => $id) {
            $add($id, 'E', $f['E']['tablas'][1][$i + 1][0], $f['E']['tablas'][1][$i + 1][1], true);
        }
        foreach (self::F as $i => $id) {
            $add($id, 'F', $f['F']['tablas'][0][$i + 1][0], $f['F']['tablas'][0][$i + 1][1], true);
        }
        foreach (array_keys(nucleo_proyecto_doc::RUBRICA) as $c) {
            $add('g' . $c, 'G', $f['G']['tablas'][0][$c][0], '', false);
            $add('g' . $c . '_com', 'G', $f['G']['tablas'][0][0][5], '', false);
        }
        $add('g_archivo', 'G', $f['G']['tablas'][1][0][0], $f['G']['tablas'][1][0][1], false);
        return $campos;
    }

    /**
     * Normaliza lo que llega del formulario. Funcion pura.
     *
     * @param array $raw
     * @return array
     */
    public static function clean(array $raw): array {
        $salida = [];
        foreach (self::fields() as $id => $c) {
            $v = $raw[$id] ?? '';
            if (preg_match('/^g\d$/', $id)) {
                $v = (int) $v;
                $salida[$id] = $v >= 1 && $v <= 4 ? $v : 0;
            } else if (preg_match('/^c\d_momento$/', $id)) {
                $salida[$id] = is_string($v) && isset(self::MOMENTOS[$v]) ? $v : '';
            } else {
                $salida[$id] = \core_text::substr(trim((string) $v), 0, $c['parrafo'] ? self::LARGO_PARRAFO : self::LARGO_TEXTO);
            }
        }
        return $salida;
    }

    /**
     * Datos iniciales del formulario: los de su curso de aplicacion, desde la ficha de perfil (documento 4.2, «El formulario
     * trae los datos de su curso de aplicación desde su ficha de perfil; confírmelos o actualícelos»). Funcion pura.
     *
     * @param array $perfil
     * @return array
     */
    public static function prefill(array $perfil): array {
        $datos = self::clean([]);
        foreach (self::MOMENTOS_FILA as $i => $m) {
            $datos['c' . $i . '_momento'] = $m;
        }
        $esp = trim((string) ($perfil['p3_especialidad'] ?? ''));
        $sector = nucleo_perfil::answer_text($perfil, 'p3');
        $mod = nucleo_perfil::answer_text($perfil, 'p11_modalidad') ?: nucleo_perfil::answer_text($perfil, 'p5');
        $horas = (int) ($perfil['p11_horas'] ?? 0);
        $n = (int) ($perfil['p11_participantes'] ?? 0);
        $rasgos = nucleo_perfil::answer_text($perfil, 'p7');
        $datos['a_curso'] = trim((string) ($perfil['p11_curso'] ?? ''));
        $datos['a_especialidad'] = trim($esp . ($esp !== '' && $sector !== '' ? '; ' : '') . ($sector !== '' ? 'sector '
            . mb_strtolower($sector) : ''));
        $datos['a_modalidad'] = trim($mod . ($horas > 0 ? '; ' . $horas . ' horas en total' : ''), '; ');
        $datos['a_grupo'] = trim(($n > 0 ? $n . ' personas' : '') . ($rasgos !== '' ? ($n > 0 ? '; ' : '') . $rasgos : ''));
        return $datos;
    }

    /**
     * Campos de cada criterio de la rubrica, para la regla 2 de la pauta (documento 4.3, seccion 3): si falta el componente,
     * el criterio queda en el nivel inicial. El criterio 5 es la parte de evaluacion del componente E y el 6, su realimentacion.
     *
     * @return array criterio => ids de campos.
     */
    public static function criterion_fields(): array {
        $por = [];
        foreach (self::fields() as $id => $c) {
            $por[$c['comp']][] = $id;
        }
        $e5 = array_values(array_filter($por['E'], static function($id) {
            return $id !== 'e_realimentacion';
        }));
        $c = array_values(array_filter($por['C'], static function($id) {
            return !preg_match('/_momento$/', $id);
        }));
        return [1 => $por['A'], 2 => $por['B'], 3 => $c, 4 => $por['D'], 5 => $e5, 6 => ['e_realimentacion'], 7 => $por['F']];
    }

    /**
     * Criterios cuyo componente esta vacio en el formulario. Funcion pura.
     *
     * @param array $datos
     * @return int[]
     */
    public static function missing_components(array $datos): array {
        $faltan = [];
        foreach (self::criterion_fields() as $c => $ids) {
            $vacio = true;
            foreach ($ids as $id) {
                if (trim((string) ($datos[$id] ?? '')) !== '') {
                    $vacio = false;
                    break;
                }
            }
            if ($vacio) {
                $faltan[] = $c;
            }
        }
        return $faltan;
    }

    /**
     * Lo que impide enviar: la autoevaluacion completa (componente G, un nivel por criterio). Funcion pura.
     *
     * @param array $datos
     * @return string[] ids de los campos que faltan.
     */
    public static function submit_issues(array $datos): array {
        $faltan = [];
        foreach (array_keys(nucleo_proyecto_doc::RUBRICA) as $c) {
            if ((int) ($datos['g' . $c] ?? 0) < 1) {
                $faltan[] = 'g' . $c;
            }
        }
        return $faltan;
    }

    /**
     * Palabras del formulario (sin la autoevaluacion), para la extension orientadora. Funcion pura.
     *
     * @param array $datos
     * @return int
     */
    public static function word_count(array $datos): int {
        $n = 0;
        foreach (self::fields() as $id => $c) {
            if ($c['comp'] !== 'G' && !preg_match('/_momento$/', $id)) {
                $n += str_word_count((string) ($datos[$id] ?? ''), 0, 'áéíóúüñÁÉÍÓÚÜÑ0123456789');
            }
        }
        return $n;
    }

    /**
     * El formulario en texto para el asistente (sin la autoevaluacion, que va aparte). Funcion pura.
     *
     * @param array $datos
     * @return string
     */
    public static function to_text(array $datos): string {
        $f = nucleo_proyecto_doc::FORMULARIO['componentes'];
        $campos = self::fields();
        $v = static function(string $id) use ($datos): string {
            $x = trim((string) ($datos[$id] ?? ''));
            return $x !== '' ? $x : '(sin respuesta)';
        };
        $lineas = [];
        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $comp) {
            $lineas[] = $comp . '. ' . mb_strtoupper($f[$comp]['titulo']);
            foreach ($campos as $id => $c) {
                if ($c['comp'] !== $comp || preg_match('/^(c\d|d\d|e_[a-d])_/', $id)) {
                    continue;
                }
                if ($id === 'b_crit_a') {
                    $lineas[] = 'Criterios de evaluación:';
                }
                if (preg_match('/^b_crit_([a-d])$/', $id, $m)) {
                    if ($m[1] === 'd' && trim((string) ($datos[$id] ?? '')) === '') {
                        continue;
                    }
                    $lineas[] = '  ' . $m[1] . ') ' . $v($id);
                    continue;
                }
                $lineas[] = '- ' . $c['label'] . ': ' . $v($id);
            }
            if ($comp === 'C') {
                $lineas[] = 'Secuencia (momento | actividad | recursos | tiempo | criterio que practica):';
                for ($i = 1; $i <= self::FILAS_C; $i++) {
                    $vacia = true;
                    foreach (['actividad', 'recursos', 'tiempo', 'criterio'] as $k) {
                        $vacia = $vacia && trim((string) ($datos['c' . $i . '_' . $k] ?? '')) === '';
                    }
                    if (!$vacia) {
                        $lineas[] = '  ' . (self::MOMENTOS[$datos['c' . $i . '_momento'] ?? ''] ?? '(sin momento)') . ' | '
                            . $v('c' . $i . '_actividad') . ' | ' . $v('c' . $i . '_recursos') . ' | ' . $v('c' . $i . '_tiempo') . ' | '
                            . $v('c' . $i . '_criterio');
                    }
                }
            }
            if ($comp === 'D') {
                $lineas[] = 'Estrategias (estrategia | condiciones de aplicación verificadas | pertinencia):';
                for ($i = 1; $i <= self::FILAS_D; $i++) {
                    if (trim((string) ($datos['d' . $i . '_estrategia'] ?? '')) !== '' || $i === 1) {
                        $lineas[] = '  ' . $v('d' . $i . '_estrategia') . ' | ' . $v('d' . $i . '_condiciones') . ' | '
                            . $v('d' . $i . '_pertinencia');
                    }
                }
            }
            if ($comp === 'E') {
                $lineas[] = 'Por criterio (evidencia | instrumento | momento):';
                foreach (self::CRITERIOS as $k) {
                    if ($k === 'd' && trim((string) ($datos['b_crit_d'] ?? '') . ($datos['e_d_evidencia'] ?? '')) === '') {
                        continue;
                    }
                    $lineas[] = '  ' . $k . ') ' . $v('e_' . $k . '_evidencia') . ' | ' . $v('e_' . $k . '_instrumento') . ' | '
                        . $v('e_' . $k . '_momento');
                }
            }
            $lineas[] = '';
        }
        return trim(implode("\n", $lineas));
    }

    /**
     * La autoevaluacion en texto (componente G). Funcion pura.
     *
     * @param array $datos
     * @return string
     */
    public static function self_text(array $datos): string {
        $lineas = [];
        foreach (nucleo_proyecto_doc::RUBRICA as $c => $r) {
            $n = (int) ($datos['g' . $c] ?? 0);
            $com = trim((string) ($datos['g' . $c . '_com'] ?? ''));
            $lineas[] = '- ' . $c . '. ' . $r['nombre'] . ': ' . ($n ? nucleo_pdp::NIVELES_RUBRICA[$n] . ' (' . $n . ')' : '(sin marcar)')
                . ($com !== '' ? ' — «' . $com . '»' : '');
        }
        return implode("\n", $lineas);
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Evaluacion (documento 4.3)
    // ----------------------------------------------------------------------------------------------------------------------

    /**
     * Lee la evaluacion del asistente: {"criterios": {"1": {"nivel", "fortaleza", "aspecto", "porque", "accion", "vinculo"},
     * … "7": {…}}, "sintesis", "contraste", "cambios"}. Funcion pura.
     *
     * @param string|null $texto
     * @return array|null Null si falta un criterio o un nivel no es 1 a 4.
     */
    public static function parse_evaluation(?string $texto): ?array {
        $json = exante::decode_json($texto);
        if (!is_array($json) || !is_array($json['criterios'] ?? null)) {
            return null;
        }
        $txt = static function($v, int $largo = 1500): string {
            return \core_text::substr(trim((string) (is_scalar($v) ? $v : '')), 0, $largo);
        };
        $criterios = [];
        foreach (array_keys(nucleo_proyecto_doc::RUBRICA) as $c) {
            $x = $json['criterios'][(string) $c] ?? $json['criterios'][$c] ?? null;
            $nivel = is_array($x) && is_numeric($x['nivel'] ?? null) ? (int) $x['nivel'] : 0;
            if ($nivel < 1 || $nivel > 4 || (float) $x['nivel'] !== (float) $nivel) {
                return null;
            }
            $criterios[$c] = ['nivel' => $nivel, 'fortaleza' => $txt($x['fortaleza'] ?? ''), 'aspecto' => $txt($x['aspecto'] ?? ''),
                'porque' => $txt($x['porque'] ?? ''), 'accion' => $txt($x['accion'] ?? ''), 'vinculo' => $txt($x['vinculo'] ?? '', 300)];
        }
        return ['criterios' => $criterios, 'sintesis' => $txt($json['sintesis'] ?? '', 2000),
            'contraste' => $txt($json['contraste'] ?? '', 2500), 'cambios' => $txt($json['cambios'] ?? '', 2500)];
    }

    /**
     * Regla 2 de la pauta: el criterio de un componente que falta queda en el nivel inicial (aunque el asistente haya
     * asignado otro), con la realimentacion que lo senala. Funcion pura.
     *
     * @param array $eval De parse_evaluation().
     * @param array $datos Formulario.
     * @return array La evaluacion con 'forzado' => true en esos criterios.
     */
    public static function apply_rules(array $eval, array $datos): array {
        foreach (self::missing_components($datos) as $c) {
            $comp = nucleo_proyecto_doc::RUBRICA[$c]['componente'];
            $parte = $c === 5 ? 'la evaluación (evidencias, instrumentos y momentos)' : ($c === 6 ? 'la realimentación' : 'el componente');
            $eval['criterios'][$c] = ['nivel' => 1, 'fortaleza' => '—',
                'aspecto' => 'Falta ' . $parte . ' ' . $comp . ' en el formulario.',
                'porque' => 'Sin ese componente no hay evidencia para aplicar el criterio; por eso queda en el nivel inicial (pauta de aplicación, regla 2).',
                'accion' => 'Complete el componente ' . $comp . ' del formulario y entregue una versión revisada.',
                'vinculo' => '', 'forzado' => true];
        }
        return $eval;
    }

    /**
     * Puntaje (7 a 28): suma de los niveles. Funcion pura.
     *
     * @param array $eval
     * @return int
     */
    public static function total(array $eval): int {
        return array_sum(array_map(static function($x) {
            return (int) $x['nivel'];
        }, $eval['criterios']));
    }

    /**
     * Nivel de integracion del puntaje (BANDAS). Funcion pura.
     *
     * @param int $total
     * @return string
     */
    public static function band(int $total): string {
        foreach (self::BANDAS as $minimo => $nombre) {
            if ($total >= $minimo) {
                return $nombre;
            }
        }
        return end(self::BANDAS) ?: '';
    }

    /**
     * Diferencias entre la autoevaluacion y los niveles asignados; marca las que deciden si el criterio pasa al PDP (uno en
     * logrado o destacado y el otro en desarrollo o inicial). Funcion pura.
     *
     * @param array $eval
     * @param array $datos
     * @return array criterio => ['propio' => int, 'asignado' => int, 'pdp' => bool].
     */
    public static function contrast(array $eval, array $datos): array {
        $salida = [];
        foreach ($eval['criterios'] as $c => $x) {
            $propio = (int) ($datos['g' . $c] ?? 0);
            if ($propio && $propio !== (int) $x['nivel']) {
                $salida[$c] = ['propio' => $propio, 'asignado' => (int) $x['nivel'], 'pdp' => ($propio <= 2) !== ((int) $x['nivel'] <= 2)];
            }
        }
        return $salida;
    }

    /**
     * Criterios que cambiaron de nivel respecto de la version anterior. Funcion pura.
     *
     * @param array $anterior Evaluacion anterior.
     * @param array $eval
     * @return array criterio => ['antes' => int, 'ahora' => int].
     */
    public static function changes(array $anterior, array $eval): array {
        $salida = [];
        foreach ($eval['criterios'] as $c => $x) {
            $antes = (int) ($anterior['criterios'][$c]['nivel'] ?? 0);
            if ($antes && $antes !== (int) $x['nivel']) {
                $salida[$c] = ['antes' => $antes, 'ahora' => (int) $x['nivel']];
            }
        }
        return $salida;
    }

    /**
     * Brechas para el PDP (documento 4.3, seccion 4.3): un criterio inicial es brecha alta en sus dimensiones; en desarrollo,
     * media, o alta si la dimension es prioridad del diagnostico. Es preliminar: el PDP la recalcula con todas las fuentes.
     * Funcion pura.
     *
     * @param array $eval
     * @param string[] $prioridades Prioridades del diagnostico.
     * @return array lista de ['criterio' => int, 'nivel' => int, 'dimensiones' => [D => alta|media]].
     */
    public static function gaps(array $eval, array $prioridades): array {
        $salida = [];
        foreach ($eval['criterios'] as $c => $x) {
            $nivel = (int) $x['nivel'];
            if ($nivel > 2) {
                continue;
            }
            $dims = [];
            foreach (nucleo_proyecto_doc::RUBRICA[$c]['dimensiones'] as $d) {
                $dims[$d] = ($nivel === 1 || in_array($d, $prioridades, true)) ? nucleo_pdp::ALTA : nucleo_pdp::MEDIA;
            }
            $salida[] = ['criterio' => $c, 'nivel' => $nivel, 'dimensiones' => $dims];
        }
        return $salida;
    }

    /**
     * «Vinculo con el PDP» de un criterio (documento 4.3, cuadro 4.2): en logrado o destacado, la fortaleza que confirma el
     * nivel de sus dimensiones; bajo logrado, la brecha y su prioridad preliminar, mas la meta que sugiere el asistente.
     * Funcion pura.
     *
     * @param int $c
     * @param array $x Criterio evaluado.
     * @param string[] $prioridades
     * @return string
     */
    public static function link_text(int $c, array $x, array $prioridades): string {
        $dims = nucleo_proyecto_doc::RUBRICA[$c]['dimensiones'];
        $lista = count($dims) > 1 ? implode(', ', array_slice($dims, 0, -1)) . ' y ' . end($dims) : $dims[0];
        if ((int) $x['nivel'] >= 3) {
            return 'Fortaleza: confirma el nivel de ' . $lista . '.';
        }
        $prio = self::gaps(['criterios' => [$c => $x]], $prioridades)[0]['dimensiones'];
        $partes = [];
        foreach (array_unique($prio) as $p) {
            $ds = array_keys(array_filter($prio, static function($v) use ($p) {
                return $v === $p;
            }));
            $partes[] = implode(' y ', $ds) . ', prioridad ' . $p;
        }
        $sugerida = trim((string) ($x['vinculo'] ?? ''), " .\t\n");
        return 'Brecha en ' . implode('; ', $partes) . ($sugerida !== '' ? ': ' . $sugerida : '') . '.';
    }

    /**
     * La pagina de realimentacion (documento 4.3, seccion 4): sintesis con puntaje y nivel de integracion, realimentacion por
     * criterio en el formato estandar, cambios de una version revisada, contraste con la autoevaluacion, brechas para el PDP y
     * siguiente paso. Lo calculado lo pone el codigo; los textos, el asistente. Funcion pura.
     *
     * @param array $eval Evaluacion (tras apply_rules()).
     * @param array $datos Formulario.
     * @param int $version
     * @param array|null $anterior Evaluacion de la version anterior (en la revisada).
     * @param string[] $prioridades Prioridades del diagnostico.
     * @return string HTML.
     */
    public static function feedback_html(array $eval, array $datos, int $version, ?array $anterior, array $prioridades): string {
        $h = static function(string $t): string {
            return htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        };
        $niv = nucleo_pdp::NIVELES_RUBRICA;
        $rub = nucleo_proyecto_doc::RUBRICA;
        $total = self::total($eval);
        $html = '<h2>Síntesis</h2><table><thead><tr><th>Criterio</th><th>Puntos</th><th>Nivel</th><th>Dimensión</th></tr></thead><tbody>';
        foreach ($eval['criterios'] as $c => $x) {
            $html .= '<tr><td>' . $c . '. ' . $h($rub[$c]['nombre']) . '</td><td>' . (int) $x['nivel'] . '</td><td>' . $niv[(int) $x['nivel']]
                . '</td><td>' . implode(', ', $rub[$c]['dimensiones']) . '</td></tr>';
        }
        $html .= '<tr><td><strong>Total</strong></td><td><strong>' . $total . '</strong></td><td colspan="2"><strong>' . $h(self::band($total))
            . '</strong></td></tr></tbody></table>';
        if (trim($eval['sintesis']) !== '') {
            $html .= '<p>' . nl2br($h($eval['sintesis'])) . '</p>';
        }

        $html .= '<h2>Realimentación por criterio</h2>';
        foreach ($eval['criterios'] as $c => $x) {
            $html .= '<h3>' . $c . '. ' . $h($rub[$c]['nombre']) . ' · ' . $niv[(int) $x['nivel']] . ' (' . (int) $x['nivel'] . ')</h3><table><tbody>';
            foreach (['fortaleza' => 'Fortaleza observada', 'aspecto' => 'Aspecto a mejorar', 'porque' => 'Por qué importa',
                    'accion' => 'Acción sugerida'] as $k => $rotulo) {
                $html .= '<tr><th>' . $rotulo . '</th><td>' . nl2br($h(trim($x[$k]) !== '' ? $x[$k] : '—')) . '</td></tr>';
            }
            $html .= '<tr><th>Vínculo con el PDP</th><td>' . $h(self::link_text($c, $x, $prioridades)) . '</td></tr></tbody></table>';
        }

        if ($anterior) {
            $cambios = self::changes($anterior, $eval);
            $html .= '<h2>Cambios respecto de la primera entrega</h2>';
            if ($cambios) {
                $html .= '<table><thead><tr><th>Criterio</th><th>Primera entrega</th><th>Versión revisada</th></tr></thead><tbody>';
                foreach ($cambios as $c => $x) {
                    $html .= '<tr><td>' . $c . '. ' . $h($rub[$c]['nombre']) . '</td><td>' . $niv[$x['antes']] . '</td><td>' . $niv[$x['ahora']]
                        . '</td></tr>';
                }
                $html .= '</tbody></table>';
            } else {
                $html .= '<p>Ningún criterio cambió de nivel.</p>';
            }
            if (trim($eval['cambios']) !== '') {
                $html .= '<p>' . nl2br($h($eval['cambios'])) . '</p>';
            }
        }

        $contraste = self::contrast($eval, $datos);
        $html .= '<h2>Contraste con su autoevaluación</h2>';
        if ($contraste) {
            $html .= '<table><thead><tr><th>Criterio</th><th>Su autoevaluación</th><th>Nivel asignado</th><th>¿Cambia el paso al PDP?</th></tr>'
                . '</thead><tbody>';
            foreach ($contraste as $c => $x) {
                $html .= '<tr><td>' . $c . '. ' . $h($rub[$c]['nombre']) . '</td><td>' . $niv[$x['propio']] . '</td><td>' . $niv[$x['asignado']]
                    . '</td><td>' . ($x['pdp'] ? 'Sí' : 'No') . '</td></tr>';
            }
            $html .= '</tbody></table>';
            if (trim($eval['contraste']) !== '') {
                $html .= '<p>' . nl2br($h($eval['contraste'])) . '</p>';
            }
        } else {
            $html .= '<p>Su autoevaluación coincide con los niveles asignados en los siete criterios.</p>';
        }

        $brechas = self::gaps($eval, $prioridades);
        $html .= '<h2>Brechas para su plan de desarrollo profesional</h2>';
        if ($brechas) {
            $html .= '<ul>';
            foreach ($brechas as $b) {
                $partes = [];
                foreach ($b['dimensiones'] as $d => $p) {
                    $partes[] = $d . '. ' . (nucleo_instrumento::DIMENSIONES[$d] ?? '') . ' — prioridad ' . $p;
                }
                $html .= '<li><strong>' . $h(implode('; ', $partes)) . '</strong> (criterio ' . $b['criterio'] . ', '
                    . mb_strtolower($niv[$b['nivel']]) . ')</li>';
            }
            $html .= '</ul><p>La prioridad es preliminar: el PDP la recalcula con todas las fuentes (diagnóstico, quizzes y proyecto).</p>';
        } else {
            $html .= '<p>Ningún criterio quedó bajo el nivel logrado: el proyecto no agrega brechas a su PDP.</p>';
        }

        $iniciales = array_keys(array_filter($eval['criterios'], static function($x) {
            return (int) $x['nivel'] === 1;
        }));
        $html .= '<h2>Siguiente paso</h2>';
        if ($iniciales && $version < self::MAX_VERSIONES) {
            $html .= '<p>' . (count($iniciales) > 1 ? 'Los criterios ' . implode(' y ', $iniciales) . ' quedaron' : 'El criterio '
                . $iniciales[0] . ' quedó') . ' en el nivel inicial: le recomendamos entregar una versión revisada, que vuelve a recibir '
                . 'realimentación. Luego continúe con su plan de desarrollo profesional.</p>';
        } else {
            $html .= '<p>' . ($iniciales ? '' : 'Ningún criterio quedó en el nivel inicial. ') . 'Puede continuar con su plan de desarrollo '
                . 'profesional (pestaña 5), donde estas brechas se integran con su diagnóstico y sus resultados en los quizzes.'
                . ($version < self::MAX_VERSIONES ? ' Si lo desea, entregue antes una versión revisada.' : '') . '</p>';
        }
        return $html;
    }

    // ----------------------------------------------------------------------------------------------------------------------
    // Base de datos y archivos
    // ----------------------------------------------------------------------------------------------------------------------

    /** @var string Area de la File API del archivo complementario (itemid = id de la version). */
    const FILEAREA = 'nucleo_proyecto';

    /**
     * Versiones del proyecto de la persona, de la primera a la ultima.
     *
     * @param int $userid
     * @param int $courseid
     * @return \stdClass[] Con ->data (formulario) y ->evaldata (evaluacion).
     */
    public static function versions(int $userid, int $courseid): array {
        global $DB;
        $filas = array_values($DB->get_records('local_chatbot_nucleo_proyecto', ['userid' => $userid, 'courseid' => $courseid], 'version'));
        foreach ($filas as $f) {
            $f->data = (array) json_decode((string) $f->datos, true);
            $f->evaldata = (array) json_decode((string) $f->evaluacion, true);
        }
        return $filas;
    }

    /**
     * Guarda el borrador de la version vigente (la crea si no hay ninguna). No toca una version enviada.
     *
     * @param int $userid
     * @param int $courseid
     * @param array $datos
     * @return \stdClass|null La version, o null si la ultima ya se envio.
     */
    public static function save(int $userid, int $courseid, array $datos): ?\stdClass {
        global $DB;
        $vs = self::versions($userid, $courseid);
        $ultima = $vs ? end($vs) : null;
        if ($ultima && $ultima->estado !== nucleo::BORRADOR) {
            return null;
        }
        $json = json_encode($datos, JSON_UNESCAPED_UNICODE);
        if ($ultima) {
            $DB->update_record('local_chatbot_nucleo_proyecto', (object) ['id' => $ultima->id, 'datos' => $json, 'timemodified' => time()]);
            return $DB->get_record('local_chatbot_nucleo_proyecto', ['id' => $ultima->id]);
        }
        $id = $DB->insert_record('local_chatbot_nucleo_proyecto', (object) ['userid' => $userid, 'courseid' => $courseid, 'version' => 1,
            'datos' => $json, 'estado' => nucleo::BORRADOR, 'timecreated' => time(), 'timemodified' => time()]);
        return $DB->get_record('local_chatbot_nucleo_proyecto', ['id' => $id]);
    }

    /**
     * Envia la version vigente y pide su realimentacion.
     *
     * @param int $userid
     * @param int $courseid
     * @param int $perfilversion
     * @return \stdClass|null La version enviada, o null si no habia borrador o falta la autoevaluacion.
     */
    public static function submit(int $userid, int $courseid, int $perfilversion): ?\stdClass {
        global $DB;
        $vs = self::versions($userid, $courseid);
        $ultima = $vs ? end($vs) : null;
        if (!$ultima || $ultima->estado !== nucleo::BORRADOR || self::submit_issues($ultima->data)) {
            return null;
        }
        $DB->update_record('local_chatbot_nucleo_proyecto', (object) ['id' => $ultima->id, 'estado' => nucleo::ENVIADO,
            'perfilversion' => $perfilversion, 'timesubmitted' => time(), 'timemodified' => time()]);
        nucleo_asistente::request($userid, $courseid, 'proyecto', (int) $ultima->id);
        return $DB->get_record('local_chatbot_nucleo_proyecto', ['id' => $ultima->id]);
    }

    /**
     * Abre la version revisada (una sola): copia el formulario y el archivo de la anterior. No se abre con el PDP validado.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool
     */
    public static function revise(int $userid, int $courseid): bool {
        global $DB;
        $vs = self::versions($userid, $courseid);
        $ultima = $vs ? end($vs) : null;
        if (!$ultima || $ultima->estado !== nucleo::EVALUADO || (int) $ultima->version >= self::MAX_VERSIONES
                || $DB->record_exists('local_chatbot_nucleo_pdp', ['userid' => $userid, 'courseid' => $courseid,
                    'estado' => nucleo::VALIDADO])) {
            return false;
        }
        $id = $DB->insert_record('local_chatbot_nucleo_proyecto', (object) ['userid' => $userid, 'courseid' => $courseid,
            'version' => (int) $ultima->version + 1, 'datos' => $ultima->datos, 'estado' => nucleo::BORRADOR, 'timecreated' => time(),
            'timemodified' => time()]);
        $fs = get_file_storage();
        $ctx = \context_system::instance()->id;
        foreach ($fs->get_area_files($ctx, 'local_chatbot', self::FILEAREA, $ultima->id, 'id', false) as $f) {
            $fs->create_file_from_storedfile(['itemid' => $id], $f);
        }
        return true;
    }

    /**
     * Guarda la evaluacion de una version (la llama nucleo_asistente al recibir la del asistente).
     *
     * @param int $id
     * @param array $eval
     * @return void
     */
    public static function save_evaluation(int $id, array $eval): void {
        global $DB;
        $total = self::total($eval);
        $DB->update_record('local_chatbot_nucleo_proyecto', (object) ['id' => $id, 'estado' => nucleo::EVALUADO,
            'evaluacion' => json_encode($eval, JSON_UNESCAPED_UNICODE), 'total' => $total, 'banda' => self::band($total),
            'timemodified' => time()]);
    }

    /**
     * El archivo complementario de una version, o null.
     *
     * @param int $id
     * @return \stored_file|null
     */
    public static function file(int $id): ?\stored_file {
        $files = get_file_storage()->get_area_files(\context_system::instance()->id, 'local_chatbot', self::FILEAREA, $id, 'id', false);
        return $files ? reset($files) : null;
    }

    /**
     * Guarda (o reemplaza) el archivo complementario: PDF, Word, Excel o imagen, hasta 10 MB.
     *
     * @param int $id Version.
     * @param string $tmp
     * @param string $nombre
     * @param string $mime
     * @return bool
     */
    public static function save_file(int $id, string $tmp, string $nombre, string $mime): bool {
        if (!is_file($tmp) || filesize($tmp) > centro_recursos::REF_MAX_BYTES || centro_recursos::reference_kind($mime, $nombre) === null) {
            return false;
        }
        self::delete_file($id);
        get_file_storage()->create_file_from_pathname(['contextid' => \context_system::instance()->id, 'component' => 'local_chatbot',
            'filearea' => self::FILEAREA, 'itemid' => $id, 'filepath' => '/', 'filename' => clean_param($nombre, PARAM_FILE) ?: 'archivo'],
            $tmp);
        return true;
    }

    /**
     * Quita el archivo complementario de una version.
     *
     * @param int $id
     * @return void
     */
    public static function delete_file(int $id): void {
        get_file_storage()->delete_area_files(\context_system::instance()->id, 'local_chatbot', self::FILEAREA, $id);
    }

    /**
     * El archivo complementario como partes del pedido al asistente (regla 2: se evalua el formulario y el archivo). PDF e
     * imagen van tal cual; Word y Excel, como texto seudonimizado.
     *
     * @param int $id
     * @param string $descripcion Lo que la persona dice que contiene.
     * @return array
     */
    public static function file_parts(int $id, string $descripcion): array {
        $f = self::file($id);
        if (!$f) {
            return [];
        }
        $tipo = centro_recursos::reference_kind((string) $f->get_mimetype(), (string) $f->get_filename());
        $aviso = guardrails::attachment_notice() . "\nArchivo complementario del proyecto: " . $f->get_filename()
            . (trim($descripcion) !== '' ? ' (según la persona: ' . trim($descripcion) . ')' : '') . '.';
        if ($tipo === 'pdf' || $tipo === 'imagen') {
            return [['text' => $aviso], ['inlineData' => ['mimeType' => (string) $f->get_mimetype(),
                'data' => base64_encode($f->get_content())]]];
        }
        $tmp = $f->copy_content_to_temp();
        $txt = null;
        if ($tmp) {
            $txt = $tipo === 'xlsx' ? recurso_export::xlsx_text($tmp) : exante::docx_text($tmp);
            @unlink($tmp);
        }
        return $txt !== null && trim($txt) !== '' ? [['text' => $aviso . "\n" . guardrails::isolate_user_content(
            \core_text::substr(pseudonymizer::scrub($txt), 0, 45000))]] : [];
    }
}
