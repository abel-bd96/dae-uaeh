<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'clsConstanciaJsonHelper.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'clsConstanciaAlumno.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'clsConstanciaCicloEscolar.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'clsConstanciaFinanzas.php';

class clsConstanciaGenerarSolicitud extends clsConstanciaJsonHelper {
    private $rutaNumeroCuenta;
    private $rutaNombreAlumno;
    private $rutaDatoAdicional;
    private $rutaObservacion;
    private $rutaSolicitud;
    private $rutaConstancia;
    private $rutaContenido;
    private $rutaFolio;
    private $rutaCiclo;
    private $rutaFinanzasPago;
    private $rutaFinanzasSolicitudPago;

    private $alumnoModel;
    private $cicloModel;
    private $finanzasModel;

    private $listaEstatusSolicitud  = array('Solicitado', 'Pagado', 'Cancelado');
    private $listaEstatusConstancia = array('En elaboración', 'En firma', 'Emitida', 'Entregado', 'Finalizado', 'Cancelado');

    public function __construct() {
        $directorioDatos         = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $directorioDatosExternos = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'alumnos' . DIRECTORY_SEPARATOR . 'constancia-estudios-alumnos' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        
        //Inicializar Modelos 
        $this->alumnoModel   = new clsConstanciaAlumno();
        $this->cicloModel    = new clsConstanciaCicloEscolar();
        $this->finanzasModel = new clsConstanciaFinanzas();

        //Inicializar rutas
        $this->rutaNumeroCuenta          = $directorioDatos . 'vta_siae_numero_cuenta.json';
        $this->rutaNombreAlumno          = $directorioDatos . 'vta_siae_nombre_alumno.json';
        $this->rutaDatoAdicional         = $directorioDatos . 'ae_dato_adicional.json';
        $this->rutaObservacion           = $directorioDatos . 'ae_observacion.json';
        $this->rutaSolicitud             = $directorioDatosExternos . 'ae_Solicitud_Referencia.json';
        $this->rutaConstancia            = $directorioDatosExternos . 'ae_Constancia_Referencia.json';
        $this->rutaContenido             = $directorioDatosExternos . 'ae_Constancia_Contenido.json';
        $this->rutaFolio                 = $directorioDatosExternos . 'ae_Folio.json';
        $this->rutaCiclo                 = $directorioDatos . 'ae_ciclo.json';
        
    }
    
    //metodos de puente 
    public function consultarNumeroCuenta($texto = '') {
    return $this->alumnoModel->consultarNumeroCuenta($texto);
}

    public function consultarAlumno($numeroCuenta) {
    return $this->alumnoModel->consultarAlumno($numeroCuenta);
}

    public function consultarAlumnoPorKardex($IdKardex) {
    return $this->alumnoModel->consultarAlumnoPorKardex($IdKardex);
}

    public function listarCiclosDisponibles() {
    return $this->cicloModel->listarCiclosDisponibles();
}

    public function obtenerCicloActivo() {
    return $this->cicloModel->obtenerCicloActivo();
}

    public function consultarEstadoPago($idSolicitud) {
    return $this->finanzasModel->consultarEstadoPago($idSolicitud);
}

    public function procesarPagoConfirmado($idSolicitud) {
    return $this->finanzasModel->procesarPagoConfirmado($idSolicitud);
}
    public function estatusValidados() {
        return array_merge($this->listaEstatusSolicitud, $this->listaEstatusConstancia);
    }

    public function consultarDatoAdicional() {
        return $this->leer($this->rutaDatoAdicional);
    }

    public function consultarObservacion() {
        return $this->leer($this->rutaObservacion);
    }

    
    public function consultarSolicitudExistente($IdKardex, $IdCicloEscolar = '') {
        $IdKardex = $this->normalizar($IdKardex);

        if ($IdKardex === '') {
            throw new Exception('Falta el Kardex para validar la solicitud.');
        }

        $solicitudes = $this->leer($this->rutaSolicitud);
        $estatusActivos = array('solicitado', 'en elaboración', 'en firma');

        foreach ($solicitudes as $solicitud) {
            $kardex = isset($solicitud['IdKardex'])
                ? $this->normalizar($solicitud['IdKardex'])
                : '';

            $estatus = isset($solicitud['estatus'])
                ? $this->normalizar($solicitud['estatus'])
                : '';

            if ($kardex === $IdKardex && in_array($estatus, $estatusActivos, true)) {
                return array(
                    'existe' => true,
                    'mensaje' => 'Este alumno ya tiene una solicitud de constancia registrada para el ciclo escolar seleccionado.'
                );
            }
        }

        return array('existe' => false, 'mensaje' => '');
    }

    

