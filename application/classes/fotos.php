<?php

defined('SYSPATH') or die('No direct script access.');

/**
 * Fotos de usuario (static/fotos/{username}.jpg) para mostrar en listas.
 *
 * Muchas tablas guardan a las personas solo por nombre (documentos.nombre_remitente,
 * seguimiento.nombre_receptor, ...), asi que por_nombres() busca al usuario con ese nombre.
 * Solo devuelve URL si el archivo existe: quien no tiene foto (o es externo) no aparece y la
 * vista muestra sus iniciales.
 */
class Fotos {

    /** URL de la foto del usuario, con su fecha para que el navegador no use una vieja; NULL si no tiene. */
    public static function url($username)
    {
        $username = (string) $username;
        if ($username === '') {
            return NULL;
        }
        $archivo = DOCROOT . 'static/fotos/' . $username . '.jpg';
        return is_file($archivo) ? '/static/fotos/' . rawurlencode($username) . '.jpg?v=' . filemtime($archivo) : NULL;
    }

    /** Clave para buscar por nombre: sin espacios de mas y en minusculas. */
    public static function clave($nombre)
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $nombre)), 'UTF-8');
    }

    /**
     * Fotos de una lista de nombres, en una sola consulta.
     * Devuelve array(Fotos::clave(nombre) => url) solo de los que tienen foto.
     */
    public static function por_nombres($nombres)
    {
        $buscar = array();
        foreach ($nombres as $n) {
            $n = trim(preg_replace('/\s+/u', ' ', (string) $n));
            if ($n !== '') {
                $buscar[self::clave($n)] = $n;
            }
        }
        if (!$buscar) {
            return array();
        }
        $usuarios = DB::select('nombre', 'username')->from('users')
                ->where('nombre', 'IN', array_values($buscar))
                ->execute()->as_array();
        $fotos = array();
        foreach ($usuarios as $u) {
            $clave = self::clave($u['nombre']);
            // si hay dos usuarios con el mismo nombre, gana el primero que tenga foto
            if (!isset($fotos[$clave]) && ($url = self::url($u['username'])) !== NULL) {
                $fotos[$clave] = $url;
            }
        }
        return $fotos;
    }

    /**
     * Avatar listo para la vista: la foto redonda si la hay, si no las iniciales.
     * $clase va en el contenedor (cada pantalla usa la suya: ms-avatar, ba-avatar, ...).
     */
    public static function avatar($nombre, $fotos, $clase, $iniciales)
    {
        $clave = self::clave($nombre);
        if (isset($fotos[$clave])) {
            return '<span class="' . $clase . ' con-foto"><img src="' . HTML::chars($fotos[$clave]) . '" alt="'
                    . HTML::chars($nombre) . '" loading="lazy"/></span>';
        }
        return '<span class="' . $clase . '">' . HTML::chars($iniciales) . '</span>';
    }

}
