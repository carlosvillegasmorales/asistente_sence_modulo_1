<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 0: textos de las pestanas (producto 0.10), redactados por TI y pendientes de aprobacion de Interfases (plan, D-5).
 * Fuente: docs/modulo0/Textos_pestanas_0.10_borrador.md (cada texto cita ahi las secciones que lo exigen).
 *
 * Bloques: ['h' => subtitulo], ['p' => parrafo], ['li' => [..]], ['ol' => [..]] o ['tabla' => [[encabezados], [fila]..]].
 * Marcadores: {m0institucion}, {m0correo}, {m0correoequipo}, {m0vigente}, {version} y {expira} (plazo del archivo
 * exportado, que fija Moodle). Los tiempos estimados que los documentos no fijan (todos salvo la ficha ex ante) se omiten.
 */
class m0_textos_010 {

    /** @var string Version de los textos informativos (los aceptables llevan la suya). */
    const VERSION = 'v1.0';

    /** @var array Consentimiento informado del estudio (0.4 §2), mismo formato que m0_textos::definitions(). */
    const ESTUDIO = [
        'titulo' => 'Consentimiento informado del estudio',
        'version' => 'v1.0',
        'bloques' => [
            ['p' => 'Versión {version} · Vigente desde {m0vigente}'],
            ['p' => 'Antes de comenzar, le informamos en qué consiste el estudio y cómo se usan sus datos.'],
            ['h' => 'Responsable', 'li' => ['{m0institucion} es responsable del tratamiento de sus datos.',
                'Contacto del equipo del estudio: {m0correoequipo}.']],
            ['h' => 'Propósito del estudio', 'li' => [
                'Evaluar la calidad de una plataforma de apoyo a la formación por competencias, para mejorarla.',
                'Para eso, el estudio compara cómo diseñan, implementan y evalúan sus cursos dos grupos de personas facilitadoras, '
                    . 'en las 10 tendencias de la formación por competencias.']],
            ['h' => 'Qué le pedimos y cuánto tiempo toma', 'li' => [
                'Ficha de perfil: su contexto de trabajo y un curso de referencia.',
                'Ficha de línea base, sobre su último curso implementado: 12 minutos.',
                'Luego, las actividades del recorrido de su grupo, que se le indicarán en este curso o en el estudio.',
                'No necesita dictar un curso durante el estudio.']],
            ['h' => 'Participación voluntaria y retiro', 'li' => [
                'Su participación es voluntaria y no tiene consecuencias administrativas, laborales ni certificadoras.',
                'Puede retirar esta aceptación en cualquier momento, desde su perfil, en «Privacidad y políticas» > «Mis '
                    . 'consentimientos».',
                'Si se retira, desde ese momento no se registran nuevos datos suyos. Las fichas que ya envió se usan en los '
                    . 'momentos del estudio que alcanzó a completar, salvo que solicite eliminar sus datos.']],
            ['h' => 'Uso de sus datos', 'li' => [
                'Sus respuestas a las fichas de este estudio se usan solo para el estudio.',
                'Sus respuestas se registran con un código seudónimo. Quien las valora no recibe su nombre, su organismo ejecutor '
                    . 'ni otros datos que lo identifiquen.',
                'Los resultados se informan solo de forma agregada.',
                'Sus respuestas y sus valoraciones no se usan para evaluar ni sancionar a las personas, ni para tomar decisiones '
                    . 'sobre usted. No se comparten con organismos ejecutores, empleadores u otras instituciones.']],
            ['h' => 'Resguardo y plazo de conservación', 'li' => [
                'El acceso a sus datos está restringido según el rol de cada persona del equipo.',
                'Los datos del estudio se conservan con su código hasta 90 días después del cierre del piloto. Ese plazo permite '
                    . 'terminar el informe del estudio.',
                'Cumplido ese plazo, se rompe el vínculo entre su código y su cuenta: los datos quedan anonimizados. En ese mismo '
                    . 'momento se eliminan las cuentas que se usaron solo para este estudio.',
                'Si retira su aceptación o elimina sus datos después del cierre del piloto, los resultados agregados ya calculados, '
                    . 'que no lo identifican, no se modifican.',
                'Los detalles están en la página «Sus datos: cómo gestionarlos».']],
            ['h' => 'Lo que le pedimos', 'li' => [
                'No incluya en sus respuestas nombres ni datos personales de las personas participantes de sus cursos.']],
        ],
        'casilla' => 'Acepto participar en el estudio y que mis respuestas se usen en las condiciones descritas.',
        'pie' => 'Esta aceptación es necesaria para participar: sin ella no se registran datos ni se habilitan las demás actividades.',
    ];

