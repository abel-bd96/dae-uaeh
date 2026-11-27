<?php

class clsAlumnoSolicitudes
{
    private $rutaHistorial;
    private $rutaDatosConstancia;
    private $solicitudPago;
    private $fechaPago;
    private $rutaCiclo;
    private $rutaSiaeAlumno;
    private $rutaListaNegra;

    public function __construct()
    {
        $directorioDatos = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $directorioDatosExternos = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'dae' . DIRECTORY_SEPARATOR . 'constancia-estudios' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $directorioDatosGenerales = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'dae' . DIRECTORY_SEPARATOR . 'generales' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;

        $this->rutaHistorial = $directorioDatos . 'ae_Solicitud_Referencia.json';
        $this->rutaDatosConstancia = $directorioDatos . 'ae_Constancia_Contenido.json';
        $this->solicitudPago = $directorioDatos . 'finanzas_Solicitud_Pago.json';
        $this->fechaPago = $directorioDatos . 'finanzas_Pago.json';
        $this->rutaCiclo = $directorioDatosExternos . 'ae_ciclo.json';
        $this->rutaSiaeAlumno = $directorioDatosExternos . 'vta_siae_datos_alumno.json';
        $this->rutaListaNegra = $directorioDatosGenerales . 'constancia_lista_negra.json';
    }

    public function listar()
    {
        //Se necesita verificar que haya una sesión activa, en caso de venir de vtaSolicitudNueva
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $idKardexUsuario = $_SESSION['IdKardex'] ?? null;

        //Se previene el acceso externo a las vistas
        if (!is_string($idKardexUsuario) || trim($idKardexUsuario) === '') {
            throw new RuntimeException(
                'Debes ingresar desde Servicios Escolares para visualizar tu Historial de Solicitudes o crear una Solicitud Nueva.'
            );
        }

        // Identificar cuando no se necesiten las solicitudes
        $tipoListado = $_POST['tipoListado'] ?? 'solicitudes';

        //Es revisada la vista mostrada para definir si se muestra los datos personales del alumno o el historial de solicitudes
        if ($tipoListado === 'datosAlumno') {
            $datosAlumno = $this->leer($this->rutaSiaeAlumno);
            
            if (empty($datosAlumno)) {
                return [];
            }

            if (isset($datosAlumno['IdKardex'])) {
                $datosAlumno = [$datosAlumno];
            }

            //Filtrar sólo el alumno de la sesión
            $datosAlumno = array_filter(
                $datosAlumno,
                function ($datoAlumno) use ($idKardexUsuario) {

                    return is_array($datoAlumno) && isset($datoAlumno['IdKardex'])&& (string) $datoAlumno['IdKardex'] === (string) $idKardexUsuario;
                }
            );

            // Son reorganizados los índices del arreglo, para asegurar su manejo y despliegue adecuado
            $datosAlumno = array_values($datosAlumno);

            return $datosAlumno[0] ?? [];
        }

        // Leer historial de solicitudes
        $solicitudes = $this->leer($this->rutaHistorial);

        if (empty($solicitudes)) {
            return [];
        }

        // Leer ciclos escolares
        $ciclos = $this->leer($this->rutaCiclo);

        if (empty($ciclos)) {
            throw new RuntimeException(
                'No se encontraron registros de ciclos escolares.'
            );
        }

        // Normalizar registros individuales
        if (isset($solicitudes['idSolicitud'])) {
            $solicitudes = [$solicitudes];
        }

        if (isset($ciclos['idCiclo'])) {
            $ciclos = [$ciclos];
        }

        // Se muestra solamente las solicitudes que corresponden con base en el IdKardex
        $solicitudes = array_filter(
            $solicitudes,
            function ($solicitud) use ($idKardexUsuario) {

                return is_array($solicitud) && isset($solicitud['idKardex']) && (string) $solicitud['idKardex'] === (string) $idKardexUsuario;
            }
        );

        // Son reorganizados los índices del arreglo, para asegurar su manejo y despliegue adecuado
        $solicitudes = array_values($solicitudes);

        if (empty($solicitudes)) {
            return [];
        }

        // Crear índice de ciclos escolares
        $indiceCiclos = [];

        foreach ($ciclos as $ciclo) {

            if (!is_array($ciclo) || !isset($ciclo['idCiclo'])) {
                continue;
            }

            $indiceCiclos[(string) $ciclo['idCiclo']] =
                $ciclo['nombre'] ?? '';
        }

        // Vincular nombre del ciclo a cada solicitud
        foreach ($solicitudes as $key => $solicitud) {

            if (!is_array($solicitud)) {
                continue;
            }

            $idCicloEscolar = $solicitud['idCicloEscolar'] ?? null;

            //Con base en el índice, verifica que haya un identificador para asignarle su nombre al ciclo
            $solicitudes[$key]['nombreCiclo'] = $idCicloEscolar !== null ? ($indiceCiclos[(string) $idCicloEscolar] ?? 'Ciclo no encontrado') : 'Sin ciclo asignado';
        }

        return $solicitudes;
    }

