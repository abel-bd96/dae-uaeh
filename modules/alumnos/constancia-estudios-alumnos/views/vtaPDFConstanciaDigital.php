<?php
$data = file_get_contents(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ae_Constancia_Contenido.json');

$constancia = json_decode($data, true);

//Filtrar por IdConstancia

if (!empty($constancia)) {
    foreach ($constancia as $constancias) {

        $pdf->AddPage();

        $membrete = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'membrete.png';

        if (file_exists($membrete)) {
            $pdf->Image($membrete, 0, 0, 10, 15, 'PNG'); //215.9, 279.4
        }

        $colocarTexto = function ($ancho, $x, $y, $texto) use ($pdf) {
            $pdf->writeHTMLCell($ancho, '', $x, $y, $texto, 0, 0, false, true, 'L', false);
        };

        //Tipografía de Título
        $pdf->SetFont('helvetica', 'B', 12);

        $txtTitulo = '<div style="text-align: center; color: #CC2027"> <b> CONSTANCIA DE ESTUDIOS</b> </div>';
        $colocarTexto(90, 45, 50, $txtTitulo);

        //Tipografía contenido
        $pdf->SetFont('helvetica', '', 8);

        $txtFolio = '<b> CONSTANCIA: </b> CE' . $constancias['folio'] . '/' . date("Y");
        $colocarTexto(50, 162, 48, $txtFolio);

        $colocarTexto(120, 10, 54, ' A QUIEN CORRESPONDA P R E S E N T E');

        $txtMensajePredeterminado = ' Mtra. Hannia Ingrid Salinas González, Directora de Administración Escolar de esta Universidad, hace constar:'; 
        $colocarTexto(190, 10, 65, $txtMensajePredeterminado);

        //--1er renglón--//
        $txtPrimerApellido = '<b> Primer Apellido: </b>' . $constancias['apellidoPaterno'];
        $colocarTexto(60, 10, 74, $txtPrimerApellido);

        $txtSegundoApellido = '<b> Segundo Apellido: </b>' . $constancias['apellidoMaterno'];
        $colocarTexto(60, 78, 74, $txtSegundoApellido);

        $txtAlumnoNombre = '<b> Nombre(s): </b>' . $constancias['nombre'];
        $colocarTexto(60, 145, 74, $txtAlumnoNombre);

        //--2do renglón--//
        $txtCURP = '<b> CURP: </b>' . $constancias['CURP'];
        $colocarTexto(60, 10, 84, $txtCURP);

        //--3er renglón--//
        $txtNumeroCuenta = '<b> Número de Cuenta: </b>' . $constancias['numeroCuenta'];
        $colocarTexto(40, 10, 94, $txtNumeroCuenta);

        $txtProgramaEducativo = '<b> Programa Educativo: </b>' . $constancias['programaEducativo'];
        $colocarTexto(80, 75, 94, $txtProgramaEducativo);

        $txtUnidadAcademica = '<b> Unidad Académica: </b>' . $constancias['unidadAcademica'];
        $colocarTexto(75, 145, 94, $txtUnidadAcademica);

        //--4to renglón--//
        $txtCCTUnidadAcademica = '<b> CCT U.A.: </b>' . $constancias['cctUnidadAcademica'];
        $colocarTexto(50, 10, 104, $txtCCTUnidadAcademica);

        $txtCCTUniversidad = '<b> CCT UAEH: </b>' . $constancias['cctUniversidad'];
        $colocarTexto(50, 78, 104, $txtCCTUniversidad);

        //--5to renglón--//
        //Puede ser Cursando || Inscrito
        $txtEstatusAlumno = '<b> Condición Escolar: </b>' . $constancias['estatusAlumno'];
        $colocarTexto(60, 10, 114, $txtEstatusAlumno);

        $txtCalidadAlumno = '<b> Calidad del Alumno: </b>' . $constancias['calidadAlumno'];
        $colocarTexto(60, 75, 114, $txtCalidadAlumno);

        //--6to renglón--//
        $txtCicloEscolarConstancia = '<b> Ciclo Escolar: </b>' . $constancias['cicloEscolarConstancia'];
        $colocarTexto(70, 10, 124, $txtCicloEscolarConstancia);

        $txtPeriodoEstudios = '<b> Periodo de Estudios: </b>' . $constancias['periodoClases'];
        $colocarTexto(70, 81, 124, $txtPeriodoEstudios);

        $txtPeriodoVacacional = '<b> Periodo Vacacional: </b>' . $constancias['periodoVacacional'];
        $colocarTexto(70, 142, 124, $txtPeriodoVacacional);

        //--7mo renglón--//
        $txtSemestre = '<b> Semestre: </b>' . $constancias['semestre'];
        $colocarTexto(40, 10, 140, $txtSemestre);

        $txtPromedioGeneral = '<b> Promedio General: </b>' . $constancias['promedioGeneral'];
        $colocarTexto(40, 60, 140, $txtPromedioGeneral);

        $txtAvanceProgramaEducativo = '<b> Avance en el Programa Educativo: </b>' . $constancias['avanceProgramaEducativo'];
        $colocarTexto(45, 90, 140, $txtAvanceProgramaEducativo);

        //--8vo renglón--//
        $txtDuracionProgramaEducativo = '<b> Duración del Programa Educativo: </b>' . $constancias['duracionProgramaEducativo'];
        $colocarTexto(80, 10, 154, $txtDuracionProgramaEducativo);

        $txtTipoIngreso = '<b> Tipo de Ingreso: </b>' . $constancias['tipoIngreso'];
        $colocarTexto(70, 82, 154, $txtTipoIngreso);

        $txtFechaIngreso = '<b> Fecha de Ingreso: </b>' . $constancias['fechaIngreso'];
        $colocarTexto(72, 142, 154, $txtFechaIngreso);

        //--9no renglón--//
        $txtFechaEgreso = '<b> Fecha de Egreso: </b>' . $constancias['fechaEgreso'];
        $colocarTexto(72, 10, 160, $txtFechaEgreso);

        $txtCampoAdicional = '<b>' . $constancias['campoAdicional'] . ': </b>' . $constancias['informacionAdicional'];
        $colocarTexto(140, 80, 160, $txtCampoAdicional);

        //--Lema y Firma--//
        $colocarTexto(92, 75, 217, '<b>“AMOR, ORDEN Y PROGRESO”</b>');

        $colocarTexto(50, 90, 227, 'DIRECTORA');

        //Tipografía de Título
        $pdf->SetFont('helvetica', 'B', 12);

        //Reverso para Calificaciones
        $pdf->AddPage();

        $txtTituloCalificaciones = '<div style="text-align: center; color: #CC2027"> <b> CALIFICACIONES: </b> </div>';
        $colocarTexto(90, 50, 50, $txtTituloCalificaciones);
    }
}