    /** @var array Presentacion del estudio (0.1 §4.1 paso 1): igual para ambos grupos; no dice que grupo usa la plataforma. */
    const PRESENTACION = [
        ['h' => 'Bienvenida y bienvenido al estudio'],
        ['p' => 'Este curso es parte de un estudio sobre la calidad de una plataforma de apoyo a la formación por competencias. Sus '
            . 'resultados sirven para mejorar esa plataforma.'],
        ['h' => 'Qué se compara'],
        ['li' => ['El estudio compara cómo diseñan, implementan y evalúan sus cursos dos grupos de personas facilitadoras.',
            'La comparación se hace en las 10 tendencias de la formación por competencias, con la misma escala y las mismas reglas '
                . 'para todas las personas.',
            'Cada grupo sigue un recorrido distinto durante el mismo período. Ambos grupos son igualmente necesarios para el estudio.',
            'No se evalúa a las personas: se comparan resultados de grupo.']],
        ['h' => 'Qué le pedimos'],
        ['p' => 'Todas las personas comienzan igual:'],
        ['ol' => ['Leer y aceptar el consentimiento informado del estudio y el texto que corresponde a su grupo.',
            'Responder la ficha de perfil: su contexto de trabajo y un curso de referencia.',
            'Responder la ficha de línea base (pestaña 2): cómo planificó y diseñó su último curso implementado. Tiempo estimado: '
                . '12 minutos.']],
        ['p' => 'Después, cada grupo continúa con las actividades de su recorrido. Se habilitan en este curso o el equipo del estudio '
            . 'se las indicará. Usted no necesita dictar un curso durante el estudio: las actividades se refieren a cursos que ya '
            . 'implementó o que dicta habitualmente.'],
        ['h' => 'Cómo funcionan las fichas'],
        ['li' => ['No hay respuestas correctas ni incorrectas. Se busca registrar cómo trabajó usted.',
            'Puede guardar un borrador y retomarlo cuando quiera.',
            'El envío es definitivo. Solo se reabre si la verificación detecta que falta información, y en ese caso solo en los '
                . 'campos señalados.',
            'Las fichas no se califican y no reciben comentarios sobre su práctica.']],
        ['h' => 'Cómo se resguardan sus datos'],
        ['li' => ['Sus respuestas se registran con un código seudónimo. Quien valora las fichas no ve su nombre, su organismo '
                . 'ejecutor ni su grupo.',
            'Un asistente de inteligencia artificial apoya la verificación y la valoración de las fichas. El texto que acepta a '
                . 'continuación explica cómo.',
            'Los resultados se informan solo de forma agregada. No se usan para evaluar ni sancionar a las personas, y no se '
                . 'comparten con organismos ejecutores, empleadores u otras instituciones.',
            'A los 90 días del cierre del piloto, los datos del estudio se anonimizan.',
            'Puede retirarse cuando quiera. La página «Sus datos: cómo gestionarlos» explica cómo hacerlo y qué ocurre con sus datos.']],
        ['p' => 'Si tiene dudas sobre el estudio, escriba a {m0correoequipo}.'],
    ];

