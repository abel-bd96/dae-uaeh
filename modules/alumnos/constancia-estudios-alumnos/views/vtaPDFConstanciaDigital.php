<?php

$constanciaContenido = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ae_Constancia_Contenido.json';

if (!is_file($constanciaContenido)) {
    throw new RuntimeException('No se encontró el archivo con el detalle de las Constancias.');
}

$data = file_get_contents($constanciaContenido);

if ($data === false) {
    throw new RuntimeException('Ocurrió un error al leer el archivo con el detalle de las Constancias.');
}

$constancia = json_decode($data, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    throw new RuntimeException(
        'Error al interpretar el JSON: ' . json_last_error_msg()
    );
}

if (!is_array($constancia) || empty($constancia)) {
    throw new RuntimeException('Aún no ha sido construido el contenido de esta constancia o no existe su respectivo registro.');
}

//Filtrar por IdConstancia
$idConstancia = (string) $idConstancia;

$registroConstancia = null;

foreach ($constancia as $registro) {

    if (
        isset($registro['idConstancia']) &&
        (string) $registro['idConstancia'] === $idConstancia
    ) {
        $registroConstancia = $registro;
        break;
    }
}

if ($registroConstancia === null) {
    throw new RuntimeException(
        'No se encontró la constancia con ID: ' . $idConstancia
    );
}

