<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Modulo 1 «Nucleo del Ecosistema»: el Asistente de desarrollo profesional publica cada producto como una pagina
 * (local_chatbot_nucleo_pagina), con el mismo motor de los Modulos 2 y 3: la pagina pide la generacion, run() la hace con un
 * candado y la persona revisa, confirma las marcas [REVISAR], pide ajustes o acepta.
 *
 * El pedido al modelo (build_prompt(), pura) lleva el rol y las reglas comunes del prompt maestro (nucleo_prompt, textual), la
 * seccion de la pestana, las reglas de esta plataforma, los datos de la persona (seudonimizados) y la libreria de la tarea
 * (kb_router::select_known(), ambito nucleo). Lo que es regla fija lo calcula el codigo y no se le pide al modelo: el
 * calendario de la bienvenida y la matriz de brechas del diagnostico los muestra la plataforma.
 */
class nucleo_asistente {

    /** @var string Version de los pedidos de esta clase (se guarda con cada pagina). */
    const PROMPT_VERSION = 'M1N-v1';

    /** @var int Segundos antes de dar por caida una generacion. */
    const MAX_SEGUNDOS = 240;

    // Estados de la generacion (los mismos de los Modulos 2 y 3).
    const PENDIENTE = 'pendiente';
    const PROCESANDO = 'procesando';
    const LISTO = 'listo';
    const ERROR = 'error';

    /** @var array Tipo de pagina => [tarea de la libreria, bloque de la pestana del prompt maestro]. */
    const TIPOS = ['bienvenida' => ['n1', 'p1'], 'diagnostico' => ['n2', 'p2'], 'proyecto' => ['n4', 'p4'], 'pdp' => ['n5', 'p5'],
        'articulacion' => ['n6', 'p6']];

    /** @var string[] Paginas de apoyo de una meta del PDP (ref = id de la meta) y la realimentacion del desafio. */
    const APOYOS = ['microcapsula', 'casobreve', 'desafio', 'desafiofb'];

    /** @var string[] Paginas que el asistente entrega en JSON (la plataforma arma la pagina). */
    const JSON = ['pdp', 'proyecto', 'articulacion'];

    /** @var string[] Letras de las alternativas de la pregunta de la microcapsula. */
    const LETRAS = ['a', 'b', 'c', 'd'];

    /** @var string Reglas de la plataforma, comunes a todas las paginas. */
    const PLATAFORMA = 'CÓMO SE APLICA EN ESTA PLATAFORMA (obligatorio):' . "\n"
        . '- Entregue solo el cuerpo de la página, en Markdown (títulos con ##, listas y tablas en Markdown), sin bloques de '
        . 'código ni comentarios sobre su tarea.' . "\n"
        . '- El encabezado de la pestaña, la nota de contexto y el cierre (confirmación para avanzar y formulario de ajustes) '
        . 'los agrega la plataforma: no los escriba.' . "\n"
        . '- Escriba en español de Chile, con trato de «usted», en lenguaje claro, cercano y respetuoso.' . "\n"
        . '- Use lenguaje inclusivo («la persona facilitadora», «las personas participantes») y no suponga el género de la '
        . 'persona.' . "\n"
        . '- Cuando un dato requiera la confirmación de la persona, márquelo justo después del dato con [REVISAR: motivo breve]. '
        . 'Los corchetes se reservan para esos datos reales: si explica cómo funcionan las marcas, escriba «la marca REVISAR», sin '
        . 'corchetes ni ejemplos.' . "\n"
        . '- Los datos calculados por la plataforma (niveles, prioridades, calendario) son exactos: úselos tal cual, sin '
        . 'recalcularlos ni contradecirlos.';

    /** @var array Reglas de la plataforma propias de cada pagina. */
    const PLATAFORMA_TIPO = [
        'bienvenida' => '- La plataforma calcula el calendario estimado y lo muestra en una tabla debajo de su texto: refiérase '
            . 'a él (por ejemplo, el total de semanas) sin copiar la tabla.' . "\n"
            . '- La pestaña 2 ya quedó habilitada con la ficha completa: invite a responder el diagnóstico, sin decir que se '
            . 'habilita al confirmar esta página.' . "\n"
            . '- Extensión: no más de 300 palabras.',
        'proyecto' => '- Responda SOLO con un objeto JSON, sin texto antes ni después, con esta forma: {"criterios": {"1": {"nivel": 3, '
            . '"fortaleza": "…", "aspecto": "…", "porque": "…", "accion": "…", "vinculo": "…"}, "2": {…}, …, "7": {…}}, "sintesis": "…", '
            . '"contraste": "…", "cambios": "…"}.' . "\n"
            . '- «nivel»: entero de 1 a 4 (inicial 1, en desarrollo 2, logrado 3, destacado 4), según la rúbrica del documento 4.3 '
            . '(sección 1), sus indicadores (sección 2) y sus reglas de aplicación (sección 3). Calibre su juicio con el ejemplo del '
            . 'documento 4.4. Si la evidencia queda entre dos niveles, asigne el menor y diga en «aspecto» qué falta para el siguiente.' . "\n"
            . '- «fortaleza», «aspecto», «porque» y «accion» son los campos del formato estándar (documento 4.3, cuadro 4.2): una o dos '
            . 'frases cada uno; en «fortaleza», la parte del formulario donde se observa; en «accion», un ajuste concreto y viable con '
            . 'la unidad de la ruta que lo apoya. En el nivel destacado, «aspecto» y «porque» van con «—».' . "\n"
            . '- «vinculo»: solo si el nivel es 1 o 2, la meta o el apoyo que sugiere para el PDP, en pocas palabras (por ejemplo, '
            . '«meta sobre realimentación individual por criterio»); la plataforma agrega la dimensión y la prioridad. Con nivel 3 o 4, '
            . 'déjelo vacío.' . "\n"
            . '- «sintesis»: dos o tres frases sobre las principales fortalezas y la prioridad de mejora, sin puntaje. El puntaje, el '
            . 'nivel de integración, la tabla de síntesis, las brechas para el PDP y el siguiente paso los calcula y los muestra la '
            . 'plataforma.' . "\n"
            . '- «contraste»: si sus niveles difieren de la autoevaluación, explique las diferencias con la evidencia y con respeto, en '
            . 'especial las que deciden si un criterio pasa al PDP (regla 9). Si no difieren, déjelo vacío.' . "\n"
            . '- «cambios»: solo en una versión revisada, qué criterios cambiaron de nivel respecto de la evaluación anterior (que va '
            . 'abajo) y por qué (regla 10). En la primera entrega, vacío.' . "\n"
            . '- Un componente vacío deja su criterio en el nivel inicial (regla 2): la plataforma lo aplica y lo señala.' . "\n"
            . '- Use la marca [REVISAR: motivo] según las reglas 7 y 8 de la pauta, dentro de los textos.' . "\n"
            . '- En un ajuste, vuelva a evaluar solo el criterio que la solicitud menciona y devuelva igual los demás.',
        'articulacion' => '- Responda SOLO con un objeto JSON, sin texto antes ni después, con esta forma: {"texto": "…", "metas": '
            . '{"D3": {"meta": "…", "evidencia": "…", "plazo": "…"}}, "fase4": {"D7": "mantener", "D8": "reemplazar"}}.' . "\n"
            . '- «texto», en Markdown: la página de propuesta de actualización, con tres apartados: «## Resultado» (qué resultado '
            . 'llegó del Módulo 2 o 3 y a qué dimensión se asocia), «## Cambio propuesto en su PDP» (cada cambio, con su fundamento '
            . 'en el resultado; ponga la marca [REVISAR: motivo] en lo que la persona debe confirmar) y «## Próximo paso en la '
            . 'suite» (una recomendación breve en el Módulo 2, el Módulo 3 o su PDP). No más de 300 palabras.' . "\n"
            . '- Los cambios los calcula la plataforma con las reglas del documento 5, sección 6.2: explíquelos tal como vienen, sin '
            . 'agregar ni quitar cambios.' . "\n"
            . '- «metas»: solo en las dimensiones con «Nueva meta» (y, con el documento de reflexión, en las que decida «reemplazar» '
            . 'o «nueva»): una meta como las del PDP (una acción concreta en su curso de aplicación, con plazo y una forma de '
            . 'verificar su efecto), la evidencia de avance y el plazo.' . "\n"
            . '- «fase4»: solo con el documento de reflexión, para D7 y D8: «mantener», «completar» o «reemplazar» si la dimensión '
            . 'tiene meta, y «mantener» o «nueva» si no la tiene. Las metas del documento de reflexión pueden reemplazar a las del '
            . 'PDP; una meta se completa si las lecciones aprendidas muestran la evidencia de avance.' . "\n"
            . '- Los resultados de los Módulos 2 y 3 nunca se usan para sancionar: son evidencia para el desarrollo profesional. '
            . 'No califique a la persona.',
        'pdp' => '- Responda SOLO con un objeto JSON, sin texto antes ni después, con esta forma: {"metas": [{"dimension": "D8", '
            . '"meta": "…", "evidencia": "…", "plazo": "Semana 4"}], "fortalezas": {"D2": "una frase"}}.' . "\n"
            . '- Formule una meta por cada dimensión de «METAS QUE DEBE FORMULAR», en ese orden, como las metas bien construidas de '
            . 'la situación S8 del diagnóstico: una acción concreta en el curso de aplicación, con plazo y una forma de verificar su '
            . 'efecto. «evidencia»: el producto o registro que mostrará el avance. «plazo»: dentro del plazo total del PDP (por '
            . 'ejemplo, «Semana 3»).' . "\n"
            . '- «fortalezas»: una frase por cada dimensión de FORTALEZAS.' . "\n"
            . '- En un ajuste, cambie solo lo que la solicitud pide y devuelva igual, sin cambios, las metas que no menciona (la '
            . 'persona pudo haberlas editado).' . "\n"
            . '- No cambie las dimensiones, las prioridades ni los apoyos: los calcula la plataforma. La plataforma arma la página '
            . 'del PDP (síntesis de evidencia, brechas en espera y registro de versiones).',
        'microcapsula' => '- Entregue solo la microcápsula de la meta, con el formato del documento 5, sección 4.2: «Para qué» (una '
            . 'frase), «Idea central» (150 a 250 palabras: uno a tres conceptos del documento de referencia de la unidad, con su '
            . 'anclaje en EDECOMP), «Ejemplo» (60 a 100 palabras, en el curso de aplicación), «Error frecuente» (40 a 60 palabras: '
            . 'el error que originó la brecha y cómo evitarlo) y «Pregunta de aplicación» (una pregunta de selección múltiple con '
            . 'cuatro alternativas, con las reglas del quiz). Se lee en 10 minutos.' . "\n"
            . '- La persona responde la pregunta en la página antes de ver la respuesta: en «Pregunta de aplicación» escriba solo el '
            . 'enunciado y las alternativas a), b), c) y d), una por línea; después, bajo el título «### Respuesta y '
            . 'realimentación», la respuesta correcta y la realimentación de cada alternativa. Termine con la marca '
            . '[[RESPUESTA: c]], con la letra de la alternativa correcta (la plataforma la usa y no la muestra).' . "\n"
            . '- Ajuste la presentación a la preferencia de apoyo, según el documento 5, sección 4.1.',
        'casobreve' => '- Entregue solo el caso breve de la meta, con el formato del documento 5, sección 4.3: «Situación» (100 a '
            . '150 palabras, de su curso o sector, con el dato determinante de la decisión en que falló), «Preguntas» (dos: qué '
            . 'haría y por qué) y, al final, «Respuesta comentada» (120 a 180 palabras: la decisión adecuada y su fundamento, con el '
            . 'criterio y el anclaje en EDECOMP). Se resuelve en 20 minutos.' . "\n"
            . '- La sección editable «Mi respuesta» la agrega la plataforma: no la escriba.' . "\n"
            . '- Ajuste la presentación a la preferencia de apoyo, según el documento 5, sección 4.1.',
        'desafio' => '- Entregue solo el desafío de la meta, con el formato del documento 5, sección 4.4: «Tarea» (2 a 4 frases: '
            . 'un producto breve para su curso de aplicación que corrige la brecha del proyecto), «Criterios de logro» (tres, '
            . 'tomados del descriptor del nivel «Logrado» de los criterios de la rúbrica del proyecto que se indican abajo, '
            . 'documento 4.3), «Apoyo» (plantilla o preguntas guía, según la preferencia) y «Entrega» (el plazo). Se realiza en 60 '
            . 'a 90 minutos.' . "\n"
            . '- La sección editable para entregar la agrega la plataforma: no la escriba.',
        'desafiofb' => '- Realimente la entrega UNA vez, en el formato estándar de cinco campos (Arquitectura, sección 9.3): '
            . '«Fortaleza observada», «Aspecto a mejorar», «Por qué importa», «Acción sugerida» y «Vínculo con el PDP». Indique si '
            . 'la entrega cumple los tres criterios de logro del desafío. No ponga nota ni puntaje.' . "\n"
            . '- Termine con la marca [[LOGRO: sí]] si cumple los tres criterios de logro, o [[LOGRO: no]] si no.',
        'diagnostico' => '- La plataforma muestra la matriz de brechas (niveles declarado, demostrado y final, alertas y '
            . 'prioridades) y la lista de fortalezas en una tabla: no la repita.' . "\n"
            . '- Usted escribe solo la síntesis, de no más de 150 palabras, que integre el perfil y la pregunta final y describa '
            . 'las brechas con las respuestas abiertas. Si lo declarado y lo demostrado no coinciden, plantéelo con respeto como '
            . 'un punto a explorar. Termine con una invitación breve a comentar su contexto o a pedir una revisión.' . "\n"
            . '- No muestre la clave de la parte E ni la correspondencia de ítems y dimensiones.',
    ];