    public function consultarPorId($idSolicitud)
    {
        $idSolicitud = trim((string) $idSolicitud);
        if ($idSolicitud === '') {
            throw new InvalidArgumentException('La referencia a la Solicitud es obligatoria.');
        }

        //Consulta de datos referentes a la solicitud
        $solicitudes = $this->leer($this->rutaHistorial);

        if (isset($solicitudes['idSolicitud'])) {
            $solicitudes = [$solicitudes];
        }

        $solicitudEncontrada = null;

        foreach ($solicitudes as $solicitud) {
            if (!is_array($solicitud)) {
                continue;
            }

            if (
                isset($solicitud['idSolicitud']) && (string) $solicitud['idSolicitud'] === $idSolicitud
            ) {
                $solicitudEncontrada = $solicitud;
                break;
            }
        }

        if ($solicitudEncontrada === null) {
            throw new RuntimeException(
                'No se encontró la solicitud indicada.'
            );
        }

        //Consulta del contenido de la Constancia
        $constancias = $this->leer($this->rutaDatosConstancia);

        if (isset($constancias['idConstancia'])) {
            $constancias = [$constancias];
        }

        $constanciaEncontrada = null;

        foreach ($constancias as $constancia) {
            if (!is_array($constancia)) {
                continue;
            }

            //Se revisa y supone que idSolicitud y idConstancia sean iguales, obviando momentáneamente el desfase por Solicitudes no pagadas 
            if (isset($constancia['idConstancia']) && (string) $constancia['idConstancia'] === $idSolicitud) {
                $constanciaEncontrada = $constancia;
                break;
            }
        }
        if ($constanciaEncontrada === null) {
            throw new RuntimeException(
                'No se encontraron los datos académicos de la constancia.'
            );
        }

        //Vincular los datos de la solicitud a la constancia, para poder corregir el progreso en la barra de progreso, identificar la solicitud a pagar y si necesita calificaciones
        $constanciaEncontrada['idSolicitud'] = $solicitudEncontrada['idSolicitud'] ?? '';
        $constanciaEncontrada['contieneCalificaciones'] = $solicitudEncontrada['contieneCalificaciones'] ?? '';
        $constanciaEncontrada['estatus'] = $solicitudEncontrada['estatus'] ?? '';
        $constanciaEncontrada['tipoFirma'] = $solicitudEncontrada['tipoFirma'] ?? '';
        return $constanciaEncontrada;
    }

    public function cancelar($identificador)
    {
        $identificador = trim((string) $identificador);

        if ($identificador === '') {
            throw new InvalidArgumentException('La referencia a la solicitud es obligatoria.');
        }

        try {
            $registros = $this->leer($this->rutaHistorial);

            if (!is_array($registros)) {
                throw new RuntimeException('El historial de solicitudes no tiene un formato válido.');
            }

            //Inicialización de variables usadas para el manejo de solicitud a cancelar
            $encontrado = false;
            $historialActualizado = [];

            foreach ($registros as $registro) {
                if (
                    is_array($registro) &&
                    isset($registro['idSolicitud']) &&
                    (string) $registro['idSolicitud'] === $identificador
                ) {
                    $encontrado = true;

                    if (!isset($registro['estatus']) || $registro['estatus'] !== 'Solicitada') {
                        throw new RuntimeException(
                            'La solicitud no puede cancelarse porque su estado actual es: ' .
                                ($registro['estatus'] ?? 'Desconocido') . '.'
                        );
                    }

                    $registro['estatus'] = 'Cancelada';
                }
                $historialActualizado[] = $registro;
            }

            if (!$encontrado) {
                throw new RuntimeException('No se encontró la solicitud referenciada.');
            }

            try {
                $this->escribir($this->rutaHistorial, array_values($historialActualizado));
            } catch (Exception $excepcion) {
                try {
                    $this->escribir($this->rutaHistorial, $registros);
                } catch (Exception $rollbackExcepcion) {
                    // Conservar el error original.
                }

                throw new RuntimeException(
                    'No fue posible cancelar la solicitud: ' . $excepcion->getMessage()
                );
            }

            return [
                'mensaje' => 'La solicitud fue cancelada correctamente.'
            ];
        } catch (Exception $excepcion) {
        }
    }

    public function guardar($tipoFirma, $calificaciones)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $idKardexUsuario = $_SESSION['IdKardex'] ?? null;
        
