<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Interruptores de las mejoras de experiencia.
 *
 * Cada mejora visible se puede apagar desde la administracion del plugin sin desplegar nada.
 * Es la forma de retroceder si al cliente no le gusta una: bajar de version el codigo no sirve,
 * porque Moodle se niega a arrancar con la base por delante del codigo.
 *
 * Todas vienen encendidas salvo que se diga lo contrario en DEFAULTS.
 */
class ux {

    /** @var int[] Mejora => valor por defecto (1 encendida, 0 apagada). */
    const DEFAULTS = [
        'screencontext' => 1,   // El asistente sabe en que pantalla esta la persona (v1.11.0).
        'routebar' => 1,        // Barra de ruta con «Estas aqui» en cada pantalla (v1.12.2).
        'pdpguide' => 1,        // Guia del paso dentro del PDP (v1.11.0).
        'goalorder' => 1,       // Metas ordenadas, agrupadas y numeradas (v1.11.1-2).
        'gapchange' => 1,       // Cambio de la brecha por meta y aviso en la guia (v1.11.3).
        'supportfocus' => 1,    // El apoyo no se pierde: ancla, resalte y enlaces (v1.11.4).
        'supporthelp' => 1,     // Ayuda del Tutor y revision de borrador en el apoyo (v1.11.5, v1.12.0).
        'nextaction' => 1,      // «Tu proximo paso» unico y concreto (v1.13.0).
        'coursebar' => 1,       // Ruta y proximo paso dentro del curso de Moodle (v1.13.0).
        'modebyscreen' => 1,    // El widget abre en el modo que corresponde a la pantalla (v1.13.0).
        'resourcechips' => 1,   // Pildoras segun el recurso y aviso durante el quiz (v1.13.0).
        'feedback' => 1,        // Valoracion de cada respuesta (v1.13.0).
        'retry' => 1,           // Reintento ante fallas pasajeras del servicio (v1.13.0).
        'kbcache' => 1,         // Base de conocimiento al inicio del prompt, para la cache del proveedor (v1.13.0).
        'streaming' => 1,       // Respuestas que aparecen mientras se escriben (v1.13.0).
        'goalprogress' => 1,    // «Mi avance» por meta (v1.14.0).
        'reminders' => 1,       // Recordatorios por las notificaciones de Moodle (v1.14.0).
        'draftsave' => 1,       // Borrador de evidencia guardado en el navegador (v1.14.0).
        'goalthreads' => 1,     // Conversacion propia por meta (v1.14.0).
        'tour' => 1,            // Recorrido guiado la primera vez (v1.14.0).
        // Ajustes del cliente del 08-10-2026 («Ajustes al Entorno de Aprendizaje del Modulo 1»).
        'tutoronly' => 1,       // El chat es solo Tutor y no navega; Coach y Evaluador trabajan en las paginas (v1.15.0).
        'backtocourse' => 1,    // «Volver al curso» tambien arriba de cada pantalla (v1.15.0).
        'projectfirst' => 1,    // El proximo paso sugerido pone el proyecto antes que el PDP (v1.15.0).
        'route6' => 1,          // Ruta de 6 etapas: Ruta Formativa Base, PDP opcional despues del proyecto, bloqueo de etapas (v1.16.0).
        'unlockmodules' => 1,   // Al cerrar el Modulo 1 se abren los Modulos 2 y 3 configurados (v1.16.0).
        'clearback' => 1,       // «Regresar al curso» como boton solido de alto contraste, arriba y abajo (v1.16.1).
        'coursebarfull' => 1,   // La ruta del curso con la misma estructura que la de las pantallas (v1.16.4).
        'diagrefresh' => 1,     // Al cambiar el diagnostico se rehacen la matriz de desarrollo y las propuestas sin decidir (v1.16.5).
        'autopdp' => 0,         // El diagnostico arma solo el PDP y lo rehace en versiones con «atras» y «adelante» (v1.16.6). Apagado por defecto: pisa metas aceptadas, a confirmar con el cliente.
        'perfilacta' => 1,      // Pagina de perfil segun el acta del 13-10-2026: titulo, sin «Comienza aqui», boton aceptar y guardar (v1.16.8).
        'diagacta' => 1,        // Autodiagnostico segun el acta del 13-10-2026: texto instructivo y «Tus prioridades» (v1.16.9).
        'perfilpopup' => 1,     // Ficha en ventana emergente: sin «Regresar al curso» y con «Cerrar» (v1.16.10).
        // Pedido de Interfases del 21-10-2026 para el Modulo 2.
        'fichaexante' => 1,     // Modulo 2, Fase 1: ficha de diagnostico ex-ante validada con el checklist (v1.17.0).
        'pdfvisor' => 1,        // Recursos PDF incrustados: visor sin panel de miniaturas y ajustado al ancho (v1.19.17).
        'disenofase2' => 1,     // Modulo 2, Fases 2 y 3: hojas de trabajo de las etapas 1 a 8 del diseno (v1.18.0, v1.19.0).
        'navestudiante' => 1,   // Sin la franja Curso / Participantes / Calificaciones / ... para quien cursa (v1.20.2).
        'iaapoyo' => 1,         // Modulo 2: «No aprobado» solo por motivo grave citado; en la Fase 3, un 4 sin evidencia es 3 (v1.20.6).
        'avisosficha' => 1,     // Modulo 2: avisos con reglas fijas al validar la ficha (v1.20.6; sin pausa desde v1.20.8).
        'descargafinal' => 1,   // Modulo 2, Fase 3: documento final descargable siempre, con puntaje y banda impresos (v1.20.8).
        'bienvenidam2' => 1,    // Modulo 2: bienvenida textual del Prompt Maestro al comienzo de la ficha (v1.20.9).
        'libreriam2' => 1,      // Modulo 2: la libreria del Asistente de Diseño Instruccional va en cada pedido a la IA (v1.20.10).
        'busquedaweb' => 1,     // Modulo 2: busqueda web (Gemini) para la especialidad tecnica de la persona (v1.20.10).
        'consolidacionia' => 1, // Modulo 2, etapa 7: consolidacion con el asistente, en extenso y sin repetir campos comunes (v1.20.12).
        'reglacriticos' => 1,   // Modulo 2: regla de decision del checklist del cliente del 30-10 (items CRÍTICO; v1.20.13).
        'libreriaruta' => 1,    // Modulo 2: cada pedido a la IA lleva solo las secciones de la libreria que su tarea necesita, y la libreria va primero (v1.20.15).
        // Propuesta de dashboard de Interfases (v3, 30-10-2026).
        'tablerom2' => 1,       // Modulo 2: tablero individual, agregado y de calidad del agente, con encuesta de cierre (v1.21.0).
        'avisosm2' => 1,        // Modulo 2: avisos automaticos del tablero por las notificaciones de Moodle (v1.21.0).
        'docfinal' => 1,        // Modulo 2, Fase 3: documento final en Word con el diseño del ejemplo del cliente (v1.21.4).
        'sinayuda' => 1,          // Oculta el boton «?» de ayuda del pie de pagina de Moodle (pedido del cliente, v1.21.6).
        'revisioncontenido' => 1, // Modulo 2: revision automatica de lo que pide cada etapa (v1.21.5).
        'fabm2' => 1,           // Modulo 2: el boton flotante de indicadores lleva al tablero del curso (v1.21.5).
        'docetapa' => 1,        // Modulo 2: el Word de cada etapa con el mismo diseño del documento final (v1.21.5).
        'pdfm2' => 1,           // Modulo 2: boton «Descargar PDF» en el tablero, con estilo de impresion (v1.21.7).
        // Pedido del cliente del 03-11-2026: por ahora solo la Bienvenida y Perfilamiento; el resto desde enero.
        'aperturaruta' => 0,    // Modulo 1: hasta la fecha «aperturafecha» se cierran las demas etapas, sus pestanas y el asistente (v1.21.9). Apagado por defecto: se enciende en cada servidor.
        'perfilm2' => 0,        // Mientras la ruta esta cerrada, al terminar el perfil: matricula en el Modulo 2 («aperturam2») y boton a su portada (v1.21.10). Apagado por defecto.
        'perfilesm2' => 1,      // Informe «Perfiles en el Modulo 2»: perfil del Modulo 1 x comportamiento en el Modulo 2, con su boton flotante (v1.21.11).
        // Pedido de Interfases del 06-11-2026: Modulo 3, Asistente de Aseguramiento de la Calidad de los Aprendizajes.
        'fichaimpl' => 1,       // Modulo 3, Fase 1: ficha de registro de la implementacion validada con el checklist (v1.22.0).
        'calidadfase2' => 1,    // Modulo 3, Fases 2 y 3: hojas de trabajo de las etapas 1 a 8 de la calidad de los aprendizajes (v1.22.0).
        'libreriam3' => 1,      // Modulo 3: la libreria del Asistente de Aseguramiento de la Calidad va en cada pedido a la IA (v1.22.0).
        'bienvenidam3' => 1,    // Modulo 3: bienvenida textual del Prompt Maestro al comienzo de la ficha (v1.22.0).
        'consolidacionm3' => 1, // Modulo 3, etapa 8: consolidacion con el asistente, en extenso y sin repetir campos comunes (v1.22.0).
        'avisosimpl' => 1,      // Modulo 3: avisos con reglas fijas al validar la ficha (v1.22.0).
        'fichaexpost' => 1,     // Modulo 3, Fase 4: ficha de evaluacion ex post validada y etapas 11 a 15 del cierre del ciclo (v1.23.0).
        // Ajuste del Prompt Maestro del Modulo 2 de Interfases (10-11-2026): control de cambios entre etapas.
        'controlcambios' => 1,  // Modulo 2: control de cambios entre etapas, registro de ajustes y verificacion de consistencia antes de consolidar (v1.24.0).
        // Ajuste del Prompt Maestro del Modulo 2 de Interfases (19-11-2026): reglas de consistencia del diseno (bloques 4 a 6).
        'reglasconsistencia' => 1, // Modulo 2: 10 reglas de consistencia del diseno, ampliacion de verificacion en etapa 7 y control de calidad (v1.24.8).
        // Especificacion funcional del Modulo 2 (19-11-2026): Centro de produccion de recursos de aprendizaje (Etapas 9 a 12).
        'centrorecursos' => 1,  // Modulo 2: pestana independiente Centro de produccion de recursos (Modos A, B sin Azure y C; v1.25.0).
        // Ajuste del Prompt Maestro del Modulo 2 de Interfases (21-11-2026): materiales producibles y economia de recursos IA (bloques 7 a 9).
        'reglasproduccion' => 1, // Modulo 2, Etapa 4 y Etapa 7: catalogo de capacidades, reglas 11 a 13, dos listas en 4.2, factibilidad IA en 4.3 y verificaciones (v1.28.4).
        // Mejora integral de consistencia del Modulo 2 (23-11-2026): reglas 14 a 17, prompt por etapa, validacion deterministica y auditoria independiente obligatoria en Etapa 7.
        // Propuesta de dashboard del Modulo 3 de Interfases (2026).
        'tablerom3' => 1,       // Modulo 3: tablero individual, acumulado y de calidad del agente, con encuesta breve (v1.30.0).
        'avisosm3' => 1,        // Modulo 3: avisos automaticos del tablero por las notificaciones de Moodle (v1.30.0).
        'fabm3' => 1,           // Modulo 3: el boton flotante de indicadores lleva al tablero del curso (v1.30.0).
        'auditoriam2' => 1,     // Modulo 2: reglas 14 a 17, prompt desfragmentado por etapa, controles aritmeticos/agrupamientos/formatos/aplicadores en codigo y auditoria obligatoria en Etapa 7 (v1.29.0).
        // Propuesta de salida de la Etapa 8 de Interfases (24-11-2026): Documento operativo de la experiencia de aprendizaje.
        'docoperativo' => 1,    // Modulo 2, Etapa 8: documento operativo sintetico en Word al aprobar el diseno (>= 25 puntos; v1.31.0).
        // Pedido de Interfases del 23-11-2026: informe de validacion de la ficha descargable en PDF con logo de la consultora.
        'webcentro' => 1,       // Modulo 2: el Centro busca en la web los datos que faltan, con referencia, Editar y Aceptar (v1.32.0).
        'pdfvalidacion' => 1,   // Modulos 2 y 3: descarga en PDF con logo Interfases del informe de validacion de la ficha (v1.31.0).
        // Propuesta de salida del Modulo 3 de Interfases (26-11-2026): Documento operativo de la experiencia de continuidad.
        'docoperativom3' => 1,  // Modulo 3, Etapa 8: documento operativo de la continuidad en Word al confirmar la consolidacion (v1.33.0).
        'materialesm3' => 1,    // Modulo 3, Etapa 6: catalogo, recuperacion de los materiales del Modulo 2, reglas 1 a 9 e inventario del repertorio (v1.34.0).
        'docreflexionm3' => 1,  // Modulo 3, Etapa 15: documento operativo de reflexion sobre la practica en Word (v1.35.0).
        'produccionm3' => 1,    // Modulo 3: produccion de los materiales de la continuidad (P1 a P4) con busqueda web, Editar y Aceptar (v1.34.0).
        // Modulo 1 «Nucleo del Ecosistema de Aprendizaje Adaptativo para Personas Facilitadoras» (docs/PLAN_MODULO1_NUEVO.md).
        'nucleo' => 0,          // Modulo 1 Nucleo: seis pestanas del asistente en los cursos de «nucleocursos» (v1.36.1). Apagado por defecto: en construccion; se enciende en cada servidor (cli/configurar_nucleo.php --encender).
        'tableronucleo' => 1,   // Modulo 1 Nucleo: tablero «Mi avance», «Programa» y «Calidad del agente», con la encuesta de utilidad (v1.42.0).
        'avisosnucleo' => 1,    // Modulo 1 Nucleo: avisos de pendientes por las notificaciones de Moodle (v1.42.0). Solo en cursos del Nucleo activos.
        // Modulo 0 «Calidad de la plataforma» (docs/PLAN_MODULO0.md). Apagado por defecto; se enciende con
        // cli/configurar_modulo0.php --encender (v1.48.0).
        'modulo0' => 0,         // Modulo 0: estudio comparado (pestanas, fichas, cola del asistente) en los cursos de «m0cursos».
        'fabnucleo' => 1,       // Modulo 1 Nucleo: el boton flotante de indicadores lleva al tablero del curso, como fabm2 y fabm3 (v1.46.4).
    ];