    /**
     * «Sus datos: como gestionarlos» de cada grupo (3.3 §5.1).
     *
     * @param string $grupo
     * @return array Bloques.
     */
    public static function your_data(string $grupo): array {
        $prueba = $grupo === m0::PRUEBA;
        $comun = [
            ['p' => 'Usted puede gestionar sus datos por su cuenta, en cualquier momento, desde su perfil de Moodle. Todo ocurre de '
                . 'forma automática: no necesita escribir a nadie ni esperar que una persona apruebe su solicitud.'],
            ['h' => 'Cómo llegar'],
            ['ol' => ['Haga clic en su nombre o su foto, en la esquina superior derecha, y elija «Perfil».',
                'Baje hasta la sección «Privacidad y políticas».']],
            ['h' => 'Qué puede hacer'],
            ['tabla' => [
                ['Quiero…', 'Pasos desde «Privacidad y políticas»', 'Qué ocurre después'],
                ['Retirar mi aceptación', 'Entre a «Mis consentimientos», elija el texto y haga clic en «Retirar».', $prueba
                    ? 'Si retira la declaración de la plataforma: el asistente deja de procesar sus datos de inmediato. Los '
                        . 'contenidos de los módulos siguen visibles, pero el asistente no inicia ni continúa el trabajo con usted. '
                        . 'Si retira el consentimiento del estudio: no se registran nuevos datos suyos para el estudio, y lo que ya '
                        . 'envió se usa en los momentos que completó. El retiro queda registrado.'
                    : 'El asistente de IA deja de procesar sus datos de inmediato y no se registran nuevos datos suyos. Los '
                        . 'contenidos del curso siguen visibles. Las fichas que ya envió se conservan y se usan en los momentos que '
                        . 'completó. El retiro queda registrado.'],
                ['Descargar mis datos', 'Haga clic en «Exportar todos mis datos personales» y confirme.',
                    'La solicitud se aprueba sola. Una tarea automática reúne sus datos ' . ($prueba
                        ? 'de Moodle y del asistente (perfil, fichas, productos, aceptaciones y valoraciones)'
                        : '(perfil, fichas, aceptaciones y valoraciones)')
                    . ' en un archivo. Recibirá un aviso y lo descarga desde «Solicitudes de datos». El archivo queda disponible por '
                    . '{expira}.'],
                ['Eliminar mis datos', 'Haga clic en «Eliminar mi cuenta» y confirme.',
                    'La solicitud se aprueba sola. Una tarea automática elimina sus datos' . ($prueba ? ' de Moodle y del asistente'
                        : '') . ' y su cuenta: deja de tener acceso ' . ($prueba ? 'a la plataforma' : 'al curso') . '. Si lo hace '
                    . 'antes del cierre del piloto, sus datos quedan fuera del análisis. Las exportaciones del estudio generadas '
                    . 'después ya no la incluyen.'],
                ['Actualizar mi perfil', $prueba ? 'Edite su ficha de perfil: en la pestaña 1 de este curso o, una vez traspasado, en '
                    . 'el Módulo 1.' : 'Vaya a la pestaña 1 de este curso y edite su ficha de perfil.',
                    'Los cambios quedan registrados con su fecha. El estudio usa la versión que envió al ingresar.'],
            ]],
            ['p' => 'Las fichas del estudio que ya envió son declaraciones fechadas: no se pueden editar, pero se pueden eliminar con '
                . 'sus datos.'],
            ['p' => 'Si escribe por correo a {m0correo} para alguno de estos trámites, recibirá una respuesta automática con estos '
                . 'mismos pasos.'],
            ['h' => 'Si hay una nueva versión del texto que aceptó'],
            ['p' => 'Se le pedirá aceptarla al ingresar. Mientras no la acepte, el asistente no procesa sus datos.'],
            ['h' => 'Cuánto tiempo se conservan sus datos'],
        ];
        $plazos = $prueba ? [
            'Sus datos se conservan mientras su cuenta esté activa.',
            'Se eliminan automáticamente a los 24 meses sin ingresos a la plataforma.',
            'Los datos del piloto se anonimizan a los 90 días de su cierre: se rompe el vínculo entre su código y su cuenta.',
        ] : [
            'Sus datos se conservan hasta 90 días después del cierre del piloto.',
            'Luego se anonimizan (se rompe el vínculo entre su código y su cuenta) y su cuenta se elimina.',
        ];
        $plazos = array_merge($plazos, [
            'Las exportaciones de datos del estudio excluyen a quienes retiraron su aceptación o eliminaron sus datos, y se borran '
                . 'solas a los 30 días.',
            'Las copias de respaldo de la plataforma se renuevan cada 30 días.',
            'La plataforma guarda durante 5 años la constancia de sus aceptaciones, retiros y solicitudes, sin el contenido eliminado.',
            'Si retira su aceptación o elimina sus datos después del cierre del piloto, los resultados agregados ya calculados, que '
                . 'no lo identifican, no se modifican.',
        ]);
        return array_merge([['h' => 'Sus datos: cómo gestionarlos']], $comun, [['li' => $plazos],
            ['p' => 'En el pie de todas las páginas está el enlace «Resumen de conservación de datos», con el detalle de la plataforma.']]);
    }