    /** @var string Reglas de la plataforma comunes a las etapas de la ruta formativa base (pestana 3). */
    const PLATAFORMA_RUTA = '- La plataforma ya muestra en el encabezado la unidad, la etapa, el aprendizaje esperado y los criterios, '
        . 'y la nota de contexto: no los repita.' . "\n"
        . '- El aprendizaje esperado y los criterios son exactamente los que se indican abajo: no los modifique (REGLA 2).' . "\n"
        . '- Use los documentos de referencia de la unidad, en la librería, como fuente conceptual y modelo de calidad: mantenga '
        . 'sus conceptos, sus anclajes en EDECOMP con página y su estructura; contextualice los ejemplos con la ficha de perfil y '
        . 'ajuste la profundidad al nivel de la unidad que se indica abajo.';

    /** @var array Reglas de la plataforma propias de cada etapa de la ruta (documento 2.9, secciones 2 a 4). */
    const PLATAFORMA_ETAPA = [
        1 => '- Entregue solo la lectura (etapa 1), con el formato del documento 2.9, sección 2: ficha (como tabla: unidad de '
            . 'competencia, fuentes y tiempo estimado de lectura; el aprendizaje esperado y los criterios ya están en el '
            . 'encabezado), introducción, entre cuatro y siete apartados que indiquen el criterio al que responden, al menos un '
            . 'ejemplo aplicado por criterio, implicancias para la práctica, «Ideas clave» (cuatro) y «Referencias». Extensión '
            . 'total: entre 1.300 y 2.000 palabras, como límite estricto, contando la ficha, los ejemplos y las ideas clave. El '
            . 'documento de referencia es el modelo de estructura, conceptos y anclajes, no de extensión: sintetice sus apartados '
            . 'para no superar el límite.',
        2 => '- Entregue solo el caso de estudio (etapa 2), con el formato del documento 2.9, sección 3: título, presentación '
            . '(150 a 250 palabras), tabla de antecedentes, desafío, tabla de cuatro tareas con su criterio (todos los criterios '
            . 'cubiertos) y «Orientaciones para responder» (50 a 90 palabras). Sitúe el caso según el nivel: práctica propia '
            . '(inicial), curso de aplicación (intermedio), o equipo, institución o más restricciones (avanzado). Los antecedentes '
            . 'deben traer los datos que las tareas exigen. No incluya la solución ni la sugiera.' . "\n"
            . '- La sección editable «Mi análisis» la agrega la plataforma al final: no la escriba.',
        3 => '- Entregue solo la propuesta de solución (etapa 3), con el formato del documento 2.9, sección 4: advertencia '
            . 'inicial, una respuesta por cada tarea del caso vigente (que va abajo) con su criterio, de 120 a 250 palabras, con '
            . 'tablas cuando ordenen la respuesta, alternativas descartadas cuando la tarea pide seleccionar y «Errores frecuentes» '
            . 'de las dimensiones con brecha (40 a 80 palabras).' . "\n"
            . '- Si la persona escribió su análisis, la plataforma lo muestra al lado: no lo comente ni lo califique.',
        // Especificacion TI, 7.1, opcion A: quiz interactivo en la pagina; el GIFT lo arma la plataforma desde este JSON.
        4 => '- Entregue solo el quiz formativo (etapa 4), con el formato y las reglas del documento 2.9, sección 5; los quizzes de los '
            . 'documentos de referencia de la unidad (sección 3) son el modelo de calidad. La plataforma lo publica como quiz '
            . 'interactivo, con realimentación inmediata, y arma también el archivo GIFT: no lo escriba.' . "\n"
            . '- Responda SOLO con un objeto JSON, sin texto antes ni después, con esta forma: {"items": [{"n": 1, "criterio": "1.1", '
            . '"tipo": "conceptual", "enunciado": "…", "alternativas": {"a": "…", "b": "…", "c": "…", "d": "…"}, "correcta": "c", '
            . '"realimentacion": {"a": "…", "b": "…", "c": "…", "d": "…"}, "diversidad": false}, …]}.' . "\n"
            . '- Diez ítems, con el criterio y el tipo de la tabla «ÍTEMS DEL QUIZ» de abajo: los ítems 1 a 5 son conceptuales y los '
            . '6 a 10, minicasos de transferencia («tipo»: "conceptual" o "minicaso").' . "\n"
            . '- Minicasos: situaciones distintas de las del caso de la persona (va abajo), ambientadas en su sector y su modalidad; '
            . 'la mejor alternativa depende de una condición del enunciado. Según el nivel de la unidad: una condición determinante '
            . '(inicial), dos condiciones (intermedio) o varias condiciones que hay que ponderar (avanzado). Al menos un minicaso '
            . 'incluye una condición de diversidad del grupo (P7): márquelo con "diversidad": true.' . "\n"
            . '- Alternativas plausibles, de extensión y estructura similares y sin términos absolutos (siempre, nunca, únicamente); '
            . 'la correcta no es la más larga ni la más detallada; las incorrectas representan errores frecuentes de la práctica. '
            . 'Cada letra es la correcta dos o tres veces.' . "\n"
            . '- «realimentacion»: una o dos frases por alternativa. En la correcta, por qué lo es, con la página de EDECOMP cuando '
            . 'corresponda; en cada incorrecta, qué error representa. No nombre las letras de las otras alternativas: la '
            . 'plataforma puede cambiar su orden.' . "\n"
            . '- En el quiz no se usa la marca REVISAR: elija situaciones que no dependan de datos técnicos, normativos o de '
            . 'seguridad del sector que requieran confirmación.' . "\n"
            . '- En un ajuste, cambie solo el ítem o el aspecto que la solicitud menciona y devuelva los demás ítems sin cambios. Si '
            . 'una regla impide el ajuste (por ejemplo, cambiar un criterio o la clave), devuelva el quiz sin cambios y agregue '
            . '"regla": "la regla que lo impide, en una frase".',
    ];

