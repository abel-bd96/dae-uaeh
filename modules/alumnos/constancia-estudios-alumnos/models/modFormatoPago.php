<?php
function actualizarEstatusSolicitud($ruta, $idSolicitud, $idKardexUsuario)
{
    if (!is_file($ruta)) {
        throw new RuntimeException('No se encontró el historial de solicitudes.');
    }

    $archivo = fopen($ruta, 'c+');

    if ($archivo === false) {
        throw new RuntimeException('No fue posible abrir el historial de solicitudes.');
    }

    try {
        if (!flock($archivo, LOCK_EX)) {
            throw new RuntimeException('No fue posible bloquear el historial.');
        }

        $contenido = stream_get_contents($archivo);

        if ($contenido === false) {
            throw new RuntimeException('No fue posible leer el historial.');
        }

        $historialSolicitudes = json_decode($contenido, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($historialSolicitudes)) {
            throw new RuntimeException('El historial de solicitudes contiene un JSON inválido.');
        }

        $solicitudEncontrada = false;

        foreach ($historialSolicitudes as &$solicitud) {

            if (isset($solicitud['idSolicitud'], $solicitud['idKardex']) && (string) $solicitud['idSolicitud'] === (string) $idSolicitud && (string) $solicitud['idKardex'] === (string) $idKardexUsuario) {

                $solicitud['estatus'] = 'Pagada';
                $solicitudEncontrada = true;
                break;
            }
        }

        unset($solicitud);

        if (!$solicitudEncontrada) {
            throw new RuntimeException('No se encontró la solicitud correspondiente al alumno.');
        }

        $nuevoContenido = json_encode($historialSolicitudes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if ($nuevoContenido === false) {
            throw new RuntimeException('No fue posible convertir el historial a JSON.');
        }

        rewind($archivo);

        if (!ftruncate($archivo, 0)) {
            throw new RuntimeException('No fue posible limpiar el contenido anterior.');
        }

        //Se necesita validar que el cambio se haya hecho adecuadamente
        $bytesEscritos = fwrite($archivo, $nuevoContenido);

        if ($bytesEscritos !== strlen($nuevoContenido)) {
            throw new RuntimeException('No fue posible guardar completamente el historial.');
        }

        if (!fflush($archivo)) {
            throw new RuntimeException('No fue posible completar la escritura del historial.');
        }

        return true;
    } finally {
        flock($archivo, LOCK_UN);
        fclose($archivo);
    }
}

$rutaTCPDF = dirname(__DIR__, 5) . DIRECTORY_SEPARATOR . 'generalesDIyS' . DIRECTORY_SEPARATOR . '_pdf' . DIRECTORY_SEPARATOR . '_tcpdf_6.2.1' . DIRECTORY_SEPARATOR . 'tcpdf.php';

if (!is_file($rutaTCPDF)) {
    throw new RuntimeException('No se encontró TCPDF en la ruta: ' . $rutaTCPDF);
}

require_once $rutaTCPDF;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$idKardexUsuario = $_SESSION['IdKardex'] ?? null;

$idSolicitud = $_GET['idSolicitud'] ?? null;

if ($idKardexUsuario === null || $idKardexUsuario === '') {
    throw new RuntimeException('No se encontró el IdKardex en la sesión.');
}

if ($idSolicitud === null || trim((string) $idSolicitud) === '') {
    throw new RuntimeException('No se recibió el idSolicitud.');
}

$formatoPago = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'formato_Pago.json';

if (!is_file($formatoPago)) {
    throw new RuntimeException('No se encontró el archivo con la información para el Formato de Pago.');
}

$data = file_get_contents($formatoPago);

if ($data === false) {
    throw new RuntimeException('Ocurrió un error al leer el archivo con la información para el Formato de Pago.');
}

$formatoPago = json_decode($data, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    throw new RuntimeException(
        'Error al interpretar el JSON: ' . json_last_error_msg()
    );
}

if (!is_array($formatoPago) || empty($formatoPago)) {
    throw new RuntimeException('Aún no se pudo generar el formato de pago.');
}

if (isset($formatoPago['idSolicitud']) || isset($formatoPago['idPago'])) {
    $formatoPago = [$formatoPago];
}

// Filtro del alumno de la sesión
$formatoPagoAlumno = array_values(array_filter($formatoPago,
    function ($registro) use ($idKardexUsuario) {
        return is_array($registro) && isset($registro['IdKardex'])
            && (string) $registro['IdKardex'] === (string) $idKardexUsuario;
    }));

if (empty($formatoPagoAlumno)) {
    throw new RuntimeException('No se encontró un formato de pago asociado al alumno.');
}

$pdf = new TCPDF('P', 'mm', 'LETTER', true, 'UTF-8', false);

$pdfNombre = "Formato-de-Pago";

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Universidad Autónoma del Estado de Hidalgo');
$pdf->SetTitle($pdfNombre);

$pdf->SetPrintHeader(false);
$pdf->SetPrintFooter(false);

$pdf->setDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetMargins(0, 0, 0);
$pdf->SetHeaderMargin(0);
$pdf->SetFooterMargin(0);
$pdf->SetAutoPageBreak(false, 0);

$rutaVistaFPago = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'vtaPDFFormatoPago.php';

if (!is_file($rutaVistaFPago)) {
    throw new RuntimeException('No se encontró la vista: ' . $rutaVistaFPago);
}

require $rutaVistaFPago;

// En vez de descargar, se genera el PDF en memoria para poder validar su generación.
$contenidoPDF = $pdf->Output('Formato-de-Pago.pdf', 'S');

if (!is_string($contenidoPDF) || empty($contenidoPDF) || substr($contenidoPDF, 0, 5) !== '%PDF-') {
    throw new RuntimeException('No fue generado un PDF válido.');
}

$historialSolicitudes = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ae_Solicitud_Referencia.json';

//Aquí se hace la simulación del pago
actualizarEstatusSolicitud($historialSolicitudes, $idSolicitud, $idKardexUsuario);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Formato-de-Pago.pdf"');
header('Content-Length: ' . strlen($contenidoPDF));

echo $contenidoPDF;

exit;
?>