    /** @var array Ejemplo unico de descripcion concreta frente a una general, ajeno a las 10 tendencias (0.4 §1.4). */
    const COMO_DESCRIBIR = [
        ['h' => 'Cómo describir'],
        ['p' => 'Cuando un campo pida una descripción, indique qué se hizo en el curso, con quiénes y cómo. Un ejemplo sobre un tema '
            . 'que no forma parte de las fichas:'],
        ['li' => ['Descripción general: «Llevé el registro de asistencia.»',
            'Descripción concreta: «Al inicio de cada sesión pasé lista con la nómina del curso en una planilla impresa y anoté '
                . 'aparte a quienes llegaron más tarde.»']],
        ['p' => 'Una descripción breve basta si es concreta.'],
    ];

    /** @var array Guardar y enviar (fichas del estudio). */
    const ENVIO = [
        ['h' => 'Guardar y enviar'],
        ['li' => ['Puede guardar un borrador y retomarlo cuando quiera.',
            'Al enviar, confirmará que la información corresponde a su práctica en el curso indicado.',
            'El envío es definitivo: después, la ficha queda solo para consulta.',
            'Solo se reabre si la verificación detecta que falta información. En ese caso se abren únicamente los campos señalados, '
                . 'con el motivo.']],
    ];

    /**
     * Instruccion inicial de una ficha (0.4 §1.4).
     *
     * @param string $ficha
     * @param string $grupo
     * @return array Bloques.
     */
    public static function instructions(string $ficha, string $grupo): array {
        if ($ficha === m0_fichas::PERFIL) {
            $p11 = $grupo === m0::PRUEBA
                ? 'Indique un curso que dicta habitualmente, de preferencia el último que implementó. Es el curso que diseñará en el '
                    . 'Módulo 2. Al final de la ficha se le pregunta también su tiempo semanal disponible y, si quiere, qué espera '
                    . 'fortalecer.'
                : 'Indique su último curso implementado. Las demás fichas del estudio se refieren a ese mismo curso.';
            return array_merge([
                ['p' => 'Esta ficha registra su contexto de trabajo, las personas participantes con que trabaja, su trayectoria y un '
                    . 'curso de referencia.'],
                ['li' => ['No hay respuestas correctas ni incorrectas.',
                    'No incluya nombres ni datos personales de las personas participantes de sus cursos.']],
                ['h' => 'Su curso de referencia (pregunta 11)'],
                ['p' => $p11],
            ], self::COMO_DESCRIBIR, [
                ['h' => 'Guardar y enviar'],
                ['li' => ['Al enviar, se verifica que la información esté completa. Si falta algo en un campo, se le indicará cuál.',
                    'Puede actualizar su perfil cuando quiera. El estudio usa la versión que envía ahora, y cada cambio queda '
                        . 'registrado con su fecha.']],
            ]);
        }
        if ($ficha === m0_fichas::EXANTE) {
            return array_merge([
                ['p' => 'Esta ficha registra cómo planificó y diseñó su último curso implementado, antes de implementarlo. Tiempo '
                    . 'estimado: 12 minutos.'],
                ['li' => ['No hay respuestas correctas ni incorrectas: se busca registrar cómo trabajó en esa experiencia.',
                    'La ficha tiene seis secciones, una por página. Puede avanzar y volver.',
                    'Primero se le pregunta si ese curso es el mismo que indicó en su perfil. Si lo es, algunos datos aparecen '
                        . 'precargados: revíselos y confírmelos o corríjalos.',
                    'No incluya nombres ni datos personales de las personas participantes de sus cursos.']],
            ], self::COMO_DESCRIBIR, self::ENVIO);
        }
        if ($ficha === m0_fichas::DURANTE) {
            return array_merge([
                ['p' => 'Esta ficha registra cómo se implementó una experiencia de aprendizaje de su último curso implementado: la '
                    . 'que usted identifica al inicio de la ficha. Se responde en retrospectiva.'],
                ['li' => ['No hay respuestas correctas ni incorrectas. Responda según lo que realmente ocurrió.',
                    'La ficha tiene una página por sección. Puede avanzar y volver.',
                    'El plan formativo aparece precargado desde su ficha ex ante: revíselo y confírmelo o corríjalo.',
                    'No incluya nombres ni datos personales de las personas participantes de sus cursos.']],
            ], self::COMO_DESCRIBIR, self::ENVIO, [['li' => ['Al enviar esta ficha se habilita la ficha ex post.']]]);
        }
        return array_merge([
            ['p' => 'Esta ficha registra cómo cerró y evaluó el ciclo formativo de su último curso implementado, desde su experiencia '
                . 'como persona facilitadora.'],
            ['li' => ['No hay respuestas correctas ni incorrectas. Responda según lo que realmente ocurrió.',
                'Los datos de identificación aparecen precargados desde su ficha durante: revíselos y confírmelos o corríjalos.',
                'No incluya nombres ni datos personales de las personas participantes de sus cursos.']],
        ], self::COMO_DESCRIBIR, self::ENVIO, [['li' => ['Es la última ficha del estudio.']]]);
    }