    /**
     * @var array Lo que incluye cada etapa de la ruta base (documento 2.9, secciones 2 a 5), para la tarjeta de la etapa, como
     *      «Esta etapa incluye:» en los Modulos 2 y 3.
     */
    const INCLUYE = [
        1 => ['Ficha de la lectura e introducción', 'Entre cuatro y siete apartados, cada uno con el criterio al que responde',
            'Al menos un ejemplo aplicado por criterio, en su sector y modalidad', 'Implicancias para la práctica',
            'Ideas clave y referencias'],
        2 => ['Presentación y antecedentes del caso', 'El desafío y cuatro tareas, cada una con su criterio',
            'Orientaciones para responder', 'Mi análisis: su respuesta a las tareas (opcional, no se califica)'],
        3 => ['Una respuesta por tarea del caso, con su criterio', 'Alternativas descartadas cuando la tarea pide seleccionar',
            'Errores frecuentes de las dimensiones con brecha', 'Su análisis al lado, para que lo compare'],
        4 => ['Cinco ítems conceptuales y cinco minicasos de transferencia', 'Realimentación inmediata de cada alternativa',
            'Intentos ilimitados; para su PDP cuenta el primero', 'La unidad se completa al responderlo'],
    ];

    /**
     * Tarea de la libreria, bloque del prompt maestro, unidad y etapa de un tipo de pagina. Funcion pura.
     *
     * @param string $tipo bienvenida, diagnostico, uXeY (etapas 1 a 4 de la ruta), proyecto, pdp, sus apoyos o articulacion.
     * @return array|null [tarea, bloque, unidad, etapa] o null si el tipo no se genera.
     */
    public static function task_of(string $tipo): ?array {
        if (isset(self::TIPOS[$tipo])) {
            return [self::TIPOS[$tipo][0], self::TIPOS[$tipo][1], 0, 0];
        }
        if (in_array($tipo, self::APOYOS, true)) {
            // La tarea de la libreria depende de la unidad de la dimension de la meta (n5u1 a n5u4): la fija generate().
            return ['n5', 'p5', 0, 0];
        }
        if (preg_match('/^u([1-4])e([1-4])$/', $tipo, $m)) {
            return ['n3u' . $m[1] . 'e' . $m[2], 'p3', (int) $m[1], (int) $m[2]];
        }
        return null;
    }

    /**
     * Si el asistente entrega la pagina en JSON (la plataforma la arma): el PDP, el proyecto, la articulacion y el quiz de cada
     * unidad. Funcion pura.
     *
     * @param string $tipo
     * @return bool
     */
    public static function is_json(string $tipo): bool {
        return in_array($tipo, self::JSON, true) || (bool) preg_match('/^u[1-4]e4$/', $tipo);
    }

    /**
     * Si la persona puede editar el producto de la pagina con el editor de Moodle, como en los Modulos 2 y 3 (Arquitectura: los
     * productos se publican «para que la persona facilitadora los revise, edite o pida ajustes»). No se editan las paginas que
     * arma la plataforma desde un JSON (quiz, realimentacion del proyecto, PDP, articulacion) ni la realimentacion del desafio,
     * que es el juicio del asistente sobre una entrega. Funcion pura.
     *
     * @param string $tipo
     * @return bool
     */
    public static function editable(string $tipo): bool {
        return self::task_of($tipo) !== null && !self::is_json($tipo) && $tipo !== 'desafiofb';
    }

    /**
     * Titulo de una pagina editable, para su Word: «Unidad 1 · Etapa 2: Caso de estudio», el nombre de la pestana o del apoyo.
     *
     * @param string $tipo
     * @return string
     */
    public static function page_title(string $tipo): string {
        if (preg_match('/^u([1-4])e([1-4])$/', $tipo, $m)) {
            return get_string('nc_unit', 'local_chatbot', (int) $m[1]) . ' · ' . get_string('nc_etapa_n', 'local_chatbot',
                (object) ['n' => (int) $m[2], 'nombre' => get_string('nc_stage' . $m[2], 'local_chatbot')]);
        }
        if ($tipo === 'bienvenida' || $tipo === 'diagnostico') {
            return get_string($tipo === 'bienvenida' ? 'nc_tab1' : 'nc_tab2', 'local_chatbot');
        }
        return in_array($tipo, self::APOYOS, true) && $tipo !== 'desafiofb' ? get_string('nc_pdp_apoyo_' . $tipo, 'local_chatbot')
            : $tipo;
    }

