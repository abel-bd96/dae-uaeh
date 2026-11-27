<?php
if (empty($formatoPagoAlumno) || !is_array($formatoPagoAlumno)) {
    throw new RuntimeException('No existen datos para generar el formato de pago.');
}

foreach ($formatoPagoAlumno as $formatoPagos) {

    $pdf->AddPage();

    $colocarTexto = function ($ancho, $x, $y, $texto) use ($pdf) {
        $pdf->writeHTMLCell($ancho, '', $x, $y, $texto, 0, 0, false, true, 'L', false);
    };
    $logoUAEH = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'logo_uaeh.png';

    if (file_exists($logoUAEH)) {
        $pdf->Image($logoUAEH, 10, 10, 80, 0, 'PNG'); //0 produce un alto automático
    }
    
    //Tipografía de Título
    $pdf->SetFont('helvetica', 'B', 12);

    $txtTituloFormatoPago = '<div style="text-align: center"> <b> Formato de Pago </b> </div> <br> <div style="text-align: center"> Constancia de Estudios </div>';
    $colocarTexto(100, 40, 10, $txtTituloFormatoPago);

    //Tipografía contenido
    $pdf->SetFont('helvetica', '', 10);

    $txtNombreCompletoAlumno = '<b> Nombre(s): </b>' . htmlspecialchars($formatoPagos['nombreCompletoAlumno'] ?? '', ENT_QUOTES, 'UTF-8');
    $colocarTexto(140, 40, 60, $txtNombreCompletoAlumno);

    $txtProgramaEducativo = '<b> Programa Educativo: </b>' . htmlspecialchars($formatoPagos['programaEducativo'] ?? '', ENT_QUOTES, 'UTF-8');
    $colocarTexto(140, 40, 80, $txtProgramaEducativo);

    $txtCicloEscolar = '<b> Ciclo Escolar: </b>' . htmlspecialchars($formatoPagos['cicloEscolar'] ?? '', ENT_QUOTES, 'UTF-8');
    $colocarTexto(140, 40, 100, $txtCicloEscolar);

    $txtMonto = '<b> Monto: </b>' . htmlspecialchars($formatoPagos['monto'] ?? '', ENT_QUOTES, 'UTF-8');
    $colocarTexto(90, 40, 120, $txtMonto);
}