    /** @var array Pagina de cierre de la participacion (grupo de control): sin realimentacion (0.1 §6.2). */
    const CIERRE = [
        ['h' => 'Gracias por su participación'],
        ['p' => 'Completó todas las fichas del estudio. No necesita hacer nada más.'],
        ['h' => 'Qué sigue'],
        ['li' => ['Sus respuestas se usan solo de forma agregada, junto con las de las demás personas participantes. Ningún '
                . 'resultado lo identifica.',
            'A los 90 días del cierre del piloto, los datos del estudio se anonimizan y su cuenta se elimina.',
            'Si retira su aceptación o elimina sus datos después del cierre del piloto, los resultados agregados ya calculados no se '
                . 'modifican.']],
        ['h' => 'Sus derechos'],
        ['p' => 'Desde su perfil, en «Privacidad y políticas», puede descargar una copia de sus datos, solicitar su eliminación o '
            . 'retirar su aceptación. Los pasos están en la página «Sus datos: cómo gestionarlos».'],
        ['p' => 'Si tiene dudas sobre el estudio, escriba a {m0correoequipo}.'],
    ];

    /** @var string[] Motivos de devolucion: catalogo cerrado de la tarea 1 del prompt maestro (0.7), textuales. */
    const MOTIVOS = [
        'M1' => 'La descripción no indica qué se hizo en el curso.',
        'M2' => 'La descripción no corresponde a la opción marcada.',
        'M3' => 'La respuesta no es consistente con la respuesta del ítem [número].',
        'M4' => 'Falta la información que pide el campo.',
    ];

    /**
     * Texto de un motivo de devolucion; en M3, con el item relacionado si el asistente lo indico.
     *
     * @param string $motivo
     * @param string $relacionado Codigo del item relacionado ('' si no vino).
     * @return string
     */
    public static function reason(string $motivo, string $relacionado = ''): string {
        $texto = self::MOTIVOS[$motivo] ?? self::MOTIVOS['M4'];
        if ($motivo === 'M3') {
            $texto = str_replace('[número]', $relacionado !== '' ? $relacionado : 'relacionado', $texto);
        }
        return $texto;
    }

    /**
     * Bloques en HTML, con los marcadores reemplazados.
     *
     * @param array $bloques
     * @param array $valores Datos institucionales (m0_textos::values()) y 'expira'.
     * @return string
     */
    public static function html(array $bloques, array $valores): string {
        $f = static function(string $t) use ($valores): string {
            $t = m0_textos::fill($t, $valores);
            return s(strtr($t, ['{expira}' => (string) ($valores['expira'] ?? 'el plazo que fija la plataforma')]));
        };
        $html = '';
        foreach ($bloques as $b) {
            if (isset($b['h'])) {
                $html .= '<h5 class="h6 mt-3 mb-2">' . $f($b['h']) . '</h5>';
            }
            if (isset($b['p'])) {
                $html .= '<p>' . $f($b['p']) . '</p>';
            }
            foreach (['li' => 'ul', 'ol' => 'ol'] as $clave => $etiqueta) {
                if (isset($b[$clave])) {
                    $html .= '<' . $etiqueta . ' class="mb-2">';
                    foreach ($b[$clave] as $li) {
                        $html .= '<li>' . $f($li) . '</li>';
                    }
                    $html .= '</' . $etiqueta . '>';
                }
            }
            if (isset($b['tabla'])) {
                $filas = $b['tabla'];
                $html .= '<div class="table-responsive"><table class="table table-sm table-bordered small"><thead><tr>';
                foreach (array_shift($filas) as $th) {
                    $html .= '<th scope="col">' . $f($th) . '</th>';
                }
                $html .= '</tr></thead><tbody>';
                foreach ($filas as $fila) {
                    $html .= '<tr>';
                    foreach ($fila as $i => $td) {
                        $html .= $i === 0 ? '<th scope="row">' . $f($td) . '</th>' : '<td>' . $f($td) . '</td>';
                    }
                    $html .= '</tr>';
                }
                $html .= '</tbody></table></div>';
            }
        }
        return $html;
    }
}
