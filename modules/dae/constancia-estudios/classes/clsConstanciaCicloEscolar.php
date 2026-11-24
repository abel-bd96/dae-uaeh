<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'clsConstanciaJsonHelper.php';

class clsConstanciaCicloEscolar extends clsConstanciaJsonHelper {
    private $rutaCiclo;
    private $rutaSolicitud;

    public function __construct() {
        $directorioDatos = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $directorioDatosExternos = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'alumnos' . DIRECTORY_SEPARATOR . 'constancia-estudios-alumnos' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $this->rutaCiclo = $directorioDatos . 'ae_ciclo.json';
        $this->rutaSolicitud = $directorioDatosExternos . 'ae_Solicitud_Referencia.json';
    }

    public function obtenerCicloActivo() {
    $ciclos = $this->leer($this->rutaCiclo);
    $hoy = date('Y-m-d');

    // FASE 1: búsqueda estricta (estado=ACTIVO + fechas válidas + hoy dentro del rango)
    foreach ($ciclos as $ciclo) {
        $estado = isset($ciclo['estado']) ? strtoupper(trim((string)$ciclo['estado'])) : '';
        $inicio = isset($ciclo['fechaSolicitudConstanciaInicio']) ? trim((string)$ciclo['fechaSolicitudConstanciaInicio']) : '';
        $fin    = isset($ciclo['fechaSolicitudConstanciaTermino']) ? trim((string)$ciclo['fechaSolicitudConstanciaTermino']) : '';

        $id = '';
        if (isset($ciclo['IdCiclo']) && trim((string)$ciclo['IdCiclo']) !== '') {
            $id = trim((string)$ciclo['IdCiclo']);
        } elseif (isset($ciclo['idCiclo']) && trim((string)$ciclo['idCiclo']) !== '') {
            $id = trim((string)$ciclo['idCiclo']);
        }

        if ($estado === 'ACTIVO' && $id !== '' && $inicio !== '' && $fin !== ''
            && $hoy >= $inicio && $hoy <= $fin) {
            $ciclo['IdCiclo'] = $id;   // normalizar para el resto del código
            return $ciclo;
        }
    }

    // FASE 2 (fallback): primer ciclo ACTIVO sin importar fechas
    // Útil si las fechas del JSON aún no se ajustan al servidor, pero ya hay uno marcado ACTIVO
    foreach ($ciclos as $ciclo) {
        $estado = isset($ciclo['estado']) ? strtoupper(trim((string)$ciclo['estado'])) : '';
        $id = '';
        if (isset($ciclo['IdCiclo']) && trim((string)$ciclo['IdCiclo']) !== '') {
            $id = trim((string)$ciclo['IdCiclo']);
        } elseif (isset($ciclo['idCiclo']) && trim((string)$ciclo['idCiclo']) !== '') {
            $id = trim((string)$ciclo['idCiclo']);
        }

        if ($estado === 'ACTIVO' && $id !== '') {
            $ciclo['IdCiclo'] = $id;
            return $ciclo;
        }
    }

    // FASE 3 (último recurso): primer ciclo con IdCiclo válido, sin importar estado ni fechas
    foreach ($ciclos as $ciclo) {
        $id = '';
        if (isset($ciclo['IdCiclo']) && trim((string)$ciclo['IdCiclo']) !== '') {
            $id = trim((string)$ciclo['IdCiclo']);
        } elseif (isset($ciclo['idCiclo']) && trim((string)$ciclo['idCiclo']) !== '') {
            $id = trim((string)$ciclo['idCiclo']);
        }

        if ($id !== '') {
            $ciclo['IdCiclo'] = $id;
            return $ciclo;
        }
    }

    return null;
}

    public function listarCiclosDisponibles() {
    $solicitudes = $this->leer($this->rutaSolicitud);
    $ciclos = array();

    foreach ($solicitudes as $s) {
        $ciclo = isset($s['CicloEscolar']) ? trim((string)$s['CicloEscolar']) : '';
        if ($ciclo !== '' && !in_array($ciclo, $ciclos, true)) {
            $ciclos[] = $ciclo;
        }
    }

    // Agregar también los ciclos del catálogo ae_ciclo.json
    $catalogo = $this->leer($this->rutaCiclo);
    foreach ($catalogo as $c) {
        $nombre = isset($c['nombre']) ? trim((string)$c['nombre']) : '';
        if ($nombre !== '' && !in_array($nombre, $ciclos, true)) {
            $ciclos[] = $nombre;
        }
    }

    sort($ciclos, SORT_NATURAL | SORT_FLAG_CASE);
    return $ciclos;
}

}