        //De aquí vienen los datos que conformarán la nueva solicitud
        $datosAlumno = $this->leer($this->rutaSiaeAlumno);

        if (empty($datosAlumno)) {
            return [];
        }

        if (isset($datosAlumno['IdKardex'])) {
            $datosAlumno = [$datosAlumno];
        }

        //Filtrar sólo el alumno de la sesión
        $datosAlumno = array_filter(
            $datosAlumno,
            function ($datoAlumno) use ($idKardexUsuario) {
                return is_array($datoAlumno) && isset($datoAlumno['IdKardex']) && (string) $datoAlumno['IdKardex'] === (string) $idKardexUsuario;
            }
        );

        // Son reorganizados los índices del arreglo, para asegurar su manejo y despliegue adecuado
        $datosAlumno = array_values($datosAlumno);
        
        if (empty($datosAlumno)) {
            throw new RuntimeException(
                'No se encontraron los datos de la sesión del alumno.'
            );
        }
        
        $datosAlumno = $datosAlumno[0];

        //Es validado si vienen los datos de identificación
        if (!isset($datosAlumno['IdKardex'], $datosAlumno['IdProgramaEducativo'], $datosAlumno['IdCicloEscolar'])) {
            throw new RuntimeException(
                'Los datos del alumno están incompletos.'
            );
        }

        //Son revisados y validados los párámetros del formulario Validación con "true" hace una comparación estricta (tipo y valor)
        if (!in_array($tipoFirma, ['Digital', 'Autógrafa'], true)) {
            throw new InvalidArgumentException('El tipo de firma no es válido.');
        }

        if (!in_array($calificaciones, ['S', 'N'], true)) {
            throw new InvalidArgumentException('No fue definido correctamente si es necesaria la inclusión de calificaciones.');
        }

        //Se hace uso de un archivo de bloqueo independiente para evitar ediciones simultáneas
        $archivoBloqueo = fopen($this->rutaHistorial . '.lock', 'c');

        if ($archivoBloqueo === false) {
            throw new RuntimeException(
                'No fue posible abrir el archivo de bloqueo.'
            );
        }

