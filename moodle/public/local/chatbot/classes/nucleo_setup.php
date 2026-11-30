<?php
namespace local_chatbot;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/modulo2_setup.php');
require_once(__DIR__ . '/modulo3_setup.php');

/**
 * Preparacion de un curso para el Modulo 1 «Nucleo del Ecosistema» (cli/configurar_nucleo.php): al final de cada una de sus
 * seis pestanas, ubicadas por el nombre de la seccion y no por su numero, una etiqueta con el boton a la pestana del asistente
 * (nucleo.php?pestana=N). Mismo patron que modulo3_setup: reconoce su etiqueta por el comentario «<!-- BOTON NUCLEO N -->» y,
 * si el texto del cliente ya trae un boton con ese texto, enlaza ese en vez de agregar otro. El contenido de las pestanas es
 * del cliente y no se toca.
 *
 * Los textos de los botones son provisionales hasta que el cliente los defina (plan, pregunta 6).
 * Todo aqui es puro salvo lo que se indica; lo ejercita cli/verificar_nucleo.php.
 */
class nucleo_setup {

    /** @var string[] Inicio del nombre de la seccion de cada pestana, sin tildes y en minusculas (curso 10 del cliente). */
    const PATRONES = [1 => 'bienvenida', 2 => 'diagnostico', 3 => 'ruta formativa', 4 => 'proyecto integrador', 5 => 'pdp',
        6 => 'articulacion'];

    /** @var string[] Texto del boton de cada pestana (provisional). */
    const BOTONES = [
        1 => 'Completar la ficha de perfil',
        2 => 'Responder el diagnóstico autoaplicado',
        3 => 'Ir a la ruta formativa base',
        4 => 'Ir al proyecto integrador',
        5 => 'Ir al plan de desarrollo profesional',
        6 => 'Ir a la articulación con los Módulos 2 y 3',
    ];

    /**
     * Nombre de seccion en minusculas y sin tildes, con espacios simples.
     *
     * @param string $nombre
     * @return string
     */
    public static function normalize(string $nombre): string {
        $t = mb_strtolower(trim($nombre), 'UTF-8');
        $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return (string) preg_replace('/\s+/u', ' ', $t);
    }

    /**
     * Seccion donde va el boton de cada pestana: la ultima subseccion de la pestana (con pestanas, lo que va al final se pone
     * ahi y no en la seccion de la pestana, que se muestra arriba), o la propia seccion si no tiene subsecciones.
     *
     * @param array $secciones numero => ['name' => string, 'level' => int].
     * @return array 1..6 => numero de seccion o null si el curso no tiene esa pestana.
     */
    public static function target_sections(array $secciones): array {
        ksort($secciones);
        $salida = [];
        foreach (self::tab_sections($secciones) as $n => $inicio) {
            if ($inicio === null) {
                $salida[$n] = null;
                continue;
            }
            $ultima = $inicio;
            $nivel = (int) $secciones[$inicio]['level'];
            foreach ($secciones as $num => $s) {
                if ($num <= $inicio) {
                    continue;
                }
                if ((int) $s['level'] <= $nivel) {
                    break;
                }
                $ultima = (int) $num;
            }
            $salida[$n] = $ultima;
        }
        return $salida;
    }

    /**
     * Seccion de cada pestana (la que lleva su nombre): es la que se restringe (Especificacion TI, seccion 2: «Se habilita
     * cuando…») y la que recibe la actividad de su hito. Funcion pura.
     *
     * @param array $secciones numero => ['name' => string, 'level' => int].
     * @return array 1..6 => numero de seccion o null si el curso no tiene esa pestana.
     */
    public static function tab_sections(array $secciones): array {
        ksort($secciones);
        $salida = [];
        foreach (self::PATRONES as $n => $patron) {
            $salida[$n] = null;
            foreach ($secciones as $num => $s) {
                if (strpos(self::normalize((string) $s['name']), $patron) === 0) {
                    $salida[$n] = (int) $num;
                    break;
                }
            }
        }
        return $salida;
    }

    /**
     * Marca de la etiqueta del boton de una pestana.
     *
     * @param int $n
     * @return string
     */
    public static function mark(int $n): string {
        return 'BOTON NUCLEO ' . $n;
    }

    /**
     * Que hacer en cada pestana: crear la etiqueta del boton, actualizar su enlace, enlazar el boton del cliente o nada.
     *
     * @param array $secciones numero => ['name' => string, 'level' => int].
     * @param array $items Lista de ['seccion' => int, 'tipo' => 'label'|'resumen', 'id' => int, 'html' => string].
     * @param array $urls 1..6 => URL de la pestana del asistente.
     * @return array Lista de ['pestana', 'seccion', 'accion' (crear, actualizar, enlazar, ok, sin_seccion), 'tipo', 'id', 'html'].
     */
    public static function plan(array $secciones, array $items, array $urls): array {
        $destinos = self::target_sections($secciones);
        $acciones = [];
        foreach (self::BOTONES as $n => $texto) {
            $seccion = $destinos[$n];
            $url = (string) ($urls[$n] ?? '');
            $marca = self::mark($n);
            if ($seccion === null || $url === '') {
                $acciones[] = ['pestana' => $n, 'seccion' => $seccion, 'accion' => 'sin_seccion', 'tipo' => null, 'id' => null,
                    'html' => null];
                continue;
            }
            $hubo = false;
            foreach ($items as $item) {
                if ((int) $item['seccion'] !== $seccion) {
                    continue;
                }
                $html = (string) $item['html'];
                if ($item['tipo'] === 'label' && strpos($html, '<!-- ' . $marca . ' -->') !== false) {
                    $nuevo = modulo3_setup::button_html($url, $texto, $marca);
                    $hubo = true;
                    $acciones[] = ['pestana' => $n, 'seccion' => $seccion, 'accion' => $nuevo === $html ? 'ok' : 'actualizar',
                        'tipo' => 'label', 'id' => (int) $item['id'], 'html' => $nuevo === $html ? null : $nuevo];
                } else if (modulo2_setup::has_anchor($html, $texto)) {
                    $nuevo = modulo2_setup::link_anchor($html, $texto, $url);
                    $hubo = true;
                    $acciones[] = ['pestana' => $n, 'seccion' => $seccion, 'accion' => $nuevo === $html ? 'ok' : 'enlazar',
                        'tipo' => $item['tipo'], 'id' => (int) $item['id'], 'html' => $nuevo === $html ? null : $nuevo];
                }
            }
            if (!$hubo) {
                $acciones[] = ['pestana' => $n, 'seccion' => $seccion, 'accion' => 'crear', 'tipo' => 'label', 'id' => null,
                    'html' => modulo3_setup::button_html($url, $texto, $marca)];
            }
        }
        return $acciones;
    }
}