    public function consultar($idSolicitud) {
        if ($idSolicitud === null || trim((string)$idSolicitud) === '') {
            return null;
        }

        $solicitudes = $this->leer($this->rutaSolicitud);
        foreach ($solicitudes as $s) {
            if (isset($s['idSolicitud']) && (string)$s['idSolicitud'] === (string)$idSolicitud) {
                $s['Constancia'] = $this->consultarConstanciaPorSolicitud($idSolicitud);
                $s['Contenido']  = $this->consultarContenido($idSolicitud);
                return $s;
            }
        }
        return null;
    }

    public function consultarConstanciaPorSolicitud($idSolicitud) {
        $constancias = $this->leer($this->rutaConstancia);
        foreach ($constancias as $c) {
            if (isset($c['idSolicitud']) && (string)$c['idSolicitud'] === (string)$idSolicitud) {
                return $c;
            }
        }
        return null;
    }

    public function consultarContenido($idSolicitud) {
        $contenidos = $this->leer($this->rutaContenido);
        foreach ($contenidos as $c) {
            if (isset($c['idSolicitud']) && (string)$c['idSolicitud'] === (string)$idSolicitud) {
                return $c;
            }
        }
        return null;
    }

    public function validarSolicitudActivaPorKardex($IdKardex) {
        $IdKardex = $this->normalizar($IdKardex);

        if ($IdKardex === '') {
            throw new Exception('No se recibió el IdKardex del alumno.');
        }

        $resultado = $this->consultarSolicitudExistente($IdKardex);
        return array(
            'tieneActiva' => $resultado['existe'],
            'mensaje' => $resultado['mensaje']
        );
    }

    
    public function listar() {
        $solicitudes = $this->leer($this->rutaSolicitud);
        $constancias = $this->leer($this->rutaConstancia);
        $contenidos  = $this->leer($this->rutaContenido);

        $mapaConst = array();
        foreach ($constancias as $c) {
            if (isset($c['idSolicitud'])) {
                $mapaConst[(string)$c['idSolicitud']] = $c;
            }
        }

        $mapaCont = array();
        foreach ($contenidos as $c) {
            if (isset($c['idSolicitud'])) {
                $mapaCont[(string)$c['idSolicitud']] = $c;
            }
        }

        $resultado = array();

        foreach ($solicitudes as $s) {
            $idSol = isset($s['idSolicitud']) ? (string)$s['idSolicitud'] : '';
            $const = isset($mapaConst[$idSol]) ? $mapaConst[$idSol] : null;
            $cont  = isset($mapaCont[$idSol])  ? $mapaCont[$idSol]  : null;

            if (!empty($s['IdKardex'])) {
                $alumnoKardex = $this->consultarAlumnoPorKardex($s['IdKardex']);

                if ($alumnoKardex) {
                    $numeroCuenta = isset($alumnoKardex['NumeroCuenta']) ? $alumnoKardex['NumeroCuenta'] : '';

                    if ($numeroCuenta !== '') {
                        $datosGenerales = $this->consultarAlumno($numeroCuenta);
                        $alumno = array_merge($alumnoKardex, $datosGenerales ?: array());
                    } else {
                        $alumno = $alumnoKardex;
                    }

                    if (isset($alumno['NumeroCuenta'])) {
                        $s['NumeroCuenta'] = $alumno['NumeroCuenta'];
                    }

                    $camposAlumno = array('NombreCompleto', 'Instituto', 'Semestre', 'ProgramaEducativo', 'CicloEscolar', 'IdProgramaEducativo');
                    foreach ($camposAlumno as $campo) {
                        if (isset($alumno[$campo]) && $alumno[$campo] !== '') {
                            $s[$campo] = $alumno[$campo];
                        }
                    }
                }
            }

            $estatusInterno = $const && isset($const['estatus'])
                ? $const['estatus']
                : (isset($s['estatus']) ? $s['estatus'] : 'Solicitado');

            $s['EstatusInterno'] = $estatusInterno;
            $s['EstatusAlumno']  = $this->mapearEstatusAlumno($estatusInterno);
            $s['Folio']          = $cont && isset($cont['folio']) ? $cont['folio'] : '';
            $s['Constancia']     = $const;
            $s['Contenido']      = $cont;

            $resultado[] = $s;
        }

        return $resultado;
    }

