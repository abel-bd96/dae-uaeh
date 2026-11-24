<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'clsConstanciaJsonHelper.php';

class clsConstanciaFinanzas extends clsConstanciaJsonHelper {
    private $rutaFinanzasPago;
    private $rutaFinanzasSolicitudPago;

    public function __construct() {
        $directorioDatosExternos = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'alumnos' . DIRECTORY_SEPARATOR . 'constancia-estudios-alumnos' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $this->rutaFinanzasPago          = $directorioDatosExternos . 'finanzas_Pago.json';
        $this->rutaFinanzasSolicitudPago = $directorioDatosExternos . 'finanzas_Solicitud_Pago.json';
    }

    public function consultarEstadoPago($idSolicitud) {
        $idSolicitud = trim((string)$idSolicitud);
        if ($idSolicitud === '') {
            throw new Exception('No se recibio el identificador de la solicitud');
        }

        $relaciones = $this->leer($this->rutaFinanzasSolicitudPago);
        $idPago = '';

        foreach ($relaciones as $relacion) {
            $idSolicitudRelacion = isset($relacion['idSolicitud']) ? trim((string)$relacion['idSolicitud']) : '';
            if ($idSolicitudRelacion === $idSolicitud) {
                $idPago = isset($relacion['idPago']) ? trim((string)$relacion['idPago']) : '';
                break;
            }
        }

        if ($idPago === '') {
            return array(
                'encontrado' => false,
                'idSolicitud' => $idSolicitud,
                'idPago' => '',
                'estatusPago' => 'No registrado',
                'mensaje' => 'No existe un registro de pago relacionado con esta solicitud.'
            );
        }

        $pagos = $this->leer($this->rutaFinanzasPago);

        foreach ($pagos as $pago) {
            $idPagoRegistro = isset($pago['idPago']) ? trim((string)$pago['idPago']) : '';

            if ($idPagoRegistro === $idPago) {
                $estatusPago = isset($pago['estatusPago']) ? trim((string)$pago['estatusPago']) : '';
                if ($estatusPago === '') {
                    $estatusPago = 'Pendiente';
                }

                return array(
                    'encontrado' => true,
                    'idSolicitud' => $idSolicitud,
                    'idPago' => $idPago,
                    'estatusPago' => $estatusPago,
                    'mensaje' => 'Se encontró el registro de pago.'
                );
            }
        }

        return array(
            'encontrado' => false,
            'idSolicitud' => $idSolicitud,
            'idPago' => $idPago,
            'estatusPago' => 'No registrado',
            'mensaje' => 'Existe la relación financiera, pero no se encontró el pago.'
        );
    }

    public function procesarPagoConfirmado($idSolicitud) {
        $idSolicitud = trim((string)$idSolicitud);
        if ($idSolicitud === '') {
            throw new Exception('No se recibió el identificador de la solicitud.');
        }

        $pago = $this->consultarEstadoPago($idSolicitud);
        if (!$pago['encontrado']) {
            throw new Exception($pago['mensaje']);
        }

        if (strtolower(trim($pago['estatusPago'])) !== 'pagada') {
            return array(
                'procesado' => false,
                'idSolicitud' => $idSolicitud,
                'estatusPago' => $pago['estatusPago'],
                'mensaje' => 'El pago todavía no está confirmado por Finanzas.'
            );
        }

        $solicitudes = $this->leer($this->rutaSolicitud);
        $indiceSolicitud = null;

        foreach ($solicitudes as $indice => $solicitud) {
            $idRegistro = isset($solicitud['idSolicitud']) ? trim((string)$solicitud['idSolicitud']) : '';
            if ($idRegistro === $idSolicitud) {
                $indiceSolicitud = $indice;
                break;
            }
        }

        if ($indiceSolicitud === null) {
            throw new Exception('No se encontró la solicitud en el sistema.');
        }

        $estatusActual = isset($solicitudes[$indiceSolicitud]['estatus'])
            ? trim((string)$solicitudes[$indiceSolicitud]['estatus'])
            : '';

        if (strtolower($estatusActual) === 'pagado') {
            return array(
                'procesado' => true,
                'repetido' => true,
                'idSolicitud' => $idSolicitud,
                'estatusPago' => 'Pagada',
                'mensaje' => 'La solicitud ya estaba marcada como Pagado.'
            );
        }

        $solicitudes[$indiceSolicitud]['estatus'] = 'Pagado';
        $this->guardarJson($this->rutaSolicitud, $solicitudes);

        return array(
            'procesado' => true,
            'repetido' => false,
            'idSolicitud' => $idSolicitud,
            'estatusPago' => 'Pagada',
            'estatusSolicitud' => 'Pagado',
            'mensaje' => 'El pago fue confirmado y la solicitud se actualizó correctamente.'
        );
    }
}