    /**
     * Si una mejora esta encendida.
     *
     * @param string $feature Clave de DEFAULTS.
     * @return bool
     */
    public static function on(string $feature): bool {
        if (!array_key_exists($feature, self::DEFAULTS)) {
            return false;
        }
        return self::resolve(get_config('local_chatbot', 'ux_' . $feature), self::DEFAULTS[$feature]);
    }

    /**
     * Estilo que oculta el boton «?» de ayuda del pie de pagina del tema (Boost y sus derivados). Solo el boton: el pie,
     * con sus scripts, sigue en la pagina. Funcion pura.
     *
     * @param bool $ocultar
     * @return string
     */
    public static function footer_help_css(bool $ocultar): string {
        return $ocultar ? '<style>#page-footer .btn-footer-popover{display:none !important;}</style>' : '';
    }

    /**
     * Si el asistente se oculta en un curso (ajuste «Cursos sin asistente», `nochatcourses`).
     *
     * @param int $courseid Curso de la pagina; 0 o el del sitio nunca se ocultan.
     * @return bool
     */
    public static function hidden_in_course(int $courseid): bool {
        return self::is_hidden($courseid, (string) get_config('local_chatbot', 'nochatcourses'),
            (string) get_config('local_chatbot', 'chatonlycourses'));
    }