    private function mapearEstatusAlumno($estatusInterno) {
        switch ($estatusInterno) {
            case 'Solicitado':     return 'Solicitado';
            case 'Pagado':         return 'Pagado';
            case 'En elaboración': return 'En elaboración';
            case 'En firma':       return 'En elaboración';
            case 'Emitida':        return 'Atendido';
            case 'Entregado':      return 'Finalizado';
            case 'Finalizado':     return 'Finalizado';
            case 'Cancelado':      return 'Cancelado';
        }
        return $estatusInterno;
    }

    public function actualizarObservaciones($idSolicitud, $observacionesJson) {
        $solicitudes = $this->leer($this->rutaSolicitud);
        $obs = json_decode($observacionesJson, true);
        if (!is_array($obs)) {
            $obs = array();
        }

        foreach ($solicitudes as $i => $s) {
            if (isset($s['idSolicitud']) && (string)$s['idSolicitud'] === (string)$idSolicitud) {
                $solicitudes[$i]['Observaciones'] = $obs;
                $this->guardarJson($this->rutaSolicitud, $solicitudes);
                return array('ok' => true, 'mensaje' => 'Observaciones guardadas.');
            }
        }

        return array('ok' => false, 'mensaje' => 'No se encontró la solicitud.');
    }

    public function cambiarEstatusMasivo($datos) {
        if (!isset($datos['ids']) || empty($datos['ids'])) {
            throw new Exception('No se recibieron los registros a modificar.');
        }

        $nuevoEstatus = isset($datos['estatus']) ? trim($datos['estatus']) : '';
        if ($nuevoEstatus === '') {
            throw new Exception('El nuevo estatus es obligatorio.');
        }

        $ids = (array)$datos['ids'];
        $procesados = 0;
        $omitidos = 0;

        foreach ($ids as $idSolicitud) {
            if ($nuevoEstatus === 'En elaboración') {
                $resultado = $this->elaborar($idSolicitud);
            } elseif ($nuevoEstatus === 'En firma') {
                $resultado = $this->mandarFirma($idSolicitud);
            } elseif ($nuevoEstatus === 'Emitida') {
                $resultado = $this->emitir($idSolicitud);
            } elseif ($nuevoEstatus === 'Entregado') {
                $resultado = $this->entregar($idSolicitud);
            } elseif ($nuevoEstatus === 'Cancelado') {
                $resultado = $this->cancelar($idSolicitud);
            } else {
                $resultado = $this->cambiarEstatusSolicitud($idSolicitud, $nuevoEstatus, 'Estatus actualizado.');
            }

            if (isset($resultado['ok']) && $resultado['ok'] === true) {
                $procesados++;
            } else {
                $omitidos++;
            }
        }

        return array(
            'procesados' => $procesados,
            'omitidos'   => $omitidos,
            'mensaje'    => $procesados . ' actualizada(s), ' . $omitidos . ' omitida(s).'
        );
    }