    /**
     * Texto plano de una seccion editable (guardada con el editor, en HTML, o como texto antiguo): para saber si esta vacia y
     * para contarla en el tablero. Funcion pura.
     *
     * @param string $html
     * @return string
     */
    public static function plain_text(string $html): string {
        $texto = html_entity_decode(strip_tags(str_replace(['<br', '</p>', '</li>'], [' <br', ' </p>', ' </li>'], $html)),
            ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $texto));
    }

    /**
     * La seccion editable lista para el asistente: texto con sus parrafos y listas, sin HTML, seudonimizado.
     *
     * @param string $respuesta
     * @return string
     */
    public static function response_for_prompt(string $respuesta): string {
        $texto = strpos($respuesta, '<') !== false ? html_to_text($respuesta, 0, false) : $respuesta;
        return pseudonymizer::scrub(trim($texto));
    }

    /**
     * La unidad en texto para el pedido de una etapa: aprendizaje esperado y criterios fijos, nivel de la unidad y estado de
     * sus dimensiones (calculados por la plataforma). Funcion pura.
     *
     * @param int $unidad
     * @param array $resultado Resultado del diagnostico (nucleo_diagnostico::compute()).
     * @return string
     */
    public static function unit_text(int $unidad, array $resultado): string {
        $u = nucleo_unidades::UNIDADES[$unidad];
        $lineas = ['UNIDAD ' . $unidad . ': ' . $u['nombre'], 'APRENDIZAJE ESPERADO (fijo): ' . $u['ae'], 'CRITERIOS DE EVALUACIÓN (fijos):'];
        foreach ($u['criterios'] as $codigo => $texto) {
            $lineas[] = '- ' . $codigo . ' ' . $texto;
        }
        $lineas[] = 'NIVEL DE LA UNIDAD (calculado por la plataforma): ' . nucleo_diagnostico::unit_level($resultado, $unidad);
        $brechas = [];
        foreach (nucleo_diagnostico::UNIDADES[$unidad] as $d) {
            $x = $resultado['dimensiones'][$d] ?? null;
            if (!$x) {
                continue;
            }
            $lineas[] = '- ' . $d . '. ' . $x['nombre'] . ': nivel final ' . $x['final'] . ($x['alertas']
                ? '; alertas: ' . str_replace('_', ' ', implode(', ', $x['alertas'])) : '');
            if ($x['final'] === nucleo_diagnostico::INICIAL || $x['prioridad']) {
                $brechas[] = $d;
            }
        }
        $lineas[] = 'DIMENSIONES CON BRECHA (para los errores frecuentes): ' . ($brechas ? implode(', ', $brechas) : 'ninguna');
        return implode("\n", $lineas);
    }

    /**
     * Lo que falta en una etapa de la ruta segun su formato (documento 2.9), revisado por el codigo. Funcion pura.
     *
     * @param int $unidad
     * @param int $etapa 1 lectura, 2 caso, 3 propuesta.
     * @param string $html Producto.
     * @return string[] Avisos: corta, larga, sin_ideas, sin_referencias, sin_orientaciones, criterios.
     */
    public static function stage_warnings(int $unidad, int $etapa, string $html): array {
        $texto = html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '</td>', '<br'], [' </p>', ' </li>', ' </td>', ' <br'],
            $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $avisos = [];
        if ($etapa === 1) {
            $palabras = str_word_count($texto, 0, 'áéíóúüñÁÉÍÓÚÜÑ0123456789');
            if ($palabras < 1200) {
                $avisos[] = 'corta';
            } else if ($palabras > 2200) {
                $avisos[] = 'larga';
            }
            if (mb_stripos($texto, 'ideas clave') === false) {
                $avisos[] = 'sin_ideas';
            }
            if (mb_stripos($texto, 'referencias') === false) {
                $avisos[] = 'sin_referencias';
            }
        }
        if ($etapa === 2 && mb_stripos($texto, 'orientaciones') === false) {
            $avisos[] = 'sin_orientaciones';
        }
        if ($etapa === 2 || $etapa === 3) {
            foreach (array_keys(nucleo_unidades::UNIDADES[$unidad]['criterios']) as $codigo) {
                if (strpos($texto, (string) $codigo) === false) {
                    $avisos[] = 'criterios';
                    break;
                }
            }
        }
        return $avisos;
    }

    /**
     * Si una etapa de la ruta se puede generar: la unidad esta abierta y la etapa anterior, confirmada. Funcion pura.
     *
     * @param array $estado Entrada de ruta_nucleo::model() (state()).
     * @param int $unidad
     * @param int $etapa 1 a 4 (el quiz se abre con la propuesta de solucion confirmada).
     * @return bool
     */
    public static function stage_open(array $estado, int $unidad, int $etapa): bool {
        $modelo = ruta_nucleo::model($estado);
        if ($unidad < 1 || $unidad > nucleo::UNIDADES || $etapa < 1 || $etapa > 4 || $modelo['unidades'][$unidad]['locked']) {
            return false;
        }
        return $etapa === 1 || in_array($etapa - 1, array_map('intval', (array) (($estado['etapas'] ?? [])[$unidad] ?? [])), true);
    }

    /**
     * Pedido al modelo para una pagina. Funcion pura.
     *
     * @param string $tipo Tipo de pagina (task_of()).
     * @param array $c perfil (texto de la ficha), calendario (texto), diagnostico (texto del resultado), unidad (texto de la
     *        unidad, en la ruta), caso (caso vigente, en la propuesta), ajustes (solicitud de la persona, si regenera por
     *        ajuste) y actual (texto vigente de la pagina, en un ajuste).
     * @return string
     */
    public static function build_prompt(string $tipo, array $c): string {
        $b = nucleo_prompt::BLOQUES;
        [, $bloque, $unidad, $etapa] = self::task_of($tipo);
        $partes = [$b['rol'], $b['interaccion'], $b['gobernanza'], $b['economia'], $b['formato'], $b[$bloque], $b['calidad']];
        $ajustes = trim((string) ($c['ajustes'] ?? ''));
        if ($ajustes !== '') {
            $partes[] = $b['ajustes'];
        }
        $partes[] = self::PLATAFORMA . "\n" . ($etapa ? self::PLATAFORMA_RUTA . "\n" . self::PLATAFORMA_ETAPA[$etapa]
            : (self::PLATAFORMA_TIPO[$tipo] ?? ''));
        $datos = ['DATOS DE LA PERSONA FACILITADORA (identificador seudonimizado; no se envían nombre ni correo)',
            'FICHA DE PERFIL VIGENTE:', (string) ($c['perfil'] ?? '')];
        if (isset($c['unidad'])) {
            $datos[] = (string) $c['unidad'];
        }
        foreach (['articulacion' => 'RESULTADO DE LOS MÓDULOS 2 Y 3 Y CAMBIOS CALCULADOS POR LA PLATAFORMA:',
                'proyecto' => 'FORMULARIO DEL PROYECTO (componentes A a F):',
                'autoevaluacion' => 'AUTOEVALUACIÓN DE LA PERSONA (componente G):',
                'anterior' => 'EVALUACIÓN DE LA VERSIÓN ANTERIOR (para indicar los cambios de nivel):',
                'pdp' => 'EVIDENCIA Y PLAN DEL PDP:', 'meta' => 'META QUE APOYA ESTA PÁGINA:',
                'desafio' => 'DESAFÍO PROPUESTO (con sus criterios de logro):', 'entrega' => 'ENTREGA DE LA PERSONA:'] as $k => $titulo) {
            if (isset($c[$k])) {
                $datos[] = $titulo;
                $datos[] = (string) $c[$k];
            }
        }
        if ($etapa === 3) {
            $datos[] = 'CASO VIGENTE DE LA PERSONA (etapa 2), cuyas tareas debe responder:';
            $datos[] = (string) ($c['caso'] ?? '');
            if (trim((string) ($c['analisis'] ?? '')) !== '') {
                $datos[] = 'ANÁLISIS DE LA PERSONA («Mi análisis»; la plataforma lo muestra al lado de su propuesta para que los '
                    . 'compare: no lo comente ni lo califique):';
                $datos[] = (string) $c['analisis'];
            }
        }
        if ($etapa === 4) {
            $datos[] = 'ÍTEMS DEL QUIZ (orden, criterio y tipo fijos, como en los documentos de referencia):';
            $datos[] = nucleo_quiz::layout_text($unidad);
            if (trim((string) ($c['caso'] ?? '')) !== '') {
                $datos[] = 'CASO DE LA PERSONA (etapa 2; los minicasos deben ser situaciones distintas):';
                $datos[] = (string) $c['caso'];
            }
        }
        if ($tipo === 'bienvenida') {
            $datos[] = 'CALENDARIO ESTIMADO (calculado por la plataforma):';
            $datos[] = (string) ($c['calendario'] ?? '');
        }
        if ($tipo === 'diagnostico') {
            $datos[] = 'RESULTADO DEL DIAGNÓSTICO (calculado por la plataforma):';
            $datos[] = (string) ($c['diagnostico'] ?? '');
        }
        if ($ajustes !== '') {
            $datos[] = 'SOLICITUD DE AJUSTE DE LA PERSONA (regenere solo lo pedido, si es compatible con las reglas):';
            $datos[] = $ajustes;
            if (!self::is_json($tipo)) {
                // Especificacion TI, flujo 8: «version ajustada del elemento, o explicacion de la regla que lo impide».
                $datos[] = 'Si una regla impide el ajuste, entregue la versión vigente sin cambios y termine con la marca '
                    . '[[REGLA: la regla que lo impide, en una frase]].';
            }
            $datos[] = 'VERSIÓN VIGENTE DE LA PÁGINA:';
            $datos[] = (string) ($c['actual'] ?? '');
        }
        if (trim((string) ($c['correcciones'] ?? '')) !== '') {
            // El codigo reviso la version anterior (nucleo_quiz::issues()) y pide corregirla una vez.
            $datos[] = 'REVISIÓN DE LA PLATAFORMA: la versión anterior (abajo) no cumple estas reglas del documento 2.9. Corríjala y '
                . 'entregue el quiz completo, con los diez ítems:';
            $datos[] = (string) $c['correcciones'];
            $datos[] = 'VERSIÓN ANTERIOR:';
            $datos[] = (string) ($c['quiz_anterior'] ?? '');
        }
        $partes[] = implode("\n", $datos);
        return implode("\n\n", $partes);
    }

    /**
     * La letra correcta de la pregunta de la microcapsula: la marca [[RESPUESTA: c]] al final, que no se muestra. Funcion pura.
     *
     * @param string $markdown
     * @return array [texto sin la marca, letra a..d o null].
     */
    public static function parse_answer(string $markdown): array {
        $letra = null;
        if (preg_match('/\[\[\s*RESPUESTA\s*:\s*([a-dA-D])\s*\]\]/u', $markdown, $m)) {
            $letra = strtolower($m[1]);
        }
        return [trim((string) preg_replace('/\s*\[\[\s*RESPUESTA\s*:[^\]]*\]\]\s*/u', "\n", $markdown)), $letra];
    }

    /**
     * La regla que impide un ajuste, si el asistente la explico con la marca [[REGLA: …]] (Especificacion TI, flujo 8). Funcion
     * pura.
     *
     * @param string $markdown
     * @return array [texto sin la marca, regla o null].
     */
    public static function parse_rule(string $markdown): array {
        $regla = null;
        if (preg_match('/\[\[\s*REGLA\s*:\s*([^\]]+?)\s*\]\]/u', $markdown, $m)) {
            $regla = \core_text::substr(trim($m[1]), 0, 500);
        }
        return [trim((string) preg_replace('/\s*\[\[\s*REGLA\s*:[^\]]*\]\]\s*/u', "\n", $markdown)), $regla];
    }

    /**
     * La persona responde la pregunta de la microcapsula (una vez): se guarda la letra en la seccion editable de la pagina.
     *
     * @param int $id Pagina de la microcapsula.
     * @param int $userid
     * @param string $letra
     * @return bool
     */
    public static function answer_question(int $id, int $userid, string $letra): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid, 'tipo' => 'microcapsula']);
        if (!$fila || $fila->generacion !== self::LISTO || trim((string) $fila->respuesta) !== '' || !in_array($letra, self::LETRAS, true)) {
            return false;
        }
        $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'respuesta' => $letra, 'timemodified' => time()]);
        return true;
    }

    /**
     * Separa con una linea en blanco una lista que el modelo escribio pegada al parrafo anterior: sin ella, el Markdown la
     * deja dentro del parrafo («… manos. * EVIDENCIA: …»). No toca tablas, titulos, citas ni lineas de continuacion.
     * Funcion pura.
     *
     * @param string $md
     * @return string
     */
    public static function list_spacing(string $md): string {
        $item = static function(string $l): bool {
            return (bool) preg_match('/^\s{0,3}(?:[-*+]|\d{1,2}[.)])\s+\S/u', $l);
        };
        $salida = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $md)) as $l) {
            $prev = $salida ? end($salida) : '';
            if ($salida && $item($l) && trim($prev) !== '' && !$item($prev) && !preg_match('/^\s*(#|\||>)/u', $prev)
                    && !preg_match('/^\s{2,}\S/u', $prev)) {
                $salida[] = '';
            }
            // Las alternativas «a)» a «d)» de una pregunta, cada una en su parrafo (pegadas, el Markdown las junta en uno).
            if ($salida && preg_match('/^\s{0,3}\*{0,2}[a-dA-D]\)\*{0,2}\s+\S/u', $l) && trim($prev) !== '') {
                $salida[] = '';
            }
            $salida[] = $l;
        }
        return implode("\n", $salida);
    }

    /**
     * Calendario en texto para el pedido de la bienvenida. Funcion pura.
     *
     * @param array $cal De nucleo_perfil::calendar().
     * @return string
     */
    public static function calendar_text(array $cal): string {
        if (!$cal['filas']) {
            return '(sin tiempo semanal válido)';
        }
        $nombres = [2 => 'Diagnóstico autoaplicado', 3 => 'Ruta formativa base (4 unidades)', 4 => 'Proyecto integrador',
            5 => 'PDP y apoyos adaptativos (más el tiempo de sus apoyos)'];
        $lineas = ['Tiempo semanal considerado: ' . str_replace('.', ',', (string) $cal['horas_semana']) . ' horas.'];
        foreach ($cal['filas'] as $p => $f) {
            $lineas[] = '- ' . $nombres[$p] . ': ' . self::hours_text($f['horas']) . '; semana '
                . ($f['desde'] === $f['hasta'] ? $f['desde'] : $f['desde'] . ' a ' . $f['hasta']) . '.';
        }
        $lineas[] = 'Total estimado: ' . $cal['semanas'] . ' semanas. La articulación con los Módulos 2 y 3 sigue abierta después.';
        return implode("\n", $lineas);
    }

    /**
     * Horas en texto («20 minutos», «2 horas», «1,5 horas»). Funcion pura.
     *
     * @param float $horas
     * @return string
     */
    public static function hours_text(float $horas): string {
        if ($horas < 1) {
            return (int) round($horas * 60) . ' minutos';
        }
        $txt = rtrim(rtrim(number_format($horas, 1, ',', ''), '0'), ',');
        return $txt . ($txt === '1' ? ' hora' : ' horas');
    }

    /**
     * Si una generacion se da por caida: solo la que empezo (procesando) y lleva demasiado tiempo. Una pendiente espera a que
     * la persona abra su pagina, aunque se haya pedido mucho antes (los apoyos, el PDP tras promover una brecha o una propuesta
     * de articulacion se piden en segundo plano). Funcion pura.
     *
     * @param string $generacion
     * @param int $timemodified
     * @param int $now
     * @return bool
     */
    public static function stale(string $generacion, int $timemodified, int $now): bool {
        return $generacion === self::PROCESANDO && $timemodified < $now - self::MAX_SEGUNDOS;
    }

    /**
     * Pagina de la persona, o null. Da por caida la generacion que empezo y lleva demasiado tiempo (stale()).
     *
     * @param int $userid
     * @param int $courseid
     * @param string $tipo
     * @param int $ref
     * @return \stdClass|null
     */
    public static function get_page(int $userid, int $courseid, string $tipo, int $ref = 0): ?\stdClass {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['userid' => $userid, 'courseid' => $courseid, 'tipo' => $tipo,
            'ref' => $ref]);
        if (!$fila) {
            return null;
        }
        if (self::stale((string) $fila->generacion, (int) $fila->timemodified, time())) {
            $fila->generacion = self::ERROR;
            $fila->error = 'tiempo';
            $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $fila->id, 'generacion' => self::ERROR,
                'error' => 'tiempo', 'timemodified' => time()]);
        }
        return $fila;
    }

    /**
     * Pide (o vuelve a pedir, con un ajuste) la generacion de una pagina.
     *
     * @param int $userid
     * @param int $courseid
     * @param string $tipo
     * @param int $ref
     * @param string $ajustes Solicitud de ajuste de la persona ('' en la primera generacion).
     * @param string $elemento Elemento que se ajusta, si la pagina tiene varios (en el PDP, la dimension de una meta).
     * @return int id de la pagina.
     */
    public static function request(int $userid, int $courseid, string $tipo, int $ref = 0, string $ajustes = '',
            string $elemento = ''): int {
        global $DB;
        $ajustes = \core_text::substr(trim($ajustes), 0, 4000);
        $fila = self::get_page($userid, $courseid, $tipo, $ref);
        if (!$fila) {
            $id = $DB->insert_record('local_chatbot_nucleo_pagina', (object) ['userid' => $userid, 'courseid' => $courseid,
                'tipo' => $tipo, 'ref' => $ref, 'estado' => nucleo::BORRADOR, 'generacion' => self::PENDIENTE,
                'ajustes' => $ajustes, 'timecreated' => time(), 'timemodified' => time()]);
        } else {
            $id = (int) $fila->id;
            if (in_array($fila->generacion, [self::PENDIENTE, self::PROCESANDO], true)) {
                return $id;
            }
            // Una microcapsula nueva trae otra pregunta: la respuesta anterior no vale.
            $DB->update_record('local_chatbot_nucleo_pagina', (object) (['id' => $id, 'generacion' => self::PENDIENTE,
                'ajustes' => $ajustes, 'error' => null, 'rondas' => (int) $fila->rondas + ($ajustes !== '' ? 1 : 0),
                'timemodified' => time()] + ($tipo === 'microcapsula' ? ['respuesta' => null] : [])));
        }
        if ($ajustes !== '') {
            $DB->insert_record('local_chatbot_nucleo_ajuste', (object) ['userid' => $userid, 'courseid' => $courseid,
                'paginaid' => $id, 'elemento' => $elemento !== '' ? $elemento : $tipo, 'motivo' => $ajustes, 'estado' => 'aplicado', 'timecreated' => time(),
                'timemodified' => time()]);
        }
        return $id;
    }

    /**
     * Reintenta una generacion que fallo, con la misma solicitud de ajuste (si la habia) y sin registrarla de nuevo.
     *
     * @param int $id
     * @param int $userid
     * @return bool
     */
    public static function retry(int $id, int $userid): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
        if (!$fila || $fila->generacion !== self::ERROR) {
            return false;
        }
        $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'generacion' => self::PENDIENTE, 'error' => null,
            'timemodified' => time()]);
        return true;
    }

    /**
     * Genera la pagina pendiente (con candado: una sola generacion a la vez por pagina).
     *
     * @param int $id
     * @param int $userid
     * @return string Estado de la generacion.
     */
    public static function run(int $id, int $userid): string {
        global $DB;
        $candado = \core\lock\lock_config::get_lock_factory('local_chatbot_nucleo')->get_lock('pag' . $id, 0);
        if (!$candado) {
            return self::PROCESANDO;
        }
        try {
            $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
            if (!$fila || $fila->generacion !== self::PENDIENTE) {
                return $fila ? (string) $fila->generacion : self::ERROR;
            }
            $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'generacion' => self::PROCESANDO,
                'timemodified' => time()]);
            [$estado, $campos] = self::generate($fila);
            $DB->update_record('local_chatbot_nucleo_pagina', (object) (['id' => $id, 'generacion' => $estado,
                'timemodified' => time()] + $campos));
            return $estado;
        } finally {
            $candado->release();
        }
    }

    /**
     * Llama al modelo para una pagina.
     *
     * @param \stdClass $fila
     * @return array [estado, campos a guardar].
     */
    private static function generate(\stdClass $fila): array {
        global $DB;
        $tarea = self::task_of((string) $fila->tipo);
        if ($tarea === null) {
            return [self::ERROR, ['error' => 'tipo']];
        }
        [, , $unidad, $etapa] = $tarea;
        if (!ai\provider_factory::is_configured()) {
            return [self::ERROR, ['error' => 'sinclave']];
        }
        $perfil = nucleo_perfil::get((int) $fila->userid, (int) $fila->courseid);
        if (!$perfil || !nucleo::profile_complete($perfil->data)) {
            return [self::ERROR, ['error' => 'sinperfil']];
        }
        $c = ['perfil' => pseudonymizer::scrub(nucleo_perfil::to_text($perfil->data)), 'ajustes' => (string) $fila->ajustes,
            'actual' => $fila->contenido ? html_to_text((string) $fila->contenido, 0, false) : ''];
        $huella = [$fila->tipo, (int) $perfil->version];
        $nivel = '';
        $base = '';
        $adjuntos = [];
        if ($fila->tipo === 'bienvenida') {
            $c['calendario'] = self::calendar_text(nucleo_perfil::calendar((string) ($perfil->data['p12'] ?? '')));
        } else {
            $diag = nucleo_diagnostico::get((int) $fila->userid, (int) $fila->courseid);
            if (!$diag || $diag->estado !== nucleo::ENVIADO || !$diag->result) {
                return [self::ERROR, ['error' => 'sindiagnostico']];
            }
            $huella[] = (int) $diag->timesubmitted;
            if ($fila->tipo === 'pdp' || in_array($fila->tipo, self::APOYOS, true)) {
                $r = self::pdp_context($fila, $perfil, $diag->result);
                if (isset($r['error'])) {
                    return [self::ERROR, ['error' => $r['error']]];
                }
                $c = array_merge($c, $r['c']);
                $tarea[0] = $r['tarea'];
            } else if ($fila->tipo === 'diagnostico') {
                $c['diagnostico'] = pseudonymizer::scrub(nucleo_diagnostico::to_text($diag->result, $diag->data));
            } else if ($fila->tipo === 'articulacion') {
                $est = (array) json_decode((string) $fila->estructurado, true);
                $pdp = nucleo_pdp::get((int) $fila->userid, (int) $fila->courseid);
                if (!$pdp || empty($est['efectos'])) {
                    return [self::ERROR, ['error' => 'sinpdp']];
                }
                $c['articulacion'] = self::articulation_text($est, $pdp);
                $huella[] = $base = sha1((string) json_encode($est['efectos']));
            } else if ($fila->tipo === 'proyecto') {
                $r = self::project_context($fila);
                if (isset($r['error'])) {
                    return [self::ERROR, ['error' => $r['error']]];
                }
                $c = array_merge($c, $r['c']);
                $adjuntos = $r['adjuntos'];
                $huella[] = $base = $r['huella'];
            } else {
                $c['unidad'] = self::unit_text($unidad, $diag->result);
                $nivel = nucleo_diagnostico::unit_level($diag->result, $unidad);
                if ($etapa === 3) {
                    $caso = self::get_page((int) $fila->userid, (int) $fila->courseid, nucleo::stage_type($unidad, 2));
                    if (!$caso || $caso->estado !== nucleo::ACEPTADO || trim((string) $caso->contenido) === '') {
                        return [self::ERROR, ['error' => 'sincaso']];
                    }
                    $c['caso'] = html_to_text((string) $caso->contenido, 0, false);
                    $huella[] = $base = self::content_print((string) $caso->contenido);
                    // Especificacion TI, flujo 3: «para la propuesta, el texto de Mi analisis».
                    if (self::plain_text((string) $caso->respuesta) !== '') {
                        $c['analisis'] = self::response_for_prompt((string) $caso->respuesta);
                    }
                }
                if ($etapa === 4) {
                    // Los minicasos deben ser situaciones distintas del caso de la persona (documento 2.9, 5.1).
                    $caso = self::get_page((int) $fila->userid, (int) $fila->courseid, nucleo::stage_type($unidad, 2));
                    if ($caso && trim((string) $caso->contenido) !== '') {
                        $c['caso'] = html_to_text((string) $caso->contenido, 0, false);
                    }
                    if (trim((string) $fila->ajustes) !== '') {
                        // En un ajuste, la version vigente es el quiz completo, con su clave y su realimentacion.
                        $c['actual'] = nucleo_quiz::json(nucleo_quiz::items($fila));
                    }
                }
            }
        }
        $libreria = kb_router::select_known(kb_store::documents(kb_store::AMBITO_NUCLEO), $tarea[0], null)['texto'];
        $contenido = [['role' => 'user', 'parts' => exante::request_parts(self::build_prompt($fila->tipo, $c), $adjuntos, $libreria,
            ux::on('libreriaruta'))]];
        $modelo = ai\provider_factory::get_configured_model();
        $resultado = exante::generate_steady($contenido, self::MAX_SEGUNDOS - 20, $modelo, false);
        if (isset($resultado['error'])) {
            return [self::ERROR, ['error' => 'servicio']];
        }
        if ($etapa === 4) {
            // Si el quiz no cumple los controles, se pide una vez mas, con su propio plazo.
            $pedir = static function(array $c2) use ($fila, $libreria, $modelo): ?string {
                global $DB;
                \core_php_time_limit::raise(self::MAX_SEGUNDOS);
                $DB->set_field('local_chatbot_nucleo_pagina', 'timemodified', time(), ['id' => $fila->id]);
                $r = exante::generate_steady([['role' => 'user', 'parts' => exante::request_parts(self::build_prompt((string) $fila->tipo,
                    $c2), [], $libreria, ux::on('libreriaruta'))]], self::MAX_SEGUNDOS - 20, $modelo, false);
                return isset($r['error']) ? null : gemini_client::extract_text($r);
            };
            return self::apply_quiz($fila, $c, gemini_client::extract_text($resultado), $pedir, $unidad, $nivel, $perfil, $huella,
                (string) $modelo);
        }
        if ($fila->tipo === 'pdp') {
            // Metas redactadas en JSON: el codigo las guarda en cada meta y pide los apoyos.
            return self::apply_goals($fila, gemini_client::extract_text($resultado), $c['pedidas'] ?? [], (string) $modelo);
        }
        if ($fila->tipo === 'articulacion') {
            // Texto y metas en JSON: los cambios los fijo el codigo al revisar el resultado (nucleo_articulacion::scan()).
            $est = (array) json_decode((string) $fila->estructurado, true);
            $propuesta = nucleo_articulacion::parse_proposal(gemini_client::extract_text($resultado), (array) ($est['efectos'] ?? []));
            if ($propuesta === null) {
                return [self::ERROR, ['error' => 'ilegible']];
            }
            $html = diseno::product_html(self::list_spacing(diseno::clean_markdown($propuesta['texto'])));
            $est['propuesta'] = $propuesta;
            return [self::LISTO, ['contenido' => $html, 'estructurado' => json_encode($est, JSON_UNESCAPED_UNICODE),
                'estado' => nucleo::BORRADOR, 'error' => null, 'revisar' => centro_recursos::count_review_marks($html),
                'version' => (int) $fila->version + 1, 'huella' => sha1(implode('|', $huella)),
                'contexto' => json_encode(['nota' => nucleo_perfil::context_note($perfil->data), 'perfilversion' => (int) $perfil->version,
                'base' => $base], JSON_UNESCAPED_UNICODE), 'modelo' => (string) $modelo,
                'promptversion' => self::PROMPT_VERSION . '/' . nucleo_prompt::HUELLA, 'timeaccepted' => 0]];
        }
        if ($fila->tipo === 'proyecto') {
            // Niveles y textos en JSON: el codigo aplica la regla 2, suma, fija el nivel de integracion y arma la pagina.
            $r = self::apply_evaluation($fila, gemini_client::extract_text($resultado), (array) ($diag->result['prioridades'] ?? []));
            if ($r === null) {
                return [self::ERROR, ['error' => 'ilegible']];
            }
            return [self::LISTO, ['contenido' => clean_text($r['html'], FORMAT_HTML), 'estructurado' => json_encode($r['eval'],
                JSON_UNESCAPED_UNICODE), 'estado' => nucleo::BORRADOR, 'error' => null, 'nivel' => null,
                'revisar' => centro_recursos::count_review_marks($r['html']), 'version' => (int) $fila->version + 1,
                'huella' => sha1(implode('|', $huella)), 'contexto' => json_encode(['nota' => nucleo_perfil::context_note($perfil->data),
                'perfilversion' => (int) $perfil->version, 'base' => $base], JSON_UNESCAPED_UNICODE), 'modelo' => (string) $modelo,
                'promptversion' => self::PROMPT_VERSION . '/' . nucleo_prompt::HUELLA, 'timeaccepted' => 0]];
        }
        $markdown = self::list_spacing(diseno::clean_markdown(gemini_client::extract_text($resultado)));
        if (trim($markdown) === '') {
            return [self::ERROR, ['error' => 'ilegible']];
        }
        $extra = [];
        if ($fila->tipo === 'desafiofb') {
            [$markdown, $logro] = nucleo_pdp::parse_achievement($markdown);
            nucleo_pdp::achievement((int) $fila->ref, $logro);
            $extra['logro'] = $logro;
        }
        if ($fila->tipo === 'microcapsula') {
            [$markdown, $extra['correcta']] = self::parse_answer($markdown);
        }
        if (trim((string) $fila->ajustes) !== '') {
            // El asistente explico la regla que impide el ajuste: la pagina queda como estaba y la solicitud, explicada.
            [$markdown, $regla] = self::parse_rule($markdown);
            if ($regla !== null) {
                $extra['regla'] = $regla;
                $ultimo = $DB->get_records('local_chatbot_nucleo_ajuste', ['paginaid' => $fila->id], 'id DESC', 'id', 0, 1);
                if ($ultimo) {
                    $DB->update_record('local_chatbot_nucleo_ajuste', (object) ['id' => reset($ultimo)->id, 'estado' => 'rechazado',
                        'respuesta' => $regla, 'timemodified' => time()]);
                }
            }
        }
        if (in_array($fila->tipo, self::APOYOS, true)) {
            // El apoyo responde a una meta: si la meta cambia despues, la pagina lo avisa y ofrece generarlo de nuevo.
            $base = (string) ($c['base'] ?? '');
        }
        $html = diseno::product_html($markdown);
        $nota = nucleo_perfil::context_note($perfil->data, $nivel !== '' ? get_string('nc_nivel_' . $nivel, 'local_chatbot') : '');
        return [self::LISTO, ['contenido' => $html, 'estado' => nucleo::BORRADOR, 'error' => null, 'nivel' => $nivel ?: null,
            'revisar' => centro_recursos::count_review_marks($html), 'version' => (int) $fila->version + 1,
            'huella' => sha1(implode('|', $huella)), 'contexto' => json_encode(['nota' => $nota,
                'perfilversion' => (int) $perfil->version, 'base' => $base,
                'avisos' => $etapa ? self::stage_warnings($unidad, $etapa, $html) : [],
                // Las marcas publicadas (para el tablero: corregidas ÷ publicadas).
                'marcas' => centro_recursos::count_review_marks($html)] + $extra, JSON_UNESCAPED_UNICODE),
            'modelo' => (string) $modelo, 'promptversion' => self::PROMPT_VERSION . '/' . nucleo_prompt::HUELLA,
            'timeaccepted' => 0]];
    }

    /**
     * Datos del pedido de las paginas del PDP: el PDP (evidencia y metas por redactar) o un apoyo de una meta (la meta, la
     * unidad de su dimension y, en el desafio, los criterios de la rubrica de la dimension; en la realimentacion, el desafio y
     * la entrega).
     *
     * @param \stdClass $fila Pagina.
     * @param \stdClass $perfil Ficha de perfil.
     * @param array $diag Resultado del diagnostico.
     * @return array ['c' => datos del pedido, 'tarea' => tarea de la libreria] o ['error' => codigo].
     */
    private static function pdp_context(\stdClass $fila, \stdClass $perfil, array $diag): array {
        global $DB;
        $pdp = nucleo_pdp::get((int) $fila->userid, (int) $fila->courseid);
        if (!$pdp) {
            return ['error' => 'sinpdp'];
        }
        $preferencia = nucleo_pdp::PREFERENCIAS[$pdp->preferencia] ?? '';
        $c = ['preferencia' => $preferencia];
        $sintesis = $pdp->sintesisdata;
        if ($fila->tipo === 'pdp') {
            // Se redactan las metas sin texto; en un ajuste, la meta que la persona eligio (documento 5, seccion 5, paso 4).
            $elegida = '';
            if (trim((string) $fila->ajustes) !== '') {
                $ultimo = $DB->get_records('local_chatbot_nucleo_ajuste', ['paginaid' => $fila->id], 'id DESC', 'id, elemento', 0, 1);
                $elegida = $ultimo ? (string) reset($ultimo)->elemento : '';
            }
            $pedidas = [];
            foreach (nucleo_pdp::active_goals($pdp) as $m) {
                if ($m->estado !== nucleo_pdp::COMPLETADA && (trim((string) $m->meta) === '' || $m->dimension === $elegida)) {
                    $pedidas[] = (string) $m->dimension;
                }
            }
            if (!$pedidas) {
                return ['error' => 'sinmetas'];
            }
            // El plan vigente: las metas por redactar y las brechas en espera, tal como estan hoy (tras descartes).
            $plan = (array) ($sintesis['plan'] ?? []);
            $plan['metas'] = [];
            $plan['espera'] = [];
            $vigentes = [];
            foreach ($pdp->metas as $m) {
                $d = (string) $m->dimension;
                if (in_array($d, $pedidas, true)) {
                    // El origen de la meta, si no viene de la sintesis (por ejemplo, de la articulacion con los Modulos 2 y 3).
                    $plan['metas'][$d] = ['prioridad' => $m->prioridad, 'apoyo' => $m->apoyo,
                        'origen' => (string) (((array) json_decode((string) $m->fuentes, true))['origen'] ?? '')];
                } else if ($m->estado === nucleo_pdp::ESPERA) {
                    $plan['espera'][$d] = ['prioridad' => $m->prioridad];
                }
                if (!in_array($m->estado, [nucleo_pdp::ESPERA, nucleo_pdp::DESCARTADA], true) && trim((string) $m->meta) !== '') {
                    $vigentes[] = $d . ': ' . trim((string) $m->meta) . ' | evidencia: ' . trim((string) $m->evidencia) . ' | plazo: '
                        . trim((string) $m->plazo);
                }
            }
            $c['pdp'] = 'Preferencia de apoyo: ' . $preferencia . '. Tiempo semanal (P12): '
                . nucleo_perfil::answer_text($perfil->data, 'p12') . ".\n" . nucleo_pdp::to_text((array) ($sintesis['evidencia'] ?? []), $plan);
            $c['pedidas'] = $pedidas;
            // En un ajuste, la version vigente son las metas como estan hoy (la persona pudo editarlas).
            $c['actual'] = $vigentes ? implode("\n", $vigentes) : '';
            return ['c' => $c, 'tarea' => 'n5'];
        }
        $metaid = (int) $fila->ref;
        $m = $pdp->metas[$metaid] ?? null;
        if (!$m || trim((string) $m->meta) === '' || in_array($m->estado, [nucleo_pdp::ESPERA, nucleo_pdp::DESCARTADA], true)) {
            return ['error' => 'sinmeta'];
        }
        $c['base'] = sha1(trim((string) $m->meta));
        $unidad = nucleo_pdp::unit_of((string) $m->dimension);
        $origen = (array) json_decode((string) $m->fuentes, true);
        $c['unidad'] = self::unit_text($unidad, $diag);
        $c['meta'] = $m->dimension . '. ' . (nucleo_instrumento::DIMENSIONES[$m->dimension] ?? '') . ' · prioridad ' . $m->prioridad
            . "\nMeta: " . trim((string) $m->meta) . "\nEvidencia de avance: " . trim((string) $m->evidencia) . ' (' . trim((string) $m->plazo)
            . ")\nEvidencia de origen: " . ($origen['origen'] ?? '') . "\nPreferencia de apoyo: " . $preferencia;
        if ($fila->tipo === 'desafio' || $fila->tipo === 'desafiofb') {
            $c['meta'] .= "\nCriterios de la rúbrica del proyecto de esta dimensión: " . implode(', ', nucleo_pdp::DIM_RUBRICA[$m->dimension] ?? []);
        }
        if ($fila->tipo === 'desafiofb') {
            $desafio = self::get_page((int) $fila->userid, (int) $fila->courseid, 'desafio', $metaid);
            if (!$desafio || self::plain_text((string) $desafio->respuesta) === '') {
                return ['error' => 'sinentrega'];
            }
            $c['desafio'] = html_to_text((string) $desafio->contenido, 0, false);
            $c['entrega'] = self::response_for_prompt((string) $desafio->respuesta);
        }
        return ['c' => $c, 'tarea' => 'n5u' . $unidad];
    }

    /**
     * El resultado, los cambios que calculo la plataforma y el PDP vigente, en texto para el pedido de la propuesta de
     * articulacion (Especificacion TI, flujo 9: «resultado, dimension asociada y PDP vigente»).
     *
     * @param array $est Estructurado de la pagina: resultado y efectos.
     * @param \stdClass $pdp
     * @return string
     */
    public static function articulation_text(array $est, \stdClass $pdp): string {
        $lineas = ['RESULTADO:', pseudonymizer::scrub(nucleo_articulacion::result_text((array) ($est['resultado'] ?? []))), '',
            'CAMBIOS QUE PROPONE LA PLATAFORMA (documento 5, sección 6.2; explíquelos sin cambiarlos):'];
        foreach ((array) ($est['efectos'] ?? []) as $e) {
            $lineas[] = '- ' . nucleo_articulacion::effect_text($e);
        }
        $lineas[] = '';
        $lineas[] = 'PDP VIGENTE (metas):';
        foreach ($pdp->metas as $m) {
            if ($m->estado === nucleo_pdp::DESCARTADA) {
                continue;
            }
            $lineas[] = '- ' . $m->dimension . ' · ' . $m->estado . ' · prioridad ' . $m->prioridad . (trim((string) $m->meta) !== ''
                ? ' · ' . trim((string) $m->meta) . ' (evidencia: ' . trim((string) $m->evidencia) . '; plazo: ' . trim((string) $m->plazo) . ')'
                : '');
        }
        return implode("\n", $lineas);
    }

    /**
     * Datos del pedido de la realimentacion del proyecto (una version enviada): el formulario y la autoevaluacion en texto
     * seudonimizado, los componentes vacios, la evaluacion de la version anterior (en la revisada) y el archivo complementario.
     *
     * @param \stdClass $fila Pagina «proyecto» (ref = id de la version).
     * @return array ['c' => datos, 'adjuntos' => partes, 'huella' => string] o ['error' => codigo].
     */
    private static function project_context(\stdClass $fila): array {
        global $DB;
        $v = $DB->get_record('local_chatbot_nucleo_proyecto', ['id' => (int) $fila->ref, 'userid' => (int) $fila->userid]);
        if (!$v || $v->estado === nucleo::BORRADOR) {
            return ['error' => 'sinproyecto'];
        }
        $datos = (array) json_decode((string) $v->datos, true);
        $texto = 'Versión ' . (int) $v->version . ($v->version > 1 ? ' (versión revisada)' : ' (primera entrega)') . ".\n"
            . nucleo_proyecto::to_text($datos);
        $faltan = nucleo_proyecto::missing_components($datos);
        if ($faltan) {
            $texto .= "\nCOMPONENTES VACÍOS (sus criterios quedan en el nivel inicial, regla 2): criterios " . implode(', ', $faltan) . '.';
        }
        $c = ['proyecto' => pseudonymizer::scrub($texto), 'autoevaluacion' => pseudonymizer::scrub(nucleo_proyecto::self_text($datos))];
        if ((int) $v->version > 1) {
            $previa = $DB->get_record('local_chatbot_nucleo_proyecto', ['userid' => (int) $fila->userid, 'courseid' => (int) $fila->courseid,
                'version' => (int) $v->version - 1]);
            $ev = $previa ? (array) json_decode((string) $previa->evaluacion, true) : [];
            $lineas = [];
            foreach ((array) ($ev['criterios'] ?? []) as $k => $x) {
                $lineas[] = '- ' . $k . '. ' . (nucleo_proyecto_doc::RUBRICA[$k]['nombre'] ?? '') . ': '
                    . (nucleo_pdp::NIVELES_RUBRICA[(int) $x['nivel']] ?? '') . ' (' . (int) $x['nivel'] . ')' . (trim((string) $x['aspecto']) !== ''
                    && $x['aspecto'] !== '—' ? '. Aspecto a mejorar: ' . $x['aspecto'] : '');
            }
            $c['anterior'] = $lineas ? implode("\n", $lineas) : '(sin evaluación anterior)';
        }
        $f = nucleo_proyecto::file((int) $v->id);
        return ['c' => $c, 'adjuntos' => nucleo_proyecto::file_parts((int) $v->id, (string) ($datos['g_archivo'] ?? '')),
            'huella' => sha1((string) $v->datos . ($f ? $f->get_contenthash() : ''))];
    }

    /**
     * Aplica la evaluacion del asistente a la version: regla 2, puntaje, nivel de integracion y pagina de realimentacion.
     *
     * @param \stdClass $fila Pagina «proyecto».
     * @param string|null $texto Respuesta del modelo (JSON).
     * @param string[] $prioridades Prioridades del diagnostico.
     * @return array|null ['eval' => evaluacion, 'html' => pagina] o null si la respuesta no se puede leer.
     */
    private static function apply_evaluation(\stdClass $fila, ?string $texto, array $prioridades): ?array {
        global $DB;
        $eval = nucleo_proyecto::parse_evaluation($texto);
        $v = $DB->get_record('local_chatbot_nucleo_proyecto', ['id' => (int) $fila->ref]);
        if ($eval === null || !$v) {
            return null;
        }
        $datos = (array) json_decode((string) $v->datos, true);
        $eval = nucleo_proyecto::apply_rules($eval, $datos);
        nucleo_proyecto::save_evaluation((int) $v->id, $eval);
        $anterior = null;
        if ((int) $v->version > 1) {
            $previa = $DB->get_record('local_chatbot_nucleo_proyecto', ['userid' => (int) $v->userid, 'courseid' => (int) $v->courseid,
                'version' => (int) $v->version - 1]);
            $anterior = $previa ? (array) json_decode((string) $previa->evaluacion, true) : null;
        }
        return ['eval' => $eval, 'html' => nucleo_proyecto::feedback_html($eval, $datos, (int) $v->version, $anterior, $prioridades)];
    }

    /**
     * Publica el quiz de una unidad (etapa 4): lo revisa con el codigo (nucleo_quiz::review()), pide una version corregida si
     * no cumple los controles y guarda los items. Con intentos ya registrados, la etapa sigue confirmada.
     *
     * @param \stdClass $fila Pagina uXe4.
     * @param array $c Datos del pedido.
     * @param string|null $texto Respuesta del modelo (JSON).
     * @param callable $pedir Pide otra version: function(array $c): ?string.
     * @param int $unidad
     * @param string $nivel Nivel de la unidad.
     * @param \stdClass $perfil
     * @param array $huella
     * @param string $modelo
     * @return array [estado, campos de la pagina].
     */
    private static function apply_quiz(\stdClass $fila, array $c, ?string $texto, callable $pedir, int $unidad, string $nivel,
            \stdClass $perfil, array $huella, string $modelo): array {
        global $DB;
        $vigentes = nucleo_quiz::items($fila);
        $q = nucleo_quiz::review($texto, $unidad);
        $corregido = false;
        $regla = null;
        if ($q !== null && $q['regla'] !== null && trim((string) $fila->ajustes) !== '' && $vigentes) {
            // El asistente explico la regla que impide el ajuste: el quiz queda como estaba y la solicitud, explicada.
            $regla = $q['regla'];
            $q = ['items' => $vigentes, 'regla' => $regla, 'problemas' => nucleo_quiz::issues($vigentes, $unidad)];
            $ultimo = $DB->get_records('local_chatbot_nucleo_ajuste', ['paginaid' => $fila->id], 'id DESC', 'id', 0, 1);
            if ($ultimo) {
                $DB->update_record('local_chatbot_nucleo_ajuste', (object) ['id' => reset($ultimo)->id, 'estado' => 'rechazado',
                    'respuesta' => $regla, 'timemodified' => time()]);
            }
        } else {
            $correcciones = nucleo_quiz::corrections_text($q === null ? ['estructura' => []] : $q['problemas']);
            if ($correcciones !== '') {
                $segunda = nucleo_quiz::review($pedir($c + ['correcciones' => $correcciones, 'quiz_anterior' => $q !== null
                    ? nucleo_quiz::json($q['items']) : \core_text::substr((string) $texto, 0, 20000)]), $unidad);
                $corregido = $segunda !== null;
                $q = nucleo_quiz::better($q, $segunda);
            }
        }
        if ($q === null) {
            return [self::ERROR, ['error' => 'quiz']];
        }
        $avisos = [];
        foreach (array_keys($q['problemas']) as $k) {
            $avisos[] = 'quiz_' . $k;
        }
        $intentos = $DB->record_exists('local_chatbot_nucleo_intento', ['paginaid' => $fila->id]);
        $nota = nucleo_perfil::context_note($perfil->data, $nivel !== '' ? get_string('nc_nivel_' . $nivel, 'local_chatbot') : '');
        return [self::LISTO, ['contenido' => nucleo_quiz::html($q['items']), 'estructurado' => json_encode(['items' => $q['items']],
            JSON_UNESCAPED_UNICODE), 'estado' => $intentos ? nucleo::ACEPTADO : nucleo::BORRADOR, 'error' => null,
            'nivel' => $nivel ?: null, 'revisar' => 0,
            // Si el quiz no cambio (regla), los intentos registrados siguen correspondiendo a esta version.
            'version' => (int) $fila->version + ($regla !== null ? 0 : 1), 'huella' => sha1(implode('|', $huella)),
            'contexto' => json_encode(['nota' => $nota, 'perfilversion' => (int) $perfil->version, 'base' => '', 'avisos' => $avisos,
                'marcas' => 0, 'corregido' => $corregido] + ($regla !== null ? ['regla' => $regla] : []), JSON_UNESCAPED_UNICODE),
            'modelo' => $modelo, 'promptversion' => self::PROMPT_VERSION . '/' . nucleo_prompt::HUELLA]
            + ($intentos ? [] : ['timeaccepted' => 0])];
    }

    /**
     * Guarda las metas que redacto el asistente y pide el apoyo de cada meta nueva.
     *
     * @param \stdClass $fila Pagina «pdp».
     * @param string|null $texto Respuesta del modelo (JSON).
     * @param string[] $pedidas
     * @param string $modelo
     * @return array [estado, campos de la pagina].
     */
    private static function apply_goals(\stdClass $fila, ?string $texto, array $pedidas, string $modelo): array {
        global $DB;
        $r = nucleo_pdp::parse_goals($texto, $pedidas);
        if ($r === null) {
            return [self::ERROR, ['error' => 'ilegible']];
        }
        $pdp = nucleo_pdp::get((int) $fila->userid, (int) $fila->courseid);
        $sintesis = $pdp->sintesisdata;
        $html = '<ul>';
        foreach ($pdp->metas as $m) {
            if (!isset($r['metas'][$m->dimension]) || in_array($m->estado, [nucleo_pdp::ESPERA, nucleo_pdp::DESCARTADA], true)) {
                continue;
            }
            $x = $r['metas'][$m->dimension];
            // Una meta que el asistente vuelve a redactar se acepta de nuevo.
            unset($sintesis['aceptadas'][$m->id]);
            $DB->update_record('local_chatbot_nucleo_meta', (object) ['id' => $m->id, 'meta' => $x['meta'], 'evidencia' => $x['evidencia'],
                'plazo' => $x['plazo'], 'timemodified' => time()]);
            $html .= '<li><strong>' . s($m->dimension) . '</strong>: ' . s($x['meta']) . '</li>';
            if ($m->apoyo && !self::get_page((int) $fila->userid, (int) $fila->courseid, (string) $m->apoyo, (int) $m->id)) {
                self::request((int) $fila->userid, (int) $fila->courseid, (string) $m->apoyo, (int) $m->id);
            }
        }
        $sintesis['fortalezas'] = $r['fortalezas'] + (array) ($sintesis['fortalezas'] ?? []);
        $DB->update_record('local_chatbot_nucleo_pdp', (object) ['id' => $pdp->id,
            'sintesis' => json_encode($sintesis, JSON_UNESCAPED_UNICODE), 'timemodified' => time()]);
        nucleo_pdp::add_version((int) $pdp->id, 'El asistente redacta la(s) meta(s) ' . implode(', ', array_keys($r['metas'])) . '.',
            trim((string) $fila->ajustes) !== '' ? 'Solicitud de ajuste: ' . trim((string) $fila->ajustes) : 'Propuesta del asistente.',
            'Evidencia del módulo.', 'asistente');
        $todo = implode(' ', array_map(static function($x) {
            return implode(' ', $x);
        }, $r['metas']));
        return [self::LISTO, ['contenido' => $html . '</ul>', 'estructurado' => json_encode($r, JSON_UNESCAPED_UNICODE),
            'estado' => nucleo::BORRADOR, 'error' => null, 'revisar' => centro_recursos::count_review_marks($todo),
            'version' => (int) $fila->version + 1, 'modelo' => $modelo,
            'promptversion' => self::PROMPT_VERSION . '/' . nucleo_prompt::HUELLA, 'timeaccepted' => 0]];
    }

    /**
     * Confirma o corrige una marca [REVISAR] de una pagina y lleva la cuenta para el tablero (calidad del agente).
     *
     * @param int $id Pagina.
     * @param int $userid
     * @param int $indice Marca (desde 0, en orden de aparicion).
     * @param string $correccion Texto que reemplaza la marca; vacio para confirmar el dato y quitar la marca.
     * @return bool
     */
    public static function resolve_mark(int $id, int $userid, int $indice, string $correccion = ''): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
        if (!$fila) {
            return false;
        }
        $nuevo = centro_recursos::resolve_mark((string) $fila->contenido, $indice, $correccion);
        if ($nuevo === null) {
            return false;
        }
        $corrige = trim($correccion) !== '';
        $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'contenido' => clean_text($nuevo, FORMAT_HTML),
            'revisar' => centro_recursos::count_review_marks($nuevo),
            'revisar_ok' => (int) $fila->revisar_ok + ($corrige ? 0 : 1),
            'revisar_mod' => (int) $fila->revisar_mod + ($corrige ? 1 : 0), 'timemodified' => time()]);
        return true;
    }

    /**
     * La persona edita el producto de una pagina con el editor de Moodle (editable()). Se guarda el HTML limpio, se recuentan las
     * marcas [REVISAR] y se anota la edicion (para el tablero: uso de las secciones editables). La pagina conserva su estado: si
     * era el caso de una unidad, la propuesta de solucion avisa que el caso cambio.
     *
     * @param int $id
     * @param int $userid
     * @param string $html
     * @return bool
     */
    public static function edit(int $id, int $userid, string $html): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
        $html = trim(clean_text($html, FORMAT_HTML));
        if (!$fila || $fila->generacion !== self::LISTO || !self::editable((string) $fila->tipo) || self::plain_text($html) === '') {
            return false;
        }
        if (preg_replace('/\s+/u', ' ', $html) === preg_replace('/\s+/u', ' ', trim((string) $fila->contenido))) {
            // El producto va en el editor en cada envio (Guardar, Aceptar, ajustes): sin cambios, no se toca.
            return true;
        }
        $ctx = (array) json_decode((string) $fila->contexto, true);
        if (self::changed((string) $fila->contenido, $html)) {
            // Solo un cambio del texto cuenta como edicion (tablero); el formato que el editor agrega, no.
            $ctx['editada'] = time();
            $ctx['ediciones'] = (int) ($ctx['ediciones'] ?? 0) + 1;
        }
        $DB->update_record('local_chatbot_nucleo_pagina', (object) ['id' => $id, 'contenido' => $html,
            'revisar' => centro_recursos::count_review_marks($html), 'contexto' => json_encode($ctx, JSON_UNESCAPED_UNICODE),
            'timemodified' => time()]);
        return true;
    }

    /**
     * Si el texto del editor cambia el producto guardado: se compara el texto, con los espacios normalizados, para que el
     * formato que el editor agrega al reenviar el mismo contenido no cuente como una edicion. Funcion pura.
     *
     * @param string $antes
     * @param string $despues
     * @return bool
     */
    public static function changed(string $antes, string $despues): bool {
        return self::plain_text($antes) !== self::plain_text($despues);
    }

    /**
     * Huella del texto de una pagina (la propuesta de solucion guarda la del caso al que responde): solo el texto, para que el
     * formato que agrega el editor no la cambie. Funcion pura.
     *
     * @param string $html
     * @return string
     */
    public static function content_print(string $html): string {
        return sha1(self::plain_text($html));
    }

    /**
     * Si una huella guardada corresponde al texto vigente: acepta la huella del texto y la antigua (sha1 del HTML, antes de la
     * v1.47.0). Funcion pura.
     *
     * @param string $huella
     * @param string $html
     * @return bool
     */
    public static function same_print(string $huella, string $html): bool {
        return $huella === self::content_print($html) || $huella === sha1($html);
    }

    /**
     * Pedido de «Pedir lo que falta al asistente»: los avisos de la revision automatica, en una solicitud de ajuste. Funcion pura.
     *
     * @param string[] $avisos Textos de los avisos.
     * @return string '' si no hay avisos.
     */
    public static function missing_request(array $avisos): string {
        $avisos = array_values(array_filter(array_map('trim', $avisos), 'strlen'));
        return $avisos ? 'Corrija lo siguiente, que la plataforma encontró al revisar el formato de la página: '
            . implode(' ', $avisos) : '';
    }

    /**
     * Acepta una pagina (la persona la confirma) o guarda su seccion editable.
     *
     * @param int $id
     * @param int $userid
     * @param string|null $respuesta Seccion editable (null: no se toca).
     * @param bool $acepta
     * @return bool
     */
    public static function save(int $id, int $userid, ?string $respuesta, bool $acepta): bool {
        global $DB;
        $fila = $DB->get_record('local_chatbot_nucleo_pagina', ['id' => $id, 'userid' => $userid]);
        if (!$fila || $fila->generacion !== self::LISTO) {
            return false;
        }
        $cambios = ['id' => $id, 'timemodified' => time()];
        if ($respuesta !== null) {
            // Seccion editable con el editor de Moodle (el mismo mecanismo de los Modulos 2 y 3): HTML limpio; vacia si no tiene
            // texto. Una seccion sin etiquetas (texto antiguo) se guarda tal cual.
            $respuesta = trim($respuesta);
            if (self::plain_text($respuesta) === '') {
                $respuesta = '';
            } else if (strpos($respuesta, '<') !== false) {
                $respuesta = trim(clean_text($respuesta, FORMAT_HTML));
            }
            $cambios['respuesta'] = \core_text::substr($respuesta, 0, 20000);
        }
        if ($acepta) {
            $cambios['estado'] = nucleo::ACEPTADO;
            $cambios['timeaccepted'] = time();
        }
        $DB->update_record('local_chatbot_nucleo_pagina', (object) $cambios);
        return true;
    }
}