    /**
     * Si el asistente se oculta en un curso, dadas las dos listas del ajuste. Funcion pura.
     *
     * «Solo en estos cursos» (`chatonlycourses`) manda cuando tiene algo: el asistente aparece unicamente
     * en esos cursos (y en las paginas del asistente abiertas desde ellos), para todos los roles; fuera de
     * los cursos (Area personal, id 0 o 1) y en cualquier otro curso, tambien los nuevos, se oculta.
     * «Cursos sin asistente» (`nochatcourses`) oculta ademas los que se listen; sola, nunca oculta el
     * asistente fuera de los cursos.
     *
     * @param int $courseid
     * @param string $nochat Lista de cursos sin asistente.
     * @param string $only Lista de cursos unicos con asistente; vacia = sin restriccion.
     * @return bool
     */
    public static function is_hidden(int $courseid, string $nochat, string $only): bool {
        if (self::is_listed($courseid, $nochat)) {
            return true;
        }
        return trim($only) !== '' && !self::is_listed($courseid, $only);
    }

    /**
     * Si un curso esta en una lista de ids separados por coma, punto y coma o espacio. Funcion pura.
     *
     * El curso 1 es el del sitio: no se puede listar, el asistente siempre se ve fuera de los cursos.
     *
     * @param int $courseid
     * @param string $raw Lista escrita en el ajuste.
     * @return bool
     */
    public static function is_listed(int $courseid, string $raw): bool {
        if ($courseid <= 1) {
            return false;
        }
        foreach (preg_split('/[\s,;]+/', trim($raw)) as $parte) {
            if (ctype_digit($parte) && (int) $parte === $courseid) {
                return true;
            }
        }
        return false;
    }

    /**
     * Valor efectivo de un interruptor. Funcion pura.
     *
     * Sin valor guardado (instalacion que aun no paso por la pagina de ajustes) manda el valor
     * por defecto; con valor guardado, manda lo que eligio quien administra.
     *
     * @param mixed $stored Lo que devuelve get_config (false si no existe).
     * @param int $default
     * @return bool
     */
    public static function resolve($stored, int $default): bool {
        if ($stored === false || $stored === null || $stored === '') {
            return (bool) $default;
        }
        return (string) $stored === '1';
    }
}