    public function guardar($datos) {
        if (!isset($datos['NumeroCuenta']) || trim($datos['NumeroCuenta']) === '') {
            return array('ok' => false, 'mensaje' => 'El número de cuenta es obligatorio.');
        }
        if (!isset($datos['IdKardex']) || trim($datos['IdKardex']) === '') {
            return array('ok' => false, 'mensaje' => 'El Kardex del alumno es obligatorio.');
        }
        $solicitudes = $this->leer($this->rutaSolicitud);
        $estatusActivos = array('Solicitado', 'En elaboración', 'En firma');

        foreach ($solicitudes as $s) {
            $kardexExistente  = isset($s['IdKardex']) ? trim((string)$s['IdKardex']) : '';
            $kardexNuevo      = isset($datos['IdKardex']) ? trim((string)$datos['IdKardex']) : '';
            $estatusExistente = isset($s['estatus']) ? $s['estatus'] : '';

            if ($kardexNuevo !== '' && $kardexExistente === $kardexNuevo && in_array($estatusExistente, $estatusActivos, true)) {
                return array('ok' => false, 'mensaje' => 'El alumno ya tiene una solicitud activa (' . $estatusExistente . ').');
            }
        }

        $ultimoId = 0;
        foreach ($solicitudes as $s) {
            if (isset($s['idSolicitud']) && (int)$s['idSolicitud'] > $ultimoId) {
                $ultimoId = (int)$s['idSolicitud'];
            }
        }
        $nuevoId = $ultimoId + 1;

        $solicitud = array(
            'idSolicitud'            => $nuevoId,
            'IdKardex'               => isset($datos['IdKardex']) ? $datos['IdKardex'] : '',
            'IdProgramaEducativo'    => isset($datos['IdProgramaEducativo']) ? $datos['IdProgramaEducativo'] : '',
            'fechaSolicitud'         => date('Y-m-d'),
            'estatus'                => 'Solicitado',
            'tipoFirma'              => isset($datos['TipoFirma']) ? $datos['TipoFirma'] : 'N',
            'cantidadConstancias'    => '1',
            'contieneCalificaciones' => isset($datos['Calificaciones']) ? $datos['Calificaciones'] : 'N',
            'informacionAdicional'   => isset($datos['DatoAdicional']) ? $datos['DatoAdicional'] : 'N',
            'IdCicloEscolar'         => isset($datos['IdCicloEscolar']) ? $datos['IdCicloEscolar'] : '',
            'NumeroCuenta'           => isset($datos['NumeroCuenta']) ? $datos['NumeroCuenta'] : '',
            'NombreCompleto'         => isset($datos['NombreCompleto']) ? $datos['NombreCompleto'] : '',
            'CicloEscolar'           => isset($datos['CicloEscolar']) ? $datos['CicloEscolar'] : '',
            'Instituto'              => isset($datos['Instituto']) ? $datos['Instituto'] : '',
            'Semestre'               => isset($datos['Semestre']) ? $datos['Semestre'] : '',
            'ProgramaEducativo'      => isset($datos['ProgramaEducativo']) ? $datos['ProgramaEducativo'] : '',
        );
        $solicitudes[] = $solicitud;

        if (!$this->guardarJson($this->rutaSolicitud, $solicitudes)) {
            return array('ok' => false, 'mensaje' => 'No fue posible guardar la solicitud.');
        }

        return array('ok' => true, 'mensaje' => 'La solicitud se guardó correctamente.', 'datos' => $solicitud);
    }

    public function actualizar($datos) {
        if (!isset($datos['id'])) {
            return array('ok' => false, 'mensaje' => 'No se recibió el identificador de la solicitud.');
        }

        $datos = $this->normalizarObservaciones($datos);
        $solicitudes = $this->leer($this->rutaSolicitud);

        foreach ($solicitudes as $i => $s) {
            if (isset($s['idSolicitud']) && (string)$s['idSolicitud'] === (string)$datos['id']) {
                if (in_array($s['estatus'], array('Emitida', 'Entregado', 'Finalizado', 'Cancelado'), true)) {
                    return array('ok' => false, 'mensaje' => 'No se puede editar una solicitud en este estatus.');
                }

                $solicitudes[$i]['tipoFirma']              = isset($datos['TipoFirma']) ? $datos['TipoFirma'] : $s['tipoFirma'];
                $solicitudes[$i]['contieneCalificaciones'] = isset($datos['Calificaciones']) ? $datos['Calificaciones'] : $s['contieneCalificaciones'];
                $solicitudes[$i]['informacionAdicional']   = isset($datos['DatoAdicional']) ? $datos['DatoAdicional'] : $s['informacionAdicional'];
                $solicitudes[$i]['IdCicloEscolar']         = $this->resolverIdCicloEscolar($datos);  
                $solicitudes[$i]['Observaciones']          = $datos['Observaciones'];
                $solicitudes[$i]['fechaActualizacion']     = date('Y-m-d');

                if (!$this->guardarJson($this->rutaSolicitud, $solicitudes)) {
                    return array('ok' => false, 'mensaje' => 'No fue posible actualizar la solicitud.');
                }

                return array('ok' => true, 'mensaje' => 'La solicitud se actualizó.', 'datos' => $solicitudes[$i]);
            }
        }

        return array('ok' => false, 'mensaje' => 'No se encontró la solicitud.');
    }

