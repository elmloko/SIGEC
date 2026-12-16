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
     * Agrega las personas adicionales ("A" o VIA) a la plantilla Word ya cargada, debajo de la primera y
     * sin repetir el rotulo "A:" / "VIA:". Cada persona usa el formato de la linea del cargo (que ya esta
     * alineada bajo el nombre) para sus dos lineas, seguidas de la linea en blanco de la plantilla.
     * Debe llamarse despues de LoadTemplate y antes de MergeBlock. $xml es $TBS->Source;
     * $campo_nombre / $campo_cargo son los campos de la plantilla, p. ej. 'a.destinatario' / 'a.cargod'.
     */
    public static function en_plantilla($xml, $extra, $campo_nombre = 'a.destinatario', $campo_cargo = 'a.cargod')
    {
        $a = strpos($xml, '[' . $campo_nombre);
        $b = strpos($xml, '[' . $campo_cargo);
        if (!$extra || $a === FALSE || $b === FALSE || $b < $a
                || !preg_match_all('#<w:p[ >]#', substr($xml, 0, $b), $m, PREG_OFFSET_CAPTURE)) {
            return $xml;
        }
        $ultimo = end($m[0]);
        $inicio = $ultimo[1]; // parrafo del cargo
        $fin = strpos($xml, '</w:p>', $b) + 6;
        $linea = substr($xml, $inicio, $fin - $inicio);

        // linea en blanco que separa del siguiente campo
        $blanco = '';
        if (preg_match('#\G<w:p[ >](?:(?!</w:p>).)*</w:p>#s', $xml, $sig, 0, $fin)
                && !preg_match('#<w:t[ >]|<w:drawing|<w:sectPr|\[#', $sig[0])) {
            $blanco = $sig[0];
            $fin += strlen($blanco);
        }

        // lo que no debe duplicarse: imagenes, marcadores, saltos de seccion, otros campos y sus rotulos
        $linea = preg_replace('#<mc:AlternateContent>.*?</mc:AlternateContent>|<w:drawing>.*?</w:drawing>|<w:sectPr[ >].*?</w:sectPr>|<w:bookmark(Start|End)[^>]*/>#s', '', $linea);
        $linea = preg_replace('#\[(?!' . preg_quote($campo_cargo, '#') . ')[a-z]\.[^\]]*\]#', '', $linea);
        $linea = preg_replace('#(<w:t(?: [^>]*)?>)([^<]*?)(FECHA|CITE)\s*:?#', '$1$2', $linea);

        // la linea del nombre es la del cargo, pero con la letra que tiene el nombre en la plantilla
        $marca_cargo = '#\[' . preg_quote($campo_cargo, '#') . '[^\]]*\]#';
        $letra = self::letra_de($xml, $a);
        $linea_nombre = preg_replace_callback('#<w:r[ >](?:(?!</w:r>).)*</w:r>#s', function ($r) use ($campo_cargo, $letra) {
            if (strpos($r[0], '[' . $campo_cargo) === FALSE) {
                return $r[0];
            }
            $run = preg_replace('#<w:rPr>.*?</w:rPr>#s', '', $r[0]);
            return preg_replace('#^<w:r(?: [^>]*)?>#', '$0' . addcslashes($letra, '\\$'), $run);
        }, $linea);

        $copias = '';
        foreach ($extra as $p) {
            $copias .= preg_replace($marca_cargo, self::para_xml($p['nombre']), $linea_nombre)
                    . preg_replace($marca_cargo, self::para_xml($p['cargo']), $linea)
                    . $blanco;
        }
        return substr($xml, 0, $fin) . $copias . substr($xml, $fin);
    }

    // propiedades de letra (<w:rPr>) del tramo de texto que esta en la posicion $pos
    private static function letra_de($xml, $pos)
    {
        $antes = substr($xml, 0, $pos);
        if (!preg_match_all('#<w:r[ >]#', $antes, $m, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $ultimo = end($m[0]);
        return preg_match('#<w:rPr>.*?</w:rPr>#s', substr($antes, $ultimo[1]), $rpr) ? $rpr[0] : '';
    }

    private static function para_xml($texto)
    {
        // sin corchetes para que TBS no lo tome como un campo; escapado para preg_replace
        $texto = str_replace(array('[', ']'), array('(', ')'), $texto);
        return addcslashes(htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), '\\$');
    }

}
