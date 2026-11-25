<?php

$rutaTCPDF = dirname(__DIR__, 5) . DIRECTORY_SEPARATOR . 'generalesDIyS' . DIRECTORY_SEPARATOR . '_pdf' . DIRECTORY_SEPARATOR . '_tcpdf_6.2.1' . DIRECTORY_SEPARATOR . 'tcpdf.php';

if (!is_file($rutaTCPDF)) {
    throw new RuntimeException('No se encontró TCPDF en la ruta: ' . $rutaTCPDF);
}

require_once $rutaTCPDF;

$membrete = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'membrete.png';

class PDF extends TCPDF
{
    public $membrete;

    public function Header()
    {
        if (!empty($this->membrete) && is_file($this->membrete)) {
            $this->Image($this->membrete, 0, 0, 215.9, 279.4, '', '', '', false, 300);
        }
    }
}

$pdf = new PDF('P', 'mm', 'LETTER', true, 'UTF-8', false);

if (!is_file($membrete)) {
    throw new RuntimeException('No se encontró el membrete: ' . $membrete);
}

$pdf->membrete = $membrete;

$pdfNombre = "Constancia-de-Estudios";

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Universidad Autónoma del Estado de Hidalgo');
$pdf->SetTitle($pdfNombre);

$pdf->SetPrintHeader(true);
$pdf->SetPrintFooter(false);

$pdf->setDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetMargins(0, 0, 0);
$pdf->SetHeaderMargin(0);
$pdf->SetFooterMargin(0);
$pdf->SetAutoPageBreak(false, 0);

$rutaVistaImpresion = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'vtaPDFConstanciaDigital.php';

if (!is_file($rutaVistaImpresion)) {
    throw new RuntimeException('No se encontró la vista: ' . $rutaVistaImpresion);
}

$idConstancia = filter_input(INPUT_GET, 'idConstancia', FILTER_VALIDATE_INT);

if ($idConstancia === false || $idConstancia === null || $idConstancia <= 0) {
    throw new InvalidArgumentException('No se reconoce el identificador de la constancia.');
}

require $rutaVistaImpresion;

$pdf->Output('Constancia-de-Estudios.pdf', 'D');
exit;
?>