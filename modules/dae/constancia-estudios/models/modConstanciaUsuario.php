<?php
header('Content-Type: application/json; charset=utf-8');

$rutaUsuarios = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ae_usuarios.json';
$accion = isset($_REQUEST['accion']) ? $_REQUEST['accion'] : 'listar';

try {
    if (!file_exists($rutaUsuarios)) {
        file_put_contents($rutaUsuarios, json_encode([]));
    }

    $contenido = file_get_contents($rutaUsuarios);
    $usuarios = json_decode($contenido, true);
    if (!is_array($usuarios)) $usuarios = array();

    switch ($accion) {
        case 'listar':
            echo json_encode(array('ok' => true, 'datos' => $usuarios), JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar':
            $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
            $usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
            $correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
            $password = isset($_POST['password']) ? trim($_POST['password']) : '';
            $fecha_nacimiento = isset($_POST['fecha_nacimiento']) ? trim($_POST['fecha_nacimiento']) : '';
            $rol = isset($_POST['rol']) ? trim($_POST['rol']) : '';
            $estatus = isset($_POST['estatus']) ? trim($_POST['estatus']) : '';

            if ($nombre === '' || $usuario === '' || $correo === '' || $password === '') {
                throw new Exception('Todos los campos obligatorios deben estar llenos.');
            }

            foreach ($usuarios as $u) {
                if (strtolower($u['usuario']) === strtolower($usuario)) {
                    throw new Exception('El nombre de usuario ya está en uso.');
                }
                if (strtolower($u['correo']) === strtolower($correo)) {
                    throw new Exception('El correo electrónico ya está registrado.');
                }
            }

            $nuevoId = count($usuarios) > 0 ? max(array_column($usuarios, 'id')) + 1 : 1;
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $nuevoUsuario = array(
                "id" => (string)$nuevoId,
                "nombre" => $nombre,
                "usuario" => $usuario,
                "correo" => $correo,
                "password" => $passwordHash,
                "fecha_nacimiento" => $fecha_nacimiento,
                "rol" => $rol,
                "estatus" => $estatus
            );

            $usuarios[] = $nuevoUsuario;
            if (file_put_contents($rutaUsuarios, json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
                throw new Exception('No se pudo guardar el usuario en el archivo.');
            }

            echo json_encode(array('ok' => true, 'mensaje' => 'Usuario guardado correctamente.'), JSON_UNESCAPED_UNICODE);
            break;

        case 'eliminar':
            $id = isset($_POST['id']) ? trim($_POST['id']) : '';
            if ($id === ''){
                throw new Exception('No se recibio el ID del usuario a eliminar.');
            }
            
            $encontrado = false;
            foreach ($usuarios as $index => $u){
                if((string)$u['id'] === (string)$id){
                    unset($usuarios[$index]);
                    $encontrado = true;
                    break;
                }
            }
            if (!$encontrado){
                throw new Exception('El usuario no existe o ya fue eliminado.');
            }
            //reorganizar para que no queden huecos 
            $usuarios = array_values($usuarios);
            //guardar el json y actualizarlo
            if(file_put_contents($rutaUsuarios, json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
                throw new Exception('No se pudo actualizar el archivo de usuarios.');
            }

            echo json_encode(array('ok' => true, 'mensaje' => 'Usuario eliminado correctamente.'), JSON_UNESCAPED_UNICODE);
            break;
        case 'consultarPerfil':
            $id = isset($_GET['id']) ? trim($_GET['id']) : '1';
            $usuarioEncontrado= null;
            foreach($usuarios as $u){
                if((string)$u['id'] === (string)$id){
                    $usuarioEncontrado = $u;
                    break;
                }
            }
            if(!$usuarioEncontrado){
                throw new Exception('No se encontró el perfil del usuario.');
            }
            echo json_decode(array('OK' => true, 'datos' => $usuarioEncontrado), JSON_UNESCAPED_UNICODE);
            break;
        case 'actualizarPerfil':
            $id = isset($_POST['id']) ? trim($_POST['id']) : '';
            $correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
            $password = isset($_POST['password']) ? trim($_POST['password']) : '';

            if($id === '' || $correo === ''){
                throw new Exception('El correo es obligatorio.');
            }
            foreach($usuarios as $u){
                if ((string)$u['id'] !== (string)$id && strtolower($u['correo']) === strtolower($correo)) {
                    throw new Exception('El correo electrónico ya está registrado por otro usuario.');
                }
            }
            $actualizado = false;
            foreach ($usuarios as $index => $u) {
                if ((string)$u['id'] === (string)$id) {
                    // ✅ Solo actualizamos correo y contraseña
                    $usuarios[$index]['correo'] = $correo;
                    
                    if ($password !== '') {
                        $usuarios[$index]['password'] = password_hash($password, PASSWORD_DEFAULT);
                    }
                    
                    $actualizado = true;
                    break;
                }
            }

            if (!$actualizado) {
                throw new Exception('No se encontró el usuario para actualizar.');
            }

            if (file_put_contents($rutaUsuarios, json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
                throw new Exception('No se pudo actualizar el archivo de usuarios.');
            }

            echo json_encode(array('ok' => true, 'mensaje' => 'Perfil actualizado correctamente.'), JSON_UNESCAPED_UNICODE);
            break;

        default:
            throw new Exception('Acción no válida recibida en el servidor: ' . $accion);
    }

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(array('ok' => false, 'mensaje' => $e->getMessage()), JSON_UNESCAPED_UNICODE);
}