$constancias = $registroConstancia;

        $pdf->AddPage();

        $colocarTexto = function ($ancho, $x, $y, $texto) use ($pdf) {
            $pdf->writeHTMLCell($ancho, '', $x, $y, $texto, 0, 0, false, true, 'L', false);
        };

        /*
        Alineación elementos: 10 | 64 | 142
        Distancia de 10 mm entre cada renglón
        */
        
        //Tipografía de Título
        $pdf->SetFont('helvetica', 'B', 12);

        $txtTitulo = '<div style="text-align: center; color: #CC2027"> <b> CONSTANCIA DE ESTUDIOS</b> </div>';
        $colocarTexto(90, 50, 47, $txtTitulo);

        //Tipografía contenido
        $pdf->SetFont('helvetica', '', 8);

        $txtFolio = '<b> CONSTANCIA: </b> CE/' . $constancias['folio'] . '/' . date("Y");
        $colocarTexto(50, 162, 45, $txtFolio);

        $colocarTexto(60, 10, 54, ' A QUIEN CORRESPONDA');
        $colocarTexto(60, 10, 64, ' P R E S E N T E');

        $txtMensajePredeterminado = ' Mtra. Hannia Ingrid Salinas González, Directora de Administración Escolar de esta Universidad, hace constar:'; 
        $colocarTexto(190, 10, 74, $txtMensajePredeterminado);

        //--1er renglón--//
        $txtPrimerApellido = '<b> Primer Apellido: </b>' . htmlspecialchars($constancias['apellidoPaterno'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 10, 84, $txtPrimerApellido);

        $txtSegundoApellido = '<b> Segundo Apellido: </b>' . htmlspecialchars($constancias['apellidoMaterno'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 64, 84, $txtSegundoApellido);

        $txtAlumnoNombre = '<b> Nombre(s): </b>' . htmlspecialchars($constancias['nombre'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 142, 84, $txtAlumnoNombre);

        //--2do renglón--//
        $txtCURP = '<b> CURP: </b>' . htmlspecialchars($constancias['CURP'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 10, 94, $txtCURP);

        //--3er renglón--//
        $txtNumeroCuenta = '<b> Número de Cuenta: </b>' . htmlspecialchars($constancias['numeroCuenta'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(40, 10, 104, $txtNumeroCuenta);

        $txtProgramaEducativo = '<b> Programa Educativo: </b>' . htmlspecialchars($constancias['programaEducativo'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(75, 64, 104, $txtProgramaEducativo);

        $txtUnidadAcademica = '<b> Unidad Académica: </b>' . htmlspecialchars($constancias['unidadAcademica'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(75, 142, 104, $txtUnidadAcademica);

        //--4to renglón--//
        $txtCCTUnidadAcademica = '<b> CCT U.A.: </b>' . htmlspecialchars($constancias['cctUnidadAcademica'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(50, 10, 114, $txtCCTUnidadAcademica);

        $txtCCTUniversidad = '<b> CCT UAEH: </b>' . htmlspecialchars($constancias['cctUniversidad'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(50, 64, 114, $txtCCTUniversidad);

        //--5to renglón--//
        //Puede ser Cursando || Inscrito
        $txtEstatusAlumno = '<b> Condición Escolar: </b>' . htmlspecialchars($constancias['estatusAlumno'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 10, 124, $txtEstatusAlumno);

        $txtCalidadAlumno = '<b> Calidad del Alumno: </b>' . htmlspecialchars($constancias['calidadAlumno'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 64, 124, $txtCalidadAlumno);

        $txtAvanceProgramaEducativo = '<b> Avance en el Programa Educativo: </b>' . htmlspecialchars((($constancias['avanceProgramaEducativo'] ?? '') . '%'), ENT_QUOTES, 'UTF-8');
        $colocarTexto(42, 142, 124, $txtAvanceProgramaEducativo);

        //--6to renglón--//
        $txtCicloEscolarConstancia = '<b> Ciclo Escolar: </b>' . htmlspecialchars($constancias['cicloEscolarConstancia'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(70, 10, 134, $txtCicloEscolarConstancia);

        $txtPeriodoEstudios = '<b> Periodo de Estudios: </b>' . htmlspecialchars($constancias['periodoClases'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 64, 134, $txtPeriodoEstudios);

        $txtPeriodoVacacional = '<b> Periodo Vacacional: </b>' . htmlspecialchars($constancias['periodoVacacional'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(60, 142, 134, $txtPeriodoVacacional);

        //--7mo renglón--//
        $txtSemestre = '<b> Semestre: </b>' . htmlspecialchars($constancias['semestre'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(40, 10, 144, $txtSemestre);

        $txtPromedioGeneral = '<b> Promedio General: </b>' . htmlspecialchars($constancias['promedioGeneral'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(40, 64, 144, $txtPromedioGeneral);

        $txtTipoIngreso = '<b> Tipo de Ingreso: </b>' . htmlspecialchars($constancias['tipoIngreso'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(70, 142, 144, $txtTipoIngreso);

        //--8vo renglón--//
        $txtDuracionProgramaEducativo = '<b> Duración del Programa Educativo: </b>' . htmlspecialchars($constancias['duracionProgramaEducativo'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(70, 10, 154, $txtDuracionProgramaEducativo);

        $txtFechaIngreso = '<b> Fecha de Ingreso: </b>' . htmlspecialchars($constancias['fechaIngreso'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(72, 142, 154, $txtFechaIngreso);

        //--9no renglón--//
        $txtFechaEgreso = '<b> Fecha de Egreso: </b>' . htmlspecialchars($constancias['fechaEgreso'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(72, 10, 164, $txtFechaEgreso);
        
        $txtCampoAdicional = '<b>' . htmlspecialchars($constancias['campoAdicional'] ?? '', ENT_QUOTES, 'UTF-8') . ': </b>' . htmlspecialchars($constancias['informacionAdicional'] ?? '', ENT_QUOTES, 'UTF-8');
        $colocarTexto(140, 142, 164, $txtCampoAdicional);

        //--Lema y Firma--//
        $colocarTexto(92, 75, 200, '<b>“AMOR, ORDEN Y PROGRESO”</b>');

        $colocarTexto(50, 85, 220, 'DIRECTORA');

        //Tipografía de Título
        $pdf->SetFont('helvetica', 'B', 12);

        //Reverso para Calificaciones
        $pdf->AddPage();

        $txtTituloCalificaciones = '<div style="text-align: center; color: #CC2027"> <b> CALIFICACIONES: </b> </div>';
        $colocarTexto(90, 50, 50, $txtTituloCalificaciones);