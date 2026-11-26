<?php
//  Encendemos los errores temporalmente para ver si algo falla
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';

try {
    $rutaClase = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'clsConstanciaCasoEspecial.php';
    
    if (!file_exists($rutaClase)) {
        throw new Exception('No se encontró la clase en: ' . $rutaClase);
    }

    require_once $rutaClase;
    $consulta = new clsConstanciaCasoEspecial();

    if (in_array($accion, ['guardar', 'actualizar', 'validarCuenta']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Esta acción requiere POST.');
    }
    
    switch ($accion) {
        case 'numeroCuenta':
            $respuesta = $consulta->consultarNumeroCuenta($_REQUEST['texto'] ?? '');
            break;
        case 'estatus':
            $respuesta = $consulta->consultarEstatus($_REQUEST['texto'] ?? '');
            break;
        case 'listar':
            $respuesta = $consulta->listar();
            break;   
        case 'validarCuenta':
            $respuesta = $consulta->validarCuenta($_REQUEST['NumeroCuenta'] ?? '');
            break;
        case 'guardar':
            $respuesta = $consulta->guardar($_POST);
            break;
        case 'actualizar':
            $respuesta = $consulta->actualizar($_POST);
            break;
        default:
            throw new Exception('La acción solicitada no es válida: ' . $accion);
    }

    echo json_encode(array('ok' => true, 'datos' => $respuesta), JSON_UNESCAPED_UNICODE);

} catch (Throwable $excepcion) {
    http_response_code(400);
    echo json_encode(array('ok' => false, 'mensaje' => $excepcion->getMessage()), JSON_UNESCAPED_UNICODE);
}