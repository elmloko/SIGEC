<?php

defined('SYSPATH') or die('No direct script access.');

/**
 * Destinatarios "A" de un documento (sin limite de personas).
 *
 * El primero se guarda en documentos.nombre_destinatario / cargo_destinatario, como siempre, para que las
 * bandejas, busquedas y documentos antiguos sigan funcionando. Del 2 en adelante van en documentos_destinatarios.
 */
class Paras {
    /**
     * Destinatarios adicionales (sin el primero): array(array('nombre' => .., 'cargo' => ..), ...)
     */
    public static function extra($documento)
    {
        if (!$documento->id) {
            return array();
        }
        return DB::query(Database::SELECT, 'SELECT nombre, cargo FROM documentos_destinatarios
                WHERE id_documento = :id ORDER BY orden')
                ->param(':id', (int) $documento->id)
                ->execute()->as_array();
    }

    /**
     * Lee del formulario (destinatario / cargo_des, destinatario2 / cargo_des2, ...).
     * Devuelve array($primero, $adicionales); si la primera fila quedo sin nombre, sube la siguiente.
     */
    public static function del_post($post)
    {
        $primero = array('nombre' => Arr::get($post, 'destinatario', ''), 'cargo' => Arr::get($post, 'cargo_des', ''));
        $extra = array();
        for ($i = 2; isset($post['destinatario' . $i]); $i++) {
            $nombre = trim(Arr::get($post, 'destinatario' . $i, ''));
            if ($nombre != '') {
                $extra[] = array('nombre' => $nombre, 'cargo' => trim(Arr::get($post, 'cargo_des' . $i, '')));
            }
        }
        if (trim($primero['nombre']) == '' && $extra) {
            $primero = array_shift($extra);
        }
        return array($primero, $extra);
    }

    /**
     * Guarda los destinatarios adicionales (el documento ya debe estar guardado).
     */
    public static function guardar_extra($documento, $extra)
    {
        if (!$documento->id) {
            return;
        }
        DB::delete('documentos_destinatarios')->where('id_documento', '=', (int) $documento->id)->execute();
        $orden = 2;
        foreach ($extra as $p) {
            DB::insert('documentos_destinatarios', array('id_documento', 'orden', 'nombre', 'cargo'))
                    ->values(array((int) $documento->id, $orden++, $p['nombre'], $p['cargo']))
                    ->execute();
        }
    }

    /**
     * Agrega los destinatarios adicionales a la plantilla Word ya cargada: repite los parrafos que van
     * desde [a.destinatario] hasta [a.cargod] (mas la linea en blanco siguiente) una vez por persona.
     * Debe llamarse despues de LoadTemplate y antes de MergeBlock('a'). $xml es $TBS->Source.
     */
    public static function en_plantilla($xml, $extra)
    {
        $a = strpos($xml, '[a.destinatario');
        $b = strpos($xml, '[a.cargod');
        if (!$extra || $a === FALSE || $b === FALSE || $b < $a
                || !preg_match_all('#<w:p[ >]#', substr($xml, 0, $a), $m, PREG_OFFSET_CAPTURE)) {
            return $xml;
        }
        $ultimo = end($m[0]);
        $inicio = $ultimo[1];
        $fin = strpos($xml, '</w:p>', $b) + 6;
        $bloque = substr($xml, $inicio, $fin - $inicio);

        // linea en blanco que separa del siguiente campo
        if (preg_match('#\G<w:p[ >](?:(?!</w:p>).)*</w:p>#s', $xml, $sig, 0, $fin)
                && !preg_match('#<w:t[ >]|<w:drawing|<w:sectPr|\[#', $sig[0])) {
            $bloque .= $sig[0];
            $fin += strlen($sig[0]);
        }

        // lo que no debe duplicarse: imagenes, marcadores, saltos de seccion, otros campos y sus rotulos
        $molde = preg_replace('#<mc:AlternateContent>.*?</mc:AlternateContent>|<w:drawing>.*?</w:drawing>|<w:sectPr[ >].*?</w:sectPr>|<w:bookmark(Start|End)[^>]*/>#s', '', $bloque);
        $molde = preg_replace('#\[a\.(?!destinatario|cargod)[^\]]*\]#', '', $molde);
        $molde = preg_replace('#(<w:t(?: [^>]*)?>)([^<]*?)(FECHA|CITE)\s*:?#', '$1$2', $molde);

        $copias = '';
        foreach ($extra as $p) {
            $copias .= preg_replace(array('#\[a\.destinatario[^\]]*\]#', '#\[a\.cargod[^\]]*\]#'),
                    array(self::para_xml($p['nombre']), self::para_xml($p['cargo'])), $molde);
        }
        return substr($xml, 0, $fin) . $copias . substr($xml, $fin);
    }

    private static function para_xml($texto)
    {
        // sin corchetes para que TBS no lo tome como un campo; escapado para preg_replace
        $texto = str_replace(array('[', ']'), array('(', ')'), $texto);
        return addcslashes(htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), '\\$');
    }

}
