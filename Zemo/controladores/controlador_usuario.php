<?php
require_once __DIR__ . '/../modelos/ModeloUsuario.php';

class ControladorUsuario {
    private $modeloUsuario;

    public function __construct($conexion) {
        $this->modeloUsuario = new ModeloUsuario($conexion);
    }

    public function MostrarGestionUsuarios() {
    $mensaje = $_GET['mensaje'] ?? '';
    $filtro_rol = $_GET['filtro_rol'] ?? '';

    $usuarios = $this->modeloUsuario->MostrarUsuarios($filtro_rol); 

    $this->renderizarvistas('Admin/usuarios', ['usuarios' => $usuarios, 'mensaje' => $mensaje]);
}

    public function NuevoUsuario() {
        $mensaje = '';
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $nombre = trim($_POST['nombre_usuario'] ?? '');
            $clave_clara = $_POST['clave_usuario'] ?? '';
            $rol = trim($_POST['rol_usuario'] ?? '');

            if (empty($nombre) || empty($clave_clara) || empty($rol)) {
                $mensaje = "Error: Todos los campos son obligatorios.";
            } elseif (strlen($clave_clara) < 8) {
                $mensaje = "Error: La contraseña debe tener al menos 8 caracteres.";
            } else {
                $roles_permitidos = ['mesero', 'cajero', 'admin'];
                if (!in_array($rol, $roles_permitidos)) {
                    $mensaje = "Error: Rol no válido.";
                } else {
                    $password_hasheada = password_hash($clave_clara, PASSWORD_DEFAULT);
                    if ($this->modeloUsuario->CrearUsuario($nombre, $password_hasheada, $rol)) {
                        $mensaje = "Usuario agregado correctamente.";
                    } else {
                        $mensaje = "Error: No se pudo agregar el usuario.";
                    }
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_usuarios&mensaje=" . urlencode($mensaje));
        exit();
    }

    public function ObtenerUsuarioParaEdicion() {
        header('Content-Type: application/json');
        $id_usuario = $_GET['id_usuario'] ?? null;

        if (empty($id_usuario) || !is_numeric($id_usuario)) {
            echo json_encode(['error' => 'ID de usuario inválido.']);
            exit();
        }
        $usuario = $this->modeloUsuario->BuscarUsuario($id_usuario);
        if ($usuario) {
            echo json_encode($usuario);
        } else {
            echo json_encode(['error' => 'Usuario no encontrado.']);
        }
        exit();
    }

    public function ActualizarUsuario() {
        $mensaje = '';
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $id_usuario = $_POST['id_usuario'] ?? null;
            $nombre = trim($_POST['nombre_usuario'] ?? '');
            $rol = trim($_POST['rol_usuario'] ?? '');

            if (empty($id_usuario) || !is_numeric($id_usuario) || empty($nombre) || empty($rol)) {
                $mensaje = "Error: Faltan datos o ID inválido para actualizar el usuario.";
            } else {
                $roles_permitidos = ['mesero', 'cajero', 'admin'];
                if (!in_array($rol, $roles_permitidos)) {
                    $mensaje = "Error: Rol no válido.";
                } else {
                    if ($this->modeloUsuario->ActualizarUsuario($id_usuario, $nombre, $rol)) {
                        $mensaje = "Usuario actualizado correctamente.";
                    } else {
                        $mensaje = "Error: No se pudo actualizar el usuario.";
                    }
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_usuarios&mensaje=" . urlencode($mensaje));
        exit();
    }

    public function EliminarUsuario() {
        $mensaje = '';
        $id_usuario = $_GET['id_usuario'] ?? $_POST['id_usuario'] ?? null;

        if (empty($id_usuario) || !is_numeric($id_usuario)) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'ID de usuario inválido.']);
                exit();
            } else {
                $mensaje = "Error: ID de usuario inválido o no proporcionado.";
            }
        } else {
            if ($this->modeloUsuario->EliminarUsuario($id_usuario)) {
                $mensaje = "Usuario eliminado correctamente.";
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => 'Usuario eliminado con éxito.']);
                    exit();
                }
            } else {
                $mensaje = "Error: No se pudo eliminar el usuario o usuario no encontrado.";
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'No se pudo eliminar el usuario o usuario no encontrado.']);
                    exit();
                }
            }
        }
        header("Location: ../publico/index.php?accion=gestion_usuarios&mensaje=" . urlencode($mensaje));
        exit();
    }

    private function renderizarvistas($nombrevistas, $datos = []) {
        extract($datos);
        require_once __DIR__ . '/../vistas/Compartidas/header.php';
        require_once __DIR__ . '/../vistas/' . $nombrevistas . '.php';
        require_once __DIR__ . '/../vistas/Compartidas/footer.php';
    }
}