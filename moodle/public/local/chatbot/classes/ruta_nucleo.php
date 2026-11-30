<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

/**
 * Barra «Su ruta del Modulo 1» del Nucleo del Ecosistema: las seis pestanas con su estado, «Esta aqui», un resumen y el
 * proximo paso, con el mismo estilo que las rutas de los Modulos 2 y 3.
 *
 * Reglas de progresion (Arquitectura, seccion 2.1): las pestanas se recorren en orden y cada una se habilita al completar la
 * anterior; se puede volver a cualquier pestana completada. Pestana 1: ficha de perfil completa y condiciones aceptadas.
 * 2: diagnostico enviado. 3: las cuatro unidades, en orden; una unidad se completa al responder su quiz. 4: proyecto con
 * realimentacion. 5: PDP validado. El modulo se cierra con el proyecto realimentado y el PDP validado; la pestana 6 queda
 * abierta despues del cierre y nunca se da por terminada (el PDP se sigue actualizando con los Modulos 2 y 3).
 *
 * model() es funcion pura y la ejercita cli/verificar_nucleo.php; state() lee la base y render() arma el HTML.
 */
class ruta_nucleo {

    /**
     * Modelo de la ruta.
     *
     * @param array $e perfil (bool), diagnostico (bool), etapas (unidad => int[] etapas aceptadas), unidades (int[] unidades
     *        con el quiz respondido), proyecto (bool), pdp (bool), y la pantalla: pestana (1..6) y unidad (0 o 1..4).
     * @return array pasos (1..6 => done, here, locked, avance), unidades (1..4 => done, locked), cerrado (bool),
     *         resumen [clave, a] y siguiente [clave, a, pestana, unidad].
     */
    public static function model(array $e): array {
        $perfil = !empty($e['perfil']);
        $diag = $perfil && !empty($e['diagnostico']);
        $completas = array_values(array_unique(array_map('intval', (array) ($e['unidades'] ?? []))));
        $unidades = [];
        $todas = $diag;
        for ($u = 1; $u <= nucleo::UNIDADES; $u++) {
            $hecha = $diag && in_array($u, $completas, true);
            $abierta = $diag && ($u === 1 || in_array($u - 1, $completas, true));
            $unidades[$u] = ['done' => $hecha && $abierta, 'locked' => !$abierta];
            $todas = $todas && $unidades[$u]['done'];
        }
        $hechasu = count(array_filter($unidades, static function($x) {
            return $x['done'];
        }));
        $proyecto = $todas && !empty($e['proyecto']);
        $pdp = $proyecto && !empty($e['pdp']);

        $hecho = [1 => $perfil, 2 => $diag, 3 => $todas, 4 => $proyecto, 5 => $pdp, 6 => false];
        $pantalla = max(1, min(6, (int) ($e['pestana'] ?? 1)));
        $pasos = [];
        foreach (nucleo::PESTANAS as $n => $clave) {
            $bloqueada = $n > 1 && !$hecho[$n - 1];
            $pasos[$n] = ['done' => $hecho[$n], 'locked' => $bloqueada, 'here' => $n === $pantalla,
                'avance' => ($n === 3 && !$bloqueada && !$todas) ? $hechasu . '/' . nucleo::UNIDADES : ''];
        }

        // Proximo paso: lo primero que falta, en orden.
        if (!$perfil) {
            $siguiente = ['nc_next_perfil', null, 1, 0];
        } else if (!$diag) {
            $siguiente = ['nc_next_diag', null, 2, 0];
        } else if (!$todas) {
            $u = 1;
            while ($u <= nucleo::UNIDADES && $unidades[$u]['done']) {
                $u++;
            }
            $aceptadas = array_map('intval', (array) (($e['etapas'] ?? [])[$u] ?? []));
            $etapa = 0;
            foreach ([1, 2, 3] as $k) {
                if (!in_array($k, $aceptadas, true)) {
                    $etapa = $k;
                    break;
                }
            }
            $siguiente = $etapa ? ['nc_next_etapa', (object) ['unidad' => $u, 'etapa' => $etapa], 3, $u]
                : ['nc_next_quiz', (object) ['unidad' => $u], 3, $u];
        } else if (!$proyecto) {
            $siguiente = ['nc_next_proyecto', null, 4, 0];
        } else if (!$pdp) {
            $siguiente = ['nc_next_pdp', null, 5, 0];
        } else {
            $siguiente = ['nc_next_articulacion', null, 6, 0];
        }

        $cerrado = $proyecto && $pdp;
        if ($cerrado) {
            $resumen = ['nc_summary_cerrado', null];
        } else if ($pasos[$pantalla]['locked']) {
            $resumen = ['nc_summary_locked', null];
        } else if ($pasos[$pantalla]['done']) {
            $resumen = ['nc_summary_done', null];
        } else {
            $resumen = ['nc_summary_pending', null];
        }
        return ['pasos' => $pasos, 'unidades' => $unidades, 'cerrado' => $cerrado, 'resumen' => $resumen,
            'siguiente' => $siguiente];
    }