    public function pagar($id) {
        return $this->cambiarEstatusSolicitud($id, 'Pagado', 'La solicitud se marcó como pagada.');
    }

    public function elaborar($id) {
        $solicitudes = $this->leer($this->rutaSolicitud);

        $indice = -1;
        foreach ($solicitudes as $i => $s) {
            if (isset($s['idSolicitud']) && (string)$s['idSolicitud'] === (string)$id) {
                $indice = $i;
                break;
            }
        }

        if ($indice === -1) {
            return array('ok' => false, 'mensaje' => 'No se encontró la solicitud.');
        }

        $solicitud = $solicitudes[$indice];

        if (!isset($solicitud['estatus']) || strtolower(trim($solicitud['estatus'])) !== 'pagado') {
            return array('ok' => false, 'mensaje' => 'La solicitud debe estar en estatus Pagado.');
        }

        $constancias = $this->leer($this->rutaConstancia);

        foreach ($constancias as $constanciaExistente) {
            $mismaSolicitud = isset($constanciaExistente['idSolicitud'])
                && (string)$constanciaExistente['idSolicitud'] === (string)$id;

            $estatusConstancia = isset($constanciaExistente['estatus'])
                ? strtolower(trim($constanciaExistente['estatus']))
                : '';

            if ($mismaSolicitud && $estatusConstancia !== 'cancelado') {
                return array(
                    'ok' => true,
                    'repetido' => true,
                    'idConstancia' => $constanciaExistente['idConstancia'],
                    'mensaje' => 'La solicitud ya tiene una constancia generada.'
                );
            }
        }

        $folioInfo = $this->generarFolio();

        $ultimoIdConst = 0;
        foreach ($constancias as $c) {
            if (isset($c['idConstancia']) && (int)$c['idConstancia'] > $ultimoIdConst) {
                $ultimoIdConst = (int)$c['idConstancia'];
            }
        }
        $idConstancia = $ultimoIdConst + 1;

        $constancia = array(
            'idConstancia'        => $idConstancia,
            'idSolicitud'         => $solicitud['idSolicitud'],
            'IdKardex'            => isset($solicitud['IdKardex']) ? $solicitud['IdKardex'] : '',
            'anio'                => date('Y'),
            'estatus'             => 'En elaboración',
            'fechaEmision'        => '',
            'fechaEntrega'        => '',
            'fechaCaducidad'      => '',
            'fechaLimiteDescarga' => '',
            'idFolio'             => $folioInfo['idFolio'],
        );
        $constancias[] = $constancia;

        $contenidos = $this->leer($this->rutaContenido);
        $ultimoIdCont = 0;
        foreach ($contenidos as $c) {
            if (isset($c['idConstanciaContenido']) && (int)$c['idConstanciaContenido'] > $ultimoIdCont) {
                $ultimoIdCont = (int)$c['idConstanciaContenido'];
            }
        }
        $idContenido = $ultimoIdCont + 1;

        $contenido = $this->construirContenido($idContenido, $idConstancia, $solicitud, $folioInfo);
        $contenidos[] = $contenido;

        $solicitudes[$indice]['idConstancia'] = $idConstancia;

        $this->guardarJson($this->rutaConstancia, $constancias);
        $this->guardarJson($this->rutaContenido, $contenidos);
        $this->guardarJson($this->rutaSolicitud, $solicitudes);

        return array(
            'ok' => true,
            'idConstancia' => $idConstancia,
            'mensaje' => 'La constancia se creó correctamente.'
        );
    }

    public function mandarFirma($id) {
        return $this->cambiarEstatusConstancia($id, 'En firma', 'La solicitud se mandó a firma.');
    }

    public function emitir($id) {
        return $this->cambiarEstatusConstancia($id, 'Emitida', 'La constancia se emitió.', array('fechaEmision' => date('Y-m-d')));
    }

    public function entregar($id) {
        return $this->cambiarEstatusConstancia($id, 'Entregado', 'La constancia se entregó.', array('fechaEntrega' => date('Y-m-d')));
    }