        try {
            // Bloqueo del archivo mientras se lee, valida y escribe (prevenir edición simultánea)
            if (!flock($archivoBloqueo, LOCK_EX)) {
                throw new RuntimeException('No se pudo realizar bloqueo del historial.');
            }

            //Se lee el archivo existente del historial
            $registros = $this->leer($this->rutaHistorial);

            if (!is_array($registros)) {
                throw new RuntimeException(
                    'El historial de solicitudes no tiene un formato válido.'
                );
            }

            if (isset($registros['idSolicitud'])) {
                $registros = [$registros];
            }

            $fechaActual = date('Y-m-d');

            // Se reunen los datos de la nueva solicitud
            $nuevaSolicitud = [
                'idKardex' => (string) $datosAlumno['IdKardex'],
                'idProgramaEducativo' => (string) $datosAlumno['IdProgramaEducativo'],
                'fechaSolicitud' => $fechaActual,
                'estatus' => 'Solicitada',
                'tipoFirma' => $tipoFirma,
                'cantidadConstancias' => 1, //Normalmente es uno
                'contieneCalificaciones' => $calificaciones,
                'informacionAdicional' => 'N', //Caso 'S' es solicitado a Administración Escolar
                'idCicloEscolar' => (int) $datosAlumno['IdCicloEscolar']
            ];

            // Se comprueba si ya existe una solicitud activa equivalente
            $estatusActivos = ['Solicitada', 'Pagada'];

            foreach ($registros as $registro) {

                if (!is_array($registro)) {
                    continue;
                }

                $mismoTipoSolicitud =
                    (string) ($registro['idKardex'] ?? '') === $nuevaSolicitud['idKardex'] &&
                    (string) ($registro['idProgramaEducativo'] ?? '') === $nuevaSolicitud['idProgramaEducativo'] &&
                    (int) ($registro['idCicloEscolar'] ?? -1) === $nuevaSolicitud['idCicloEscolar'] &&
                    ($registro['tipoFirma'] ?? '') === $nuevaSolicitud['tipoFirma'] &&
                    (int) ($registro['cantidadConstancias'] ?? 0) === $nuevaSolicitud['cantidadConstancias'] &&
                    ($registro['contieneCalificaciones'] ?? '') === $nuevaSolicitud['contieneCalificaciones'] &&
                    ($registro['informacionAdicional'] ?? '') === $nuevaSolicitud['informacionAdicional'];

                $solicitudActiva = in_array($registro['estatus'] ?? '', $estatusActivos, true);

                if ($mismoTipoSolicitud && $solicitudActiva) {
                    throw new RuntimeException(
                        'Ya existe una solicitud activa con las mismas características, es conveniente darle seguimiento.'
                    );
                }
            }

            $ultimoIdHistorial = 0;

            foreach ($registros as $registro) {
                if (!is_array($registro)) {
                    continue;
                }

                $idActual = (int) ($registro['idSolicitud'] ?? 0);

                if ($idActual > $ultimoIdHistorial) {
                    $ultimoIdHistorial = $idActual;
                }
            }

            $nuevaSolicitud['idSolicitud'] = (string) ($ultimoIdHistorial + 1);

            // Se establece el id al inicio del registro
            $nuevaSolicitud = [ 'idSolicitud' => $nuevaSolicitud['idSolicitud'] ] + $nuevaSolicitud;

            //Lectura de JSON Pagos
            $fechaLimitePago = $this->leer($this->fechaPago);
            $referenciaPago = $this->leer($this->solicitudPago);

            if (!is_array($fechaLimitePago) || !is_array($referenciaPago)) {
                throw new RuntimeException(
                    'Los datos para el pago no tienen un formato válido.'
                );
            }

            if (isset($fechaLimitePago['idPago'])) {
                $fechaLimitePago = [$fechaLimitePago];
            }

            if (isset($referenciaPago['idPago']) || isset($referenciaPago['idSolicitudPago'])) {
                $referenciaPago = [$referenciaPago];
            }

            // Aquí se guarda el identificador para referenciaPago.
            $ultimoIdReferencia = 0;

            foreach ($referenciaPago as $registro) {
                if (!is_array($registro)) {
                    continue;
                }
                $idSolicitudPago = (int) ($registro['idSolicitudPago'] ?? 0);
                $idPago = (int) ($registro['idPago'] ?? 0);

                $ultimoIdReferencia = max( $ultimoIdReferencia, $idSolicitudPago, $idPago );
            }

            $nuevoIdReferencia = $ultimoIdReferencia + 1;

            $nuevoRegistroReferencia = [
                'idSolicitudPago' => (string) $nuevoIdReferencia,
                'idPago' => (string) $nuevoIdReferencia,
                'idSolicitud' => (string) $nuevaSolicitud['idSolicitud']
            ];

            // Se agrega al JSON de referencias de pago
            $referenciaPago[] = $nuevoRegistroReferencia;

            // Aquí se guarda el identificador para fechaLimitePago.
            $ultimoIdFecha = 0;

            foreach ($fechaLimitePago as $registro) {
                if (!is_array($registro)) {
                    continue;
                }

                $idActual = (int) ($registro['idPago'] ?? 0);

                if ($idActual > $ultimoIdFecha) {
                    $ultimoIdFecha = $idActual;
                }
            }

            $nuevoIdFecha = $ultimoIdFecha + 1;

            $fechaLimite = date('Y-m-d', strtotime($fechaActual . ' +5 days'));

            $nuevoRegistroFecha = [
                'idPago' => (string) $nuevoIdFecha,
                'fechaLimitePago' => $fechaLimite
            ];

            // Se agrega al JSON de fecha límite de Pago
            $fechaLimitePago[] = $nuevoRegistroFecha;

            // Es agregada la solicitud nueva al historial
            $registros[] = $nuevaSolicitud;

            $this->escribir(
                $this->rutaHistorial,
                $registros
            );

            $this->escribir(
                $this->solicitudPago,
                $referenciaPago
            );

            $this->escribir(
                $this->fechaPago,
                $fechaLimitePago
            );

            return $nuevaSolicitud;
        } finally {

            // Es desbloqueado y cerrado el historial
            flock($archivoBloqueo, LOCK_UN);
            fclose($archivoBloqueo);
        }
    }

    //Funciones privadas, utilizadas por amabs vistas
    private function leer($ruta)
    {
        if (!file_exists($ruta)) {
            return [];
        }

        $contenido = file_get_contents($ruta);

        if ($contenido === false) {
            throw new RuntimeException(
                'No fue posible leer el archivo: ' .
                    $ruta
            );
        }

        $datos = json_decode(
            $contenido,
            true
        );

        if (
            json_last_error() !== JSON_ERROR_NONE
        ) {
            throw new RuntimeException(
                'El archivo JSON no tiene un formato válido: ' .
                    $ruta .
                    '. Error: ' .
                    json_last_error_msg()
            );
        }

        return is_array($datos)
            ? $datos
            : [];
    }

    private function escribir($ruta, $datos)
    {
        $json = json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE |JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw new RuntimeException(
                'No fue posible convertir los datos a JSON: ' .
                    json_last_error_msg()
            );
        }

        $resultado = file_put_contents(
            $ruta,
            $json,
            LOCK_EX
        );

        if ($resultado === false) {
            throw new RuntimeException(
                'No fue posible escribir el archivo: ' .
                    $ruta
            );
        }
    }
}
?>