<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../modelos/usuario_modelo.php';
 
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $nombre_usuario = $_POST['usuario'];                                    
    $clave = $_POST['clave'];

    $usuario = new UsuarioModelo();                                  
    $resultado = $usuario->verificar_usuario_detallado($nombre_usuario, $clave);
    if ($resultado['estado'] === 'ok') {
        $usuario_data = $resultado['usuario'];
        $_SESSION['usuario'] = [
            'nombre' => $usuario_data['nombre'],
            'rol' => $usuario_data['rol'],
            'id' => $usuario_data['id_usuario']
        ]; 
        
        $usuario->actualizar_ultima_actividad($usuario_data['id_usuario']);

        switch ($usuario_data['rol']) {
            case 'mesero':
                header('Location: ../publico/index.php?accion=dashboard_mesero');
                break;
            case 'cajero':
                header('Location: ../publico/index.php?accion=dashboard_cajero');
                break;
            case 'admin':
                header('Location: ../publico/index.php?accion=gestion_usuarios');
                break;
            default:
                $_SESSION['error_login'] = "Rol desconocido.";
                header('Location: ../publico/index.php');
                break;
        }
        exit;
    } elseif ($resultado['estado'] === 'contrasena_incorrecta') {
        $_SESSION['error_login'] = "Contraseña incorrecta.";
        header('Location: ../publico/index.php');
        exit;
    } elseif ($resultado['estado'] === 'usuario_no_encontrado') {
        $_SESSION['error_login'] = "Usuario no encontrado.";
        header('Location: ../publico/index.php');
        exit;
    } else {
        $_SESSION['error_login'] = "Error interno. Intente más tarde.";
        header('Location: ../publico/index.php');
        exit;
    }
} else {
    // Si alguien accede directamente sin enviar datos, lo mandamos al login
    header('Location: ../publico/index.php');
}