    public function cancelar($id) {
        $solicitudes = $this->leer($this->rutaSolicitud);
        foreach ($solicitudes as $i => $s) {
            if (isset($s['idSolicitud']) && (string)$s['idSolicitud'] === (string)$id) {
                if (isset($s['estatus']) && in_array($s['estatus'], array('Finalizado', 'Cancelado'), true)) {
                    return array('ok' => false, 'mensaje' => 'La solicitud ya no se puede cancelar.');
                }
                $solicitudes[$i]['estatus'] = 'Cancelado';
                $this->guardarJson($this->rutaSolicitud, $solicitudes);

                $constancias = $this->leer($this->rutaConstancia);
                foreach ($constancias as $j => $c) {
                    if (isset($c['idSolicitud']) && (string)$c['idSolicitud'] === (string)$id) {
                        $constancias[$j]['estatus'] = 'Cancelado';
                        break;
                    }
                }
                $this->guardarJson($this->rutaConstancia, $constancias);

                return array('ok' => true, 'mensaje' => 'La solicitud se canceló.');
            }
        }
        return array('ok' => false, 'mensaje' => 'No se encontró la solicitud.');
    }

    private function cambiarEstatusSolicitud($id, $nuevoEstatus, $mensaje) {
        $solicitudes = $this->leer($this->rutaSolicitud);
        foreach ($solicitudes as $i => $s) {
            if (isset($s['idSolicitud']) && (string)$s['idSolicitud'] === (string)$id) {
                if ($s['estatus'] === 'Cancelado' || $s['estatus'] === 'Finalizado') {
                    return array('ok' => false, 'mensaje' => 'No se puede modificar en ese estatus.');
                }
                $solicitudes[$i]['estatus'] = $nuevoEstatus;
                $this->guardarJson($this->rutaSolicitud, $solicitudes);
                return array('ok' => true, 'mensaje' => $mensaje, 'datos' => $solicitudes[$i]);
            }
        }
        return array('ok' => false, 'mensaje' => 'No se encontró la solicitud.');
    }

    private function cambiarEstatusConstancia($idSolicitud, $nuevoEstatus, $mensaje, $extra = array()) {
        $constancias = $this->leer($this->rutaConstancia);
        foreach ($constancias as $i => $c) {
            if (isset($c['idSolicitud']) && (string)$c['idSolicitud'] === (string)$idSolicitud) {
                $constancias[$i]['estatus'] = $nuevoEstatus;
                foreach ($extra as $k => $v) {
                    $constancias[$i][$k] = $v;
                }
                $this->guardarJson($this->rutaConstancia, $constancias);
                return array('ok' => true, 'mensaje' => $mensaje, 'datos' => $constancias[$i]);
            }
        }
        return array('ok' => false, 'mensaje' => 'No se encontró la constancia.');
    }

    private function generarFolio() {
        $anio = date('Y');
        $registros = $this->leer($this->rutaFolio);

        $maxConsecutivo = 0;

        foreach ($registros as $reg) {
            $anioRegistro = isset($reg['anio']) ? (string)$reg['anio'] : '';
            if ($anioRegistro !== (string)$anio) {
                continue;
            }

            $consecutivo = 0;
            if (isset($reg['folio'])) {
                $folioReg = $reg['folio'];
                if (preg_match('/^CE\/(\d+)\/\d{4}$/', $folioReg, $coincidencias)) {
                    $consecutivo = (int)$coincidencias[1];
                } elseif (ctype_digit($folioReg)) {
                    $consecutivo = (int)$folioReg;
                }
            }
            if ($consecutivo === 0 && isset($reg['idFolio'])) {
                $consecutivo = (int)$reg['idFolio'];
            }
            if ($consecutivo > $maxConsecutivo) {
                $maxConsecutivo = $consecutivo;
            }
        }

        $nuevo = $maxConsecutivo + 1;
        $nuevoFolio = 'CE/' . str_pad((string)$nuevo, 2, '0', STR_PAD_LEFT) . '/' . $anio;

        $registros[] = array(
            'idFolio' => (string)$nuevo,
            'folio'   => $nuevoFolio,
            'anio'    => (string)$anio,
            'estatus' => 'usado',
        );

        if (!$this->guardarJson($this->rutaFolio, $registros)) {
            throw new Exception('NO fue posible guardar el folio');
        }

        return array(
            'idFolio' => (string)$nuevo,
            'folio'   => $nuevoFolio,
            'anio'    => (string)$anio,
        );
    }

