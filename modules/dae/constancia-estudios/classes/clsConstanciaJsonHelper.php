<?php
class clsConstanciaJsonHelper {
    public function leer($ruta) {
        if (!file_exists($ruta)) return array();
        $contenido = file_get_contents($ruta);
        if ($contenido === false || trim($contenido) === '') return array();
        $datos = json_decode($contenido, true);
        return (json_last_error() === JSON_ERROR_NONE && is_array($datos)) ? $datos : array();
    }

    public function guardarJson($ruta, $datos) {
        $json = json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return file_put_contents($ruta, $json) !== false;
    }

    public function normalizar($texto) {
        $texto = trim((string)$texto);
        return ($texto === '') ? '' : mb_strtolower($texto, 'UTF-8');
    }
}