    /**
     * Estado de la persona, leido de las tablas del Nucleo.
     *
     * @param int $userid
     * @param int $courseid
     * @return array Entrada de model() sin la pantalla.
     */
    public static function state(int $userid, int $courseid): array {
        global $DB;
        $donde = ['userid' => $userid, 'courseid' => $courseid];
        $perfil = $DB->get_record('local_chatbot_nucleo_perfil', $donde);
        $datos = $perfil ? (array) json_decode((string) $perfil->datos, true) : [];
        $perfilok = $perfil && nucleo::profile_complete($datos)
            && nucleo::conditions_current((int) $perfil->timeconditions, (string) $perfil->condiciones, profile::disclosure_version());

        $etapas = [];
        foreach ($DB->get_records_select('local_chatbot_nucleo_pagina', "userid = ? AND courseid = ? AND estado = ? AND "
                . $DB->sql_like('tipo', '?'), [$userid, $courseid, nucleo::ACEPTADO, 'u_e_'], '', 'id, tipo') as $p) {
            if (preg_match('/^u([1-4])e([1-4])$/', (string) $p->tipo, $m)) {
                $etapas[(int) $m[1]][] = (int) $m[2];
            }
        }
        $unidades = array_map('intval', $DB->get_fieldset_select('local_chatbot_nucleo_intento', 'DISTINCT unidad',
            'userid = ? AND courseid = ? AND numero = 1', [$userid, $courseid]));

        return [
            'perfil' => $perfilok,
            'diagnostico' => $DB->record_exists('local_chatbot_nucleo_diag', $donde + ['estado' => nucleo::ENVIADO]),
            'etapas' => $etapas,
            'unidades' => $unidades,
            'proyecto' => $DB->record_exists('local_chatbot_nucleo_proyecto', $donde + ['estado' => nucleo::EVALUADO]),
            'pdp' => $DB->record_exists('local_chatbot_nucleo_pdp', $donde + ['estado' => nucleo::VALIDADO]),
        ];
    }

    /**
     * La barra en HTML.
     *
     * @param int $courseid
     * @param array $modelo Resultado de model().
     * @return string
     */
    public static function render_model(int $courseid, array $modelo): string {
        $url = static function(int $pestana, int $unidad = 0) use ($courseid): \moodle_url {
            return new \moodle_url('/local/chatbot/nucleo.php', ['courseid' => $courseid, 'pestana' => $pestana]
                + ($unidad ? ['unidad' => $unidad] : []));
        };
        $items = '';
        foreach ($modelo['pasos'] as $n => $p) {
            $clase = $p['here'] ? 'is-here' : ($p['done'] ? 'is-done' : ($p['locked'] ? 'is-locked' : 'is-pending'));
            $clase .= $p['done'] ? ' is-complete' : '';
            $contenido = '<span class="chatbot-routebar-dot">' . ($p['done'] ? '✓' : ($p['locked'] ? '🔒' : $n)) . '</span>'
                . '<span class="chatbot-routebar-label">' . get_string('nc_tab' . $n, 'local_chatbot') . '</span>'
                . ($p['avance'] !== '' ? '<span class="chatbot-routebar-optional">'
                    . get_string('nc_avance_unidades', 'local_chatbot', $p['avance']) . '</span>' : '')
                . ($p['here'] ? '<span class="chatbot-routebar-here">' . get_string('nc_here', 'local_chatbot') . '</span>' : '');
            $enlace = $p['locked']
                ? '<span title="' . s(get_string('nc_locked_hint', 'local_chatbot')) . '">' . $contenido . '</span>'
                : '<a href="' . $url($n)->out() . '"' . ($p['here'] ? ' aria-current="step"' : '') . '>' . $contenido . '</a>';
            $items .= '<li class="chatbot-routebar-step ' . $clase . '">' . $enlace . '</li>';
        }
        [$clave, $a] = $modelo['resumen'];
        [$sclave, $sa, $spestana, $sunidad] = $modelo['siguiente'];
        $siguiente = '<div class="chatbot-nextaction"><span class="chatbot-nextaction-label">👉 '
            . get_string('na_label', 'local_chatbot') . ':</span> <strong>' . s(self::next_text($modelo['siguiente']))
            . '</strong> <a class="btn btn-sm btn-primary ms-1 chatbot-nextaction-go" href="' . $url($spestana, $sunidad)->out()
            . '">' . get_string('na_go', 'local_chatbot') . '</a></div>';
        return '<nav class="chatbot-routebar chatbot-routebar-m2" aria-label="' . s(get_string('nc_route_title', 'local_chatbot')) . '">'
            . '<div class="chatbot-routebar-title">' . get_string('nc_route_title', 'local_chatbot') . '</div>'
            . '<ol class="chatbot-routebar-steps">' . $items . '</ol>'
            . '<p class="chatbot-routebar-summary">' . s(get_string($clave, 'local_chatbot', $a)) . '</p>'
            . $siguiente . '</nav>';
    }