        private function construirContenido($idContenido, $idConstancia, $solicitud, $folioInfo) {
        // Recuperamos los datos adicionales de las Observaciones
        $campoAdicional = '';
        $infoAdicional  = '';

        if (!empty($solicitud['Observaciones']) && is_array($solicitud['Observaciones'])) {
            $par = $solicitud['Observaciones'][0]; // Tomamos el primer dato adicional
            if (isset($par['nombre'])) $campoAdicional = $par['nombre'];
            if (isset($par['valor']))  $infoAdicional  = $par['valor'];
        }

        // Buscamos los datos del alumno
        $numCuenta = isset($solicitud['NumeroCuenta']) ? $solicitud['NumeroCuenta'] : '';
        $alumno = $this->consultarAlumno($numCuenta);

        return array(
            'idConstanciaContenido'     => $idContenido,
            'idConstancia'              => $idConstancia,
            'idSolicitud'               => isset($solicitud['idSolicitud']) ? $solicitud['idSolicitud'] : '',
            'folio'                     => isset($folioInfo['folio']) ? $folioInfo['folio'] : '',
            'apellidoPaterno'           => isset($alumno['ApellidoPaterno']) ? $alumno['ApellidoPaterno'] : '',
            'apellidoMaterno'           => isset($alumno['ApellidoMaterno']) ? $alumno['ApellidoMaterno'] : '',
            'nombre'                    => isset($alumno['Nombres']) ? $alumno['Nombres'] : '',
            'CURP'                      => isset($alumno['CURP']) ? $alumno['CURP'] : '',
            'numeroCuenta'              => $numCuenta,
            
            // Datos de la solicitud
            'programaEducativo'         => isset($solicitud['ProgramaEducativo']) ? $solicitud['ProgramaEducativo'] : '',
            'unidadAcademica'           => isset($solicitud['Instituto']) ? $solicitud['Instituto'] : '',
            'cctUnidadAcademica'        => '',
            'cctUniversidad'            => '',
            'estatusAlumno'             => 'Cursando',
            'calidadAlumno'             => 'Regular',
            'tipoIngreso'               => '',
            'semestre'                  => isset($solicitud['Semestre']) ? $solicitud['Semestre'] : '',
            'duracionProgramaEducativo' => '',
            'fechaIngreso'              => '',
            'fechaEgreso'               => '',
            'cicloEscolarConstancia'    => isset($solicitud['CicloEscolar']) ? $solicitud['CicloEscolar'] : '',
            'periodoClases'             => '',
            'periodoVacacional'         => '',
            'promedioGeneral'           => '',
            'avanceProgramaEducativo'   => '',
            'campoAdicional'            => $campoAdicional, 
            'informacionAdicional'      => $infoAdicional,
            
            'calificaciones'            => array()
        );
    }

    private function normalizarObservaciones($datos) {
        if (isset($datos['Observaciones']) && is_string($datos['Observaciones'])) {
            $decoded = json_decode($datos['Observaciones'], true);
            $datos['Observaciones'] = is_array($decoded) ? $decoded : array();
        } elseif (!isset($datos['Observaciones'])) {
            $datos['Observaciones'] = array();
        }
        return $datos;
    }

    private function resolverIdCicloEscolar($datos) {
    // 1. Si el cliente envía un ID numérico, usarlo
    if (isset($datos['IdCicloEscolar']) && trim((string)$datos['IdCicloEscolar']) !== '') {
        return trim((string)$datos['IdCicloEscolar']);
    }

    // 2. Si envían el IdCiclo explícito (algunas integraciones)
    if (isset($datos['IdCiclo']) && trim((string)$datos['IdCiclo']) !== '') {
        return trim((string)$datos['IdCiclo']);
    }

    // 3. Derivarlo del ciclo activo del sistema
    $cicloActivo = $this->obtenerCicloActivo();
    if ($cicloActivo && isset($cicloActivo['IdCiclo']) && trim((string)$cicloActivo['IdCiclo']) !== '') {
        return trim((string)$cicloActivo['IdCiclo']);
    }

    throw new Exception('No se pudo determinar el ciclo escolar activo para la solicitud.');
}
}