    /**
     * El boton «Avanzar a …» del pie de una pantalla, como en las etapas de los Modulos 2 y 3: la etapa siguiente de la unidad,
     * la unidad siguiente despues del quiz o la pestana siguiente. Se habilita cuando lo que sigue ya esta abierto. Funcion pura.
     *
     * @param array $estado Entrada de model() (state()).
     * @param int $pestana 1 a 6.
     * @param int $unidad Unidad en la pestana 3 (0 si no hay).
     * @param int $etapa Etapa en la pestana 3 (0 si no hay).
     * @return array|null ['clave', 'a', 'pestana', 'unidad', 'etapa', 'abierto', 'bloqueo'] o null si no hay pantalla siguiente.
     */
    public static function next_screen(array $estado, int $pestana, int $unidad = 0, int $etapa = 0): ?array {
        $modelo = self::model($estado);
        $ir = static function(string $clave, $a, int $p, int $u, int $e, bool $abierto, string $bloqueo): array {
            return ['clave' => $clave, 'a' => $a, 'pestana' => $p, 'unidad' => $u, 'etapa' => $e, 'abierto' => $abierto,
                'bloqueo' => $bloqueo];
        };
        if ($pestana === 3 && $unidad >= 1 && $unidad <= nucleo::UNIDADES && $etapa >= 1 && $etapa <= 4) {
            if ($etapa < 4) {
                $aceptadas = array_map('intval', (array) (($estado['etapas'] ?? [])[$unidad] ?? []));
                return $ir('nc_avanzar_etapa', get_string('nc_stage' . ($etapa + 1), 'local_chatbot'), 3, $unidad, $etapa + 1,
                    in_array($etapa, $aceptadas, true), 'nc_avanzar_bloq_etapa');
            }
            if ($unidad < nucleo::UNIDADES) {
                return $ir('nc_avanzar_unidad', $unidad + 1, 3, $unidad + 1, 0, !$modelo['unidades'][$unidad + 1]['locked'],
                    'nc_avanzar_bloq_quiz');
            }
            return $ir('nc_avanzar_pestana', get_string('nc_tab4', 'local_chatbot'), 4, 0, 0, !$modelo['pasos'][4]['locked'],
                'nc_avanzar_bloq_quiz');
        }
        if ($pestana < 1 || $pestana >= 6) {
            return null;
        }
        return $ir('nc_avanzar_pestana', get_string('nc_tab' . ($pestana + 1), 'local_chatbot'), $pestana + 1, 0, 0,
            !$modelo['pasos'][$pestana + 1]['locked'], 'nc_avanzar_bloq_pestana');
    }

    /**
     * Texto del proximo paso, con el nombre de la etapa cuando corresponde.
     *
     * @param array $siguiente [clave, a, pestana, unidad] de model().
     * @return string
     */
    public static function next_text(array $siguiente): string {
        [$clave, $a] = $siguiente;
        if ($clave === 'nc_next_etapa') {
            $a = (object) ['unidad' => $a->unidad, 'etapa' => get_string('nc_stage' . $a->etapa, 'local_chatbot')];
        }
        return get_string($clave, 'local_chatbot', $a);
    }

    /**
     * La barra de la persona en una pantalla.
     *
     * @param int $userid
     * @param int $courseid
     * @param int $pestana
     * @param int $unidad
     * @return string
     */
    public static function render(int $userid, int $courseid, int $pestana, int $unidad = 0): string {
        return self::render_model($courseid, self::model(self::state($userid, $courseid)
            + ['pestana' => $pestana, 'unidad' => $unidad]));
    }
}
